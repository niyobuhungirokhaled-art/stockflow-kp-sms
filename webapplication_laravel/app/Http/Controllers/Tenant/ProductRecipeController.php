<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\ProductRecipeItem;
use App\Models\Unit;
use App\Services\ProductRecipeService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductRecipeController extends Controller
{
    public function __construct(
        protected ProductRecipeService $recipeService
    ) {}

    public function index(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = $user->branch_id;

        if (!$business->isHotel()) {
            abort(403, 'Recipe Management is available for Hotel businesses only.');
        }

        $query = ProductRecipe::with(['product', 'yieldUnit', 'items.ingredientProduct'])
            ->forBusiness($business->id)
            ->forBranch($branchId);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $recipes = $query->orderBy('is_active', 'desc')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $locations = InventoryLocation::forBusiness($business->id)
            ->forBranch($branchId)
            ->active()
            ->orderBy('name')
            ->get();

        return view('tenant.hotel.recipes.index', compact('recipes', 'locations'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        // Sellable products that can have a Recipe
        $sellableProducts = Product::where('business_id', $business->id)
            ->sellable()
            ->orderBy('name')
            ->get();

        // Ingredients & Cost Components selectable in a Recipe
        $ingredients = Product::where('business_id', $business->id)
            ->where(function ($q) {
                $q->whereIn('product_type', [Product::TYPE_INGREDIENT, Product::TYPE_BOTH])
                  ->orWhere('track_inventory', false);
            })
            ->orderBy('name')
            ->get();

        $units = Unit::where('business_id', $business->id)->orderBy('name')->get();

        return view('tenant.hotel.recipes.create', compact('sellableProducts', 'ingredients', 'units'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = $user->branch_id;

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        if (!$request->filled('code')) {
            $request->merge(['code' => $this->recipeService->generateRecipeCode($business->id)]);
        }

        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $business->id),
            ],
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('product_recipes', 'code')->where('business_id', $business->id),
            ],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'yield_quantity' => 'required|numeric|min:0.0001',
            'yield_unit_id' => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')->where('business_id', $business->id),
            ],
            'portion_quantity' => 'required|numeric|min:0.0001',
            'is_active' => 'nullable|boolean',
            'is_perishable' => 'nullable|boolean',
            'shelf_life_hours' => 'nullable|integer|min:1',
            'items' => 'required|array|min:1',
            'items.*.ingredient_product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $business->id),
            ],
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_id' => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')->where('business_id', $business->id),
            ],
            'items.*.tracking_type' => [
                'nullable',
                'string',
                Rule::in([
                    ProductRecipeItem::TRACKING_EXACT,
                    ProductRecipeItem::TRACKING_ESTIMATED,
                    ProductRecipeItem::TRACKING_COST_ONLY,
                    'reusable_process',
                    'prep_recipe',
                    'inventory',
                    'fixed_cost',
                    'non_stock',
                ]),
            ],
            'items.*.waste_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.yield_percentage' => 'nullable|numeric|min:0.01|max:100',
            'items.*.estimated_cost' => 'nullable|numeric|min:0',
            'items.*.notes' => 'nullable|string|max:500',
        ]);

        try {
            $data = $validated;
            $items = $data['items'];
            unset($data['items']);

            $data['business_id'] = $business->id;
            $data['branch_id'] = $branchId;
            $data['created_by'] = $user->id;
            $data['is_active'] = $request->boolean('is_active');
            $data['is_perishable'] = $request->boolean('is_perishable');
            $data['shelf_life_hours'] = $request->filled('shelf_life_hours') ? (int) $request->shelf_life_hours : null;

            $recipe = $this->recipeService->createRecipe($data, $items);

            return redirect()->route('tenant.hotel.recipes.show', $recipe->id)
                ->with('success', 'Food recipe created and cost calculated successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(ProductRecipe $recipe)
    {
        $user = auth()->user();
        if (
            $recipe->business_id !== $user->business_id ||
            ($user->branch_id && $recipe->branch_id && $recipe->branch_id !== $user->branch_id)
        ) {
            abort(403, 'Unauthorized access.');
        }

        $recipe->load(['product', 'yieldUnit', 'items.ingredientProduct', 'items.unit', 'creator']);

        $sellPrice = (float) ($recipe->product?->sell_price ?? 0);
        $costPerPortion = (float) $recipe->cost_per_portion;
        $grossProfit = $sellPrice - $costPerPortion;
        $foodCostPercentage = $sellPrice > 0 ? round(($costPerPortion / $sellPrice) * 100, 2) : 0;
        $grossMarginPercentage = $sellPrice > 0 ? round(($grossProfit / $sellPrice) * 100, 2) : 0;

        $locations = InventoryLocation::forBusiness($user->business_id)
            ->forBranch($user->branch_id ?: $recipe->branch_id)
            ->active()
            ->orderBy('name')
            ->get();

        return view('tenant.hotel.recipes.show', compact(
            'recipe',
            'sellPrice',
            'costPerPortion',
            'grossProfit',
            'foodCostPercentage',
            'grossMarginPercentage',
            'locations'
        ));
    }

    public function edit(ProductRecipe $recipe)
    {
        $user = auth()->user();
        if (
            $recipe->business_id !== $user->business_id ||
            ($user->branch_id && $recipe->branch_id && $recipe->branch_id !== $user->branch_id)
        ) {
            abort(403, 'Unauthorized access.');
        }

        $recipe->load(['items.ingredientProduct']);

        $sellableProducts = Product::where('business_id', $user->business_id)
            ->sellable()
            ->orderBy('name')
            ->get();

        $ingredients = Product::where('business_id', $user->business_id)
            ->where(function ($q) {
                $q->whereIn('product_type', [Product::TYPE_INGREDIENT, Product::TYPE_BOTH])
                  ->orWhere('track_inventory', false);
            })
            ->orderBy('name')
            ->get();

        $units = Unit::where('business_id', $user->business_id)->orderBy('name')->get();

        return view('tenant.hotel.recipes.edit', compact('recipe', 'sellableProducts', 'ingredients', 'units'));
    }

    public function update(Request $request, ProductRecipe $recipe)
    {
        $user = auth()->user();
        $business = $user->business;

        if (
            $recipe->business_id !== $business->id ||
            ($user->branch_id && $recipe->branch_id && $recipe->branch_id !== $user->branch_id)
        ) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('product_recipes', 'code')->where('business_id', $business->id)->ignore($recipe->id),
            ],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'yield_quantity' => 'required|numeric|min:0.0001',
            'yield_unit_id' => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')->where('business_id', $business->id),
            ],
            'portion_quantity' => 'required|numeric|min:0.0001',
            'is_active' => 'nullable|boolean',
            'is_perishable' => 'nullable|boolean',
            'shelf_life_hours' => 'nullable|integer|min:1',
            'items' => 'required|array|min:1',
            'items.*.ingredient_product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $business->id),
            ],
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_id' => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')->where('business_id', $business->id),
            ],
            'items.*.tracking_type' => [
                'nullable',
                'string',
                Rule::in([
                    ProductRecipeItem::TRACKING_EXACT,
                    ProductRecipeItem::TRACKING_ESTIMATED,
                    ProductRecipeItem::TRACKING_COST_ONLY,
                    'reusable_process',
                    'prep_recipe',
                    'inventory',
                    'fixed_cost',
                    'non_stock',
                ]),
            ],
            'items.*.waste_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.yield_percentage' => 'nullable|numeric|min:0.01|max:100',
            'items.*.estimated_cost' => 'nullable|numeric|min:0',
            'items.*.notes' => 'nullable|string|max:500',
        ]);

        try {
            $data = $validated;
            $items = $data['items'];
            unset($data['items']);

            $data['is_active'] = $request->boolean('is_active');

            $updatedRecipe = $this->recipeService->updateRecipe($recipe, $data, $items);

            return redirect()->route('tenant.hotel.recipes.show', $updatedRecipe->id)
                ->with('success', 'Food recipe updated successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(ProductRecipe $recipe)
    {
        $user = auth()->user();
        if (
            $recipe->business_id !== $user->business_id ||
            ($user->branch_id && $recipe->branch_id && $recipe->branch_id !== $user->branch_id)
        ) {
            abort(403, 'Unauthorized access.');
        }

        $recipe->delete();

        return redirect()->route('tenant.hotel.recipes.index')->with('success', 'Recipe removed successfully.');
    }
}
