<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class InventoryAccountingReconciliation
{
    public function hasExpenseReceipts(int $businessId): bool
    {
        $expenseIds = AccountingAccount::where('business_id', $businessId)->where('type', 'expense')->pluck('id')->all();
        foreach ($this->sources($businessId)->get() as $source) {
            if (! $this->isPurchase($source)) {
                continue;
            }
            foreach (app(AccountingJournalService::class)->effectiveSourceLines($source) as $id => $amount) {
                if ($amount > 0 && in_array($id, $expenseIds)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Read-only: no initialization, automatic mappings or journal writes. Amounts use integer cents. */
    public function plan(int $businessId): array
    {
        $journals = app(AccountingJournalService::class);
        $accounts = AccountingAccount::where('business_id', $businessId)->get()->keyBy('id');
        $saved = Schema::hasTable('accounting_account_mappings')
            ? DB::table('accounting_account_mappings')->where('business_id', $businessId)->pluck('account_id', 'mapping_key') : collect();
        $inventory = $accounts->get($saved->get('inventory_asset')) ?? $accounts->firstWhere('code', '1150');
        $cogs = $accounts->get($saved->get('cost_of_goods_sold')) ?? $accounts->firstWhere('code', '5110');
        if (! $inventory || ! $cogs || $inventory->type !== AccountType::Asset || $cogs->type !== AccountType::Expense
            || ! $inventory->is_active || ! $cogs->is_active || $inventory->is_group || $cogs->is_group) {
            throw ValidationException::withMessages(['accounts' => 'Active Inventory and COGS posting accounts are required.']);
        }
        $items = [];
        foreach ($this->sources($businessId)->with(['lines', 'period.fiscalYear'])->orderBy('id')->get() as $source) {
            $current = $journals->effectiveSourceLines($source);
            $target = $current;
            if ($this->isPurchase($source)) {
                foreach ($current as $id => $value) {
                    if ($value > 0 && $accounts->get($id)?->type === AccountType::Expense) {
                        $target[$id] = 0;
                        $target[$inventory->id] = ($target[$inventory->id] ?? 0) + $value;
                    }
                }
            } else {
                $sales = DB::table('sales')->where('business_id', $businessId)
                    ->whereDate('sale_date', '>=', $source->period->starts_on)->whereDate('sale_date', '<=', $source->period->ends_on)
                    ->where(fn ($q) => $q->whereNull('sale_status')->orWhere('sale_status', '!=', 'proforma'))
                    ->where(fn ($q) => $q->whereNull('payment_status')->orWhereNotIn('payment_status', ['proforma', 'returned']));
                $individualSaleIds = AccountingJournalEntry::where('business_id', $businessId)
                    ->where('sync_key', 'like', 'sales:sale:%')->pluck('sync_key')
                    ->map(fn ($key) => (int) substr($key, strlen('sales:sale:')))->all();
                $sales->whereNotIn('id', $individualSaleIds);
                if ($source->branch_id !== null) {
                    $sales->where('branch_id', $source->branch_id);
                } elseif (! str_ends_with($source->sync_key, ':all')) {
                    $sales->whereNull('branch_id');
                }
                if (Schema::hasTable('sale_returns')) {
                    $sales->whereNotExists(fn ($q) => $q->selectRaw('1')->from('sale_returns')->whereColumn('sale_returns.sale_id', 'sales.id'));
                }
                $expected = (int) round((float) DB::table('sale_items')->whereIn('sale_id', $sales->select('id'))->sum('total_cost') * 100);
                $delta = $expected - ($current[$cogs->id] ?? 0);
                $target[$cogs->id] = $expected;
                $target[$inventory->id] = ($target[$inventory->id] ?? 0) - $delta;
            }
            ksort($target);
            $changes = [];
            foreach ($target as $id => $amount) {
                $delta = $amount - ($current[$id] ?? 0);
                if ($delta) {
                    $changes[] = ['account_id' => $id, 'code' => $accounts->get($id)?->code,
                        'debit' => max(0, $delta) / 100, 'credit' => max(0, -$delta) / 100];
                }
            }
            if (! $changes) {
                continue;
            }
            $items[] = ['source_id' => $source->id, 'journal' => $source->entry_number, 'key' => $source->sync_key,
                'branch_id' => $source->branch_id, 'date' => $source->entry_date->toDateString(),
                'period_open' => $source->period?->status === 'open' && $source->period?->fiscalYear?->status === 'open',
                'current' => $current, 'target' => $target, 'changes' => $changes];
        }

        return ['business_id' => $businessId, 'items' => $items,
            'hash' => hash('sha256', json_encode([$businessId, $inventory->id, $cogs->id, $items])),
            'opening_balances_changed' => false];
    }

    public function apply(User $actor, string $expectedHash, string $reason): array
    {
        abort_unless($actor->isBusinessOwner() && app(AccountingAccess::class)->canManageJournals($actor), 403);
        if (trim($reason) === '' || mb_strlen($reason) > 500) {
            throw ValidationException::withMessages(['reason' => 'A reconciliation reason of up to 500 characters is required.']);
        }

        return DB::transaction(function () use ($actor, $expectedHash, $reason) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $plan = $this->plan($actor->business_id);
            if (! hash_equals($plan['hash'], $expectedHash)) {
                throw ValidationException::withMessages(['hash' => 'Records changed. Generate and review a fresh reconciliation plan.']);
            }
            foreach ($plan['items'] as $item) {
                if (! $item['period_open']) {
                    throw ValidationException::withMessages(['period' => 'A source period is closed. No corrections were posted.']);
                }
            }
            $posted = [];
            foreach ($plan['items'] as $item) {
                $source = AccountingJournalEntry::where('business_id', $actor->business_id)->with('period')->findOrFail($item['source_id']);
                $target = [];
                foreach ($item['target'] as $id => $value) {
                    if ($value) {
                        $target[] = ['account_id' => $id, 'debit' => max(0, $value) / 100, 'credit' => max(0, -$value) / 100];
                    }
                }
                $entry = app(AccountingJournalService::class)->syncSummary($actor->business_id, $source->branch_id, $source->period,
                    $item['date'], $item['key'], $source->reference, 'Inventory reconciliation: '.trim($reason), $actor->id, $target);
                $posted[] = $entry->entry_number;
            }

            return $posted;
        });
    }

    private function sources(int $businessId)
    {
        return AccountingJournalEntry::where('business_id', $businessId)->where('status', 'posted')
            ->where(fn ($q) => $q->where('sync_key', 'like', 'payables:purchase:%')
                ->orWhere('sync_key', 'like', 'sync:purchases:%')->orWhere('sync_key', 'like', 'sync:sales:%'));
    }

    private function isPurchase(AccountingJournalEntry $source): bool
    {
        return str_starts_with($source->sync_key, 'payables:purchase:') || str_starts_with($source->sync_key, 'sync:purchases:');
    }
}
