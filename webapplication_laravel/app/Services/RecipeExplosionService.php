<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\ProductStock;
use Exception;

class RecipeExplosionService
{
    public const MAX_DEPTH = 10;

    public function __construct(
        protected UnitConversionService $unitConverter
    ) {}

    /**
     * Explodes a master recipe into raw ingredient requirements for a target yield quantity.
     * Evaluates prep stock availability, gross waste formula, unit conversions, and loop prevention.
     *
     * @return array List of requirement items formatted for ProductionIngredientRequirement snapshots
     * @throws Exception
     */
    public function explodeRecipe(
        ProductRecipe $recipe,
        float $targetYieldQty,
        ?int $locationId = null
    ): array {
        $baseYield = (float) $recipe->yield_quantity;
        if ($baseYield <= 0) {
            throw new Exception("Recipe '{$recipe->name}' has an invalid yield quantity of {$baseYield}.");
        }

        $scalingFactor = round($targetYieldQty / $baseYield, 6);
        $requirements = [];
        $visitedProductIds = [$recipe->product_id];

        $this->traverseRecipe(
            recipe: $recipe,
            scalingFactor: $scalingFactor,
            locationId: $locationId,
            visitedProductIds: $visitedProductIds,
            requirements: $requirements,
            depth: 1
        );

        return $requirements;
    }

    /**
     * Recursive traversal helper.
     */
    protected function traverseRecipe(
        ProductRecipe $recipe,
        float $scalingFactor,
        ?int $locationId,
        array $visitedProductIds,
        array &$requirements,
        int $depth
    ): void {
        if ($depth > self::MAX_DEPTH) {
            throw new Exception("Maximum recipe nesting depth (" . self::MAX_DEPTH . ") exceeded while exploding recipe '{$recipe->name}'.");
        }

        $recipe->loadMissing(['items.ingredientProduct.unit', 'items.unit']);

        foreach ($recipe->items as $item) {
            $ingredientProduct = $item->ingredientProduct;
            if (!$ingredientProduct) {
                continue;
            }

            if (in_array($ingredientProduct->id, $visitedProductIds, true)) {
                throw new Exception("Circular dependency detected: Product '{$ingredientProduct->name}' is recursively referenced in recipe hierarchy.");
            }

            $baseQty = (float) $item->quantity;
            $netQty  = round($baseQty * $scalingFactor, 4);

            // Gross Waste Formula: Net / (1 - WastePercent / 100)
            $wastePercent = (float) ($item->waste_percentage ?? 0.0);
            if ($wastePercent >= 100.0) {
                throw new Exception("Invalid waste percentage {$wastePercent}% on ingredient '{$ingredientProduct->name}'.");
            }

            $grossQty = $wastePercent > 0
                ? round($netQty / (1.0 - ($wastePercent / 100.0)), 4)
                : $netQty;

            $itemUnitId = $item->unit_id ?: $ingredientProduct->unit_id;
            $consumptionType = $item->tracking_type ?: ($ingredientProduct->product_type === Product::TYPE_INGREDIENT ? 'standard' : 'standard');

            // PREP RECIPE STRATEGY: Check if this ingredient product has its own active sub-recipe
            $subRecipe = $ingredientProduct->activeRecipe;

            if ($subRecipe && $subRecipe->id !== $recipe->id) {
                // Check existing prepared stock at location if provided
                $availablePrepStock = 0.0;
                if ($locationId) {
                    $stock = ProductStock::where('product_id', $ingredientProduct->id)
                        ->where('inventory_location_id', $locationId)
                        ->first();
                    if ($stock) {
                        $availablePrepStock = max(0.0, (float) $stock->available_quantity);
                    }
                }

                if ($availablePrepStock >= $grossQty) {
                    // Option A: Full requirement met by prepared stock
                    $this->addRequirementItem(
                        requirements: $requirements,
                        product: $ingredientProduct,
                        recipeSourceQty: $baseQty,
                        recipeSourceUnitId: $itemUnitId,
                        scalingFactor: $scalingFactor,
                        expectedQty: $grossQty,
                        unitId: $itemUnitId,
                        consumptionType: 'prep_recipe_stock',
                        wastePercent: $wastePercent,
                        notes: "Consumed from existing prepared stock (Available: {$availablePrepStock})",
                        locationId: $locationId
                    );
                } elseif ($availablePrepStock > 0.0) {
                    // Option B: Partial prep stock + explode remaining shortfall
                    $shortfallQty = $grossQty - $availablePrepStock;

                    $this->addRequirementItem(
                        requirements: $requirements,
                        product: $ingredientProduct,
                        recipeSourceQty: $baseQty,
                        recipeSourceUnitId: $itemUnitId,
                        scalingFactor: $scalingFactor,
                        expectedQty: $availablePrepStock,
                        unitId: $itemUnitId,
                        consumptionType: 'prep_recipe_stock',
                        wastePercent: $wastePercent,
                        notes: "Partial prep stock consumed ({$availablePrepStock} of {$grossQty} needed)",
                        locationId: $locationId
                    );

                    // Scale sub-recipe for shortfall amount
                    $subScalingFactor = round($shortfallQty / (float) $subRecipe->yield_quantity, 6);
                    $newVisited = array_merge($visitedProductIds, [$ingredientProduct->id]);

                    $this->traverseRecipe(
                        recipe: $subRecipe,
                        scalingFactor: $subScalingFactor,
                        locationId: $locationId,
                        visitedProductIds: $newVisited,
                        requirements: $requirements,
                        depth: $depth + 1
                    );
                } else {
                    // Option C: Zero prep stock -> explode sub-recipe completely
                    $subScalingFactor = round($grossQty / (float) $subRecipe->yield_quantity, 6);
                    $newVisited = array_merge($visitedProductIds, [$ingredientProduct->id]);

                    $this->traverseRecipe(
                        recipe: $subRecipe,
                        scalingFactor: $subScalingFactor,
                        locationId: $locationId,
                        visitedProductIds: $newVisited,
                        requirements: $requirements,
                        depth: $depth + 1
                    );
                }
            } else {
                // STANDARD RAW INGREDIENT OR PROCESS ITEM
                $this->addRequirementItem(
                    requirements: $requirements,
                    product: $ingredientProduct,
                    recipeSourceQty: $baseQty,
                    recipeSourceUnitId: $itemUnitId,
                    scalingFactor: $scalingFactor,
                    expectedQty: $grossQty,
                    unitId: $itemUnitId,
                    consumptionType: $consumptionType,
                    wastePercent: $wastePercent,
                    notes: $item->notes,
                    locationId: $locationId
                );
            }
        }
    }

