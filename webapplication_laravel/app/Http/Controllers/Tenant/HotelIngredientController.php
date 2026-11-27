<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\InventoryLocation;
use App\Models\InventoryStockBatch;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductionActualUsage;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HotelIngredientController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($business->branches()->where('status', 'active')->first()?->id ?? null));

        if (!$business->isHotel()) {
            abort(403, 'Kitchen Ingredients management is available for Hotel businesses only.');
        }

        $query = Product::with([
            'category',
            'unit',
            'stocks.inventoryLocation',
            'inventoryBatches.inventoryLocation',
            'inventoryBatches.purchase.payments',
            'purchaseItems.purchase.payments',
        ])
            ->where('business_id', $business->id)
            ->where('is_service', false)
            ->whereIn('product_type', [Product::TYPE_INGREDIENT, Product::TYPE_BOTH]);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('product_type')) {
            $query->where('product_type', $request->product_type);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $ingredients = $query->orderBy('name')->paginate(20)->withQueryString();

        $categories = Category::where('business_id', $business->id)->orderBy('name')->get();
        $units = Unit::where('business_id', $business->id)->orderBy('name')->get();
        $suppliers = Supplier::where('business_id', $business->id)->where('status', 'active')->orderBy('name')->get();
        $locations = InventoryLocation::forBusiness($business->id)->forBranch($branchId)->active()->orderBy('name')->get();

        if ($locations->isEmpty() && $branchId) {
            $defaultLoc = InventoryLocation::firstOrCreate([
                'business_id' => $business->id,
                'branch_id'   => $branchId,
                'name'        => 'Main Store',
            ], [
                'code'          => 'MAIN-STORE',
                'location_type' => InventoryLocation::TYPE_MAIN_STORE,
                'is_default'    => true,
                'is_active'     => true,
                'created_by'    => $user->id,
            ]);
            $locations = collect([$defaultLoc]);
        }

        // Calculate 4 Summary Statistics
        $allIngredients = Product::with('stocks')
            ->where('business_id', $business->id)
            ->where('is_service', false)
            ->whereIn('product_type', [Product::TYPE_INGREDIENT, Product::TYPE_BOTH])
            ->get();

        $totalIngredientsCount = $allIngredients->count();
        $lowStockCount = $allIngredients->filter(function ($item) {
            $currentStock = $item->stocks->sum('quantity');
            $alertLevel = (float)($item->stock_alert_level ?? 5);
            return $currentStock <= $alertLevel;
        })->count();

        $activeFifoBatchesCount = InventoryStockBatch::forBusiness($business->id)
            ->forBranch($branchId)
            ->available()
            ->count();

        $totalInventoryValuation = (float) InventoryStockBatch::forBusiness($business->id)
            ->forBranch($branchId)
            ->available()
            ->selectRaw('SUM(quantity_remaining * unit_cost) as val')
            ->value('val') ?? 0.00;

        return view('tenant.hotel.ingredients.index', compact(
            'ingredients',
            'categories',
            'units',
            'locations',
            'suppliers',
            'totalIngredientsCount',
            'lowStockCount',
            'activeFifoBatchesCount',
            'totalInventoryValuation'
        ));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($business->branches()->where('status', 'active')->first()?->id ?? null));

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'name'                  => 'required|string|max:255',
            'sku'                   => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->where('business_id', $business->id),
            ],
            'category_id'           => 'nullable|integer',
            'unit_id'               => 'nullable|integer',
            'product_type'          => [
                'required',
                'string',
                Rule::in([Product::TYPE_INGREDIENT, Product::TYPE_BOTH]),
            ],
            'buy_price'             => 'nullable|numeric|min:0',
            'sell_price'            => 'nullable|numeric|min:0',
            'stock_alert_level'     => 'nullable|numeric|min:0',
            'initial_stock'         => 'nullable|numeric|min:0',
            'inventory_location_id' => 'required|integer|exists:inventory_locations,id',
            'supplier_id'           => 'nullable',
            'supplier_name'         => 'nullable|string|max:255',
            'payment_status'        => 'nullable|string|in:paid,unpaid,partial',
            'payment_method'        => 'nullable|string',
            'paid_amount'           => 'nullable|numeric|min:0',
            'batch_no'              => 'nullable|string|max:100',
            'expiry_date'           => 'nullable|date',
            'track_inventory'       => 'nullable|boolean',
            'description'           => 'nullable|string|max:1000',
        ]);

        $supplierId = $this->resolveSupplier($request, $business->id, $branchId);
        $trackInventory = $request->has('track_inventory');
        $buyPrice = (float)($validated['buy_price'] ?? 0.00);
        $initialStock = (float)($validated['initial_stock'] ?? 0);
        $locationId = $validated['inventory_location_id'];

        DB::transaction(function () use ($validated, $business, $branchId, $user, $trackInventory, $buyPrice, $initialStock, $locationId, $supplierId) {
            $product = Product::create([
                'business_id'       => $business->id,
                'branch_id'         => $branchId,
                'name'              => trim($validated['name']),
                'sku'               => !empty($validated['sku']) ? strtoupper(trim($validated['sku'])) : 'ING-' . strtoupper(substr(md5(uniqid()), 0, 6)),
                'category_id'       => $validated['category_id'] ?? null,
                'unit_id'           => $validated['unit_id'] ?? null,
                'product_type'      => $validated['product_type'],
                'buy_price'         => $buyPrice,
                'sell_price'        => $validated['sell_price'] ?? 0.00,
                'stock_alert_level' => $validated['stock_alert_level'] ?? 5.00,
                'description'       => $validated['description'] ?? null,
                'is_service'        => false,
                'track_inventory'   => $trackInventory,
                'status'            => 'active',
            ]);

            // Create initial stock record
            $stock = ProductStock::create([
                'business_id'           => $business->id,
                'branch_id'             => $branchId,
                'inventory_location_id' => $locationId,
                'product_id'            => $product->id,
                'quantity'              => $initialStock,
                'reserved_quantity'     => 0,
                'average_cost'          => $buyPrice,
            ]);

            if ($initialStock > 0) {
                $totalCost = round($initialStock * $buyPrice, 2);
                $paymentStatus = $validated['payment_status'] ?? 'paid';

                if ($paymentStatus === 'paid') {
                    $paidAmount = $totalCost;
                } elseif ($paymentStatus === 'unpaid') {
                    $paidAmount = 0.00;
                } else {
                    $paidAmount = min($totalCost, (float)($validated['paid_amount'] ?? 0.00));
                }
                $dueAmount = max(0, $totalCost - $paidAmount);
                $batchNo = !empty($validated['batch_no']) ? strtoupper(trim($validated['batch_no'])) : 'BATCH-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 4));

                // 1. Create Purchase record in background
                $purchase = Purchase::create([
                    'business_id'   => $business->id,
                    'branch_id'     => $branchId,
                    'supplier_id'   => $supplierId,
                    'purchase_no'   => 'PUR-ING-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 4)),
                    'purchase_date' => now()->toDateString(),
                    'subtotal'      => $totalCost,
                    'discount'      => 0,
                    'tax'           => 0,
                    'total'         => $totalCost,
                    'paid_amount'   => $paidAmount,
                    'due_amount'    => $dueAmount,
                    'status'        => $paymentStatus,
                    'note'          => 'Initial raw material purchase: ' . $product->name,
                    'created_by'    => $user->id,
                ]);

                // 2. Create Purchase Item
                $purchaseItem = PurchaseItem::create([
                    'purchase_id'   => $purchase->id,
                    'product_id'    => $product->id,
                    'business_id'   => $business->id,
                    'branch_id'     => $branchId,
                    'quantity'      => $initialStock,
                    'remaining_qty' => $initialStock,
                    'buy_price'     => $buyPrice,
                    'subtotal'      => $totalCost,
                ]);

                // 3. Create Payment record if paid amount > 0
                if ($paidAmount > 0) {
                    Payment::create([
                        'business_id'  => $business->id,
                        'branch_id'    => $branchId,
                        'payable_type' => Purchase::class,
                        'payable_id'   => $purchase->id,
                        'method'       => $validated['payment_method'] ?? 'cash',
                        'amount'       => $paidAmount,
                        'paid_at'      => now(),
                        'note'         => 'Payment for ingredient batch ' . $batchNo,
                        'received_by'  => $user->id,
                    ]);
                }

                // 4. Create Inventory Stock Batch (FIFO)
                InventoryStockBatch::create([
                    'business_id'           => $business->id,
                    'branch_id'             => $branchId,
                    'inventory_location_id' => $locationId,
                    'product_id'            => $product->id,
                    'purchase_id'           => $purchase->id,
                    'purchase_item_id'      => $purchaseItem->id,
                    'batch_no'              => $batchNo,
                    'quantity_received'     => $initialStock,
                    'quantity_remaining'    => $initialStock,
                    'unit_cost'             => $buyPrice,
                    'total_cost'            => $totalCost,
                    'received_at'           => now(),
                    'expiry_date'           => $validated['expiry_date'] ?? null,
                    'created_by'            => $user->id,
                    'updated_by'            => $user->id,
                ]);

                // 5. Create Stock Movement
                StockMovement::create([
                    'business_id'     => $business->id,
                    'branch_id'       => $branchId,
                    'product_id'      => $product->id,
                    'type'            => 'in',
                    'reference_type'  => Purchase::class,
                    'reference_id'    => $purchase->id,
                    'quantity'        => $initialStock,
                    'before_quantity' => 0,
                    'after_quantity'  => $initialStock,
                    'unit_cost'       => $buyPrice,
                    'total_cost'      => $totalCost,
                    'note'            => "Initial raw material batch {$batchNo} ({$paymentStatus})",
                    'created_by'      => $user->id,
                ]);
            }
        });

        return redirect()->back()->with('success', 'Kitchen raw material/ingredient and initial purchase batch created successfully.');
    }

    public function receiveBatch(Request $request, Product $ingredient)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($business->branches()->where('status', 'active')->first()?->id ?? null));

        if ($ingredient->business_id !== $business->id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'quantity'              => 'required|numeric|gt:0',
            'unit_cost'             => 'required|numeric|gte:0',
            'inventory_location_id' => 'required|integer|exists:inventory_locations,id',
            'supplier_id'           => 'nullable',
            'supplier_name'         => 'nullable|string|max:255',
            'payment_status'        => 'required|string|in:paid,unpaid,partial',
            'payment_method'        => 'nullable|string',
            'paid_amount'           => 'nullable|numeric|min:0',
            'batch_no'              => 'nullable|string|max:100',
            'expiry_date'           => 'nullable|date',
            'note'                  => 'nullable|string|max:500',
        ]);

        $supplierId = $this->resolveSupplier($request, $business->id, $branchId);

        try {
            DB::transaction(function () use ($validated, $ingredient, $business, $branchId, $user, $supplierId) {
                $qty = (float)$validated['quantity'];
                $unitCost = (float)$validated['unit_cost'];
                $totalCost = round($qty * $unitCost, 2);
                $locationId = $validated['inventory_location_id'];
                $paymentStatus = $validated['payment_status'];

                if ($paymentStatus === 'paid') {
                    $paidAmount = $totalCost;
                } elseif ($paymentStatus === 'unpaid') {
                    $paidAmount = 0.00;
                } else {
                    $paidAmount = min($totalCost, (float)($validated['paid_amount'] ?? 0.00));
                }
                $dueAmount = max(0, $totalCost - $paidAmount);
                $batchNo = !empty($validated['batch_no']) ? strtoupper(trim($validated['batch_no'])) : 'BATCH-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 4));

                // Stock update
                $stock = ProductStock::firstOrCreate([
                    'business_id'           => $business->id,
                    'branch_id'             => $branchId,
                    'inventory_location_id' => $locationId,
                    'product_id'            => $ingredient->id,
                ], [
                    'quantity'          => 0,
                    'reserved_quantity' => 0,
                    'average_cost'      => $unitCost,
                ]);

                $beforeQty = $stock->quantity;
                $stock->increment('quantity', $qty);
                $stock->update(['average_cost' => $unitCost]);
                $afterQty = $stock->quantity;

                // Purchase record in background
                $purchase = Purchase::create([
                    'business_id'   => $business->id,
                    'branch_id'     => $branchId,
                    'supplier_id'   => $supplierId,
                    'purchase_no'   => 'PUR-ING-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 4)),
                    'purchase_date' => now()->toDateString(),
                    'subtotal'      => $totalCost,
                    'discount'      => 0,
                    'tax'           => 0,
                    'total'         => $totalCost,
                    'paid_amount'   => $paidAmount,
                    'due_amount'    => $dueAmount,
                    'status'        => $paymentStatus,
                    'note'          => $validated['note'] ?? ("Stock batch restock for " . $ingredient->name),
                    'created_by'    => $user->id,
                ]);

                // Purchase Item record
                $purchaseItem = PurchaseItem::create([
                    'purchase_id'   => $purchase->id,
                    'product_id'    => $ingredient->id,
                    'business_id'   => $business->id,
                    'branch_id'     => $branchId,
                    'quantity'      => $qty,
                    'remaining_qty' => $qty,
                    'buy_price'     => $unitCost,
                    'subtotal'      => $totalCost,
                ]);

                // Payment record if paid amount > 0
                if ($paidAmount > 0) {
                    Payment::create([
                        'business_id'  => $business->id,
                        'branch_id'    => $branchId,
                        'payable_type' => Purchase::class,
                        'payable_id'   => $purchase->id,
                        'method'       => $validated['payment_method'] ?? 'cash',
                        'amount'       => $paidAmount,
                        'paid_at'      => now(),
                        'note'         => 'Payment for ingredient batch ' . $batchNo,
                        'received_by'  => $user->id,
                    ]);
                }

                // Inventory Stock Batch (FIFO)
                InventoryStockBatch::create([
                    'business_id'           => $business->id,
                    'branch_id'             => $branchId,
                    'inventory_location_id' => $locationId,
                    'product_id'            => $ingredient->id,
                    'purchase_id'           => $purchase->id,
                    'purchase_item_id'      => $purchaseItem->id,
                    'batch_no'              => $batchNo,
                    'quantity_received'     => $qty,
                    'quantity_remaining'    => $qty,
                    'unit_cost'             => $unitCost,
                    'total_cost'            => $totalCost,
                    'received_at'           => now(),
                    'expiry_date'           => $validated['expiry_date'] ?? null,
                    'created_by'            => $user->id,
                    'updated_by'            => $user->id,
                ]);

                // Stock Movement
                StockMovement::create([
                    'business_id'     => $business->id,
                    'branch_id'       => $branchId,
                    'product_id'      => $ingredient->id,
                    'type'            => 'in',
                    'reference_type'  => Purchase::class,
                    'reference_id'    => $purchase->id,
                    'quantity'        => $qty,
                    'before_quantity' => $beforeQty,
                    'after_quantity'  => $afterQty,
                    'unit_cost'       => $unitCost,
                    'total_cost'      => $totalCost,
                    'note'            => "Stock batch {$batchNo} received ({$paymentStatus})",
                    'created_by'      => $user->id,
                ]);

                // Update product latest buy price
                $ingredient->update(['buy_price' => $unitCost]);
            });

            return redirect()->back()->with('success', 'New stock batch received and purchase logged successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function update(Request $request, Product $ingredient)
    {
        $user = auth()->user();
        $business = $user->business;

        if ($ingredient->business_id !== $business->id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->where('business_id', $business->id)->ignore($ingredient->id),
            ],
            'category_id' => 'nullable|integer',
            'unit_id' => 'nullable|integer',
            'product_type' => [
                'required',
                'string',
                Rule::in([Product::TYPE_INGREDIENT, Product::TYPE_BOTH]),
            ],
            'buy_price' => 'nullable|numeric|min:0',
            'sell_price' => 'nullable|numeric|min:0',
            'stock_alert_level' => 'nullable|numeric|min:0',
            'track_inventory' => 'nullable|boolean',
            'description' => 'nullable|string|max:1000',
        ]);

        $ingredient->update([
            'name' => trim($validated['name']),
            'sku' => !empty($validated['sku']) ? strtoupper(trim($validated['sku'])) : $ingredient->sku,
            'category_id' => $validated['category_id'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,
            'product_type' => $validated['product_type'],
            'buy_price' => (float)($validated['buy_price'] ?? 0.00),
            'sell_price' => $validated['sell_price'] ?? 0.00,
            'stock_alert_level' => $validated['stock_alert_level'] ?? 5.00,
            'track_inventory' => $request->has('track_inventory'),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Ingredient details updated successfully.');
    }

    public function transfer(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($business->branches()->where('status', 'active')->first()?->id ?? null));

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'product_id' => 'required|integer',
            'source_location_id' => 'required|integer',
            'destination_location_id' => 'required|integer|different:source_location_id',
            'quantity' => 'required|numeric|min:0.0001',
            'note' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($validated, $business, $branchId, $user) {
                $product = Product::where('business_id', $business->id)->findOrFail($validated['product_id']);
                $qty = (float)$validated['quantity'];

                $sourceStock = ProductStock::where('business_id', $business->id)
                    ->where('inventory_location_id', $validated['source_location_id'])
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                if (!$sourceStock || $sourceStock->available_quantity < $qty) {
                    $sourceLocName = InventoryLocation::find($validated['source_location_id'])?->name ?? 'Source Location';
                    throw new Exception("Insufficient stock available in {$sourceLocName}. Available: " . ($sourceStock->available_quantity ?? 0));
                }

                $destStock = ProductStock::firstOrCreate([
                    'business_id' => $business->id,
                    'branch_id' => $branchId,
                    'inventory_location_id' => $validated['destination_location_id'],
                    'product_id' => $product->id,
                ], [
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                    'average_cost' => $product->buy_price,
                ]);

                // Deduct from Source
                $sourceBefore = $sourceStock->quantity;
                $sourceStock->decrement('quantity', $qty);
                $sourceAfter = $sourceStock->quantity;

                // Add to Destination
                $destBefore = $destStock->quantity;
                $destStock->increment('quantity', $qty);
                $destAfter = $destStock->quantity;

                $srcLoc = InventoryLocation::find($validated['source_location_id']);
                $dstLoc = InventoryLocation::find($validated['destination_location_id']);

                // Log Stock Movements
                StockMovement::create([
                    'business_id' => $business->id,
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'type' => 'out',
                    'reference_type' => InventoryLocation::class,
                    'reference_id' => $dstLoc->id,
                    'quantity' => $qty,
                    'before_quantity' => $sourceBefore,
                    'after_quantity' => $sourceAfter,
                    'unit_cost' => $product->buy_price,
                    'total_cost' => round($qty * $product->buy_price, 2),
                    'note' => "Transfer out to {$dstLoc->name}. " . ($validated['note'] ?? ''),
                    'created_by' => $user->id,
                ]);

                StockMovement::create([
                    'business_id' => $business->id,
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'type' => 'in',
                    'reference_type' => InventoryLocation::class,
                    'reference_id' => $srcLoc->id,
                    'quantity' => $qty,
                    'before_quantity' => $destBefore,
                    'after_quantity' => $destAfter,
                    'unit_cost' => $product->buy_price,
                    'total_cost' => round($qty * $product->buy_price, 2),
                    'note' => "Transfer in from {$srcLoc->name}. " . ($validated['note'] ?? ''),
                    'created_by' => $user->id,
                ]);
            });

            return redirect()->back()->with('success', 'Raw material stock transferred successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(Product $ingredient)
    {
        if ($ingredient->business_id !== auth()->user()->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $ingredient->delete();

        return redirect()->back()->with('success', 'Ingredient removed successfully.');
    }

    public function storeCategory(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        $category = Category::firstOrCreate([
            'business_id' => $business->id,
            'name' => trim($validated['name']),
        ], [
            'description' => $validated['description'] ?? null,
            'status' => 'active',
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                ],
                'message' => 'Category added successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Category created successfully.');
    }

    public function storeUnit(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
        ]);

        $unit = Unit::firstOrCreate([
            'business_id' => $business->id,
            'name' => trim($validated['name']),
        ], [
            'short_name' => $validated['short_name'] ?? trim($validated['name']),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'unit' => [
                    'id' => $unit->id,
                    'name' => $unit->name,
                ],
                'message' => 'Unit added successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Unit created successfully.');
    }

    public function import(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($business->branches()->where('status', 'active')->first()?->id ?? null));

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ]);

        try {
            $import = new \App\Imports\Tenant\HotelIngredientImport($branchId);
            \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('file'));

            $count = $import->getImportedCount();

            return redirect()->route('tenant.hotel.ingredients.index')
                ->with('success', "{$count} kitchen ingredients imported successfully from Excel! Products created without required price data and are ready for future stock batches.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Error importing ingredients: ' . $e->getMessage()]);
        }
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="kitchen_ingredients_import_template.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');

            // Header Row
            fputcsv($file, [
                'Ingredient Name',
                'SKU',
                'Category',
                'Unit',
                'Product Type',
                'Stock Alert Level',
                'Description'
            ]);

            // Sample Data Rows (Price NOT required!)
            fputcsv($file, ['Cooking Oil 20L', 'OIL-20L', 'Oils & Sauces', 'Litre', 'ingredient', '5', 'Cooking oil 20L container']);
            fputcsv($file, ['Raw Potato', 'POTATO-KG', 'Vegetables', 'KG', 'ingredient', '10', 'Fresh local potatoes']);
            fputcsv($file, ['Beef Fillet', 'BEEF-KG', 'Meat & Poultry', 'KG', 'ingredient', '5', 'Prime beef fillet']);
            fputcsv($file, ['Tomato Paste', 'TOM-PASTE', 'Canned Goods', 'Pcs', 'ingredient', '5', 'Canned tomato paste']);
            fputcsv($file, ['Basmati Rice', 'RICE-25KG', 'Grains & Rice', 'KG', 'ingredient', '15', 'Long grain basmati rice']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function fifoBatches(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($business->branches()->where('status', 'active')->first()?->id ?? null));

        if (!$business->isHotel()) {
            abort(403, 'Kitchen Ingredients management is available for Hotel businesses only.');
        }

        $query = InventoryStockBatch::with([
            'product.unit',
            'product.category',
            'inventoryLocation',
            'purchase.supplier',
            'purchase.payments',
            'creator',
        ])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($p) use ($search) {
                        $p->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('location_id')) {
            $query->where('inventory_location_id', $request->location_id);
        }

        if ($request->filled('status')) {
            $status = $request->status;
            $query->whereHas('purchase', function ($p) use ($status) {
                $p->where('status', $status);
            });
        }

        if ($request->get('filter') === 'all') {
            // Include depleted
        } else {
            $query->where('quantity_remaining', '>', 0);
        }

        $batches = $query->orderBy('received_at', 'desc')->orderBy('id', 'desc')->paginate(25)->withQueryString();

        $allActiveBatches = InventoryStockBatch::where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('quantity_remaining', '>', 0)
            ->get();

        $totalBatchesCount = $allActiveBatches->count();
        $totalStockQty = $allActiveBatches->sum('quantity_remaining');
        $totalInventoryValue = $allActiveBatches->sum(function ($b) {
            return $b->quantity_remaining * $b->unit_cost;
        });

        $locations = InventoryLocation::forBusiness($business->id)->forBranch($branchId)->active()->orderBy('name')->get();
        $ingredients = Product::where('business_id', $business->id)->whereIn('product_type', [Product::TYPE_INGREDIENT, Product::TYPE_BOTH])->orderBy('name')->get();

        return view('tenant.hotel.ingredients.fifo_batches', compact(
            'batches',
            'locations',
            'ingredients',
            'totalBatchesCount',
            'totalStockQty',
            'totalInventoryValue'
        ));
    }

    public function showIngredientFifo(Product $ingredient)
    {
        $user = auth()->user();
        $business = $user->business;

        if ($ingredient->business_id !== $business->id) {
            abort(403, 'Unauthorized access.');
        }

        $ingredient->load(['category', 'unit', 'stocks.inventoryLocation']);

        $batches = InventoryStockBatch::with([
            'inventoryLocation',
            'purchase.supplier',
            'purchase.payments',
            'creator',
            'purchaseItem'
        ])
            ->where('business_id', $business->id)
            ->where('product_id', $ingredient->id)
            ->orderBy('received_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $activeBatches = $batches->where('quantity_remaining', '>', 0);
        $depletedBatches = $batches->where('quantity_remaining', '<=', 0);

        // Strict FIFO Single Source of Truth: Total Stock On Hand is the sum of active FIFO layer remaining quantities
        $totalOnHand = (float) $activeBatches->sum('quantity_remaining');
        $totalValuation = (float) $activeBatches->sum(function ($b) {
            return (float) $b->quantity_remaining * (float) $b->unit_cost;
        });

        // Fetch all production batch usages for this ingredient
        $productionUsages = ProductionActualUsage::with([
            'batch.product',
            'batch.recipe',
            'batch.inventoryLocation',
            'unit',
            'user',
        ])
            ->whereHas('batch', function ($q) use ($business) {
                $q->where('business_id', $business->id);
            })
            ->where('ingredient_product_id', $ingredient->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $totalUsedQty = (float) $productionUsages->sum('actual_qty');
        $totalUsedCost = (float) $productionUsages->sum('total_cost');

        // Auto-sync ProductStock aggregate quantity per location if discrepancy exists
        foreach ($ingredient->stocks as $stock) {
            $locationFifoQty = (float) $activeBatches->where('inventory_location_id', $stock->inventory_location_id)->sum('quantity_remaining');
            if (abs((float)$stock->quantity - $locationFifoQty) > 0.0001) {
                $stock->update(['quantity' => $locationFifoQty]);
            }
        }

        return view('tenant.hotel.ingredients.show_fifo', compact(
            'ingredient',
            'batches',
            'activeBatches',
            'depletedBatches',
            'totalOnHand',
            'totalValuation',
            'productionUsages',
            'totalUsedQty',
            'totalUsedCost'
        ));
    }

    public function storeBulkPurchase(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($business->branches()->where('status', 'active')->first()?->id ?? null));

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'inventory_location_id' => [
                'required',
                'integer',
                Rule::exists('inventory_locations', 'id')->where('business_id', $business->id),
            ],
            'supplier_id'   => ['nullable'],
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'payment_status' => ['required', 'string', Rule::in(['paid', 'unpaid', 'partial'])],
            'payment_method' => ['nullable', 'string'],
            'paid_amount'    => ['nullable', 'numeric', 'min:0'],
            'items'          => ['required', 'array', 'min:1'],
            'items.*.name'   => ['required', 'string', 'max:255'],
            'items.*.quantity'   => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost'  => ['required', 'numeric', 'min:0'],
            'items.*.unit_id'    => ['nullable', 'integer'],
            'items.*.category_id'=> ['nullable', 'integer'],
            'items.*.batch_no'   => ['nullable', 'string', 'max:100'],
            'items.*.expiry_date'=> ['nullable', 'date'],
        ]);

        $supplierId = $this->resolveSupplier($request, $business->id, $branchId);

        return DB::transaction(function () use ($validated, $user, $business, $branchId, $supplierId) {
            $locationId = (int) $validated['inventory_location_id'];
            $payStatus  = $validated['payment_status'];
            $payMethod  = $validated['payment_method'] ?? 'cash';
            $inputPaid  = (float) ($validated['paid_amount'] ?? 0);

            // Consolidate/Merge duplicate items by ingredient name
            $consolidatedItems = [];
            foreach ($validated['items'] as $item) {
                $nameKey = mb_strtolower(trim($item['name']));
                $qty = (float) $item['quantity'];
                $unitCost = (float) $item['unit_cost'];
                $rowTotal = $qty * $unitCost;

                if (isset($consolidatedItems[$nameKey])) {
                    $oldQty   = $consolidatedItems[$nameKey]['quantity'];
                    $oldTotal = $consolidatedItems[$nameKey]['total_cost'];

                    $newQty   = $oldQty + $qty;
                    $newTotal = $oldTotal + $rowTotal;
                    $newCost  = $newQty > 0 ? ($newTotal / $newQty) : $unitCost;

                    $consolidatedItems[$nameKey]['quantity']   = $newQty;
                    $consolidatedItems[$nameKey]['unit_cost']  = $newCost;
                    $consolidatedItems[$nameKey]['total_cost'] = $newTotal;
                } else {
                    $consolidatedItems[$nameKey] = [
                        'name'        => trim($item['name']),
                        'quantity'    => $qty,
                        'unit_cost'   => $unitCost,
                        'total_cost'  => $rowTotal,
                        'unit_id'     => !empty($item['unit_id']) ? (int)$item['unit_id'] : null,
                        'category_id' => !empty($item['category_id']) ? (int)$item['category_id'] : null,
                        'batch_no'    => !empty($item['batch_no']) ? strtoupper(trim($item['batch_no'])) : null,
                        'expiry_date' => $item['expiry_date'] ?? null,
                    ];
                }
            }

            $itemsData = array_values($consolidatedItems);
            $totalSubtotal = array_sum(array_column($itemsData, 'total_cost'));

            // Determine actual paid amount
            $actualPaid = 0.00;
            if ($payStatus === 'paid') {
                $actualPaid = $totalSubtotal;
            } elseif ($payStatus === 'partial') {
                $actualPaid = min($inputPaid, $totalSubtotal);
            }

            $dueAmount = max(0, $totalSubtotal - $actualPaid);
            $purchaseNo = 'PUR-BLK-' . date('Ymd') . '-' . strtoupper(Str::random(5));

            // Create Background Purchase Record
            $purchase = Purchase::create([
                'business_id'   => $business->id,
                'branch_id'     => $branchId,
                'supplier_id'   => $supplierId,
                'purchase_no'   => $purchaseNo,
                'purchase_date' => now(),
                'subtotal'      => $totalSubtotal,
                'discount'      => 0,
                'tax'           => 0,
                'total'         => $totalSubtotal,
                'paid_amount'   => $actualPaid,
                'due_amount'    => $dueAmount,
                'status'        => $payStatus,
                'note'          => "Bulk kitchen stock purchase ({$purchaseNo})",
                'created_by'    => $user->id,
            ]);

            // Create Payment if paid > 0
            if ($actualPaid > 0) {
                Payment::create([
                    'business_id'  => $business->id,
                    'branch_id'    => $branchId,
                    'payable_type' => Purchase::class,
                    'payable_id'   => $purchase->id,
                    'amount'       => $actualPaid,
                    'payment_date' => now(),
                    'method'       => $payMethod,
                    'reference_no' => $purchaseNo,
                    'note'         => "Payment for bulk stock purchase {$purchaseNo}",
                    'received_by'  => $user->id,
                ]);
            }

            $createdCount = 0;
            $receivedCount = 0;

            foreach ($itemsData as $idx => $row) {
                $ingredientName = $row['name'];

                // Find or auto-create Product / Ingredient
                $ingredient = Product::where('business_id', $business->id)
                    ->where(function ($q) use ($ingredientName) {
                        $q->where('name', $ingredientName)
                          ->orWhere('sku', $ingredientName);
                    })
                    ->first();

                if (!$ingredient) {
                    $generatedSku = 'ING-' . strtoupper(substr(md5(uniqid($ingredientName, true)), 0, 6));
                    $ingredient = Product::create([
                        'business_id'       => $business->id,
                        'branch_id'         => $branchId,
                        'name'              => $ingredientName,
                        'sku'               => $generatedSku,
                        'category_id'       => $row['category_id'],
                        'unit_id'           => $row['unit_id'],
                        'product_type'      => Product::TYPE_INGREDIENT,
                        'buy_price'         => $row['unit_cost'],
                        'sell_price'        => 0.00,
                        'stock_alert_level' => 5.00,
                        'is_service'        => false,
                        'track_inventory'   => true,
                        'status'            => 'active',
                    ]);
                    $createdCount++;
                } else {
                    if ($row['unit_cost'] > 0) {
                        $ingredient->update(['buy_price' => $row['unit_cost']]);
                    }
                }

                // Create PurchaseItem
                $purchaseItem = PurchaseItem::create([
                    'business_id'   => $business->id,
                    'branch_id'     => $branchId,
                    'purchase_id'   => $purchase->id,
                    'product_id'    => $ingredient->id,
                    'quantity'      => $row['quantity'],
                    'remaining_qty' => $row['quantity'],
                    'buy_price'     => $row['unit_cost'],
                    'subtotal'      => $row['total_cost'],
                ]);

                // Create FIFO Stock Batch
                $batchNo = $row['batch_no'] ?: ('BAT-' . date('Ymd') . '-' . sprintf('%03d', $idx + 1) . '-' . strtoupper(Str::random(3)));

                InventoryStockBatch::create([
                    'business_id'           => $business->id,
                    'branch_id'             => $branchId,
                    'inventory_location_id' => $locationId,
                    'product_id'            => $ingredient->id,
                    'purchase_id'           => $purchase->id,
                    'purchase_item_id'      => $purchaseItem->id,
                    'batch_no'              => $batchNo,
                    'quantity_received'     => $row['quantity'],
                    'quantity_remaining'    => $row['quantity'],
                    'unit_cost'             => $row['unit_cost'],
                    'total_cost'            => $row['total_cost'],
                    'received_at'           => now(),
                    'expiry_date'           => $row['expiry_date'],
                    'created_by'            => $user->id,
                    'updated_by'            => $user->id,
                ]);

                // Update or Create ProductStock
                $productStock = ProductStock::firstOrCreate([
                    'business_id'           => $business->id,
                    'branch_id'             => $branchId,
                    'inventory_location_id' => $locationId,
                    'product_id'            => $ingredient->id,
                ], [
                    'quantity'          => 0,
                    'reserved_quantity' => 0,
                    'average_cost'      => $row['unit_cost'],
                ]);

                $beforeQty = (float) $productStock->quantity;
                $afterQty  = $beforeQty + $row['quantity'];

                $productStock->quantity = $afterQty;
                $productStock->average_cost = $row['unit_cost'];
                $productStock->save();

                // Record StockMovement
                StockMovement::create([
                    'business_id'     => $business->id,
                    'branch_id'       => $branchId,
                    'product_id'      => $ingredient->id,
                    'type'            => 'purchase',
                    'reference_type'  => Purchase::class,
                    'reference_id'    => $purchase->id,
                    'quantity'        => $row['quantity'],
                    'before_quantity' => $beforeQty,
                    'after_quantity'  => $afterQty,
                    'unit_cost'       => $row['unit_cost'],
                    'total_cost'      => $row['total_cost'],
                    'note'            => "Bulk stock purchase batch {$batchNo}",
                    'created_by'      => $user->id,
                ]);

                $receivedCount++;
            }

            $msg = "Bulk stock purchase successfully recorded ({$purchaseNo})! Received {$receivedCount} stock batches.";
            if ($createdCount > 0) {
                $msg .= " Automatically registered {$createdCount} new ingredient(s) into catalog.";
            }

            return redirect()->route('tenant.hotel.ingredients.index')->with('success', $msg);
        });
    }

    /**
     * Resolve existing supplier or auto-register new supplier on the fly.
     */
    private function resolveSupplier(Request $request, int $businessId, ?int $branchId): ?int
    {
        $supplierInput = trim($request->input('supplier_name') ?: ($request->input('supplier_id') ?: ''));

        if (empty($supplierInput)) {
            return null;
        }

        if (is_numeric($supplierInput)) {
            $existing = Supplier::where('business_id', $businessId)->where('id', (int)$supplierInput)->first();
            if ($existing) {
                return $existing->id;
            }
        }

        $supplier = Supplier::where('business_id', $businessId)
            ->where(function ($q) use ($supplierInput) {
                $q->where('name', $supplierInput)
                  ->orWhere('id', $supplierInput);
            })
            ->first();

        if (!$supplier) {
            $supplier = Supplier::create([
                'business_id' => $businessId,
                'branch_id'   => $branchId,
                'name'        => $supplierInput,
                'status'      => 'active',
            ]);
        }

        return $supplier->id;
    }
}
