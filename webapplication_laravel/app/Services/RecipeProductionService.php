<?php

namespace App\Services;

use App\Models\InventoryLocation;
use App\Models\InventoryStockBatch;
use App\Models\ProductRecipe;
use App\Models\ProductStock;
use App\Models\RecipeProduction;
use App\Models\RecipeProductionItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Exception;

class RecipeProductionService
{
    /**
     * Safely produce a recipe by calculating and deducting raw material inventory.
     *
     * @param ProductRecipe $recipe
     * @param float $productionQuantity
     * @param int $inventoryLocationId
     * @param User $user
     * @param bool $addToFinishedStock Optional flag to increase finished product stock
     * @return array Structured production result including RecipeProduction instance and layer breakdowns
     * @throws ValidationException|Exception
     */
    public function produce(
        ProductRecipe $recipe,
        float $productionQuantity,
        int $inventoryLocationId,
        User $user,
        bool $addToFinishedStock = false
    ): array {
        // STEP 1 — BASIC PRE-TRANSACTION VALIDATIONS
        if ($productionQuantity <= 0) {
            throw ValidationException::withMessages([
                'production_quantity' => 'Production quantity must be greater than zero.',
            ]);
        }

        $businessId = $user->business_id;
        $branchId = session('branch_id') ?: ($user->branch_id ?: ($recipe->branch_id ?: null));

        if ($recipe->business_id !== $businessId) {
            throw new Exception('Unauthorized recipe production attempt for another business.');
        }

        if (!$recipe->is_active) {
            throw new Exception('This recipe is currently inactive and cannot be produced.');
        }

        $recipe->load([
            'product',
            'items.ingredientProduct.unit',
            'items.unit',
        ]);

        if ($recipe->items->isEmpty()) {
            throw new Exception('Cannot produce recipe: No ingredients or formula items are defined for this recipe.');
        }

        $location = InventoryLocation::forBusiness($businessId)
            ->where('id', $inventoryLocationId)
            ->first();

        if (!$location) {
            throw ValidationException::withMessages([
                'inventory_location_id' => 'Selected store location is invalid or does not belong to your business.',
            ]);
        }

        if (!$location->is_active) {
            throw ValidationException::withMessages([
                'inventory_location_id' => 'Selected store location is currently inactive.',
            ]);
        }

        // Prepare requirements list
        $requirements = [];
        foreach ($recipe->items as $item) {
            $ingredientProduct = $item->ingredientProduct;
            if (!$ingredientProduct) continue;

            $itemQty = (float) $item->quantity;
            $wastePct = (float) ($item->waste_percentage ?? 0);
            if ($wastePct > 0 && $wastePct < 100) {
                $itemQty = $itemQty / (1 - ($wastePct / 100));
            }

            $requiredQty = $itemQty * $productionQuantity;

            $requirements[] = [
                'item'              => $item,
                'product'           => $ingredientProduct,
                'required_quantity' => $requiredQty,
                'tracks_inventory' => $ingredientProduct->tracksInventory(),
            ];
        }

        // STEP 2 — ATOMIC DATABASE TRANSACTION WITH PESSIMISTIC LOCKING AND RE-CHECK
        return DB::transaction(function () use (
            $recipe,
            $productionQuantity,
            $location,
            $requirements,
            $businessId,
            $branchId,
            $user,
            $addToFinishedStock
        ) {
            $lockedData = [];
            $insufficientMessages = [];

            // 1. LOCK ALL INVENTORY RECORDS FIRST AND RE-VERIFY AVAILABILITY
            foreach ($requirements as $req) {
                $product = $req['product'];
                $requiredQty = $req['required_quantity'];

                if (!$req['tracks_inventory']) {
                    $lockedData[] = [
                        'req'          => $req,
                        'batches'      => collect(),
                        'productStock' => null,
                    ];
                    continue;
                }

                // Lock ProductStock operational balance
                $productStock = ProductStock::where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->where('inventory_location_id', $location->id)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                // Lock available FIFO Stock Batches in FIFO queue order
                $fifoBatches = InventoryStockBatch::forBusiness($businessId)
                    ->forBranch($branchId)
                    ->forLocation($location->id)
                    ->forProduct($product->id)
                    ->available()
                    ->fifo()
                    ->lockForUpdate()
                    ->get();

                $availableFifoStock = (float) $fifoBatches->sum('quantity_remaining');
                $availablePhysicalStock = $productStock ? (float) $productStock->quantity : 0.00;

                if ($availableFifoStock < $requiredQty) {
                    $unitName = $product->unit?->name ?? 'units';
                    if ($availableFifoStock <= 0 && $availablePhysicalStock > 0) {
                        $insufficientMessages[] = "FIFO stock layers are not available for ingredient '{$product->name}' in {$location->name}. Please initialize or receive stock batch first.";
                    } else {
                        $shortage = $requiredQty - $availableFifoStock;
                        $insufficientMessages[] = "Insufficient stock for '{$product->name}' in {$location->name}. Required: "
                            . number_format($requiredQty, 2) . " {$unitName}, Available FIFO Stock: "
                            . number_format($availableFifoStock, 2) . " {$unitName} (Shortage: "
                            . number_format($shortage, 2) . " {$unitName}).";
                    }
                }

                $lockedData[] = [
                    'req'          => $req,
                    'batches'      => $fifoBatches,
                    'productStock' => $productStock,
                ];
            }

            // Reject and abort transaction if any ingredient is short
            if (!empty($insufficientMessages)) {
                throw ValidationException::withMessages([
                    'stock_error' => $insufficientMessages,
                ]);
            }

            // 2. CREATE RECIPE PRODUCTION EVENT RECORD
            $productionNo = 'PROD-' . date('Ymd') . '-' . strtoupper(Str::random(5));
            $production = RecipeProduction::create([
                'business_id'             => $businessId,
                'branch_id'               => $branchId,
                'inventory_location_id'   => $location->id,
                'product_recipe_id'       => $recipe->id,
                'product_id'              => $recipe->product_id,
                'production_no'           => $productionNo,
                'quantity_produced'       => $productionQuantity,
                'total_raw_material_cost' => 0, // updated below
                'cost_per_unit'           => 0,
                'added_to_finished_stock' => $addToFinishedStock,
                'status'                  => 'completed',
                'produced_by'             => $user->id,
            ]);

            $consumedIngredients = [];
            $totalRawMaterialCost = 0.00;

            // 3. PROCESS CONSUMPTION AND ITEM BREAKDOWNS
            foreach ($lockedData as $entry) {
                $req = $entry['req'];
                $product = $req['product'];
                $requiredQty = $req['required_quantity'];
                $tracksInventory = $req['tracks_inventory'];

                $ingredientTotalCost = 0.00;
                $layers = [];

                if ($tracksInventory) {
                    $fifoBatches = $entry['batches'];
                    $productStock = $entry['productStock'];
                    $remainingToConsume = $requiredQty;

                    foreach ($fifoBatches as $batch) {
                        if ($remainingToConsume <= 0) break;

                        $take = min((float) $batch->quantity_remaining, $remainingToConsume);
                        $batchCost = $take * (float) $batch->unit_cost;

                        // Deduct from batch
                        $batch->quantity_remaining = (float) $batch->quantity_remaining - $take;
                        $batch->save();

                        // Record FIFO layer consumption detail
                        $layers[] = [
                            'batch_id'   => $batch->id,
                            'batch_no'   => $batch->batch_no,
                            'quantity'   => $take,
                            'unit_cost'  => (float) $batch->unit_cost,
                            'cost'       => $batchCost,
                        ];

                        $ingredientTotalCost += $batchCost;
                        $remainingToConsume -= $take;
                    }

                    // Update ProductStock operational balance
                    if (!$productStock) {
                        $productStock = ProductStock::create([
                            'business_id'           => $businessId,
                            'branch_id'             => $branchId,
                            'inventory_location_id' => $location->id,
                            'product_id'            => $product->id,
                            'quantity'              => 0,
                            'reserved_quantity'     => 0,
                            'average_cost'          => $product->buy_price ?? 0,
                        ]);
                    }

                    $beforeQty = (float) $productStock->quantity;
                    $afterQty = $beforeQty - $requiredQty;

                    $productStock->quantity = $afterQty;
                    $productStock->save();

                    $avgUnitCost = $requiredQty > 0 ? ($ingredientTotalCost / $requiredQty) : 0;

                    // Record StockMovement ledger
                    StockMovement::create([
                        'business_id'     => $businessId,
                        'branch_id'       => $branchId,
                        'product_id'      => $product->id,
                        'type'            => 'recipe_consumption',
                        'reference_type'  => RecipeProduction::class,
                        'reference_id'    => $production->id,
                        'quantity'        => -$requiredQty,
                        'before_quantity' => $beforeQty,
                        'after_quantity'  => $afterQty,
                        'unit_cost'       => $avgUnitCost,
                        'total_cost'      => $ingredientTotalCost,
                        'note'            => "Recipe Production #{$productionNo}: {$recipe->name} (x {$productionQuantity})",
                        'created_by'      => $user->id,
                    ]);
                } else {
                    $unitCost = (float) ($req['item']->unit_cost_snapshot ?? $req['item']->estimated_cost ?? $product->buy_price ?? 0);
                    $ingredientTotalCost = $requiredQty * $unitCost;
                    $avgUnitCost = $unitCost;
                }

                $totalRawMaterialCost += $ingredientTotalCost;

                // Record RecipeProductionItem
                RecipeProductionItem::create([
                    'recipe_production_id'      => $production->id,
                    'ingredient_product_id'     => $product->id,
                    'quantity_consumed'        => $requiredQty,
                    'unit_cost'                 => $avgUnitCost,
                    'total_cost'                => $ingredientTotalCost,
                    'batch_consumption_details' => $layers,
                ]);

                $consumedIngredients[] = [
                    'product_id'        => $product->id,
                    'name'              => $product->name,
                    'quantity_consumed' => $requiredQty,
                    'unit_name'         => $product->unit?->name ?? 'units',
                    'average_unit_cost' => $avgUnitCost,
                    'total_cost'        => $ingredientTotalCost,
                    'layers'            => $layers,
                ];
            }

            $costPerUnit = $productionQuantity > 0 ? ($totalRawMaterialCost / $productionQuantity) : 0.00;

            // Update production totals
            $production->update([
                'total_raw_material_cost' => $totalRawMaterialCost,
                'cost_per_unit'           => $costPerUnit,
            ]);

            // OPTIONAL: FINISHED PRODUCT STOCK INCREMENT (Batch Production Mode)
            if ($addToFinishedStock && $recipe->product && $recipe->product->tracksInventory()) {
                $finishedStock = ProductStock::where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->where('inventory_location_id', $location->id)
                    ->where('product_id', $recipe->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$finishedStock) {
                    $finishedStock = ProductStock::create([
                        'business_id'           => $businessId,
                        'branch_id'             => $branchId,
                        'inventory_location_id' => $location->id,
                        'product_id'            => $recipe->product_id,
                        'quantity'              => 0,
                        'reserved_quantity'     => 0,
                        'average_cost'          => 0,
                    ]);
                }

                $beforeFin = (float) $finishedStock->quantity;
                $afterFin  = $beforeFin + $productionQuantity;

                $finishedStock->quantity = $afterFin;
                $finishedStock->average_cost = $costPerUnit;
                $finishedStock->save();

                StockMovement::create([
                    'business_id'     => $businessId,
                    'branch_id'       => $branchId,
                    'product_id'      => $recipe->product_id,
                    'type'            => 'recipe_production',
                    'reference_type'  => RecipeProduction::class,
                    'reference_id'    => $production->id,
                    'quantity'        => $productionQuantity,
                    'before_quantity' => $beforeFin,
                    'after_quantity'  => $afterFin,
                    'unit_cost'       => $costPerUnit,
                    'total_cost'      => $totalRawMaterialCost,
                    'note'            => "Finished Goods Produced #{$productionNo}: {$recipe->name}",
                    'created_by'      => $user->id,
                ]);
            }

            return [
                'success'                 => true,
                'production'              => $production->fresh(['items.ingredientProduct']),
                'recipe'                  => $recipe,
                'production_quantity'     => $productionQuantity,
                'total_raw_material_cost' => $totalRawMaterialCost,
                'cost_per_unit'           => $costPerUnit,
                'ingredients_consumed'    => $consumedIngredients,
                'inventory_location'     => $location,
            ];
        });
    }
}
