<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Services\StockFlowKP\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PurchaseController extends Controller
{
    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    public function index(Request $request)
    {
        $business = Auth::user()->business;

        $query = Purchase::with([
            'supplier:id,name,phone,email',
            'branch:id,name',
            'creator:id,name',
            'items.product:id,name,sku,barcode,image',
        ])
            ->where('business_id', $business->id);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('purchase_no', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }

        $totalPurchaseAmount = (clone $query)->sum('total');

        /** @var \Illuminate\Pagination\LengthAwarePaginator $purchases */
        $purchases = $query->latest()->paginate($request->get('per_page', 15));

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
                return $item->remaining_qty * $item->buy_price;
            });

            return [
                'id'                   => $purchase->id,
                'purchase_no'          => $purchase->purchase_no,
                'purchase_date'        => $purchase->purchase_date,
                'subtotal'             => (float) $purchase->subtotal,
                'discount'             => (float) $purchase->discount,
                'tax'                  => (float) $purchase->tax,
                'total'                => (float) $purchase->total,
                'paid_amount'          => (float) $purchase->paid_amount,
                'due_amount'           => (float) $purchase->due_amount,
                'payment_status'       => $purchase->payment_status,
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
                'created_at'           => $purchase->created_at,
                'updated_at'           => $purchase->updated_at,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Purchases fetched successfully.',
            'summary' => [
                'total_purchase_amount' => (float) $totalPurchaseAmount,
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
            ],
        ]);
    }

    public function store(Request $request)
    {
        $business = Auth::user()->business;

        abort_if(
            ! $business->branches()->where('id', $request->branch_id)->exists(),
            403,
            'Invalid branch selected.'
        );

        $validated = $request->validate([
            'branch_id'          => ['required', 'exists:branches,id'],
            'supplier_id'        => ['nullable', 'exists:suppliers,id'],
            'purchase_no'        => ['nullable', 'string', 'max:255'],
            'purchase_date'      => ['required', 'date'],
            'discount'           => ['nullable', 'numeric', 'min:0'],
            'tax'                => ['nullable', 'numeric', 'min:0'],
            'paid_amount'        => ['nullable', 'numeric', 'min:0'],
            'status'             => ['nullable', 'string', 'max:50'],
            'note'               => ['nullable', 'string'],

            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity'   => ['required', 'numeric', 'gt:0'],
            'items.*.buy_price'  => ['required', 'numeric', 'gte:0'],
        ]);

        try {
            $purchase = $this->purchaseService->create($validated);

            $purchase->load([
                'supplier:id,name,phone,email',
                'branch:id,name',
                'creator:id,name',
                'items.product:id,name,sku,barcode,image',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Purchase created successfully.',
                'data'    => $purchase,
            ], 201);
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

        $purchase->load([
            'supplier',
            'branch',
            'items.product:id,name,sku,barcode,image',
            'creator',
            'payments',
            'stockMovements.product',
        ]);

        $totalQty     = $purchase->items->sum('quantity');
        $remainingQty = $purchase->items->sum('remaining_qty');

        if ($remainingQty <= 0) {
            $batchStockStatus = 'sold_out';
        } elseif ($remainingQty >= $totalQty) {
            $batchStockStatus = 'in_stock';
        } else {
            $batchStockStatus = 'partial_stock';
        }

        return response()->json([
            'success' => true,
            'message' => 'Purchase details fetched successfully.',
            'data'    => [
                'id'                 => $purchase->id,
                'purchase_no'        => $purchase->purchase_no,
                'purchase_date'      => $purchase->purchase_date,
                'subtotal'           => (float) $purchase->subtotal,
                'discount'           => (float) $purchase->discount,
                'tax'                => (float) $purchase->tax,
                'total'              => (float) $purchase->total,
                'paid_amount'        => (float) $purchase->paid_amount,
                'due_amount'         => (float) $purchase->due_amount,
                'payment_status'     => $purchase->payment_status,
                'status'             => $purchase->status,
                'note'               => $purchase->note,

                'supplier'           => $purchase->supplier,
                'branch'             => $purchase->branch,
                'creator'            => $purchase->creator,
                'payments'           => $purchase->payments,
                'stock_movements'    => $purchase->stockMovements,
                'items'              => $purchase->items->map(function ($item) {
                    return [
                        'id'            => $item->id,
                        'product_id'    => $item->product_id,
                        'product_name'  => $item->product?->name ?? 'Unknown',
                        'product_image' => $item->product?->image,
                        'quantity'      => (float) $item->quantity,
                        'remaining_qty' => (float) $item->remaining_qty,
                        'buy_price'     => (float) $item->buy_price,
                        'subtotal'      => (float) $item->subtotal,
                        'total'         => (float) $item->subtotal, // Adding total as well since Flutter uses item['total']
                    ];
                }),

                'total_qty'          => (float) $totalQty,
                'remaining_qty'      => (float) $remainingQty,
                'batch_stock_status' => $batchStockStatus,
            ],
        ]);
    }

    public function addPayment(Request $request, Purchase $purchase)
    {
        $business = Auth::user()->business;
        abort_if($purchase->business_id !== $business->id, 403, 'Unauthorized access.');

        $validated = $request->validate([
            'amount'    => ['required', 'numeric', 'gt:0'],
            'method'    => ['required', 'string', 'max:50'],
            'paid_at'   => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note'      => ['nullable', 'string'],
        ]);

        try {
            $this->purchaseService->recordPayment($purchase, $validated);

            $purchase->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Payment recorded successfully.',
                'data'    => [
                    'purchase_id'    => $purchase->id,
                    'paid_amount'    => (float) $purchase->paid_amount,
                    'due_amount'     => (float) $purchase->due_amount,
                    'payment_status' => $purchase->payment_status,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to record payment.',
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
