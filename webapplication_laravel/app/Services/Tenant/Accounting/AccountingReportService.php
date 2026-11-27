<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalLine;
use App\Models\AccountingPeriod;
use App\Models\Branch;
use App\Services\Tenant\Reports\InventoryValueService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountingReportService
{
    /**
     * Reconcile orphaned payroll reversal entries and company-scope payroll journals.
     */
    public function reconcilePayrollJournals(int $businessId): void
    {
        if (! Schema::hasTable('accounting_journal_entries') || ! Schema::hasTable('accounting_journal_lines')) {
            return;
        }

        // 1. Clean up orphaned payroll accrual/payment entries (and their reversals) whose PayrollRun was deleted
        if (Schema::hasTable('payroll_runs')) {
            $accrualEntries = AccountingJournalEntry::where('business_id', $businessId)
                ->where('sync_key', 'like', 'payroll:accrual:%')
                ->get(['id', 'sync_key', 'entry_number', 'reversed_entry_id', 'branch_id']);

            if ($accrualEntries->isNotEmpty()) {
                $existingRunIds = DB::table('payroll_runs')
                    ->where('business_id', $businessId)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $orphanIds = [];
                $orphanNumbers = [];
                foreach ($accrualEntries as $entry) {
                    $runId = (int) str_replace('payroll:accrual:', '', (string) $entry->sync_key);
                    if ($runId > 0 && ! in_array($runId, $existingRunIds, true)) {
                        $orphanIds[] = (int) $entry->id;
                        if ($entry->reversed_entry_id) {
                            $orphanIds[] = (int) $entry->reversed_entry_id;
                        }
                        if ($entry->entry_number) {
                            $orphanNumbers[] = $entry->entry_number;
                        }
                    }
                }

                if ($orphanNumbers !== []) {
                    $reversalIds = AccountingJournalEntry::where('business_id', $businessId)
                        ->where('entry_type', 'reversal')
                        ->whereIn('reference', $orphanNumbers)
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->all();
                    $orphanIds = array_values(array_unique(array_merge($orphanIds, $reversalIds)));
                }

                if ($orphanIds !== []) {
                    AccountingJournalLine::where('business_id', $businessId)
                        ->whereIn('journal_entry_id', $orphanIds)
                        ->delete();
                    AccountingJournalEntry::where('business_id', $businessId)
                        ->whereIn('id', $orphanIds)
                        ->delete();
                }
            }
        }

        // 2. Assign company-scope (branch_id = null) payroll journals to the employee/default branch
        $unallocatedPayrollEntries = AccountingJournalEntry::where('business_id', $businessId)
            ->whereNull('branch_id')
            ->where(function ($q) {
                $q->where('sync_key', 'like', 'payroll:accrual:%')
                    ->orWhere('sync_key', 'like', 'payroll:payment:%')
                    ->orWhereIn('entry_type', ['payroll_accrual', 'payroll_payment']);
            })
            ->get(['id', 'sync_key']);

        if ($unallocatedPayrollEntries->isNotEmpty()) {
            $defaultBranchId = Branch::where('business_id', $businessId)
                ->where('status', 'active')
                ->orderByDesc('is_main')
                ->orderBy('id')
                ->value('id');

            foreach ($unallocatedPayrollEntries as $entry) {
                $resolvedBranchId = null;
                $syncKey = (string) $entry->sync_key;

                if (str_starts_with($syncKey, 'payroll:payment:') && Schema::hasTable('payroll_payments') && Schema::hasTable('payroll_items')) {
                    $paymentId = (int) str_replace('payroll:payment:', '', $syncKey);
                    $resolvedBranchId = DB::table('payroll_payments as p')
                        ->join('payroll_items as i', 'i.id', '=', 'p.payroll_item_id')
                        ->where('p.business_id', $businessId)
                        ->where('p.id', $paymentId)
                        ->value('i.branch_id');
                } elseif (str_starts_with($syncKey, 'payroll:accrual:') && Schema::hasTable('payroll_items')) {
                    $runId = (int) str_replace('payroll:accrual:', '', $syncKey);
                    $resolvedBranchId = DB::table('payroll_items')
                        ->where('business_id', $businessId)
                        ->where('payroll_run_id', $runId)
                        ->whereNotNull('branch_id')
                        ->value('branch_id');
                }

                $targetBranchId = $resolvedBranchId ?: $defaultBranchId;
                if ($targetBranchId) {
                    AccountingJournalEntry::where('business_id', $businessId)
                        ->whereKey($entry->id)
                        ->update(['branch_id' => (int) $targetBranchId]);
                }
            }
        }
    }

    /**
     * Build the Enterprise General Ledger report with opening balance, chronological lines, and running balance.
     */
    public function generalLedger(int $businessId, array $filters = []): array
    {
        $this->reconcilePayrollJournals($businessId);

        $accounts = AccountingAccount::where('business_id', $businessId)
            ->where('is_group', false)
            ->when(! empty($filters['bank_only']), fn ($query) => $query->whereIn('id',
                DB::table('cash_bank_accounts')->where('business_id', $businessId)->where('type', 'bank')->select('account_id')
            ))
            ->orderBy('code')
            ->get();

        $accountId = ! empty($filters['account_id']) ? (int) $filters['account_id'] : null;
        $selectedAccount = $accountId ? $accounts->firstWhere('id', $accountId) : $accounts->first();
        $branchId = ! empty($filters['branch_id']) ? (int) $filters['branch_id'] : null;
        $allowedBranchIds = ! empty($filters['allowed_branch_ids']) ? (array) $filters['allowed_branch_ids'] : null;
        $periodId = ! empty($filters['period_id']) ? (int) $filters['period_id'] : null;
        $includeReversed = ! empty($filters['include_reversed']);

        $period = $periodId
            ? AccountingPeriod::where('business_id', $businessId)->find($periodId)
            : null;

        $fromDate = $period
            ? $period->starts_on->toDateString()
            : ($filters['from_date'] ?? null);
        $toDate = $period
            ? $period->ends_on->toDateString()
            : ($filters['to_date'] ?? null);

        $openingDebit = 0.0;
        $openingCredit = 0.0;
        $openingBalance = 0.0;

        if ($selectedAccount && $fromDate) {
            $openingTotals = DB::table('accounting_journal_lines as l')
                ->join('accounting_journal_entries as e', function ($join) {
                    $join->on('e.id', '=', 'l.journal_entry_id')
                        ->on('e.business_id', '=', 'l.business_id');
                })
                ->where('l.business_id', $businessId)
                ->where('l.account_id', $selectedAccount->id)
                ->when(! $includeReversed, fn ($q) => $q->where('e.status', 'posted')->where('e.entry_type', '!=', 'reversal'))
                ->when($branchId, fn ($q) => $q->where('e.branch_id', $branchId), fn ($q) => $allowedBranchIds ? $q->whereIn('e.branch_id', $allowedBranchIds) : $q)
                ->whereDate('e.entry_date', '<', $fromDate)
                ->selectRaw('COALESCE(SUM(l.debit), 0) as total_debit, COALESCE(SUM(l.credit), 0) as total_credit')
                ->first();

            $openingDebit = round((float) ($openingTotals->total_debit ?? 0), 2);
            $openingCredit = round((float) ($openingTotals->total_credit ?? 0), 2);
            $openingBalance = $this->signedBalance($selectedAccount->normal_balance, $openingDebit, $openingCredit);
        }

        $rows = collect();
        $periodDebit = 0.0;
        $periodCredit = 0.0;
        $runningBalance = $openingBalance;

        if ($selectedAccount) {
            $rawLines = DB::table('accounting_journal_lines as l')
                ->join('accounting_journal_entries as e', function ($join) {
                    $join->on('e.id', '=', 'l.journal_entry_id')
                        ->on('e.business_id', '=', 'l.business_id');
                })
                ->leftJoin('branches as b', 'b.id', '=', 'e.branch_id')
                ->where('l.business_id', $businessId)
                ->where('l.account_id', $selectedAccount->id)
                ->when(! $includeReversed, fn ($q) => $q->where('e.status', 'posted')->where('e.entry_type', '!=', 'reversal'))
                ->when($branchId, fn ($q) => $q->where('e.branch_id', $branchId), fn ($q) => $allowedBranchIds ? $q->whereIn('e.branch_id', $allowedBranchIds) : $q)
                ->when($fromDate, fn ($q) => $q->whereDate('e.entry_date', '>=', $fromDate))
                ->when($toDate, fn ($q) => $q->whereDate('e.entry_date', '<=', $toDate))
                ->orderBy('e.entry_date')
                ->orderBy('e.id')
                ->orderBy('l.line_number')
                ->select([
                    'l.id',
                    'l.journal_entry_id',
                    'l.description as line_description',
                    'l.debit',
                    'l.credit',
                    'e.entry_number',
                    'e.entry_date',
                    'e.entry_type',
                    'e.reference',
                    'e.description as entry_description',
                    'e.status',
                    'b.name as branch_name',
                ])
                ->get();

            foreach ($rawLines as $line) {
                $debit = round((float) $line->debit, 2);
                $credit = round((float) $line->credit, 2);
                $periodDebit = round($periodDebit + $debit, 2);
                $periodCredit = round($periodCredit + $credit, 2);
                $runningBalance = round(
                    $runningBalance + $this->signedBalance($selectedAccount->normal_balance, $debit, $credit),
                    2
                );

                $rows->push((object) [
                    'id' => $line->id,
                    'journal_entry_id' => $line->journal_entry_id,
                    'entry_number' => $line->entry_number,
                    'entry_date' => $line->entry_date,
                    'entry_type' => $line->entry_type,
                    'reference' => $line->reference,
                    'description' => $line->line_description ?: $line->entry_description,
                    'entry_description' => $line->entry_description,
                    'branch_name' => $line->branch_name,
                    'status' => $line->status,
                    'debit' => $debit,
                    'credit' => $credit,
                    'running_balance' => $runningBalance,
                ]);
            }
        }

        return [
            'accounts' => $accounts,
            'selectedAccount' => $selectedAccount,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'branchId' => $branchId,
            'periodId' => $periodId,
            'includeReversed' => $includeReversed,
            'openingBalance' => $openingBalance,
            'periodDebit' => $periodDebit,
            'periodCredit' => $periodCredit,
            'closingBalance' => $runningBalance,
            'rows' => $rows,
        ];
    }

    /**
     * Build cumulative ledger balances as of a date or the selected period end, including opening entries.
     */
    public function trialBalance(int $businessId, array $filters = []): array
    {
        $this->reconcilePayrollJournals($businessId);

        $branchId = ! empty($filters['branch_id']) ? (int) $filters['branch_id'] : null;
        $allowedBranchIds = ! empty($filters['allowed_branch_ids']) ? (array) $filters['allowed_branch_ids'] : null;
        $periodId = ! empty($filters['period_id']) ? (int) $filters['period_id'] : null;

        $period = $periodId
            ? AccountingPeriod::where('business_id', $businessId)->find($periodId)
            : null;

        $fromDate = $period ? $period->starts_on->toDateString() : ($filters['from_date'] ?? null);
        $asOfDate = $period
            ? $period->ends_on->toDateString()
            : ($filters['as_of_date'] ?? now()->toDateString());

        $accounts = AccountingAccount::where('business_id', $businessId)
            ->where('is_group', false)
            ->orderBy('code')
            ->get();

        $totalsByAccount = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', function ($join) {
                $join->on('e.id', '=', 'l.journal_entry_id')
                    ->on('e.business_id', '=', 'l.business_id');
            })
            ->where('l.business_id', $businessId)
            ->where('e.status', 'posted')
            ->where('e.entry_type', '!=', 'reversal')
            ->when($branchId, fn ($q) => $q->where('e.branch_id', $branchId), fn ($q) => $allowedBranchIds ? $q->whereIn('e.branch_id', $allowedBranchIds) : $q)
            ->when($asOfDate, fn ($q) => $q->whereDate('e.entry_date', '<=', $asOfDate))
            ->groupBy('l.account_id')
            ->selectRaw('l.account_id, COALESCE(SUM(l.debit), 0) as sum_debit, COALESCE(SUM(l.credit), 0) as sum_credit')
            ->get()
            ->keyBy('account_id');

        $rows = collect();
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($accounts as $account) {
            $agg = $totalsByAccount->get($account->id);
            $rawDebit = round((float) ($agg->sum_debit ?? 0), 2);
            $rawCredit = round((float) ($agg->sum_credit ?? 0), 2);

            $net = round($rawDebit - $rawCredit, 2);
            $debitCol = $net > 0 ? $net : 0.0;
            $creditCol = $net < 0 ? abs($net) : 0.0;

            if ($debitCol == 0.0 && $creditCol == 0.0 && empty($filters['show_zero'])) {
                continue;
            }

            $totalDebit = round($totalDebit + $debitCol, 2);
            $totalCredit = round($totalCredit + $creditCol, 2);

            $rows->push((object) [
                'account' => $account,
                'raw_debit' => $rawDebit,
                'raw_credit' => $rawCredit,
                'debit' => $debitCol,
                'credit' => $creditCol,
            ]);
        }

        return [
            'rows' => $rows,
            'groupedRows' => $rows->groupBy(fn ($r) => $r->account->type->value),
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'difference' => round(abs($totalDebit - $totalCredit), 2),
            'isBalanced' => abs($totalDebit - $totalCredit) <= 0.005,
            'fromDate' => $fromDate,
            'asOfDate' => $asOfDate,
            'branchId' => $branchId,
            'periodId' => $periodId,
        ];
    }

    /**
     * Build Enterprise Financial Statements:
     * 1. Audited Income Statement (Profit & Loss) for [$fromDate, $toDate]
     * 2. Balance Sheet (Statement of Financial Position) as of $toDate
     */
    public function financialStatements(int $businessId, array $filters = []): array
    {
        $this->reconcilePayrollJournals($businessId);

        $includeZeroBalances = filter_var($filters['include_zero_balances'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $branchId = ! empty($filters['branch_id']) ? (int) $filters['branch_id'] : null;
        $allowedBranchIds = ! empty($filters['allowed_branch_ids']) ? (array) $filters['allowed_branch_ids'] : null;
        $periodId = ! empty($filters['period_id']) ? (int) $filters['period_id'] : null;

        $period = $periodId
            ? AccountingPeriod::where('business_id', $businessId)->find($periodId)
            : null;

        $fromDate = $period
            ? $period->starts_on->toDateString()
            : ($filters['from_date'] ?? now()->startOfYear()->toDateString());
        $toDate = $period
            ? $period->ends_on->toDateString()
            : ($filters['to_date'] ?? now()->toDateString());
        $endExclusive = \Carbon\Carbon::parse($toDate)->addDay()->toDateString();

        $allAccounts = AccountingAccount::where('business_id', $businessId)
            ->orderBy('code')
            ->get()
            ->keyBy('id');

        $postingAccounts = $allAccounts->where('is_group', false);

        // Read cumulative and period totals together so the journal lines are scanned once.
        $accountTotals = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', function ($join) {
                $join->on('e.id', '=', 'l.journal_entry_id')
                    ->on('e.business_id', '=', 'l.business_id');
            })
            ->where('l.business_id', $businessId)
            ->where('e.status', 'posted')
            ->where('e.entry_type', '!=', 'reversal')
            ->when($branchId, fn ($q) => $q->where('e.branch_id', $branchId), fn ($q) => $allowedBranchIds ? $q->whereIn('e.branch_id', $allowedBranchIds) : $q)
            ->where('e.entry_date', '<', $endExclusive)
            ->groupBy('l.account_id')
            ->selectRaw('l.account_id, COALESCE(SUM(l.debit), 0) as sum_debit, COALESCE(SUM(l.credit), 0) as sum_credit')
            ->selectRaw('COALESCE(SUM(CASE WHEN e.entry_date >= ? THEN l.debit ELSE 0 END), 0) as period_debit', [$fromDate])
            ->selectRaw('COALESCE(SUM(CASE WHEN e.entry_date >= ? THEN l.credit ELSE 0 END), 0) as period_credit', [$fromDate])
            ->get()
            ->keyBy('account_id');

        $incomeRows = collect();
        $cogsRows = collect();
        $operatingExpenseRows = collect();

        foreach ($postingAccounts as $account) {
            if (! in_array($account->type, [AccountType::Income, AccountType::Expense], true)) {
                continue;
            }
            $agg = $accountTotals->get($account->id);
            $debit = round((float) ($agg->period_debit ?? 0), 2);
            $credit = round((float) ($agg->period_credit ?? 0), 2);

            if ($account->type === AccountType::Income) {
                $amount = round($credit - $debit, 2);
                if (abs($amount) > 0.004 || ($includeZeroBalances && $account->is_active)) {
                    $incomeRows->push((object) ['account' => $account, 'amount' => $amount]);
                }
            } else {
                $amount = round($debit - $credit, 2);
                if (abs($amount) > 0.004 || ($includeZeroBalances && $account->is_active)) {
                    if ($this->isCostOfSalesAccount($account, $allAccounts)) {
                        $cogsRows->push((object) ['account' => $account, 'amount' => $amount]);
                    } else {
                        $operatingExpenseRows->push((object) ['account' => $account, 'amount' => $amount]);
                    }
                }
            }
        }

        $totalIncome = round((float) $incomeRows->sum('amount'), 2);
        $totalCogs = round((float) $cogsRows->sum('amount'), 2);
        $grossProfit = round($totalIncome - $totalCogs, 2);
        $totalOperatingExpenses = round((float) $operatingExpenseRows->sum('amount'), 2);
        $netProfit = round($grossProfit - $totalOperatingExpenses, 2);

        // Current statements share the Inventory screen's valuation. Historical statements
        // retain their ledger cutoff because current batches cannot reconstruct past stock.
        $inventoryPageValue = \Carbon\Carbon::parse($toDate)->isToday()
            ? InventoryValueService::currentTotal($businessId, $branchId, $allowedBranchIds) : null;
        $inventoryLedgerValue = null;

        $assetRows = collect();
        $liabilityRows = collect();
        $equityRows = collect();
        $cumulativeNetIncome = 0.0;

        foreach ($postingAccounts as $account) {
            $agg = $accountTotals->get($account->id);
            $debit = round((float) ($agg->sum_debit ?? 0), 2);
            $credit = round((float) ($agg->sum_credit ?? 0), 2);

            if ($account->type === AccountType::Asset) {
                // Assets are Debit-normal on the Balance Sheet (contra-assets with credit balance appear negative)
                $amount = round($debit - $credit, 2);
                if ($account->code === '1150' && $inventoryPageValue !== null) {
                    $inventoryLedgerValue = $amount;
                    $amount = $inventoryPageValue;
                }
                // A credit on the internal current account is due TO Head Office/other branches.
                // Paired allocations net to zero automatically in the whole-business report.
                if (BranchFundingService::isClearingAccount($account) && $amount < -0.004) {
                    $liabilityRows->push((object) ['account' => $account, 'amount' => abs($amount)]);
                    continue;
                }
                if (abs($amount) > 0.004 || ($includeZeroBalances && $account->is_active)) {
                    $assetRows->push((object) ['account' => $account, 'amount' => $amount]);
                }
            } elseif ($account->type === AccountType::Liability) {
                $amount = round($credit - $debit, 2);
                if (abs($amount) > 0.004 || ($includeZeroBalances && $account->is_active)) {
                    $liabilityRows->push((object) ['account' => $account, 'amount' => $amount]);
                }
            } elseif ($account->type === AccountType::Equity) {
                // Equity is Credit-normal on the Balance Sheet (drawings with debit balance appear negative)
                $amount = round($credit - $debit, 2);
                if (abs($amount) > 0.004 || ($includeZeroBalances && $account->is_active)) {
                    $equityRows->push((object) ['account' => $account, 'amount' => $amount]);
                }
            } elseif ($account->type === AccountType::Income) {
                $cumulativeNetIncome = round($cumulativeNetIncome + ($credit - $debit), 2);
            } elseif ($account->type === AccountType::Expense) {
                $cumulativeNetIncome = round($cumulativeNetIncome - ($debit - $credit), 2);
            }
        }

        $totalAssets = round((float) $assetRows->sum('amount'), 2);
        $totalLiabilities = round((float) $liabilityRows->sum('amount'), 2);
        $totalEquityBeforeEarnings = round((float) $equityRows->sum('amount'), 2);
        $totalEquity = round($totalEquityBeforeEarnings + $cumulativeNetIncome, 2);
        $totalLiabilitiesAndEquity = round($totalLiabilities + $totalEquity, 2);

        $consolidationBreakdown = null;
        if ($branchId === null) {
            $branchesList = Branch::where('business_id', $businessId)->where('status', 'active')->orderBy('name')->get();
            $hasUnallocatedCompanyJournals = DB::table('accounting_journal_entries')
                ->where('business_id', $businessId)
                ->where('status', 'posted')
                ->where('entry_type', '!=', 'reversal')
                ->whereNull('branch_id')
                ->exists();

            if ($branchesList->count() > 1 || $hasUnallocatedCompanyJournals) {
                $breakdownRaw = DB::table('accounting_journal_lines as l')
                    ->join('accounting_journal_entries as e', function ($join) {
                        $join->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id');
                    })
                    ->where('l.business_id', $businessId)
                    ->where('e.status', 'posted')
                    ->where('e.entry_type', '!=', 'reversal')
                    ->where('e.entry_date', '<', $endExclusive)
                    ->groupBy('l.account_id', 'e.branch_id')
                    ->selectRaw('l.account_id, e.branch_id, COALESCE(SUM(l.debit), 0) as sum_debit, COALESCE(SUM(l.credit), 0) as sum_credit')
                    ->get();

                $breakdownByAccount = $breakdownRaw->groupBy('account_id')->map(
                    fn ($rows) => $rows->keyBy(fn ($row) => $row->branch_id === null ? 'company' : 'branch:'.$row->branch_id)
                );
                $relevantAccounts = $allAccounts->filter(function ($a) use ($breakdownByAccount) {
                    $hasActivity = $breakdownByAccount->has($a->id);
                    $isLiquidOrInterbranch = in_array($a->code, ['1110', '1120', '1121', '1130', '1131', '1170'], true)
                        || str_starts_with($a->code, '111') || str_starts_with($a->code, '112') || str_starts_with($a->code, '113');
                    return $hasActivity && $isLiquidOrInterbranch;
                })->sortBy('code');

                $breakdownRows = [];
                $hasNegativeCompanyScope = false;
                $negativeCompanyScopeAmount = 0.0;

                foreach ($relevantAccounts as $account) {
                    $branchBalances = [];
                    $accountBreakdown = $breakdownByAccount->get($account->id, collect());
                    foreach ($branchesList as $b) {
                        $item = $accountBreakdown->get('branch:'.$b->id);
                        $debit = (float) ($item->sum_debit ?? 0);
                        $credit = (float) ($item->sum_credit ?? 0);
                        $bal = $this->signedBalance($account->normal_balance, $debit, $credit);
                        $branchBalances[$b->id] = $bal;
                    }
                    $companyItem = $accountBreakdown->get('company');
                    $companyDebit = (float) ($companyItem->sum_debit ?? 0);
                    $companyCredit = (float) ($companyItem->sum_credit ?? 0);
                    $companyBal = $this->signedBalance($account->normal_balance, $companyDebit, $companyCredit);
                    $consolidatedTotal = round(array_sum($branchBalances) + $companyBal, 2);

                    if ($companyBal < -0.005 && $account->code === '1110') {
                        $hasNegativeCompanyScope = true;
                        $negativeCompanyScopeAmount = abs($companyBal);
                    }

                    $breakdownRows[] = [
                        'account' => $account,
                        'branches' => $branchBalances,
                        'company_scope' => $companyBal,
                        'total' => $consolidatedTotal,
                        'is_clearing' => $account->code === '1170',
                    ];
                }

                $consolidationBreakdown = [
                    'branches' => $branchesList,
                    'rows' => $breakdownRows,
                    'has_negative_company_scope' => $hasNegativeCompanyScope,
                    'negative_company_amount' => $negativeCompanyScopeAmount,
                ];
            }
        }

        return [
            'includeZeroBalances' => $includeZeroBalances,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'branchId' => $branchId,
            'periodId' => $periodId,
            'incomeRows' => $incomeRows,
            'cogsRows' => $cogsRows,
            'operatingExpenseRows' => $operatingExpenseRows,
            'totalIncome' => $totalIncome,
            'totalCogs' => $totalCogs,
            'grossProfit' => $grossProfit,
            'totalOperatingExpenses' => $totalOperatingExpenses,
            'netProfit' => $netProfit,
            'inventoryPageValue' => $inventoryPageValue,
            'inventoryLedgerValue' => $inventoryLedgerValue,
            'inventoryValuationDifference' => $inventoryLedgerValue === null ? 0.0 : round($inventoryPageValue - $inventoryLedgerValue, 2),
            'assetRows' => $assetRows,
            'liabilityRows' => $liabilityRows,
            'equityRows' => $equityRows,
            'totalAssets' => $totalAssets,
            'totalLiabilities' => $totalLiabilities,
            'totalEquityBeforeEarnings' => $totalEquityBeforeEarnings,
            'cumulativeNetIncome' => $cumulativeNetIncome,
            'totalEquity' => $totalEquity,
            'totalLiabilitiesAndEquity' => $totalLiabilitiesAndEquity,
            'isBalanceSheetBalanced' => abs($totalAssets - $totalLiabilitiesAndEquity) <= 0.005,
            'consolidationBreakdown' => $consolidationBreakdown,
        ];
    }

    private function isCostOfSalesAccount(AccountingAccount $account, Collection $allAccounts): bool
    {
        if (str_starts_with($account->code, '51')) {
            return true;
        }
        $cursor = $account->parent_id ? $allAccounts->get($account->parent_id) : null;
        $visited = [];
        while ($cursor && ! isset($visited[$cursor->id])) {
            if ($cursor->code === '5100' || stripos($cursor->name, 'Cost of Sales') !== false || stripos($cursor->name, 'Gharama za Mauzo') !== false) {
                return true;
            }
            $visited[$cursor->id] = true;
            $cursor = $cursor->parent_id ? $allAccounts->get($cursor->parent_id) : null;
        }

        return false;
    }

    private function signedBalance(string $normalBalance, float $debit, float $credit): float
    {
        return $normalBalance === 'credit'
            ? round($credit - $debit, 2)
            : round($debit - $credit, 2);
    }
}
