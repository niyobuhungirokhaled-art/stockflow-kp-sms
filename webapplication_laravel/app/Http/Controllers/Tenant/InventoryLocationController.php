<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\ProductStock;
use App\Models\InventoryStockBatch;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryLocationController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = $user->branch_id;

        if (!$business->isHotel()) {
            abort(403, 'Inventory Locations feature is available for Hotel businesses only.');
        }

        $query = InventoryLocation::withCount('stocks')
            ->forBusiness($business->id)
            ->forBranch($branchId);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('location_type')) {
            $query->where('location_type', $request->location_type);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $locations = $query->orderBy('is_default', 'desc')
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->paginate(20)
            ->withQueryString();

        return view('tenant.hotel.inventory-locations.index', compact('locations'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = $user->branch_id;

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('inventory_locations', 'code')
                    ->where('business_id', $business->id)
                    ->where('branch_id', $branchId),
            ],
            'name' => 'required|string|max:255',
            'location_type' => [
                'required',
                'string',
                Rule::in([
                    InventoryLocation::TYPE_MAIN_STORE,
                    InventoryLocation::TYPE_KITCHEN,
                    InventoryLocation::TYPE_COLD_ROOM,
                    InventoryLocation::TYPE_DRY_STORE,
                    InventoryLocation::TYPE_RESTAURANT_KITCHEN,
                    InventoryLocation::TYPE_BANQUET_KITCHEN,
                    InventoryLocation::TYPE_BAR_STORE,
                    InventoryLocation::TYPE_OTHER,
                ]),
            ],
            'description' => 'nullable|string|max:1000',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $isDefault = !empty($validated['is_default']);

        if ($isDefault) {
            InventoryLocation::forBusiness($business->id)
                ->forBranch($branchId)
                ->update(['is_default' => false]);
        }

        InventoryLocation::create([
            'business_id' => $business->id,
            'branch_id' => $branchId,
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'location_type' => $validated['location_type'],
            'description' => $validated['description'] ?? null,
            'is_default' => $isDefault,
            'is_active' => $request->has('is_active'),
            'sort_order' => $validated['sort_order'] ?? 0,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        return redirect()->back()->with('success', 'Hotel inventory location created successfully.');
    }

    public function update(Request $request, InventoryLocation $location)
    {
        $user = auth()->user();
        $business = $user->business;

        if ($location->business_id !== $business->id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('inventory_locations', 'code')
                    ->where('business_id', $business->id)
                    ->where('branch_id', $location->branch_id)
                    ->ignore($location->id),
            ],
            'name' => 'required|string|max:255',
            'location_type' => [
                'required',
                'string',
                Rule::in([
                    InventoryLocation::TYPE_MAIN_STORE,
                    InventoryLocation::TYPE_KITCHEN,
                    InventoryLocation::TYPE_COLD_ROOM,
                    InventoryLocation::TYPE_DRY_STORE,
                    InventoryLocation::TYPE_RESTAURANT_KITCHEN,
                    InventoryLocation::TYPE_BANQUET_KITCHEN,
                    InventoryLocation::TYPE_BAR_STORE,
                    InventoryLocation::TYPE_OTHER,
                ]),
            ],
            'description' => 'nullable|string|max:1000',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $isDefault = !empty($validated['is_default']);

        if ($isDefault) {
            InventoryLocation::forBusiness($business->id)
                ->forBranch($location->branch_id)
                ->where('id', '!=', $location->id)
                ->update(['is_default' => false]);
        }

        $location->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'location_type' => $validated['location_type'],
            'description' => $validated['description'] ?? null,
            'is_default' => $isDefault,
            'is_active' => $request->has('is_active'),
            'sort_order' => $validated['sort_order'] ?? 0,
            'updated_by' => $user->id,
        ]);

        return redirect()->back()->with('success', 'Inventory location updated successfully.');
    }

    public function destroy(InventoryLocation $location)
    {
        if ($location->business_id !== auth()->user()->business_id) {
            abort(403, 'Unauthorized access.');
        }

        if ($location->stocks()->count() > 0) {
            return redirect()->back()->withErrors(['error' => 'Cannot remove location with active product stock records attached.']);
        }

        $location->delete();

        return redirect()->back()->with('success', 'Inventory location removed successfully.');
    }

    public function show(Request $request, InventoryLocation $location)
    {
        $user = auth()->user();
        $business = $user->business;

        if ($location->business_id !== $business->id) {
            abort(403, 'Unauthorized access.');
        }

        $query = ProductStock::with([
            'product.unit',
            'product.category',
            'product.inventoryBatches' => function ($q) use ($location) {
                $q->where('inventory_location_id', $location->id)
                  ->where('quantity_remaining', '>', 0)
                  ->orderBy('received_at', 'asc');
            }
        ])
        ->where('business_id', $business->id)
        ->where('inventory_location_id', $location->id);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->whereHas('product', function ($q) use ($request) {
                $q->where('category_id', $request->category_id);
            });
        }

        $stocks = $query->orderBy('quantity', 'desc')->paginate(25)->withQueryString();

        $totalItemsCount = ProductStock::where('business_id', $business->id)
            ->where('inventory_location_id', $location->id)
            ->count();

        $totalQuantityOnHand = (float) ProductStock::where('business_id', $business->id)
            ->where('inventory_location_id', $location->id)
            ->sum('quantity');

        $activeBatchesCount = InventoryStockBatch::where('business_id', $business->id)
            ->where('inventory_location_id', $location->id)
            ->where('quantity_remaining', '>', 0)
            ->count();

        $totalValuation = (float) InventoryStockBatch::where('business_id', $business->id)
            ->where('inventory_location_id', $location->id)
            ->where('quantity_remaining', '>', 0)
            ->selectRaw('SUM(quantity_remaining * unit_cost) as val')
            ->value('val') ?? 0.00;

        $categories = Category::where('business_id', $business->id)->get();

        return view('tenant.hotel.inventory-locations.show', compact(
            'location',
            'stocks',
            'totalItemsCount',
            'totalQuantityOnHand',
            'activeBatchesCount',
            'totalValuation',
            'categories'
        ));
    }
}
