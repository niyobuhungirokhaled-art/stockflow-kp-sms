<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Services\StockFlowKP\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function index(Request $request): JsonResponse
    {

        $user = auth()->user();

        try {
            $query = Product::query()
                ->where('business_id', $user->business_id)
                ->when($user->branch_id, fn($q) => $q->where('branch_id', $user->branch_id))
                ->with(['category', 'unit', 'branch']);

            // Optional filtering by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Optional filtering by category
            if ($request->has('category_id')) {
                $query->where('category_id', $request->category_id);
                Log::info('📋 PRODUCTS: Filtering by category', ['category_id' => $request->category_id]);
            }

            // Optional filtering by name (exact)
            if ($request->has('name')) {
                $query->where('name', $request->name);
            }

            // Optional filtering by SKU
            if ($request->has('sku')) {
                $query->where('sku', $request->sku);
            }

            // Optional filtering by barcode
            if ($request->has('barcode')) {
                $query->where('barcode', $request->barcode);
            }

            // Optional filtering by is_service
            if ($request->has('is_service')) {
                $query->where('is_service', $request->boolean('is_service'));
            }

            $products = $query
                ->latest()
                ->get();

            return response()->json([
                'message' => 'Products retrieved successfully',
                'count'   => $products->count(),
                'data'    => $products,
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'message' => 'Error retrieving products',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show a specific product.
     */
    public function show($id): JsonResponse
    {

        try {
            $user = auth()->user();

            $product = Product::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->with(['category', 'unit', 'branch', 'stocks'])
                ->firstOrFail();

            return response()->json([
                'message' => 'Product retrieved successfully',
                'data'    => $product,
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'message' => 'Product not found',
                'error'   => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Create a new product.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'category_id'       => [
                'nullable',
                Rule::exists('categories', 'id')->where(function ($query) {
                    $query->where('business_id', auth()->user()->business_id);
                }),
            ],
            'unit_id'           => 'nullable|exists:units,id',
            'branch_id'         => 'nullable|exists:branches,id',
            'name'              => 'required|string|max:255|unique:products,name,NULL,id,business_id,' . auth()->user()->business_id,
            'sku'               => 'nullable|string|max:255|unique:products,sku,NULL,id,business_id,' . auth()->user()->business_id,
            'barcode'           => 'nullable|string|max:255|unique:products,barcode,NULL,id,business_id,' . auth()->user()->business_id,
            'buy_price'         => 'numeric|min:0',
            'sell_price'        => 'numeric|min:0',
            'wholesale_price'   => 'nullable|numeric|min:0',
            'stock_alert_level' => 'numeric|min:0',
            'initial_stock'     => 'nullable|numeric|min:0',
            'image'             => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'description'       => 'nullable|string',
            'is_service'        => 'boolean',
            'status'            => 'nullable|in:active,inactive',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $user = auth()->user();

                $imagePath = null;
                if ($request->hasFile('image')) {
                    $imagePath = $request->file('image')->store('products', 'public');
                }

                $product = Product::create([
                    'business_id'       => $user->business_id,
                    'branch_id'         => $request->branch_id ?: $user->branch_id,
                    'category_id'       => $request->category_id,
                    'unit_id'           => $request->unit_id,
                    'name'              => $request->name,
                    'slug'              => $this->generateUniqueSlug($request->name),
                    'sku'               => $request->sku,
                    'barcode'           => $request->barcode,
                    'buy_price'         => $request->buy_price ?? 0,
                    'sell_price'        => $request->sell_price ?? 0,
                    'wholesale_price'   => $request->wholesale_price,
                    'stock_alert_level' => $request->stock_alert_level ?? 0,
                    'image'             => $imagePath,
                    'description'       => $request->description,
                    'is_service'        => $request->is_service ?? false,
                    'status'            => $request->status ?? 'active',
                ]);

                $initialStock = (float) ($request->initial_stock ?? 0);
                if ($initialStock > 0 && ! $product->is_service) {
                    $openingSubtotal = $initialStock * (float) $product->buy_price;
                    $purchase        = Purchase::create([
                        'business_id'   => $user->business_id,
                        'branch_id'     => $product->branch_id,
                        'supplier_id'   => null,
                        'purchase_no'   => $this->generateOpeningPurchaseNumber($user->business_id, $product->id),
                        'purchase_date' => now()->toDateString(),
                        'subtotal'      => $openingSubtotal,
                        'discount'      => 0,
                        'tax'           => 0,
                        'total'         => $openingSubtotal,
                        'paid_amount'   => $openingSubtotal,
                        'due_amount'    => 0,
                        'status'        => 'paid',
                        'note'          => 'Opening stock generated automatically during product creation via API.',
                        'created_by'    => $user->id,
                    ]);

                    PurchaseItem::create([
                        'purchase_id'   => $purchase->id,
                        'product_id'    => $product->id,
                        'business_id'   => $user->business_id,
                        'branch_id'     => $product->branch_id,
                        'quantity'      => $initialStock,
                        'remaining_qty' => $initialStock,
                        'buy_price'     => $product->buy_price,
                        'sell_price'    => $product->sell_price,
                        'subtotal'      => $openingSubtotal,
                    ]);

                    ProductStock::updateOrCreate(
                        [
                            'business_id' => $user->business_id,
                            'branch_id'   => $product->branch_id,
                            'product_id'  => $product->id,
                        ],
                        [
                            'quantity' => $initialStock, // Set directly for the first time
                        ]
                    );

                    $currentStock = ProductStock::where('business_id', $user->business_id)
                        ->where('branch_id', $product->branch_id)
                        ->where('product_id', $product->id)
                        ->value('quantity');

                    StockMovement::create([
                        'business_id'     => $user->business_id,
                        'branch_id'       => $product->branch_id,
                        'product_id'      => $product->id,
                        'type'            => 'opening_stock',
                        'reference_type'  => Purchase::class,
                        'reference_id'    => $purchase->id,
                        'quantity'        => $initialStock,
                        'before_quantity' => 0,
                        'after_quantity'  => $currentStock,
                        'unit_cost'       => $product->buy_price,
                        'total_cost'      => $openingSubtotal,
                        'note'            => 'Opening stock',
                        'created_by'      => $user->id,
                    ]);
                }

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Product created successfully',
                    'data'    => $product->load('category', 'unit', 'branch', 'stocks'),
                ], 201);
            });
        } catch (\Exception $e) {

            return response()->json([
                'status'  => 'error',
                'message' => 'Could not create product. Please try again.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update a product.
     */
    public function update(Request $request, $id): JsonResponse
    {

        $validator = Validator::make($request->all(), [
            'category_id'       => 'nullable|exists:categories,id',
            'unit_id'           => 'nullable|exists:units,id',
            'branch_id'         => 'nullable|exists:branches,id',
            'name'              => 'required|string|max:255|unique:products,name,' . $id . ',id,business_id,' . auth()->user()->business_id,
            'sku'               => 'nullable|string|max:255|unique:products,sku,' . $id . ',id,business_id,' . auth()->user()->business_id,
            'barcode'           => 'nullable|string|max:255|unique:products,barcode,' . $id . ',id,business_id,' . auth()->user()->business_id,
            'buy_price'         => 'numeric|min:0',
            'sell_price'        => 'numeric|min:0',
            'wholesale_price'   => 'nullable|numeric|min:0',
            'stock_alert_level' => 'numeric|min:0',
            'image'             => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'description'       => 'nullable|string',
            'is_service'        => 'boolean',
            'status'            => 'in:active,inactive',
        ]);

        try {
            $user = auth()->user();

            $product = Product::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            // Validate that the category belongs to the user's business (if provided)
            if ($request->category_id) {
                $category = \App\Models\Category::where('id', $request->category_id)
                    ->where('business_id', $user->business_id)
                    ->first();

                if (! $category) {
                    return response()->json([
                        'message' => 'Invalid category selected',
                    ], 422);
                }
            }

            $product->update([
                'branch_id'         => $request->branch_id ?: $product->branch_id,
                'category_id'       => $request->category_id,
                'unit_id'           => $request->unit_id,
                'name'              => $request->name,
                'sku'               => $request->sku,
                'barcode'           => $request->barcode,
                'buy_price'         => $request->buy_price ?? $product->buy_price,
                'sell_price'        => $request->sell_price ?? $product->sell_price,
                'wholesale_price'   => $request->wholesale_price,
                'stock_alert_level' => $request->stock_alert_level ?? $product->stock_alert_level,
                'description'       => $request->description,
                'is_service'        => $request->is_service ?? $product->is_service,
                'status'            => $request->status ?? $product->status,
            ]);

            // Only update image path if a string is provided (e.g. to clear it)
            if ($request->has('image') && ! $request->hasFile('image')) {
                $product->update(['image' => $request->image]);
            }

            if ($request->hasFile('image')) {
                // Delete old image if exists
                if ($product->image) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($product->image);
                }
                $product->update([
                    'image' => $request->file('image')->store('products', 'public'),
                ]);
            }

            return response()->json([
                'message' => 'Product updated successfully',
                'data'    => $product->load('category', 'unit', 'branch'),
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'message' => 'Error updating product',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a product.
     */
    public function destroy($id): JsonResponse
    {
        Log::info('📋 PRODUCT: Deleting product', [
            'product_id' => $id,
            'user_id'    => auth()->id(),
        ]);

        try {
            $user = auth()->user();

            $product = Product::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $product->delete();

            return response()->json([
                'message' => 'Product deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ PRODUCT: Error deleting product', [
                'product_id' => $id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error deleting product',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate a unique slug for the product.
     */
    /**
     * Adjust stock for a product.
     */
    public function adjustStock(Request $request, Product $product): JsonResponse
    {

        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'type'      => 'required|in:add,reduce',
            'quantity'  => 'required|numeric|gt:0',
            'note'      => 'nullable|string|max:255',
            'buy_price' => 'nullable|numeric|min:0', // used for 'add'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        if (! $user || $product->business_id != $user->business_id) {

            return response()->json(['message' => 'Unauthorized'], 403);
        }

        try {
            if ($request->type === 'add') {
                $this->stockService->addStock(
                    product: $product,
                    quantity: $request->quantity,
                    cost: $request->buy_price ?? $product->buy_price,
                    type: 'adjustment_add',
                    note: $request->note,
                    branchId: $request->branch_id
                );
            } else {
                $this->stockService->reduceStock(
                    product: $product,
                    quantity: $request->quantity,
                    type: 'adjustment_reduce',
                    note: $request->note,
                    branchId: $request->branch_id
                );
            }

            // Reload product with stocks
            $product->load(['category', 'unit', 'branch', 'stocks' => function ($q) use ($request) {
                $q->where('branch_id', $request->branch_id);
            }]);

            return response()->json([
                'message' => 'Stock adjusted successfully',
                'data'    => $product,
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'message' => 'Error adjusting stock',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get stock movements for a product.
     */
    public function stockMovements(Request $request, Product $product): JsonResponse
    {
        $user = $request->user();
        try {
            $movements = \App\Models\StockMovement::query()
                ->where('product_id', $product->id)
                ->where('business_id', $user->business_id)
                ->when($request->branch_id, fn($q) => $q->where('branch_id', $request->branch_id))
                ->with(['creator:id,name', 'branch:id,name', 'reference'])
                ->latest()
                ->paginate($request->per_page ?? 20);

            return response()->json([
                'message' => 'Stock movements retrieved successfully',
                'data'    => $movements,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving stock movements',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    private function generateUniqueSlug(string $name): string
    {
        $slug         = Str::slug($name);
        $originalSlug = $slug;
        $counter      = 1;

        // Check if slug exists globally and increment counter if needed
        while (Product::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
    protected function generateOpeningPurchaseNumber(int $businessId, int $productId): string
    {
        return 'OPEN-' . $businessId . '-' . $productId . '-' . now()->format('YmdHis');
    }
}
