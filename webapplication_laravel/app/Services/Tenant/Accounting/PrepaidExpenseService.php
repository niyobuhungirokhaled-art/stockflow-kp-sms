<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\Expense;
use App\Models\PrepaidExpenseAllocation;
use App\Models\User;
use App\Support\PayrollMoney;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PrepaidExpenseService
{
    public function validate(User $actor, array $data): array
    {
        $prepaid = filter_var($data['is_prepaid'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $prepaid) {
            return array_diff_key($data, array_flip(['service_starts_on', 'service_ends_on', 'prepaid_account_id']));
        }
        abort_unless(app(AccountingAccess::class)->availableTo($actor), 403);
        $validated = Validator::make($data, [
            'expense_type' => ['required', 'in:payment'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99', 'decimal:0,2'],
            'service_starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:expense_date'],
            'service_ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:service_starts_on'],
        ])->validate();
        if (CarbonImmutable::parse($validated['service_starts_on'])->diffInMonths(CarbonImmutable::parse($validated['service_ends_on'])) >= 120) {
            throw ValidationException::withMessages(['service_ends_on' => __('prepaid.period_limit')]);
        }
        app(ChartOfAccountsService::class)->initialize((int) $actor->business_id);
        $account = AccountingAccount::where('business_id', $actor->business_id)->where('code', '1160')
            ->where('type', AccountType::Asset->value)->where('is_group', false)->where('is_active', true)->first();
        if (! $account || app(BranchFundingService::class)->paymentAccounts((int) $actor->business_id)->contains('id', $account->id)) {
            throw ValidationException::withMessages(['is_prepaid' => __('prepaid.account_required')]);
        }

        return array_merge($data, $validated, ['is_prepaid' => true, 'prepaid_account_id' => $account->id]);
    }

    /** Equal full-month shares; partial months carry days covered / days in that month. */
    public function schedule(string $amount, string $startsOn, string $endsOn): array
    {
        $start = CarbonImmutable::parse($startsOn)->startOfDay();
        $end = CarbonImmutable::parse($endsOn)->startOfDay();
        $weights = [];
        for ($month = $start->startOfMonth(); $month->lte($end); $month = $month->addMonth()) {
            $from = $month->max($start);
            $to = $month->endOfMonth()->startOfDay()->min($end);
            $weights[] = ['starts_on' => $from->toDateString(), 'ends_on' => $to->toDateString(),
                'recognition_date' => $to->toDateString(),
                'weight' => intdiv(((int) $from->diffInDays($to) + 1) * 1000000, $month->daysInMonth)];
        }
        $cents = (int) PayrollMoney::minorUnits($amount);
        $weight = array_sum(array_column($weights, 'weight'));
        $remaining = $cents;
        $rows = [];
        foreach ($weights as $index => $row) {
            $share = $index === count($weights) - 1 ? $remaining : intdiv($cents * $row['weight'], $weight);
            $remaining -= $share;
            unset($row['weight']);
            $rows[] = $row + ['amount' => PayrollMoney::decimal($share)];
        }

        return $rows;
    }

    public function createSchedule(Expense $expense): void
    {
        if (! $expense->is_prepaid) {
            return;
        }
        foreach ($this->schedule($expense->amount, $expense->service_starts_on->toDateString(), $expense->service_ends_on->toDateString()) as $row) {
            PrepaidExpenseAllocation::create($row + ['business_id' => $expense->business_id, 'expense_id' => $expense->id]);
        }
    }

    public function recognize(User $actor, int $expenseId): void
    {
        DB::transaction(function () use ($actor, $expenseId) {
            // Same lock order as expense save/reversal and automatic journal posting.
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            $expense = Expense::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($expenseId);
            if (! $expense->is_prepaid || $expense->reversed_at || ! app(AccountingAccess::class)->availableTo($actor)) {
                return;
            }
            app(AccountingBranchScope::class)->authorize($actor, (int) $expense->branch_id);
            foreach ($expense->prepaidAllocations()->whereNull('journal_entry_id')->whereDate('recognition_date', '<=', now()->toDateString())->lockForUpdate()->get() as $allocation) {
                if ((int) PayrollMoney::minorUnits($allocation->amount) === 0) {
                    continue;
                }
                $entry = app(AccountingJournalService::class)->postAutomaticSource($actor, [
                    'entry_date' => $allocation->recognition_date->toDateString(), 'branch_id' => $expense->branch_id,
                    'reference' => 'PREPAID-'.$expense->id.'-'.$allocation->id,
                    'sync_key' => 'prepaid:recognition:'.$allocation->id,
                    'description' => 'Prepaid expense: '.$expense->title,
                    'lines' => [
                        ['account_id' => $expense->accounting_account_id, 'debit' => $allocation->amount, 'credit' => 0],
                        ['account_id' => $expense->prepaid_account_id, 'debit' => 0, 'credit' => $allocation->amount],
                    ],
                ]);
                $allocation->update(['journal_entry_id' => $entry->id]);
            }
        });
    }

    public function reverseRecognitions(User $actor, Expense $expense, string $date): void
    {
        foreach ($expense->prepaidAllocations()->whereNotNull('journal_entry_id')->whereNull('reversal_entry_id')->lockForUpdate()->get() as $allocation) {
            if ($allocation->recognition_date->toDateString() > $date) {
                throw ValidationException::withMessages(['reversal_date' => __('prepaid.reversal_date')]);
            }
            $entry = app(AccountingJournalService::class)->postAutomaticSource($actor, [
                'entry_date' => $date, 'branch_id' => $expense->branch_id,
                'reference' => 'REV-PREPAID-'.$allocation->id,
                'sync_key' => 'prepaid:reversal:'.$allocation->id,
                'description' => 'Reverse prepaid expense: '.$expense->title,
                'lines' => [
                    ['account_id' => $expense->prepaid_account_id, 'debit' => $allocation->amount, 'credit' => 0],
                    ['account_id' => $expense->accounting_account_id, 'debit' => 0, 'credit' => $allocation->amount],
                ],
            ]);
            $allocation->update(['reversal_entry_id' => $entry->id]);
        }
    }
}
