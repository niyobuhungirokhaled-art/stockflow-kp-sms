<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodOrderItem extends Model
{
    use HasFactory;

    protected $table = 'food_order_items';

    public const STATUS_PENDING   = 'pending';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_READY     = 'ready';
    public const STATUS_SERVED    = 'served';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'food_order_id',
        'product_id',
        'product_recipe_id',
        'production_batch_id',
        'quantity',
        'unit_price',
        'unit_cost',
        'total_cost',
        'gross_profit',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'quantity'        => 'decimal:2',
        'unit_price'      => 'decimal:2',
        'unit_cost'       => 'decimal:2',
        'total_cost'      => 'decimal:2',
        'gross_profit'    => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'total_amount'    => 'decimal:2',
    ];

    public function foodOrder(): BelongsTo
    {
        return $this->belongsTo(FoodOrder::class, 'food_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(ProductRecipe::class, 'product_recipe_id');
    }

    public function productionBatch(): BelongsTo
    {
        return $this->belongsTo(KitchenProductionBatch::class, 'production_batch_id');
    }

    public function costAllocations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FoodOrderItemCostAllocation::class, 'food_order_item_id');
    }
}
