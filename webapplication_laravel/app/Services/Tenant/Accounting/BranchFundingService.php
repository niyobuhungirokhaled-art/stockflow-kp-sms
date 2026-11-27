<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Branch;
use App\Models\CashBankAccount;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class BranchFundingService
{
    public const CLEARING_CODE = '1170';
    public const CLEARING_DESCRIPTION = 'Internal Head Office / Branch clearing; paired allocations eliminate within this business.';

    public static function isClearingAccount(AccountingAccount $account): bool
    {
        return $account->code === self::CLEARING_CODE && $account->description === self::CLEARING_DESCRIPTION;
    }

    public function paymentAccounts(int $businessId): Collection
    {
        $accounts = AccountingAccount::where('business_id', $businessId)->get()->keyBy('id');
        $registered = Schema::hasTable('cash_bank_accounts')
            ? CashBankAccount::where('business_id', $businessId)
                ->when(Schema::hasTable('cash_bank_account_branches'), fn ($q) => $q->with('allowedBranches'))
                ->get()->keyBy('account_id') : collect();
        $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($businessId);

        return $accounts->filter(function ($account) use ($accounts, $registered, $mapped) {
            if (! $account->is_active || $account->is_group || $account->type !== AccountType::Asset
                || $account->normal_balance !== 'debit' || $account->code === self::CLEARING_CODE
                || $registered->get($account->id)?->is_active === false) {
                return false;
            }
            $channel = $registered->get($account->id)?->type;
            foreach (['cash', 'bank', 'mobile'] as $type) {
                if ((int) ($mapped['payment_'.$type]?->id ?? 0) === (int) $account->id) {
                    $channel ??= $type;
                }
            }
            $cursor = $account;
            $seen = [];
            while (! $channel && $cursor && ! isset($seen[$cursor->id])) {
                $seen[$cursor->id] = true;
                $channel = match ($cursor->code) {
                    '1110' => 'cash', '1120' => 'bank', '1130' => 'mobile', default => null,
                };
                $cursor = $accounts->get($cursor->parent_id);
            }
            $account->setAttribute('payment_channel', $channel);
            $account->setAttribute('responsible_branch_id', $registered->get($account->id)?->branch_id);
            $account->setAttribute('has_registration', $registered->has($account->id));
            $registration = $registered->get($account->id);
            $account->setAttribute('funding_display_name', $registration?->name ?? $account->name);
            $account->setAttribute('sharing_configured', (bool) $registration?->sharing_configured);
            $account->setAttribute('funding_owner_branch_id', $registration?->owner_branch_id);
            $account->setAttribute('allowed_branch_ids', $registration?->sharing_configured
                ? $registration->allowedBranches->where('business_id', $account->business_id)->pluck('id')->map(fn ($id) => (int) $id)->all() : []);

            return $channel !== null;
        })->sortBy('code')->values();
    }

    public function availableAccounts(User $actor): Collection
    {
        $assigned = $actor->isBusinessOwner() ? null : $actor->assignedBranchIds();

        return $this->paymentAccounts((int) $actor->business_id)
            ->filter(fn ($account) => $account->sharing_configured && $account->allowed_branch_ids
                && ($assigned === null || array_intersect($assigned, $account->allowed_branch_ids)))->values();
    }

    /** Supplier payments can select existing cash/bank ledgers without a sharing setup. */
    public function availablePurchaseAccounts(User $actor): Collection
    {
        $owner = $actor->isBusinessOwner();
        $branches = Branch::where('business_id', $actor->business_id)->pluck('id')
            ->map(fn ($id) => (int) $id)->all();
        $assigned = $owner ? $branches : $actor->assignedBranchIds();

        return $this->paymentAccounts((int) $actor->business_id)->filter(function ($account) use ($branches, $assigned) {
            if (! $account->sharing_configured) {
                // Registered branch accounts retain their ownership; unassigned ledgers
                // are standard business payment accounts available across assigned branches.
                $branchId = $account->responsible_branch_id;
                $account->setAttribute('allowed_branch_ids', $branchId ? [(int) $branchId] : $branches);
            }

            return (bool) array_intersect($assigned, $account->allowed_branch_ids);
        })->values();
    }

    /** Derive all posting details server-side from the selected account and the purchase branch. */
    public function sourceForPurchase(User $actor, Purchase $purchase, int $accountId): array
    {
        abort_unless((int) $purchase->business_id === (int) $actor->business_id, 403);
        return $this->sourceForBranch($actor, (int) $purchase->branch_id, $accountId);
    }

    public function sourceForBranch(User $actor, int $branchId, int $accountId): array
    {
        app(AccountingBranchScope::class)->authorize($actor, $branchId);
        $account = $this->availablePurchaseAccounts($actor)->firstWhere('id', $accountId);
        if (! $account || ! in_array($branchId, $account->allowed_branch_ids, true)) {
            $this->invalid('credit_account_id', 'sharing_account_unavailable');
        }
        $ownerId = $account->sharing_configured ? $account->funding_owner_branch_id : $account->responsible_branch_id;
        $owner = $ownerId ? (int) $ownerId : null;
        if (! $account->sharing_configured && $owner === null) {
            $owner = $branchId;
        }

        return [
            'credit_account_id' => $account->id,
            'method' => $account->payment_channel === 'mobile' ? 'mobile_money' : $account->payment_channel,
            'funding_scope' => $owner === null ? 'company' : ($owner === $branchId ? 'branch' : 'other_branch'),
            'funding_branch_id' => $owner,
        ];
    }

    public function validateSource(User $actor, Purchase $purchase, Payment $payment, AccountingAccount $account, string $scope, ?int $ownerBranchId = null): void
    {
        if (! in_array($scope, ['company', 'branch', 'other_branch'], true) || ! $purchase->branch_id) {
            $this->invalid('funding_scope', 'funding_invalid_scope');
        }
        abort_unless($actor->isBusinessOwner() || in_array((int) $purchase->branch_id, $actor->assignedBranchIds(), true), 403);
        if ($payment->funding_scope !== null) {
            if ($payment->funding_scope !== $scope || (int) $payment->funding_account_id !== (int) $account->id
                || (int) $payment->funding_branch_id !== (int) $ownerBranchId) {
                $this->invalid('funding_scope', 'payables_posted_source_changed');
            }
            // Later account-responsibility changes never reassign an already classified payment.
            return;
        }
        $source = $this->paymentAccounts((int) $actor->business_id)->firstWhere('id', $account->id);
        $channel = app(AccountingMappingService::class)->classifyPaymentMethod($payment->method);
        if (! $source || $source->payment_channel !== $channel) {
            $this->invalid('credit_account_id', 'funding_invalid_account');
        }
        if ($source->sharing_configured) {
            $expected = $this->sourceForPurchase($actor, $purchase, $account->id);
            if ($expected['funding_scope'] !== $scope || $expected['funding_branch_id'] !== $ownerBranchId) {
                $this->invalid('funding_scope', 'funding_ownership_mismatch');
            }
            return;
        }
        // Unconfigured historical accounts still require explicit owner review.
        abort_if($scope === 'company' && ! $actor->isBusinessOwner(), 403);
        if ($scope === 'other_branch') {
            $this->invalid('funding_scope', 'sharing_account_unavailable');
        }
        if ($source->has_registration && ($scope === 'company'
            ? $source->responsible_branch_id !== null
            : (int) $source->responsible_branch_id !== (int) $purchase->branch_id)) {
            $this->invalid('funding_scope', 'funding_ownership_mismatch');
        }
    }

    /** Append balanced corrections; never rewrite the original supplier payment. Caller holds the business lock. */
    public function allocateCompanyPayment(User $actor, Payment $payment, AccountingJournalEntry $source, AccountingAccount $bank, ?int $ownerBranchId = null): void
    {
        $clearing = AccountingAccount::where('business_id', $actor->business_id)->where('code', self::CLEARING_CODE)->first();
        if (! $clearing) {
            $parent = AccountingAccount::where('business_id', $actor->business_id)->where('code', '1100')->firstOrFail();
            $clearing = new AccountingAccount;
            $clearing->forceFill([
                'business_id' => $actor->business_id, 'code' => self::CLEARING_CODE,
                'name' => 'Head Office / Branch Current Account', 'parent_id' => $parent->id,
                'description' => self::CLEARING_DESCRIPTION,
                'type' => AccountType::Asset, 'normal_balance' => 'debit',
                'is_group' => false, 'is_active' => true, 'is_system' => false,
            ])->save();
        }
        if (! self::isClearingAccount($clearing) || $clearing->type !== AccountType::Asset || $clearing->is_group || ! $clearing->is_active
            || $clearing->normal_balance !== 'debit' || $bank->id === $clearing->id) {
            $this->invalid('accounting', 'funding_clearing_invalid');
        }
        $amount = (float) $payment->amount;
        $common = [
            'entry_date' => $source->entry_date->toDateString(), 'reference' => $source->reference,
            'description' => __($ownerBranchId ? 'accounting.sharing_branch_journal' : 'accounting.funding_journal', ['no' => $source->reference, 'payment' => $payment->id]),
        ];
        $journals = app(AccountingJournalService::class);
        $journals->postAutomaticSource($actor, $common + [
            'sync_key' => 'payables:allocation:'.$payment->id, 'branch_id' => $source->branch_id,
            'lines' => [
                ['account_id' => $bank->id, 'debit' => $amount, 'credit' => 0],
                ['account_id' => $clearing->id, 'debit' => 0, 'credit' => $amount],
            ],
        ]);
        $journals->postAutomaticSource($actor, $common + [
            'sync_key' => 'payables:funding:'.$payment->id, 'branch_id' => $ownerBranchId,
            'lines' => [
                ['account_id' => $clearing->id, 'debit' => $amount, 'credit' => 0],
                ['account_id' => $bank->id, 'debit' => 0, 'credit' => $amount],
            ],
        ]);
    }

    private function invalid(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('accounting.'.$key)]);
    }
}
