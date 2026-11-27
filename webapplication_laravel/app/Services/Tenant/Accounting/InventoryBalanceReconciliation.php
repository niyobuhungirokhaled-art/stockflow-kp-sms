<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\{AccountingJournalEntry, AccountingPeriod, Business, User};
use App\Services\Tenant\Reports\InventoryValueService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Explicit current-stock alignment to a visible clearing account, not historical source classification. */
class InventoryBalanceReconciliation
{
    public function plan(int $businessId, int $branchId): array
    {
        $branch = DB::table('branches')->where('business_id', $businessId)->where('id', $branchId)->first();
        abort_unless($branch, 404);
        $date = now()->toDateString();
        $inventory = app(AccountingMappingService::class)->resolveMappedAccounts($businessId, $branchId)['inventory_asset'] ?? null;
        if (! $inventory || $inventory->type !== AccountType::Asset || ! $inventory->is_active || $inventory->is_group
            || $inventory->code === StockCorrectionJournalService::CLEARING_CODE) {
            throw ValidationException::withMessages(['accounting' => __('accounting.posting_account_required')]);
        }
        $period = AccountingPeriod::where('business_id', $businessId)
            ->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->with('fiscalYear')->first();
        $products = InventoryValueService::branchProducts($businessId, $branchId);
        $batches = InventoryValueService::activeBatchPrice($businessId, $branchId);
        // Correct/Not Correct is a verification flag, not an inventory ownership/valuation filter.
        $checked = (clone $products)->whereExists(fn ($query) => $query->selectRaw('1')->from('product_stocks as checked')
            ->whereColumn('checked.product_id', 'products.id')->where('checked.business_id', $businessId)
            ->where('checked.branch_id', $branchId)->where('checked.is_stock_correct', true));
        $unchecked = (clone $products)->whereNotExists(fn ($query) => $query->selectRaw('1')->from('product_stocks as checked')
            ->whereColumn('checked.product_id', 'products.id')->where('checked.business_id', $businessId)
            ->where('checked.branch_id', $branchId)->where('checked.is_stock_correct', true));
        $fifo = round(InventoryValueService::total($products, $batches), 2);
        $ledger = $this->balance($businessId, $branchId, $inventory->id, $date);
        $delta = round($fifo - $ledger, 2);
        $plan = [
            'business_id' => $businessId, 'branch_id' => $branchId, 'branch' => $branch->name, 'date' => $date,
            'period_id' => $period?->id,
            'period_open' => $period?->status === 'open' && $period?->fiscalYear?->status === 'open',
            'inventory_account_id' => $inventory->id, 'inventory_account_code' => $inventory->code,
            'clearing_account_code' => StockCorrectionJournalService::CLEARING_CODE,
            'correct_products' => (clone $checked)->count(),
            'not_correct_products' => (clone $unchecked)->count(),
            'correct_value' => round(InventoryValueService::total($checked, $batches), 2),
            'not_correct_value' => round(InventoryValueService::total($unchecked, $batches), 2),
            'inventory_value' => $fifo, 'ledger_value' => $ledger, 'difference' => $delta,
            'inventory_debit' => max(0, $delta), 'inventory_credit' => max(0, -$delta),
            'clearing_debit' => max(0, -$delta), 'clearing_credit' => max(0, $delta),
            'changes_stock_or_verification_flags' => false,
            'classification' => 'Current system stock alignment; historical sources remain pending review in account 1190.',
        ];
        // Include underlying records, not only totals: quantity/cost/source edits invalidate the plan.
        $state = [];
        foreach (['products', 'product_stocks', 'purchase_items', 'purchases', 'stock_movements',
            'accounting_accounts', 'accounting_account_mappings', 'accounting_branch_mappings',
            'accounting_journal_entries', 'accounting_journal_lines'] as $table) {
            if (Schema::hasTable($table)) {
                $rows = DB::table($table)->where('business_id', $businessId)->get()->map(fn ($row) => (array) $row)->all();
                usort($rows, fn ($left, $right) => strcmp(json_encode($left), json_encode($right)));
                $state[$table] = hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
            }
        }
        $plan['source_hash'] = hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
        $plan['hash'] = hash('sha256', json_encode($plan, JSON_THROW_ON_ERROR));

        return $plan;
    }

    public function apply(User $actor, int $branchId, string $expectedHash, string $reason): ?AccountingJournalEntry
    {
        abort_unless($actor->isBusinessOwner() && app(AccountingAccess::class)->canManageJournals($actor), 403);
        if (trim($reason) === '' || mb_strlen($reason) > 500 || ! preg_match('/^[a-f0-9]{64}$/', $expectedHash)) {
            throw ValidationException::withMessages(['reason' => 'A reviewed plan hash and explanation of up to 500 characters are required.']);
        }

        return DB::transaction(function () use ($actor, $branchId, $expectedHash, $reason) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $reference = 'INV-ALIGN-'.$branchId.'-'.$expectedHash;
            $existing = AccountingJournalEntry::where('business_id', $actor->business_id)->where('reference', $reference)->lockForUpdate()->first();
            if ($existing) {
                if ($existing->status !== 'posted') {
                    throw ValidationException::withMessages(['accounting' => 'This alignment was reversed. Review a fresh plan.']);
                }
                return $existing;
            }
            // Lock the branch's existing inventory records while generating and posting the current snapshot.
            foreach (['products', 'product_stocks', 'purchase_items'] as $table) {
                DB::table($table)->where('business_id', $actor->business_id)->orderBy('id')->lockForUpdate()->get();
            }
            $plan = $this->plan($actor->business_id, $branchId);
            if (! hash_equals($plan['hash'], $expectedHash)) {
                throw ValidationException::withMessages(['hash' => 'Source records changed. Review a fresh plan.']);
            }
            if (! $plan['period_open']) {
                throw ValidationException::withMessages(['period' => 'An open period for today is required.']);
            }
            if ($plan['difference'] == 0) {
                return null;
            }
            $clearing = app(StockCorrectionJournalService::class)->clearingAccount($actor->business_id);
            $entry = app(AccountingJournalService::class)->create($actor, [
                'entry_date' => $plan['date'], 'entry_type' => 'adjusting', 'branch_id' => $branchId,
                'reference' => $reference,
                'description' => 'Current stock alignment including Correct and Not Correct; counterpart pending source review. '.trim($reason),
                'lines' => [
                    ['account_id' => $plan['inventory_account_id'], 'debit' => $plan['inventory_debit'], 'credit' => $plan['inventory_credit']],
                    ['account_id' => $clearing->id, 'debit' => $plan['clearing_debit'], 'credit' => $plan['clearing_credit']],
                ],
            ]);
            $after = $this->balance($actor->business_id, $branchId, $plan['inventory_account_id'], $plan['date']);
            if (abs($after - $plan['inventory_value']) > 0.005) {
                throw ValidationException::withMessages(['accounting' => 'Post-alignment inventory verification failed.']);
            }

            return $entry;
        });
    }

    private function balance(int $businessId, int $branchId, int $accountId, string $date): float
    {
        return round((float) DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', fn ($join) => $join->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id'))
            ->where('l.business_id', $businessId)->where('l.account_id', $accountId)
            ->where('e.branch_id', $branchId)->where('e.status', 'posted')->where('e.entry_type', '!=', 'reversal')
            ->whereDate('e.entry_date', '<=', $date)->sum(DB::raw('l.debit - l.credit')), 2);
    }
}
