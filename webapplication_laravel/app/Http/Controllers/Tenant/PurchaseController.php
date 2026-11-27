<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItemAllocation;
use App\Models\StockMovement;
use App\Models\StockMovementAllocation;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\StockFlowKP\PurchaseService;
use App\Services\StockFlowKP\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class PurchaseController extends Controller
{
    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    public function usageGuidePdf()
    {
        $user = auth()->user();
        abort_unless($user->isBusinessOwner() || $user->hasPermission('manage_purchases'), 403);

        return Pdf::loadView('tenant.purchases.usage-guide-pdf')
            ->setPaper('a4')
            ->download('purchases-guide-sw-en.pdf');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        if (!app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases($user)) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $branches = $business->branches()->where('status', 'active')->get();

        $selectedBranchId = $request->filled('branch_id') ? $request->branch_id : session('branch_id');
        $this->purchaseService->reconcileBusinessPurchases($business->id, $selectedBranchId ? (int) $selectedBranchId : null);

        $query = Purchase::with(['supplier', 'branch', 'creator', 'items.product'])
            ->where('business_id', $business->id);

        if ($selectedBranchId) {
            $query->where('branch_id', $selectedBranchId);
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $query->where('branch_id', $user->branch_id);
        }

        $purchaseCorrectionAlerts = collect();
        if (app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user)) {
            $draftIds = (clone $query)->where('store_status', 'draft')->where('created_by', $user->id)
                ->when(! $user->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $user->assignedBranchIds()))
                ->pluck('id');
            $purchaseCorrectionAlerts = $user->unreadNotifications()
                ->where('type', \App\Notifications\PurchaseCorrectionRequested::class)
                ->latest()->get()
                ->filter(fn ($notification) => $draftIds->contains($notification->data['purchase_id'] ?? null))
                ->unique(fn ($notification) => $notification->data['purchase_id']);
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'due') {
                $query->where('status', '!=', 'paid')
                      ->where('due_amount', '>', 0);
            } else {
                $query->where('status', $status);
            }
        }

        $totalPurchaseAmount = (clone $query)->sum('total');
        $purchases = $query->latest()->paginate(15);

        $debtQuery = Purchase::with(['supplier', 'branch'])
            ->where('business_id', $business->id)
            ->where('store_status', 'active')
            ->where('due_amount', '>', 0);

        if ($selectedBranchId) {
            $debtQuery->where('branch_id', $selectedBranchId);
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $debtQuery->where('branch_id', $user->branch_id);
        }

        $supplierDebts = (clone $debtQuery)
            ->select(
                'supplier_id',
                DB::raw('COUNT(*) as purchases_count'),
                DB::raw('COALESCE(SUM(total), 0) as total_purchases'),
                DB::raw('COALESCE(SUM(paid_amount), 0) as total_paid'),
                DB::raw('COALESCE(SUM(due_amount), 0) as total_due'),
                DB::raw('MIN(due_date) as oldest_due_date'),
                DB::raw('SUM(CASE WHEN due_date IS NOT NULL AND due_date < CURDATE() THEN 1 ELSE 0 END) as overdue_count')
            )
            ->with('supplier')
            ->groupBy('supplier_id')
            ->orderByDesc('total_due')
            ->get();

        $supplierDebts->each(function ($debt) use ($debtQuery) {
            $nextDuePurchase = (clone $debtQuery)
                ->where('supplier_id', $debt->supplier_id)
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')
                ->orderBy('purchase_date')
                ->first(['id', 'purchase_no', 'due_amount']);

            $debt->next_due_purchase_id = $nextDuePurchase?->id;
            $debt->next_due_purchase_no = $nextDuePurchase?->purchase_no;
            $debt->next_due_amount = $nextDuePurchase?->due_amount;
        });

        $supplierDebtTotals = [
            'suppliers_count' => $supplierDebts->count(),
            'purchases_count' => (clone $debtQuery)->count(),
            'total_due' => (clone $debtQuery)->sum('due_amount'),
            'overdue_count' => (clone $debtQuery)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
        ];

        $recentDuePurchases = (clone $debtQuery)
            ->latest('due_date')
            ->latest('purchase_date')
            ->take(8)
            ->get();

        // Calculate stock status for each purchase
        $purchases->each(function ($purchase) {
            $totalQty = $purchase->items->sum('quantity');
            $remainingQty = $purchase->items->sum('remaining_qty');

            if ($remainingQty <= 0) {
                $purchase->batch_stock_status = 'sold_out';
            } elseif ($remainingQty >= $totalQty) {
                $purchase->batch_stock_status = 'in_stock';
            } else {
                $purchase->batch_stock_status = 'partial_stock';
            }
            $purchase->remaining_percentage = $totalQty > 0 ? round(($remainingQty / $totalQty) * 100) : 0;

            $purchase->remaining_value = $purchase->items->sum(function ($item) {
                return $item->remaining_qty * $item->effective_buy_price;
            });
        });

        // Determine active branch ID for new purchase modal
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($branches->where('is_main', true)->first()->id ?? ($branches->first()->id ?? null)));

        // Fetch active suppliers and products for modal
        $suppliers = Supplier::where('business_id', $business->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
        $categories = Category::where('business_id', $business->id)->orderBy('name')->get();
        $units = Unit::where('business_id', $business->id)->orderBy('name')->get();

        $products = Product::where('business_id', $business->id)
            ->where('status', 'active')
            ->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                    ->orWhereNull('branch_id')
                    ->orWhereExists(function ($sub) use ($branchId) {
                        $sub->select(DB::raw(1))
                            ->from('product_stocks')
                            ->whereColumn('product_stocks.product_id', 'products.id')
                            ->where('product_stocks.branch_id', $branchId);
                    });
            })
            ->orderBy('name')
            ->get();

        return view('tenant.purchases.index', compact(
            'purchaseCorrectionAlerts',
            'purchases',
            'branches',
            'totalPurchaseAmount',
            'suppliers',
            'products',
            'branchId',
            'supplierDebts',
            'supplierDebtTotals',
            'recentDuePurchases'
        ));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        if (!app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases($user)) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $branches = $business->branches()->where('status', 'active')->get();

        // Get the active branch from the session, fallback to user's branch_id, main branch, or first branch
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($branches->where('is_main', true)->first()->id ?? ($branches->first()->id ?? null)));

        if (!$branchId) {
            return redirect()
                ->route('tenant.purchases.index')
                ->with('error', 'No active branches found. Please create a branch first.');
        }

        // Verify the selected branch exists and is active for the business
        if (!$branches->contains('id', (int) $branchId)) {
            abort(403, 'Invalid branch selected.');
        }

        $suppliers = Supplier::where('business_id', $business->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $categories = Category::where('business_id', $business->id)->orderBy('name')->get();
        $units = Unit::where('business_id', $business->id)->orderBy('name')->get();

        $products = Product::where('business_id', $business->id)
            ->where('status', 'active')
            ->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                    ->orWhereNull('branch_id')
                    ->orWhereExists(function ($sub) use ($branchId) {
                        $sub->select(DB::raw(1))
                            ->from('product_stocks')
                            ->whereColumn('product_stocks.product_id', 'products.id')
                            ->where('product_stocks.branch_id', $branchId);
                    });
            })
            ->with(['unit', 'purchaseUnit'])
            ->orderBy('name')
            ->get();

        return view('tenant.purchases.create', compact(
            'suppliers',
            'products',
            'categories',
            'units',
            'branchId'
        ));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases($user)) {
            abort(403, 'Unauthorized access.');
        }

        // Enforce seller's branch if not a business owner
        if (!$user->isBusinessOwner()) {
            $request->merge(['branch_id' => $user->branch_id]);
        }

        $business = $user->business;

        abort_if(
            !$business->branches()->where('id', $request->branch_id)->exists(),
            403,
            'Invalid branch selected.'
        );

        app(\App\Services\Tenant\Accounting\AccountingAccess::class)->authorizePurchaseDecision($request->user(), (string) $request->input('store_status', 'draft'));

        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'purchase_no' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
            'store_status' => ['required', 'in:draft,active'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.serial_entries' => 'nullable|string|max:2100000',
            'items.*.buy_price' => ['required', 'numeric', 'gte:0'],
        ]);

        if (app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user)) {
            $validated['paid_amount'] = 0;
        }

        $purchase = $this->purchaseService->create($validated);

        return redirect()
            ->route('tenant.purchases.show', $purchase->id)
            ->with('success', app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user)
                ? 'Purchase recorded with Total Price (Unpaid). Supplier payment will be processed by Finance.'
                : 'Purchase created successfully.');
    }

    public function edit(Purchase $purchase)
    {
        abort_unless($purchase->business_id === auth()->user()->business_id, 403);
        abort_unless(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases(auth()->user()), 403);
        abort_unless(auth()->user()->isBusinessOwner() || in_array((int) $purchase->branch_id, auth()->user()->assignedBranchIds(), true), 403);
        if ($purchase->store_status !== 'draft') {
            abort_unless($purchase->store_status === 'active', 422);
            $canEditDiscount = (auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_purchases'))
                && (! app(\App\Services\Tenant\Accounting\PurchaseJournalService::class)->enabled(auth()->user())
                    || app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManagePayables(auth()->user()));
            $purchase->load(['supplier', 'branch', 'items.product']);
            $suppliers = Supplier::where('business_id', $purchase->business_id)->orderBy('name')->get(['id', 'name', 'phone']);
            $discountChanges = DB::table('purchase_discount_adjustments')->where('business_id', $purchase->business_id)
                ->where('purchase_id', $purchase->id)->orderByDesc('id')->limit(20)->get();
            return view('tenant.purchases.edit-discount', compact('purchase', 'suppliers', 'discountChanges', 'canEditDiscount'));
        }

        $purchase->load(['items.product', 'supplier', 'branch']);
        $businessId = auth()->user()->business_id;
        $suppliers = Supplier::where('business_id', $businessId)->get();
        $products = Product::where('business_id', $businessId)->where('status', 'active')->with(['unit', 'purchaseUnit'])->get();
        $branchId = $purchase->branch_id;
        
        return view('tenant.purchases.edit', compact('purchase', 'suppliers', 'products', 'branchId'));
    }

    public function update(Request $request, Purchase $purchase, \App\Services\StockFlowKP\PurchaseService $purchaseService)
    {
        abort_unless($purchase->business_id === auth()->user()->business_id, 403);
        if ($purchase->store_status !== 'draft') {
            abort_unless($purchase->store_status === 'active', 422);
            abort_unless(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases(auth()->user()), 403);
            abort_unless(auth()->user()->isBusinessOwner() || in_array((int) $purchase->branch_id, auth()->user()->assignedBranchIds(), true), 403);

            if ($request->input('action') === 'update_supplier') {
                $validated = $request->validate([
                    'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('business_id', $purchase->business_id)],
                ]);

                $purchase->update([
                    'supplier_id' => $validated['supplier_id'] ?? null,
                ]);

                return redirect()->route('tenant.purchases.show', $purchase)
                    ->with('success', 'Purchase supplier updated successfully.');
            }

            app(\App\Services\Tenant\Accounting\PurchaseCorrectionService::class)
                ->discount($request->user(), $purchase, $request->all());

            return redirect()->route('tenant.purchases.show', $purchase)->with('success', __('accounting.purchase_discount_saved'));
        }
        abort_unless(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases(auth()->user()), 403);
        abort_unless(auth()->user()->isBusinessOwner() || in_array((int) $purchase->branch_id, auth()->user()->assignedBranchIds(), true), 403);

        $request->merge(['branch_id' => $purchase->branch_id]);

        app(\App\Services\Tenant\Accounting\AccountingAccess::class)->authorizePurchaseDecision($request->user(), (string) $request->input('store_status', 'draft'));

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'branch_id' => 'required|exists:branches,id',
            'purchase_date' => 'required|date',
            'due_date' => 'nullable|date',
            'purchase_no' => 'nullable|string',
            'note' => 'nullable|string',
            'tax' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.unit_id' => ['nullable', 'integer'],
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.serial_entries' => 'nullable|string|max:2100000',
            'items.*.buy_price' => 'required|numeric|min:0',
            'store_status' => 'required|in:draft,active'
        ]);

        if (app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user())) {
            $validated['paid_amount'] = 0;
        }

        try {
            DB::beginTransaction();

            $purchaseService->update($purchase, $validated);

            DB::commit();

            if ($validated['store_status'] === 'active') {
                return redirect()->route('tenant.purchases.show', $purchase)->with('success', 'Purchase proposal converted to final successfully and added to stock!');
            }

            return redirect()->route('tenant.purchases.show', $purchase)->with('success', 'Purchase proposal updated successfully!');
            
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Error updating purchase: ' . $e->getMessage());
        }
    }

    public function show(Purchase $purchase)
    {
        $user = auth()->user();
        if (!app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases($user)) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;

        abort_if($purchase->business_id !== $business->id, 403);

        $this->purchaseService->reconcileBusinessPurchases($business->id, (int) $purchase->branch_id);
        $purchase->refresh();

        $purchase->load([
            'supplier',
            'branch',
            'items.product',
            'items.serials.identifiers',
            'items.saleReturnItems.saleReturn.sale',
            'items.saleReturnItems.saleReturn.returnedBy',
            'items.saleReturnItems.saleItem.sale',
            'creator',
            'payments.receiver',
            'stockMovements.product',
        ]);

        return view('tenant.purchases.show', compact('purchase'));
    }

    public function pdf(Purchase $purchase)
    {
        $user = auth()->user();
        if (!app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases($user)) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        abort_if($purchase->business_id !== $business->id, 403);

        $this->purchaseService->reconcileBusinessPurchases($business->id, (int) $purchase->branch_id);
        $purchase->refresh();

        $purchase->load(['supplier', 'branch', 'items.product', 'creator']);

        $pdf = Pdf::loadView('tenant.purchases.pdf', compact('purchase'));

        return $pdf->download("purchase-{$purchase->purchase_no}.pdf");
    }
    public function createPayment(Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        abort_if($purchase->business_id !== $business->id, 403);

        if (app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user)) {
            return redirect()
                ->route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id])
                ->with('status', __('accounting.payables_enterprise_redirect_notice'));
        }

        $this->purchaseService->reconcileBusinessPurchases($business->id, (int) $purchase->branch_id);
        $purchase->refresh();

        $purchase->load(['supplier', 'branch', 'payments.receiver']);

        return view('tenant.purchases.payments.create', compact('purchase'));
    }

    public function addPayment(Request $request, Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        abort_if($purchase->business_id !== $business->id, 403);

        if (app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user)) {
            return redirect()
                ->route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id])
                ->with('error', __('accounting.payables_enterprise_redirect_notice'));
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'string', 'max:50'],
            'paid_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        try {
            $this->purchaseService->recordPayment($purchase, $validated);

            return redirect()
                ->route('tenant.purchases.show', $purchase->id)
                ->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function inventoryHistory(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $branches = $business->branches()->where('status', 'active')->get();
        $branchId = $request->get('branch_id');

        $query = \App\Models\PurchaseItem::with(['purchase.supplier', 'product', 'branch'])
            ->where('business_id', $business->id);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $status = $request->get('status', 'in_stock');
        if ($status === 'in_stock') {
            $query->where('remaining_qty', '>', 0);
        } elseif ($status === 'sold_out') {
            $query->where('remaining_qty', '<=', 0);
        }

        $batches = $query->latest()->paginate(25);

        // Stats
        $stats = [
            'total_batches' => (clone $query)->count(),
            'in_stock_value' => (clone $query)->where('remaining_qty', '>', 0)->get()->sum(function ($item) {
                return $item->remaining_qty * $item->effective_buy_price;
            }),
            'sold_out_count' => (clone $query)->where('remaining_qty', '<=', 0)->count(),
        ];

        return view('tenant.purchases.inventory_history', compact('batches', 'branches', 'stats'));
    }

    /**
     * Activate the purchase and trigger inventory movement.
     */
    public function activate(Request $request, $id)
    {
        $user = $request->user();
        $access = app(\App\Services\Tenant\Accounting\AccountingAccess::class);
        abort_unless($access->canAccessPurchases($user), 403);
        $access->authorizePurchaseDecision($user, 'active');
        $purchase = Purchase::where('business_id', $user->business_id)->findOrFail($id);
        abort_unless($user->isBusinessOwner() || in_array((int) $purchase->branch_id, $user->assignedBranchIds(), true), 403);
        try {
            // Prevent re-activation if already active
            if ($purchase->store_status === 'active') {
                return redirect()->back()->with('error', 'This purchase has already been activated and moved to inventory.');
            }

            // Update status and trigger stock logic using service.
            app(\App\Services\StockFlowKP\PurchaseService::class)->activatePurchase($purchase);

            return redirect()->back()->with('success', 'Purchase activated! Items have been successfully moved into inventory.');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->back()->with('error', 'Purchase not found.');
            
        } catch (\Exception $e) {
            // Log the actual error for backend debugging
            \Illuminate\Support\Facades\Log::error('Purchase Activation Failed: ' . $e->getMessage(), [
                'purchase_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            // Return a safe, generic error message to the user
            return redirect()->back()->with('error', 'An unexpected error occurred while activating the purchase. Please try again or contact support.');
        }
    }

    /**
     * Remove the specified purchase from storage.
     */
    public function destroy(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            return redirect()->back()->with('error', 'Unauthorized access.');
        }

        try {
            $purchase = Purchase::with('items')->where('business_id', $user->business->id)->findOrFail($id);

            $deletedSalesCount = $this->deleteSalesConnectedToPurchase($purchase);
            $purchase->refresh()->load('items');

            $this->deletePurchaseAndReverseStock($purchase);

            \Illuminate\Support\Facades\Log::info('Purchase deleted successfully.', [
                'purchase_id' => $id,
                'business_id' => $user->business->id,
                'deleted_by'  => $user->id,
                'deleted_by_name' => $user->name,
            ]);

            return redirect()->back()->with('success', "Purchase deleted successfully. Related sales deleted: {$deletedSalesCount}.");
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->back()->with('error', 'Purchase not found.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Purchase Deletion Failed: ' . $e->getMessage(), [
                'purchase_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'An error occurred while deleting the purchase.');
        }
    }

    public function deleteAll(Request $request)
    {
        $user = auth()->user();
        abort_unless($user->isBusinessOwner(), 403, 'Only the business owner can delete all purchases.');

        $validated = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'confirm_text' => ['required', 'in:DELETE ALL'],
        ]);

        $business = $user->business;

        if (! empty($validated['branch_id'])) {
            abort_unless($business->branches()->where('id', $validated['branch_id'])->exists(), 403);
        }

        $query = Purchase::with('items')
            ->where('business_id', $business->id)
            ->when(! empty($validated['branch_id']), fn ($q) => $q->where('branch_id', $validated['branch_id']));

        $deletedCount = 0;
        $deletedSalesCount = 0;

        $query->chunkById(100, function ($purchases) use (&$deletedCount, &$deletedSalesCount) {
            foreach ($purchases as $purchase) {
                $deletedSalesCount += $this->deleteSalesConnectedToPurchase($purchase);
                $purchase->refresh()->load('items');

                $this->deletePurchaseAndReverseStock($purchase);
                $deletedCount++;
            }
        }, 'id');

        \Illuminate\Support\Facades\Log::info('All deletable purchases deleted.', [
            'business_id' => $business->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'deleted' => $deletedCount,
            'deleted_sales' => $deletedSalesCount,
            'deleted_by' => $user->id,
        ]);

        return redirect()
            ->route('tenant.purchases.index', array_filter(['branch_id' => $validated['branch_id'] ?? null]))
            ->with('success', "Delete all purchases completed. Purchases deleted: {$deletedCount}. Related sales deleted: {$deletedSalesCount}.");
    }

    protected function deleteSalesConnectedToPurchase(Purchase $purchase): int
    {
        app(\App\Services\Tenant\Accounting\PurchaseJournalService::class)->assertCanDelete($purchase);
        if (\App\Models\ProductSerial::whereIn('purchase_item_id', $purchase->items()->select('id'))->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['purchase' => __('serial_tracking.preserve_history')]);
        }

        $purchaseItemIds = $purchase->items->pluck('id');

        if ($purchaseItemIds->isEmpty()) {
            return 0;
        }

        $saleIds = SaleItemAllocation::query()
            ->join('sale_items', 'sale_items.id', '=', 'sale_item_allocations.sale_item_id')
            ->whereIn('sale_item_allocations.purchase_item_id', $purchaseItemIds)
            ->distinct()
            ->pluck('sale_items.sale_id');

        if ($saleIds->isEmpty()) {
            return 0;
        }

        $deleted = 0;
        $saleService = app(SaleService::class);

        Sale::query()
            ->with(['items.product', 'payments', 'returns.items'])
            ->where('business_id', $purchase->business_id)
            ->whereIn('id', $saleIds)
            ->get()
            ->each(function (Sale $sale) use ($saleService, &$deleted) {
                $saleService->delete($sale);
                $deleted++;
            });

        return $deleted;
    }

    protected function deletePurchaseAndReverseStock(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $purchaseItemIds = $purchase->items->pluck('id');
            $stockMovementIds = StockMovementAllocation::query()
                ->whereIn('purchase_item_id', $purchaseItemIds)
                ->pluck('stock_movement_id')
                ->unique();

            foreach ($purchase->items as $item) {
                $quantityToRemove = max(0, (float) $item->remaining_qty);

                if ($quantityToRemove <= 0) {
                    continue;
                }

                $stock = ProductStock::where('product_id', $item->product_id)
                    ->where('branch_id', $purchase->branch_id)
                    ->first();

                if ($stock) {
                    $stock->update([
                        'quantity' => max(0, (float) $stock->quantity - $quantityToRemove),
                    ]);
                }
            }

            SaleItemAllocation::query()
                ->whereIn('purchase_item_id', $purchaseItemIds)
                ->delete();

            StockMovementAllocation::query()
                ->whereIn('purchase_item_id', $purchaseItemIds)
                ->delete();

            StockMovement::query()
                ->whereIn('id', $stockMovementIds)
                ->delete();

            $purchase->payments()->delete();
            $purchase->stockMovements()->delete();
            $purchase->inventoryBatches()->delete();
            $purchase->items()->delete();
            $purchase->delete();
        });
    }
}
