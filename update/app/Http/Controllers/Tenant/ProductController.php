<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'new_category_name' => 'nullable|string|max:255',
            'branch_id' => 'required|exists:branches,id',
            'unit_id' => 'nullable|exists:units,id',
            'new_unit_name' => 'nullable|string|max:255',
            'new_unit_short_name' => 'nullable|string|max:10',
            'sku' => 'nullable|string|max:100|unique:products,sku',
            'barcode' => 'nullable|string|max:100',
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'stock_alert_level' => 'nullable|numeric|min:0',
            'initial_stock' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|max:2048',
            'description' => 'nullable|string',
            'is_service' => 'nullable|boolean',
            'status' => 'required|in:active,inactive',
        ]);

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

            if ($request->hasFile('image')) {
                $validated['image'] = $request->file('image')->store('products', 'public');
            }

            $initialStock = (float) ($validated['initial_stock'] ?? 0);

            unset(
                $validated['initial_stock'],
                $validated['new_category_name'],
                $validated['new_unit_name'],
                $validated['new_unit_short_name']
            );

            $product = Product::create($validated);

            if ($initialStock > 0 && !$product->is_service) {
                $openingSubtotal = $initialStock * (float) $product->buy_price;

                $purchase = Purchase::create([
                    'business_id'   => $business->id,
                    'branch_id'     => $product->branch_id,
                    'supplier_id'   => null,
                    'purchase_no'   => $this->generateOpeningPurchaseNumber($business->id, $product->id),
                    'purchase_date' => now()->toDateString(),
                    'subtotal'      => $openingSubtotal,
                    'discount'      => 0,
                    'tax'           => 0,
                    'total'         => $openingSubtotal,
                    'paid_amount'   => $openingSubtotal,
                    'due_amount'    => 0,
                    'status'        => 'paid',
                    'note'          => 'Opening stock generated automatically during product creation.',
                    'created_by'    => auth()->id(),
                ]);

                PurchaseItem::create([
                    'purchase_id'   => $purchase->id,
                    'product_id'    => $product->id,
                    'business_id'   => $business->id,
                    'branch_id'     => $product->branch_id,
                    'quantity'      => $initialStock,
                    'remaining_qty' => $initialStock,
                    'buy_price'     => $product->buy_price,
                    'sell_price'    => $product->sell_price,
                    'subtotal'      => $openingSubtotal,
                ]);

                ProductStock::updateOrCreate(
                    [
                        'business_id' => $business->id,
                        'branch_id'   => $product->branch_id,
                        'product_id'  => $product->id,
                    ],
                    [
                        'quantity' => DB::raw('quantity + ' . $initialStock),
                    ]
                );

                $currentStock = ProductStock::where('business_id', $business->id)
                    ->where('branch_id', $product->branch_id)
                    ->where('product_id', $product->id)
                    ->value('quantity');

                StockMovement::create([
                    'business_id'     => $business->id,
                    'branch_id'       => $product->branch_id,
                    'product_id'      => $product->id,
                    'type'            => 'opening_stock',
                    'quantity'        => $initialStock,
                    'before_quantity' => $currentStock - $initialStock,
                    'after_quantity'  => $currentStock,
                    'note'            => 'Initial inventory seeded and linked to opening purchase item.',
                    'created_by'      => auth()->id(),
                ]);
            }

            return redirect()
                ->route('tenant.inventory.index', ['branch_id' => $product->branch_id])
                ->with('success', 'Product created successfully.');
        });
    }

    public function edit(Product $product)
    {
        $business = auth()->user()->business;

        abort_if($product->business_id !== $business->id, 403);

        $categories = Category::where('business_id', $business->id)->get();
        $units = Unit::where('business_id', $business->id)->get();
        $branches = $business->branches;

        return view('tenant.products.edit', compact('product', 'categories', 'units', 'branches'));
    }

    public function update(Request $request, Product $product)
    {
        $business = auth()->user()->business;

        abort_if($product->business_id !== $business->id, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'branch_id' => 'required|exists:branches,id',
            'unit_id' => 'required|exists:units,id',
            'sku' => 'nullable|string|max:100|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string|max:100',
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'stock_alert_level' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|max:2048',
            'description' => 'nullable|string',
            'is_service' => 'nullable|boolean',
            'status' => 'required|in:active,inactive',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $validated['is_service'] = (bool) ($validated['is_service'] ?? false);

        $product->update($validated);

        return redirect()
            ->route('tenant.inventory.index', ['branch_id' => $product->branch_id])
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Request $request, Product $product)
    {
        $business = auth()->user()->business;

        abort_if($product->business_id !== $business->id, 403);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $branchId = $request->get('branch_id', $product->branch_id);

        $product->delete();

        return redirect()
            ->route('tenant.inventory.index', ['branch_id' => $branchId])
            ->with('success', 'Product deleted successfully.');
    }

    protected function generateOpeningPurchaseNumber(int $businessId, int $productId): string
    {
        return 'OPEN-' . $businessId . '-' . $productId . '-' . now()->format('YmdHis');
    }
}