    /**
     * Helper to append requirement snapshot to requirement array.
     */
    protected function addRequirementItem(
        array &$requirements,
        Product $product,
        float $recipeSourceQty,
        ?int $recipeSourceUnitId,
        float $scalingFactor,
        float $expectedQty,
        ?int $unitId,
        string $consumptionType,
        float $wastePercent,
        ?string $notes = null,
        ?int $locationId = null
    ): void {
        $unitCost = 0.00;

        if ($locationId) {
            $activeFifoBatch = \App\Models\InventoryStockBatch::forBusiness($product->business_id)
                ->where('inventory_location_id', $locationId)
                ->where('product_id', $product->id)
                ->where('quantity_remaining', '>', 0)
                ->orderBy('received_at', 'asc')
                ->orderBy('id', 'asc')
                ->first();

            if ($activeFifoBatch && (float) $activeFifoBatch->unit_cost > 0) {
                $unitCost = (float) $activeFifoBatch->unit_cost;
            }
        }

        if ($unitCost <= 0) {
            $unitCost = (float) ($product->buy_price ?? 0.00);
        }

        $totalCost = round($expectedQty * $unitCost, 2);

        $requirements[] = [
            'ingredient_product_id' => $product->id,
            'ingredient_name'       => $product->name,
            'recipe_source_qty'     => $recipeSourceQty,
            'recipe_source_unit_id' => $recipeSourceUnitId,
            'scaling_factor'        => $scalingFactor,
            'expected_qty'          => $expectedQty,
            'unit_id'               => $unitId ?: $product->unit_id,
            'consumption_type'      => $consumptionType,
            'waste_percent'         => $wastePercent,
            'estimated_unit_cost'   => $unitCost,
            'estimated_total_cost'  => $totalCost,
            'notes'                 => $notes,
        ];
    }
}
