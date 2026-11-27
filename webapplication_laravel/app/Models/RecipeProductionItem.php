<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeProductionItem extends Model
{
    use HasFactory;

    protected $table = 'recipe_production_items';

    protected $fillable = [
        'recipe_production_id',
        'ingredient_product_id',
        'quantity_consumed',
        'unit_cost',
        'total_cost',
        'batch_consumption_details',
    ];

    protected $casts = [
        'quantity_consumed'         => 'decimal:4',
        'unit_cost'                 => 'decimal:2',
        'total_cost'                => 'decimal:2',
        'batch_consumption_details' => 'array',
    ];

    public function production(): BelongsTo
    {
        return $this->belongsTo(RecipeProduction::class, 'recipe_production_id');
    }

    public function ingredientProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ingredient_product_id');
    }
}
