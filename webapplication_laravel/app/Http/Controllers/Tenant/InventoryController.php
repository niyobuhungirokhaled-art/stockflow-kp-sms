<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\StockFlowKP\StockService;
use App\Services\Tenant\Reports\InventoryValueService;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class InventoryController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

   public function index(Request $request)
{
    $business = auth()->user()->business;
    $branchId = $request->get('branch_id') ?: session('branch_id');
    $categoryId = $request->get('category_id');
    $search = $request->get('search');
    $stockStatus = $request->get('stock_status');

    $branches = $business->branches()->where('status', 'active')->get();

    if ($branchId && !$branches->contains('id', (int) $branchId)) {
        $branchId = null;
    }

    if (!$branchId) {
        $branchId = auth()->user()->branch_id ?? ($branches->where('is_main', true)->first()->id ?? ($branches->first()->id ?? null));
    }

    $currentBranch = $branches->firstWhere('id', (int) $branchId);

    if ($currentBranch) {
        session()->put('branch_id', $currentBranch->id);
        session()->put('branch_name', $currentBranch->name);
    }

    // 1. Stock subquery (sum of all batches/adjustments)
    $stockSubQuery = DB::table('product_stocks')
        ->select(
            'product_id',
            DB::raw('SUM(quantity) as available_stock'),
            DB::raw('MAX(CASE WHEN is_stock_correct = 1 THEN 1 ELSE 0 END) as is_stock_correct'),
            DB::raw('MAX(stock_checked_at) as stock_checked_at')
        )
        ->where('business_id', $business->id)
        ->where('branch_id', $branchId)
        ->groupBy('product_id');

    // 2. Weighted Average Cost (WAC) subquery based on remaining purchase batches
    $wacSubQuery = DB::table('purchase_items')
        ->select(
            'product_id',
            DB::raw('SUM(remaining_qty * COALESCE(stock_buy_price, buy_price)) / NULLIF(SUM(remaining_qty), 0) as wac_price')
        )
        ->where('business_id', $business->id)
        ->where('branch_id', $branchId)
        ->where('remaining_qty', '>', 0)
        ->groupBy('product_id');

    $activeBatchPriceSubQuery = InventoryValueService::activeBatchPrice($business->id, (int) $branchId);

    // 3. Main Products Query
    $productsQuery = Product::with(['category', 'unit', 'activeRecipe', 'descriptions' => function ($q) use ($branchId) {
        $q->where('branch_id', $branchId)->orWhereNull('branch_id');
    }])
        ->leftJoinSub($stockSubQuery, 'ps', 'products.id', '=', 'ps.product_id')
        ->leftJoinSub($wacSubQuery, 'wac', 'products.id', '=', 'wac.product_id')
        ->where('products.business_id', $business->id)
        ->where('products.status', 'active')
        ->where('products.product_type', '!=', 'ingredient') // Filter out ingredient products
        ->where(function ($q) use ($branchId) {
            $q->where('products.branch_id', $branchId)
                ->orWhereExists(function ($sub) use ($branchId) {
                    $sub->select(DB::raw(1))
                        ->from('product_stocks')
                        ->whereColumn('product_stocks.product_id', 'products.id')
                        ->where('product_stocks.branch_id', $branchId)
                        ->where('product_stocks.quantity', '>', 0);
                });
        });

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

    // 4. Summary Statistics
    $totalItems = (clone $productsQuery)->count('products.id');

    $lowStockCount = (clone $productsQuery)
        ->whereRaw('COALESCE(ps.available_stock, 0) <= products.stock_alert_level')
        ->count('products.id');

    // Value remaining FIFO layers at their own batch costs.
    $totalValue = InventoryValueService::total($productsQuery, $activeBatchPriceSubQuery);

    // Global Stock Quantity for non-ingredient products in this branch
    $totalStockQty = (clone $productsQuery)
        ->sum(DB::raw('COALESCE(ps.available_stock, 0)'));

    if ($stockStatus === 'low_stock') {
        $productsQuery->whereRaw('COALESCE(ps.available_stock, 0) <= products.stock_alert_level');
    }

    $products = $productsQuery
        ->select([
            'products.*',
            DB::raw('COALESCE(ps.available_stock, 0) as available_stock'),
            DB::raw('COALESCE(ps.is_stock_correct, 0) as is_stock_correct'),
            DB::raw('ps.stock_checked_at as stock_checked_at'),
            DB::raw('COALESCE(wac.wac_price, products.buy_price) as average_buy_price'),
            DB::raw('products.sell_price as current_sell_price'),
        ])
        ->addSelect([
            'active_batch_buy_price' => $activeBatchPriceSubQuery,
        ])
        ->orderBy('products.id')
        ->paginate(15)
        ->appends($request->query());

    $categories = Category::where('business_id', $business->id)->get();

    $hasExternalOrderPermission = $business->hasPermission('manage_external_orders');

    $incorrectProductsCount = $branchId
        ? (new \App\Exports\Tenant\ProductStockTemplateExport($business->id, (int) $branchId, incorrectOnly: true))
            ->query()->count('products.id')
        : 0;

    return view('tenant.inventory.index', [
        'products' => $products,
        'branches' => $branches,
        'categories' => $categories,
        'totalItems' => $totalItems,
        'lowStockCount' => $lowStockCount,
        'totalValue' => $totalValue,
        'totalStockQty' => $totalStockQty,
        'selectedBranch' => $branchId,
        'currentBranch' => $currentBranch,
        'selectedCategory' => $categoryId,
        'stockStatus' => $stockStatus,
        'hasExternalOrderPermission' => $hasExternalOrderPermission,
        'incorrectProductsCount' => $incorrectProductsCount,
    ]);
}

    public function history(Request $request, Product $product)
    {
        $product->loadMissing(['unit', 'purchaseUnit', 'category']);
        $business = auth()->user()->business;
        $branches = $business->branches()->where('status', 'active')->get();
        $branchId = $request->get('branch_id') ?: session('active_branch_id') ?: auth()->user()->branch_id ?: $product->branch_id ?: $branches->first()?->id;
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $type = $request->get('type');

        $stockIntegrity = $branchId
            ? app(\App\Services\StockFlowKP\StockIntegrityService::class)->inspect($business->id, $product->id, (int) $branchId)
            : null;

        $query = $product->stockMovements()
            ->with([
                'branch',
                'creator',
                'allocations.purchaseItem.purchase.supplier',
                'allocations.purchaseItem.purchase.creator',
                'reference' => function (MorphTo $morphTo) use ($product) {
                    $morphTo->morphWith([
                        Sale::class => [
                            'creator',
                            'customer',
                            'items' => fn ($q) => $q->where('product_id', $product->id)
                                ->with(['allocations.purchaseItem.purchase.supplier', 'allocations.purchaseItem.purchase.creator']),
                        ],
                        Purchase::class => [
                            'supplier',
                            'creator',
                            'items' => fn ($q) => $q->where('product_id', $product->id),
                        ],
                        SaleReturn::class => [
                            'sale.creator',
                            'returnedBy',
                            'items.purchaseItem.purchase.supplier',
                        ],
                    ]);
                },
            ]);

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
                $query->whereIn('type', ['purchase', 'adjustment_add', 'opening_stock', 'return_in', 'sale_return', 'add', 'transfer_in', 'transfer_cancel']);
            } elseif ($type === 'out') {
                $query->whereIn('type', ['sale', 'internal_use', 'adjustment_reduce', 'waste', 'return_out', 'reduce', 'out', 'transfer_out']);
            } else {
                $query->where('type', $type);
            }
        }

        $batches = $product->purchaseItems()
            ->inInventory()
            ->with(['purchase.creator', 'purchase.supplier', 'branch'])
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->latest('id')
            ->get();

        // Build Supply Contributors breakdown (Suppliers & Staff who supplied batches of this product)
        $filteredBatches = $batches->filter(function (PurchaseItem $batch) use ($startDate, $endDate) {
            if (!$startDate && !$endDate) {
                return true;
            }
            $date = $batch->purchase?->purchase_date ?? $batch->created_at;
            if (!$date) {
                return true;
            }
            $dateStr = \Illuminate\Support\Carbon::parse($date)->toDateString();
            if ($startDate && $dateStr < $startDate) {
                return false;
            }
            if ($endDate && $dateStr > $endDate) {
                return false;
            }
            return true;
        });

        $contributorMap = [];
        $totalSuppliedQty = 0.0;
        $totalRemainingBatchQty = 0.0;
        $totalSuppliedCost = 0.0;

        foreach ($filteredBatches as $batch) {
            $purchase = $batch->purchase;
            $supplier = $purchase?->supplier;
            $creator = $purchase?->creator;
            $qty = (float) $batch->quantity;
            $remaining = (float) $batch->remaining_qty;
            $soldFromBatch = max(0.0, $qty - $remaining);
            $effectiveBuyPrice = (float) ($batch->stock_buy_price ?? $batch->buy_price);
            $invoiceBuyPrice = (float) $batch->buy_price;
            $batchCost = $qty * $effectiveBuyPrice;

            $totalSuppliedQty += $qty;
            $totalRemainingBatchQty += $remaining;
            $totalSuppliedCost += $batchCost;

            if ($supplier) {
                $key = 'supplier_' . $supplier->id;
                $name = $supplier->name;
                $contributorType = 'Supplier';
                $subtext = $supplier->phone ?: ($supplier->email ?: 'Registered Supplier');
            } elseif ($creator) {
                $key = 'staff_' . $creator->id;
                $name = $creator->name;
                $contributorType = 'Direct / Staff';
                $roleText = $creator->role ? ucwords(str_replace('_', ' ', $creator->role)) : 'Staff';
                $subtext = $roleText . ($creator->phone ? ' · ' . $creator->phone : '');
            } else {
                $key = 'direct_opening';
                $name = 'Direct / Opening Stock';
                $contributorType = 'Initial Stock';
                $subtext = 'No supplier specified';
            }

            if (!isset($contributorMap[$key])) {
                $contributorMap[$key] = [
                    'key' => $key,
                    'name' => $name,
                    'type' => $contributorType,
                    'subtext' => $subtext,
                    'batches_count' => 0,
                    'supplied_qty' => 0.0,
                    'remaining_qty' => 0.0,
                    'sold_qty' => 0.0,
                    'total_cost' => 0.0,
                    'min_buy_price' => $effectiveBuyPrice,
                    'max_buy_price' => $effectiveBuyPrice,
                    'latest_buy_price' => $effectiveBuyPrice,
                    'recorded_by' => [],
                    'batches' => [],
                ];
            }

            $contributorMap[$key]['batches_count']++;
            $contributorMap[$key]['supplied_qty'] += $qty;
            $contributorMap[$key]['remaining_qty'] += $remaining;
            $contributorMap[$key]['sold_qty'] += $soldFromBatch;
            $contributorMap[$key]['total_cost'] += $batchCost;
            $contributorMap[$key]['min_buy_price'] = min($contributorMap[$key]['min_buy_price'], $effectiveBuyPrice);
            $contributorMap[$key]['max_buy_price'] = max($contributorMap[$key]['max_buy_price'], $effectiveBuyPrice);

            if ($creator && $creator->name && !in_array($creator->name, $contributorMap[$key]['recorded_by'], true)) {
                $contributorMap[$key]['recorded_by'][] = $creator->name;
            }

            $batchDate = $purchase?->purchase_date
                ? \Illuminate\Support\Carbon::parse($purchase->purchase_date)->format('d M Y')
                : optional($batch->created_at)->format('d M Y');

            $contributorMap[$key]['batches'][] = [
                'id' => $batch->id,
                'purchase_id' => $batch->purchase_id,
                'batch_no' => $purchase?->purchase_no ?? ('Batch #' . $batch->id),
                'date' => $batchDate,
                'quantity' => $qty,
                'remaining_qty' => $remaining,
                'sold_qty' => $soldFromBatch,
                'buy_price' => $effectiveBuyPrice,
                'invoice_buy_price' => $invoiceBuyPrice,
                'recorded_by' => $creator?->name,
            ];
        }

        // Fallback if product has stock-in movements without PurchaseItem batches
        if (empty($contributorMap)) {
            $stockInMovements = $product->stockMovements()
                ->with('creator')
                ->whereIn('type', ['opening_stock', 'purchase', 'add', 'adjustment_add', 'transfer_in'])
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->when($startDate, fn($q) => $q->whereDate('created_at', '>=', $startDate))
                ->when($endDate, fn($q) => $q->whereDate('created_at', '<=', $endDate))
                ->latest('id')
                ->get();

            foreach ($stockInMovements as $inMove) {
                $creator = $inMove->creator;
                $qty = (float) $inMove->quantity;
                $unitCost = (float) ($inMove->unit_cost ?: $product->buy_price);
                $totalSuppliedQty += $qty;
                $totalSuppliedCost += ($qty * $unitCost);

                $key = $creator ? ('staff_' . $creator->id) : 'system_stock';
                $name = $creator?->name ?: 'System / Opening Stock';
                $roleText = $creator?->role ? ucwords(str_replace('_', ' ', $creator->role)) : 'Initial Stock';

                if (!isset($contributorMap[$key])) {
                    $contributorMap[$key] = [
                        'key' => $key,
                        'name' => $name,
                        'type' => 'Direct / Staff',
                        'subtext' => $roleText,
                        'batches_count' => 0,
                        'supplied_qty' => 0.0,
                        'remaining_qty' => 0.0,
                        'sold_qty' => 0.0,
                        'total_cost' => 0.0,
                        'min_buy_price' => $unitCost,
                        'max_buy_price' => $unitCost,
                        'latest_buy_price' => $unitCost,
                        'recorded_by' => $creator?->name ? [$creator->name] : [],
                        'batches' => [],
                    ];
                }

                $contributorMap[$key]['batches_count']++;
                $contributorMap[$key]['supplied_qty'] += $qty;
                $contributorMap[$key]['total_cost'] += ($qty * $unitCost);
                $contributorMap[$key]['min_buy_price'] = min($contributorMap[$key]['min_buy_price'], $unitCost);
                $contributorMap[$key]['max_buy_price'] = max($contributorMap[$key]['max_buy_price'], $unitCost);
                $contributorMap[$key]['batches'][] = [
                    'id' => $inMove->id,
                    'purchase_id' => null,
                    'batch_no' => ucwords(str_replace('_', ' ', $inMove->type)),
                    'date' => optional($inMove->created_at)->format('d M Y'),
                    'quantity' => $qty,
                    'remaining_qty' => 0.0,
                    'sold_qty' => 0.0,
                    'buy_price' => $unitCost,
                    'invoice_buy_price' => $unitCost,
                    'recorded_by' => $creator?->name,
                ];
            }
        }

        $supplyContributors = collect($contributorMap)
            ->map(function (array $item) use ($totalSuppliedQty) {
                $item['share_percentage'] = $totalSuppliedQty > 0
                    ? ($item['supplied_qty'] / $totalSuppliedQty) * 100
                    : 0.0;
                return $item;
            })
            ->sortByDesc('supplied_qty')
            ->values();

        if ($request->get('export') === 'pdf') {
            $movements = (clone $query)->latest()->orderByDesc('id')->get();

            $totalIn = 0;
            $totalOut = 0;
            foreach ($movements as $m) {
                $isPositive = in_array($m->type, ['purchase', 'adjustment_add', 'opening_stock', 'return_in', 'sale_return', 'add', 'transfer_in', 'transfer_cancel']);
                if ($isPositive) {
                    $totalIn += (float) $m->quantity;
                } else {
                    $totalOut += (float) $m->quantity;
                }
            }
            $netMovement = $totalIn - $totalOut;

            $selectedBranch = $branchId ? $branches->where('id', $branchId)->first() : null;

            $pdf = Pdf::loadView('tenant.inventory.history_pdf', [
                'product' => $product,
                'movements' => $movements,
                'batches' => $batches,
                'supplyContributors' => $supplyContributors,
                'business' => $business,
                'selectedBranch' => $selectedBranch,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'type' => $type,
                'totalIn' => $totalIn,
                'totalOut' => $totalOut,
                'netMovement' => $netMovement,
            ]);

            $filename = Str::slug($product->name) . '_stock_history_' . date('Y-m-d') . '.pdf';
            return $pdf->download($filename);
        }

        $salesRevenue = DB::table('sales')
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.business_id', $business->id)
            ->where(function ($query) {
                $query->whereNull('sales.sale_status')
                    ->orWhere('sales.sale_status', '!=', 'proforma');
            })
            ->where(function ($query) {
                $query->whereNull('sales.payment_status')
                    ->orWhere('sales.payment_status', '!=', 'proforma');
            })
            ->when($branchId, fn ($query) => $query->where('sales.branch_id', $branchId))
            ->when($startDate, fn ($query) => $query->whereDate('sales.sale_date', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('sales.sale_date', '<=', $endDate))
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN sale_items.product_id = ? THEN sale_items.subtotal ELSE 0 END), 0) as product_revenue,
                 COALESCE(SUM(CASE WHEN sale_items.product_id = ? THEN sale_items.quantity ELSE 0 END), 0) as product_qty_sold,
                 COALESCE(SUM(sale_items.subtotal), 0) as total_revenue',
                [$product->id, $product->id]
            )
            ->first();

        $productRevenue = (float) $salesRevenue->product_revenue;
        $productQtySold = (float) ($salesRevenue->product_qty_sold ?? 0);
        $totalSalesRevenue = (float) $salesRevenue->total_revenue;
        $salesContributionPercentage = $totalSalesRevenue > 0
            ? ($productRevenue / $totalSalesRevenue) * 100
            : 0;
        $salesContributionPrecision = $salesContributionPercentage > 0 && $salesContributionPercentage < 0.1
            ? 4
            : ($salesContributionPercentage < 1 ? 2 : 1);

        // Sellers who sold this product
        $sellerContributors = DB::table('sales')
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('users', 'users.id', '=', 'sales.created_by')
            ->where('sales.business_id', $business->id)
            ->where('sale_items.product_id', $product->id)
            ->where(function ($query) {
                $query->whereNull('sales.sale_status')
                    ->orWhere('sales.sale_status', '!=', 'proforma');
            })
            ->where(function ($query) {
                $query->whereNull('sales.payment_status')
                    ->orWhere('sales.payment_status', '!=', 'proforma');
            })
            ->when($branchId, fn ($query) => $query->where('sales.branch_id', $branchId))
            ->when($startDate, fn ($query) => $query->whereDate('sales.sale_date', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('sales.sale_date', '<=', $endDate))
            ->groupBy('sales.created_by', 'users.name', 'users.role')
            ->selectRaw('
                sales.created_by,
                COALESCE(users.name, "System") as seller_name,
                users.role as seller_role,
                COUNT(DISTINCT sales.id) as sales_count,
                COALESCE(SUM(sale_items.quantity), 0) as total_qty_sold,
                COALESCE(SUM(sale_items.subtotal), 0) as total_revenue,
                COALESCE(SUM(sale_items.profit_amount), 0) as total_profit
            ')
            ->orderByDesc('total_qty_sold')
            ->get();

        $movements = $query->latest()->orderByDesc('id')->paginate(20)->appends($request->query());

        return view('tenant.inventory.history', compact(
            'product',
            'stockIntegrity',
            'movements',
            'batches',
            'supplyContributors',
            'totalSuppliedQty',
            'totalRemainingBatchQty',
            'totalSuppliedCost',
            'sellerContributors',
            'productQtySold',
            'branches',
            'branchId',
            'startDate',
            'endDate',
            'type',
            'productRevenue',
            'totalSalesRevenue',
            'salesContributionPercentage',
            'salesContributionPrecision'
        ));
    }

    public function reconcileStock(Request $request, Product $product)
    {
        $user = auth()->user();
        $business = $user->business;

        if ((int) $product->business_id !== (int) $business->id) {
            abort(403);
        }

        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_inventory') && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized to reconcile stock.');
        }

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'verified_quantity' => ['required', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $branchId = (int) $validated['branch_id'];
        $verifiedQuantity = (float) $validated['verified_quantity'];
        $reason = trim((string) ($validated['reason'] ?? '')) ?: 'Physical stock verified and aligned with batches';

        $this->stockService->reconcileStockAndBatches($product, $branchId, $verifiedQuantity, $reason);

        return redirect()
            ->route('tenant.inventory.history', ['product' => $product->id, 'branch_id' => $branchId])
            ->with('success', __('stock_integrity.reconciled_success', ['quantity' => format_quantity($verifiedQuantity)]));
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
            'images' => ['nullable', 'array'],
            'images.*.url' => ['nullable', 'string'],
            'images.*.caption' => ['nullable', 'string', 'max:255'],
            'images.*.file' => ['nullable', 'file', 'image', 'max:20480'], // 20MB limit
            'specifications' => ['nullable', 'array'],
            'specifications.*.key' => ['nullable', 'string', 'max:255'],
            'specifications.*.value' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['nullable', 'string', 'max:100'],
        ]);

        $imagesArray = [];
        $imagesInput = $request->input('images', []);

        foreach ($imagesInput as $index => $item) {
            $url = $item['url'] ?? null;

            if ($request->hasFile("images.{$index}.file")) {
                $file = $request->file("images.{$index}.file");
                if ($file->isValid()) {
                    $url = $this->compressAndSaveImage($file);
                }
            }

            if ($url) {
                $imagesArray[] = [
                    'url' => $url,
                    'caption' => $item['caption'] ?? '',
                ];
            }
        }

        $specsArray = [];
        if ($request->has('specifications')) {
            foreach ($request->input('specifications', []) as $spec) {
                if (!empty($spec['key']) && !empty($spec['value'])) {
                    $specsArray[] = [
                        'key' => trim($spec['key']),
                        'value' => trim($spec['value']),
                    ];
                }
            }
        }

        $tagsArray = [];
        if ($request->has('tags')) {
            foreach ($request->input('tags', []) as $tag) {
                if (!empty(trim($tag))) {
                    $tagsArray[] = trim($tag);
                }
            }
        }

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
                'images' => $imagesArray,
                'specifications' => $specsArray,
                'tags' => $tagsArray,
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

        return redirect()->back()->with('success', 'Product description updated successfully.');
    }

    /**
     * Compress and save an uploaded image to public storage.
     * Converts to highly optimized JPEG and limits maximum dimension to 1200px.
     */
    private function compressAndSaveImage($file, $directory = 'products')
    {
        // Get image information
        $imageInfo = @getimagesize($file->getRealPath());
        if (!$imageInfo) {
            // Fallback to default upload if GD is unable to read it
            return $file->store($directory, 'public');
        }

        $mime = $imageInfo['mime'];
        
        // Create an image resource depending on the mime type
        switch ($mime) {
            case 'image/jpeg':
            case 'image/jpg':
                $image = @imagecreatefromjpeg($file->getRealPath());
                break;
            case 'image/png':
                $image = @imagecreatefrompng($file->getRealPath());
                break;
            case 'image/gif':
                $image = @imagecreatefromgif($file->getRealPath());
                break;
            case 'image/webp':
                $image = @imagecreatefromwebp($file->getRealPath());
                break;
            default:
                return $file->store($directory, 'public');
        }

        if (!$image) {
            return $file->store($directory, 'public');
        }

        // Get original dimensions
        $width = imagesx($image);
        $height = imagesy($image);

        // Max dimension (1200px) preserves excellent sharpness while shedding massive MBs
        $maxDimension = 1200;
        if ($width > $maxDimension || $height > $maxDimension) {
            if ($width > $height) {
                $newWidth = $maxDimension;
                $newHeight = ($height / $width) * $maxDimension;
            } else {
                $newHeight = $maxDimension;
                $newWidth = ($width / $height) * $maxDimension;
            }
            
            $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
            
            // Preserve PNG transparency settings if applicable
            if ($mime === 'image/png') {
                imagealphablending($resizedImage, false);
                imagesavealpha($resizedImage, true);
            }
            
            imagecopyresampled($resizedImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resizedImage;
        }

        // Unique filename
        $filename = uniqid() . '.jpg';
        $storagePath = storage_path('app/public/' . $directory);

        if (!file_exists($storagePath)) {
            @mkdir($storagePath, 0755, true);
        }

        $fullPath = $storagePath . '/' . $filename;

        
        imagejpeg($image, $fullPath, 75);
        imagedestroy($image);

        return $directory . '/' . $filename;
    }

    /**
     * Safely delete a product or soft-deactivate if historical sales exist.
     */
    public static function deleteProductSafely(Product $product): bool
    {
        $product->ensureNoRemainingInventory();

        // 1. Check if product has sales or purchases history
        $hasSales = DB::table('sale_items')->where('product_id', $product->id)->exists();
        $hasPurchases = DB::table('purchase_items')->where('product_id', $product->id)->exists();

        if ($hasSales || $hasPurchases) {
            // Soft-deactivate so financial ledger remains intact, but item disappears from active inventory
            $product->update(['status' => 'inactive']);
            return false;
        }

        // 2. Clean up child records without historical sales/purchases
        $minibarProdIds = DB::table('minibar_products')->where('product_id', $product->id)->pluck('id');
        if ($minibarProdIds->isNotEmpty()) {
            DB::table('minibar_check_items')->whereIn('minibar_product_id', $minibarProdIds)->delete();
            DB::table('room_minibar_stocks')->whereIn('minibar_product_id', $minibarProdIds)->delete();
            DB::table('minibar_products')->where('product_id', $product->id)->delete();
        }

        DB::table('product_stocks')->where('product_id', $product->id)->delete();
        DB::table('stock_movements')->where('product_id', $product->id)->delete();
        DB::table('product_descriptions')->where('product_id', $product->id)->delete();

        if ($product->image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($product->image);
        }

        $product->delete();
        return true;
    }

    /**
     * Bulk delete or deactivate selected products from inventory.
     */
    public function bulkDelete(Request $request)
    {
        $business = auth()->user()->business;

        $request->validate([
            'product_ids' => 'required|array',
            'product_ids.*' => 'exists:products,id',
        ]);

        $deletedCount = 0;
        $deactivatedCount = 0;

        foreach ($request->product_ids as $id) {
            $product = Product::where('business_id', $business->id)->find($id);
            if (!$product) continue;

            $isHardDeleted = self::deleteProductSafely($product);
            if ($isHardDeleted) {
                $deletedCount++;
            } else {
                $deactivatedCount++;
            }
        }

        $msg = "";
        if ($deletedCount > 0) {
            $msg .= "Bidhaa {$deletedCount} zimefutwa kikamilifu. ";
        }
        if ($deactivatedCount > 0) {
            $msg .= "Bidhaa {$deactivatedCount} zenye historia zimefungwa (INACTIVE) na kuondolewa kwenye orodha ya active inventory.";
        }

        return redirect()->back()->with('success', trim($msg) ?: 'Uteuzi umekamilika.');
    }

    /**
     * Delete or deactivate every inventory product in the selected branch.
     */
    public function deleteAll(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        abort_unless($user->isBusinessOwner(), 403, 'Only the business owner can delete all inventory data.');

        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'confirm_text' => ['required', 'in:DELETE ALL'],
        ]);

        abort_unless($business->branches()->where('id', $validated['branch_id'])->exists(), 403);

        $productIds = Product::query()
            ->where('business_id', $business->id)
            ->where(function ($query) use ($validated) {
                $query->where('branch_id', $validated['branch_id'])
                    ->orWhereExists(function ($sub) use ($validated) {
                        $sub->select(DB::raw(1))
                            ->from('product_stocks')
                            ->whereColumn('product_stocks.product_id', 'products.id')
                            ->where('product_stocks.branch_id', $validated['branch_id']);
                    });
            })
            ->pluck('id');

        $deletedCount = 0;
        $deactivatedCount = 0;

        foreach ($productIds as $id) {
            $product = Product::where('business_id', $business->id)->find($id);
            if (! $product) {
                continue;
            }

            $isHardDeleted = self::deleteProductSafely($product);
            if ($isHardDeleted) {
                $deletedCount++;
            } else {
                $deactivatedCount++;
            }
        }

        $message = "Delete all completed. Deleted: {$deletedCount}. Deactivated: {$deactivatedCount}.";

        return redirect()
            ->route('tenant.inventory.index', ['branch_id' => $validated['branch_id']])
            ->with('success', $message);
    }

    /**
     * Mark selected inventory products as checked in the owner's branch.
     */
    public function markSelectedCorrect(Request $request)
    {
        $user = auth()->user();
        abort_unless($user->isBusinessOwner(), 403, 'Only the business owner can mark stock status.');
        $business = $user->business;

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('branches', 'id')->where('business_id', $business->id)],
            'product_ids' => ['required', 'array', 'min:1', 'max:500'],
            'product_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $branchId = (int) $validated['branch_id'];
        $productIds = Product::query()
            ->where('business_id', $business->id)
            ->where('status', 'active')
            ->whereIn('id', $validated['product_ids'])
            ->where(function ($query) use ($branchId) {
                $query->where('branch_id', $branchId)
                    ->orWhereExists(function ($stockQuery) use ($branchId) {
                        $stockQuery->select(DB::raw(1))
                            ->from('product_stocks')
                            ->whereColumn('product_stocks.product_id', 'products.id')
                            ->where('product_stocks.branch_id', $branchId)
                            ->where('product_stocks.quantity', '>', 0);
                    });
            })
            ->pluck('id');

        if ($productIds->count() !== count($validated['product_ids'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'product_ids' => 'Select active products belonging to this branch.',
            ]);
        }

        DB::transaction(function () use ($productIds, $branchId, $business, $user) {
            $checkedAt = now();
            foreach ($productIds as $productId) {
                $this->stockService->getOrCreateStock($productId, $branchId, $business->id)->update([
                    'is_stock_correct' => true,
                    'stock_checked_at' => $checkedAt,
                    'stock_checked_by' => $user->id,
                ]);
            }
        });

        return redirect()->back()->with('success', $productIds->count() . ' selected products marked as Correct.');
    }

    /**
     * Mark whether the visible branch stock for this product is correct.
     */
    public function updateStockStatus(Request $request, Product $product)
    {
        $user = auth()->user();
        $business = $user->business;

        abort_unless($user->isBusinessOwner(), 403, 'Only the business owner can mark stock status.');
        abort_unless($product->business_id === $business->id, 403, 'Unauthorized access.');

        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'is_stock_correct' => ['required', 'boolean'],
        ]);

        abort_unless($business->branches()->where('id', $validated['branch_id'])->exists(), 403);

        $stock = $this->stockService->getOrCreateStock(
            $product->id,
            (int) $validated['branch_id'],
            $business->id
        );

        $stock->update([
            'is_stock_correct' => (bool) $validated['is_stock_correct'],
            'stock_checked_at' => now(),
            'stock_checked_by' => $user->id,
        ]);

        $status = $stock->is_stock_correct ? 'Correct' : 'Not Correct';

        return redirect()->back()->with('success', "Stock status for '{$product->name}' marked as {$status}.");
    }

    /**
     * Quick update the selling price for a product directly from inventory view.
     */
    public function quickUpdatePrice(Request $request, Product $product)
    {
        $user = auth()->user();
        $business = $user->business ?? \App\Models\Business::find($user->business_id);

        $canEdit = $user->isBusinessOwner()
            || $user->hasPermission('manage_inventory')
            || $user->hasPermission('edit_products')
            || $user->isManager();

        abort_unless($canEdit, 403, 'Unauthorized. You need permission to edit product prices.');

        $businessId = (int) ($business?->id ?? $user->business_id);
        $prodBusinessId = (int) ($product->business_id ?? $product->branch?->business_id);

        if ($businessId && $prodBusinessId && $prodBusinessId !== $businessId) {
            abort(403, 'Unauthorized access.');
        }

        // Clean any formatted numbers (e.g. "15,000" or spaces)
        $rawSellPrice = $request->input('sell_price');
        if ($rawSellPrice !== null) {
            $rawSellPrice = str_replace([',', ' '], '', (string) $rawSellPrice);
        }
        $request->merge([
            'sell_price' => $rawSellPrice !== '' && $rawSellPrice !== null ? $rawSellPrice : null,
        ]);

        $validated = $request->validate([
            'sell_price' => 'nullable|numeric|min:0',
            'branch_id'  => 'nullable|integer',
        ]);

        $updateData = [];
        if (array_key_exists('sell_price', $validated) && $validated['sell_price'] !== null && $validated['sell_price'] !== '') {
            $updateData['sell_price'] = (float) $validated['sell_price'];
        }
        if (!empty($updateData)) {
            $product->update($updateData);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Selling price for '{$product->name}' updated successfully.",
                'product' => $product->fresh(),
            ]);
        }

        $branchId = $request->input('branch_id') ?: ($product->branch_id ?: session('branch_id'));

        return redirect()->route('tenant.inventory.index', $branchId ? ['branch_id' => $branchId] : [])
            ->with('success', "Selling price for '{$product->name}' updated successfully.");
    }

    /**
     * Quick update barcode for a product directly from inventory view or scanner.
     */
    public function quickUpdateBarcode(Request $request, Product $product)
    {
        $user = auth()->user();
        $business = $user->business ?? \App\Models\Business::find($user->business_id);

        $businessId = (int) ($business?->id ?? $user->business_id);
        $prodBusinessId = (int) ($product->business_id ?? $product->branch?->business_id);

        if ($businessId && $prodBusinessId && $prodBusinessId !== $businessId) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'barcode' => 'required|string|max:255',
        ]);

        $cleanBarcode = trim($validated['barcode']);

        DB::transaction(function () use ($product, $cleanBarcode) {
            $conflicts = Product::where('barcode', $cleanBarcode)
                ->where('id', '!=', $product->id)
                ->get();

            foreach ($conflicts as $conflict) {
                do {
                    $replacement = '89' . random_int(1000000000, 9999999999);
                } while (Product::where('barcode', $replacement)->exists());

                $conflict->update(['barcode' => $replacement]);
            }

            $product->update(['barcode' => $cleanBarcode]);
        });

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => "Barcode for '{$product->name}' updated to {$cleanBarcode}.",
                'data'    => $product->fresh(),
            ]);
        }

        return redirect()->back()->with('success', "Barcode for '{$product->name}' updated to {$cleanBarcode}.");
    }
}
