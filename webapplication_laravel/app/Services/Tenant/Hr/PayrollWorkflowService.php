<?php

namespace App\Services\Tenant\Hr;

use App\Models\EmployeeSalary;
use App\Models\PayrollApproval;
use App\Models\PayrollItem;
use App\Models\PayrollItemComponent;
use App\Models\PayrollPayment;
use App\Models\PayrollRun;
use App\Models\User;
use App\Support\PayrollMoney;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollWorkflowService
{
    public function __construct(private readonly PayrollAccountingService $payrollAccounting) {}

    public function submit(User $actor, PayrollRun $payrollRun): PayrollRun
    {
        return DB::transaction(function () use ($actor, $payrollRun) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [PayrollRun::CALCULATED]);
            $this->assertNoBlockingErrors($run);
            if ($run->items()->count() < 1) {
                $this->invalid('payroll', __('hr.payroll_no_eligible_employees'));
            }

            $run->update(['status' => PayrollRun::PENDING_APPROVAL]);
            $this->audit($run, $actor, 'submitted', null);

            return $run->fresh();
        }, attempts: 3);
    }

    public function approve(User $actor, PayrollRun $payrollRun, ?string $comments): PayrollRun
    {
        return DB::transaction(function () use ($actor, $payrollRun, $comments) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [PayrollRun::PENDING_APPROVAL]);
            $this->assertNoBlockingErrors($run);
            if ($run->items()->count() < 1) {
                $this->invalid('payroll', __('hr.payroll_no_eligible_employees'));
            }
            if ((int) $run->created_by === (int) $actor->id
                && ! $actor->isBusinessOwner()
                && ! $actor->hasPermission('approve_payroll')) {
                $this->invalid('payroll', __('hr.payroll_separation_required'));
            }

            $accountIds = $this->payrollAccounting->postAccrual($actor, $run);
            $run->update([
                'status' => PayrollRun::APPROVED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                ...$accountIds,
            ]);
            $this->audit($run, $actor, 'approved', $comments);

            return $run->fresh();
        }, attempts: 3);
    }

    public function reject(User $actor, PayrollRun $payrollRun, string $comments): PayrollRun
    {
        return DB::transaction(function () use ($actor, $payrollRun, $comments) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [PayrollRun::PENDING_APPROVAL]);
            $run->update([
                'status' => PayrollRun::DRAFT,
                'approved_by' => null,
                'approved_at' => null,
            ]);
            $this->audit($run, $actor, 'rejected', $comments);

            return $run->fresh();
        }, attempts: 3);
    }

    public function cancel(User $actor, PayrollRun $payrollRun, string $comments): PayrollRun
    {
        return DB::transaction(function () use ($actor, $payrollRun, $comments) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [
                PayrollRun::DRAFT,
                PayrollRun::CALCULATED,
                PayrollRun::PENDING_APPROVAL,
                PayrollRun::APPROVED,
            ]);
            if ($run->items()->whereHas('payments')->exists()) {
                $this->invalid('payroll', __('hr.payroll_paid_cannot_cancel'));
            }
            if ($run->status === PayrollRun::APPROVED) {
                $this->payrollAccounting->reverseAccrual($actor, $run, $comments);
                app(EmployeeLoanService::class)->reverseRecoveries($run);
            }

            $run->update(['status' => PayrollRun::CANCELLED]);
            $this->audit($run, $actor, 'cancelled', $comments);

            return $run->fresh();
        }, attempts: 3);
    }

    public function reverseAndReplace(User $actor, PayrollRun $payrollRun, string $reason): PayrollRun
    {
        return DB::transaction(function () use ($actor, $payrollRun, $reason) {
            $run = $this->lockRun($actor, $payrollRun)->load('period');
            $this->assertStatus($run, [PayrollRun::APPROVED]);
            if ($run->items()->whereHas('payments')->exists()) {
                $this->invalid('payroll', __('hr.payroll_paid_cannot_cancel'));
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('accounting_journal_entries')) {
                $this->payrollAccounting->reverseAccrual($actor, $run, $reason);
            }

            app(EmployeeLoanService::class)->reverseRecoveries($run);
            $run->update(['status' => PayrollRun::CANCELLED]);
            $this->audit($run, $actor, 'cancelled', $reason);

            $period = $run->period;
            $next = (int) PayrollRun::forBusiness((int) $run->business_id)->count() + 1;
            $replacementData = [
                'business_id' => $run->business_id,
                'payroll_period_id' => $period->id,
                'branch_id' => $run->branch_id,
                'run_number' => sprintf('PR-%04d%02d-%04d', $period->year, $period->month, $next),
                'description' => __('hr.payroll_replacement_description', ['run' => $run->run_number]),
                'status' => PayrollRun::DRAFT,
                'created_by' => $actor->id,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('payroll_runs', 'expense_account_id') && $run->expense_account_id) {
                $replacementData['expense_account_id'] = $run->expense_account_id;
            }

            $replacement = PayrollRun::create($replacementData);
            $this->audit($replacement, $actor, 'replacement_created', $reason);

            return app(PayrollCalculationService::class)->calculate($actor, $replacement);
        }, attempts: 3);
    }

    public function deleteDraft(User $actor, PayrollRun $payrollRun): void
    {
        DB::transaction(function () use ($actor, $payrollRun) {
            $run = $this->lockRun($actor, $payrollRun);
            if (\Illuminate\Support\Facades\Schema::hasTable('employee_loan_repayments')
                && \App\Models\EmployeeLoanRepayment::where('payroll_run_id', $run->id)->exists()) {
                $this->invalid('payroll', __('hr.loan_payroll_history_protected'));
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('accounting_journal_entries')) {
                $paymentIds = PayrollPayment::where('business_id', $run->business_id)
                    ->whereIn('payroll_item_id', $run->items()->select('id'))
                    ->pluck('id')
                    ->all();

                $syncKeys = ['payroll:accrual:'.$run->id];
                foreach ($paymentIds as $pid) {
                    $syncKeys[] = 'payroll:payment:'.$pid;
                }

                $entries = \App\Models\AccountingJournalEntry::where('business_id', $run->business_id)
                    ->whereIn('sync_key', $syncKeys)
                    ->get(['id', 'entry_number', 'reversed_entry_id']);

                $entryIds = $entries->pluck('id')
                    ->merge($entries->pluck('reversed_entry_id')->filter())
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();

                $entryNumbers = $entries->pluck('entry_number')->filter()->all();
                if ($entryNumbers !== []) {
                    $reversalIds = \App\Models\AccountingJournalEntry::where('business_id', $run->business_id)
                        ->where('entry_type', 'reversal')
                        ->whereIn('reference', $entryNumbers)
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->all();
                    $entryIds = array_values(array_unique(array_merge($entryIds, $reversalIds)));
                }

                if ($entryIds !== []) {
                    if (\Illuminate\Support\Facades\Schema::hasTable('accounting_journal_lines')) {
                        \App\Models\AccountingJournalLine::whereIn('journal_entry_id', $entryIds)->delete();
                    }
                    \App\Models\AccountingJournalEntry::whereIn('id', $entryIds)->delete();
                }
            }

            PayrollPayment::where('business_id', $run->business_id)
                ->whereIn('payroll_item_id', $run->items()->select('id'))
                ->delete();
            PayrollItemComponent::where('business_id', $run->business_id)
                ->whereIn('payroll_item_id', $run->items()->select('id'))
                ->delete();
            PayrollItem::where('business_id', $run->business_id)
                ->where('payroll_run_id', $run->id)
                ->delete();
            PayrollApproval::where('business_id', $run->business_id)
                ->where('payroll_run_id', $run->id)
                ->delete();

            $run->delete();
        }, attempts: 3);
    }

    public function updateRun(User $actor, PayrollRun $payrollRun, array $data): PayrollRun
    {
        return DB::transaction(function () use ($actor, $payrollRun, $data) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [
                PayrollRun::DRAFT,
                PayrollRun::CALCULATED,
                PayrollRun::PENDING_APPROVAL,
                PayrollRun::CANCELLED,
            ]);

            $updates = [
                'description' => $data['description'] ?? $run->description,
            ];
            if (array_key_exists('branch_id', $data)) {
                $updates['branch_id'] = $data['branch_id'];
            }
            if (! empty($data['expense_account_id'])) {
                $updates['expense_account_id'] = (int) $data['expense_account_id'];
            }
            if (! empty($data['reopen']) && $run->status === PayrollRun::CANCELLED
                && \Illuminate\Support\Facades\Schema::hasTable('employee_loan_repayments')
                && \App\Models\EmployeeLoanRepayment::where('payroll_run_id', $run->id)->exists()) {
                $this->invalid('payroll', __('hr.loan_payroll_history_protected'));
            }
            if (! empty($data['reopen']) && in_array($run->status, [PayrollRun::CANCELLED, PayrollRun::PENDING_APPROVAL], true)) {
                $updates['status'] = $run->items()->exists() ? PayrollRun::CALCULATED : PayrollRun::DRAFT;
            }

            $run->update($updates);
            $this->audit($run, $actor, 'updated', $data['description'] ?? null);

            return $run->fresh();
        }, attempts: 3);
    }

    public function planPayment(User $actor, PayrollRun $payrollRun, PayrollItem $payrollItem, string $amount): PayrollItem
    {
        return DB::transaction(function () use ($actor, $payrollRun, $payrollItem, $amount) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [PayrollRun::CALCULATED, PayrollRun::DRAFT]);
            $item = PayrollItem::where('business_id', $actor->business_id)
                ->where('payroll_run_id', $run->id)->whereKey($payrollItem->id)
                ->lockForUpdate()->firstOrFail();
            if (! preg_match('/^\d{1,16}(?:\.\d{1,2})?$/', $amount)) {
                $this->invalid('planned_payment_amount', __('hr.payroll_plan_invalid'));
            }
            $amount = PayrollMoney::decimal(PayrollMoney::minorUnits($amount));
            if ($item->status === 'blocked' || $item->payments()->exists()) {
                $this->invalid('payroll', __('hr.payroll_invalid_transition'));
            }
            if (PayrollMoney::compareAmounts($amount, '0.00') < 0
                || PayrollMoney::compareAmounts($amount, (string) $item->net_salary) > 0) {
                $this->invalid('planned_payment_amount', __('hr.payroll_plan_invalid'));
            }
            $previous = $item->planned_payment_amount;
            $item->update(['planned_payment_amount' => $amount]);
            $this->audit($run, $actor, 'payment_planned', "Employee #{$item->user_id}: ".($previous ?? 'full net')." → {$amount}");

            return $item->fresh();
        }, attempts: 3);
    }

    public function updateItem(User $actor, PayrollRun $payrollRun, PayrollItem $payrollItem, array $data): PayrollItem
    {
        return DB::transaction(function () use ($actor, $payrollRun, $payrollItem, $data) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [
                PayrollRun::DRAFT,
                PayrollRun::CALCULATED,
                PayrollRun::PENDING_APPROVAL,
                PayrollRun::CANCELLED,
            ]);

            $item = PayrollItem::where('business_id', $actor->business_id)
                ->where('payroll_run_id', $run->id)
                ->whereKey($payrollItem->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->payments()->exists()) {
                $this->invalid('payroll', __('hr.payroll_invalid_transition'));
            }

            if ($item->components()->where('code', 'like', 'loan:repayment:%')->exists()) {
                $this->invalid('payroll', __('hr.loan_manual_edit_blocked'));
            }
            $basic = PayrollMoney::decimal(PayrollMoney::minorUnits($data['basic_salary'] ?? '0'));
            $allowances = PayrollMoney::decimal(PayrollMoney::minorUnits($data['total_allowances'] ?? '0'));
            $deductions = PayrollMoney::decimal(PayrollMoney::minorUnits($data['total_deductions'] ?? '0'));
            $employer = PayrollMoney::decimal(PayrollMoney::minorUnits($data['employer_contributions'] ?? '0'));

            $gross = PayrollMoney::add($basic, $allowances);
            if (PayrollMoney::compareAmounts($deductions, $gross) > 0) {
                $this->invalid('total_deductions', __('hr.payroll_deductions_exceed_gross'));
            }
            $net = PayrollMoney::subtract($gross, $deductions);
            if ($item->planned_payment_amount !== null
                && PayrollMoney::compareAmounts((string) $item->planned_payment_amount, $net) > 0) {
                $this->invalid('planned_payment_amount', __('hr.payroll_plan_invalid'));
            }

            $salaryRecord = EmployeeSalary::forBusiness((int) $run->business_id)
                ->where('user_id', $item->user_id)
                ->where('status', 'active')
                ->latest('effective_from')
                ->first();

            if (! $salaryRecord || ! empty($data['sync_employee_salary'])) {
                $periodStart = $run->period?->start_date?->toDateString() ?? now()->startOfMonth()->toDateString();
                if ($salaryRecord) {
                    $salaryRecord->update([
                        'basic_salary' => $basic,
                        'other_allowance' => $allowances,
                        'payment_frequency' => 'monthly',
                        'status' => 'active',
                    ]);
                } else {
                    $salaryRecord = EmployeeSalary::create([
                        'business_id' => $run->business_id,
                        'user_id' => $item->user_id,
                        'basic_salary' => $basic,
                        'house_allowance' => '0.00',
                        'transport_allowance' => '0.00',
                        'other_allowance' => $allowances,
                        'payment_frequency' => 'monthly',
                        'effective_from' => $periodStart,
                        'effective_to' => null,
                        'status' => 'active',
                        'created_by' => $actor->id,
                    ]);
                }
            }

            $item->update([
                'employee_salary_id' => $salaryRecord?->id ?? $item->employee_salary_id,
                'basic_salary' => $basic,
                'total_allowances' => $allowances,
                'gross_salary' => $gross,
                'taxable_income' => $gross,
                'total_deductions' => $deductions,
                'net_salary' => $net,
                'employer_contributions' => $employer,
                'status' => 'calculated',
            ]);

            PayrollItemComponent::where('business_id', $run->business_id)
                ->where('payroll_item_id', $item->id)
                ->delete();

            PayrollItemComponent::create([
                'business_id' => $run->business_id,
                'payroll_item_id' => $item->id,
                'code' => 'manual:basic',
                'name' => __('hr.basic_salary'),
                'type' => 'earning',
                'amount' => $basic,
                'calculation_details' => ['source' => 'manual_update'],
            ]);

            if (PayrollMoney::compareAmounts($allowances, '0.00') > 0) {
                PayrollItemComponent::create([
                    'business_id' => $run->business_id,
                    'payroll_item_id' => $item->id,
                    'code' => 'manual:allowances',
                    'name' => __('hr.payroll_allowances'),
                    'type' => 'earning',
                    'amount' => $allowances,
                    'calculation_details' => ['source' => 'manual_update'],
                ]);
            }

            if (PayrollMoney::compareAmounts($deductions, '0.00') > 0) {
                PayrollItemComponent::create([
                    'business_id' => $run->business_id,
                    'payroll_item_id' => $item->id,
                    'code' => 'manual:deductions',
                    'name' => __('hr.payroll_deductions'),
                    'type' => 'employee_deduction',
                    'amount' => $deductions,
                    'calculation_details' => ['source' => 'manual_update'],
                ]);
            }

            if (PayrollMoney::compareAmounts($employer, '0.00') > 0) {
                PayrollItemComponent::create([
                    'business_id' => $run->business_id,
                    'payroll_item_id' => $item->id,
                    'code' => 'manual:employer',
                    'name' => __('hr.payroll_employer_contributions'),
                    'type' => 'employer_contribution',
                    'amount' => $employer,
                    'calculation_details' => ['source' => 'manual_update'],
                ]);
            }

            $this->refreshRunTotals($run, (int) $item->user_id);

            return $item->fresh(['employee', 'components']);
        }, attempts: 3);
    }

    public function deleteItem(User $actor, PayrollRun $payrollRun, PayrollItem $payrollItem): void
    {
        DB::transaction(function () use ($actor, $payrollRun, $payrollItem) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [
                PayrollRun::DRAFT,
                PayrollRun::CALCULATED,
                PayrollRun::PENDING_APPROVAL,
                PayrollRun::CANCELLED,
            ]);

            $item = PayrollItem::where('business_id', $actor->business_id)
                ->where('payroll_run_id', $run->id)
                ->whereKey($payrollItem->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->payments()->exists()) {
                $this->invalid('payroll', __('hr.payroll_run_cannot_delete'));
            }

            $userId = (int) $item->user_id;
            PayrollItemComponent::where('business_id', $run->business_id)
                ->where('payroll_item_id', $item->id)
                ->delete();
            $item->delete();

            $this->refreshRunTotals($run, $userId);
        }, attempts: 3);
    }

    private function refreshRunTotals(PayrollRun $run, ?int $clearedUserId = null): void
    {
        $items = PayrollItem::where('business_id', $run->business_id)
            ->where('payroll_run_id', $run->id)
            ->lockForUpdate()
            ->get();

        $errors = array_values(array_filter(
            $run->currentCalculationErrors(),
            fn ($error) => ! is_array($error)
                || ($clearedUserId === null || (int) ($error['user_id'] ?? 0) !== $clearedUserId)
        ));

        $newStatus = $run->status;
        if (in_array($run->status, [PayrollRun::DRAFT, PayrollRun::CANCELLED], true) && $items->isNotEmpty()) {
            $newStatus = PayrollRun::CALCULATED;
        }

        $run->forceFill([
            'status' => $newStatus,
            'employee_count' => $items->count(),
            'total_basic_salary' => PayrollMoney::sum($items->pluck('basic_salary')->all()),
            'total_allowances' => PayrollMoney::sum($items->pluck('total_allowances')->all()),
            'total_gross' => PayrollMoney::sum($items->pluck('gross_salary')->all()),
            'total_deductions' => PayrollMoney::sum($items->pluck('total_deductions')->all()),
            'total_net' => PayrollMoney::sum($items->pluck('net_salary')->all()),
            'total_employer_contributions' => PayrollMoney::sum($items->pluck('employer_contributions')->all()),
            'calculation_errors' => $errors,
            'calculated_at' => now(),
        ])->save();
    }

    public function recordPayment(
        User $actor,
        PayrollRun $payrollRun,
        PayrollItem $payrollItem,
        string $amount,
        string $paymentDate,
        string $paymentMethod,
        ?string $reference,
        ?int $paymentAccountId = null,
        ?int $debitAccountId = null
    ): PayrollPayment {
        return DB::transaction(function () use (
            $actor,
            $payrollRun,
            $payrollItem,
            $amount,
            $paymentDate,
            $paymentMethod,
            $reference,
            $paymentAccountId,
            $debitAccountId
        ) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [PayrollRun::APPROVED, PayrollRun::PARTIALLY_PAID]);
            if ($debitAccountId && \Illuminate\Support\Facades\Schema::hasColumn('payroll_runs', 'payroll_payable_account_id')) {
                $run->forceFill(['payroll_payable_account_id' => $debitAccountId])->save();
            }
            $item = PayrollItem::where('business_id', $actor->business_id)
                ->where('payroll_run_id', $run->id)
                ->whereKey($payrollItem->id)
                ->lockForUpdate()
                ->firstOrFail();
            $amount = PayrollMoney::decimal(PayrollMoney::minorUnits($amount));
            if (PayrollMoney::compareAmounts($amount, '0.00') <= 0) {
                $this->invalid('amount', __('hr.payroll_payment_positive'));
            }

            $paid = PayrollMoney::sum($item->payments()->lockForUpdate()->pluck('amount')->all());
            $outstanding = PayrollMoney::subtract((string) $item->net_salary, $paid);
            if (PayrollMoney::compareAmounts($amount, $outstanding) > 0) {
                $this->invalid('amount', __('hr.payroll_payment_exceeds_balance'));
            }

            $paymentData = [
                'business_id' => $run->business_id,
                'payroll_item_id' => $item->id,
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'payment_method' => $paymentMethod,
                'reference' => $reference,
                'recorded_by' => $actor->id,
            ];
            if ($paymentAccountId && \Illuminate\Support\Facades\Schema::hasColumn('payroll_payments', 'payment_account_id')) {
                $paymentData['payment_account_id'] = $paymentAccountId;
            }

            $payment = PayrollPayment::create($paymentData);
            if (trim((string) $payment->reference) === '') {
                $payment->update(['reference' => 'PAY-'.str_pad((string) $payment->id, 8, '0', STR_PAD_LEFT)]);
            }
            $this->payrollAccounting->postPayment($actor, $run, $payment);

            $newPaid = PayrollMoney::add($paid, $amount);
            $item->update([
                'status' => PayrollMoney::compareAmounts($newPaid, (string) $item->net_salary) === 0
                    ? 'paid'
                    : 'partially_paid',
            ]);

            $allItemsPaid = ! $run->items()->where('status', '!=', 'paid')->exists();
            $run->update([
                'status' => $allItemsPaid ? PayrollRun::PAID : PayrollRun::PARTIALLY_PAID,
            ]);

            return $payment;
        }, attempts: 3);
    }

    public function disburseAll(
        User $actor,
        PayrollRun $payrollRun,
        string $paymentDate,
        string $paymentMethod,
        ?string $reference,
        int $paymentAccountId,
        ?int $debitAccountId = null
    ): int {
        return DB::transaction(function () use (
            $actor,
            $payrollRun,
            $paymentDate,
            $paymentMethod,
            $reference,
            $paymentAccountId,
            $debitAccountId
        ) {
            $run = $this->lockRun($actor, $payrollRun);
            $this->assertStatus($run, [PayrollRun::APPROVED, PayrollRun::PARTIALLY_PAID]);
            $items = PayrollItem::where('business_id', $actor->business_id)
                ->where('payroll_run_id', $run->id)
                ->where('status', '!=', 'paid')
                ->where('status', '!=', 'blocked')
                ->orderBy('id')
                ->get();

            $count = 0;
            foreach ($items as $item) {
                $paid = PayrollMoney::sum($item->payments()->pluck('amount')->all());
                $outstanding = PayrollMoney::subtract((string) ($item->planned_payment_amount ?? $item->net_salary), $paid, allowNegative: true);
                if (PayrollMoney::compareAmounts($outstanding, '0.00') <= 0) {
                    continue;
                }

                $this->recordPayment(
                    $actor,
                    $run,
                    $item,
                    $outstanding,
                    $paymentDate,
                    $paymentMethod,
                    $reference,
                    $paymentAccountId,
                    $debitAccountId
                );
                $count++;
            }

            return $count;
        }, attempts: 3);
    }

    private function lockRun(User $actor, PayrollRun $payrollRun): PayrollRun
    {
        return PayrollRun::forBusiness((int) $actor->business_id)
            ->whereKey($payrollRun->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertStatus(PayrollRun $run, array $allowed): void
    {
        if (! in_array($run->status, $allowed, true)) {
            $this->invalid('payroll', __('hr.payroll_invalid_transition'));
        }
    }

    private function assertNoBlockingErrors(PayrollRun $run): void
    {
        $errors = $run->currentCalculationErrors();
        if ($errors !== ($run->calculation_errors ?? [])) {
            $run->update(['calculation_errors' => $errors]);
        }

        if ($errors !== []) {
            $this->invalid('payroll', __('hr.payroll_blocked_by_calculation'));
        }
        if ($run->items()->where('status', 'blocked')->exists()) {
            $this->invalid('payroll', __('hr.payroll_blocked_by_calculation'));
        }
    }

    private function audit(PayrollRun $run, User $actor, string $action, ?string $comments): void
    {
        PayrollApproval::create([
            'business_id' => $run->business_id,
            'payroll_run_id' => $run->id,
            'action' => $action,
            'acted_by' => $actor->id,
            'comments' => $comments,
            'acted_at' => now(),
        ]);
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
