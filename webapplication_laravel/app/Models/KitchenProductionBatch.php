<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenProductionBatch extends Model
{
    use HasFactory;

    protected $table = 'kitchen_production_batches';

    public const STATUS_DRAFT       = 'draft';
    public const STATUS_PLANNED     = 'planned';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED   = 'completed';
    public const STATUS_CANCELLED   = 'cancelled';

    protected $fillable = [
        'business_id',
        'branch_id',
        'inventory_location_id',
        'product_recipe_id',
        'product_id',
        'batch_no',
        'status',
        'target_yield_qty',
        'target_yield_unit_id',
        'actual_yield_qty',
        'remaining_yield_qty',
        'is_perishable',
        'shelf_life_hours',
        'expires_at',
        'actual_yield_unit_id',
        'yield_variance_qty',
        'yield_variance_percent',
        'scaling_factor',
        'material_cost',
        'labor_cost',
        'overhead_cost',
        'total_actual_cost',
        'cost_per_unit',
        'added_to_finished_stock',
        'finished_stock_movement_id',
        'created_by',
        'completed_by',
        'planned_at',
        'started_at',
        'completed_at',
        'notes',
    ];

    protected $casts = [
        'target_yield_qty'       => 'decimal:4',
        'actual_yield_qty'       => 'decimal:4',
        'remaining_yield_qty'    => 'decimal:4',
        'yield_variance_qty'     => 'decimal:4',
        'yield_variance_percent' => 'decimal:4',
        'scaling_factor'         => 'decimal:6',
        'material_cost'          => 'decimal:2',
        'labor_cost'             => 'decimal:2',
        'overhead_cost'          => 'decimal:2',
        'total_actual_cost'      => 'decimal:2',
        'cost_per_unit'          => 'decimal:2',
        'added_to_finished_stock' => 'boolean',
        'is_perishable'          => 'boolean',
        'shelf_life_hours'       => 'integer',
        'expires_at'             => 'datetime',
        'planned_at'             => 'datetime',
        'started_at'             => 'datetime',
        'completed_at'           => 'datetime',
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
        return $this->belongsTo(InventoryLocation::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(ProductRecipe::class, 'product_recipe_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function targetYieldUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'target_yield_unit_id');
    }

    public function actualYieldUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'actual_yield_unit_id');
    }

    public function finishedStockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'finished_stock_movement_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(ProductionIngredientRequirement::class, 'kitchen_production_batch_id')->orderBy('sort_order', 'asc');
    }

    public function actualUsages(): HasMany
    {
        return $this->hasMany(ProductionActualUsage::class, 'kitchen_production_batch_id');
    }

    public function costAllocations(): HasMany
    {
        return $this->hasMany(FoodOrderItemCostAllocation::class, 'production_batch_id');
    }

    public function wastes(): HasMany
    {
        return $this->hasMany(ProductionBatchWaste::class, 'kitchen_production_batch_id');
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->is_perishable
            && $this->expires_at
            && now()->greaterThanOrEqualTo($this->expires_at);
    }

    public function getHoursUntilExpiryAttribute(): ?float
    {
        if (!$this->expires_at) {
            return null;
        }

        return now()->diffInMinutes($this->expires_at, false) / 60;
    }

    public function recalculateRemainingYieldQty(): float
    {
        if ($this->status !== self::STATUS_COMPLETED) {
            return (float) $this->target_yield_qty;
        }

        $allocated = (float) $this->costAllocations()->sum('quantity');
        $wasted = (float) $this->wastes()->sum('quantity');
        $remaining = max(0.0000, (float) $this->actual_yield_qty - $allocated - $wasted);

        if (abs((float) $this->remaining_yield_qty - $remaining) > 0.0001) {
            $this->remaining_yield_qty = $remaining;
            $this->saveQuietly();
        }

        return $remaining;
    }
}
