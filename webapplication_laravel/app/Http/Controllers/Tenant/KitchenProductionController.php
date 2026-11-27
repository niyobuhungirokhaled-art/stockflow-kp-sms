<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\KitchenProductionBatch;
use App\Models\ProductRecipe;
use App\Services\KitchenProductionService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KitchenProductionController extends Controller
{
    public function __construct(
        protected KitchenProductionService $productionService
    ) {}

    public function index(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($business->branches()->where('status', 'active')->first()?->id ?? null));

        if (!$business->isHotel()) {
            abort(403, 'Kitchen Production is available for Hotel businesses only.');
        }

        $query = KitchenProductionBatch::with([
            'recipe',
            'product.unit',
            'product.stocks',
            'inventoryLocation',
            'targetYieldUnit',
            'actualYieldUnit',
            'creator',
            'completer',
            'requirements.ingredientProduct',
            'actualUsages.ingredientProduct',
            'wastes.user',
            'wastes.product.unit',
            'costAllocations',
        ])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'like', "%{$search}%")
                    ->orWhereHas('recipe', function ($rq) use ($search) {
                        $rq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('location_id')) {
            $query->where('inventory_location_id', $request->location_id);
        }

        $batches = $query->orderBy('created_at', 'desc')->orderBy('id', 'desc')->paginate(20)->withQueryString();
        $batches->getCollection()->each(function ($b) {
            $b->recalculateRemainingYieldQty();
        });
        $locations = InventoryLocation::forBusiness($business->id)->forBranch($branchId)->active()->orderBy('name')->get();
        $recipes = ProductRecipe::forBusiness($business->id)->active()->orderBy('name')->get();

        $foodRequests = \App\Models\ServiceRequest::with(['customer', 'service', 'branch'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where(function($q) {
                $q->whereHas('service', function($sQ) {
                    $sQ->where('name', 'like', '%food%')
                       ->orWhere('name', 'like', '%room service%');
                })->orWhere('problem', 'like', '%food%')
                  ->orWhere('problem', 'like', '%room service%');
            })
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        $finishedFoodStocks = \App\Models\Product::where('business_id', $business->id)
            ->whereHas('stocks')
            ->withSum('stocks as total_qty', 'quantity')
            ->having('total_qty', '>', 0)
            ->take(8)
            ->get();

        return view('tenant.hotel.production.index', compact('batches', 'locations', 'recipes', 'foodRequests', 'finishedFoodStocks'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($business->branches()->where('status', 'active')->first()?->id ?? null));

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        $recipes = ProductRecipe::with(['product', 'yieldUnit', 'items.ingredientProduct'])
            ->forBusiness($business->id)
            ->active()
            ->orderBy('name')
            ->get();

        $locations = InventoryLocation::forBusiness($business->id)->forBranch($branchId)->active()->orderBy('name')->get();

        $selectedRecipeId = $request->query('recipe_id');

        return view('tenant.hotel.production.create', compact('recipes', 'locations', 'selectedRecipeId'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'product_recipe_id' => [
                'required',
                'integer',
                Rule::exists('product_recipes', 'id')->where('business_id', $business->id),
            ],
            'inventory_location_id' => [
                'required',
                'integer',
                Rule::exists('inventory_locations', 'id')->where('business_id', $business->id),
            ],
            'target_yield_qty' => 'required|numeric|gt:0',
            'status'           => 'required|string|in:draft,planned,in_progress',
            'notes'            => 'nullable|string|max:1000',
        ]);

        try {
            $recipe = ProductRecipe::findOrFail($validated['product_recipe_id']);
            $batch = $this->productionService->planBatch(
                recipe: $recipe,
                targetYieldQty: (float) $validated['target_yield_qty'],
                locationId: (int) $validated['inventory_location_id'],
                user: $user,
                notes: $validated['notes'] ?? null,
                status: $validated['status']
            );

            return redirect()->route('tenant.hotel.production.show', $batch->id)
                ->with('success', "Production batch #{$batch->batch_no} created successfully in status '{$batch->status}'. Expected raw material requirements generated.");
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(KitchenProductionBatch $batch)
    {
        $user = auth()->user();
        if ($batch->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $batch->load([
            'recipe.items.ingredientProduct',
            'product.unit',
            'inventoryLocation',
            'targetYieldUnit',
            'actualYieldUnit',
            'creator',
            'completer',
            'finishedStockMovement',
            'requirements.ingredientProduct.stocks' => function ($q) use ($batch) {
                $q->where('inventory_location_id', $batch->inventory_location_id);
            },
            'requirements.ingredientProduct.unit',
            'requirements.unit',
            'requirements.actualUsages.unit',
            'requirements.actualUsages.user',
            'actualUsages.ingredientProduct',
            'actualUsages.unit',
            'actualUsages.user',
            'wastes.user',
            'wastes.product.unit',
            'wastes.stockMovement',
            'costAllocations',
        ]);

        $batch->recalculateRemainingYieldQty();

        $branchId = session('branch_id') ?: ($user->branch_id ?: ($user->business->branches()->where('status', 'active')->first()?->id ?? null));
        $locations = InventoryLocation::forBusiness($user->business_id)->forBranch($branchId)->active()->orderBy('name')->get();

        return view('tenant.hotel.production.show', compact('batch', 'locations'));
    }

    public function update(Request $request, KitchenProductionBatch $batch)
    {
        $user = auth()->user();
        if ($batch->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'inventory_location_id' => 'nullable|integer',
            'target_yield_qty'      => 'nullable|numeric|gt:0',
            'is_perishable'         => 'nullable|boolean',
            'shelf_life_hours'      => 'nullable|integer|min:1',
            'labor_cost'            => 'nullable|numeric|min:0',
            'overhead_cost'         => 'nullable|numeric|min:0',
            'notes'                 => 'nullable|string|max:1000',
        ]);

        try {
            $data = $validated;
            $data['is_perishable'] = $request->boolean('is_perishable');
            $data['shelf_life_hours'] = $request->filled('shelf_life_hours') ? (int) $request->shelf_life_hours : null;

            $updatedBatch = $this->productionService->updateBatch($batch, $data, $user);

            return redirect()->route('tenant.hotel.production.show', $updatedBatch->id)
                ->with('success', "Kitchen Production Batch #{$updatedBatch->batch_no} updated successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function start(KitchenProductionBatch $batch)
    {
        $user = auth()->user();
        if ($batch->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        try {
            $this->productionService->startProduction($batch);
            return redirect()->back()->with('success', "Production batch #{$batch->batch_no} status updated to 'in_progress'.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function recordUsage(Request $request, KitchenProductionBatch $batch)
    {
        $user = auth()->user();
        if ($batch->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'production_ingredient_requirement_id' => 'nullable|integer',
            'ingredient_product_id'                 => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $user->business_id),
            ],
            'actual_qty'          => 'required|numeric|gt:0',
            'unit_id'             => 'required|integer',
            'unit_cost'           => 'nullable|numeric|min:0',
            'opening_qty'         => 'nullable|numeric|min:0',
            'issued_qty'          => 'nullable|numeric|min:0',
            'topup_qty'           => 'nullable|numeric|min:0',
            'closing_qty'         => 'nullable|numeric|min:0',
            'notes'               => 'nullable|string|max:500',
        ]);

        try {
            $usage = $this->productionService->recordActualUsage($batch, $validated, $user);
            return redirect()->back()->with('success', 'Actual ingredient usage recorded successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function complete(Request $request, KitchenProductionBatch $batch)
    {
        $user = auth()->user();
        if ($batch->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'actual_yield_qty'      => 'required|numeric|gt:0',
            'labor_cost'            => 'nullable|numeric|min:0',
            'overhead_cost'         => 'nullable|numeric|min:0',
            'add_to_finished_stock' => 'nullable|boolean',
            'notes'                 => 'nullable|string|max:1000',
        ]);

        try {
            $completedBatch = $this->productionService->completeBatch(
                batchId: $batch->id,
                actualYieldQty: (float) $validated['actual_yield_qty'],
                laborCost: (float) ($validated['labor_cost'] ?? 0.00),
                overheadCost: (float) ($validated['overhead_cost'] ?? 0.00),
                user: $user,
                addToFinishedStock: $request->boolean('add_to_finished_stock'),
                notes: $validated['notes'] ?? null
            );

            $costPerUnitFormatted = number_format($completedBatch->cost_per_unit, 2);
            $totalCostFormatted   = number_format($completedBatch->total_actual_cost, 2);

            return redirect()->route('tenant.hotel.production.show', $completedBatch->id)
                ->with('success', "Production batch #{$completedBatch->batch_no} completed successfully! Total Actual Cost: TZS {$totalCostFormatted} (TZS {$costPerUnitFormatted} per portion). Raw materials deducted via FIFO.");
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function cancel(Request $request, KitchenProductionBatch $batch)
    {
        $user = auth()->user();
        if ($batch->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $this->productionService->cancelBatch($batch->id, $user, $validated['reason'] ?? null);
            return redirect()->back()->with('success', "Production batch #{$batch->batch_no} cancelled successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function recordSpoilage(Request $request, KitchenProductionBatch $batch)
    {
        $user = auth()->user();
        if ($batch->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'quantity' => 'required|numeric|min:0.0001',
            'reason'   => 'required|string|in:spoilage,expired,quality_reject,damaged,overproduction,contamination,other',
            'notes'    => 'nullable|string|max:1000',
        ]);

        try {
            $waste = $this->productionService->recordSpoilage(
                batch: $batch,
                quantity: (float) $validated['quantity'],
                reason: $validated['reason'],
                notes: $validated['notes'] ?? null,
                user: $user
            );

            $costFormatted = number_format($waste->total_cost, 2);

            return redirect()->back()->with('success', "Recorded food spoilage write-off of {$waste->quantity} portions (TZS {$costFormatted}) for batch #{$batch->batch_no}.");
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(KitchenProductionBatch $batch)
    {
        $user = auth()->user();
        if ($batch->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($batch) {
                $batch->actualUsages()->delete();
                $batch->requirements()->delete();
                $batch->delete();
            });

            return redirect()->route('tenant.hotel.production.index')
                ->with('success', "Kitchen Production Batch #{$batch->batch_no} deleted successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to delete batch: ' . $e->getMessage()]);
        }
    }
}
