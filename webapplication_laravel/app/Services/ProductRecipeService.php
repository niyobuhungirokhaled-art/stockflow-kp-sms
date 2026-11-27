<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\ProductRecipeItem;
use Exception;
use Illuminate\Support\Facades\DB;

class ProductRecipeService
{
    /**
     * Generates a unique recipe code in format REC-YYYYMMDD-XXXX.
     */
    public function generateRecipeCode(int $businessId): string
    {
        $datePrefix = date('Ymd');
        $random = strtoupper(substr(md5(uniqid((string) rand(), true)), 0, 4));
        $code = "REC-{$datePrefix}-{$random}";

        while (ProductRecipe::where('business_id', $businessId)->where('code', $code)->exists()) {
            $random = strtoupper(substr(md5(uniqid((string) rand(), true)), 0, 4));
            $code = "REC-{$datePrefix}-{$random}";
        }

        return $code;
    }

    /**
     * Create a new Product Recipe configuration.
     * IMPORTANT: Recipe creation is purely configuration and MUST NOT alter inventory.
     */
    public function createRecipe(array $data, array $items): ProductRecipe
    {
        $businessId = $data['business_id'];

        // Multi-tenant check: ensure target product belongs to business
        $product = Product::where('business_id', $businessId)->findOrFail($data['product_id']);

        // Auto-generate code if not provided
        $code = !empty($data['code']) ? strtoupper(trim($data['code'])) : $this->generateRecipeCode($businessId);

        return DB::transaction(function () use ($data, $items, $businessId, $product, $code) {
            // Deactivate previous active recipes if this new recipe is active
            if (!empty($data['is_active'])) {
                ProductRecipe::forBusiness($businessId)
                    ->forProduct($product->id)
                    ->update(['is_active' => false]);
            }

            $recipe = ProductRecipe::create([
                'business_id'      => $businessId,
                'branch_id'        => $data['branch_id'] ?? null,
                'product_id'       => $product->id,
                'code'             => $code,
                'name'             => trim($data['name']),
                'description'      => $data['description'] ?? null,
                'yield_quantity'   => $data['yield_quantity'] ?? 1.0000,
                'yield_unit_id'    => $data['yield_unit_id'] ?? null,
                'portion_quantity' => $data['portion_quantity'] ?? 1.0000,
                'version'          => $data['version'] ?? 1,
                'current_cost'     => 0.00,
                'cost_per_portion' => 0.00,
                'is_active'        => $data['is_active'] ?? true,
                'created_by'       => $data['created_by'] ?? auth()->id(),
                'updated_by'       => $data['created_by'] ?? auth()->id(),
            ]);

            $this->syncRecipeItems($recipe, $items, $businessId);

            $recipe->recalculateCosts();

            return $recipe->fresh(['items.ingredientProduct', 'yieldUnit', 'product']);
        });
    }

    /**
     * Update an existing Product Recipe configuration.
     * IMPORTANT: Recipe editing is purely configuration and MUST NOT alter inventory.
     */
    public function updateRecipe(ProductRecipe $recipe, array $data, array $items): ProductRecipe
    {
        $businessId = $recipe->business_id;
        $code = !empty($data['code']) ? strtoupper(trim($data['code'])) : $recipe->code;

        return DB::transaction(function () use ($recipe, $data, $items, $businessId, $code) {
            if (!empty($data['is_active']) && !$recipe->is_active) {
                ProductRecipe::forBusiness($businessId)
                    ->forProduct($recipe->product_id)
                    ->where('id', '!=', $recipe->id)
                    ->update(['is_active' => false]);
            }

            $recipe->update([
                'code'             => $code,
                'name'             => trim($data['name']),
                'description'      => $data['description'] ?? null,
                'yield_quantity'   => $data['yield_quantity'] ?? 1.0000,
                'yield_unit_id'    => $data['yield_unit_id'] ?? null,
                'portion_quantity' => $data['portion_quantity'] ?? 1.0000,
                'is_active'        => $data['is_active'] ?? $recipe->is_active,
                'updated_by'       => auth()->id(),
            ]);

            $this->syncRecipeItems($recipe, $items, $businessId);

            $recipe->recalculateCosts();

            return $recipe->fresh(['items.ingredientProduct', 'yieldUnit', 'product']);
        });
    }

    /**
     * Sync recipe items while enforcing tenant isolation.
     */
    protected function syncRecipeItems(ProductRecipe $recipe, array $items, int $businessId): void
    {
        $recipe->items()->delete();

        foreach ($items as $index => $item) {
            $ingredientId = (int) $item['ingredient_product_id'];

            // Multi-tenant check: ensure ingredient belongs to the SAME business
            $ingredient = Product::where('business_id', $businessId)->find($ingredientId);

            if (!$ingredient) {
                throw new Exception("Ingredient ID {$ingredientId} is invalid or does not belong to this business.");
            }

            if (!$ingredient->isIngredient() && $ingredient->tracksInventory()) {
                throw new Exception("Product '{$ingredient->name}' must be an ingredient/both type or a non-inventory tracked cost component.");
            }

            $trackingType = $item['tracking_type'] ?? ($ingredient->tracksInventory() ? ProductRecipeItem::TRACKING_EXACT : ProductRecipeItem::TRACKING_COST_ONLY);
            $qty = (float) ($item['quantity'] ?? 0);
            $unitCost = (float) ($ingredient->buy_price ?? 0);

            ProductRecipeItem::create([
                'product_recipe_id'     => $recipe->id,
                'ingredient_product_id' => $ingredient->id,
                'quantity'              => $qty,
                'unit_id'               => $item['unit_id'] ?? $ingredient->unit_id,
                'tracking_type'         => $trackingType,
                'waste_percentage'      => $item['waste_percentage'] ?? 0.00,
                'yield_percentage'      => $item['yield_percentage'] ?? 100.00,
                'unit_cost_snapshot'    => $unitCost,
                'estimated_cost'        => $item['estimated_cost'] ?? round($qty * $unitCost, 2),
                'sort_order'            => $index + 1,
                'notes'                 => $item['notes'] ?? null,
            ]);
        }
    }
}
