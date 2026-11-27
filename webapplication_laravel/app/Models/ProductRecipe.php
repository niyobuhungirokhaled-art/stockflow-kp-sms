<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductRecipe extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'product_recipes';

    protected $fillable = [
        'business_id',
        'branch_id',
        'product_id',
        'code',
        'name',
        'description',
        'yield_quantity',
        'yield_unit_id',
        'portion_quantity',
        'version',
        'current_cost',
        'cost_per_portion',
        'is_active',
        'is_perishable',
        'shelf_life_hours',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'yield_quantity'    => 'decimal:4',
        'portion_quantity'  => 'decimal:4',
        'current_cost'      => 'decimal:2',
        'cost_per_portion'  => 'decimal:2',
        'version'           => 'integer',
        'is_active'         => 'boolean',
        'is_perishable'     => 'boolean',
        'shelf_life_hours'  => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function yieldUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'yield_unit_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductRecipeItem::class, 'product_recipe_id')->orderBy('sort_order', 'asc');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    public function scopeForBusiness(Builder $query, int $businessId): Builder
    {
        return $query->where('business_id', $businessId);
    }

    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        if (!$branchId) {
            return $query;
        }
        return $query->where(function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)->orWhereNull('branch_id');
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForProduct(Builder $query, int $productId): Builder
    {
        return $query->where('product_id', $productId);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */
    public function recalculateCosts(): void
    {
        $totalCost = 0.00;

        foreach ($this->items as $item) {
            $totalCost += $item->calculateItemCost();
        }

        $portionQty = max(1.0, (float) $this->portion_quantity);
        $costPerPortion = round($totalCost / $portionQty, 2);

        $this->update([
            'current_cost' => round($totalCost, 2),
            'cost_per_portion' => $costPerPortion,
        ]);
    }
}
