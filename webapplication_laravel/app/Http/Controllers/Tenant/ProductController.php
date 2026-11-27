<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\StockFlowKP\ProductUnitSettings;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index()
    {
        return redirect()->route('tenant.inventory.index');
    }

    public function create(Request $request)
    {
        $business = auth()->user()->business;
        $branchId = $request->get('branch_id');

        $branches = $business->branches()->get();

        if (!$branchId && $branches->count() === 1) {
            $branchId = $branches->first()->id;
        }

        if ($branchId && !$branches->contains('id', (int) $branchId)) {
            abort(403, 'Invalid branch selected.');
        }

        $categories = Category::where('business_id', $business->id)->get();
        $units = Unit::where('business_id', $business->id)->get();
        $selectedBranch = $branches->firstWhere('id', (int) $branchId);

        return view('tenant.products.create', compact(
            'categories',
            'units',
            'branches',
            'selectedBranch',
            'branchId'
        ));
    }

    public function store(Request $request)
    {
        $business = auth()->user()->business;

        $request->merge([
            'barcode' => filled($request->input('barcode')) ? trim($request->input('barcode')) : null,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'new_category_name' => 'nullable|string|max:255',
            'branch_id' => 'required|exists:branches,id',
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('business_id', $business->id)],
            'new_unit_name' => 'nullable|string|max:255',
            'new_unit_short_name' => 'nullable|string|max:10',
            'sku' => 'nullable|string|max:100|unique:products,sku',
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'stock_alert_level' => 'nullable|numeric|min:0',
            'initial_stock' => 'nullable|numeric|min:0',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,avif,ico,tif,tiff,heic,heif|max:5120',
            'description' => 'nullable|string',
            'is_service' => 'nullable|boolean',
            'status' => 'required|in:active,inactive',
        ]);

        $validated += $request->validate(['track_serials' => 'sometimes|boolean', 'serial_entries' => 'nullable|string|max:2100000']);
        $validated += $request->validate(ProductUnitSettings::rules($business->id));

        return DB::transaction(function () use ($request, $business, $validated) {
            if ($request->filled('new_category_name')) {
                $category = Category::firstOrCreate([
                    'business_id' => $business->id,
                    'name' => $request->new_category_name,
                ]);

                $validated['category_id'] = $category->id;
            }

            if ($request->filled('new_unit_name')) {
                $unit = Unit::firstOrCreate([
                    'business_id' => $business->id,
                    'name' => $request->new_unit_name,
                ], [
                    'short_name' => $request->new_unit_short_name ?: Str::upper(substr($request->new_unit_name, 0, 3)),
                ]);

                $validated['unit_id'] = $unit->id;
            }

            if (empty($validated['category_id'])) {
                return back()->withInput()->with('error', 'The category field is required unless you provide a new one.');
            }

            if (empty($validated['unit_id'])) {
                return back()->withInput()->with('error', 'The unit field is required unless you provide a new one.');
            }

            $validated['business_id'] = $business->id;
            $validated['slug'] = Str::slug($validated['name']) . '-' . Str::random(5);
            $validated['is_service'] = (bool) ($validated['is_service'] ?? false);

            // Automatically generate unique SKU. Barcode is scanner-friendly, but still has a fallback.
            $validated['sku'] = $this->generateUniqueSku();
            $validated['barcode'] = filled($validated['barcode'] ?? null)
                ? trim($validated['barcode'])
                : $this->generateUniqueBarcode();

            if ($request->hasFile('image')) {
                $validated['image'] = $request->file('image')->store('products', 'public');
            }

            $validated = ProductUnitSettings::prepare($validated);
            $validated = app(\App\Services\StockFlowKP\SerialTrackingService::class)->productSettings($business, $validated);
            $serialEntries = $validated['serial_entries'] ?? null;
            unset($validated['serial_entries']);
            $initialStock = (float) ($validated['initial_stock'] ?? 0);

            unset(
                $validated['initial_stock'],
                $validated['new_category_name'],
                $validated['new_unit_name'],
                $validated['new_unit_short_name']
            );

            $product = Product::create($validated);

            if ($initialStock > 0 && !$product->is_service) {
                app(\App\Services\StockFlowKP\StockService::class)->setOpeningStock(
                    $product, $initialStock, (float) $product->buy_price,
                    $product->track_serials ? app(\App\Services\StockFlowKP\SerialTrackingService::class)->entries($serialEntries) : null
                );
            }

            app(\App\Services\StockFlowKP\StockService::class)
                ->getOrCreateStock($product->id, $product->branch_id, $business->id)
                ->update([
                    'is_stock_correct' => true,
                    'stock_checked_at' => now(),
                    'stock_checked_by' => auth()->id(),
                ]);

            if ($request->has('redirect_route')) {
                return redirect()->route($request->input('redirect_route'), ['branch_id' => $product->branch_id])
                    ->with('success', 'Product created successfully.');
            }

            return redirect()
                ->route('tenant.inventory.index', ['branch_id' => $product->branch_id])
                ->with('success', 'Product created successfully.');
        });
    }

    public function quickStore(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_purchases')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $request->merge([
            'barcode' => filled($request->input('barcode')) ? trim($request->input('barcode')) : null,
        ]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('business_id', $business->id)],
            'unit_id' => ['required', Rule::exists('units', 'id')->where('business_id', $business->id)],
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('business_id', $business->id)],
            'buy_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->where('business_id', $business->id),
            ],
        ]);

        $validated += $request->validate(['track_serials' => 'sometimes|boolean']);
        $validated = app(\App\Services\StockFlowKP\SerialTrackingService::class)->productSettings($business, $validated);
        $validated['business_id'] = $business->id;
        $validated['slug'] = Str::slug($validated['name']) . '-' . Str::random(5);
        $validated['sku'] = $this->generateUniqueSku();
        $validated['barcode'] = filled($validated['barcode'] ?? null)
            ? trim($validated['barcode'])
            : $this->generateUniqueBarcode();
        $validated['is_service'] = false;
        $validated['status'] = 'active';
        $validated = ProductUnitSettings::prepare($validated);

        $product = Product::create($validated)->load(['unit', 'purchaseUnit']);

        return response()->json([
            'product' => [
                'track_serials' => (bool) $product->track_serials,
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'buy_price' => (float) $product->buy_price,
                'sell_price' => (float) $product->sell_price,
                'unit_id' => $product->unit_id,
                'unit_name' => $product->unit->name,
                'unit_short_name' => $product->unit->short_name,
                'allows_decimal' => $product->acceptsDecimalQuantity(),
                'purchase_unit_id' => $product->purchase_unit_id,
                'purchase_unit_name' => $product->purchaseUnit?->name,
                'purchase_unit_short_name' => $product->purchaseUnit?->short_name,
                'purchase_unit_factor' => (float) $product->purchase_unit_factor,
            ],
        ], 201);
    }

    public function edit(Request $request, Product $product)
    {
        $business = auth()->user()->business;

        abort_if($product->business_id !== $business->id, 403);

        $branchId = $request->get('branch_id') ?: session('branch_id') ?: $product->branch_id;
        $branches = $business->branches;
        if ($branchId && !$branches->contains('id', (int) $branchId)) {
            abort(403, 'Invalid branch selected.');
        }
        $branchId = $branchId ?: $product->branch_id;

        $activeBatchBuyPrice = $product->purchaseItems()
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->where('purchase_items.business_id', $business->id)
            ->where('purchase_items.branch_id', $branchId)
            ->where('purchase_items.remaining_qty', '>', 0)
            ->where('purchases.store_status', 'active')
            ->orderByDesc('purchases.purchase_date')
            ->orderByDesc('purchase_items.id')
            ->value('purchase_items.buy_price');
        $product->active_batch_buy_price = $activeBatchBuyPrice ?? $product->buy_price;

        $categories = Category::where('business_id', $business->id)->get();
        $units = Unit::where('business_id', $business->id)->get();

        $product->load(['stocks.branch', 'unit']);

        $product->load('galleryImages');
        return view('tenant.products.edit', compact('product', 'categories', 'units', 'branches'));
    }

    public function update(Request $request, Product $product)
    {
        $business = auth()->user()->business;

        $bizId = (int) ($business?->id ?? auth()->user()->business_id);
        $prodBizId = (int) ($product->business_id ?? $product->branch?->business_id);
        abort_if($bizId && $prodBizId && $prodBizId !== $bizId, 403);

        $request->merge([
            'barcode' => filled($request->input('barcode')) ? trim($request->input('barcode')) : null,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'branch_id' => 'required|exists:branches,id',
            'unit_id' => ['required', Rule::exists('units', 'id')->where('business_id', $business->id)],
            'sku' => 'nullable|string|max:100|unique:products,sku,' . $product->id,
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')
                    ->ignore($product->id)
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'sell_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'stock_alert_level' => 'nullable|numeric|min:0',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,avif,ico,tif,tiff,heic,heif|max:5120',
            'description' => 'nullable|string',
            'is_service' => 'nullable|boolean',
            'status' => 'required|in:active,inactive',
        ]);

        $validated += $request->validate(['track_serials' => 'sometimes|boolean']);
        $validated += $request->validate(ProductUnitSettings::rules($business->id));
        $validated = ProductUnitSettings::prepare($validated, $product);
        $validated = app(\App\Services\StockFlowKP\SerialTrackingService::class)->productSettings($business, $validated, $product);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $validated['is_service'] = (bool) ($validated['is_service'] ?? false);
        $validated['barcode'] = filled($validated['barcode'] ?? null) ? trim($validated['barcode']) : null;

        if (array_key_exists('wholesale_price', $validated)) {
            $validated['wholesale_price'] = ($validated['wholesale_price'] !== null && $validated['wholesale_price'] !== '')
                ? (float) $validated['wholesale_price']
                : null;
        } else {
            unset($validated['wholesale_price']);
        }

        $product->update($validated);

        if ($request->has('redirect_route')) {
            return redirect()->route($request->input('redirect_route'), ['branch_id' => $product->branch_id])
                ->with('success', 'Product updated successfully.');
        }

        return redirect()
            ->route('tenant.inventory.index', ['branch_id' => $product->branch_id])
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Request $request, Product $product)
    {
        $business = auth()->user()->business;

        abort_if($product->business_id !== $business->id, 403);

        $branchId = $request->get('branch_id', $product->branch_id);

        $isHardDeleted = \App\Http\Controllers\Tenant\InventoryController::deleteProductSafely($product);

        $msg = $isHardDeleted
            ? 'Product deleted successfully.'
            : "Bidhaa '{$product->name}' ina historia ya mauzo. Imewekwa INACTIVE na kuondolewa kwenye active inventory list.";

        if ($request->has('redirect_route')) {
            return redirect()->route($request->input('redirect_route'), ['branch_id' => $branchId])
                ->with('success', $msg);
        }

        return redirect()
            ->route('tenant.inventory.index', ['branch_id' => $branchId])
            ->with('success', $msg);
    }

    protected function generateOpeningPurchaseNumber(int $businessId, int $productId): string
    {
        return 'OPEN-' . $businessId . '-' . $productId . '-' . now()->format('YmdHis');
    }

    /**
     * Generate a unique SKU code on database level.
     */
    private function generateUniqueSku(): string
    {
        do {
            $sku = 'SKU-' . strtoupper(Str::random(8));
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }

    /**
     * Generate a unique Barcode number on database level.
     */
    private function generateUniqueBarcode(): string
    {
        do {
            $barcode = '89' . random_int(1000000000, 9999999999);
        } while (Product::where('barcode', $barcode)->exists());

        return $barcode;
    }
}
