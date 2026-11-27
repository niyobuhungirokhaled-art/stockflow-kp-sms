<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\StockFlowKP\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class PurchaseController extends Controller
{
    public function __construct(
        protected PurchaseService $purchaseService
    ) {}

    public function index()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $branches = $business->branches()->where('status', 'active')->get();

        $query = Purchase::with(['supplier', 'branch', 'creator', 'items.product'])
            ->where('business_id', $business->id);

        if (!$user->isBusinessOwner()) {
            $query->where('branch_id', $user->branch_id);
        } elseif (request()->filled('branch_id')) {
            $query->where('branch_id', request('branch_id'));
        }

        $totalPurchaseAmount = (clone $query)->sum('total');
        $purchases = $query->latest()->paginate(15);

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
                return $item->remaining_qty * $item->buy_price;
            });
        });

        // If no purchases exist yet and there is only one branch, navigate directly to create
        if ($purchases->isEmpty() && $branches->count() === 1 && !request()->has('branch_id')) {
            return redirect()->route('tenant.purchases.create');
        }

        return view('tenant.purchases.index', compact('purchases', 'branches', 'totalPurchaseAmount'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $branchId = $request->get('branch_id');

        $branches = $business->branches()->where('status', 'active')->get();

        if (!$user->isBusinessOwner()) {
            $branchId = $user->branch_id;
        } elseif (!$branchId && $branches->count() === 1) {
            $branchId = $branches->first()->id;
        }

        if (!$branchId && $branches->count() > 1) {
            return view('tenant.inventory.select_branch', [
                'branches' => $branches,
                'target_route' => 'tenant.purchases.create',
                'title' => 'Select Branch for Purchase',
                'subtitle' => 'Please select a branch where products will be received.',
                'button_label' => 'Select Branch'
            ]);
        }

        if (!$branchId) {
            return redirect()
                ->route('tenant.purchases.index')
                ->with('error', 'No active branches found. Please create a branch first.');
        }

        if (!$branches->contains('id', (int) $branchId)) {
            abort(403, 'Invalid branch selected.');
        }

        $suppliers = Supplier::where('business_id', $business->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $products = Product::where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('tenant.purchases.create', compact(
            'suppliers',
            'products',
            'branchId'
        ));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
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

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.buy_price' => ['required', 'numeric', 'gte:0'],
        ]);

        $purchase = $this->purchaseService->create($validated);

        return redirect()
            ->route('tenant.purchases.show', $purchase->id)
            ->with('success', 'Purchase created successfully.');
    }

    public function quickStock(Request $request)
    {
        $user = Auth::user();
        // Sellers need either manage_purchases or create_purchases for quick stock
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases') && !$user->hasPermission('create_purchases')) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'buy_price' => ['required', 'numeric', 'min:0'],
            'branch_id' => ['required', 'exists:branches,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'payment_status' => ['required', 'in:unpaid,paid'],
        ]);

        $total = $validated['quantity'] * $validated['buy_price'];
        $paid = $validated['payment_status'] === 'paid' ? $total : 0;

        $data = [
            'branch_id' => $validated['branch_id'],
            'supplier_id' => $validated['supplier_id'],
            'purchase_date' => now()->toDateString(),
            'paid_amount' => $paid,
            'status' => $validated['payment_status'] === 'paid' ? 'paid' : 'unpaid',
            'note' => 'Quick POS Restock',
            'items' => [
                [
                    'product_id' => $validated['product_id'],
                    'quantity' => $validated['quantity'],
                    'buy_price' => $validated['buy_price']
                ]
            ]
        ];

        try {
            $purchase = $this->purchaseService->create($data);
            $product = Product::with('stocks')->findOrFail($validated['product_id']);
            $newStock = $product->stocks->where('branch_id', $validated['branch_id'])->first()->quantity ?? 0;

            return response()->json([
                'success' => true,
                'message' => 'Stock updated successfully',
                'new_stock' => $newStock,
                'product_id' => $product->id
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    public function show(Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;

        abort_if($purchase->business_id !== $business->id, 403);

        $purchase->load([
            'supplier',
            'branch',
            'items.product',
            'creator',
            'payments',
            'stockMovements.product',
        ]);

        return view('tenant.purchases.show', compact('purchase'));
    }

    public function pdf(Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        abort_if($purchase->business_id !== $business->id, 403);

        $purchase->load(['supplier', 'branch', 'items.product', 'creator']);

        $pdf = Pdf::loadView('tenant.purchases.pdf', compact('purchase'));

        return $pdf->download("purchase-{$purchase->purchase_no}.pdf");
    }
    public function addPayment(Request $request, Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        abort_if($purchase->business_id !== $business->id, 403);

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
                ->back()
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
                return $item->remaining_qty * $item->buy_price;
            }),
            'sold_out_count' => (clone $query)->where('remaining_qty', '<=', 0)->count(),
        ];

        return view('tenant.purchases.inventory_history', compact('batches', 'branches', 'stats'));
    }
}
