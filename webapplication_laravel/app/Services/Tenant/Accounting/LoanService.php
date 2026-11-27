<?php

namespace App\Services\Tenant\Accounting;

use App\Models\AccountingLoan;
use App\Models\AccountingLoanPayment;
use App\Models\AccountingLoanAllocation;
use App\Models\AccountingJournalEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoanService
{
    public function attach(User $actor, array $funding, array $input, AccountingJournalEntry $entry): AccountingLoan
    {
        $terms = Validator::make($input, [
            'interest_rate' => ['nullable', 'numeric', 'decimal:0,4', 'min:0', 'max:1000'],
            'fixed_interest_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'rate_period' => ['nullable', Rule::in(['month', 'year'])],
            'interest_method' => ['nullable', Rule::in(['flat', 'reducing'])],
            'term_length' => ['nullable', 'integer', 'min:1', 'max:360'],
            'term_unit' => ['nullable', Rule::in(['months', 'years'])],
            'frequency' => ['nullable', Rule::in(['monthly', 'weekly', 'end'])],
            'first_due_on' => ['nullable', 'date_format:Y-m-d', 'after:'.$funding['entry_date']],
            'penalty_type' => ['nullable', Rule::in(['none', 'fixed', 'percent'])],
            'penalty_value' => ['nullable', 'numeric', 'decimal:0,4', 'min:0', 'max:999999999'],
            'grace_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'interest_account_id' => ['nullable', 'integer', $this->expenseRule($actor)],
            'penalty_account_id' => ['nullable', 'integer', $this->expenseRule($actor)],
        ])->validate();
        if (isset($terms['fixed_interest_amount']) && ($terms['interest_method'] ?? 'flat') !== 'flat') {
            throw ValidationException::withMessages(['fixed_interest_amount' => __('accounting.loan_fixed_interest_flat_only')]);
        }
        $months = ($terms['term_length'] ?? 12) * (($terms['term_unit'] ?? 'months') === 'years' ? 12 : 1);
        if ($months > 360) {
            throw ValidationException::withMessages(['term_length' => __('accounting.loan_max_term')]);
        }
        $start = CarbonImmutable::parse($funding['entry_date']);
        $end = $start->addMonthsNoOverflow($months);
        $frequency = $terms['frequency'] ?? 'monthly';
        $first = $frequency === 'end' ? $end : CarbonImmutable::parse($terms['first_due_on'] ?? ($frequency === 'weekly' ? $start->addWeek() : $start->addMonthNoOverflow()));
        if ($first->gt($end)) {
            throw ValidationException::withMessages(['first_due_on' => __('accounting.loan_first_due_invalid')]);
        }
        $penaltyType = $terms['penalty_type'] ?? 'none';
        if ($penaltyType === 'percent' && ($terms['penalty_value'] ?? 0) > 100) {
            throw ValidationException::withMessages(['penalty_value' => __('accounting.loan_percent_limit')]);
        }
        $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $funding['branch_id'] ?? null);
        $hasInterest = isset($terms['fixed_interest_amount'])
            ? (float) $terms['fixed_interest_amount'] > 0
            : (float) ($terms['interest_rate'] ?? 0) > 0;
        if ($hasInterest && empty($terms['interest_account_id']) && empty($mapped['operating_expenses'])) {
            throw ValidationException::withMessages(['interest_account_id' => __('accounting.posting_account_required')]);
        }
        if ($penaltyType !== 'none' && (float) ($terms['penalty_value'] ?? 0) > 0 && empty($terms['penalty_account_id']) && empty($mapped['operating_expenses'])) {
            throw ValidationException::withMessages(['penalty_account_id' => __('accounting.posting_account_required')]);
        }
        $loan = AccountingLoan::create([
            'business_id' => $actor->business_id, 'branch_id' => $funding['branch_id'], 'funding_entry_id' => $entry->id,
            'liability_account_id' => $funding['liability_account_id'], 'receiving_account_id' => $funding['receiving_account_id'],
            'interest_account_id' => $terms['interest_account_id'] ?? $mapped['operating_expenses']?->id,
            'penalty_account_id' => $terms['penalty_account_id'] ?? $mapped['operating_expenses']?->id,
            'lender' => trim($funding['lender']), 'principal' => round((float) $funding['amount'], 2),
            'starts_on' => $start->toDateString(), 'matures_on' => $end->toDateString(), 'first_due_on' => $first->toDateString(),
            'term_months' => $months, 'frequency' => $frequency,
            'interest_rate' => isset($terms['fixed_interest_amount']) ? 0 : ($terms['interest_rate'] ?? 0),
            'fixed_interest_amount' => $terms['fixed_interest_amount'] ?? null,
            'rate_period' => $terms['rate_period'] ?? 'year', 'interest_method' => $terms['interest_method'] ?? 'flat',
            'penalty_type' => $penaltyType, 'penalty_value' => $penaltyType === 'none' ? 0 : ($terms['penalty_value'] ?? 0),
            'grace_days' => $terms['grace_days'] ?? 0, 'reference' => $funding['reference'] ?? null, 'note' => $funding['note'] ?? null,
        ]);
        $loan->installments()->createMany(app(LoanSchedule::class)->build(array_replace($loan->toArray(), [
            'starts_on' => $loan->starts_on->toDateString(),
            'first_due_on' => $loan->first_due_on->toDateString(),
        ])));
        $entry->forceFill(['sync_key' => 'loans:funding:'.$loan->id])->save();

        return $loan;
    }

    public function authorize(User $actor, AccountingLoan $loan, bool $manage = false): void
    {
        abort_unless((int) $loan->business_id === (int) $actor->business_id, 404);
        $access = app(AccountingAccess::class);
        abort_unless($manage ? $access->canManageLiabilities($actor) : $access->canViewLiabilities($actor), 403);
        if (! $actor->isBusinessOwner()) {
            abort_unless(in_array((int) $loan->branch_id, $actor->assignedBranchIds(), true), 403);
        }
    }

    public function cancel(User $actor, AccountingLoan $loan, array $input): AccountingJournalEntry
    {
        $this->authorize($actor, $loan, true);

        return app(AccountingJournalService::class)->reverseLoanFunding($actor, $loan, [
            'reason' => $input['reason'] ?? '',
            'reversal_date' => now()->toDateString(),
        ]);
    }

    public function amend(User $actor, AccountingLoan $loan, array $input): AccountingLoan
    {
        $this->authorize($actor, $loan, true);
        $reason = Validator::make($input, [
            'correction_reason' => ['required', 'string', 'max:1000'],
        ])->validate()['correction_reason'];

        return DB::transaction(function () use ($actor, $loan, $input, $reason) {
            app(AccountingJournalService::class)->reverseLoanFunding($actor, $loan, [
                'reason' => $reason,
                'reversal_date' => $loan->fundingEntry->entry_date->toDateString(),
            ]);
            $entry = app(LiabilityService::class)->record($actor, $input);

            return AccountingLoan::where('funding_entry_id', $entry->id)->firstOrFail();
        });
    }

    /** Estimates contractual penalties without posting journal entries or changing the schedule. */
    public function statement(AccountingLoan $loan, string $asOf): array
    {
        $date = CarbonImmutable::parse($asOf)->startOfDay();
        $loan->loadMissing('installments.allocations.payment', 'payments.journalEntry');
        $rows = collect();
        foreach ($loan->installments as $installment) {
            $allocations = $installment->allocations->filter(fn ($a) => $a->payment->paid_on->toDateString() <= $asOf);
            $graceEnd = CarbonImmutable::parse($installment->due_on)->addDays($loan->grace_days);
            $beforeDeadline = $installment->allocations->filter(fn ($a) => $a->payment->paid_on->lte($graceEnd));
            $penaltyBase = max(0, $this->cents($installment->principal) + $this->cents($installment->interest)
                - $this->cents($beforeDeadline->sum('principal')) - $this->cents($beforeDeadline->sum('interest')));
            $penalty = 0;
            if ($date->gt($graceEnd) && $penaltyBase > 0) {
                $penalty = match ($loan->penalty_type) {
                    'fixed' => $this->cents($loan->penalty_value),
                    'percent' => (int) round($penaltyBase * (float) $loan->penalty_value / 100),
                    default => 0,
                };
            }
            $principal = max(0, $this->cents($installment->principal) - $this->cents($allocations->sum('principal')));
            $interest = max(0, $this->cents($installment->interest) - $this->cents($allocations->sum('interest')));
            $penalty = max(0, $penalty - $this->cents($allocations->sum('penalty')));
            $remaining = $principal + $interest + $penalty;
            $rows->push((object) [
                'installment' => $installment, 'principal' => $principal, 'interest' => $interest, 'penalty' => $penalty,
                'remaining' => $remaining, 'overdue' => $remaining > 0 && $installment->due_on->lt($date),
                'due' => $installment->due_on->lte($date),
            ]);
        }

        return [
            'rows' => $rows, 'principalRemaining' => $rows->sum('principal') / 100,
            'interestRemaining' => $rows->sum('interest') / 100, 'penaltyRemaining' => $rows->sum('penalty') / 100,
            'totalRemaining' => $rows->sum('remaining') / 100,
            'overdueAmount' => $rows->where('overdue', true)->sum('remaining') / 100,
            'dueAmount' => $rows->where('due', true)->sum('remaining') / 100,
        ];
    }

    public function pay(User $actor, AccountingLoan $loan, array $input): AccountingLoanPayment
    {
        $this->authorize($actor, $loan, true);
        $data = Validator::make($input, [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999999.99'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$loan->starts_on->toDateString(), 'before_or_equal:'.now()->toDateString()],
            'payment_account_id' => ['required', 'integer', Rule::exists('accounting_accounts', 'id')->where('business_id', $actor->business_id)
                ->where('type', 'asset')->where('is_active', true)->where('is_group', false)->where('normal_balance', 'debit')],
            'reference' => ['nullable', 'string', 'max:120'], 'request_token' => ['required', 'uuid'],
        ])->validate();

        return DB::transaction(function () use ($actor, $loan, $data) {
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            $loan = AccountingLoan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $existing = AccountingLoanPayment::where('request_token', $data['request_token'])->first();
            if ($existing) {
                if ((int) $existing->loan_id !== $loan->id || $this->cents($existing->amount) !== $this->cents($data['amount'])
                    || $existing->paid_on->toDateString() !== $data['paid_on'] || (int) $existing->payment_account_id !== (int) $data['payment_account_id']) {
                    throw ValidationException::withMessages(['request_token' => __('accounting.loan_retry_changed')]);
                }
                return $existing;
            }
            abort_unless($loan->fundingEntry->status === 'posted', 422);
            $last = $loan->payments()->max('paid_on');
            if ($last && $data['paid_on'] < $last) {
                throw ValidationException::withMessages(['paid_on' => __('accounting.loan_payment_chronological')]);
            }
            $statement = $this->statement($loan, $data['paid_on']);
            $remaining = $this->cents($data['amount']);
            if ($remaining > $this->cents($statement['totalRemaining'])) {
                throw ValidationException::withMessages(['amount' => __('accounting.loan_payment_too_large')]);
            }
            $totals = ['principal' => 0, 'interest' => 0, 'penalty' => 0];
            $allocations = [];
            foreach ($statement['rows'] as $row) {
                $parts = ['installment_id' => $row->installment->id, 'principal' => 0, 'interest' => 0, 'penalty' => 0];
                foreach (['penalty', 'interest', 'principal'] as $part) {
                    $take = min($remaining, $row->$part);
                    $parts[$part] = $take / 100;
                    $totals[$part] += $take;
                    $remaining -= $take;
                }
                if (array_sum([$parts['principal'], $parts['interest'], $parts['penalty']]) > 0) {
                    $allocations[] = $parts;
                }
                if ($remaining === 0) {
                    break;
                }
            }
            $lines = [];
            foreach (['principal' => $loan->liability_account_id, 'interest' => $loan->interest_account_id, 'penalty' => $loan->penalty_account_id] as $part => $accountId) {
                if ($totals[$part] > 0) {
                    $lines[] = ['account_id' => $accountId, 'debit' => $totals[$part] / 100, 'credit' => 0];
                }
            }
            $lines[] = ['account_id' => $data['payment_account_id'], 'debit' => 0, 'credit' => $this->cents($data['amount']) / 100];
            $journals = app(AccountingJournalService::class);
            $journals->resolveOrCreateOpenPeriodForDate($actor->business_id, $data['paid_on'], $actor->id);
            $entry = $journals->createLiabilityEntry($actor, [
                'branch_id' => $loan->branch_id, 'entry_date' => $data['paid_on'], 'entry_type' => 'manual',
                'reference' => $data['reference'] ?? null, 'description' => __('accounting.loan_payment_for', ['lender' => $loan->lender]), 'lines' => $lines,
            ]);
            $payment = AccountingLoanPayment::create([
                'loan_id' => $loan->id, 'journal_entry_id' => $entry->id, 'payment_account_id' => $data['payment_account_id'],
                'paid_on' => $data['paid_on'], 'amount' => $this->cents($data['amount']) / 100,
                'principal' => $totals['principal'] / 100, 'interest' => $totals['interest'] / 100, 'penalty' => $totals['penalty'] / 100,
                'reference' => $data['reference'] ?? null, 'request_token' => $data['request_token'],
            ]);
            foreach ($allocations as $parts) {
                AccountingLoanAllocation::create($parts + ['payment_id' => $payment->id]);
            }
            $entry->forceFill(['sync_key' => 'loans:payment:'.$payment->id])->save();

            return $payment;
        });
    }

    private function expenseRule(User $actor)
    {
        return Rule::exists('accounting_accounts', 'id')->where('business_id', $actor->business_id)
            ->where('type', 'expense')->where('is_active', true)->where('is_group', false);
    }

    private function cents($amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
