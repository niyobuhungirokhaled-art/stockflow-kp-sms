<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockFlowKP\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function index(Request $request)
    {
        $business = auth()->user()->business;
        $branchId = $request->get('branch_id');
        $categoryId = $request->get('category_id');
        $search = $request->get('search');

        $branches = $business->branches()->where('status', 'active')->get();

        if (!$branchId && $branches->count() === 1) {
            $branchId = $branches->first()->id;
        }

        if (!$branchId && $branches->count() > 1) {
            return view('tenant.inventory.select_branch', [
                'branches' => $branches,
                'target_route' => 'tenant.inventory.index',
                'title' => 'Select Branch',
                'subtitle' => 'Choose a branch to manage inventory.',
                'button_label' => 'Manage Inventory',
            ]);
        }



        // 1. Stock subquery (sum of all batches/adjustments)
        $stockSubQuery = DB::table('product_stocks')
            ->select('product_id', DB::raw('SUM(quantity) as available_stock'))
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->groupBy('product_id');

        // 2. Weighted Average Cost (WAC) subquery based on remaining purchase batches
        // Formula: SUM(remaining_qty * buy_price) / SUM(remaining_qty)
        $wacSubQuery = DB::table('purchase_items')
            ->select(
                'product_id',
                DB::raw('SUM(remaining_qty * buy_price) / NULLIF(SUM(remaining_qty), 0) as wac_price')
            )
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('remaining_qty', '>', 0)
            ->groupBy('product_id');

        // 3. Main Products Query
        $productsQuery = Product::with(['category', 'unit', 'descriptions' => function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)->orWhereNull('branch_id');
        }])
            ->leftJoinSub($stockSubQuery, 'ps', 'products.id', '=', 'ps.product_id')
            ->leftJoinSub($wacSubQuery, 'wac', 'products.id', '=', 'wac.product_id')
            ->where('products.business_id', $business->id)
            ->where('products.branch_id', $branchId);

        if ($categoryId) {
            $productsQuery->where('products.category_id', $categoryId);
        }

        if ($search) {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.sku', 'like', "%{$search}%")
                    ->orWhere('products.barcode', 'like', "%{$search}%");
            });
        }

        $products = $productsQuery
            ->select([
                'products.*',
                DB::raw('COALESCE(ps.available_stock, 0) as available_stock'),
                // Fallback to product.buy_price if no purchase records exist
                DB::raw('COALESCE(wac.wac_price, products.buy_price) as average_buy_price'),
                DB::raw('products.sell_price as current_sell_price'),
            ])
            ->orderBy('products.name')
            ->paginate(15)
            ->appends($request->query());

        // 4. Summary Statistics
        $totalItems = (clone $productsQuery)->count('products.id');

        $lowStockCount = (clone $productsQuery)
            ->whereRaw('COALESCE(ps.available_stock, 0) <= products.stock_alert_level')
            ->count('products.id');

        // Global Valuation (matches the sum of all remaining purchase items)
        $totalValue = DB::table('purchase_items')
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('remaining_qty', '>', 0)
            ->sum(DB::raw('remaining_qty * buy_price'));

        $totalStockQty = DB::table('product_stocks')
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->sum('quantity');

        $categories = Category::where('business_id', $business->id)->get();

        $hasExternalOrderPermission = $business->hasPermission('manage_external_orders');

        return view('tenant.inventory.index', [
            'products' => $products,
            'branches' => $branches,
            'categories' => $categories,
            'totalItems' => $totalItems,
            'lowStockCount' => $lowStockCount,
            'totalValue' => $totalValue,
            'totalStockQty' => $totalStockQty,
            'selectedBranch' => $branchId,
            'selectedCategory' => $categoryId,
            'hasExternalOrderPermission' => $hasExternalOrderPermission,
        ]);
    }

    public function history(Request $request, Product $product)
    {
        $business = auth()->user()->business;
        $branchId = $request->get('branch_id');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $type = $request->get('type');

        $query = $product->stockMovements()
            ->with(['branch', 'creator', 'reference']);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        if ($type) {
            if ($type === 'in') {
                $query->whereIn('type', ['purchase', 'adjustment_add', 'opening_stock', 'return_in', 'add']);
            } elseif ($type === 'out') {
                $query->whereIn('type', ['sale', 'adjustment_reduce', 'waste', 'return_out', 'reduce', 'out']);
            } else {
                $query->where('type', $type);
            }
        }

        $movements = $query->latest()->paginate(20)->appends($request->query());

        $batches = $product->purchaseItems()
            ->where('remaining_qty', '>', 0)
            ->with(['purchase.creator', 'branch'])
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->orderBy('id', 'asc')
            ->get();

        return view('tenant.inventory.history', compact(
            'product',
            'movements',
            'batches',
            'branchId',
            'startDate',
            'endDate',
            'type'
        ));
    }

    public function adjust(Request $request, Product $product)
    {
        $business = auth()->user()->business;


        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'type' => ['required', 'in:add,reduce'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            if ($validated['type'] === 'add') {
                $this->stockService->addStock(
                    product: $product,
                    quantity: $validated['quantity'],
                    type: 'adjustment_add',
                    note: $validated['note'],
                    branchId: $validated['branch_id']
                );
            } else {
                $this->stockService->reduceStock(
                    product: $product,
                    quantity: $validated['quantity'],
                    type: 'adjustment_reduce',
                    note: $validated['note'],
                    branchId: $validated['branch_id']
                );
            }

            return redirect()->back()->with('success', 'Stock adjusted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function editDescription(Product $product)
    {
        $business = auth()->user()->business;


        // Gate check
        if (!$business->hasPermission('manage_external_orders')) {
            abort(403, 'Unauthorized. External order permission required.');
        }

        $branchId = request('branch_id');
        $description = $product->descriptions()
            ->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                    ->orWhereNull('branch_id');
            })
            ->first();

        return view('tenant.inventory.edit_description', compact('product', 'description', 'branchId'));
    }

    public function updateDescription(Request $request, Product $product)
    {
        $business = auth()->user()->business;


        // Gate check
        if (!$business->hasPermission('manage_external_orders')) {
            return response()->json(['message' => 'Unauthorized. External order permission required.'], 403);
        }

        $request->merge([
            'is_online_visible' => $request->has('is_online_visible') ? 1 : 0,
        ]);

        $validated = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'title' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'full_description' => ['nullable', 'string'],
            'is_online_visible' => ['boolean'],
            'seo_keywords' => ['nullable', 'string', 'max:255'],
        ]);

        $description = $product->descriptions()->updateOrCreate(
            [
                'branch_id' => $validated['branch_id'],
                'business_id' => $business->id,
            ],
            [
                'title' => $validated['title'],
                'short_description' => $validated['short_description'],
                'full_description' => $validated['full_description'],
                'is_online_visible' => $validated['is_online_visible'],
                'seo_keywords' => $validated['seo_keywords'],
                'created_by' => auth()->id(),
            ]
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Product description updated successfully.',
                'data' => $description
            ]);
        }

        return redirect()->route('tenant.inventory.index', ['branch_id' => $validated['branch_id']])
            ->with('success', 'Product description updated successfully.');
    }
}
