<?php

namespace App\Services\Tenant\Hr;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Branch;
use App\Models\PayrollPayment;
use App\Models\PayrollApproval;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\AccountingMappingService;
use App\Support\PayrollMoney;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PayrollAccountingService
{
    public function __construct(
        private readonly AccountingJournalService $journals,
        private readonly AccountingMappingService $mappings
    ) {}

    private function resolveBranchId(PayrollRun $run, ?PayrollPayment $payment = null): ?int
    {
        if ($payment && $payment->relationLoaded('item') && $payment->item?->branch_id) {
            return (int) $payment->item->branch_id;
        }
        if ($payment && ! empty($payment->payroll_item_id) && Schema::hasTable('payroll_items')) {
            $itemBranchId = DB::table('payroll_items')
                ->where('business_id', $run->business_id)
                ->where('id', $payment->payroll_item_id)
                ->value('branch_id');
            if ($itemBranchId) {
                return (int) $itemBranchId;
            }
        }
        if ($run->branch_id) {
            return (int) $run->branch_id;
        }
        if ($run->exists && Schema::hasTable('payroll_items')) {
            $itemBranchId = DB::table('payroll_items')
                ->where('business_id', $run->business_id)
                ->where('payroll_run_id', $run->id)
                ->whereNotNull('branch_id')
                ->value('branch_id');
            if ($itemBranchId) {
                return (int) $itemBranchId;
            }
        }
        if (Schema::hasTable('branches')) {
            $defaultBranchId = Branch::where('business_id', $run->business_id)
                ->where('status', 'active')
                ->orderByDesc('is_main')
                ->orderBy('id')
                ->value('id');
            if ($defaultBranchId) {
                return (int) $defaultBranchId;
            }
        }

        return null;
    }

    /**
     * @return array{payroll_payable_account_id: int, deductions_payable_account_id: int}
     */
    public function postAccrual(User $actor, PayrollRun $run): array
    {
        return DB::transaction(fn () => $this->postAccrualWithinTransaction($actor, $run), attempts: 3);
    }

    private function postAccrualWithinTransaction(User $actor, PayrollRun $run): array
    {
        DB::table('businesses')->where('id', $run->business_id)->lockForUpdate()->first();
        $this->assertJournalTables();
        app(\App\Services\Tenant\Accounting\ChartOfAccountsService::class)->ensurePayrollAccounts((int) $run->business_id);

        $expense = null;
        if ($run->expense_account_id) {
            $expense = AccountingAccount::where('business_id', $run->business_id)
                ->whereKey($run->expense_account_id)
                ->where('type', AccountType::Expense->value)
                ->where('is_group', false)
                ->where('is_active', true)
                ->first();
        }
        if (! $expense) {
            $expense = AccountingAccount::where('business_id', $run->business_id)
                ->where('type', AccountType::Expense->value)
                ->where('is_group', false)
                ->where('is_active', true)
                ->orderByRaw("CASE WHEN code = '5220' THEN 0 ELSE 1 END")
                ->orderBy('code')
                ->first();
            if ($expense && Schema::hasColumn('payroll_runs', 'expense_account_id')) {
                $run->forceFill(['expense_account_id' => $expense->id])->save();
            }
        }
        if (! $expense) {
            $this->invalid('expense_account_id', __('hr.payroll_expense_account_required'));
        }

        $mapped = $this->mappings->resolveMappedAccounts((int) $run->business_id, $run->branch_id);
        $payable = $mapped['payroll_payable'] ?? null;
        if (! $payable instanceof AccountingAccount) {
            $payable = AccountingAccount::where('business_id', $run->business_id)
                ->where('type', AccountType::Liability->value)
                ->where('is_group', false)
                ->where('is_active', true)
                ->where('code', '2150')
                ->first();
        }
        $deductionsPayable = $mapped['payroll_deductions_payable'] ?? null;
        if (! $deductionsPayable instanceof AccountingAccount) {
            $deductionsPayable = AccountingAccount::where('business_id', $run->business_id)
                ->where('type', AccountType::Liability->value)
                ->where('is_group', false)
                ->where('is_active', true)
                ->where('code', '2160')
                ->first();
        }
        if (! $payable instanceof AccountingAccount || ! $deductionsPayable instanceof AccountingAccount) {
            $this->invalid('accounting', __('hr.payroll_liability_accounts_required'));
        }

        $gross = (string) $run->total_gross;
        $net = (string) $run->total_net;
        $deductions = (string) $run->total_deductions;
        if (PayrollMoney::compareAmounts($gross, '0.00') <= 0
            || PayrollMoney::compareAmounts($gross, PayrollMoney::add($net, $deductions)) !== 0) {
            $this->invalid('accounting', __('hr.payroll_journal_unbalanced'));
        }

        $loanCredits = app(EmployeeLoanService::class)->recover($run);
        $deductions = PayrollMoney::subtract($deductions, PayrollMoney::sum(array_values($loanCredits)));
        $lines = [[
            'account_id' => $expense->id,
            'description' => __('hr.payroll_salary_expense'),
            'debit' => $gross,
            'credit' => '0.00',
        ]];
        if (PayrollMoney::compareAmounts($net, '0.00') > 0) {
            $lines[] = [
                'account_id' => $payable->id,
                'description' => __('hr.payroll_net_payable'),
                'debit' => '0.00',
                'credit' => $net,
            ];
        }
        if (PayrollMoney::compareAmounts($deductions, '0.00') > 0) {
            $lines[] = [
                'account_id' => $deductionsPayable->id,
                'description' => __('hr.payroll_deductions_payable'),
                'debit' => '0.00',
                'credit' => $deductions,
            ];
        }

        foreach ($loanCredits as $accountId => $amount) {
            $lines[] = [
                'account_id' => $accountId, 'description' => __('hr.loan_recovery'),
                'debit' => '0.00', 'credit' => $amount,
            ];
        }
        $resolvedBranchId = $this->resolveBranchId($run);
        $existingAccrual = AccountingJournalEntry::where('business_id', $run->business_id)
            ->where('sync_key', 'payroll:accrual:'.$run->id)->first();
        $accrualDate = $existingAccrual?->entry_date->toDateString()
            ?? min($run->period->end_date->toDateString(), ($run->approved_at ?? now())->toDateString());

        $this->journals->postAutomaticSource($actor, [
            'sync_key' => 'payroll:accrual:'.$run->id,
            'branch_id' => $resolvedBranchId,
            'entry_date' => $accrualDate,
            'reference' => $run->run_number,
            'description' => __('hr.payroll_accrual_description', ['run' => $run->run_number]),
            'lines' => $lines,
        ]);

        return [
            'expense_account_id' => (int) $expense->id,
            'payroll_payable_account_id' => (int) $payable->id,
            'deductions_payable_account_id' => (int) $deductionsPayable->id,
        ];
    }

    public function postPayment(User $actor, PayrollRun $run, PayrollPayment $payment): AccountingJournalEntry
    {
        $this->assertJournalTables();
        $accrual = AccountingJournalEntry::where('business_id', $run->business_id)
            ->where('sync_key', 'payroll:accrual:'.$run->id)->where('status', 'posted')->first();
        if ($accrual && $payment->payment_date->toDateString() < $accrual->entry_date->toDateString()) {
            throw ValidationException::withMessages(['payment_date' => __('hr.payroll_payment_before_accrual')]);
        }
        app(\App\Services\Tenant\Accounting\ChartOfAccountsService::class)->ensurePayrollAccounts((int) $run->business_id);

        $debitAccountId = $run->payroll_payable_account_id;
        if (! $debitAccountId) {
            $payable = AccountingAccount::where('business_id', $run->business_id)
                ->where('is_group', false)
                ->where('is_active', true)
                ->whereIn('code', ['2150', '5220'])
                ->orderByRaw("CASE WHEN code = '2150' THEN 0 ELSE 1 END")
                ->first();
            if ($payable) {
                $debitAccountId = (int) $payable->id;
                if ($run->exists && Schema::hasColumn('payroll_runs', 'payroll_payable_account_id')) {
                    $run->forceFill(['payroll_payable_account_id' => $debitAccountId])->save();
                }
            }
        }
        if (! $debitAccountId) {
            $this->invalid('accounting', __('hr.payroll_accrual_missing'));
        }

        $cashAccount = null;
        if (! empty($payment->payment_account_id)) {
            $cashAccount = AccountingAccount::where('business_id', $run->business_id)
                ->whereKey($payment->payment_account_id)
                ->where('is_group', false)
                ->where('is_active', true)
                ->first();
        }
        if (! $cashAccount) {
            $channel = $this->mappings->classifyPaymentMethod($payment->payment_method);
            $mapped = $this->mappings->resolveMappedAccounts((int) $run->business_id, $run->branch_id);
            $cashAccount = $mapped['payment_'.$channel] ?? null;
        }
        if (! $cashAccount instanceof AccountingAccount) {
            $cashAccount = AccountingAccount::where('business_id', $run->business_id)
                ->where('type', AccountType::Asset->value)
                ->where('is_group', false)
                ->where('is_active', true)
                ->orderByRaw("CASE WHEN code IN ('1110', '1121', '1131') THEN 0 ELSE 1 END")
                ->orderBy('code')
                ->first();
        }
        if (! $cashAccount instanceof AccountingAccount) {
            $this->invalid('accounting', __('hr.payroll_payment_account_required'));
        }
        if ($payment->exists && empty($payment->payment_account_id) && Schema::hasColumn('payroll_payments', 'payment_account_id')) {
            $payment->forceFill(['payment_account_id' => $cashAccount->id])->save();
        }

        $resolvedBranchId = $this->resolveBranchId($run, $payment);

        return $this->journals->postAutomaticSource($actor, [
            'sync_key' => 'payroll:payment:'.$payment->id,
            'branch_id' => $resolvedBranchId,
            'entry_date' => $payment->payment_date->toDateString(),
            'reference' => $payment->reference ?: $run->run_number,
            'description' => __('hr.payroll_payment_journal_description', ['run' => $run->run_number]),
            'lines' => [
                [
                    'account_id' => $debitAccountId,
                    'description' => __('hr.payroll_net_payable'),
                    'debit' => (string) $payment->amount,
                    'credit' => '0.00',
                ],
                [
                    'account_id' => $cashAccount->id,
                    'description' => __('hr.payroll_payment_account'),
                    'debit' => '0.00',
                    'credit' => (string) $payment->amount,
                ],
            ],
        ]);
    }

    public function correctAccrualDate(User $actor, PayrollRun $run, string $date): AccountingJournalEntry
    {
        abort_unless(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReverseJournals($actor), 403);
        abort_unless((int) $run->business_id === (int) $actor->business_id, 404);

        return DB::transaction(function () use ($actor, $run, $date) {
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            $run = PayrollRun::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($run->id);
            $entry = AccountingJournalEntry::where('business_id', $actor->business_id)
                ->where('sync_key', 'payroll:accrual:'.$run->id)->with('lines')->lockForUpdate()->firstOrFail();
            app(\App\Services\Tenant\Accounting\AccountingBranchScope::class)->authorize($actor, $entry->branch_id);
            if ($entry->entry_date->toDateString() === $date) {
                return $entry;
            }
            // Both periods must be open; retain the original journal and its reversal for audit.
            $this->journals->resolveOpenPeriodForDate($actor->business_id, $date);
            $reason = 'Correct payroll recognition date from '.$entry->entry_date->toDateString().' to '.$date;
            $this->journals->reversePayrollAccrual($actor, $entry->id, [
                'reason' => $reason, 'reversal_date' => $entry->entry_date->toDateString(),
            ]);
            $entry->forceFill(['sync_key' => 'payroll:accrual-history:'.$run->id.':'.$entry->id])->save();
            $replacement = $this->journals->postAutomaticSource($actor, [
                'sync_key' => 'payroll:accrual:'.$run->id, 'branch_id' => $entry->branch_id,
                'entry_date' => $date, 'reference' => $entry->reference,
                'description' => $entry->description.' — '.$reason,
                'lines' => $entry->lines->map(fn ($line) => $line->only(['account_id', 'description', 'debit', 'credit']))->all(),
            ]);
            PayrollApproval::create([
                'business_id' => $run->business_id, 'payroll_run_id' => $run->id,
                'action' => 'accrual_date_corrected', 'acted_by' => $actor->id, 'acted_at' => now(),
                'comments' => $reason.'; journal '.$entry->entry_number.' replaced by '.$replacement->entry_number,
            ]);

            return $replacement;
        }, attempts: 3);
    }

    public function reverseAccrual(User $actor, PayrollRun $run, string $reason): void
    {
        $this->assertJournalTables();
        $entry = AccountingJournalEntry::where('business_id', $run->business_id)
            ->where('sync_key', 'payroll:accrual:'.$run->id)
            ->first();
        if (! $entry || $entry->status === 'reversed') {
            return;
        }

        $this->journals->reversePayrollAccrual($actor, (int) $entry->id, [
            'reason' => $reason,
            'reversal_date' => now()->toDateString(),
        ]);
    }

    private function assertJournalTables(): void
    {
        if (! Schema::hasTable('accounting_journal_entries') || ! Schema::hasTable('accounting_journal_lines')) {
            $this->invalid('accounting', __('hr.payroll_accounting_unavailable'));
        }
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
