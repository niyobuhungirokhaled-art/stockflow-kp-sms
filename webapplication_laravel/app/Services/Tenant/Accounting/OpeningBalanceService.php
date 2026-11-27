<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalLine;
use App\Models\AccountingPeriod;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use App\Services\Tenant\Reports\InventoryValueService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OpeningBalanceService
{
    public function __construct(
        private readonly ChartOfAccountsService $chart,
        private readonly AccountingJournalService $journals
    ) {}

    public function getSetupData(int $businessId, ?int $branchId = null): array
    {
        $allAccounts = $this->chart->accounts($businessId)
            ->where('is_group', false)
            ->where('is_active', true)
            ->filter(fn (AccountingAccount $a) => in_array($a->type, [
                AccountType::Asset,
                AccountType::Liability,
                AccountType::Equity,
            ], true))
            ->values();

        $equityBalancingAccount = $allAccounts->firstWhere('code', '3100')
            ?? $allAccounts->first(fn (AccountingAccount $a) => $a->type === AccountType::Equity);

        $scopeKey = $branchId ? (string) $branchId : 'all';
        $syncKey = "opening_balance:branch:{$scopeKey}";

        $existingEntry = AccountingJournalEntry::where('business_id', $businessId)
            ->where('sync_key', $syncKey)
            ->where('status', 'posted')
            ->with('lines')
            ->first();

        if (! $existingEntry && ! $branchId) {
            $existingEntry = AccountingJournalEntry::where('business_id', $businessId)
                ->where('entry_type', 'opening_balance')
                ->where('status', 'posted')
                ->whereNull('branch_id')
                ->with('lines')
                ->latest('id')
                ->first();
        }

        $existingAmounts = [];
        if ($existingEntry) {
            foreach ($this->journals->effectiveSourceLines($existingEntry) as $accountId => $cents) {
                $acc = $allAccounts->firstWhere('id', $accountId);
                if (! $acc) {
                    continue;
                }
                $normalSide = $acc->normal_balance ?: $acc->type->normalBalance();
                $debit = max(0, $cents) / 100;
                $credit = max(0, -$cents) / 100;
                $signedAmount = $normalSide === 'debit'
                    ? round($debit - $credit, 2)
                    : round($credit - $debit, 2);

                $existingAmounts[$acc->id] = [
                    'debit' => $debit,
                    'credit' => $credit,
                    'amount' => max(0, $signedAmount),
                ];
            }
        }

        $suggestions = $this->computeOperationalSuggestions($businessId, $branchId);

        $defaultDate = $existingEntry?->entry_date?->toDateString();
        if (! $defaultDate) {
            $openPeriod = AccountingPeriod::where('business_id', $businessId)
                ->where('status', 'open')
                ->whereHas('fiscalYear', fn ($q) => $q->where('status', 'open'))
                ->orderBy('starts_on')
                ->first();
            $defaultDate = $openPeriod?->starts_on?->toDateString()
                ?? CarbonImmutable::now()->startOfYear()->toDateString();
        }

        return [
            'accounts' => $allAccounts,
            'assetAccounts' => $allAccounts->filter(fn (AccountingAccount $a) => $a->type === AccountType::Asset)->values(),
            'liabilityAccounts' => $allAccounts->filter(fn (AccountingAccount $a) => $a->type === AccountType::Liability)->values(),
            'equityAccounts' => $allAccounts->filter(fn (AccountingAccount $a) => $a->type === AccountType::Equity)->values(),
            'equityBalancingAccount' => $equityBalancingAccount,
            'existingEntry' => $existingEntry,
            'existingAmounts' => $existingAmounts,
            'suggestions' => $suggestions,
            'defaultDate' => $defaultDate,
        ];
    }

    public function computeFifoInventoryValue(int $businessId, ?int $branchId = null): float
    {
        if (! Schema::hasTable('products') || ! Schema::hasTable('product_stocks')) {
            return 0.0;
        }

        if (Schema::hasTable('branches') && Schema::hasTable('purchase_items') && Schema::hasTable('purchases')) {
            return InventoryValueService::currentTotal($businessId, $branchId);
        }

        $fallback = (float) DB::table('product_stocks')
            ->join('products', 'products.id', '=', 'product_stocks.product_id')
            ->where('product_stocks.business_id', $businessId)
            ->when($branchId, fn ($q) => $q->where('product_stocks.branch_id', $branchId))
            ->where('product_stocks.quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(product_stocks.quantity * COALESCE(NULLIF(product_stocks.average_cost, 0), products.buy_price, 0)), 0) as total_val')
            ->value('total_val');

        return round(max(0, $fallback), 2);
    }

    /** Explicit posting only. Opening balances are never derived from live stock. */
    public function autoSyncFifoInventoryForBusiness(?User $actor): void
    {
        // Retained for older callers: GET requests must not post or rewrite history.
    }

    public function syncOperations(User $actor, ?int $periodId = null, ?int $branchId = null): void
    {
        $businessId = (int) $actor->business_id;
        $this->chart->initialize($businessId);
        $mapping = app(AccountingMappingService::class);
        $mapped = $mapping->resolveMappedAccounts($businessId);
        try {
            $this->syncEnterprisePurchaseReceipts($businessId, $actor->id, $mapped, $mapping, $periodId, $branchId);
        } catch (ValidationException) {
            // Leave historical purchase summaries untouched until reviewed; continue syncing sales.
        }
        $this->syncEnterpriseSalesByPaymentMethod($businessId, $actor->id, $mapped, $mapping, $periodId, $branchId);
    }

    public function syncSales(User $actor, int $periodId, ?int $branchId): void
    {
        $this->chart->initialize($actor->business_id);
        $mapping = app(AccountingMappingService::class);
        $this->syncEnterpriseSalesByPaymentMethod($actor->business_id, $actor->id,
            $mapping->resolveMappedAccounts($actor->business_id), $mapping, $periodId, $branchId);
    }

    /**
     * Synchronize all active (non-proforma, non-returned) Sales into the mapped Sales Revenue account
     * and payment channel accounts (Cash, Bank, Mobile Money, Accounts Receivable).
     *
     * @param  array<string, ?AccountingAccount>  $mapped
     */
    private function syncEnterpriseSalesByPaymentMethod(
        int $businessId,
        ?int $actorId,
        array $mapped,
        AccountingMappingService $mappingService,
        ?int $periodId = null,
        ?int $selectedBranchId = null
    ): float {
        if (! Schema::hasTable('sales')) {
            return 0.0;
        }

        $salesAcc = $mapped['sales_revenue'] ?? null;
        $cashAcc = $mapped['payment_cash'] ?? null;
        $bankAcc = $mapped['payment_bank'] ?? $cashAcc;
        $mobileAcc = $mapped['payment_mobile'] ?? $cashAcc;
        $arAcc = $mapped['accounts_receivable'] ?? $cashAcc;
        $invAcc = $mapped['inventory_asset'] ?? null;
        $cogsAcc = $mapped['cost_of_goods_sold'] ?? null;
        $purchaseAcc = $mapped['inventory_asset'] ?? null;

        if (! $salesAcc || ! $cashAcc) {
            return 0.0;
        }

        // Sales posted individually must not also enter the period summary.
        $postedSaleIds = AccountingJournalEntry::where('business_id', $businessId)
            ->where('sync_key', 'like', 'sales:sale:%')->pluck('sync_key')
            ->map(fn ($key) => (int) substr($key, strlen('sales:sale:')))->all();

        $salesQuery = DB::table('sales')
            ->where('sales.business_id', $businessId)
            ->whereNotIn('sales.id', $postedSaleIds)
            ->when($selectedBranchId, fn ($q) => $q->where('sales.branch_id', $selectedBranchId))
            ->where(function ($q) {
                $q->whereNull('sales.sale_status')->orWhere('sales.sale_status', '!=', 'proforma');
            })
            ->where(function ($q) {
                $q->whereNull('sales.payment_status')
                    ->orWhereNotIn('sales.payment_status', ['proforma', 'returned']);
            });

        if (Schema::hasTable('sale_returns')) {
            $salesQuery->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('sale_returns')
                    ->whereColumn('sale_returns.sale_id', 'sales.id');
            });
        }

        $salesRows = $salesQuery->select([
            'sales.id',
            'sales.branch_id',
            'sales.sale_date',
            'sales.total',
            'sales.paid_amount',
        ])->get();

        if ($salesRows->isEmpty()) {
            // Remove any previous synced sales entries if all sales were deleted
            $oldEntries = AccountingJournalEntry::where('business_id', $businessId)
                ->where('sync_key', 'like', 'sync:sales:%')
                ->where('status', 'posted')
                ->get();
            foreach ($oldEntries as $old) {
                if ($old->period?->status === 'open' && $old->period?->fiscalYear?->status === 'open'
                    && (! $periodId || (int) $old->period_id === $periodId)
                    && (! $selectedBranchId || (int) $old->branch_id === $selectedBranchId)) {
                    $this->journals->syncSummary($businessId, $old->branch_id, $old->period, $old->entry_date->toDateString(), $old->sync_key, $old->reference, 'Reconcile empty source scope', $actorId, []);
                }
            }

            return 0.0;
        }

        // Ensure fiscal years exist for all sale dates
        $years = $salesRows
            ->map(fn ($r) => (int) CarbonImmutable::parse($r->sale_date ?: now())->year)
            ->unique()
            ->values();

        foreach ($years as $yr) {
            $this->journals->ensureFiscalYearForYear($businessId, max(2000, $yr), $actorId);
        }

        $saleIds = $salesRows->pluck('id')->all();

        // Load payments per sale_id grouped by method
        $paymentsBySale = collect();
        if (Schema::hasTable('payments')) {
            $paymentsBySale = DB::table('payments')
                ->where('business_id', $businessId)
                ->whereIn('payable_type', [Sale::class, 'App\\Models\\Sale', 'sale'])
                ->whereIn('payable_id', $saleIds)
                ->select(['payable_id', 'method', 'amount'])
                ->get()
                ->groupBy('payable_id');
        }

        // Load COGS per sale_id
        $cogsBySale = [];
        if (Schema::hasTable('sale_items')) {
            $cogsBySale = DB::table('sale_items')
                ->whereIn('sale_id', $saleIds)
                ->groupBy('sale_id')
                ->selectRaw('sale_id, COALESCE(SUM(total_cost), 0) as cogs')
                ->pluck('cogs', 'sale_id')
                ->all();
        }

        $openPeriods = AccountingPeriod::where('business_id', $businessId)
            ->when($periodId, fn ($q) => $q->whereKey($periodId))
            ->where('status', 'open')
            ->whereHas('fiscalYear', fn ($q) => $q->where('status', 'open'))
            ->with('fiscalYear')
            ->orderBy('starts_on')
            ->get();

        $branches = Schema::hasTable('branches')
            ? DB::table('branches')->where('business_id', $businessId)->pluck('name', 'id')
            : collect();

        $totalPostedCogs = 0.0;

        foreach ($openPeriods as $period) {
            $pStart = $period->starts_on->toDateString();
            $pEnd = $period->ends_on->toDateString();

            $periodSales = $salesRows->filter(function ($s) use ($pStart, $pEnd) {
                $d = CarbonImmutable::parse($s->sale_date ?: now())->toDateString();

                return $d >= $pStart && $d <= $pEnd;
            });

            $byBranch = $periodSales->groupBy(fn ($s) => $s->branch_id !== null ? (string) $s->branch_id : 'unassigned');
            $expectedKeys = $byBranch->keys()->map(fn ($scope) => "sync:sales:period:{$period->id}:branch:{$scope}");
            $stale = AccountingJournalEntry::where('business_id', $businessId)->where('period_id', $period->id)
                ->where('sync_key', 'like', 'sync:sales:%')->where('status', 'posted')
                ->when($selectedBranchId, fn ($q) => $q->where('branch_id', $selectedBranchId))
                ->whereNotIn('sync_key', $expectedKeys)->get();
            foreach ($stale as $entry) {
                $this->journals->syncSummary($businessId, $entry->branch_id, $period, $entry->entry_date->toDateString(), $entry->sync_key, $entry->reference, 'Reconcile obsolete sales scope', $actorId, []);
            }

            foreach ($byBranch as $scopeKey => $branchSales) {
                $branchId = $scopeKey !== 'unassigned' ? (int) $scopeKey : null;
                $branchMappings = $mappingService->resolveMappedAccounts($businessId, $branchId);
                $salesAcc = $branchMappings['sales_revenue'] ?? null;
                $cashAcc = $branchMappings['payment_cash'] ?? null;
                $bankAcc = $branchMappings['payment_bank'] ?? null;
                $mobileAcc = $branchMappings['payment_mobile'] ?? null;
                $arAcc = $branchMappings['accounts_receivable'] ?? null;
                $invAcc = $branchMappings['inventory_asset'] ?? null;
                $cogsAcc = $branchMappings['cost_of_goods_sold'] ?? null;
                $purchaseAcc = $branchMappings['inventory_asset'] ?? null;
                $branchName = $branchId ? ($branches->get($branchId) ?? 'Branch #'.$branchId) : __('accounting.all_branches');

                $sumSales = 0.0;
                $sumCash = 0.0;
                $sumBank = 0.0;
                $sumMobile = 0.0;
                $sumDue = 0.0;
                $sumCogs = 0.0;

                foreach ($branchSales as $sale) {
                    $saleTotal = round(max(0, (float) $sale->total), 2);
                    $salePaid = round(min($saleTotal, max(0, (float) $sale->paid_amount)), 2);
                    $saleDue = round(max(0, $saleTotal - $salePaid), 2);

                    $sumSales = round($sumSales + $saleTotal, 2);
                    $sumDue = round($sumDue + $saleDue, 2);
                    $sumCogs = round($sumCogs + max(0, (float) ($cogsBySale[$sale->id] ?? 0)), 2);

                    if ($salePaid > 0) {
                        $salePayments = $paymentsBySale->get($sale->id, collect());
                        $c = 0.0;
                        $b = 0.0;
                        $m = 0.0;

                        foreach ($salePayments as $pmt) {
                            $amt = max(0, (float) $pmt->amount);
                            $channel = $mappingService->classifyPaymentMethod($pmt->method);
                            if ($channel === 'bank') {
                                $b += $amt;
                            } elseif ($channel === 'mobile') {
                                $m += $amt;
                            } else {
                                $c += $amt;
                            }
                        }

                        $recordedSum = round($c + $b + $m, 2);
                        if ($recordedSum <= 0) {
                            $c = $salePaid;
                        } elseif (abs($recordedSum - $salePaid) > 0.005) {
                            if ($recordedSum < $salePaid) {
                                // Unallocated paid portion defaults to cash
                                $c = round($c + ($salePaid - $recordedSum), 2);
                            } else {
                                // Scale proportionally to cap at $salePaid
                                $ratio = $salePaid / $recordedSum;
                                $b = round($b * $ratio, 2);
                                $m = round($m * $ratio, 2);
                                $c = round($salePaid - $b - $m, 2);
                            }
                        }

                        $sumCash = round($sumCash + $c, 2);
                        $sumBank = round($sumBank + $b, 2);
                        $sumMobile = round($sumMobile + $m, 2);
                    }
                }

                if ($sumSales <= 0) {
                    continue;
                }

                $netCogs = round(max(0, $sumCogs), 2);
                $totalPostedCogs = round($totalPostedCogs + $netCogs, 2);

                $syncKey = "sync:sales:period:{$period->id}:branch:{$scopeKey}";
                $lines = [];

                // Group debit lines by target account_id in case two channels map to the same account
                $debitBuckets = [];
                $addDebit = function (AccountingAccount $acc, float $amt, string $label) use (&$debitBuckets) {
                    if ($amt <= 0) {
                        return;
                    }
                    if (! isset($debitBuckets[$acc->id])) {
                        $debitBuckets[$acc->id] = [
                            'account_id' => $acc->id,
                            'descriptions' => [],
                            'debit' => 0.0,
                        ];
                    }
                    $debitBuckets[$acc->id]['debit'] = round($debitBuckets[$acc->id]['debit'] + $amt, 2);
                    $debitBuckets[$acc->id]['descriptions'][] = $label;
                };

                if ($sumCash > 0 && $cashAcc) {
                    $addDebit($cashAcc, $sumCash, "Cash sales ({$branchName})");
                }
                if ($sumBank > 0 && $bankAcc) {
                    $addDebit($bankAcc, $sumBank, "Bank/Card sales ({$branchName})");
                }
                if ($sumMobile > 0 && $mobileAcc) {
                    $addDebit($mobileAcc, $sumMobile, "Mobile Money sales ({$branchName})");
                }
                if ($sumDue > 0 && $arAcc) {
                    $addDebit($arAcc, $sumDue, "Credit sales receivable ({$branchName})");
                }

                foreach ($debitBuckets as $bucket) {
                    $lines[] = [
                        'account_id' => $bucket['account_id'],
                        'description' => implode(' + ', array_unique($bucket['descriptions'])),
                        'debit' => $bucket['debit'],
                        'credit' => 0.0,
                    ];
                }

                $lines[] = [
                    'account_id' => $salesAcc->id,
                    'description' => "Product sales revenue ({$branchName})",
                    'debit' => 0.0,
                    'credit' => $sumSales,
                ];

                if ($netCogs > 0 && $cogsAcc && $invAcc) {
                    $lines[] = [
                        'account_id' => $cogsAcc->id,
                        'description' => "Cost of goods sold ({$branchName})",
                        'debit' => $netCogs,
                        'credit' => 0.0,
                    ];
                    $lines[] = [
                        'account_id' => $invAcc->id,
                        'description' => "Inventory consumed by sales ({$branchName})",
                        'debit' => 0.0,
                        'credit' => $netCogs,
                    ];
                }

                $expectedTotal = round($sumSales + (($netCogs > 0 && $cogsAcc && $invAcc) ? $netCogs : 0.0), 2);
                $this->journals->syncSummary(
                    $businessId, $branchId, $period,
                    CarbonImmutable::today()->between($period->starts_on, $period->ends_on) ? CarbonImmutable::today()->toDateString() : $period->ends_on->toDateString(),
                    $syncKey, 'SYNC-SALES-P'.$period->period_number,
                    'Synced sales and payment channels', $actorId, $lines
                );
            }
        }

        return $totalPostedCogs;
    }

    /**
     * Synchronize eligible legacy purchase receipts to Inventory and Accounts Payable.
     * Payment records require their own supplier payment journals.
     *
     * @param  array<string, ?AccountingAccount>  $mapped
     */
    public function refreshPurchaseJournalSummary(int $businessId, ?int $actorId, int $periodId): void
    {
        if (app(InventoryAccountingReconciliation::class)->hasExpenseReceipts($businessId)) {
            return; // Historical receipts and their COGS must be corrected together.
        }
        DB::transaction(function () use ($businessId, $actorId, $periodId) {
            Business::whereKey($businessId)->lockForUpdate()->firstOrFail();
            $mapping = app(AccountingMappingService::class);
            $this->syncEnterprisePurchaseReceipts($businessId, $actorId, $mapping->resolveMappedAccounts($businessId), $mapping, $periodId);
        });
    }

    private function syncEnterprisePurchaseReceipts(
        int $businessId,
        ?int $actorId,
        array $mapped,
        AccountingMappingService $mappingService,
        ?int $periodId = null,
        ?int $selectedBranchId = null
    ): void {
        if (! Schema::hasTable('purchases')) {
            return;
        }

        $purchaseAcc = $mapped['inventory_asset'] ?? null;
        $apAcc = $mapped['accounts_payable'] ?? null;
        if (! $purchaseAcc || ! $apAcc) {
            return;
        }

        $sourceJournals = app(PurchaseJournalService::class);
        $purchaseRows = $sourceJournals->legacyQuery($businessId)
            ->when($selectedBranchId, fn ($q) => $q->where('branch_id', $selectedBranchId))
            ->where(function ($q) {
                $q->whereNull('purchase_no')->orWhere(fn ($numbers) => $numbers
                    ->where('purchase_no', 'not like', 'OPEN-%')->where('purchase_no', 'not like', 'IMP-%'));
            })
            ->where(function ($q) {
                $q->whereNull('store_status')->orWhere('store_status', 'active');
            })
            ->select([
                'id',
                'branch_id',
                'purchase_date',
                'total',
                'paid_amount',
                'store_status',
            ])
            ->get();

        $purchaseRows = $sourceJournals->adjustLegacyPaidAmounts($businessId, $purchaseRows);
        if ($purchaseRows->contains(fn ($purchase) => (float) $purchase->paid_amount > 0.005)) {
            throw ValidationException::withMessages(['purchases' => 'Historical paid purchases require payment-record review before synchronization. Run accounting:audit-purchase-sync.']);
        }
        if ($purchaseRows->isNotEmpty() && Schema::hasTable('payments')) {
            $unpostedPaymentExists = DB::table('payments')->where('business_id', $businessId)
                ->whereIn('payable_type', [Purchase::class, 'App\\Models\\Purchase', 'purchase'])
                ->whereIn('payable_id', $purchaseRows->pluck('id'))
                ->whereNotIn('id', $sourceJournals->paymentIds($businessId))
                ->where('amount', '>', 0)->exists();
            if ($unpostedPaymentExists) {
                throw ValidationException::withMessages(['purchases' => 'Unjournaled supplier payments require review before synchronization. Run accounting:audit-purchase-sync.']);
            }
        }

        if ($purchaseRows->isEmpty()) {
            $oldEntries = AccountingJournalEntry::where('business_id', $businessId)
                ->where('sync_key', 'like', 'sync:purchases:%')
                ->when($periodId, fn ($q) => $q->where('period_id', $periodId))
                ->whereHas('period', fn ($q) => $q->where('status', 'open')->whereHas('fiscalYear', fn ($y) => $y->where('status', 'open')))
                ->where('status', 'posted')
                ->get();
            foreach ($oldEntries as $old) {
                if ($old->period?->status === 'open' && $old->period?->fiscalYear?->status === 'open'
                    && (! $periodId || (int) $old->period_id === $periodId)
                    && (! $selectedBranchId || (int) $old->branch_id === $selectedBranchId)) {
                    throw ValidationException::withMessages(['purchases' => 'Existing purchase summaries require a reviewed reconciliation before correction.']);
                }
            }

            return;
        }

        // Ensure fiscal years exist for all purchase dates
        $years = $purchaseRows
            ->map(fn ($r) => (int) CarbonImmutable::parse($r->purchase_date ?: now())->year)
            ->unique()
            ->values();

        foreach ($years as $yr) {
            $this->journals->ensureFiscalYearForYear($businessId, max(2000, $yr), $actorId);
        }

        $openPeriods = AccountingPeriod::where('business_id', $businessId)
            ->when($periodId, fn ($q) => $q->whereKey($periodId))
            ->where('status', 'open')
            ->whereHas('fiscalYear', fn ($q) => $q->where('status', 'open'))
            ->with('fiscalYear')
            ->orderBy('starts_on')
            ->get();

        $branches = Schema::hasTable('branches')
            ? DB::table('branches')->where('business_id', $businessId)->pluck('name', 'id')
            : collect();

        foreach ($openPeriods as $period) {
            $pStart = $period->starts_on->toDateString();
            $pEnd = $period->ends_on->toDateString();

            $periodPurchases = $purchaseRows->filter(function ($p) use ($pStart, $pEnd) {
                $d = CarbonImmutable::parse($p->purchase_date ?: now())->toDateString();

                return $d >= $pStart && $d <= $pEnd;
            });

            $byBranch = $periodPurchases->groupBy(fn ($p) => $p->branch_id !== null ? (string) $p->branch_id : 'unassigned');
            $expectedKeys = $byBranch->keys()->map(fn ($scope) => "sync:purchases:period:{$period->id}:branch:{$scope}");
            // Old consolidated/empty scopes must not coexist with refreshed per-branch summaries.
            $stale = AccountingJournalEntry::where('business_id', $businessId)
                ->where('period_id', $period->id)->where('sync_key', 'like', 'sync:purchases:%')
                ->where('status', 'posted')->whereNotIn('sync_key', $expectedKeys)->get();
            foreach ($stale as $entry) {
                if (! $selectedBranchId || (int) $entry->branch_id === $selectedBranchId) {
                    throw ValidationException::withMessages(['purchases' => 'Existing purchase summaries require a reviewed reconciliation before correction.']);
                }
            }

            foreach ($byBranch as $scopeKey => $branchPurchases) {
                $branchId = $scopeKey !== 'unassigned' ? (int) $scopeKey : null;
                $branchMappings = $mappingService->resolveMappedAccounts($businessId, $branchId);
                $purchaseAcc = $branchMappings['inventory_asset'] ?? null;
                $apAcc = $branchMappings['accounts_payable'] ?? null;
                $branchName = $branchId ? ($branches->get($branchId) ?? 'Branch #'.$branchId) : __('accounting.all_branches');

                $sumTotal = round($branchPurchases->sum(fn ($purchase) => max(0, (float) $purchase->total)), 2);

                if ($sumTotal <= 0) {
                    continue;
                }

                $syncKey = "sync:purchases:period:{$period->id}:branch:{$scopeKey}";
                if (! $purchaseAcc || ! $apAcc) {
                    throw ValidationException::withMessages(['purchases' => 'Inventory and Accounts Payable mappings are required for purchase synchronization.']);
                }
                $existing = AccountingJournalEntry::where('business_id', $businessId)->where('sync_key', $syncKey)->first();
                if ($existing) {
                    $effective = array_filter($this->journals->effectiveSourceLines($existing));
                    $expected = [$purchaseAcc->id => (int) round($sumTotal * 100), $apAcc->id => -(int) round($sumTotal * 100)];
                    ksort($expected);
                    if ($existing->status !== 'posted' || (int) $existing->branch_id !== (int) $branchId || $effective !== $expected) {
                        throw ValidationException::withMessages(['purchases' => 'Existing purchase summaries require a reviewed reconciliation before correction.']);
                    }

                    continue;
                }
                $lines = [
                    [
                        'account_id' => $purchaseAcc->id,
                        'description' => "Product purchases ({$branchName})",
                        'debit' => $sumTotal,
                        'credit' => 0.0,
                    ],
                ];

                $lines[] = [
                    'account_id' => $apAcc->id,
                    'description' => "Accounts payable to suppliers ({$branchName})",
                    'debit' => 0.0,
                    'credit' => $sumTotal,
                ];

                $this->journals->syncSummary(
                    $businessId, $branchId, $period,
                    CarbonImmutable::today()->between($period->starts_on, $period->ends_on) ? CarbonImmutable::today()->toDateString() : $period->ends_on->toDateString(),
                    $syncKey, 'SYNC-PURCHASES-P'.$period->period_number,
                    'Synced purchase receipts; supplier payments require verified records', $actorId, $lines
                );
            }
        }
    }

    public function accountBalances(int $businessId, ?int $branchId = null, bool $rollup = true): array
    {
        if (! Schema::hasTable('accounting_journal_entries') || ! Schema::hasTable('accounting_journal_lines')) {
            return [];
        }

        $accounts = $this->chart->accounts($businessId);
        if ($accounts->isEmpty()) {
            return [];
        }

        $rawTotals = DB::table('accounting_journal_lines')
            ->join('accounting_journal_entries', 'accounting_journal_entries.id', '=', 'accounting_journal_lines.journal_entry_id')
            ->where('accounting_journal_entries.business_id', $businessId)
            ->where('accounting_journal_lines.business_id', $businessId)
            ->where('accounting_journal_entries.status', 'posted')
            ->when($branchId, fn ($q) => $q->where('accounting_journal_entries.branch_id', $branchId))
            ->groupBy('accounting_journal_lines.account_id')
            ->selectRaw('
                accounting_journal_lines.account_id,
                COALESCE(SUM(accounting_journal_lines.debit), 0) as sum_debit,
                COALESCE(SUM(accounting_journal_lines.credit), 0) as sum_credit
            ')
            ->get()
            ->keyBy('account_id');

        $directBalances = [];
        foreach ($accounts as $acc) {
            $row = $rawTotals->get($acc->id);
            $dr = (float) ($row->sum_debit ?? 0);
            $cr = (float) ($row->sum_credit ?? 0);
            $normalSide = $acc->normal_balance ?: $acc->type->normalBalance();
            $directBalances[$acc->id] = $normalSide === 'debit'
                ? round($dr - $cr, 2)
                : round($cr - $dr, 2);
        }

        if (! $rollup) {
            return $directBalances;
        }
        $childrenMap = $accounts->groupBy(fn ($a) => $a->parent_id ?? 'root');

        $computeRollup = function (AccountingAccount $node) use (&$computeRollup, $childrenMap, $directBalances): float {
            $sum = $directBalances[$node->id] ?? 0.0;
            foreach ($childrenMap->get($node->id, collect()) as $child) {
                $childBal = $computeRollup($child);
                $nodeSide = $node->normal_balance ?: $node->type->normalBalance();
                $childSide = $child->normal_balance ?: $child->type->normalBalance();
                $sum += ($nodeSide === $childSide) ? $childBal : -$childBal;
            }

            return round($sum, 2);
        };

        $finalBalances = [];
        foreach ($accounts as $acc) {
            $finalBalances[$acc->id] = $computeRollup($acc);
        }

        return $finalBalances;
    }

    public function computeOperationalSuggestions(int $businessId, ?int $branchId = null): array
    {
        $inventoryValue = $this->computeFifoInventoryValue($businessId, $branchId);

        $receivablesDue = 0.0;
        if (Schema::hasTable('sales')) {
            $receivablesDue = (float) DB::table('sales')
                ->where('business_id', $businessId)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->where(function ($q) {
                    $q->whereNull('sale_status')->orWhere('sale_status', '!=', 'proforma');
                })
                ->where(function ($q) {
                    $q->whereNull('payment_status')->orWhere('payment_status', '!=', 'proforma');
                })
                ->whereRaw('total > COALESCE(paid_amount, 0)')
                ->selectRaw('COALESCE(SUM(total - COALESCE(paid_amount, 0)), 0) as total_due')
                ->value('total_due');
        }

        $payablesDue = 0.0;
        if (Schema::hasTable('purchases')) {
            $payablesDue = (float) DB::table('purchases')
                ->where('business_id', $businessId)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->where('store_status', 'active')
                ->whereRaw('total > COALESCE(paid_amount, 0)')
                ->selectRaw('COALESCE(SUM(total - COALESCE(paid_amount, 0)), 0) as total_due')
                ->value('total_due');
        }

        // Automatically posted opening stock must not be offered again as a manual opening balance.
        $openingStockPosted = Schema::hasTable('accounting_journal_entries')
            && AccountingJournalEntry::where('business_id', $businessId)
                ->where('sync_key', 'like', 'inventory:opening:%')->where('status', 'posted')
                ->when($branchId, fn ($q) => $q->where(fn ($scope) => $scope->where('branch_id', $branchId)->orWhereNull('branch_id')))
                ->exists();

        $inventoryRounded = round(max(0, $inventoryValue), 2);
        $receivablesRounded = round(max(0, $receivablesDue), 2);
        $payablesRounded = round(max(0, $payablesDue), 2);

        return [
            'inventory_value' => $inventoryRounded,
            'receivables_due' => $receivablesRounded,
            'payables_due' => $payablesRounded,
            'by_code' => [
                '1150' => $openingStockPosted ? 0.0 : $inventoryRounded,
                '1140' => $receivablesRounded,
                '2110' => $payablesRounded,
            ],
        ];
    }

    public function saveOpeningBalances(User $actor, array $input, bool $inventoryFromPage = false): ?AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canManageOpeningBalances($actor), 403);

        $businessId = (int) $actor->business_id;

        return DB::transaction(function () use ($actor, $businessId, $input, $inventoryFromPage) {
            Business::whereKey($businessId)->lockForUpdate()->firstOrFail();

            // 1. Ensure starter Chart of Accounts exists
            $this->chart->initialize($businessId);

            $data = Validator::make($input, [
                'entry_date' => ['required', 'date'],
                'branch_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('branches', 'id')->where('business_id', $businessId),
                ],
                'description' => ['nullable', 'string', 'max:500'],
                'balances' => ['required', 'array'],
                'balances.*' => ['nullable', 'numeric', 'min:0'],
            ])->validate();

            $entryDate = CarbonImmutable::parse($data['entry_date'])->toDateString();
            $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
            app(AccountingBranchScope::class)->authorize($actor, $branchId);
            $scopeKey = $branchId ? (string) $branchId : 'all';
            $syncKey = "opening_balance:branch:{$scopeKey}";

            $existing = AccountingJournalEntry::where('business_id', $businessId)->where('sync_key', $syncKey)->first();
            if ($existing && $existing->entry_date->toDateString() !== $entryDate) {
                throw ValidationException::withMessages(['entry_date' => __('accounting.opening_date_fixed')]);
            }

            // 2. Ensure Financial Year & Period exist for the Opening Balance date
            $period = $this->journals->resolveOrCreateOpenPeriodForDate($businessId, $entryDate, $actor->id);

            $accounts = $this->chart->accounts($businessId)
                ->where('is_group', false)
                ->where('is_active', true)
                ->keyBy('id');

            $equityAccount = $accounts->firstWhere('code', '3100')
                ?? $accounts->first(fn (AccountingAccount $a) => $a->type === AccountType::Equity);

            if (! $equityAccount) {
                throw ValidationException::withMessages([
                    'balances' => __('accounting.posting_account_required'),
                ]);
            }

            if ($inventoryFromPage) {
                // Live stock is displayed separately; preserve the original opening journal amount.
                // Never post today's closing inventory again as an opening balance.
                $effective = $existing ? $this->journals->effectiveSourceLines($existing) : [];
                foreach ($accounts->where('code', '1150') as $inventoryAccount) {
                    unset($data['balances'][$inventoryAccount->id]);
                    $cents = $effective[$inventoryAccount->id] ?? 0;
                    if ($cents > 0) {
                        $data['balances'][$inventoryAccount->id] = $cents / 100;
                    } elseif ($cents < 0) {
                        throw ValidationException::withMessages(['balances' => __('inventory_reconciliation.opening_credit_review')]);
                    }
                }
            }

            $lines = [];
            $totalDebit = 0.0;
            $totalCredit = 0.0;

            foreach ($data['balances'] as $accountId => $rawAmount) {
                $amount = round((float) ($rawAmount ?? 0), 2);
                if ($amount <= 0) {
                    continue;
                }

                /** @var AccountingAccount|null $account */
                $account = $accounts->get((int) $accountId);
                if (! $account) {
                    continue;
                }

                // Skip the auto-balancing equity account here; we calculate or merge its final balance below
                if ($account->id === $equityAccount->id) {
                    continue;
                }

                $normalSide = $account->normal_balance ?: $account->type->normalBalance();
                $debit = $normalSide === 'debit' ? $amount : 0.0;
                $credit = $normalSide === 'credit' ? $amount : 0.0;

                $totalDebit = round($totalDebit + $debit, 2);
                $totalCredit = round($totalCredit + $credit, 2);

                $lines[] = [
                    'account_id' => $account->id,
                    'description' => __('accounting.opening_balance_for', ['account' => $account->name]),
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            }

            $explicitEquityAmount = round((float) ($data['balances'][$equityAccount->id] ?? 0), 2);

            // If no non-equity balances and no explicit equity balance, clear any previous opening balance and return null
            if (empty($lines) && $explicitEquityAmount <= 0) {
                if ($existing) {
                    $this->journals->syncSummary($businessId, $branchId, $period, $entryDate, $syncKey,
                        $existing->reference, 'Clear opening balances', $actor->id, []);
                }

                return null;
            }

            // Calculate balancing amount for Owner Capital / Opening Balance Equity (3100)
            // Assets (Debit) - Liabilities/Other Equity (Credit) = Net Owner's Capital (Credit)
            $netDifference = round($totalDebit - $totalCredit, 2);

            if (abs($netDifference) > 0.005) {
                $lines[] = [
                    'account_id' => $equityAccount->id,
                    'description' => __('accounting.opening_balance_equity_offset', ['account' => $equityAccount->name]),
                    'debit' => $netDifference < 0 ? abs($netDifference) : 0.0,
                    'credit' => $netDifference > 0 ? $netDifference : 0.0,
                ];
                if ($netDifference > 0) {
                    $totalCredit = round($totalCredit + $netDifference, 2);
                } else {
                    $totalDebit = round($totalDebit + abs($netDifference), 2);
                }
            }

            if (count($lines) < 2) {
                throw ValidationException::withMessages([
                    'balances' => __('accounting.opening_balance_minimum_Required'),
                ]);
            }

            $branchName = $branchId
                ? (Branch::where('business_id', $businessId)->whereKey($branchId)->value('name') ?? 'Branch #'.$branchId)
                : __('accounting.all_branches');

            $description = ! empty($data['description'])
                ? trim((string) $data['description'])
                : __('accounting.opening_balance_default_desc', [
                    'branch' => $branchName,
                    'date' => CarbonImmutable::parse($entryDate)->format('d M Y'),
                ]);

            if ($existing) {
                $this->journals->syncSummary($businessId, $branchId, $period, $entryDate, $syncKey,
                    $existing->reference, $description, $actor->id, $lines);
                return $existing->load(['lines.account', 'period.fiscalYear', 'branch']);
            }

            $entry = new AccountingJournalEntry;
            $entry->forceFill([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'fiscal_year_id' => $period->fiscal_year_id,
                'period_id' => $period->id,
                'entry_number' => $this->nextEntryNumber($businessId),
                'entry_date' => $entryDate,
                'entry_type' => 'opening_balance',
                'reference' => 'OB-'.CarbonImmutable::parse($entryDate)->format('Y'),
                'sync_key' => $syncKey,
                'description' => $description,
                'status' => 'posted',
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'created_by' => $actor->id,
            ])->save();

            foreach (array_values($lines) as $idx => $lineData) {
                $line = new AccountingJournalLine;
                $line->forceFill([
                    'business_id' => $businessId,
                    'journal_entry_id' => $entry->id,
                    'account_id' => $lineData['account_id'],
                    'line_number' => $idx + 1,
                    'description' => $lineData['description'],
                    'debit' => $lineData['debit'],
                    'credit' => $lineData['credit'],
                ])->save();
            }

            return $entry->load(['lines.account', 'period.fiscalYear', 'branch']);
        });
    }

    public function getSingleAccountOpeningBalance(int $businessId, int $accountId): array
    {
        $setup = $this->getSetupData($businessId, null);
        $entry = $setup['existingEntry'];
        $amountInfo = $setup['existingAmounts'][$accountId] ?? null;

        return [
            'amount' => $amountInfo['amount'] ?? 0.0,
            'entry_date' => $entry?->entry_date?->toDateString()
                ?? CarbonImmutable::now()->startOfYear()->toDateString(),
        ];
    }

    public function saveSingleAccountOpeningBalance(
        User $actor,
        AccountingAccount $account,
        ?float $amount,
        ?string $entryDate = null
    ): void {
        if ($account->is_group || ! $account->is_active) {
            return;
        }
        if (! in_array($account->type, [AccountType::Asset, AccountType::Liability, AccountType::Equity], true)) {
            return;
        }

        $businessId = (int) $actor->business_id;
        $setup = $this->getSetupData($businessId, null);
        $balances = [];

        foreach ($setup['existingAmounts'] as $accId => $info) {
            if ($setup['equityBalancingAccount'] && (int) $accId === (int) $setup['equityBalancingAccount']->id) {
                continue;
            }
            $balances[$accId] = $info['amount'];
        }

        $cleanAmount = round(max(0, (float) ($amount ?? 0)), 2);
        if ($cleanAmount > 0) {
            $balances[$account->id] = $cleanAmount;
        } else {
            unset($balances[$account->id]);
        }

        if (empty($balances) && ! $setup['existingEntry']) {
            return;
        }

        $this->saveOpeningBalances($actor, [
            'entry_date' => $entryDate ?: $setup['defaultDate'],
            'branch_id' => null,
            'balances' => $balances,
        ]);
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
}
