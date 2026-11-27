<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionIngredientRequirement extends Model
{
    use HasFactory;

    protected $table = 'production_ingredient_requirements';

    protected $fillable = [
        'kitchen_production_batch_id',
        'ingredient_product_id',
        'recipe_source_qty',
        'recipe_source_unit_id',
        'scaling_factor',
        'expected_qty',
        'unit_id',
        'consumption_type',
        'waste_percent',
        'estimated_unit_cost',
        'estimated_total_cost',
        'sort_order',
        'notes',
    ];

    protected $casts = [
        'recipe_source_qty'    => 'decimal:4',
        'scaling_factor'       => 'decimal:6',
        'expected_qty'         => 'decimal:4',
        'waste_percent'        => 'decimal:4',
        'estimated_unit_cost'  => 'decimal:2',
        'estimated_total_cost' => 'decimal:2',
        'sort_order'           => 'integer',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(KitchenProductionBatch::class, 'kitchen_production_batch_id');
    }

    public function ingredientProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ingredient_product_id');
    }

    public function recipeSourceUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'recipe_source_unit_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function actualUsages(): HasMany
    {
        return $this->hasMany(ProductionActualUsage::class, 'production_ingredient_requirement_id');
    }

    public function getTotalActualQtyAttribute(): float
    {
        return (float) $this->actualUsages()->sum('actual_qty');
    }

    public function getTotalActualCostAttribute(): float
    {
        return (float) $this->actualUsages()->sum('total_cost');
    }
}
