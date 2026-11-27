<?php

namespace App\Services\Tenant\Accounting;

use App\Models\AccountingAccount;
use App\Models\AccountingCalendarEvent;
use App\Models\AccountingFiscalYear;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalLine;
use App\Models\AccountingPeriod;
use App\Models\Business;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountingJournalService
{
    public const ENTRY_TYPES = [
        'manual' => 'Manual Journal',
        'opening_balance' => 'Opening Balance',
        'adjusting' => 'Adjusting Entry',
        'stock_correction' => 'Stock Correction',
        'operational_sync' => 'Operations Sync',
        'reversal' => 'Reversal Entry',
        'purchase_receipt' => 'Purchase Receipt',
        'supplier_payment' => 'Supplier Payment',
        'cash_transfer' => 'Cash / Bank Transfer',
        'payroll_accrual' => 'Payroll Accrual',
        'payroll_payment' => 'Payroll Payment',
        'employee_loan_disbursement' => 'Employee Loan Disbursement',
        'employee_loan_repayment' => 'Employee Loan Repayment',
    ];

    /**
     * Explicitly ensure Chart of Accounts, Financial Years & Monthly Periods,
     * and ALL Sales, Purchases & Expenses are synchronized into Accounting & Finance
     * for an Enterprise business without requiring manual setup.
     */
    public function autoBootstrapAndSyncAll(?User $actor): void
    {
        if ($actor && app(AccountingAccess::class)->canSyncOperations($actor)) {
            $this->syncBranchOperations($actor, []);
        }
    }

    private function ensureFiscalYearsAndPeriodsExist(int $businessId, ?int $actorId): void
    {
        $minDates = collect([
            DB::table('sales')->where('business_id', $businessId)->min('sale_date'),
            DB::table('purchases')->where('business_id', $businessId)->min('purchase_date'),
            Schema::hasTable('expenses')
                ? DB::table('expenses')->where('business_id', $businessId)->min('expense_date')
                : null,
        ])->filter();

        $currentYear = (int) now()->year;
        $earliestYear = $minDates->isNotEmpty()
            ? max(2000, min($currentYear, (int) CarbonImmutable::parse($minDates->min())->year))
            : $currentYear;

        for ($yr = $earliestYear; $yr <= $currentYear; $yr++) {
            $this->ensureFiscalYearForYear($businessId, $yr, $actorId);
        }
    }

    public function ensureFiscalYearForYear(int $businessId, int $yr, ?int $actorId = null): void
    {
        $yearStart = CarbonImmutable::create($yr, 1, 1)->startOfDay();
        $yearEnd = CarbonImmutable::create($yr, 12, 31)->startOfDay();

        $overlaps = AccountingFiscalYear::where('business_id', $businessId)
            ->whereDate('starts_on', '<=', $yearEnd->toDateString())
            ->whereDate('ends_on', '>=', $yearStart->toDateString())
            ->exists();

        if ($overlaps) {
            return;
        }

        $baseName = 'FY '.$yr;
        $name = $baseName;
        $suffix = 2;
        while (AccountingFiscalYear::where('business_id', $businessId)->where('name', $name)->exists()) {
            $name = $baseName.' ('.$suffix++.')';
        }

        $fiscalYear = new AccountingFiscalYear;
        $fiscalYear->forceFill([
            'business_id' => $businessId,
            'name' => $name,
            'starts_on' => $yearStart->toDateString(),
            'ends_on' => $yearEnd->toDateString(),
            'status' => 'open',
            'created_by' => $actorId,
        ])->save();

        $periodNum = 1;
        for ($cursor = $yearStart; $cursor->lte($yearEnd); $cursor = $pEnd->addDay()) {
            $pEnd = $cursor->endOfMonth()->startOfDay()->min($yearEnd);
            $period = new AccountingPeriod;
            $period->forceFill([
                'business_id' => $businessId,
                'fiscal_year_id' => $fiscalYear->id,
                'period_number' => $periodNum++,
                'starts_on' => $cursor->toDateString(),
                'ends_on' => $pEnd->toDateString(),
                'status' => 'open',
            ])->save();
        }

        if (Schema::hasTable('accounting_calendar_events')) {
            $event = new AccountingCalendarEvent;
            $event->forceFill([
                'business_id' => $businessId,
                'fiscal_year_id' => $fiscalYear->id,
                'period_id' => null,
                'actor_id' => $actorId,
                'action' => 'created',
                'from_status' => null,
                'to_status' => 'open',
                'reason' => 'Auto-generated financial year and monthly periods',
                'created_at' => now(),
            ])->save();
        }
    }

    public function resolveOrCreateOpenPeriodForDate(int $businessId, string $date, ?int $actorId = null): AccountingPeriod
    {
        $period = AccountingPeriod::where('business_id', $businessId)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->with('fiscalYear')
            ->first();

        if (! $period) {
            $yr = (int) CarbonImmutable::parse($date)->year;
            $this->ensureFiscalYearForYear($businessId, $yr, $actorId);
            $period = AccountingPeriod::where('business_id', $businessId)
                ->whereDate('starts_on', '<=', $date)
                ->whereDate('ends_on', '>=', $date)
                ->with('fiscalYear')
                ->first();
        }

        if (! $period) {
            $target = CarbonImmutable::parse($date);
            $fiscalYear = AccountingFiscalYear::where('business_id', $businessId)
                ->where('status', 'open')
                ->whereDate('ends_on', '>=', $date)
                ->whereDate('starts_on', '>', $date)
                ->orderBy('starts_on')
                ->first();

            if ($fiscalYear) {
                $oldStart = $fiscalYear->starts_on->startOfDay();
                $newStart = $target->startOfMonth()->min($target->startOfYear());
                $fiscalYear->forceFill(['starts_on' => $newStart->toDateString()])->save();

                $highestPeriod = (int) $fiscalYear->periods()->max('period_number');
                for ($cursor = $newStart; $cursor->lt($oldStart); $cursor = $pEnd->addDay()) {
                    $pEnd = $cursor->endOfMonth()->startOfDay()->min($oldStart->subDay());
                    $p = new AccountingPeriod;
                    $p->forceFill([
                        'business_id' => $businessId,
                        'fiscal_year_id' => $fiscalYear->id,
                        'period_number' => ++$highestPeriod,
                        'starts_on' => $cursor->toDateString(),
                        'ends_on' => $pEnd->toDateString(),
                        'status' => 'open',
                    ])->save();
                }

                $period = AccountingPeriod::where('business_id', $businessId)
                    ->whereDate('starts_on', '<=', $date)
                    ->whereDate('ends_on', '>=', $date)
                    ->with('fiscalYear')
                    ->first();
            }
        }

        if (! $period) {
            $this->invalid('entry_date', 'no_period_for_date');
        }

        if ($period->status !== 'open' || ! $period->fiscalYear || $period->fiscalYear->status !== 'open') {
            $this->invalid('entry_date', 'period_closed_for_posting');
        }

        return $period;
    }

    public function postAutomaticSource(User $actor, array $input): AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->availableTo($actor), 403);
        abort_unless(preg_match('/^(payables:(purchase|payment|allocation|funding|discount)|sales:(sale|payment|return|delete)|inventory:(opening|correction|price)|transfers:(dispatch|release|receipt|return)|payroll:(accrual|payment)|employee-loans:(disbursement|repayment|interest)|expenses:(reversal|payment)|prepaid:(recognition|reversal)):[1-9][0-9]*$/', $input['sync_key'] ?? ''), 422);

        return DB::transaction(function () use ($actor, $input) {
            $this->lockBusiness($actor->business_id);
            $data = Validator::make($input, [
                'entry_date' => ['required', 'date_format:Y-m-d'],
                'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)],
                'reference' => ['nullable', 'string'],
                'description' => ['required', 'string'],
                'lines' => ['required', 'array', 'min:2'],
            ])->validate();
            $lines = $this->validateAndNormalizeLines($actor->business_id, $data['lines']);
            $existing = AccountingJournalEntry::where('business_id', $actor->business_id)->where('sync_key', $input['sync_key'])->first();
            if ($existing) {
                if (str_starts_with($input['sync_key'], 'transfers:')
                    || str_starts_with($input['sync_key'], 'inventory:correction:')
                    || str_starts_with($input['sync_key'], 'inventory:price:')
                    || str_starts_with($input['sync_key'], 'payroll:')
                    || str_starts_with($input['sync_key'], 'employee-loans:')
                    || str_starts_with($input['sync_key'], 'expenses:payment:')
                    || str_starts_with($input['sync_key'], 'prepaid:')) {
                    $normalize = fn ($rows) => collect($rows)->map(fn ($line) => [
                        'account_id' => (int) data_get($line, 'account_id'),
                        'debit' => (int) round((float) data_get($line, 'debit') * 100),
                        'credit' => (int) round((float) data_get($line, 'credit') * 100),
                    ])->sortBy('account_id')->values()->all();
                    if ($normalize($existing->lines) !== $normalize($lines)) {
                        $this->invalid('accounting', 'payables_posted_source_changed');
                    }
                }
                if ($existing->status !== 'posted' || $existing->entry_date->toDateString() !== $data['entry_date']
                    || (int) $existing->branch_id !== (int) ($data['branch_id'] ?? 0)
                    || abs((float) $existing->total_debit - collect($lines)->sum('debit')) > 0.005) {
                    $this->invalid('accounting', 'payables_posted_source_changed');
                }

                return $existing;
            }
            $period = $this->resolveOrCreateOpenPeriodForDate($actor->business_id, $data['entry_date'], $actor->id);

            return $this->persistEntry(
                businessId: $actor->business_id, branchId: $data['branch_id'] ?? null,
                period: $period, entryDate: $data['entry_date'],
                entryType: match (true) {
                    str_starts_with($input['sync_key'], 'expenses:payment:') => 'expense_payment',
                    str_starts_with($input['sync_key'], 'expenses:reversal:') => 'reversal',
                    str_starts_with($input['sync_key'], 'prepaid:reversal:') => 'reversal',
                    str_starts_with($input['sync_key'], 'prepaid:recognition:') => 'prepaid_expense',
                    str_starts_with($input['sync_key'], 'inventory:opening:') => 'opening_stock',
                    str_starts_with($input['sync_key'], 'inventory:') => 'stock_correction',
                    str_starts_with($input['sync_key'], 'transfers:') => 'stock_transfer',
                    str_starts_with($input['sync_key'], 'sales:sale:') => 'sale',
                    str_starts_with($input['sync_key'], 'sales:payment:') => 'customer_payment',
                    str_starts_with($input['sync_key'], 'sales:return:') => 'sale_return',
                    str_starts_with($input['sync_key'], 'sales:delete:') => 'sale_cancellation',
                    str_starts_with($input['sync_key'], 'payables:purchase:') => 'purchase_receipt',
                    str_starts_with($input['sync_key'], 'payables:discount:') => 'purchase_receipt',
                    str_starts_with($input['sync_key'], 'payables:allocation:') => 'branch_funding',
                    str_starts_with($input['sync_key'], 'payables:funding:') => 'branch_funding',
                    str_starts_with($input['sync_key'], 'payroll:accrual:') => 'payroll_accrual',
                    str_starts_with($input['sync_key'], 'payroll:payment:') => 'payroll_payment',
                    str_starts_with($input['sync_key'], 'employee-loans:repayment:') => 'employee_loan_repayment',
                    str_starts_with($input['sync_key'], 'employee-loans:') => 'employee_loan_disbursement',
                    default => 'supplier_payment',
                },
                reference: mb_substr($data['reference'] ?? '', 0, 120), syncKey: $input['sync_key'],
                description: $data['description'], createdBy: $actor->id, lines: $lines
            );
        });
    }

    public function create(User $actor, array $input): AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canManageJournals($actor), 403);

        return $this->createAuthorizedEntry($actor, $input);
    }

    public function createReceivableEntry(User $actor, array $input): AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canManageReceivables($actor), 403);

        return $this->createAuthorizedEntry($actor, $input);
    }

    public function createLiabilityEntry(User $actor, array $input): AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canManageLiabilities($actor), 403);

        return $this->createAuthorizedEntry($actor, $input);
    }

    public function createPaymentVoucher(User $actor, array $input): AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canManagePayables($actor), 403);

        return $this->createAuthorizedEntry($actor, $input);
    }

    private function createAuthorizedEntry(User $actor, array $input): AccountingJournalEntry
    {
        return DB::transaction(function () use ($actor, $input) {
            $this->lockBusiness($actor->business_id);

            $data = Validator::make($input, [
                'entry_date' => ['required', 'date_format:Y-m-d'],
                'entry_type' => ['required', Rule::in(['manual', 'opening_balance', 'adjusting'])],
                'branch_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('branches', 'id')->where('business_id', $actor->business_id),
                ],
                'reference' => ['nullable', 'string', 'max:120'],
                'description' => ['required', 'string', 'max:1000'],
                'lines' => ['required', 'array', 'min:2'],
                'lines.*.account_id' => ['required', 'integer'],
                'lines.*.description' => ['nullable', 'string', 'max:255'],
                'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
                'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            ])->validate();

            if (trim($data['description']) === '') {
                throw ValidationException::withMessages([
                    'description' => __('validation.required', ['attribute' => __('accounting.description')]),
                ]);
            }

            $period = $this->resolveOpenPeriodForDate($actor->business_id, $data['entry_date']);
            $normalizedLines = $this->validateAndNormalizeLines($actor->business_id, $data['lines']);

            return $this->persistEntry(
                businessId: $actor->business_id,
                branchId: ! empty($data['branch_id']) ? (int) $data['branch_id'] : null,
                period: $period,
                entryDate: $data['entry_date'],
                entryType: $data['entry_type'],
                reference: isset($data['reference']) ? trim((string) $data['reference']) : null,
                syncKey: null,
                description: trim($data['description']),
                createdBy: $actor->id,
                lines: $normalizedLines
            );
        });
    }

    public function postCashBankEntry(User $actor, array $input): AccountingJournalEntry
    {
        $access = app(AccountingAccess::class);
        abort_unless(($input['entry_type'] ?? null) === 'cash_transfer'
            ? $access->canTransferCashBank($actor) : $access->canReconcileCashBank($actor), 403);

        return DB::transaction(function () use ($actor, $input) {
            $this->lockBusiness($actor->business_id);

            $data = Validator::make($input, [
                'entry_date' => ['required', 'date_format:Y-m-d'],
                'entry_type' => ['required', Rule::in(['cash_transfer', 'adjusting'])],
                'branch_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('branches', 'id')->where('business_id', $actor->business_id),
                ],
                'reference' => ['nullable', 'string', 'max:120'],
                'description' => ['required', 'string', 'max:1000'],
                'lines' => ['required', 'array', 'min:2'],
                'lines.*.account_id' => ['required', 'integer'],
                'lines.*.description' => ['nullable', 'string', 'max:255'],
                'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
                'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            ])->validate();

            $period = $this->resolveOrCreateOpenPeriodForDate($actor->business_id, $data['entry_date'], $actor->id);
            $normalizedLines = $this->validateAndNormalizeLines($actor->business_id, $data['lines']);

            return $this->persistEntry(
                businessId: $actor->business_id,
                branchId: ! empty($data['branch_id']) ? (int) $data['branch_id'] : null,
                period: $period,
                entryDate: $data['entry_date'],
                entryType: $data['entry_type'],
                reference: isset($data['reference']) ? trim((string) $data['reference']) : null,
                syncKey: null,
                description: trim($data['description']),
                createdBy: $actor->id,
                lines: $normalizedLines
            );
        });
    }

    public function canDeleteLedgerTransaction(User $actor, AccountingJournalEntry $entry): bool
    {
        if ((int) $entry->business_id !== (int) $actor->business_id
            || ! app(AccountingAccess::class)->canReverseJournals($actor)
            || $entry->status !== 'posted' || $entry->entry_type === 'reversal'
            || $entry->reversed_entry_id !== null) {
            return false;
        }
        if (! $actor->isBusinessOwner()
            && ! in_array((int) $entry->branch_id, $actor->assignedBranchIds(), true)) {
            return false;
        }

        $key = (string) $entry->sync_key;
        return ($key === '' && in_array($entry->entry_type, ['manual', 'adjusting', 'cash_transfer'], true))
            || ($actor->isBusinessOwner() && $entry->entry_type === 'stock_correction'
                && preg_match('/^inventory:(correction|price):[1-9][0-9]*$/', $key));
    }

    public function deleteLedgerTransaction(User $actor, int $entryId, array $input): AccountingJournalEntry
    {
        return $this->reverseEntry($actor, $entryId, $input, false, ledgerDeletion: true);
    }

    public function reverse(User $actor, int $entryId, array $input): AccountingJournalEntry
    {
        return $this->reverseEntry($actor, $entryId, $input, false);
    }

    public function reverseLoanFunding(User $actor, \App\Models\AccountingLoan $loan, array $input): AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canManageLiabilities($actor), 403);

        return $this->reverseEntry($actor, $loan->funding_entry_id, $input, false, $loan->id);
    }

    public function reversePayrollAccrual(User $actor, int $entryId, array $input): AccountingJournalEntry
    {
        return $this->reverseEntry($actor, $entryId, $input, true);
    }

    public function reversePurchasePayment(User $actor, int $entryId, array $input, \App\Models\Payment $payment): AccountingJournalEntry
    {
        $purchase = $payment->payable;
        abort_unless($purchase instanceof \App\Models\Purchase
            && (int) $purchase->business_id === (int) $actor->business_id
            && (int) $payment->business_id === (int) $actor->business_id
            && app(AccountingAccess::class)->canManagePayables($actor), 403);
        abort_unless($actor->isBusinessOwner() || in_array((int) $purchase->branch_id, $actor->assignedBranchIds(), true), 403);

        return $this->reverseEntry($actor, $entryId, $input, false, null, $payment->id);
    }

    private function reverseEntry(User $actor, int $entryId, array $input, bool $payrollAccrual, ?int $loanId = null, ?int $purchasePaymentId = null, bool $ledgerDeletion = false): AccountingJournalEntry
    {
        abort_unless($loanId !== null || $purchasePaymentId !== null || app(AccountingAccess::class)->canReverseJournals($actor), 403);

        $validated = Validator::make($input, [
            'reason' => ['required', 'string', 'max:1000'],
            'reversal_date' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();

        $reason = trim($validated['reason']);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => __('validation.required', ['attribute' => __('accounting.reason')]),
            ]);
        }

        return DB::transaction(function () use ($actor, $entryId, $validated, $reason, $payrollAccrual, $loanId, $purchasePaymentId, $ledgerDeletion) {
            $this->lockBusiness($actor->business_id);

            if ($loanId !== null) {
                $loan = \App\Models\AccountingLoan::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($loanId);
                abort_unless((int) $loan->funding_entry_id === (int) $entryId, 404);
                app(LoanService::class)->authorize($actor, $loan, true);
                if ($loan->payments()->exists()) {
                    throw ValidationException::withMessages(['loan' => __('accounting.loan_correction_has_payments')]);
                }
            }

            $original = AccountingJournalEntry::where('business_id', $actor->business_id)
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($entryId);

            if ($ledgerDeletion) {
                abort_unless($this->canDeleteLedgerTransaction($actor, $original), 403);
            }

            if ($loanId !== null) {
                abort_unless($original->sync_key === 'loans:funding:'.$loanId, 422);
            }
            if ($purchasePaymentId !== null) {
                abort_unless(in_array($original->sync_key, [
                    'payables:payment:'.$purchasePaymentId,
                    'payables:allocation:'.$purchasePaymentId,
                    'payables:funding:'.$purchasePaymentId,
                ], true), 422);
            }

            if ($original->status === 'reversed' || $original->reversed_entry_id !== null) {
                $this->invalid('status', 'journal_already_reversed');
            }

            if ($original->entry_type === 'reversal') {
                $this->invalid('status', 'cannot_reverse_reversal');
            }
            $isPayrollAccrual = str_starts_with((string) $original->sync_key, 'payroll:accrual:');
            if ($payrollAccrual && ! $isPayrollAccrual) {
                $this->invalid('status', 'payables_source_reversal_blocked');
            }
            if ((str_starts_with((string) $original->sync_key, 'opening_balance:')
                || str_starts_with((string) $original->sync_key, 'manual-receivables:')
                || (str_starts_with((string) $original->sync_key, 'loans:') && $loanId === null)
                || str_starts_with((string) $original->sync_key, 'employee-loans:')
                || (str_starts_with((string) $original->sync_key, 'payables:') && $purchasePaymentId === null)
                || str_starts_with((string) $original->sync_key, 'sales:')
                || str_starts_with((string) $original->sync_key, 'inventory:opening:')
                || (! $ledgerDeletion && str_starts_with((string) $original->sync_key, 'inventory:correction:'))
                || (! $ledgerDeletion && str_starts_with((string) $original->sync_key, 'inventory:price:'))
                || str_starts_with((string) $original->sync_key, 'transfers:')
                || str_starts_with((string) $original->sync_key, 'sync:')
                || str_starts_with((string) $original->sync_key, 'sync-adjust:')
                || ($isPayrollAccrual && ! $payrollAccrual)
                || str_starts_with((string) $original->sync_key, 'expenses:payment:')
                || str_starts_with((string) $original->sync_key, 'payroll:payment:'))) {
                $this->invalid('status', 'payables_source_reversal_blocked');
            }

            $reversalDate = $validated['reversal_date'] ?? $original->entry_date->toDateString();
            $period = $this->resolveOpenPeriodForDate($actor->business_id, $reversalDate);

            $reversalLines = [];
            foreach ($original->lines as $line) {
                $reversalLines[] = [
                    'account_id' => (int) $line->account_id,
                    'description' => $line->description,
                    'debit' => round((float) $line->credit, 2),
                    'credit' => round((float) $line->debit, 2),
                ];
            }

            $reversalEntry = $this->persistEntry(
                businessId: $actor->business_id,
                branchId: $original->branch_id,
                period: $period,
                entryDate: $reversalDate,
                entryType: 'reversal',
                reference: $original->entry_number,
                syncKey: null,
                description: __('accounting.reversal_of', ['number' => $original->entry_number]).' — '.$reason,
                createdBy: $actor->id,
                lines: $reversalLines
            );

            $original->forceFill([
                'status' => 'reversed',
                'reversed_entry_id' => $reversalEntry->id,
                'reversal_reason' => $reason,
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
            ])->save();

            return $reversalEntry;
        });
    }

    /**
     * Opt-in, non-blocking synchronization of Branch/Business Sales, Purchases & Expenses
     * into the Enterprise General Ledger for a selected open AccountingPeriod.
     * Never modifies or blocks POS, Sales, Purchases, or Expenses tables/workflows.
     */
    public function syncBranchOperations(User $actor, array $input): array
    {
        abort_unless(app(AccountingAccess::class)->canSyncOperations($actor), 403);

        return DB::transaction(function () use ($actor, $input) {
            $businessId = (int) $actor->business_id;
            $this->lockBusiness($businessId);
            $data = Validator::make($input, [
                'period_id' => ['nullable', 'integer', Rule::exists('accounting_periods', 'id')->where('business_id', $businessId)],
                'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            ])->validate();
            $periodId = ! empty($data['period_id']) ? (int) $data['period_id'] : null;
            $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
            app(AccountingBranchScope::class)->authorize($actor, $branchId);
            if ($periodId) {
                $period = AccountingPeriod::where('business_id', $businessId)->findOrFail($periodId);
                $this->resolveOpenPeriodForDate($businessId, $period->starts_on->toDateString());
            }
            // Historical expense receipts must be reclassified together with their COGS.
            if (app(InventoryAccountingReconciliation::class)->hasExpenseReceipts($businessId)) {
                $this->invalid('accounting', 'inventory_reconciliation_required');
            }
            if ($branchId && AccountingJournalEntry::where('business_id', $businessId)->whereNull('branch_id')
                ->where('status', 'posted')->where('sync_key', 'like', 'sync:%:branch:all')
                ->when($periodId, fn ($q) => $q->where('period_id', $periodId))->exists()) {
                throw ValidationException::withMessages(['branch_id' => 'Sync all branches first to reconcile older consolidated summaries.']);
            }
            app(ChartOfAccountsService::class)->initialize($businessId);
            $this->ensureFiscalYearsAndPeriodsExist($businessId, $actor->id);
            $before = AccountingJournalEntry::where('business_id', $businessId)->count();
            app(OpeningBalanceService::class)->syncOperations($actor, $periodId, $branchId);
            $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($businessId);
            $periods = AccountingPeriod::where('business_id', $businessId)
                ->when($periodId, fn ($q) => $q->whereKey($periodId))
                ->where('status', 'open')->whereHas('fiscalYear', fn ($q) => $q->where('status', 'open'))->with('fiscalYear')->get();
            $expenseTotal = 0;
            if (Schema::hasTable('expenses')) {
                foreach ($periods as $period) {
                    $rows = DB::table('expenses')->where('business_id', $businessId)
                        ->when(Schema::hasColumn('expenses', 'reversed_at'), fn ($q) => $q->whereNull('reversed_at'))
                        ->whereDate('expense_date', '>=', $period->starts_on)->whereDate('expense_date', '<=', $period->ends_on)
                        ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->get();
                    $byBranch = $rows->groupBy(fn ($row) => $row->branch_id ?? 'unassigned');
                    $expectedKeys = $byBranch->keys()->map(fn ($scope) => "sync:expenses:period:{$period->id}:branch:{$scope}");
                    $stale = AccountingJournalEntry::where('business_id', $businessId)->where('period_id', $period->id)
                        ->where('sync_key', 'like', 'sync:expenses:%')->where('status', 'posted')
                        ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->whereNotIn('sync_key', $expectedKeys)->get();
                    foreach ($stale as $entry) {
                        $this->syncSummary($businessId, $entry->branch_id, $period, $entry->entry_date->toDateString(), $entry->sync_key, $entry->reference, 'Reconcile obsolete expense scope', $actor->id, []);
                    }
                    foreach ($byBranch as $scope => $items) {
                        $amount = round((float) $items->sum('amount'), 2);
                        $expenseTotal += $amount;
                        if ($amount <= 0) {
                            continue;
                        }
                        $this->syncSummary($businessId, $scope === 'unassigned' ? null : (int) $scope, $period,
                            CarbonImmutable::today()->between($period->starts_on, $period->ends_on) ? CarbonImmutable::today()->toDateString() : $period->ends_on->toDateString(),
                            "sync:expenses:period:{$period->id}:branch:{$scope}", 'SYNC-EXPENSES-P'.$period->period_number,
                            'Operating expenses summary', $actor->id,
                            app(ExpenseAccountingService::class)->lines($items, app(AccountingMappingService::class)->resolveMappedAccounts($businessId, $scope === 'unassigned' ? null : (int) $scope)));
                    }
                }
            }

            return ['synced_entries' => AccountingJournalEntry::where('business_id', $businessId)->count() - $before,
                'sales' => 0, 'purchases' => 0, 'expenses' => $expenseTotal];
        });
    }

    /** Effective net movements include immutable corrections to the original source. */
    public function effectiveSourceLines(AccountingJournalEntry $source): array
    {
        $entries = AccountingJournalEntry::where('business_id', $source->business_id)
            ->where('status', 'posted')->where(fn ($q) => $q->whereKey($source->id)->orWhere('sync_key', 'like', "sync-adjust:{$source->id}:%"))
            ->with('lines')->get();
        $net = [];
        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                $net[$line->account_id] = ($net[$line->account_id] ?? 0) + (int) round((float) $line->debit * 100) - (int) round((float) $line->credit * 100);
            }
        }
        ksort($net);

        return $net;
    }

    /** Preserve posted journals; add only the balanced difference to their target. */
    public function syncSummary(int $businessId, ?int $branchId, AccountingPeriod $period, string $date,
        string $key, ?string $reference, string $description, ?int $actorId, array $target): ?AccountingJournalEntry
    {
        return DB::transaction(function () use ($businessId, $branchId, $period, $date, $key, $reference, $description, $actorId, $target) {
            $this->lockBusiness($businessId);
            $resolved = $this->resolveOpenPeriodForDate($businessId, $date);
            abort_unless((int) $resolved->id === (int) $period->id, 422);
            $source = AccountingJournalEntry::where('business_id', $businessId)->where('sync_key', $key)->first();
            if ($source && $source->status !== 'posted') {
                $this->invalid('status', 'journal_already_reversed');
            }
            if (! $source) {
                if (! $target) {
                    return null;
                }
                $target = $this->validateAndNormalizeLines($businessId, $target);

                return $this->persistEntry($businessId, $branchId, $resolved, $date, 'operational_sync', $reference, $key, $description, $actorId, $target);
            }
            $net = [];
            foreach ($target as $line) {
                $id = (int) $line['account_id'];
                $net[$id] = ($net[$id] ?? 0) + (int) round(($line['debit'] ?? 0) * 100) - (int) round(($line['credit'] ?? 0) * 100);
            }
            foreach ($this->effectiveSourceLines($source) as $id => $value) {
                $net[$id] = ($net[$id] ?? 0) - $value;
            }
            $lines = [];
            foreach ($net as $id => $value) {
                if ($value !== 0) {
                    $lines[] = ['account_id' => $id, 'description' => 'Adjustment to '.$source->entry_number,
                        'debit' => max(0, $value) / 100, 'credit' => max(0, -$value) / 100];
                }
            }
            if (! $lines) {
                return $source;
            }
            $lines = $this->validateAndNormalizeLines($businessId, $lines);
            $sequence = AccountingJournalEntry::where('business_id', $businessId)->where('sync_key', 'like', "sync-adjust:{$source->id}:%")->count() + 1;

            return $this->persistEntry($businessId, $branchId, $resolved, $date, 'adjusting', $source->entry_number,
                "sync-adjust:{$source->id}:{$sequence}", $description.' · '.$source->entry_number, $actorId, $lines);
        });
    }

    public function resolveOpenPeriodForDate(int $businessId, string $date): AccountingPeriod
    {
        $period = AccountingPeriod::where('business_id', $businessId)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->with('fiscalYear')
            ->first();

        if (! $period) {
            $this->invalid('entry_date', 'no_period_for_date');
        }

        if ($period->status !== 'open' || ! $period->fiscalYear || $period->fiscalYear->status !== 'open') {
            $this->invalid('entry_date', 'period_closed_for_posting');
        }

        return $period;
    }

    private function validateAndNormalizeLines(int $businessId, array $rawLines): array
    {
        $accounts = AccountingAccount::where('business_id', $businessId)->get()->keyBy('id');
        $normalized = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach (array_values($rawLines) as $index => $line) {
            $accountId = (int) ($line['account_id'] ?? 0);
            $account = $accounts->get($accountId);

            if (! $account || $account->is_group || ! $account->is_active) {
                throw ValidationException::withMessages([
                    "lines.{$index}.account_id" => __('accounting.posting_account_required'),
                ]);
            }

            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if (($debit <= 0 && $credit <= 0) || ($debit > 0 && $credit > 0)) {
                throw ValidationException::withMessages([
                    "lines.{$index}.debit" => __('accounting.line_requires_debit_or_credit'),
                ]);
            }

            $totalDebit = round($totalDebit + $debit, 2);
            $totalCredit = round($totalCredit + $credit, 2);

            $normalized[] = [
                'account_id' => $account->id,
                'description' => isset($line['description']) && trim((string) $line['description']) !== ''
                    ? trim((string) $line['description'])
                    : null,
                'debit' => $debit,
                'credit' => $credit,
            ];
        }

        if (count($normalized) < 2) {
            $this->invalid('lines', 'minimum_two_lines');
        }

        if ($totalDebit <= 0 || abs($totalDebit - $totalCredit) > 0.005) {
            $this->invalid('lines', 'unbalanced_entry');
        }

        return $normalized;
    }

    private function persistEntry(
        int $businessId,
        ?int $branchId,
        AccountingPeriod $period,
        string $entryDate,
        string $entryType,
        ?string $reference,
        ?string $syncKey,
        string $description,
        ?int $createdBy,
        array $lines
    ): AccountingJournalEntry {
        $totalDebit = round((float) collect($lines)->sum('debit'), 2);
        $totalCredit = round((float) collect($lines)->sum('credit'), 2);

        $entryNumber = $this->nextEntryNumber($businessId);

        $entry = new AccountingJournalEntry;
        $entry->forceFill([
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'fiscal_year_id' => $period->fiscal_year_id,
            'period_id' => $period->id,
            'entry_number' => $entryNumber,
            'entry_date' => $entryDate,
            'entry_type' => $entryType,
            'reference' => $reference ?: null,
            'sync_key' => $syncKey,
            'description' => $description,
            'status' => 'posted',
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'created_by' => $createdBy,
        ])->save();

        foreach (array_values($lines) as $idx => $lineData) {
            $line = new AccountingJournalLine;
            $line->forceFill([
                'business_id' => $businessId,
                'journal_entry_id' => $entry->id,
                'account_id' => $lineData['account_id'],
                'line_number' => $idx + 1,
                'description' => $lineData['description'] ?? null,
                'debit' => $lineData['debit'],
                'credit' => $lineData['credit'],
            ])->save();
        }

        return $entry->load(['lines.account', 'period', 'fiscalYear', 'branch', 'creator']);
    }

    private function nextEntryNumber(int $businessId): string
    {
        $count = AccountingJournalEntry::where('business_id', $businessId)->count();
        do {
            $count++;
            $candidate = 'JE-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
        } while (AccountingJournalEntry::where('business_id', $businessId)->where('entry_number', $candidate)->exists());

        return $candidate;
    }

    private function lockBusiness(int $businessId): void
    {
        Business::whereKey($businessId)->lockForUpdate()->firstOrFail();
    }

    private function invalid(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('accounting.'.$key)]);
    }
}
