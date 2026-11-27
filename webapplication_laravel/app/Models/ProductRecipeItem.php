<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductRecipeItem extends Model
{
    use HasFactory;

    protected $table = 'product_recipe_items';

    public const TRACKING_EXACT = 'exact';
    public const TRACKING_ESTIMATED = 'estimated';
    public const TRACKING_COST_ONLY = 'cost_only';

    protected $fillable = [
        'product_recipe_id',
        'ingredient_product_id',
        'quantity',
        'unit_id',
        'tracking_type',
        'waste_percentage',
        'yield_percentage',
        'unit_cost_snapshot',
        'estimated_cost',
        'sort_order',
        'notes',
    ];

    protected $casts = [
        'quantity'           => 'decimal:4',
        'waste_percentage'   => 'decimal:2',
        'yield_percentage'   => 'decimal:2',
        'unit_cost_snapshot' => 'decimal:2',
        'estimated_cost'     => 'decimal:2',
        'sort_order'         => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(ProductRecipe::class, 'product_recipe_id');
    }

    public function ingredientProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ingredient_product_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */
    public function isCostOnly(): bool
    {
        return $this->tracking_type === self::TRACKING_COST_ONLY || ($this->ingredientProduct && !$this->ingredientProduct->tracksInventory());
    }

    public function isExact(): bool
    {
        return $this->tracking_type === self::TRACKING_EXACT;
    }

    public function isEstimated(): bool
    {
        return $this->tracking_type === self::TRACKING_ESTIMATED;
    }

    public function calculateItemCost(): float
    {
        if ($this->isCostOnly()) {
            return (float) ($this->estimated_cost > 0 ? $this->estimated_cost : ($this->quantity * $this->unit_cost_snapshot));
        }

        $qty = (float) $this->quantity;
        $unitCost = (float) ($this->unit_cost_snapshot > 0 ? $this->unit_cost_snapshot : ($this->ingredientProduct?->buy_price ?? 0));
        $yieldPct = (float) ($this->yield_percentage > 0 ? $this->yield_percentage : 100);

        // Adjust cost based on yield percentage (e.g. 80% yield increases effective raw material cost per usable unit)
        $effectiveUnitCost = $yieldPct < 100 ? ($unitCost / ($yieldPct / 100)) : $unitCost;

        $cost = round($qty * $effectiveUnitCost, 2);

        $this->update([
            'unit_cost_snapshot' => $unitCost,
            'estimated_cost' => $cost,
        ]);

        return $cost;
    }
}
