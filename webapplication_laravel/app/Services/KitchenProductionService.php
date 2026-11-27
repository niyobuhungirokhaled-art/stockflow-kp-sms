<?php

namespace App\Services;

use App\Models\InventoryStockBatch;
use App\Models\KitchenProductionBatch;
use App\Models\Product;
use App\Models\ProductionActualUsage;
use App\Models\ProductionBatchWaste;
use App\Models\ProductionIngredientRequirement;
use App\Models\ProductRecipe;
use App\Models\ProductStock;
use App\Models\StockMovement;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KitchenProductionService
{
    public function __construct(
        protected RecipeExplosionService $explosionService,
        protected UnitConversionService $unitConverter
    ) {}

    /**
     * Generates a unique batch number in the format KPB-YYYYMMDD-XXXXXX.
     */
    public function generateBatchNo(int $businessId): string
    {
        $datePrefix = date('Ymd');
        $random = strtoupper(substr(md5(uniqid((string) rand(), true)), 0, 6));
        $batchNo = "KPB-{$datePrefix}-{$random}";

        while (KitchenProductionBatch::where('business_id', $businessId)->where('batch_no', $batchNo)->exists()) {
            $random = strtoupper(substr(md5(uniqid((string) rand(), true)), 0, 6));
            $batchNo = "KPB-{$datePrefix}-{$random}";
        }

        return $batchNo;
    }

    /**
     * Plans a new kitchen production batch, explodes recipe requirements into snapshots.
     */
    public function planBatch(
        ProductRecipe $recipe,
        float $targetYieldQty,
        int $locationId,
        $user,
        ?string $notes = null,
        string $status = KitchenProductionBatch::STATUS_PLANNED
    ): KitchenProductionBatch {
        if ($targetYieldQty <= 0) {
            throw new Exception("Target yield quantity must be greater than zero.");
        }

        $business = $user->business;
        $branchId = $user->branch_id ?: $recipe->branch_id;

        return DB::transaction(function () use ($recipe, $targetYieldQty, $locationId, $user, $business, $branchId, $notes, $status) {
            $batchNo = $this->generateBatchNo($business->id);
            $baseYield = (float) $recipe->yield_quantity;
            $scalingFactor = round($targetYieldQty / $baseYield, 6);

            $batch = KitchenProductionBatch::create([
                'business_id'           => $business->id,
                'branch_id'             => $branchId,
                'inventory_location_id' => $locationId,
                'product_recipe_id'     => $recipe->id,
                'product_id'            => $recipe->product_id,
                'batch_no'              => $batchNo,
                'status'                => $status,
                'target_yield_qty'      => $targetYieldQty,
                'target_yield_unit_id'  => $recipe->yield_unit_id ?: $recipe->product->unit_id,
                'scaling_factor'        => $scalingFactor,
                'is_perishable'         => (bool) ($recipe->is_perishable ?? false),
                'shelf_life_hours'      => $recipe->shelf_life_hours ?? null,
                'material_cost'         => 0.00,
                'labor_cost'            => (float) ($recipe->labor_cost ?? 0.00) * $scalingFactor,
                'overhead_cost'         => (float) ($recipe->overhead_cost ?? 0.00) * $scalingFactor,
                'created_by'            => $user->id,
                'planned_at'            => now(),
                'started_at'            => $status === KitchenProductionBatch::STATUS_IN_PROGRESS ? now() : null,
                'notes'                 => $notes,
            ]);

            // Run BoM explosion
            $explodedRequirements = $this->explosionService->explodeRecipe($recipe, $targetYieldQty, $locationId);
            $totalEstimatedMaterialCost = 0.00;

            foreach ($explodedRequirements as $index => $req) {
                $requirementModel = ProductionIngredientRequirement::create([
                    'kitchen_production_batch_id' => $batch->id,
                    'ingredient_product_id'        => $req['ingredient_product_id'],
                    'recipe_source_qty'            => $req['recipe_source_qty'],
                    'recipe_source_unit_id'        => $req['recipe_source_unit_id'],
                    'scaling_factor'               => $req['scaling_factor'],
                    'expected_qty'                 => $req['expected_qty'],
                    'unit_id'                      => $req['unit_id'],
                    'consumption_type'             => $req['consumption_type'],
                    'waste_percent'                => $req['waste_percent'],
                    'estimated_unit_cost'          => $req['estimated_unit_cost'],
                    'estimated_total_cost'         => $req['estimated_total_cost'],
                    'sort_order'                   => $index + 1,
                    'notes'                        => $req['notes'],
                ]);

                $totalEstimatedMaterialCost += $req['estimated_total_cost'];
            }

            $totalEstimatedCost = $totalEstimatedMaterialCost + $batch->labor_cost + $batch->overhead_cost;
            $estimatedCostPerUnit = round($totalEstimatedCost / $targetYieldQty, 2);

            $batch->update([
                'material_cost'     => round($totalEstimatedMaterialCost, 2),
                'total_actual_cost' => round($totalEstimatedCost, 2),
                'cost_per_unit'     => $estimatedCostPerUnit,
            ]);

            $this->refreshRequirementUnitCosts($batch);

            return $batch->load(['recipe', 'product', 'requirements.ingredientProduct', 'requirements.unit']);
        });
    }

    /**
     * Updates batch status to in_progress.
     */
    public function startProduction(KitchenProductionBatch $batch): KitchenProductionBatch
    {
        if ($batch->status === KitchenProductionBatch::STATUS_COMPLETED) {
            throw ValidationException::withMessages(['batch' => 'Cannot start a batch that is already completed.']);
        }

        $batch->update([
            'status'     => KitchenProductionBatch::STATUS_IN_PROGRESS,
            'started_at' => $batch->started_at ?? now(),
        ]);

        $this->refreshRequirementUnitCosts($batch);

        return $batch;
    }

    /**
     * Records actual ingredient usage / withdrawal for a batch requirement.
     */
    public function recordActualUsage(
        KitchenProductionBatch $batch,
        array $data,
        $user
    ): ProductionActualUsage {
        if ($batch->status === KitchenProductionBatch::STATUS_COMPLETED) {
            throw ValidationException::withMessages(['batch' => 'Cannot record usages for a completed batch.']);
        }

        $reqId = $data['production_ingredient_requirement_id'] ?? null;
        $ingredientId = (int) $data['ingredient_product_id'];
        $actualQty = (float) $data['actual_qty'];
        $unitId = (int) $data['unit_id'];

        $ingredient = Product::findOrFail($ingredientId);
        $locationId = $batch->inventory_location_id;

        if (isset($data['unit_cost']) && $data['unit_cost'] !== '') {
            $unitCost = (float) $data['unit_cost'];
        } else {
            $activeFifoBatch = InventoryStockBatch::forBusiness($batch->business_id)
                ->where('inventory_location_id', $locationId)
                ->where('product_id', $ingredientId)
                ->where('quantity_remaining', '>', 0)
                ->orderBy('received_at', 'asc')
                ->orderBy('id', 'asc')
                ->first();

            if ($activeFifoBatch && (float) $activeFifoBatch->unit_cost > 0) {
                $unitCost = (float) $activeFifoBatch->unit_cost;
            } else {
                $unitCost = (float) ($ingredient->buy_price ?? 0.00);
            }
        }

        // Reusable process fields
        $openingQty = isset($data['opening_qty']) ? (float) $data['opening_qty'] : null;
        $issuedQty = isset($data['issued_qty']) ? (float) $data['issued_qty'] : null;
        $topupQty = isset($data['topup_qty']) ? (float) $data['topup_qty'] : null;
        $closingQty = isset($data['closing_qty']) ? (float) $data['closing_qty'] : null;

        $actualConsumedQty = null;
        if ($openingQty !== null && $closingQty !== null) {
            $issued = $issuedQty ?? 0.0;
            $topup = $topupQty ?? 0.0;
            $actualConsumedQty = max(0.0, ($openingQty + $issued + $topup) - $closingQty);
        }

        $totalCost = round($actualQty * $unitCost, 2);

        // Variance calculation if linked to requirement
        $varianceQty = 0.0;
        if ($reqId) {
            $requirement = ProductionIngredientRequirement::find($reqId);
            if ($requirement) {
                $prevUsagesSum = (float) ProductionActualUsage::where('production_ingredient_requirement_id', $reqId)->sum('actual_qty');
                $totalActualSoFar = $prevUsagesSum + $actualQty;
                $varianceQty = round($totalActualSoFar - (float) $requirement->expected_qty, 4);
            }
        }

        $usage = ProductionActualUsage::create([
            'kitchen_production_batch_id'          => $batch->id,
            'production_ingredient_requirement_id' => $reqId,
            'ingredient_product_id'                 => $ingredientId,
            'actual_qty'                            => $actualQty,
            'unit_id'                               => $unitId,
            'opening_qty'                           => $openingQty,
            'issued_qty'                            => $issuedQty,
            'topup_qty'                             => $topupQty,
            'closing_qty'                           => $closingQty,
            'actual_consumed_qty'                   => $actualConsumedQty,
            'variance_qty'                          => $varianceQty,
            'unit_cost'                             => $unitCost,
            'total_cost'                            => $totalCost,
            'withdrawn_by'                          => $user?->id,
            'notes'                                 => $data['notes'] ?? null,
        ]);

        $this->refreshRequirementUnitCosts($batch);

        return $usage;
    }

    /**
     * Atomically completes a production batch via DB transaction & lockForUpdate().
     * Idempotent: throws exception if batch is already completed.
     * Deducts raw ingredients via FIFO, credits finished food stock, and updates costing.
     */
    public function completeBatch(
        int $batchId,
        float $actualYieldQty,
        float $laborCost = 0.0,
        float $overheadCost = 0.0,
        $user = null,
        bool $addToFinishedStock = true,
        ?string $notes = null
    ): KitchenProductionBatch {
        if ($actualYieldQty <= 0) {
            throw ValidationException::withMessages(['actual_yield_qty' => 'Actual yield quantity must be greater than zero.']);
        }

        return DB::transaction(function () use ($batchId, $actualYieldQty, $laborCost, $overheadCost, $user, $addToFinishedStock, $notes) {
            // Lock batch record for update
            $batch = KitchenProductionBatch::where('id', $batchId)->lockForUpdate()->firstOrFail();

            // IDEMPOTENCY GUARD: Check if already completed
            if ($batch->status === KitchenProductionBatch::STATUS_COMPLETED) {
                throw ValidationException::withMessages(['batch' => 'Production batch has already been completed.']);
            }

            if ($batch->status === KitchenProductionBatch::STATUS_CANCELLED) {
                throw ValidationException::withMessages(['batch' => 'Cannot complete a cancelled batch.']);
            }

            $batch->load(['requirements.ingredientProduct', 'actualUsages', 'product']);
            $locationId = $batch->inventory_location_id;

            // Auto-populate actual usages from expected requirements if none were explicitly recorded
            if ($batch->actualUsages->isEmpty()) {
                foreach ($batch->requirements as $req) {
                    ProductionActualUsage::create([
                        'kitchen_production_batch_id'          => $batch->id,
                        'production_ingredient_requirement_id' => $req->id,
                        'ingredient_product_id'                 => $req->ingredient_product_id,
                        'actual_qty'                            => $req->expected_qty,
                        'unit_id'                               => $req->unit_id,
                        'variance_qty'                          => 0.0000,
                        'unit_cost'                             => $req->estimated_unit_cost,
                        'total_cost'                            => $req->estimated_total_cost,
                        'withdrawn_by'                          => $user?->id,
                        'notes'                                 => 'Auto-populated from expected requirement at completion',
                    ]);
                }
                $batch->load('actualUsages');
            }

            // Calculate Costs & Variances
            $totalMaterialCost = 0.00;
            foreach ($batch->actualUsages as $usage) {
                $totalMaterialCost += (float) $usage->total_cost;
            }

            $totalProductionCost = round($totalMaterialCost + $laborCost + $overheadCost, 2);
            $costPerUnit = round($totalProductionCost / $actualYieldQty, 2);

            $targetYield = (float) $batch->target_yield_qty;
            $yieldVarianceQty = round($actualYieldQty - $targetYield, 4);
            $yieldVariancePercent = $targetYield > 0 ? round(($yieldVarianceQty / $targetYield) * 100, 4) : 0.0000;

            // EXECUTE FIFO DEDUCTIONS FOR RAW INGREDIENTS
            foreach ($batch->actualUsages as $usage) {
                $ingredientId = $usage->ingredient_product_id;
                $qtyToDeduct  = (float) $usage->actual_qty;

                if ($qtyToDeduct <= 0) {
                    continue;
                }

                // 1. ProductStock update
                $productStock = ProductStock::where('business_id', $batch->business_id)
                    ->where('inventory_location_id', $locationId)
                    ->where('product_id', $ingredientId)
                    ->lockForUpdate()
                    ->first();

                $beforeQty = $productStock ? (float) $productStock->quantity : 0.0;
                $afterQty  = max(0.0, $beforeQty - $qtyToDeduct);

                if ($productStock) {
                    $productStock->decrement('quantity', $qtyToDeduct);
                }

                // 2. FIFO Batch deduction
                $remainingToDeduct = $qtyToDeduct;
                $fifoBatches = InventoryStockBatch::forBusiness($batch->business_id)
                    ->where('inventory_location_id', $locationId)
                    ->where('product_id', $ingredientId)
                    ->where('quantity_remaining', '>', 0)
                    ->orderBy('received_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                foreach ($fifoBatches as $fifoBatch) {
                    if ($remainingToDeduct <= 0) {
                        break;
                    }
                    $availableInBatch = (float) $fifoBatch->quantity_remaining;
                    $deductFromBatch  = min($remainingToDeduct, $availableInBatch);

                    $fifoBatch->decrement('quantity_remaining', $deductFromBatch);
                    $remainingToDeduct -= $deductFromBatch;
                }

                // 3. Stock Movement record
                StockMovement::create([
                    'business_id'     => $batch->business_id,
                    'branch_id'       => $batch->branch_id,
                    'product_id'      => $ingredientId,
                    'type'            => 'out',
                    'reference_type'  => KitchenProductionBatch::class,
                    'reference_id'    => $batch->id,
                    'quantity'        => $qtyToDeduct,
                    'before_quantity' => $beforeQty,
                    'after_quantity'  => $afterQty,
                    'unit_cost'       => $usage->unit_cost,
                    'total_cost'      => $usage->total_cost,
                    'note'            => "Production Batch #{$batch->batch_no} raw material deduction",
                    'created_by'      => $user?->id,
                ]);
            }

            // CREDIT FINISHED FOOD STOCK
            $finishedStockMovementId = null;
            if ($addToFinishedStock) {
                $finishedProduct = Product::where('business_id', $batch->business_id)
                    ->lockForUpdate()
                    ->find($batch->product_id);

                if ($finishedProduct) {
                    $finishedStock = ProductStock::firstOrCreate([
                        'business_id'           => $batch->business_id,
                        'branch_id'             => $batch->branch_id,
                        'inventory_location_id' => $locationId,
                        'product_id'            => $finishedProduct->id,
                    ], [
                        'quantity'          => 0,
                        'reserved_quantity' => 0,
                        'average_cost'      => $costPerUnit,
                    ]);

                    $finishedBefore = (float) $finishedStock->quantity;
                    $finishedStock->increment('quantity', $actualYieldQty);
                    $finishedStock->update(['average_cost' => $costPerUnit]);
                    $finishedAfter = (float) $finishedStock->quantity;

                    $movement = StockMovement::create([
                        'business_id'     => $batch->business_id,
                        'branch_id'       => $batch->branch_id,
                        'product_id'      => $finishedProduct->id,
                        'type'            => 'in',
                        'reference_type'  => KitchenProductionBatch::class,
                        'reference_id'    => $batch->id,
                        'quantity'        => $actualYieldQty,
                        'before_quantity' => $finishedBefore,
                        'after_quantity'  => $finishedAfter,
                        'unit_cost'       => $costPerUnit,
                        'total_cost'      => round($actualYieldQty * $costPerUnit, 2),
                        'note'            => "Finished food stock from Production Batch #{$batch->batch_no}",
                        'created_by'      => $user?->id,
                    ]);

                    $finishedStockMovementId = $movement->id;

                    // Update product buy_price with latest produced cost
                    $finishedProduct->update(['buy_price' => $costPerUnit]);
                }
            }

            $completedAt = now();
            $expiresAt = null;
            if ($batch->is_perishable && $batch->shelf_life_hours) {
                $expiresAt = $completedAt->copy()->addHours((int) $batch->shelf_life_hours);
            }

            // Update Batch Record
            $batch->update([
                'status'                      => KitchenProductionBatch::STATUS_COMPLETED,
                'actual_yield_qty'            => $actualYieldQty,
                'remaining_yield_qty'         => $actualYieldQty,
                'actual_yield_unit_id'        => $batch->target_yield_unit_id,
                'yield_variance_qty'          => $yieldVarianceQty,
                'yield_variance_percent'      => $yieldVariancePercent,
                'material_cost'               => round($totalMaterialCost, 2),
                'labor_cost'                  => round($laborCost, 2),
                'overhead_cost'               => round($overheadCost, 2),
                'total_actual_cost'           => $totalProductionCost,
                'cost_per_unit'               => $costPerUnit,
                'added_to_finished_stock'     => $addToFinishedStock,
                'finished_stock_movement_id'  => $finishedStockMovementId,
                'completed_by'                => $user?->id,
                'completed_at'                => $completedAt,
                'expires_at'                  => $expiresAt,
                'notes'                       => $notes ? ($batch->notes . "\n" . $notes) : $batch->notes,
            ]);

            return $batch->fresh(['recipe', 'product', 'requirements.ingredientProduct', 'actualUsages', 'finishedStockMovement']);
        });
    }

    /**
     * Cancels a production batch.
     */
    public function cancelBatch(int $batchId, $user, ?string $reason = null): KitchenProductionBatch
    {
        $batch = KitchenProductionBatch::findOrFail($batchId);
        if ($batch->status === KitchenProductionBatch::STATUS_COMPLETED) {
            throw ValidationException::withMessages(['batch' => 'Cannot cancel a batch that is already completed.']);
        }

        $batch->update([
            'status' => KitchenProductionBatch::STATUS_CANCELLED,
            'notes'  => $reason ? ($batch->notes . "\nCancelled: " . $reason) : $batch->notes,
        ]);

        return $batch;
    }

    /**
     * Atomically records food spoilage/waste write-off for a production batch.
     */
    public function recordSpoilage(
        KitchenProductionBatch $batch,
        float $quantity,
        string $reason = ProductionBatchWaste::REASON_SPOILAGE,
        ?string $notes = null,
        $user = null
    ): ProductionBatchWaste {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Spoilage quantity must be greater than zero.']);
        }

        return DB::transaction(function () use ($batch, $quantity, $reason, $notes, $user) {
            $batch = KitchenProductionBatch::whereKey($batch->id)
                ->lockForUpdate()
                ->firstOrFail();

            $remaining = (float) $batch->remaining_yield_qty;

            if ($quantity > $remaining) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$remaining} units remain in this production batch.",
                ]);
            }

            $unitCost = (float) $batch->cost_per_unit;
            $totalCost = round($quantity * $unitCost, 2);

            $waste = ProductionBatchWaste::create([
                'business_id'                 => $batch->business_id,
                'branch_id'                   => $batch->branch_id,
                'kitchen_production_batch_id' => $batch->id,
                'product_id'                  => $batch->product_id,
                'quantity'                    => $quantity,
                'unit_cost'                   => $unitCost,
                'total_cost'                  => $totalCost,
                'reason'                      => $reason,
                'notes'                       => $notes,
                'recorded_by'                 => $user?->id ?? auth()->id(),
                'recorded_at'                 => now(),
            ]);

            $batch->decrement('remaining_yield_qty', $quantity);

            // Stock Movement for Spoilage / Food Waste Write-off
            $productStock = ProductStock::where('business_id', $batch->business_id)
                ->where('product_id', $batch->product_id)
                ->where('inventory_location_id', $batch->inventory_location_id)
                ->first();

            $beforeQty = (float) ($productStock?->quantity ?? 0);
            if ($productStock && $batch->added_to_finished_stock) {
                $productStock->decrement('quantity', min($beforeQty, $quantity));
            }
            $afterQty = (float) ($productStock?->quantity ?? 0);

            $movement = StockMovement::create([
                'business_id'     => $batch->business_id,
                'branch_id'       => $batch->branch_id,
                'product_id'      => $batch->product_id,
                'type'            => 'out',
                'quantity'        => $quantity,
                'before_quantity' => $beforeQty,
                'after_quantity'  => $afterQty,
                'unit_cost'       => $unitCost,
                'total_cost'      => $totalCost,
                'reference_type'  => ProductionBatchWaste::class,
                'reference_id'    => $waste->id,
                'note'            => "Food Spoilage / Waste Write-off from Batch #{$batch->batch_no} (Reason: {$reason})",
                'created_by'      => $user?->id ?? auth()->id(),
            ]);

            $waste->update(['stock_movement_id' => $movement->id]);

            return $waste->fresh(['batch', 'product', 'user']);
        });
    }

    /**
     * Updates an existing production batch, re-exploding BOM if target yield or location changes before completion.
     */
    public function updateBatch(
        KitchenProductionBatch $batch,
        array $data,
        $user = null
    ): KitchenProductionBatch {
        return DB::transaction(function () use ($batch, $data, $user) {
            $batch = KitchenProductionBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            $newLocationId  = isset($data['inventory_location_id']) ? (int) $data['inventory_location_id'] : $batch->inventory_location_id;
            $newTargetYield = isset($data['target_yield_qty']) ? (float) $data['target_yield_qty'] : (float) $batch->target_yield_qty;
            $isPerishable   = isset($data['is_perishable']) ? (bool) $data['is_perishable'] : $batch->is_perishable;
            $shelfLifeHours = isset($data['shelf_life_hours']) ? (int) $data['shelf_life_hours'] : $batch->shelf_life_hours;
            $laborCost      = isset($data['labor_cost']) ? (float) $data['labor_cost'] : (float) $batch->labor_cost;
            $overheadCost   = isset($data['overhead_cost']) ? (float) $data['overhead_cost'] : (float) $batch->overhead_cost;
            $notes          = isset($data['notes']) ? $data['notes'] : $batch->notes;

            $expiresAt = $batch->expires_at;
            if ($batch->status === KitchenProductionBatch::STATUS_COMPLETED) {
                if ($isPerishable && $shelfLifeHours) {
                    $completedAt = $batch->completed_at ?: now();
                    $expiresAt = $completedAt->copy()->addHours($shelfLifeHours);
                } else {
                    $expiresAt = null;
                }
            }

            // Re-explode requirements if uncompleted and yield or location changed
            if (in_array($batch->status, [KitchenProductionBatch::STATUS_PLANNED, KitchenProductionBatch::STATUS_DRAFT, KitchenProductionBatch::STATUS_IN_PROGRESS]) && ($newTargetYield != $batch->target_yield_qty || $newLocationId != $batch->inventory_location_id)) {
                $recipe = $batch->recipe;
                if ($recipe && $newTargetYield > 0) {
                    $baseYield = (float) $recipe->yield_quantity;
                    $scalingFactor = round($newTargetYield / $baseYield, 6);

                    // Delete existing unrecorded requirements
                    $batch->requirements()->delete();

                    // Re-explode recipe requirements
                    $explodedRequirements = $this->explosionService->explodeRecipe($recipe, $newTargetYield, $newLocationId);
                    $totalEstimatedMaterialCost = 0.00;

                    foreach ($explodedRequirements as $index => $req) {
                        ProductionIngredientRequirement::create([
                            'kitchen_production_batch_id' => $batch->id,
                            'ingredient_product_id'        => $req['ingredient_product_id'],
                            'recipe_source_qty'            => $req['recipe_source_qty'],
                            'recipe_source_unit_id'        => $req['recipe_source_unit_id'],
                            'scaling_factor'               => $req['scaling_factor'],
                            'expected_qty'                 => $req['expected_qty'],
                            'unit_id'                      => $req['unit_id'],
                            'consumption_type'             => $req['consumption_type'],
                            'waste_percent'                => $req['waste_percent'],
                            'estimated_unit_cost'          => $req['estimated_unit_cost'],
                            'estimated_total_cost'         => $req['estimated_total_cost'],
                            'sort_order'                   => $index + 1,
                            'notes'                        => $req['notes'],
                        ]);

                        $totalEstimatedMaterialCost += $req['estimated_total_cost'];
                    }

                    $totalEstimatedCost = $totalEstimatedMaterialCost + $laborCost + $overheadCost;
                    $estimatedCostPerUnit = round($totalEstimatedCost / $newTargetYield, 2);

                    $batch->update([
                        'inventory_location_id' => $newLocationId,
                        'target_yield_qty'      => $newTargetYield,
                        'scaling_factor'        => $scalingFactor,
                        'material_cost'         => round($totalEstimatedMaterialCost, 2),
                        'labor_cost'            => round($laborCost, 2),
                        'overhead_cost'         => round($overheadCost, 2),
                        'total_actual_cost'     => round($totalEstimatedCost, 2),
                        'cost_per_unit'         => $estimatedCostPerUnit,
                        'is_perishable'         => $isPerishable,
                        'shelf_life_hours'      => $shelfLifeHours,
                        'expires_at'            => $expiresAt,
                        'notes'                 => $notes,
                    ]);

                    return $batch->fresh();
                }
            }

            // Standard update
            $batch->update([
                'inventory_location_id' => $newLocationId,
                'is_perishable'         => $isPerishable,
                'shelf_life_hours'      => $shelfLifeHours,
                'expires_at'            => $expiresAt,
                'labor_cost'            => round($laborCost, 2),
                'overhead_cost'         => round($overheadCost, 2),
                'notes'                 => $notes,
            ]);

            return $batch->fresh();
        });
    }

    /**
     * Refresh requirement estimated unit costs from active store FIFO stock batches
     * if requirements currently have zero estimated unit cost.
     */
    public function refreshRequirementUnitCosts(KitchenProductionBatch $batch): bool
    {
        $batch->loadMissing(['requirements.ingredientProduct']);
        $requirementsUpdated = false;

        foreach ($batch->requirements as $req) {
            if ((float) $req->estimated_unit_cost <= 0) {
                $activeFifoBatch = InventoryStockBatch::forBusiness($batch->business_id)
                    ->where('inventory_location_id', $batch->inventory_location_id)
                    ->where('product_id', $req->ingredient_product_id)
                    ->where('quantity_remaining', '>', 0)
                    ->orderBy('received_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->first();

                $unitCost = $activeFifoBatch && (float) $activeFifoBatch->unit_cost > 0
                    ? (float) $activeFifoBatch->unit_cost
                    : (float) ($req->ingredientProduct?->buy_price ?? 0.00);

                if ($unitCost > 0) {
                    $req->update([
                        'estimated_unit_cost'  => $unitCost,
                        'estimated_total_cost' => round((float) $req->expected_qty * $unitCost, 2),
                    ]);
                    $requirementsUpdated = true;
                }
            }
        }

        if ($requirementsUpdated && $batch->status !== KitchenProductionBatch::STATUS_COMPLETED) {
            $batch->load('requirements');
            $totalMatCost = (float) $batch->requirements->sum('estimated_total_cost');
            $totalCost = round($totalMatCost + (float) $batch->labor_cost + (float) $batch->overhead_cost, 2);
            $targetYield = (float) $batch->target_yield_qty;
            $costPerUnit = $targetYield > 0 ? round($totalCost / $targetYield, 2) : 0.00;

            $batch->update([
                'material_cost'     => round($totalMatCost, 2),
                'total_actual_cost' => $totalCost,
                'cost_per_unit'     => $costPerUnit,
            ]);
            $batch->refresh();
        }

        return $requirementsUpdated;
    }
}

