<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\ProductDescription;
use App\Models\StockMovement;
use App\Services\StockFlowKP\StockService;
use App\Services\StockFlowKP\ProductUnitSettings;
use App\Services\StockFlowKP\SerialTrackingService;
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
            $branchId = $request->get('branch_id') ?: ($user->isBusinessOwner() ? null : $user->branch_id);

            $stockSubQuery = DB::table('product_stocks')
                ->select(
                    'product_id',
                    DB::raw('SUM(quantity) as available_stock')
                )
                ->where('business_id', $user->business_id)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->groupBy('product_id');

            // 1. Active Batch Price Subquery (matching Web Inventory)
            $activeBatchPriceSubQuery = DB::table('purchase_items')
                ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
                ->selectRaw('COALESCE(purchase_items.stock_buy_price, purchase_items.buy_price)')
                ->whereColumn('purchase_items.product_id', 'products.id')
                ->where('purchase_items.business_id', $user->business_id)
                ->when($branchId, fn($bQ) => $bQ->where('purchase_items.branch_id', $branchId))
                ->where('purchase_items.remaining_qty', '>', 0)
                ->where('purchases.store_status', 'active')
                ->orderByDesc('purchases.purchase_date')
                ->orderByDesc('purchase_items.id')
                ->limit(1);

            // 2. WAC Subquery based on active FIFO purchase_items batches
            $wacSubQuery = DB::table('purchase_items')
                ->select(
                    'product_id',
                    DB::raw('SUM(remaining_qty * COALESCE(stock_buy_price, buy_price)) / NULLIF(SUM(remaining_qty), 0) as wac_price')
                )
                ->where('business_id', $user->business_id)
                ->when($branchId, fn($bQ) => $bQ->where('branch_id', $branchId))
                ->where('remaining_qty', '>', 0)
                ->groupBy('product_id');

            $query = Product::query()
                ->select('products.*')
                ->selectRaw('COALESCE(stocks.available_stock, 0) as available_stock')
                ->selectRaw('COALESCE(wac.wac_price, products.buy_price) as average_buy_price')
                ->addSelect([
                    'active_batch_buy_price' => $activeBatchPriceSubQuery,
                ])
                ->leftJoinSub($stockSubQuery, 'stocks', 'products.id', '=', 'stocks.product_id')
                ->leftJoinSub($wacSubQuery, 'wac', 'products.id', '=', 'wac.product_id')
                ->where('products.business_id', $user->business_id)
                ->where('products.status', 'active')
                ->where(function ($typeQuery) {
                    $typeQuery->whereNull('products.product_type')
                        ->orWhere('products.product_type', '!=', 'ingredient');
                })
                ->when($branchId, function ($q) use ($branchId) {
                    $q->where(function ($sub) use ($branchId) {
                        $sub->where('products.branch_id', $branchId)
                            ->orWhereExists(function ($existsQuery) use ($branchId) {
                                $existsQuery->select(DB::raw(1))
                                    ->from('product_stocks')
                                    ->whereColumn('product_stocks.product_id', 'products.id')
                                    ->where('product_stocks.branch_id', $branchId)
                                    ->where('product_stocks.quantity', '>', 0);
                            });
                    });
                })
                ->with(['category', 'unit', 'purchaseUnit', 'branch', 'descriptions', 'stocks']);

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
                ->get()
                ->map(function ($product) {
                    $effectiveBuyPrice = (float) (
                        $product->active_batch_buy_price ??
                        $product->average_buy_price ??
                        $product->buy_price ??
                        0
                    );
                    $product->buy_price = $effectiveBuyPrice;
                    $product->active_batch_buy_price = $effectiveBuyPrice;
                    return $product;
                });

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
                ->with(['category', 'unit', 'purchaseUnit', 'branch', 'stocks', 'descriptions'])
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
            'unit_id'           => ['nullable', Rule::exists('units', 'id')->where('business_id', auth()->user()->business_id)],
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
            'track_serials'      => 'sometimes|boolean',
            'serial_entries'     => 'nullable|string|max:2100000',
            'is_service'        => 'boolean',
            'status'            => 'nullable|in:active,inactive',
        ]);

        $validator->validate();
        $request->validate(ProductUnitSettings::rules(auth()->user()->business_id));

        try {
            return DB::transaction(function () use ($request) {
                $user = auth()->user();

                $measurement = app(SerialTrackingService::class)->productSettings(
                    $user->business, ProductUnitSettings::prepare($request->all())
                );

                $imagePath = null;
                if ($request->hasFile('image')) {
                    $imagePath = $request->file('image')->store('products', 'public');
                }

                $product = Product::create([
                    'business_id'       => $user->business_id,
                    'branch_id'         => $request->branch_id ?: $user->branch_id,
                    'category_id'       => $request->category_id,
                    'unit_id'           => $measurement['unit_id'] ?? null,
                    'purchase_unit_id' => $measurement['purchase_unit_id'],
                    'purchase_unit_factor' => $measurement['purchase_unit_factor'],
                    'purchase_unit_sell_price' => $measurement['purchase_unit_sell_price'],
                    'allows_decimal' => $measurement['allows_decimal'],
                    'track_serials' => $measurement['track_serials'],
                    'track_inventory' => $measurement['track_inventory'] ?? true,
                    'name'              => $request->name,
                    'slug'              => $this->generateUniqueSlug($request->name),
                    'sku'               => $request->sku,
                    'barcode'           => $request->barcode,
                    'buy_price'         => $request->buy_price ?? 0,
                    'sell_price'        => $request->sell_price ?? 0,
                    'wholesale_price'   => $request->wholesale_price,
                    'stock_alert_level' => $measurement['stock_alert_level'] ?? 0,
                    'image'             => $imagePath,
                    'description'       => $request->description,
                    'is_service'        => $request->is_service ?? false,
                    'status'            => $request->status ?? 'active',
                ]);

                $initialStock = (float) ($measurement['initial_stock'] ?? 0);
                if ($initialStock > 0 && ! $product->is_service) {
                    app(\App\Services\StockFlowKP\StockService::class)->setOpeningStock(
                        $product, $initialStock, (float) $product->buy_price,
                        $product->track_serials ? app(SerialTrackingService::class)->entries($request->input('serial_entries')) : null
                    );
                }

                $planName = $user->business?->plan?->name ?? 'Starter';
                $isOnlineVisible = filter_var($request->input('is_online_visible'), FILTER_VALIDATE_BOOLEAN);

                $specifications = $request->input('specifications');
                if (is_string($specifications)) {
                    $specifications = json_decode($specifications, true);
                }
                $tags = $request->input('tags');
                if (is_string($tags)) {
                    $tags = json_decode($tags, true);
                }

                $description = ProductDescription::updateOrCreate(
                    [
                        'product_id'  => $product->id,
                        'branch_id'   => $product->branch_id,
                        'business_id' => $product->business_id,
                    ],
                    [
                        'title'             => $request->input('storefront_title') ?? $request->input('title') ?? $product->name,
                        'short_description' => $request->input('short_description') ?? substr($product->description ?? '', 0, 150),
                        'full_description'  => $request->input('full_description') ?? $product->description,
                        'specifications'    => $specifications,
                        'tags'              => $tags,
                        'seo_keywords'      => $request->input('seo_keywords'),
                        'is_online_visible' => $isOnlineVisible,
                        'is_active'         => $request->has('is_active') ? filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN) : true,
                        'created_by'        => $user->id,
                    ]
                );

                if (in_array($planName, ['Professional', 'Enterprise'])) {
                    $imagePaths = [];
                    if ($request->hasFile('images')) {
                        foreach ($request->file('images') as $imgFile) {
                            $imagePaths[] = [
                                'url' => $imgFile->store('products/descriptions', 'public'),
                                'caption' => '',
                            ];
                        }
                    }
                    $description->update(['images' => $imagePaths]);
                }

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Product created successfully',
                    'data'    => $product->load('category', 'unit', 'purchaseUnit', 'branch', 'stocks', 'descriptions'),
                ], 201);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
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
        if (in_array(trim((string) $request->input('sku')), ['', 'N/A', 'null'], true)) {
            $request->merge(['sku' => null]);
        }
        if (in_array(trim((string) $request->input('barcode')), ['', 'N/A', 'null'], true)) {
            $request->merge(['barcode' => null]);
        }

        $businessId = auth()->user()->business_id;
        $branchId = $request->input('branch_id') ?: Product::where('business_id', $businessId)->where('id', $id)->value('branch_id');

        $validator = Validator::make($request->all(), [
            'category_id'       => 'nullable|exists:categories,id',
            'unit_id'           => ['nullable', Rule::exists('units', 'id')->where('business_id', $businessId)],
            'branch_id'         => 'nullable|exists:branches,id',
            'name'              => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'name')
                    ->ignore($id)
                    ->where('business_id', $businessId)
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId)),
            ],
            'sku'               => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'sku')
                    ->ignore($id)
                    ->where('business_id', $businessId)
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId)),
            ],
            'barcode'           => 'nullable|string|max:255',
            'buy_price'         => 'numeric|min:0',
            'sell_price'        => 'numeric|min:0',
            'wholesale_price'   => 'nullable|numeric|min:0',
            'stock_alert_level' => 'numeric|min:0',
            'image'             => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'description'       => 'nullable|string',
            'track_serials'      => 'sometimes|boolean',
            'serial_entries'     => 'nullable|string|max:2100000',
            'is_service'        => 'boolean',
            'status'            => 'in:active,inactive',
        ]);

        $validator->validate();
        $request->validate(ProductUnitSettings::rules($businessId));

        try {
            $user = auth()->user();

            $product = Product::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $requestMeasurement = $request->only([
                'unit_id',
                'purchase_unit_id',
                'purchase_unit_factor',
                'purchase_unit_sell_price',
                'allows_decimal',
                'stock_alert_level',
                'stock_alert_level_unit',
            ]);

            if (empty($requestMeasurement['unit_id']) || (
                (int) $requestMeasurement['unit_id'] !== (int) $product->unit_id &&
                ($product->purchaseItems()->exists() || $product->stocks()->where('quantity', '!=', 0)->exists())
            )) {
                $requestMeasurement['unit_id'] = $product->unit_id;
            }

            $measurement = ProductUnitSettings::prepare(array_replace(
                $product->only(['unit_id', 'purchase_unit_id', 'purchase_unit_factor', 'purchase_unit_sell_price', 'allows_decimal', 'stock_alert_level']),
                $requestMeasurement
            ), $product);

            $measurement = app(SerialTrackingService::class)->productSettings(
                $user->business,
                array_replace($measurement, $request->only(['track_serials', 'is_service'])),
                $product
            );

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

            $cleanBarcode = $request->filled('barcode') ? trim((string) $request->barcode) : $product->barcode;
            if ($cleanBarcode) {
                $this->releaseConflictingBarcode($cleanBarcode, $product->id, $user->business_id);
            }

            $cleanSku = $request->filled('sku') ? trim((string) $request->sku) : $product->sku;
            if ($cleanSku) {
                $skuConflict = Product::where('sku', $cleanSku)->where('id', '!=', $product->id)->exists();
                if ($skuConflict) {
                    $cleanSku = $product->sku;
                }
            }

            $product->update([
                'branch_id'                => $request->branch_id ?: $product->branch_id,
                'category_id'              => $request->category_id ?? $product->category_id,
                'unit_id'                  => $measurement['unit_id'] ?? $product->unit_id,
                'purchase_unit_id'         => $measurement['purchase_unit_id'],
                'purchase_unit_factor'     => $measurement['purchase_unit_factor'],
                'purchase_unit_sell_price' => $measurement['purchase_unit_sell_price'],
                'allows_decimal'           => $measurement['allows_decimal'],
                'track_serials'            => $measurement['track_serials'],
                'track_inventory'          => $measurement['track_inventory'] ?? $product->track_inventory,
                'name'                     => $request->name,
                'sku'                      => $cleanSku,
                'barcode'                  => $cleanBarcode,
                'buy_price'                => $request->buy_price ?? $product->buy_price,
                'sell_price'               => $request->sell_price ?? $product->sell_price,
                'wholesale_price'          => $request->wholesale_price ?? $product->wholesale_price,
                'stock_alert_level'        => $measurement['stock_alert_level'] ?? $product->stock_alert_level,
                'description'              => $request->description ?? $product->description,
                'is_service'               => $request->is_service ?? $product->is_service,
                'status'                   => $request->status ?? $product->status,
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

            $planName = $user->business?->plan?->name ?? 'Starter';
            $description = ProductDescription::where([
                'product_id'  => $product->id,
                'branch_id'   => $product->branch_id,
                'business_id' => $product->business_id,
            ])->first();

            $descriptionData = [
                'title'             => $request->input('storefront_title') ?? $request->input('title') ?? ($description ? $description->title : $product->name),
                'short_description' => $request->input('short_description') ?? ($description ? $description->short_description : substr($product->description ?? '', 0, 150)),
                'full_description'  => $request->input('full_description') ?? ($description ? $description->full_description : $product->description),
                'seo_keywords'      => $request->input('seo_keywords') ?? ($description ? $description->seo_keywords : null),
                'created_by'        => $user->id,
            ];

            if ($request->has('specifications')) {
                $specifications = $request->input('specifications');
                if (is_string($specifications)) {
                    $specifications = json_decode($specifications, true);
                }
                $descriptionData['specifications'] = $specifications;
            }

            if ($request->has('tags')) {
                $tags = $request->input('tags');
                if (is_string($tags)) {
                    $tags = json_decode($tags, true);
                }
                $descriptionData['tags'] = $tags;
            }

            if ($request->has('is_online_visible')) {
                $descriptionData['is_online_visible'] = filter_var($request->input('is_online_visible'), FILTER_VALIDATE_BOOLEAN);
            } else if (!$description) {
                $descriptionData['is_online_visible'] = false;
            }

            if ($request->has('is_active')) {
                $descriptionData['is_active'] = filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN);
            } else if (!$description) {
                $descriptionData['is_active'] = true;
            }

            if ($description) {
                $description->update($descriptionData);
            } else {
                $description = ProductDescription::create(array_merge([
                    'product_id'  => $product->id,
                    'branch_id'   => $product->branch_id,
                    'business_id' => $product->business_id,
                ], $descriptionData));
            }

            $oldImages = $description->images ?? [];
            $normalized = [];
            foreach ($oldImages as $img) {
                if (is_string($img)) {
                    $normalized[] = ['url' => $img, 'caption' => ''];
                } else {
                    $normalized[] = $img;
                }
            }
            $oldImages = $normalized;

            $imagePaths = [];
            if ($request->has('existing_images')) {
                $existing = is_string($request->existing_images) 
                    ? json_decode($request->existing_images, true) 
                    : $request->existing_images;
                if (is_array($existing)) {
                    $imagePaths = array_filter($oldImages, function($img) use ($existing) {
                        $imgUrl = is_array($img) ? ($img['url'] ?? '') : $img;
                        return in_array($imgUrl, $existing);
                    });
                    $imagePaths = array_values($imagePaths);
                }
            } else {
                $imagePaths = $oldImages;
            }

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $imgFile) {
                    $imagePaths[] = [
                        'url' => $imgFile->store('products/descriptions', 'public'),
                        'caption' => '',
                    ];
                }
            }
            $description->update(['images' => $imagePaths]);

            return response()->json([
                'message' => 'Product updated successfully',
                'data'    => $product->load('category', 'unit', 'purchaseUnit', 'branch', 'descriptions'),
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('❌ PRODUCT: Error updating product', [
                'product_id' => $id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error updating product',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dedicated mechanism to quickly & reliably update a product's barcode.
     */
    public function updateBarcode(Request $request, $id = null): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'barcode'    => 'required|string|max:255',
            'product_id' => 'nullable|integer',
            'branch_id'  => 'nullable|integer',
            'sku'        => 'nullable|string|max:255',
            'name'       => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user = auth()->user();
            $targetId = $id ?: $request->input('product_id');
            $branchId = $request->input('branch_id') ?: $user->branch_id;
            $cleanBarcode = trim((string) $request->input('barcode'));

            $product = null;

            if ($targetId) {
                $product = Product::where('business_id', $user->business_id)
                    ->where('id', $targetId)
                    ->first();
            }

            if (! $product && $request->filled('sku') && ! in_array($request->sku, ['N/A', 'null'], true)) {
                $product = Product::where('business_id', $user->business_id)
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->whereRaw('LOWER(sku) = ?', [strtolower(trim((string) $request->sku))])
                    ->first();
            }

            if (! $product && $request->filled('name')) {
                $product = Product::where('business_id', $user->business_id)
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->whereRaw('LOWER(name) = ?', [strtolower(trim((string) $request->name))])
                    ->first();
            }

            if (! $product) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Product not found on server.',
                ], 404);
            }

            DB::transaction(function () use ($product, $cleanBarcode, $user) {
                $this->releaseConflictingBarcode($cleanBarcode, $product->id, $user->business_id);
                $product->update([
                    'barcode' => $cleanBarcode,
                ]);
            });

            Log::info('✅ BARCODE UPDATED', [
                'product_id' => $product->id,
                'name'       => $product->name,
                'barcode'    => $cleanBarcode,
                'user_id'    => $user->id,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Barcode updated successfully',
                'data'    => $product->fresh(['category', 'unit', 'purchaseUnit', 'branch']),
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ BARCODE UPDATE ERROR', [
                'product_id' => $id ?? $request->input('product_id'),
                'barcode'    => $request->input('barcode'),
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Error updating barcode: ' . $e->getMessage(),
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Release any conflicting barcode on other rows so unique index never blocks assigning a scanned barcode.
     */
    protected function releaseConflictingBarcode(string $barcode, int $currentProductId, int $businessId): void
    {
        $conflicts = Product::where('barcode', $barcode)
            ->where('id', '!=', $currentProductId)
            ->get();

        foreach ($conflicts as $conflict) {
            do {
                $replacement = '89' . random_int(1000000000, 9999999999);
            } while (Product::where('barcode', $replacement)->exists());

            $conflict->update(['barcode' => $replacement]);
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
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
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
            'purchase_id' => 'nullable|integer',
            'batch_purchase_id' => 'nullable|integer',
            'purchase_item_id' => 'nullable|integer',
            'purchase_detail_id' => 'nullable|integer',
            'batch_id' => 'nullable|integer',
            'serial_entries' => 'nullable|string|max:2100000',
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
            $purchaseId = $request->integer('purchase_id') ?: $request->integer('batch_purchase_id');
            $purchaseItemId = $request->integer('purchase_item_id') ?: $request->integer('purchase_detail_id') ?: $request->integer('batch_id');

            if ($request->type === 'add' && $product->track_serials) {
                app(SerialTrackingService::class)->addToPurchaseBatch(
                    $product, (int) $request->branch_id, $purchaseItemId, $purchaseId ?: null,
                    (float) $request->quantity, (float) ($request->buy_price ?? $product->buy_price),
                    $request->input('serial_entries'), $request->note, $this->stockService
                );
            } elseif ($request->type === 'add') {
                $this->stockService->addStock(
                    product: $product,
                    quantity: $request->quantity,
                    cost: $request->buy_price ?? $product->buy_price,
                    type: 'adjustment_add',
                    referenceType: $purchaseId ? Purchase::class : null,
                    referenceId: $purchaseId ?: null,
                    note: $request->note,
                    branchId: $request->branch_id,
                    purchaseItemId: $purchaseItemId ?: null
                );
            } else {
                $this->stockService->reduceStock(
                    product: $product,
                    quantity: $request->quantity,
                    type: 'adjustment_reduce',
                    referenceType: $purchaseId ? Purchase::class : null,
                    referenceId: $purchaseId ?: null,
                    note: $request->note,
                    branchId: $request->branch_id,
                    purchaseItemId: $purchaseItemId ?: null
                );
            }

            // Reload product with stocks
            $product->load(['category', 'unit', 'purchaseUnit', 'branch', 'stocks' => function ($q) use ($request) {
                $q->where('branch_id', $request->branch_id);
            }]);

            return response()->json([
                'message' => 'Stock adjusted successfully',
                'data'    => $product->load('stocks', 'category', 'unit'),
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error adjusting stock',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle product online storefront visibility (is_online_visible).
     */
    public function toggleOnlineStatus(Request $request, Product $product): JsonResponse
    {
        $user = $request->user();
        if (!$user || $product->business_id != $user->business_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        try {
            $description = $product->descriptions()->first();
            $isOnline = $request->has('is_online_visible') 
                ? filter_var($request->input('is_online_visible'), FILTER_VALIDATE_BOOLEAN)
                : !($description ? $description->is_online_visible : false);

            if ($description) {
                $description->update(['is_online_visible' => $isOnline]);
            } else {
                ProductDescription::create([
                    'product_id'        => $product->id,
                    'branch_id'         => $product->branch_id,
                    'business_id'       => $product->business_id,
                    'title'             => $product->name,
                    'is_online_visible' => $isOnline,
                    'is_active'         => true,
                    'created_by'        => $user->id,
                ]);
            }

            return response()->json([
                'status'            => 'success',
                'message'           => $isOnline ? 'Product is now visible on Online Storefront' : 'Product hidden from Online Storefront',
                'is_online_visible' => $isOnline,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error updating online status',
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
                ->when($request->start_date, fn($q) => $q->whereDate('created_at', '>=', $request->start_date))
                ->when($request->end_date, fn($q) => $q->whereDate('created_at', '<=', $request->end_date))
                ->when($request->type, function($q) use ($request) {
                    if ($request->type === 'in') {
                        $q->whereIn('type', ['purchase', 'adjustment_add', 'opening_stock', 'return_in', 'sale_return', 'add']);
                    } elseif ($request->type === 'out') {
                        $q->whereIn('type', ['sale', 'internal_use', 'adjustment_reduce', 'waste', 'return_out', 'reduce', 'out']);
                    } else {
                        $q->where('type', $request->type);
                    }
                })
                ->with(['creator:id,name', 'branch:id,name', 'reference', 'allocations.purchaseItem'])
                ->latest()
                ->orderByDesc('id')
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
