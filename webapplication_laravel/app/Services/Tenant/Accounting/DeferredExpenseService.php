<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\{Expense, ExpensePayment, User};
use App\Support\PayrollMoney;
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Validation\ValidationException;

class DeferredExpenseService
{
    public function validate(User $actor, array $data): array
    {
        if (! filter_var($data['pay_later'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return array_diff_key($data, array_flip(['due_date', 'payee', 'payable_account_id', 'paid_amount']));
        }
        abort_unless(app(AccountingAccess::class)->availableTo($actor), 403);
        Validator::make($data, [
            'expense_type' => ['required', 'in:payment'],
            'is_prepaid' => ['sometimes', 'declined'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99', 'decimal:0,2'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:expense_date'],
            'payee' => ['nullable', 'string', 'max:255'],
            'payment_account_id' => ['prohibited'],
        ])->validate();
        $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $data['branch_id']);
        $payable = $mapped['accounts_payable'] ?? null;
        if (! $payable || $payable->type !== AccountType::Liability || ! $payable->is_active || $payable->is_group) {
            throw ValidationException::withMessages(['pay_later' => __('deferred_expense.payable_required')]);
        }
        return array_merge($data, ['pay_later' => true, 'payment_account_id' => null, 'payable_account_id' => $payable->id]);
    }

    public function pay(User $actor, Expense $expense, array $input): ExpensePayment
    {
        abort_unless(app(AccountingAccess::class)->availableTo($actor), 403);
        abort_unless($actor->isBusinessOwner() || $actor->hasPermission('manage_expenses') || $actor->hasPermission('edit_expenses'), 403);
        $data = Validator::make($input, [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99', 'decimal:0,2'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'payment_account_id' => ['required', 'integer'],
            'payment_token' => ['required', 'uuid'],
            'reference' => ['nullable', 'string', 'max:255'],
        ])->validate();
        return DB::transaction(function () use ($actor, $expense, $data) {
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            $expense = Expense::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($expense->id);
            app(AccountingBranchScope::class)->authorize($actor, (int) $expense->branch_id);
            abort_unless($expense->pay_later && ! $expense->reversed_at, 422);
            $existing = ExpensePayment::where('payment_token', $data['payment_token'])->first();
            if ($existing) {
                abort_unless((int) $existing->expense_id === (int) $expense->id
                    && (int) $existing->business_id === (int) $actor->business_id, 422);
                return $existing;
            }
            if (PayrollMoney::compareAmounts($data['amount'], $expense->balance) > 0) {
                throw ValidationException::withMessages(['amount' => __('deferred_expense.exceeds_balance')]);
            }
            if ($data['payment_date'] < $expense->expense_date->toDateString()) {
                throw ValidationException::withMessages(['payment_date' => __('deferred_expense.before_expense')]);
            }
            app(BranchFundingService::class)->sourceForBranch($actor, (int) $expense->branch_id, (int) $data['payment_account_id']);
            $payment = ExpensePayment::create($data + ['business_id' => $actor->business_id,
                'expense_id' => $expense->id, 'recorded_by' => $actor->id]);
            $entry = app(AccountingJournalService::class)->postAutomaticSource($actor, [
                'sync_key' => 'expenses:payment:'.$payment->id,
                'branch_id' => $expense->branch_id, 'entry_date' => $data['payment_date'],
                'reference' => $data['reference'] ?? 'EXP-PAY-'.$payment->id,
                'description' => __('deferred_expense.record_payment').': '.$expense->title,
                'lines' => [
                    ['account_id' => $expense->payable_account_id, 'debit' => $data['amount'], 'credit' => 0],
                    ['account_id' => $data['payment_account_id'], 'debit' => 0, 'credit' => $data['amount']],
                ],
            ]);
            $payment->update(['journal_entry_id' => $entry->id]);
            $expense->forceFill(['paid_amount' => PayrollMoney::add((string) ($expense->paid_amount ?? '0.00'), $data['amount'])])->save();
            return $payment;
        });
    }

    public function reminders(User $actor, ?int $branchId = null): ?array
    {
        if (! app(AccountingAccess::class)->availableTo($actor)
            || ! ($actor->isBusinessOwner() || $actor->hasPermission('manage_expenses') || $actor->hasPermission('view_expenses'))) {
            return null;
        }
        $pending = Expense::where('business_id', $actor->business_id)->where('pay_later', true)
            ->whereNull('reversed_at')->whereColumn('paid_amount', '<', 'amount');
        if (! $actor->isBusinessOwner()) {
            $pending->whereIn('branch_id', $actor->assignedBranchIds());
        }
        if ($branchId) {
            $pending->where('branch_id', $branchId);
        }
        return [
            'overdue' => (clone $pending)->whereDate('due_date', '<', today())->count(),
            'due_soon' => (clone $pending)->whereBetween('due_date', [today()->toDateString(), today()->addDays(7)->toDateString()])->count(),
        ];
    }

    public function guardModification(Expense $expense): void
    {
        if ($expense->pay_later) {
            throw ValidationException::withMessages(['expense' => __('deferred_expense.immutable')]);
        }
    }

    public function guardPaid(Expense $expense): void
    {
        if ($expense->pay_later && (float) $expense->paid_amount > 0) {
            throw ValidationException::withMessages(['expense' => __('deferred_expense.paid_locked')]);
        }
    }
}
