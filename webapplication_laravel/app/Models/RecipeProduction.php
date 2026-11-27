<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecipeProduction extends Model
{
    use HasFactory;

    protected $table = 'recipe_productions';

    protected $fillable = [
        'business_id',
        'branch_id',
        'inventory_location_id',
        'product_recipe_id',
        'product_id',
        'production_no',
        'quantity_produced',
        'total_raw_material_cost',
        'cost_per_unit',
        'added_to_finished_stock',
        'status',
        'produced_by',
        'notes',
    ];

    protected $casts = [
        'quantity_produced'       => 'decimal:4',
        'total_raw_material_cost' => 'decimal:2',
        'cost_per_unit'           => 'decimal:2',
        'added_to_finished_stock' => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function inventoryLocation(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'inventory_location_id');
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(ProductRecipe::class, 'product_recipe_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function producer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'produced_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RecipeProductionItem::class, 'recipe_production_id');
    }
}
