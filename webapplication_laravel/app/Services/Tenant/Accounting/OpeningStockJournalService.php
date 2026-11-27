<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingJournalEntry;
use App\Models\Business;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class OpeningStockJournalService
{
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

    /** Opening stock is capital contributed in kind, never a cash payment or supplier debt. */
    public function post(?User $actor, Purchase $purchase): ?AccountingJournalEntry
    {
        if (! $this->enabled($actor)) {
            return null;
        }
        abort_unless((int) $actor->business_id === (int) $purchase->business_id, 403);

        return DB::transaction(function () use ($actor, $purchase) {
            $this->lockBusiness($actor);
            $purchase = Purchase::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($purchase->id);
            if ($purchase->store_status !== 'active' || ! str_starts_with((string) $purchase->purchase_no, 'OPEN-')) {
                return null;
            }
            // Use the original receipt value, not remaining stock after sales.
            $amount = round((float) $purchase->total, 2);
            if ($amount <= 0) {
                return null;
            }
            $key = 'inventory:opening:'.$purchase->id;
            $existing = AccountingJournalEntry::where('business_id', $actor->business_id)->where('sync_key', $key)->first();
            if ($existing) {
                if ($existing->status !== 'posted' || (int) $existing->branch_id !== (int) $purchase->branch_id
                    || $existing->entry_date->toDateString() !== $purchase->purchase_date->toDateString()
                    || abs((float) $existing->total_debit - $amount) > 0.005) {
                    throw ValidationException::withMessages(['accounting' => __('accounting.payables_posted_source_changed')]);
                }

                return $existing;
            }
            app(ChartOfAccountsService::class)->initialize($actor->business_id);
            $accounts = app(ChartOfAccountsService::class)->accounts($actor->business_id)
                ->where('is_group', false)->where('is_active', true);
            $inventory = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $purchase->branch_id)['inventory_asset'] ?? null;
            $capital = $accounts->firstWhere('code', '3100') ?? $accounts->first(fn ($account) => $account->type === AccountType::Equity);
            if (! $inventory || $inventory->type !== AccountType::Asset || ! $capital || $capital->type !== AccountType::Equity) {
                throw ValidationException::withMessages(['accounting' => __('accounting.posting_account_required')]);
            }
            // A historical batch may already be represented by a later manual opening balance.
            // Refuse an automatic backfill in that case instead of counting the stock twice.
            $covered = DB::table('accounting_journal_entries as e')
                ->join('accounting_journal_lines as l', 'l.journal_entry_id', '=', 'e.id')
                ->where('e.business_id', $actor->business_id)->where('l.business_id', $actor->business_id)
                ->where('e.entry_type', 'opening_balance')->where('e.status', 'posted')
                ->where(fn ($q) => $q->where('e.branch_id', $purchase->branch_id)->orWhereNull('e.branch_id'))
                ->whereDate('e.entry_date', '>=', $purchase->purchase_date->toDateString())
                ->where('e.created_at', '>=', $purchase->created_at)
                ->where('l.account_id', $inventory->id)->where('l.debit', '>', 0)->exists();
            if ($covered) {
                throw ValidationException::withMessages(['accounting' => __('accounting.opening_stock_already_covered')]);
            }

            return app(AccountingJournalService::class)->postAutomaticSource($actor, [
                'sync_key' => $key, 'branch_id' => $purchase->branch_id,
                'entry_date' => $purchase->purchase_date->toDateString(),
                'reference' => $purchase->purchase_no,
                'description' => __('accounting.opening_stock_journal', ['no' => $purchase->purchase_no]),
                'lines' => [
                    ['account_id' => $inventory->id, 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $capital->id, 'debit' => 0, 'credit' => $amount],
                ],
            ]);
        });
    }
}
