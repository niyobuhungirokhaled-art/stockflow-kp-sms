<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FoodController extends Controller
{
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
                'target_route' => 'tenant.food.index',
                'title' => 'Select Branch for Food Menu',
                'subtitle' => 'Choose a branch to manage food menu.',
                'button_label' => 'Manage Food Menu',
            ]);
        }

        // Main Products Query, filtered for food (is_service = 1)
        $productsQuery = Product::with(['category', 'unit', 'descriptions' => function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)->orWhereNull('branch_id');
        }])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('is_service', 1);

        if ($categoryId) {
            $productsQuery->where('category_id', $categoryId);
        }

        if ($search) {
            $productsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        $products = $productsQuery
            ->select([
                '*',
                DB::raw('0 as available_stock'), // No stock for food
                DB::raw('buy_price as average_buy_price'),
                DB::raw('sell_price as current_sell_price'),
            ])
            ->orderBy('name')
            ->paginate(15)
            ->appends($request->query());

        $totalItems = (clone $productsQuery)->count('id');
        $categories = Category::where('business_id', $business->id)->get();
        $hasExternalOrderPermission = $business->hasPermission('manage_external_orders');

        return view('tenant.inventory.index', [
            'products' => $products,
            'branches' => $branches,
            'categories' => $categories,
            'totalItems' => $totalItems,
            'lowStockCount' => 0, // No stock tracking
            'totalValue' => 0, // No stock tracking
            'totalStockQty' => 0, // No stock tracking
            'selectedBranch' => $branchId,
            'selectedCategory' => $categoryId,
            'hasExternalOrderPermission' => $hasExternalOrderPermission,
            'isFoodMenu' => true,
        ]);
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
        // create a "Food" category if it doesn't exist to make it easier for user
        $foodCategory = Category::firstOrCreate([
            'business_id' => $business->id,
            'name' => 'Food',
        ]);

        $units = \App\Models\Unit::where('business_id', $business->id)->get();
        $selectedBranch = $branches->firstWhere('id', (int) $branchId);

        return view('tenant.products.create', compact(
            'categories',
            'foodCategory',
            'units',
            'branches',
            'selectedBranch',
            'branchId'
        ))->with('isFoodMenu', true);
    }

    public function edit(Product $product)
    {
        $business = auth()->user()->business;

        abort_if($product->business_id !== $business->id, 403);

        $categories = Category::where('business_id', $business->id)->get();
        $units = \App\Models\Unit::where('business_id', $business->id)->get();
        $branches = $business->branches;

        return view('tenant.products.edit', compact('product', 'categories', 'units', 'branches'))->with('isFoodMenu', true);
    }
}
