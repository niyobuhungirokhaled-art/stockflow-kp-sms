<?php

namespace App\Services\Tenant\Hr;

use App\Models\AccountingAccount;
use App\Models\EmployeeLoan;
use App\Models\EmployeeLoanPayment;
use App\Models\EmployeeLoanRepayment;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\BranchFundingService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Support\PayrollMoney;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EmployeeLoanService
{
    public function ensureInterestColumns(): void
    {
        if (! Schema::hasTable('employee_loans') || Schema::hasColumn('employee_loans', 'interest_rate')) {
            return;
        }
        Schema::table('employee_loans', function (\Illuminate\Database\Schema\Blueprint $table) {
            if (! Schema::hasColumn('employee_loans', 'interest_rate')) {
                $table->decimal('interest_rate', 8, 2)->default(0)->after('principal_amount');
            }
            if (! Schema::hasColumn('employee_loans', 'interest_amount')) {
                $table->decimal('interest_amount', 18, 2)->default(0)->after('interest_rate');
            }
            if (! Schema::hasColumn('employee_loans', 'total_payable')) {
                $table->decimal('total_payable', 18, 2)->default(0)->after('interest_amount');
            }
            if (! Schema::hasColumn('employee_loans', 'interest_account_id')) {
                $table->unsignedBigInteger('interest_account_id')->nullable()->after('receivable_account_id');
            }
        });
    }

    public function interestAccount(int $businessId): AccountingAccount
    {
        app(ChartOfAccountsService::class)->initialize($businessId);
        $account = AccountingAccount::firstOrNew(['business_id' => $businessId, 'code' => '4210']);
        if (! $account->exists) {
            $account->forceFill([
                'business_id' => $businessId, 'name' => 'Staff Loan Interest Income', 'type' => 'income',
                'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
                'is_system' => false,
                'parent_id' => AccountingAccount::where('business_id', $businessId)->where('code', '4000')->value('id'),
            ])->save();
        }

        return $account;
    }

    /**
     * @return array{0: string, 1: string, 2: string} [interestRate, interestAmount, totalPayable]
     */
    private function resolveInterest(string $principal, array $data, ?EmployeeLoan $existing = null): array
    {
        $hasRate = array_key_exists('interest_rate', $data) && $data['interest_rate'] !== null && $data['interest_rate'] !== '';
        $hasAmount = array_key_exists('interest_amount', $data) && $data['interest_amount'] !== null && $data['interest_amount'] !== '';

        $rate = $hasRate
            ? PayrollMoney::decimal(PayrollMoney::minorUnits($data['interest_rate']))
            : (string) ($existing?->interest_rate ?? '0.00');

        if ($hasAmount && (! $hasRate || (float) $data['interest_amount'] > 0 || (float) $rate <= 0)) {
            $amount = PayrollMoney::decimal(PayrollMoney::minorUnits($data['interest_amount']));
            if (! $hasRate && PayrollMoney::compareAmounts($principal, '0.00') > 0 && PayrollMoney::compareAmounts($amount, '0.00') > 0) {
                $rate = number_format(((float) $amount / (float) $principal) * 100, 2, '.', '');
            }
        } elseif (PayrollMoney::compareAmounts($rate, '0.00') > 0) {
            $amount = PayrollMoney::decimal((int) round(PayrollMoney::minorUnits($principal) * ((float) $rate / 100.0)));
        } else {
            $amount = $hasRate ? '0.00' : (string) ($existing?->interest_amount ?? '0.00');
        }

        if (PayrollMoney::compareAmounts($rate, '0.00') < 0 || PayrollMoney::compareAmounts($amount, '0.00') < 0) {
            $this->invalid('loan_amount_invalid');
        }

        $totalPayable = PayrollMoney::add($principal, $amount);

        return [$rate, $amount, $totalPayable];
    }

    public function receivableAccount(int $businessId): AccountingAccount
    {
        app(ChartOfAccountsService::class)->initialize($businessId);
        $account = AccountingAccount::firstOrNew(['business_id' => $businessId, 'code' => '1145']);
        if (! $account->exists) {
            $account->forceFill([
                'business_id' => $businessId, 'name' => 'Staff Loans & Advances Receivable', 'type' => 'asset',
                'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
                'is_system' => false,
                'parent_id' => AccountingAccount::where('business_id', $businessId)->where('code', '1100')->value('id'),
            ])->save();
        }
        if ($account->type->value !== 'asset' || $account->is_group || ! $account->is_active) {
            $this->invalid('loan_receivable_invalid');
        }

        return $account;
    }

    public function paymentAccounts(User $actor, ?int $branchId): Collection
    {
        app(ChartOfAccountsService::class)->initialize((int) $actor->business_id);

        return app(BranchFundingService::class)
            ->availablePurchaseAccounts($actor)
            ->filter(fn ($account) => $branchId !== null
                ? in_array($branchId, $account->allowed_branch_ids, true)
                : ($actor->isBusinessOwner() && ! $account->responsible_branch_id && ! $account->sharing_configured))
            ->values();
    }

    public function request(User $actor, array $data): EmployeeLoan
    {
        abort_unless(app(EmployeeLoanAccess::class)->canManage($actor), 403);
        $this->ensureInterestColumns();

        return DB::transaction(function () use ($actor, $data) {
            $employee = User::where('business_id', $actor->business_id)->staff()
                ->where('status', 'active')->whereKey($data['user_id'])->lockForUpdate()->firstOrFail();
            abort_unless(app(EmployeeLoanAccess::class)->canAccessBranch($actor, $employee->branch_id), 403);
            $principal = PayrollMoney::decimal(PayrollMoney::minorUnits($data['principal_amount']));
            [$interestRate, $interestAmount, $totalPayable] = $this->resolveInterest($principal, $data);
            $installment = $data['kind'] === 'advance'
                ? $totalPayable
                : PayrollMoney::decimal(PayrollMoney::minorUnits($data['monthly_installment']));
            if (PayrollMoney::compareAmounts($principal, '0.00') <= 0
                || PayrollMoney::compareAmounts($installment, '0.00') <= 0
                || PayrollMoney::compareAmounts($installment, $totalPayable) > 0) {
                $this->invalid('loan_amount_invalid');
            }

            return EmployeeLoan::create([
                'business_id' => $actor->business_id, 'user_id' => $employee->id,
                'branch_id' => $employee->branch_id, 'kind' => $data['kind'],
                'principal_amount' => $principal, 'interest_rate' => $interestRate,
                'interest_amount' => $interestAmount, 'total_payable' => $totalPayable,
                'monthly_installment' => $installment,
                'remaining_balance' => '0.00', 'start_date' => $data['start_date'],
                'reason' => $data['reason'], 'status' => 'pending_approval', 'created_by' => $actor->id,
            ]);
        }, attempts: 3);
    }

    public function disburse(User $actor, EmployeeLoan $loan, array $data): EmployeeLoan
    {
        abort_unless(app(EmployeeLoanAccess::class)->canDisburse($actor), 403);
        $this->ensureInterestColumns();

        return DB::transaction(function () use ($actor, $loan, $data) {
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            $loan = $this->lockLoan($actor, $loan);
            if ($loan->status !== 'pending_approval') {
                $this->invalid('loan_invalid_transition');
            }
            $cash = $this->paymentAccounts($actor, $loan->branch_id)->firstWhere('id', (int) $data['payment_account_id']);
            if (! $cash) {
                $this->invalid('loan_payment_account_invalid');
            }
            $principal = (string) $loan->principal_amount;
            [$interestRate, $interestAmount, $totalPayable] = $this->resolveInterest($principal, $data, $loan);
            $installment = $loan->kind === 'advance'
                ? $totalPayable
                : (! empty($data['monthly_installment'])
                    ? PayrollMoney::decimal(PayrollMoney::minorUnits($data['monthly_installment']))
                    : (string) $loan->monthly_installment);
            if (PayrollMoney::compareAmounts($installment, '0.00') <= 0
                || PayrollMoney::compareAmounts($installment, $totalPayable) > 0) {
                $this->invalid('loan_amount_invalid');
            }

            $receivable = $this->receivableAccount((int) $actor->business_id);
            $interestAcc = PayrollMoney::compareAmounts($interestAmount, '0.00') > 0
                ? $this->interestAccount((int) $actor->business_id)
                : null;

            $lines = [
                ['account_id' => $receivable->id, 'debit' => $totalPayable, 'credit' => '0.00'],
                ['account_id' => $cash->id, 'debit' => '0.00', 'credit' => $principal],
            ];
            if ($interestAcc) {
                $lines[] = ['account_id' => $interestAcc->id, 'debit' => '0.00', 'credit' => $interestAmount];
            }

            app(AccountingJournalService::class)->postAutomaticSource($actor, [
                'sync_key' => 'employee-loans:disbursement:'.$loan->id,
                'branch_id' => $loan->branch_id, 'entry_date' => $data['disbursed_at'],
                'reference' => $data['reference'] ?? 'EL-'.$loan->id,
                'description' => __('hr.loan_disbursement').' #'.$loan->id,
                'lines' => $lines,
            ]);
            $loan->update([
                'status' => 'active',
                'interest_rate' => $interestRate,
                'interest_amount' => $interestAmount,
                'total_payable' => $totalPayable,
                'monthly_installment' => $installment,
                'remaining_balance' => $totalPayable,
                'approved_by' => $actor->id, 'approved_at' => now(),
                'disbursed_at' => $data['disbursed_at'], 'payment_account_id' => $cash->id,
                'receivable_account_id' => $receivable->id,
                'interest_account_id' => $interestAcc?->id,
                'reference' => $data['reference'] ?? null,
            ]);

            return $loan->fresh();
        }, attempts: 3);
    }

    public function updateInterest(User $actor, EmployeeLoan $loan, array $data): EmployeeLoan
    {
        abort_unless(app(EmployeeLoanAccess::class)->canDisburse($actor), 403);
        $this->ensureInterestColumns();

        return DB::transaction(function () use ($actor, $loan, $data) {
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            $loan = $this->lockLoan($actor, $loan);
            if (! in_array($loan->status, ['pending_approval', 'active'], true)) {
                $this->invalid('loan_invalid_transition');
            }

            $principal = (string) $loan->principal_amount;
            [$interestRate, $interestAmount, $totalPayable] = $this->resolveInterest($principal, $data, $loan);
            $installment = $loan->kind === 'advance'
                ? $totalPayable
                : (! empty($data['monthly_installment'])
                    ? PayrollMoney::decimal(PayrollMoney::minorUnits($data['monthly_installment']))
                    : (string) $loan->monthly_installment);

            if (PayrollMoney::compareAmounts($installment, '0.00') <= 0
                || PayrollMoney::compareAmounts($installment, $totalPayable) > 0) {
                $this->invalid('loan_amount_invalid');
            }

            if ($loan->status === 'pending_approval') {
                $loan->update([
                    'interest_rate' => $interestRate,
                    'interest_amount' => $interestAmount,
                    'total_payable' => $totalPayable,
                    'monthly_installment' => $installment,
                ]);

                return $loan->fresh();
            }

            $oldInterest = (string) ($loan->interest_amount ?? '0.00');
            $delta = PayrollMoney::subtract($interestAmount, $oldInterest);
            $newBalance = PayrollMoney::add((string) $loan->remaining_balance, $delta);
            if (PayrollMoney::compareAmounts($newBalance, '0.00') < 0) {
                $this->invalid('loan_amount_invalid');
            }

            $receivable = $loan->receivable_account_id
                ? AccountingAccount::where('business_id', $actor->business_id)->findOrFail($loan->receivable_account_id)
                : $this->receivableAccount((int) $actor->business_id);
            $interestAcc = $this->interestAccount((int) $actor->business_id);

            if (PayrollMoney::compareAmounts($delta, '0.00') !== 0) {
                $absDelta = ltrim($delta, '-');
                $isPositive = PayrollMoney::compareAmounts($delta, '0.00') > 0;
                $seq = \App\Models\AccountingJournalEntry::where('business_id', $actor->business_id)
                    ->where('sync_key', 'like', 'employee-loans:interest:'.$loan->id.'%')
                    ->count() + 1;
                $syncId = ($loan->id * 1000) + $seq;

                app(AccountingJournalService::class)->postAutomaticSource($actor, [
                    'sync_key' => 'employee-loans:interest:'.$syncId,
                    'branch_id' => $loan->branch_id,
                    'entry_date' => now()->toDateString(),
                    'reference' => 'EL-INT-'.$loan->id.'-'.$seq,
                    'description' => __('hr.loan_interest').' #'.$loan->id,
                    'lines' => $isPositive
                        ? [
                            ['account_id' => $receivable->id, 'debit' => $absDelta, 'credit' => '0.00'],
                            ['account_id' => $interestAcc->id, 'debit' => '0.00', 'credit' => $absDelta],
                        ]
                        : [
                            ['account_id' => $interestAcc->id, 'debit' => $absDelta, 'credit' => '0.00'],
                            ['account_id' => $receivable->id, 'debit' => '0.00', 'credit' => $absDelta],
                        ],
                ]);
            }

            $loan->update([
                'interest_rate' => $interestRate,
                'interest_amount' => $interestAmount,
                'total_payable' => $totalPayable,
                'monthly_installment' => $installment,
                'remaining_balance' => $newBalance,
                'interest_account_id' => $interestAcc->id,
                'status' => $newBalance === '0.00' ? 'completed' : 'active',
            ]);

            return $loan->fresh();
        }, attempts: 3);
    }

    public function repay(User $actor, EmployeeLoan $loan, array $input): EmployeeLoanPayment
    {
        abort_unless(app(EmployeeLoanAccess::class)->canRepay($actor), 403);
        $data = Validator::make($input, [
            'request_id' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'min:0.01', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'payment_account_id' => ['required', 'integer'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $loan, $data) {
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            $loan = $this->lockLoan($actor, $loan);
            $amount = PayrollMoney::decimal(PayrollMoney::minorUnits($data['amount']));
            $existing = EmployeeLoanPayment::where('business_id', $actor->business_id)
                ->where('request_id', $data['request_id'])->first();
            if ($existing) {
                if ((int) $existing->employee_loan_id !== (int) $loan->id
                    || (string) $existing->amount !== $amount
                    || $existing->payment_date->toDateString() !== $data['payment_date']
                    || (int) $existing->payment_account_id !== (int) $data['payment_account_id']
                    || ($existing->reference ?? '') !== ($data['reference'] ?? '')
                    || ($existing->notes ?? '') !== ($data['notes'] ?? '')) {
                    $this->invalid('loan_payment_request_changed');
                }

                return $existing;
            }
            if ($loan->status !== 'active' || ! $loan->disbursed_at
                || CarbonImmutable::parse($data['payment_date'])->lt($loan->disbursed_at->startOfDay())) {
                $this->invalid('loan_repayment_not_allowed');
            }
            if (PayrollMoney::compareAmounts($amount, (string) $loan->remaining_balance) > 0) {
                $this->invalid('loan_repayment_exceeds_balance');
            }
            $cash = $this->paymentAccounts($actor, $loan->branch_id)->firstWhere('id', (int) $data['payment_account_id']);
            if (! $cash) {
                $this->invalid('loan_payment_account_invalid');
            }
            $payment = EmployeeLoanPayment::create([
                ...$data, 'amount' => $amount, 'business_id' => $actor->business_id,
                'employee_loan_id' => $loan->id, 'created_by' => $actor->id,
            ]);
            app(AccountingJournalService::class)->postAutomaticSource($actor, [
                'sync_key' => 'employee-loans:repayment:'.$payment->id,
                'branch_id' => $loan->branch_id, 'entry_date' => $data['payment_date'],
                'reference' => $data['reference'] ?? 'EL-PAY-'.$payment->id,
                'description' => __('hr.loan_direct_repayment').' #'.$loan->id,
                'lines' => [
                    ['account_id' => $cash->id, 'debit' => $amount, 'credit' => '0.00'],
                    ['account_id' => $loan->receivable_account_id, 'debit' => '0.00', 'credit' => $amount],
                ],
            ]);
            $balance = PayrollMoney::subtract((string) $loan->remaining_balance, $amount);
            $loan->update(['remaining_balance' => $balance, 'status' => $balance === '0.00' ? 'completed' : 'active']);

            return $payment;
        }, attempts: 3);
    }

    public function reject(User $actor, EmployeeLoan $loan, string $comments): void
    {
        abort_unless(app(EmployeeLoanAccess::class)->canDisburse($actor), 403);
        DB::transaction(function () use ($actor, $loan, $comments) {
            $loan = $this->lockLoan($actor, $loan);
            if ($loan->status !== 'pending_approval') {
                $this->invalid('loan_invalid_transition');
            }
            $loan->update(['status' => 'rejected', 'approved_by' => $actor->id,
                'approved_at' => now(), 'decision_comments' => $comments]);
        });
    }

    private function lockLoan(User $actor, EmployeeLoan $loan): EmployeeLoan
    {
        $loan = EmployeeLoan::where('business_id', $actor->business_id)->whereKey($loan->id)->lockForUpdate()->firstOrFail();
        abort_unless(app(EmployeeLoanAccess::class)->canAccessBranch($actor, $loan->branch_id), 403);

        return $loan;
    }

    public function deductionComponents(int $businessId, int $userId, string $periodEnd): array
    {
        if (! Schema::hasTable('employee_loans')) {
            return [];
        }
        $month = CarbonImmutable::parse($periodEnd)->startOfMonth()->toDateString();
        $loans = EmployeeLoan::where('business_id', $businessId)->where('user_id', $userId)
            ->where('status', 'active')->where('remaining_balance', '>', 0)
            ->whereDate('start_date', '<=', $periodEnd)->whereDate('disbursed_at', '<=', $periodEnd)
            ->whereDoesntHave('repayments', fn ($query) => $query->whereDate('recovery_month', $month)->whereNull('reversed_at'))
            ->orderBy('id')->lockForUpdate()->get();

        return $loans->map(function (EmployeeLoan $loan) use ($month, $periodEnd) {
            $paidThisMonth = Schema::hasTable('employee_loan_payments')
                ? PayrollMoney::sum($loan->directPayments()->where('business_id', $loan->business_id)
                    ->whereDate('payment_date', '>=', $month)->whereDate('payment_date', '<=', $periodEnd)->pluck('amount')->all())
                : '0.00';
            if (PayrollMoney::compareAmounts($paidThisMonth, (string) $loan->monthly_installment) >= 0) {
                return null;
            }
            $installment = PayrollMoney::subtract((string) $loan->monthly_installment, $paidThisMonth);
            $amount = PayrollMoney::compareAmounts($installment, (string) $loan->remaining_balance) < 0
                ? $installment : (string) $loan->remaining_balance;

            return [
                'code' => 'loan:repayment:'.$loan->id, 'name' => __('hr.loan_recovery').' #'.$loan->id,
                'type' => 'employee_deduction', 'amount' => $amount,
                'calculation_details' => ['employee_loan_id' => $loan->id, 'receivable_account_id' => $loan->receivable_account_id],
            ];
        })->filter()->values()->all();
    }

    /** Validate the calculated snapshot and recover balances inside the approval transaction. */
    public function recover(PayrollRun $run): array
    {
        if (! Schema::hasTable('employee_loans')) {
            return [];
        }
        $credits = [];
        foreach ($run->items()->with('components')->orderBy('user_id')->get() as $item) {
            $expected = collect($this->deductionComponents((int) $run->business_id, (int) $item->user_id, $run->period->end_date->toDateString()));
            $posted = EmployeeLoanRepayment::where('business_id', $run->business_id)
                ->where('payroll_run_id', $run->id)->where('payroll_item_id', $item->id)
                ->whereNull('reversed_at')->with('loan')->get();
            if ($posted->isNotEmpty()) {
                $expected = $posted->map(fn ($repayment) => [
                    'code' => 'loan:repayment:'.$repayment->employee_loan_id,
                    'amount' => (string) $repayment->amount,
                    'calculation_details' => ['receivable_account_id' => $repayment->loan->receivable_account_id],
                ]);
            }
            $actual = $item->components->filter(fn ($component) => str_starts_with($component->code, 'loan:repayment:'));
            $normalize = fn ($rows) => collect($rows)->mapWithKeys(fn ($row) => [data_get($row, 'code') => [
                PayrollMoney::decimal(PayrollMoney::minorUnits(data_get($row, 'amount'))),
                (int) data_get($row, 'calculation_details.receivable_account_id'),
            ]])->sortKeys()->all();
            if ($normalize($expected) !== $normalize($actual)) {
                $this->invalid('loan_recalculate_required');
            }
            if ($posted->isNotEmpty()) {
                foreach ($posted as $repayment) {
                    $accountId = $repayment->loan->receivable_account_id;
                    $credits[$accountId] = PayrollMoney::add($credits[$accountId] ?? '0.00', (string) $repayment->amount);
                }

                continue;
            }
            foreach ($expected as $component) {
                $loan = EmployeeLoan::where('business_id', $run->business_id)->where('user_id', $item->user_id)
                    ->whereKey($component['calculation_details']['employee_loan_id'])->lockForUpdate()->firstOrFail();
                $amount = $component['amount'];
                EmployeeLoanRepayment::create([
                    'business_id' => $run->business_id, 'employee_loan_id' => $loan->id,
                    'payroll_run_id' => $run->id, 'payroll_item_id' => $item->id,
                    'recovery_month' => CarbonImmutable::parse($run->period->end_date)->startOfMonth()->toDateString(),
                    'active_recovery_month' => CarbonImmutable::parse($run->period->end_date)->startOfMonth()->toDateString(), 'amount' => $amount,
                ]);
                $balance = PayrollMoney::subtract((string) $loan->remaining_balance, $amount);
                $loan->update(['remaining_balance' => $balance, 'status' => $balance === '0.00' ? 'completed' : 'active']);
                $accountId = $loan->receivable_account_id;
                $credits[$accountId] = PayrollMoney::add($credits[$accountId] ?? '0.00', $amount);
            }
        }

        return $credits;
    }

    public function reverseRecoveries(PayrollRun $run): void
    {
        if (! Schema::hasTable('employee_loan_repayments')) {
            return;
        }
        foreach (EmployeeLoanRepayment::where('business_id', $run->business_id)->where('payroll_run_id', $run->id)
            ->whereNull('reversed_at')->orderBy('employee_loan_id')->lockForUpdate()->get() as $repayment) {
            $loan = EmployeeLoan::where('business_id', $run->business_id)->whereKey($repayment->employee_loan_id)->lockForUpdate()->firstOrFail();
            $loan->update(['remaining_balance' => PayrollMoney::add((string) $loan->remaining_balance, (string) $repayment->amount), 'status' => 'active']);
            $repayment->update(['reversed_at' => now(), 'active_recovery_month' => null]);
        }
    }

    private function invalid(string $key): never
    {
        throw ValidationException::withMessages(['loan' => __('hr.'.$key)]);
    }
}
