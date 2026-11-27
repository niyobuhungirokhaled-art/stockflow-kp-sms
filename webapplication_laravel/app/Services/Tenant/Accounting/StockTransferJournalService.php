<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\Business;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class StockTransferJournalService
{
    public const TRANSIT_CODE = '1155';
    public const TRANSIT_DESCRIPTION = 'Stock dispatched between branches and awaiting receipt or return.';

    public function enabled(?User $actor): bool
    {
        return $actor && Schema::hasTable('accounting_journal_entries')
            && app(AccountingAccess::class)->availableTo($actor);
    }

    public function lockBusiness(?User $actor): void
    {
        if ($this->enabled($actor)) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
        }
    }

    public function dispatch(?User $actor, StockTransfer $transfer): void
    {
        if (! $this->enabled($actor)) {
            return;
        }
        abort_unless((int) $transfer->business_id === (int) $actor->business_id, 403);
        DB::transaction(function () use ($actor, $transfer) {
            $this->lockBusiness($actor);
            $amount = round((float) $transfer->total_cost, 2);
            if ($amount <= 0) {
                return;
            }
            $inventory = $this->inventory($actor, (int) $transfer->from_branch_id);
            $transit = $this->controlAccount($actor, self::TRANSIT_CODE, 'Inventory in Transit', self::TRANSIT_DESCRIPTION);
            $this->post($actor, $transfer, 'transfers:dispatch:'.$transfer->id,
                (int) $transfer->from_branch_id, $transfer->dispatched_at->toDateString(), $transit->id, $inventory->id, $amount);
        });
    }

    /** Each physical receipt/return has its own immutable journal key, including partial receipts. */
    public function movement(?User $actor, StockMovement $movement): void
    {
        if (! $this->enabled($actor) || $movement->reference_type !== StockTransfer::class
            || ! in_array($movement->type, ['transfer_in', 'transfer_cancel'], true)) {
            return;
        }
        abort_unless((int) $movement->business_id === (int) $actor->business_id, 403);
        DB::transaction(function () use ($actor, $movement) {
            $this->lockBusiness($actor);
            $transfer = StockTransfer::where('business_id', $actor->business_id)->findOrFail($movement->reference_id);
            $this->dispatch($actor, $transfer);
            if ((float) $transfer->total_cost <= 0) {
                return;
            }
            $prior = StockMovement::where('business_id', $actor->business_id)
                ->where('reference_type', StockTransfer::class)->where('reference_id', $transfer->id)
                ->whereIn('type', ['transfer_in', 'transfer_cancel'])->where('id', '<', $movement->id)->get();
            $amount = round((float) $movement->total_cost, 2);
            // Assign any fractional-cent residue to the final physical receipt/return.
            if (round((float) $prior->sum('quantity') + (float) $movement->quantity, 3) >= (float) $transfer->total_sent_quantity) {
                $priorCents = $prior->sum(fn ($row) => (int) round((float) $row->total_cost * 100));
                $amount = ((int) round((float) $transfer->total_cost * 100) - $priorCents) / 100;
            }
            if ($amount < 0) {
                throw ValidationException::withMessages(['accounting' => __('accounting.payables_posted_source_changed')]);
            }
            if ($amount <= 0) {
                return;
            }
            $date = $movement->created_at->toDateString();
            $transit = $this->controlAccount($actor, self::TRANSIT_CODE, 'Inventory in Transit', self::TRANSIT_DESCRIPTION);
            if ($movement->type === 'transfer_cancel') {
                abort_unless((int) $movement->branch_id === (int) $transfer->from_branch_id, 422);
                $inventory = $this->inventory($actor, (int) $transfer->from_branch_id);
                $this->post($actor, $transfer, 'transfers:return:'.$movement->id,
                    (int) $transfer->from_branch_id, $date, $inventory->id, $transit->id, $amount);
                return;
            }
            abort_unless((int) $movement->branch_id === (int) $transfer->to_branch_id, 422);
            $clearing = $this->controlAccount($actor, BranchFundingService::CLEARING_CODE,
                'Head Office / Branch Current Account', BranchFundingService::CLEARING_DESCRIPTION);
            $inventory = $this->inventory($actor, (int) $transfer->to_branch_id);
            $this->post($actor, $transfer, 'transfers:release:'.$movement->id,
                (int) $transfer->from_branch_id, $date, $clearing->id, $transit->id, $amount);
            $this->post($actor, $transfer, 'transfers:receipt:'.$movement->id,
                (int) $transfer->to_branch_id, $date, $inventory->id, $clearing->id, $amount);
        });
    }

    private function inventory(User $actor, int $branchId): AccountingAccount
    {
        app(ChartOfAccountsService::class)->initialize($actor->business_id);
        $account = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $branchId)['inventory_asset'] ?? null;
        if (! $account || $account->type !== AccountType::Asset || $account->is_group || ! $account->is_active
            || in_array($account->code, [self::TRANSIT_CODE, BranchFundingService::CLEARING_CODE], true)) {
            throw ValidationException::withMessages(['accounting' => __('accounting.posting_account_required')]);
        }
        return $account;
    }

    private function controlAccount(User $actor, string $code, string $name, string $description): AccountingAccount
    {
        app(ChartOfAccountsService::class)->initialize($actor->business_id);
        $account = AccountingAccount::where('business_id', $actor->business_id)->where('code', $code)->first();
        if (! $account) {
            $account = new AccountingAccount;
            $account->forceFill([
                'business_id' => $actor->business_id, 'parent_id' => AccountingAccount::where('business_id', $actor->business_id)->where('code', '1100')->value('id'),
                'code' => $code, 'name' => $name, 'description' => $description, 'type' => AccountType::Asset,
                'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true, 'is_system' => false,
            ])->save();
        }
        if ($account->description !== $description || $account->type !== AccountType::Asset
            || $account->normal_balance !== 'debit' || $account->is_group || ! $account->is_active) {
            throw ValidationException::withMessages(['accounting' => __('accounting.transfer_control_invalid', ['code' => $code])]);
        }
        return $account;
    }

    private function post(User $actor, StockTransfer $transfer, string $key, int $branchId, string $date, int $debit, int $credit, float $amount): void
    {
        app(AccountingJournalService::class)->postAutomaticSource($actor, [
            'sync_key' => $key, 'branch_id' => $branchId, 'entry_date' => $date,
            'reference' => $transfer->transfer_number,
            'description' => __('accounting.stock_transfer_journal', ['no' => $transfer->transfer_number]),
            'lines' => [
                ['account_id' => $debit, 'debit' => $amount, 'credit' => 0],
                ['account_id' => $credit, 'debit' => 0, 'credit' => $amount],
            ],
        ]);
    }
}
