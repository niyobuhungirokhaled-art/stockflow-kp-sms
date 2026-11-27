<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItemAllocation;
use App\Models\StockMovement;
use App\Models\StockMovementAllocation;
use App\Models\Supplier;
use App\Services\StockFlowKP\PurchaseService;
use App\Services\StockFlowKP\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    protected function canPaySupplier($user): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->isBusinessOwner()) {
            return true;
        }

        $access = app(\App\Services\Tenant\Accounting\AccountingAccess::class);
        if ($access->availableTo($user)) {
            return $access->canManagePayables($user);
        }

        return $user->hasPermission('manage_purchases')
            || $user->hasPermission('manage_supplier_payments');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $business = $user->business;

        $selectedBranchId = $request->filled('branch_id') ? $request->branch_id : null;
        $this->purchaseService->reconcileBusinessPurchases($business->id, $selectedBranchId ? (int) $selectedBranchId : null);

        $query = Purchase::with([
            'supplier:id,name,phone,email',
            'branch:id,name',
            'creator:id,name',
            'items.product:id,name,sku,barcode,image,sell_price,track_serials',
            'items.serials.identifiers',
        ])
            ->where('business_id', $business->id);

        if ($selectedBranchId) {
            $query->where('branch_id', $selectedBranchId);
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'due') {
                $query->where('status', '!=', 'paid')
                    ->where('due_amount', '>', 0);
            } elseif ($status === 'draft') {
                $query->where('store_status', 'draft');
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('purchase_no', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('items.product', fn($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
                    ->orWhereHas('items.serials.identifiers', fn($idq) => $idq->where('identifier', 'like', "%{$search}%"));
            });
        }

        $totalPurchaseAmount = (clone $query)->sum('total');
        $totalDueAmount = (clone $query)->sum('due_amount');

        // Supplier debts summary & breakdown (matching /tenant/purchases)
        $debtQuery = Purchase::with(['supplier:id,name,phone,email', 'branch:id,name'])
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
            ->with('supplier:id,name,phone,email')
            ->groupBy('supplier_id')
            ->orderByDesc('total_due')
            ->get()
            ->map(function ($debt) use ($debtQuery) {
                $nextDuePurchase = (clone $debtQuery)
                    ->where('supplier_id', $debt->supplier_id)
                    ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('due_date')
                    ->orderBy('purchase_date')
                    ->first(['id', 'purchase_no', 'due_amount']);

                return [
                    'supplier_id'          => $debt->supplier_id,
                    'supplier_name'        => $debt->supplier?->name ?? 'Unknown Supplier',
                    'supplier_phone'       => $debt->supplier?->phone,
                    'purchases_count'      => (int) $debt->purchases_count,
                    'total_purchases'      => (float) $debt->total_purchases,
                    'total_paid'           => (float) $debt->total_paid,
                    'total_due'            => (float) $debt->total_due,
                    'oldest_due_date'      => $debt->oldest_due_date,
                    'overdue_count'        => (int) $debt->overdue_count,
                    'next_due_purchase_id' => $nextDuePurchase?->id,
                    'next_due_purchase_no' => $nextDuePurchase?->purchase_no,
                    'next_due_amount'      => (float) ($nextDuePurchase?->due_amount ?? 0),
                ];
            })
            ->values();

        $supplierDebtTotals = [
            'suppliers_count' => $supplierDebts->count(),
            'purchases_count' => (int) (clone $debtQuery)->count(),
            'total_due'       => (float) (clone $debtQuery)->sum('due_amount'),
            'overdue_count'   => (int) (clone $debtQuery)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
        ];

        /** @var \Illuminate\Pagination\LengthAwarePaginator $purchases */
        $purchases = $query->latest()->latest('id')->paginate($request->get('per_page', 15));

        $purchases->through(function ($purchase) {
            $totalQty     = $purchase->items->sum('quantity');
            $remainingQty = $purchase->items->sum('remaining_qty');

            if ($remainingQty <= 0) {
                $batchStockStatus = 'sold_out';
            } elseif ($remainingQty >= $totalQty) {
                $batchStockStatus = 'in_stock';
            } else {
                $batchStockStatus = 'partial_stock';
            }

            $remainingPercentage = $totalQty > 0
                ? round(($remainingQty / $totalQty) * 100, 2)
                : 0;

            $remainingValue = $purchase->items->sum(function ($item) {
                return $item->remaining_qty * ($item->effective_buy_price ?? $item->buy_price);
            });

            $expectedSellingTotal = $purchase->items->sum(function ($item) {
                return ($item->product?->sell_price ?? 0) * $item->quantity;
            });
            $expectedProfit = $expectedSellingTotal - (float) $purchase->total;

            return [
                'id'                   => $purchase->id,
                'purchase_no'          => $purchase->purchase_no,
                'purchase_date'        => $purchase->purchase_date,
                'due_date'             => $purchase->due_date,
                'subtotal'             => (float) $purchase->subtotal,
                'discount'             => (float) $purchase->discount,
                'tax'                  => (float) $purchase->tax,
                'total'                => (float) $purchase->total,
                'paid_amount'          => (float) $purchase->paid_amount,
                'due_amount'           => max(0, round((float) $purchase->total - (float) $purchase->paid_amount, 2)),
                'expected_profit'      => (float) $expectedProfit,
                'payment_status'       => $purchase->status,
                'status'               => $purchase->status,
                'note'                 => $purchase->note,

                'supplier'             => $purchase->supplier ? [
                    'id'    => $purchase->supplier->id,
                    'name'  => $purchase->supplier->name,
                    'phone' => $purchase->supplier->phone,
                    'email' => $purchase->supplier->email,
                ] : null,

                'branch'               => $purchase->branch ? [
                    'id'   => $purchase->branch->id,
                    'name' => $purchase->branch->name,
                ] : null,

                'creator'              => $purchase->creator ? [
                    'id'   => $purchase->creator->id,
                    'name' => $purchase->creator->name,
                ] : null,

                'items_count'          => $purchase->items->count(),
                'total_qty'            => (float) $totalQty,
                'remaining_qty'        => (float) $remainingQty,
                'batch_stock_status'   => $batchStockStatus,
                'remaining_percentage' => $remainingPercentage,
                'remaining_value'      => (float) $remainingValue,
                'product_images'       => $purchase->items->map(fn($item) => $item->product?->image)->filter()->unique()->values(),
                'items'                => $purchase->items,
                'store_status'         => $purchase->store_status,
                'created_at'           => $purchase->created_at,
                'updated_at'           => $purchase->updated_at,
            ];
        });

        $isEnterpriseFinance = app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user);
        $canPaySupplier = $this->canPaySupplier($user);

        return response()->json([
            'success' => true,
            'message' => 'Purchases fetched successfully.',
            'is_enterprise_finance' => $isEnterpriseFinance,
            'can_pay_supplier' => $canPaySupplier,
            'summary' => [
                'total_purchase_amount' => (float) $totalPurchaseAmount,
                'total_due_amount'      => (float) $totalDueAmount,
                'supplier_debt_totals'  => $supplierDebtTotals,
                'supplier_debts'        => $supplierDebts,
                'is_enterprise_finance' => $isEnterpriseFinance,
                'can_pay_supplier'      => $canPaySupplier,
            ],
            'data'    => $purchases,
        ]);
    }

    public function createData(Request $request)
    {
        $user = Auth::user();
        $business = $user->business;
        $branchId = $request->get('branch_id');

        $branches = $business->branches()
            ->where('status', 'active')
            ->get(['id', 'name']);

        $suppliers = Supplier::where('business_id', $business->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email']);

        $productsQuery = Product::where('business_id', $business->id)
            ->where('status', 'active');

        if ($branchId) {
            $productsQuery->where('branch_id', $branchId);
        }

        $products = $productsQuery->withSum('stocks', 'quantity')
            ->orderBy('name')
            ->get([
                'id',
                'branch_id',
                'category_id',
                'name',
                'sku',
                'barcode',
                'image',
                'buy_price',
                'sell_price',
                'stock_alert_level',
                'track_serials',
                'status',
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Purchase form data fetched successfully.',
            'data'    => [
                'branches'  => $branches,
                'suppliers' => $suppliers,
                'products'  => $products,
                'default_branch_id' => $branchId ?: ($user->branch_id ?: ($branches->first()->id ?? null)),
                'is_enterprise_finance' => app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user),
                'can_pay_supplier' => $this->canPaySupplier($user),
            ],
        ]);
    }

    public function store(Request $request)
    {
        // Older offline clients omitted store_status; pending orders must remain drafts.
        if (!$request->filled('store_status')) {
            $request->merge(['store_status' => $request->input('payment_status') === 'pending' ? 'draft' : 'active']);
        }
        $business = Auth::user()->business;

        abort_if(
            ! $business->branches()->where('id', $request->branch_id)->exists(),
            403,
            'Invalid branch selected.'
        );

        app(\App\Services\Tenant\Accounting\AccountingAccess::class)->authorizePurchaseDecision($request->user(), (string) $request->input('store_status', 'draft'));

        $validated = $request->validate([
            'branch_id'          => ['required', 'exists:branches,id'],
            'supplier_id'        => ['nullable', 'exists:suppliers,id'],
            'purchase_no'        => ['nullable', 'string', 'max:255'],
            'purchase_date'      => ['required', 'date'],
            'due_date'           => ['nullable', 'date'],
            'discount'           => ['nullable', 'numeric', 'min:0'],
            'tax'                => ['nullable', 'numeric', 'min:0'],
            'paid_amount'        => ['nullable', 'numeric', 'min:0'],
            'status'             => ['nullable', 'string', 'max:50'],
            'note'               => ['nullable', 'string'],
            'store_status'       => ['required', 'in:draft,active'],

            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'integer'],
            'items.*.quantity'   => ['required', 'numeric', 'gt:0'],
            'items.*.serial_entries' => ['nullable', 'string', 'max:2100000'],
            'items.*.buy_price'  => ['required', 'numeric', 'gte:0'],
        ]);

        try {
            $purchase = $this->purchaseService->create($validated);

            $purchase->load([
                'supplier:id,name,phone,email',
                'branch:id,name',
                'creator:id,name',
                'items.product:id,name,sku,barcode,image,sell_price,track_serials',
                'items.serials.identifiers',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Purchase created successfully.',
                'data'    => $purchase,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create purchase.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function show(Purchase $purchase)
    {
        $business = Auth::user()->business;

        abort_if($purchase->business_id !== $business->id, 403, 'Unauthorized access.');

        $this->purchaseService->reconcileBusinessPurchases($business->id, (int) $purchase->branch_id);
        $purchase->refresh();

        $purchase->load([
            'supplier',
            'branch',
            'items.product:id,name,sku,barcode,image,sell_price,category_id,track_serials',
            'items.product.category:id,name',
            'items.serials.identifiers',
            'creator',
            'payments',
            'stockMovements.product',
        ]);

        $totalQty     = $purchase->items->sum('quantity');
        $remainingQty = $purchase->items->sum('remaining_qty');

        if ($remainingQty <= 0) {
            $batchStockStatus = 'sold_out';
        } elseif ($remainingQty >= $totalQty) {
            $batchStockStatus = 'partial_stock';
        } else {
            $batchStockStatus = 'partial_stock';
        }
        if ($remainingQty >= $totalQty && $totalQty > 0) {
            $batchStockStatus = 'in_stock';
        }

        return response()->json([
            'success' => true,
            'message' => 'Purchase details fetched successfully.',
            'data'    => [
                'id'                 => $purchase->id,
                'purchase_no'        => $purchase->purchase_no,
                'purchase_date'      => $purchase->purchase_date,
                'due_date'           => $purchase->due_date,
                'subtotal'           => (float) $purchase->subtotal,
                'discount'           => (float) $purchase->discount,
                'tax'                => (float) $purchase->tax,
                'total'              => (float) $purchase->total,
                'paid_amount'        => (float) $purchase->paid_amount,
                'due_amount'         => max(0, round((float) $purchase->total - (float) $purchase->paid_amount, 2)),
                'payment_status'     => $purchase->status,
                'status'             => $purchase->status,
                'store_status'       => $purchase->store_status,
                'note'               => $purchase->note,

                'supplier'           => $purchase->supplier,
                'branch'             => $purchase->branch,
                'creator'            => $purchase->creator,
                'payments'           => $purchase->payments,
                'stock_movements'    => $purchase->stockMovements,
                'items'              => $purchase->items->map(function ($item) {
                    $serialLines = [];
                    $inStockSerialLines = [];
                    if ($item->relationLoaded('serials') && $item->serials->isNotEmpty()) {
                        foreach ($item->serials as $serial) {
                            $parts = [];
                            if ($serial->relationLoaded('identifiers') && $serial->identifiers->isNotEmpty()) {
                                foreach ($serial->identifiers as $id) {
                                    $parts[] = ($id->identifier_type ? strtoupper($id->identifier_type) . ': ' : '') . $id->identifier;
                                }
                            } else {
                                if (!empty($serial->imei)) {
                                    $parts[] = 'IMEI: ' . $serial->imei;
                                }
                                if (!empty($serial->serial_number) && $serial->serial_number !== $serial->imei) {
                                    $parts[] = 'SN: ' . $serial->serial_number;
                                }
                            }
                            if (!empty($parts)) {
                                $label = implode(' / ', $parts);
                                $serialLines[] = $label;
                                if (($serial->status ?? 'in_stock') === 'in_stock' && empty($serial->sale_item_id)) {
                                    $inStockSerialLines[] = $label;
                                }
                            }
                        }
                    } elseif (!empty($item->serial_entries)) {
                        $entries = app(\App\Services\StockFlowKP\SerialTrackingService::class)->entries($item->serial_entries);
                        $serialLines = array_map(fn ($identifiers) => implode(' / ', $identifiers), $entries);
                        $inStockSerialLines = (float) $item->remaining_qty > 0 ? $serialLines : [];
                    }

                    return [
                        'id'               => $item->id,
                        'product_id'       => $item->product_id,
                        'product_name'     => $item->product?->name ?? 'Unknown',
                        'product_image'    => $item->product?->image,
                        'track_serials'    => (bool) ($item->product?->track_serials ?? false),
                        'quantity'         => (float) $item->quantity,
                        'remaining_qty'    => (float) $item->remaining_qty,
                        'buy_price'        => (float) $item->buy_price,
                        'subtotal'         => (float) $item->subtotal,
                        'total'            => (float) $item->subtotal, // Adding total as well since Flutter uses item['total']
                        'serial_entries'   => $item->serial_entries,
                        'serials'          => $serialLines,
                        'in_stock_serials' => $inStockSerialLines,
                    ];
                }),

                'total_qty'          => (float) $totalQty,
                'remaining_qty'      => (float) $remainingQty,
                'batch_stock_status' => $batchStockStatus,
                'is_enterprise_finance' => app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(Auth::user()),
                'can_pay_supplier'   => $this->canPaySupplier(Auth::user()),
            ],
        ]);
    }

    public function update(Request $request, Purchase $purchase)
    {
        $business = Auth::user()->business;
        abort_if($purchase->business_id !== $business->id, 403, 'Unauthorized access.');

        if ($purchase->store_status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Only draft proposals can be edited.'
            ], 403);
        }

        app(\App\Services\Tenant\Accounting\AccountingAccess::class)->authorizePurchaseDecision($request->user(), (string) $request->input('store_status', 'draft'));

        $validated = $request->validate([
            'branch_id'          => ['required', 'exists:branches,id'],
            'supplier_id'        => ['nullable', 'exists:suppliers,id'],
            'purchase_no'        => ['nullable', 'string', 'max:255'],
            'purchase_date'      => ['required', 'date'],
            'due_date'           => ['nullable', 'date'],
            'discount'           => ['nullable', 'numeric', 'min:0'],
            'tax'                => ['nullable', 'numeric', 'min:0'],
            'paid_amount'        => ['nullable', 'numeric', 'min:0'],
            'status'             => ['nullable', 'string', 'max:50'],
            'note'               => ['nullable', 'string'],
            'store_status'       => ['required', 'in:draft,active'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'integer'],
            'items.*.quantity'   => ['required', 'numeric', 'gt:0'],
            'items.*.serial_entries' => ['nullable', 'string', 'max:2100000'],
            'items.*.buy_price'  => ['required', 'numeric', 'gte:0'],
        ]);

        try {
            $updatedPurchase = $this->purchaseService->update($purchase, $validated);

            $updatedPurchase->load([
                'supplier:id,name,phone,email',
                'branch:id,name',
                'creator:id,name',
                'items.product:id,name,sku,barcode,image,sell_price,track_serials',
                'items.serials.identifiers',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Purchase updated successfully.',
                'data'    => $updatedPurchase,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update purchase.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(Purchase $purchase, SaleService $saleService)
    {
        $user = Auth::user();
        $business = $user->business;

        abort_if($purchase->business_id !== $business->id, 403, 'Unauthorized access.');
        if ($user->branch_id && !$user->isBusinessOwner() && (int) $purchase->branch_id !== (int) $user->branch_id) {
            abort(403, 'Unauthorized access.');
        }

        try {
            $purchaseNo = $purchase->purchase_no ?: ('#' . $purchase->id);

            DB::transaction(function () use ($purchase, $business, $saleService) {
                $lockedPurchase = Purchase::with('items')
                    ->where('business_id', $business->id)
                    ->lockForUpdate()
                    ->findOrFail($purchase->id);

                $purchaseItemIds = $lockedPurchase->items->pluck('id')->all();

                if ($lockedPurchase->store_status === 'active' && !empty($purchaseItemIds)) {
                    $connectedSaleIds = SaleItemAllocation::query()
                        ->whereIn('purchase_item_id', $purchaseItemIds)
                        ->join('sale_items', 'sale_items.id', '=', 'sale_item_allocations.sale_item_id')
                        ->pluck('sale_items.sale_id')
                        ->unique()
                        ->values();

                    // Device sales can identify the sale even when legacy FIFO allocations are missing.
                    $serialSaleIds = ProductSerial::query()
                        ->whereIn('purchase_item_id', $purchaseItemIds)
                        ->join('sale_items', 'sale_items.id', '=', 'product_serials.sale_item_id')
                        ->pluck('sale_items.sale_id');
                    $connectedSaleIds = $connectedSaleIds->merge($serialSaleIds)->unique();

                    foreach ($connectedSaleIds as $saleId) {
                        $sale = Sale::where('business_id', $business->id)->find($saleId);
                        if ($sale) {
                            $saleService->delete($sale);
                        }
                    }

                    $soldSerialExists = ProductSerial::whereIn('purchase_item_id', $purchaseItemIds)
                        ->whereNotNull('sale_item_id')
                        ->whereNotIn('status', ['in_stock'])
                        ->exists();

                    if ($soldSerialExists) {
                        throw new \RuntimeException('This purchase cannot be deleted because one or more serialized devices from it have already been sold.');
                    }

                    $lockedPurchase->load('items');

                    $otherBatchMovements = StockMovementAllocation::with('stockMovement')
                        ->whereIn('purchase_item_id', $purchaseItemIds)
                        ->get()
                        ->filter(fn($allocation) => $allocation->stockMovement && !in_array($allocation->stockMovement->reference_type, ['sale', Sale::class], true));

                    foreach ($otherBatchMovements as $allocation) {
                        $movement = $allocation->stockMovement;
                        $stock = ProductStock::where('business_id', $business->id)
                            ->where('branch_id', $movement->branch_id)
                            ->where('product_id', $movement->product_id)
                            ->lockForUpdate()
                            ->first();

                        if ($stock) {
                            $stock->quantity = (float) $stock->quantity + (float) $allocation->quantity;
                            $stock->save();
                        }

                        $allocation->delete();
                        if ($movement && !$movement->allocations()->exists()) {
                            $movement->delete();
                        }
                    }

                    foreach ($lockedPurchase->items as $item) {
                        $stock = ProductStock::where('business_id', $business->id)
                            ->where('branch_id', $lockedPurchase->branch_id)
                            ->where('product_id', $item->product_id)
                            ->lockForUpdate()
                            ->first();

                        if ($stock) {
                            $stock->quantity = max(0, (float) $stock->quantity - (float) $item->quantity);
                            $stock->save();
                        }
                    }
                }

                if (!empty($purchaseItemIds)) {
                    ProductSerial::whereIn('purchase_item_id', $purchaseItemIds)
                        ->whereNull('sale_item_id')
                        ->delete();
                }

                StockMovement::where('business_id', $business->id)
                    ->whereIn('reference_type', ['purchase', Purchase::class])
                    ->where('reference_id', $lockedPurchase->id)
                    ->delete();

                $lockedPurchase->payments()->delete();
                $lockedPurchase->items()->delete();
                $lockedPurchase->delete();
            });

            return response()->json([
                'success' => true,
                'message' => "Purchase {$purchaseNo} deleted successfully.",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Failed to delete purchase.',
            ], 422);
        }
    }

    public function activate(Purchase $purchase)
    {
        app(\App\Services\Tenant\Accounting\AccountingAccess::class)->authorizePurchaseDecision(Auth::user(), 'active');
        $business = Auth::user()->business;
        abort_if($purchase->business_id !== $business->id, 403, 'Unauthorized access.');

        abort_unless(Auth::user()->isBusinessOwner() || in_array((int) $purchase->branch_id, Auth::user()->assignedBranchIds(), true), 403);

        if ($purchase->store_status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'This purchase is already active.'
            ], 400);
        }

        try {
            $this->purchaseService->activatePurchase($purchase);
            
            $purchase->update(['store_status' => 'active']);

            return response()->json([
                'success' => true,
                'message' => 'Purchase activated successfully and added to stock.',
                'data'    => $purchase->fresh(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to activate purchase.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function addPayment(Request $request, Purchase $purchase)
    {
        $user = Auth::user();
        $business = $user->business;
        abort_if($purchase->business_id !== $business->id, 403, 'Unauthorized access.');
        abort_unless(
            $user->isBusinessOwner() || in_array((int) $purchase->branch_id, $user->assignedBranchIds(), true),
            403,
            'Unauthorized branch access.'
        );

        if (!$this->canPaySupplier($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to record supplier payments.',
            ], 403);
        }

        if ($purchase->store_status === 'draft' && app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user)) {
            app(\App\Services\Tenant\Accounting\AccountingAccess::class)->authorizePurchaseDecision($user, 'active');
        }

        $validated = $request->validate([
            'amount'            => ['required', 'numeric', 'gt:0'],
            'method'            => ['nullable', 'string', 'max:50'],
            'credit_account_id' => ['nullable', 'integer'],
            'debit_account_id'  => ['nullable', 'integer'],
            'paid_at'           => ['required', 'date'],
            'reference'         => ['nullable', 'string', 'max:255'],
            'note'              => ['nullable', 'string'],
        ]);

        try {
            $isEnterprise = app(\App\Services\Tenant\Accounting\PurchaseJournalService::class)->enabled($user);

            if ($isEnterprise) {
                app(\App\Services\Tenant\Accounting\ChartOfAccountsService::class)->initialize((int) $business->id);

                $rawMethod = strtolower(trim((string) ($validated['method'] ?? 'cash')));
                if (in_array($rawMethod, ['cheque', 'bank_transfer'], true)) {
                    $rawMethod = 'bank';
                } elseif ($rawMethod === 'mobile') {
                    $rawMethod = 'mobile_money';
                } elseif ($rawMethod === '') {
                    $rawMethod = 'cash';
                }
                $validated['method'] = $rawMethod;

                if (!empty($validated['credit_account_id'])) {
                    $validated = array_merge(
                        $validated,
                        app(\App\Services\Tenant\Accounting\BranchFundingService::class)->sourceForPurchase(
                            $user,
                            $purchase,
                            (int) $validated['credit_account_id']
                        )
                    );
                } else {
                    $channel = app(\App\Services\Tenant\Accounting\AccountingMappingService::class)->classifyPaymentMethod($rawMethod);
                    $mapped = app(\App\Services\Tenant\Accounting\AccountingMappingService::class)->resolveMappedAccounts(
                        (int) $business->id,
                        (int) $purchase->branch_id
                    );
                    $mappedAccount = $mapped['payment_' . $channel] ?? null;
                    if ($mappedAccount) {
                        $available = app(\App\Services\Tenant\Accounting\BranchFundingService::class)
                            ->availablePurchaseAccounts($user)
                            ->first(fn ($acc) => (int) $acc->id === (int) $mappedAccount->id
                                && in_array((int) $purchase->branch_id, $acc->allowed_branch_ids ?? [], true));
                        if ($available) {
                            $validated = array_merge(
                                $validated,
                                app(\App\Services\Tenant\Accounting\BranchFundingService::class)->sourceForPurchase(
                                    $user,
                                    $purchase,
                                    (int) $available->id
                                )
                            );
                        }
                    }
                }

                if ($purchase->store_status === 'draft') {
                    $purchase->update([
                        'paid_amount' => 0,
                        'due_amount'  => $purchase->total,
                        'status'      => 'unpaid',
                    ]);
                    $purchase = $this->purchaseService->activatePurchase($purchase, $validated['method']);
                }
            } else {
                $validated['method'] = !empty($validated['method']) ? $validated['method'] : 'cash';
            }

            $payment = $this->purchaseService->recordPayment($purchase, $validated);

            $purchase->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Payment recorded successfully.',
                'data'    => [
                    'purchase_id'    => $purchase->id,
                    'payment_id'     => $payment->id,
                    'paid_amount'    => (float) $purchase->paid_amount,
                    'due_amount'     => (float) $purchase->due_amount,
                    'payment_status' => $purchase->status,
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Failed to record payment.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function inventoryHistory(Request $request)
    {
        $business = Auth::user()->business;

        $query = PurchaseItem::with(['purchase.supplier', 'product:id,name,sku,barcode,image', 'branch'])
            ->where('business_id', $business->id);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $status = $request->get('status', 'in_stock');
        if ($status === 'in_stock') {
            $query->where('remaining_qty', '>', 0);
        } elseif ($status === 'sold_out') {
            $query->where('remaining_qty', '<=', 0);
        }

        $statsBaseQuery = PurchaseItem::where('business_id', $business->id);

        if ($request->filled('branch_id')) {
            $statsBaseQuery->where('branch_id', $request->branch_id);
        }

        $batches = $query->latest()->paginate($request->get('per_page', 25));

        $stats = [
            'total_batches'  => (clone $statsBaseQuery)->count(),
            'in_stock_value' => (clone $statsBaseQuery)
                ->where('remaining_qty', '>', 0)
                ->get()
                ->sum(fn($item) => $item->remaining_qty * $item->buy_price),
            'sold_out_count' => (clone $statsBaseQuery)
                ->where('remaining_qty', '<=', 0)
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Purchase inventory history fetched successfully.',
            'stats'   => [
                'total_batches'  => (int) $stats['total_batches'],
                'in_stock_value' => (float) $stats['in_stock_value'],
                'sold_out_count' => (int) $stats['sold_out_count'],
            ],
            'data'    => $batches,
        ]);
    }
}
