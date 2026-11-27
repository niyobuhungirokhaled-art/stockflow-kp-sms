<?php

namespace App\Services\Tenant\Accounting;

use App\Models\User;

class AccountingAccess
{
    public function availableTo(?User $user): bool
    {
        $subscription = $user?->business?->activeSubscription;

        return $subscription
            && ! $subscription->isExpired()
            && strcasecmp(trim((string) $subscription->plan?->name), 'Enterprise') === 0;
    }

    public function canAccessPurchases(?User $user): bool
    {
        return $user && ($user->hasPermission('manage_purchases')
            || ($this->availableTo($user) && ($user->hasPermission('submit_purchase_drafts')
                || $user->hasPermission('receive_purchase_stock'))));
    }

    public function canSubmitPurchaseDraft(?User $user): bool
    {
        return $user && (! $this->availableTo($user) || $user->hasPermission('submit_purchase_drafts'));
    }

    public function canReceivePurchaseStock(?User $user): bool
    {
        return $user && (! $this->availableTo($user) || $user->hasPermission('receive_purchase_stock'));
    }

    public function authorizePurchaseDecision(?User $user, string $status): void
    {
        abort_unless($status === 'active'
            ? $this->canReceivePurchaseStock($user) : $this->canSubmitPurchaseDraft($user),
            403, __('accounting.purchase_decision_permission_required'));
    }

    private function allows(?User $user, array $permissions): bool
    {
        return $this->availableTo($user)
            && collect($permissions)->contains(fn ($permission) => $user->hasPermission($permission));
    }

    public function canView(?User $user): bool
    {
        return $this->allows($user, ['view_chart_of_accounts', 'manage_chart_of_accounts']);
    }

    public function canManage(?User $user): bool
    {
        return $this->allows($user, ['manage_chart_of_accounts']);
    }

    public function canViewCalendar(?User $user): bool
    {
        return $this->allows($user, ['view_financial_periods', 'manage_financial_periods', 'close_financial_periods', 'reopen_financial_periods']);
    }

    public function canManageCalendar(?User $user): bool
    {
        return $this->allows($user, ['manage_financial_periods']);
    }

    public function canCloseCalendar(?User $user): bool
    {
        return $this->allows($user, ['close_financial_periods']);
    }

    public function canReopenCalendar(?User $user): bool
    {
        return $this->allows($user, ['reopen_financial_periods']);
    }

    public function canViewJournals(?User $user): bool
    {
        return $this->allows($user, ['view_journal_entries', 'manage_journal_entries', 'reverse_journal_entries', 'sync_accounting_operations']);
    }

    public function canManageJournals(?User $user): bool
    {
        return $this->allows($user, ['manage_journal_entries']);
    }

    public function canReverseJournals(?User $user): bool
    {
        return $this->allows($user, ['reverse_journal_entries']);
    }

    public function canSyncOperations(?User $user): bool
    {
        return $this->allows($user, ['sync_accounting_operations']);
    }

    public function canViewLedger(?User $user): bool
    {
        return $this->allows($user, ['view_general_ledger']);
    }

    public function canViewStatements(?User $user): bool
    {
        return $this->allows($user, ['view_financial_statements']);
    }

    public function canViewCashBank(?User $user): bool
    {
        return $this->allows($user, ['view_cash_bank', 'manage_cash_bank', 'transfer_cash_bank', 'reconcile_cash_bank']);
    }

    public function canManageCashBank(?User $user): bool
    {
        return $this->allows($user, ['manage_cash_bank']);
    }

    public function canTransferCashBank(?User $user): bool
    {
        return $this->allows($user, ['transfer_cash_bank']);
    }

    public function canReconcileCashBank(?User $user): bool
    {
        return $this->allows($user, ['reconcile_cash_bank']);
    }

    public function canViewMappings(?User $user): bool
    {
        return $this->allows($user, ['view_account_mappings', 'manage_account_mappings']);
    }

    public function canManageMappings(?User $user): bool
    {
        return $this->allows($user, ['manage_account_mappings']);
    }

    public function canViewOpeningBalances(?User $user): bool
    {
        return $this->allows($user, ['view_opening_balances', 'manage_opening_balances']);
    }

    public function canManageOpeningBalances(?User $user): bool
    {
        return $this->allows($user, ['manage_opening_balances']);
    }

    public function canViewPayables(?User $user): bool
    {
        return $this->allows($user, ['view_supplier_payments', 'manage_supplier_payments']);
    }

    public function canManagePayables(?User $user): bool
    {
        return $this->allows($user, ['manage_supplier_payments']);
    }

    public function canViewReceivables(?User $user): bool
    {
        return $this->allows($user, ['view_receivables', 'manage_receivables']);
    }

    public function canManageReceivables(?User $user): bool
    {
        return $this->allows($user, ['manage_receivables']);
    }

    public function canViewLiabilities(?User $user): bool
    {
        return $this->allows($user, ['view_liabilities', 'manage_liabilities']);
    }

    public function canManageLiabilities(?User $user): bool
    {
        return $this->allows($user, ['manage_liabilities']);
    }
}
