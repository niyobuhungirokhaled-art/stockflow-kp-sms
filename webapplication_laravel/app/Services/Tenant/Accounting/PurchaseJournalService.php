<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Business;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PurchaseJournalService
{
    public function enabled(?User $actor): bool
    {
        // Stock-only installations and non-Enterprise businesses keep their existing workflow.
        return $actor && Schema::hasTable('accounting_journal_entries')
            && app(AccountingAccess::class)->availableTo($actor);
    }

    public function lockBusiness(?User $actor): void
    {
        if ($this->enabled($actor)) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
        }
    }

    public function receipt(
        User $actor,
        Purchase $purchase,
        bool $newPurchase = false,
        ?int $debitAccountId = null,
        ?int $creditAccountId = null,
    ): ?AccountingJournalEntry {
        if (! $this->enabled($actor) || $purchase->store_status !== 'active'
            || str_starts_with((string) $purchase->purchase_no, 'OPEN-')
            || str_starts_with((string) $purchase->purchase_no, 'IMP-')) {
            return null;
        }
        abort_unless((int) $actor->business_id === (int) $purchase->business_id, 403);

        return DB::transaction(function () use ($actor, $purchase, $newPurchase, $debitAccountId, $creditAccountId) {
            $this->lockBusiness($actor);
            $key = 'payables:purchase:'.$purchase->id;
            $existing = AccountingJournalEntry::where('business_id', $actor->business_id)->where('sync_key', $key)->first();
            if ($existing) {
                $discountChange = $this->discountAdjustments($purchase->business_id)?->where('purchase_id', $purchase->id)
                    ->selectRaw('COALESCE(SUM(new_total - old_total), 0) as total_delta')->value('total_delta') ?? 0;
                if ($existing->status !== 'posted' || $existing->entry_date->toDateString() !== $purchase->purchase_date->toDateString()
                    || (int) $existing->branch_id !== (int) $purchase->branch_id
                    || abs((float) $existing->total_debit + (float) $discountChange - (float) $purchase->total) > 0.005) {
                    throw ValidationException::withMessages(['purchase' => __('accounting.payables_posted_source_changed')]);
                }

                return $existing;
            }
            // Historical receipts already included in a summary remain there. Their NEW payments
            // get dated entries below, and are removed from that summary's cash/AP calculation.
            if (! $newPurchase && ($legacy = $this->legacyReceipt($purchase))) {
                return $legacy;
            }
            $amount = round((float) $purchase->total, 2);
            if ($amount <= 0) {
                return null;
            }
            app(ChartOfAccountsService::class)->initialize($actor->business_id);
            $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $purchase->branch_id);
            $debit = $this->resolveSelectedOrMappedAccount(
                (int) $actor->business_id,
                $debitAccountId,
                $mapped,
                'inventory_asset',
                [AccountType::Asset]
            );
            if ((int) $debit->id !== (int) ($mapped['inventory_asset']?->id ?? 0)) {
                throw ValidationException::withMessages(['receipt_debit_account_id' => __('accounting.stock_receipt_inventory_required')]);
            }
            $credit = $this->resolveSelectedOrMappedAccount(
                (int) $actor->business_id,
                $creditAccountId,
                $mapped,
                'accounts_payable',
                [AccountType::Liability]
            );
            if ((int) $debit->id === (int) $credit->id) {
                throw ValidationException::withMessages([
                    'credit_account_id' => __('accounting.payables_same_debit_credit_error'),
                ]);
            }

            $entry = app(AccountingJournalService::class)->postAutomaticSource($actor, [
                'sync_key' => $key, 'branch_id' => $purchase->branch_id,
                'entry_date' => $purchase->purchase_date->toDateString(),
                'reference' => (string) $purchase->purchase_no,
                'description' => __('accounting.payables_receipt_journal', ['no' => $purchase->purchase_no]),
                'lines' => [
                    ['account_id' => $debit->id, 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $credit->id, 'debit' => 0, 'credit' => $amount],
                ],
            ]);
            return $entry;
        });
    }

    public function initialPayments(User $actor, Purchase $purchase): void
    {
        $receipt = $this->receipt($actor, $purchase);
        if (! $receipt || $receipt->sync_key !== 'payables:purchase:'.$purchase->id) {
            return;
        }
        foreach ($purchase->payments()->get() as $payment) {
            $this->payment($actor, $purchase, $payment);
        }
    }

    public function payment(
        User $actor,
        Purchase $purchase,
        Payment $payment,
        ?int $debitAccountId = null,
        ?int $creditAccountId = null,
        ?string $fundingScope = null,
        ?int $fundingBranchId = null,
    ): ?AccountingJournalEntry {
        if (! $this->enabled($actor)) {
            return null;
        }
        abort_unless((int) $actor->business_id === (int) $purchase->business_id
            && (int) $payment->business_id === (int) $purchase->business_id
            && (int) $payment->branch_id === (int) $purchase->branch_id
            && (int) $payment->payable_id === (int) $purchase->id
            && in_array($payment->payable_type, [Purchase::class, (new Purchase)->getMorphClass(), 'purchase'], true), 403);

        return DB::transaction(function () use ($actor, $purchase, $payment, $debitAccountId, $creditAccountId, $fundingScope, $fundingBranchId) {
            $this->lockBusiness($actor);
            $payment = Payment::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($payment->id);
            if ((float) $payment->amount <= 0 || $payment->reversal_of_payment_id !== null
                || (Schema::hasColumn('payments', 'reversal_of_payment_id') && $payment->reversal()->exists())) {
                throw ValidationException::withMessages(['payment' => __('accounting.purchase_payment_already_reversed')]);
            }
            $fundingScope ??= $payment->funding_scope;
            $creditAccountId ??= $payment->funding_account_id;
            $fundingBranchId ??= $payment->funding_branch_id;
            if (! $this->receipt($actor, $purchase)) {
                throw ValidationException::withMessages(['purchase' => __('accounting.payables_receipt_required')]);
            }
            $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $purchase->branch_id);
            $method = strtolower(trim((string) $payment->method));
            $channel = app(AccountingMappingService::class)->classifyPaymentMethod($payment->method);
            if ($method === '' || ($channel === 'cash' && ! str_contains($method, 'cash'))) {
                throw ValidationException::withMessages(['method' => 'A verified Cash, Bank or Mobile Money payment method is required before posting a supplier payment.']);
            }
            $debit = $this->resolveSelectedOrMappedAccount(
                (int) $actor->business_id,
                $debitAccountId,
                $mapped,
                'accounts_payable',
                [AccountType::Liability]
            );
            $credit = $this->resolveSelectedOrMappedAccount(
                (int) $actor->business_id,
                $creditAccountId,
                $mapped,
                'payment_'.$channel,
                [AccountType::Asset]
            );
            if ((int) $debit->id === (int) $credit->id) {
                throw ValidationException::withMessages([
                    'credit_account_id' => __('accounting.payables_same_debit_credit_error'),
                ]);
            }
            $amount = round((float) $payment->amount, 2);

            if ($fundingScope !== null && $payment->funding_scope === null && $fundingBranchId === null) {
                $registration = \App\Models\CashBankAccount::where('business_id', $actor->business_id)->where('account_id', $credit->id)->first();
                if ($registration?->sharing_configured) {
                    $fundingBranchId = $registration->owner_branch_id ? (int) $registration->owner_branch_id : null;
                }
            }
            if ($fundingScope !== null) {
                app(BranchFundingService::class)->validateSource($actor, $purchase, $payment, $credit, $fundingScope, $fundingBranchId);
                $existing = AccountingJournalEntry::where('business_id', $actor->business_id)
                    ->where('sync_key', 'payables:payment:'.$payment->id)->with('lines')->first();
                if ($existing && (! $existing->lines->contains(fn ($line) => (int) $line->account_id === (int) $credit->id
                    && abs((float) $line->credit - $amount) < 0.005)
                    || ! $existing->lines->contains(fn ($line) => (int) $line->account_id === (int) $debit->id
                        && abs((float) $line->debit - $amount) < 0.005))) {
                    throw ValidationException::withMessages(['credit_account_id' => __('accounting.payables_posted_source_changed')]);
                }
            }

            $entry = app(AccountingJournalService::class)->postAutomaticSource($actor, [
                'sync_key' => 'payables:payment:'.$payment->id, 'branch_id' => $purchase->branch_id,
                'entry_date' => CarbonImmutable::parse($payment->paid_at)->toDateString(),
                'reference' => (string) $purchase->purchase_no,
                'description' => __('accounting.payables_payment_journal', ['no' => $purchase->purchase_no, 'method' => $payment->method]),
                'lines' => [
                    ['account_id' => $debit->id, 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $credit->id, 'debit' => 0, 'credit' => $amount],
                ],
            ]);
            if ($fundingScope !== null) {
                if (in_array($fundingScope, ['company', 'other_branch'], true)) {
                    app(BranchFundingService::class)->allocateCompanyPayment($actor, $payment, $entry, $credit, $fundingBranchId);
                }
                $payment->forceFill(['funding_scope' => $fundingScope, 'funding_account_id' => $credit->id,
                    'funding_branch_id' => $fundingBranchId])->save();
            }

            return $entry;
        });
    }

    public function postReceipt(
        User $actor,
        Purchase $purchase,
        bool $newPurchase = false,
        ?int $debitAccountId = null,
        ?int $creditAccountId = null,
    ): ?AccountingJournalEntry {
        return $this->receipt($actor, $purchase, $newPurchase, $debitAccountId, $creditAccountId);
    }

    public function postPayment(
        User $actor,
        Purchase $purchase,
        Payment $payment,
        ?int $debitAccountId = null,
        ?int $creditAccountId = null,
        ?string $fundingScope = null,
        ?int $fundingBranchId = null,
    ): ?AccountingJournalEntry {
        return $this->payment($actor, $purchase, $payment, $debitAccountId, $creditAccountId, $fundingScope, $fundingBranchId);
    }

    public function legacyQuery(int $businessId): Builder
    {
        return DB::table('purchases')->where('business_id', $businessId)
            ->when(config('accounting.purchase_sync_require_named_supplier'), fn ($query) => $query
                ->whereExists(fn ($supplier) => $supplier->selectRaw('1')->from('suppliers')
                    ->whereColumn('suppliers.id', 'purchases.supplier_id')
                    ->whereColumn('suppliers.business_id', 'purchases.business_id')
                    ->whereRaw("TRIM(COALESCE(suppliers.name, '')) <> ''")))
            ->whereNotIn('id', $this->sourceIds($businessId, 'payables:purchase:'))
            ->where(fn ($query) => $query->whereNull('purchase_no')->orWhere(fn ($number) => $number
                ->where('purchase_no', 'not like', 'OPEN-%')->where('purchase_no', 'not like', 'IMP-%')));
    }

    public function assertCanDelete(Purchase $purchase): void
    {
        if (! Schema::hasTable('accounting_journal_entries')) {
            return;
        }
        $paymentKeys = $purchase->payments()->pluck('id')->map(fn ($id) => 'payables:payment:'.$id);
        if (AccountingJournalEntry::where('business_id', $purchase->business_id)
            ->where(fn ($q) => $q->where('sync_key', 'payables:purchase:'.$purchase->id)
                ->orWhere('sync_key', 'inventory:opening:'.$purchase->id)->orWhereIn('sync_key', $paymentKeys))->exists()) {
            throw ValidationException::withMessages(['purchase' => __('accounting.payables_purchase_delete_blocked')]);
        }
    }

    public function paymentIds(int $businessId): array
    {
        return $this->sourceIds($businessId, 'payables:payment:');
    }

    public function adjustLegacyPaidAmounts(int $businessId, Collection $rows): Collection
    {
        if ($rows->isEmpty() || ! Schema::hasTable('payments')) {
            return $rows;
        }
        $postedPayments = DB::table('payments')->where('business_id', $businessId)
            ->whereIn('id', $this->paymentIds($businessId))->whereIn('payable_id', $rows->pluck('id'))
            ->selectRaw('payable_id, SUM(amount) as posted_amount')->groupBy('payable_id')->pluck('posted_amount', 'payable_id');

        $discounts = $this->discountAdjustments($businessId)?->whereIn('purchase_id', $rows->pluck('id'))
            ->selectRaw('purchase_id, SUM(new_total - old_total) as total_delta')->groupBy('purchase_id')->pluck('total_delta', 'purchase_id') ?? collect();

        return $rows->map(function ($row) use ($postedPayments, $discounts) {
            $row->paid_amount = max(0, round((float) $row->paid_amount - (float) ($postedPayments[$row->id] ?? 0), 2));
            $row->total = round((float) $row->total - (float) ($discounts[$row->id] ?? 0), 2);

            return $row;
        });
    }

    public function legacyTotals(int $businessId, string $start, string $end, ?int $branchId, bool $strict = false): object
    {
        $query = $this->legacyQuery($businessId)->where('store_status', 'active')
            ->whereDate('purchase_date', '>=', $start)->whereDate('purchase_date', '<=', $end)
            ->where(fn ($q) => $q->whereNull('purchase_no')->orWhere('purchase_no', 'not like', 'OPEN-%'));
        if ($branchId !== null) {
            $query->where('branch_id', $branchId);
        } elseif ($strict) {
            $query->whereNull('branch_id');
        }
        $rows = $this->adjustLegacyPaidAmounts($businessId, $query->get());

        return (object) ['total_purchases' => $rows->sum('total'), 'total_paid' => $rows->sum('paid_amount')];
    }

    private function sourceIds(int $businessId, string $prefix): array
    {
        return AccountingJournalEntry::where('business_id', $businessId)->where('sync_key', 'like', $prefix.'%')
            ->pluck('sync_key')->map(fn ($key) => (int) substr($key, strlen($prefix)))->all();
    }

    private function discountAdjustments(int $businessId): ?Builder
    {
        if (! Schema::hasTable('purchase_discount_adjustments')) {
            return null;
        }
        $ids = AccountingJournalEntry::where('business_id', $businessId)->where('sync_key', 'like', 'payables:discount:%')
            ->pluck('sync_key')->map(fn ($key) => (int) substr($key, strrpos($key, ':') + 1));

        return DB::table('purchase_discount_adjustments')->where('business_id', $businessId)->whereIn('id', $ids);
    }

    private function refreshLegacySummary(Purchase $purchase, int $actorId): void
    {
        $legacy = AccountingJournalEntry::where('business_id', $purchase->business_id)
            ->where('sync_key', 'like', 'sync:purchases:%')->where('status', 'posted')
            ->whereHas('period', fn ($q) => $q->where('status', 'open')
                ->whereDate('starts_on', '<=', $purchase->purchase_date->toDateString())
                ->whereDate('ends_on', '>=', $purchase->purchase_date->toDateString())
                ->whereHas('fiscalYear', fn ($year) => $year->where('status', 'open')))
            ->first();
        if ($legacy) {
            app(OpeningBalanceService::class)->refreshPurchaseJournalSummary($purchase->business_id, $actorId, $legacy->period_id);
        }
    }

    private function legacyReceipt(Purchase $purchase): ?AccountingJournalEntry
    {
        return AccountingJournalEntry::where('business_id', $purchase->business_id)
            ->where('sync_key', 'like', 'sync:purchases:%')->where('status', 'posted')
            ->whereHas('period', fn ($q) => $q->whereDate('starts_on', '<=', $purchase->purchase_date->toDateString())
                ->whereDate('ends_on', '>=', $purchase->purchase_date->toDateString()))
            ->where(function ($q) use ($purchase) {
                $q->where('branch_id', $purchase->branch_id)
                    ->orWhere(fn ($all) => $all->whereNull('branch_id')->where('sync_key', 'like', '%:branch:all'));
            })
            ->when($purchase->created_at, fn ($q) => $q->where('created_at', '>=', $purchase->created_at))
            ->first();
    }

    private function resolveSelectedOrMappedAccount(
        int $businessId,
        ?int $selectedAccountId,
        array $mapped,
        string $fallbackKey,
        array $fallbackTypes,
    ): AccountingAccount {
        if ($selectedAccountId !== null && $selectedAccountId > 0) {
            $selected = AccountingAccount::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->where('is_group', false)
                ->find($selectedAccountId);

            if (! $selected) {
                throw ValidationException::withMessages([
                    'account_id' => __('accounting.payables_invalid_selected_account'),
                ]);
            }

            return $selected;
        }

        return $this->account($mapped, $fallbackKey, $fallbackTypes);
    }

    private function account(array $mapped, string $key, array $types): AccountingAccount
    {
        $account = $mapped[$key] ?? null;
        if (! $account || ! $account->is_active || $account->is_group || ! in_array($account->type, $types, true)) {
            throw ValidationException::withMessages(['accounting' => __('accounting.payables_mapping_required', ['mapping' => $key])]);
        }

        return $account;
    }
}
