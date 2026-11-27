<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\{AccountingAccount, AccountingJournalEntry, BatchPriceAdjustment, Business, PurchaseItem, StockMovement, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class StockCorrectionJournalService
{
    public const CLEARING_CODE = '1190';
    public const CLEARING_DESCRIPTION = 'Unclassified stock quantity and valuation corrections pending source review.';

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

    public function value(int $businessId, int $branchId, int $productId): float
    {
        return round(PurchaseItem::inInventory()->where('business_id', $businessId)
            ->where('branch_id', $branchId)->where('product_id', $productId)->where('remaining_qty', '>', 0)
            ->get()->sum(fn ($batch) => (float) $batch->remaining_qty * $batch->effective_buy_price), 2);
    }

    public function movement(?User $actor, StockMovement $movement, ?float $valueChange = null): ?AccountingJournalEntry
    {
        if (! $this->enabled($actor) || ! in_array($movement->type, ['adjustment_add', 'adjustment_reduce'])) {
            return null;
        }
        $delta = $valueChange ?? (float) $movement->total_cost * ($movement->type === 'adjustment_add' ? 1 : -1);

        return $this->post($actor, (int) $movement->business_id, (int) $movement->branch_id,
            'inventory:correction:'.$movement->id, $movement->created_at->toDateString(), $delta,
            $movement->type === 'adjustment_reduce' && ! $movement->isReconciliation(),
            'Stock correction #'.$movement->id.' · product #'.$movement->product_id.' · '.$movement->note);
    }

    public function price(?User $actor, BatchPriceAdjustment $change): ?AccountingJournalEntry
    {
        if (! $this->enabled($actor)) {
            return null;
        }

        return $this->post($actor, (int) $change->business_id, (int) $change->branch_id,
            'inventory:price:'.$change->id, $change->created_at->toDateString(),
            round((float) $change->remaining_qty * (float) $change->new_price, 2)
                - round((float) $change->remaining_qty * (float) $change->old_price, 2), false,
            'Stock price correction #'.$change->id.' · batch #'.$change->purchase_item_id.' · '.$change->reason);
    }

    /** Reclassify only sources posted by this workflow; never silently backfill historical movements. */
    public function reclassify(?User $actor, StockMovement $movement): void
    {
        if (! $this->enabled($actor)) {
            return;
        }
        abort_unless((int) $actor->business_id === (int) $movement->business_id, 403);
        $this->lockBusiness($actor);
        $source = AccountingJournalEntry::where('business_id', $actor->business_id)
            ->where('sync_key', 'inventory:correction:'.$movement->id)->first();
        if (! $source) {
            return;
        }
        $journals = app(AccountingJournalService::class);
        // Preserve the original inventory amount/account even if mappings changed subsequently.
        $originalInventory = $source->lines->sortBy('id')->first();
        $net = $journals->effectiveSourceLines($source);
        $delta = ($net[$originalInventory->account_id] ?? 0) / 100;
        $counterpart = $this->counterpart($actor->business_id,
            $movement->type === 'adjustment_reduce' && ! $movement->isReconciliation(), (int) $movement->branch_id);
        $journals->syncSummary($actor->business_id, $source->branch_id, $source->period,
            $source->entry_date->toDateString(), $source->sync_key, $source->reference,
            'Stock correction reclassified: '.$movement->note, $actor->id,
            $this->lines((int) $originalInventory->account_id, $counterpart->id, $delta));
    }

    private function post(User $actor, int $businessId, int $branchId, string $key, string $date,
        float $delta, bool $loss, string $description): ?AccountingJournalEntry
    {
        abort_unless((int) $actor->business_id === $businessId, 403);
        $delta = round($delta, 2);
        if ($delta == 0) {
            return null;
        }

        return DB::transaction(function () use ($actor, $businessId, $branchId, $key, $date, $delta, $loss, $description) {
            $this->lockBusiness($actor);
            app(ChartOfAccountsService::class)->initialize($businessId);
            $inventory = app(AccountingMappingService::class)->resolveMappedAccounts($businessId, $branchId)['inventory_asset'] ?? null;
            if (! $inventory || $inventory->type !== AccountType::Asset) {
                throw ValidationException::withMessages(['accounting' => __('accounting.posting_account_required')]);
            }
            $counterpart = $this->counterpart($businessId, $loss, $branchId);

            return app(AccountingJournalService::class)->postAutomaticSource($actor, [
                'sync_key' => $key, 'branch_id' => $branchId, 'entry_date' => $date,
                'reference' => $key, 'description' => $description,
                'lines' => $this->lines($inventory->id, $counterpart->id, $delta),
            ]);
        });
    }

    private function counterpart(int $businessId, bool $loss, int $branchId): AccountingAccount
    {
        if ($loss) {
            $account = app(AccountingMappingService::class)->resolveMappedAccounts($businessId, $branchId)['operating_expenses'] ?? null;
            if ($account && $account->type === AccountType::Expense) {
                return $account;
            }
            throw ValidationException::withMessages(['accounting' => __('accounting.posting_account_required')]);
        }

        return $this->clearingAccount($businessId);
    }

    public function clearingAccount(int $businessId): AccountingAccount
    {
        // A clearing balance makes unclassified corrections visible without assuming capital or profit.
        $account = AccountingAccount::where('business_id', $businessId)->where('code', self::CLEARING_CODE)->first();
        if (! $account) {
            $account = new AccountingAccount;
            $account->forceFill([
                'business_id' => $businessId, 'code' => self::CLEARING_CODE, 'name' => 'Inventory Corrections Pending Review',
                'description' => self::CLEARING_DESCRIPTION,
                'parent_id' => AccountingAccount::where('business_id', $businessId)->where('code', '1100')->value('id'),
                'type' => AccountType::Asset, 'normal_balance' => 'debit',
                'is_group' => false, 'is_active' => true, 'is_system' => false,
            ])->save();
        }
        if ($account->type !== AccountType::Asset || ! $account->is_active || $account->is_group
            || $account->normal_balance !== 'debit' || $account->description !== self::CLEARING_DESCRIPTION) {
            throw ValidationException::withMessages(['accounting' => 'Account 1190 must be the active Inventory Corrections Pending Review posting account.']);
        }

        return $account;
    }

    private function lines(int $inventoryId, int $counterpartId, float $delta): array
    {
        if ($inventoryId === $counterpartId) {
            throw ValidationException::withMessages(['accounting' => __('accounting.posting_account_required')]);
        }
        return [
            ['account_id' => $inventoryId, 'debit' => max(0, $delta), 'credit' => max(0, -$delta)],
            ['account_id' => $counterpartId, 'debit' => max(0, -$delta), 'credit' => max(0, $delta)],
        ];
    }
}
