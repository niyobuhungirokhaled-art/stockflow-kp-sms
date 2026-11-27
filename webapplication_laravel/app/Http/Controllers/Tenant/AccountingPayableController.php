<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AccountingJournalEntry;
use App\Models\Branch;
use App\Models\Purchase;
use App\Models\Payment;
use App\Services\StockFlowKP\PurchaseService;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\BranchFundingService;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\AccountingMappingService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Accounting\OpeningBalanceService;
use App\Services\Tenant\Accounting\PurchaseJournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountingPayableController extends Controller
{
    public function __construct(
        private readonly AccountingAccess $access,
        private readonly ChartOfAccountsService $chart,
        private readonly AccountingMappingService $mappings,
        private readonly OpeningBalanceService $openingBalances,
        private readonly PurchaseService $purchaseService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->access->canViewPayables($user), 403);

        $businessId = (int) $user->business_id;
        $this->chart->initialize($businessId);

        $branches = $user->isBusinessOwner()
            ? ($user->business?->branches()->where('status', 'active')->orderBy('name')->get() ?? collect())
            : Branch::withoutGlobalScope('manager_branches')
                ->where('business_id', $user->business_id)
                ->whereIn('id', $user->assignedBranchIds())
                ->where('status', 'active')
                ->orderBy('name')
                ->get();
        $selectedBranchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $filter = (string) $request->input('filter', 'all');

        $baseQuery = Purchase::with(['supplier', 'branch', 'creator', 'items.product', 'payments.receiver', 'payments.reversal'])
            ->withExists(['saleItemAllocations as has_sold_items' => fn ($query) => $query->where('sale_item_allocations.quantity', '>', 0)])
            ->where('business_id', $businessId)
            ->where(function ($q) {
                $q->whereNull('purchase_no')->orWhere('purchase_no', 'not like', 'OPEN-%');
            });

        if ($selectedBranchId) {
            $baseQuery->where('branch_id', $selectedBranchId);
        } elseif (! $user->isBusinessOwner()) {
            $baseQuery->whereIn('branch_id', $user->assignedBranchIds());
        }

        $allSupplierPurchases = (clone $baseQuery)->get();

        $summary = [
            'total_purchases' => round((float) $allSupplierPurchases->sum('total'), 2),
            'total_paid' => round((float) $allSupplierPurchases->sum('paid_amount'), 2),
            'total_due' => round((float) $allSupplierPurchases->sum(fn ($p) => max(0, (float) $p->total - (float) $p->paid_amount)), 2),
            'draft_count' => $allSupplierPurchases->where('store_status', 'draft')->count(),
            'unpaid_count' => $allSupplierPurchases->filter(fn ($p) => ((float) $p->total - (float) $p->paid_amount) > 0.005)->count(),
            'paid_count' => $allSupplierPurchases->filter(fn ($p) => ((float) $p->total - (float) $p->paid_amount) <= 0.005 && (float) $p->total > 0)->count(),
        ];

        $selectedPurchaseId = $request->integer('purchase_id') ?: null;

        $listQuery = clone $baseQuery;
        if ($filter === 'draft') {
            $listQuery->where('store_status', 'draft');
        } elseif ($filter === 'unpaid') {
            $listQuery->whereRaw('ROUND(total - paid_amount, 2) > 0');
        } elseif ($filter === 'paid') {
            $listQuery->whereRaw('ROUND(total - paid_amount, 2) <= 0');
        }

        if ($selectedPurchaseId) {
            $listQuery->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END ASC', [$selectedPurchaseId]);
        }

        $purchases = $listQuery
            ->orderByRaw("CASE WHEN ROUND(total - paid_amount, 2) > 0 THEN 0 WHEN store_status = 'draft' THEN 1 ELSE 2 END ASC")
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $mappedAccounts = $this->mappings->resolveMappedAccounts($businessId, $request->integer('branch_id') ?: $user->branch_id);
        $postingAccounts = $this->chart->accounts($businessId)
            ->where('is_group', false)
            ->where('is_active', true)
            ->sortBy('code')
            ->values();
        $canManage = $this->access->canManagePayables($user);
        $fundingKeys = $purchases->getCollection()->flatMap(fn ($purchase) => $purchase->payments
            ->map(fn ($payment) => 'payables:payment:'.$payment->id));
        $fundingReviewPaymentIds = AccountingJournalEntry::where('business_id', $businessId)
            ->where('status', 'posted')->whereIn('sync_key', $fundingKeys)->pluck('sync_key')
            ->map(fn ($key) => (int) substr($key, strlen('payables:payment:')))->all();

        $fundingAccounts = app(BranchFundingService::class)->availablePurchaseAccounts($user);
        $balanceDate = now()->toDateString();
        $balances = $canManage ? DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', fn ($join) => $join
                ->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id'))
            ->where('l.business_id', $businessId)->where('e.status', 'posted')->where('e.entry_type', '!=', 'reversal')
            ->whereDate('e.entry_date', '<=', $balanceDate)->whereIn('l.account_id', $fundingAccounts->pluck('id'))
            ->when(! $user->isBusinessOwner(), fn ($query) => $query->whereIn('e.branch_id', $user->assignedBranchIds()))
            ->groupBy('l.account_id')->selectRaw('l.account_id, SUM(l.debit - l.credit) AS balance')
            ->pluck('balance', 'account_id') : collect();
        foreach ($fundingAccounts as $account) {
            $account->setAttribute('book_balance', round((float) $balances->get($account->id, 0), 2));
        }

        return view('tenant.accounting.payables.index', [
            'purchases' => $purchases,
            'summary' => $summary,
            'branches' => $branches,
            'selectedBranchId' => $selectedBranchId,
            'filter' => $filter,
            'mappedAccounts' => $mappedAccounts,
            'postingAccounts' => $postingAccounts,
            'fundingAccounts' => $fundingAccounts,
            'fundingBalanceDate' => $balanceDate,
            'fundingBalanceScope' => __('accounting.'.($user->isBusinessOwner()
                ? 'loan_balance_all_branches' : 'loan_balance_assigned_branches')),
            'fundingReviewPaymentIds' => $fundingReviewPaymentIds,
            'canManage' => $canManage,
            'selectedPurchaseId' => $selectedPurchaseId,
            'currency' => function_exists('business_setting') ? business_setting('currency', 'TZS') : 'TZS',
        ]);
    }

    public function returnForCorrection(Request $request, Purchase $purchase): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->canManagePayables($user), 403);
        abort_unless((int) $purchase->business_id === (int) $user->business_id, 404);
        abort_unless($user->isBusinessOwner()
            || in_array((int) $purchase->branch_id, $user->assignedBranchIds(), true), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000', 'regex:/\S/u']]);

        [$creator, $notification] = DB::transaction(function () use ($user, $purchase, $data) {
            app(PurchaseJournalService::class)->lockBusiness($user);
            $draft = Purchase::where('business_id', $user->business_id)->lockForUpdate()->findOrFail($purchase->id);
            abort_unless($draft->store_status === 'draft', 422, __('accounting.purchase_correction_draft_only'));
            $creator = $draft->creator()->where('business_id', $user->business_id)->first();
            abort_unless($creator, 422, __('accounting.purchase_correction_no_creator'));
            $draft->forceFill(['correction_review' => [
                'status' => 'returned',
                'requested_by_id' => (int) $user->id,
                'requested_by_name' => $user->name,
                'reason' => trim($data['reason']),
                'requested_at' => now()->toIso8601String(),
            ]])->save();
            $notification = new \App\Notifications\PurchaseCorrectionRequested($draft, trim($data['reason']), $user->name);
            $creator->notifyNow($notification, ['database']);

            return [$creator, $notification];
        });

        if (filled($creator->email)) {
            try {
                $creator->notifyNow($notification, ['mail']);
            } catch (\Throwable $e) {
                report($e);
                return back()->with('status', __('accounting.purchase_correction_sent'))
                    ->with('error', __('accounting.purchase_correction_email_failed'));
            }
        }

        return back()->with('status', __('accounting.purchase_correction_sent'));
    }

    public function activate(Request $request, Purchase $purchase): RedirectResponse
    {
        $this->access->authorizePurchaseDecision($request->user(), 'active');
        $user = $request->user();
        abort_unless($this->access->canManagePayables($user), 403);
        abort_unless((int) $purchase->business_id === (int) $user->business_id, 403);

        $validated = $request->validate([
            'receipt_debit_account_id' => ['nullable', 'integer'],
            'receipt_credit_account_id' => ['nullable', 'integer'],
        ]);

        try {
            DB::transaction(function () use ($user, $purchase, $validated) {
                app(PurchaseJournalService::class)->lockBusiness($user);
                $purchase = Purchase::where('business_id', $user->business_id)->lockForUpdate()->findOrFail($purchase->id);
                if ($purchase->store_status === 'draft') {
                    $purchase->update(['paid_amount' => 0, 'due_amount' => $purchase->total, 'status' => 'unpaid']);
                }
                $this->purchaseService->activatePurchase($purchase, 'cash', [
                    'receipt_debit_account_id' => $validated['receipt_debit_account_id'] ?? null,
                    'receipt_credit_account_id' => $validated['receipt_credit_account_id'] ?? null,
                ]);
            });
            $journal = AccountingJournalEntry::where('business_id', $user->business_id)
                ->where('sync_key', 'payables:purchase:'.$purchase->id)->first();

            return redirect()
                ->route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id])
                ->with('journal_entry_id', $journal?->id)
                ->with('journal_entry_number', $journal?->entry_number)
                ->with('status', __('accounting.payables_draft_activated', ['no' => $purchase->purchase_no]));
        } catch (\Throwable $e) {
            return redirect()
                ->route('tenant.accounting.payables.index')
                ->with('error', $e->getMessage());
        }
    }

    public function pay(Request $request, Purchase $purchase): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->canManagePayables($user), 403);
        abort_unless((int) $purchase->business_id === (int) $user->business_id, 403);

        if ($purchase->store_status === 'draft') {
            $this->access->authorizePurchaseDecision($user, 'active');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'paid_at' => ['required', 'date'],
            'debit_account_id' => ['nullable', 'integer'],
            'credit_account_id' => ['required', 'integer'],
            'receipt_debit_account_id' => ['nullable', 'integer'],
            'receipt_credit_account_id' => ['nullable', 'integer'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $payment = DB::transaction(function () use ($user, $purchase, $validated) {
                app(PurchaseJournalService::class)->lockBusiness($user);
                $purchase = Purchase::where('business_id', $user->business_id)->lockForUpdate()->findOrFail($purchase->id);
                $validated = array_merge($validated, app(BranchFundingService::class)->sourceForPurchase($user, $purchase, (int) $validated['credit_account_id']));
                if ($purchase->store_status === 'draft') {
                    $purchase->update(['paid_amount' => 0, 'due_amount' => $purchase->total, 'status' => 'unpaid']);
                    $purchase = $this->purchaseService->activatePurchase($purchase, $validated['method'], [
                        'receipt_debit_account_id' => $validated['receipt_debit_account_id'] ?? null,
                        'receipt_credit_account_id' => $validated['receipt_credit_account_id'] ?? null,
                    ]);
                }

                return $this->purchaseService->recordPayment($purchase, $validated);
            });
            $journal = AccountingJournalEntry::where('business_id', $user->business_id)
                ->where('sync_key', 'payables:payment:'.$payment->id)->first();

            return redirect()
                ->route('tenant.accounting.payables.index')
                ->with('journal_entry_id', $journal?->id)
                ->with('journal_entry_number', $journal?->entry_number)
                ->with('status', __('accounting.payables_payment_saved', [
                    'no' => $purchase->purchase_no,
                    'amount' => number_format((float) $validated['amount'], 2),
                ]));
        } catch (\Throwable $e) {
            return redirect()
                ->route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id])
                ->with('error', $e->getMessage());
        }
    }

    public function funding(Request $request, Purchase $purchase, Payment $payment): View
    {
        $this->authorizeFunding($request, $purchase, $payment);
        $journal = AccountingJournalEntry::where('business_id', $purchase->business_id)
            ->where('sync_key', 'payables:payment:'.$payment->id)->where('status', 'posted')
            ->with('lines.account')->firstOrFail();
        abort_unless($journal->lines->count() === 2, 422);
        $source = $journal->lines->first(fn ($line) => (float) $line->credit > 0);

        return view('tenant.accounting.payables.funding', compact('purchase', 'payment', 'journal', 'source'));
    }

    public function reversePayment(Request $request, Purchase $purchase, Payment $payment): RedirectResponse
    {
        app(\App\Services\Tenant\Accounting\PurchaseCorrectionService::class)
            ->reversePayment($request->user(), $purchase, $payment, $request->all());

        return redirect()->route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id])
            ->with('status', __('accounting.purchase_payment_reversed'));
    }

    public function classifyFunding(Request $request, Purchase $purchase, Payment $payment): RedirectResponse
    {
        $this->authorizeFunding($request, $purchase, $payment);
        $data = $request->validate(['funding_scope' => ['required', Rule::in(['company', 'branch', 'other_branch'])]]);
        DB::transaction(function () use ($request, $purchase, $payment, $data) {
            $service = app(PurchaseJournalService::class);
            $service->lockBusiness($request->user());
            $journal = AccountingJournalEntry::where('business_id', $purchase->business_id)
                ->where('sync_key', 'payables:payment:'.$payment->id)->where('status', 'posted')
                ->with('lines')->firstOrFail();
            abort_unless($journal->lines->count() === 2, 422);
            $debit = $journal->lines->first(fn ($line) => (float) $line->debit > 0);
            $credit = $journal->lines->first(fn ($line) => (float) $line->credit > 0);
            abort_unless($debit && $credit, 422);
            $service->payment($request->user(), $purchase, $payment, $debit->account_id, $credit->account_id, $data['funding_scope']);
        });

        return redirect()->route('tenant.purchases.show', $purchase)->with('success', __('accounting.funding_saved'));
    }

    private function authorizeFunding(Request $request, Purchase $purchase, Payment $payment): void
    {
        abort_unless($request->user()->isBusinessOwner() && $this->access->availableTo($request->user()), 403);
        abort_unless((int) $purchase->business_id === (int) $request->user()->business_id
            && (int) $payment->business_id === (int) $purchase->business_id
            && (int) $payment->branch_id === (int) $purchase->branch_id
            && (int) $payment->payable_id === (int) $purchase->id
            && $payment->payable_type === $purchase->getMorphClass(), 404);
        abort_unless((float) $payment->amount > 0 && !$payment->reversal()->exists(), 422);
    }

    public function voucher(Request $request, Purchase $purchase)
    {
        $user = $request->user();
        abort_unless($this->access->canViewPayables($user), 403);
        abort_unless((int) $purchase->business_id === (int) $user->business_id, 404);

        $purchase->load(['payments', 'supplier', 'branch', 'items.product']);
        $paymentId = $request->integer('payment_id') ?: null;
        $payment = $paymentId
            ? $purchase->payments->firstWhere('id', $paymentId)
            : $purchase->payments->sortByDesc('id')->first();

        $journal = null;
        if ($payment) {
            $journal = AccountingJournalEntry::where('business_id', $user->business_id)
                ->where('sync_key', 'payables:payment:'.$payment->id)
                ->first();
            if (! $journal) {
                $journal = app(PurchaseJournalService::class)->payment($user, $purchase, $payment);
            }
        } elseif ($purchase->store_status !== 'draft') {
            $journal = AccountingJournalEntry::where('business_id', $user->business_id)
                ->where('sync_key', 'payables:purchase:'.$purchase->id)
                ->first();
            if (! $journal) {
                $journal = app(PurchaseJournalService::class)->receipt($user, $purchase);
            }
        }

        abort_unless($journal !== null, 404);

        return app(AccountingJournalController::class)->receipt($request, $journal);
    }

    public function storeVoucher(Request $request, AccountingJournalService $journals): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->canManagePayables($user), 403);
        $businessId = (int) $user->business_id;

        $validated = $request->validate([
            'payee' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'paid_at' => ['required', 'date_format:Y-m-d'],
            'debit_account_id' => ['required', 'integer'],
            'credit_account_id' => ['required', 'integer', 'different:debit_account_id'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
        ], [
            'credit_account_id.different' => __('accounting.payables_same_debit_credit_error'),
        ]);

        try {
            $amount = round((float) $validated['amount'], 2);
            $payee = trim($validated['payee']);
            $memo = trim($validated['description']);
            $ref = ! empty(trim((string) ($validated['reference'] ?? '')))
                ? trim((string) $validated['reference'])
                : 'PV-'.now()->format('Ymd-His');

            $journals->resolveOrCreateOpenPeriodForDate($businessId, $validated['paid_at'], $user->id);
            $entry = $journals->createPaymentVoucher($user, [
                'entry_date' => $validated['paid_at'],
                'entry_type' => 'manual',
                'branch_id' => ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : $user->branch_id,
                'reference' => $ref,
                'description' => __('accounting.payment_voucher_desc_prefix', ['payee' => $payee, 'memo' => $memo]),
                'lines' => [
                    [
                        'account_id' => (int) $validated['debit_account_id'],
                        'description' => $payee.' — '.$memo,
                        'debit' => $amount,
                        'credit' => 0,
                    ],
                    [
                        'account_id' => (int) $validated['credit_account_id'],
                        'description' => __('accounting.payment_voucher_paid_to', ['payee' => $payee]),
                        'debit' => 0,
                        'credit' => $amount,
                    ],
                ],
            ]);

            return redirect()
                ->route('tenant.accounting.payables.index')
                ->with('journal_entry_id', $entry->id)
                ->with('journal_entry_number', $entry->entry_number)
                ->with('status', __('accounting.payment_voucher_created', ['number' => $entry->entry_number, 'payee' => $payee]));
        } catch (\Throwable $e) {
            return redirect()
                ->route('tenant.accounting.payables.index')
                ->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request, Purchase $purchase): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $this->access->canManagePayables($user)
            || $user->isBusinessOwner()
            || $user->hasPermission('manage_purchases'),
            403
        );
        abort_unless((int) $purchase->business_id === (int) $user->business_id, 403);
        abort_unless(
            $user->isBusinessOwner() || in_array((int) $purchase->branch_id, $user->assignedBranchIds(), true),
            403
        );

        try {
            $purchaseNo = $purchase->purchase_no;
            $deletedSalesCount = 0;

            DB::transaction(function () use ($user, $purchase, &$deletedSalesCount) {
                app(PurchaseJournalService::class)->lockBusiness($user);
                $purchase = Purchase::with('items')
                    ->where('business_id', $user->business_id)
                    ->lockForUpdate()
                    ->findOrFail($purchase->id);

                $purchaseItemIds = $purchase->items->pluck('id');
                if (
                    $purchaseItemIds->isNotEmpty()
                    && \Illuminate\Support\Facades\Schema::hasTable('sale_item_allocations')
                    && \Illuminate\Support\Facades\Schema::hasTable('sale_items')
                    && \Illuminate\Support\Facades\Schema::hasTable('sales')
                ) {
                    $saleIds = \App\Models\SaleItemAllocation::query()
                        ->join('sale_items', 'sale_items.id', '=', 'sale_item_allocations.sale_item_id')
                        ->whereIn('sale_item_allocations.purchase_item_id', $purchaseItemIds)
                        ->distinct()
                        ->pluck('sale_items.sale_id');

                    if ($saleIds->isNotEmpty()) {
                        $saleService = app(\App\Services\StockFlowKP\SaleService::class);
                        \App\Models\Sale::query()
                            ->with(['items.product', 'payments', 'returns.items'])
                            ->where('business_id', $purchase->business_id)
                            ->whereIn('id', $saleIds)
                            ->get()
                            ->each(function (\App\Models\Sale $sale) use ($saleService, &$deletedSalesCount) {
                                $saleService->delete($sale);
                                $deletedSalesCount++;
                            });
                    }
                }

                $purchase->refresh()->load('items');
                $purchaseItemIds = $purchase->items->pluck('id');

                $stockMovementIds = ($purchaseItemIds->isNotEmpty() && \Illuminate\Support\Facades\Schema::hasTable('stock_movement_allocations'))
                    ? \App\Models\StockMovementAllocation::query()
                        ->whereIn('purchase_item_id', $purchaseItemIds)
                        ->pluck('stock_movement_id')
                        ->unique()
                    : collect();

                if ($purchase->store_status === 'active' && \Illuminate\Support\Facades\Schema::hasTable('product_stocks')) {
                    foreach ($purchase->items as $item) {
                        $quantityToRemove = max(0, (float) $item->remaining_qty);
                        if ($quantityToRemove <= 0) {
                            continue;
                        }
                        $stock = \App\Models\ProductStock::where('product_id', $item->product_id)
                            ->where('branch_id', $purchase->branch_id)
                            ->first();
                        if ($stock) {
                            $stock->update([
                                'quantity' => max(0, (float) $stock->quantity - $quantityToRemove),
                            ]);
                        }
                    }
                }

                // Clean up any associated purchase and supplier payment journal entries
                $paymentIds = $purchase->payments()->pluck('id');
                $syncKeys = collect([
                    'payables:purchase:'.$purchase->id,
                    'inventory:opening:'.$purchase->id,
                ]);
                foreach ($paymentIds as $pid) {
                    $syncKeys->push('payables:payment:'.$pid);
                    $syncKeys->push('payables:allocation:'.$pid);
                    $syncKeys->push('payables:funding:'.$pid);
                }

                $journalIds = AccountingJournalEntry::where('business_id', $purchase->business_id)
                    ->whereIn('sync_key', $syncKeys->all())
                    ->pluck('id');

                if ($journalIds->isNotEmpty()) {
                    $reversalIds = AccountingJournalEntry::where('business_id', $purchase->business_id)
                        ->whereIn('reversed_entry_id', $journalIds)
                        ->pluck('id');
                    $allJournalIds = $journalIds->merge($reversalIds)->unique()->values();

                    DB::table('accounting_journal_lines')
                        ->whereIn('journal_entry_id', $allJournalIds)
                        ->delete();
                    AccountingJournalEntry::whereIn('id', $allJournalIds)->delete();
                }

                if ($purchaseItemIds->isNotEmpty()) {
                    if (\Illuminate\Support\Facades\Schema::hasTable('product_serials')) {
                        $serialIds = \App\Models\ProductSerial::whereIn('purchase_item_id', $purchaseItemIds)->pluck('id');
                        if ($serialIds->isNotEmpty() && \Illuminate\Support\Facades\Schema::hasTable('product_serial_identifiers')) {
                            DB::table('product_serial_identifiers')->whereIn('product_serial_id', $serialIds)->delete();
                        }
                        \App\Models\ProductSerial::whereIn('id', $serialIds)->delete();
                    }

                    if (\Illuminate\Support\Facades\Schema::hasTable('sale_item_allocations')) {
                        \App\Models\SaleItemAllocation::query()
                            ->whereIn('purchase_item_id', $purchaseItemIds)
                            ->delete();
                    }

                    if (\Illuminate\Support\Facades\Schema::hasTable('stock_movement_allocations')) {
                        \App\Models\StockMovementAllocation::query()
                            ->whereIn('purchase_item_id', $purchaseItemIds)
                            ->delete();
                    }
                }

                if ($stockMovementIds->isNotEmpty() && \Illuminate\Support\Facades\Schema::hasTable('stock_movements')) {
                    \App\Models\StockMovement::query()
                        ->whereIn('id', $stockMovementIds)
                        ->delete();
                }

                $purchase->payments()->delete();
                if (\Illuminate\Support\Facades\Schema::hasTable('stock_movements')) {
                    $purchase->stockMovements()->delete();
                }
                if (method_exists($purchase, 'inventoryBatches') && \Illuminate\Support\Facades\Schema::hasTable('inventory_batches')) {
                    $purchase->inventoryBatches()->delete();
                }
                $purchase->items()->delete();
                $purchase->delete();
            });

            return redirect()
                ->route('tenant.accounting.payables.index', array_filter([
                    'branch_id' => $request->input('branch_id'),
                    'filter' => $request->input('filter'),
                ]))
                ->with('status', "Purchase {$purchaseNo} deleted successfully." . ($deletedSalesCount > 0 ? " Related sales deleted: {$deletedSalesCount}." : ''));
        } catch (\Throwable $e) {
            return redirect()
                ->route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id])
                ->with('error', $e->getMessage() ?: 'Failed to delete purchase.');
        }
    }
}
