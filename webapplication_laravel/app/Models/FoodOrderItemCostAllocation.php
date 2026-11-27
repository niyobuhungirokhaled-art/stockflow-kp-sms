<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodOrderItemCostAllocation extends Model
{
    use HasFactory;

    protected $table = 'food_order_item_cost_allocations';

    protected $fillable = [
        'food_order_item_id',
        'production_batch_id',
        'quantity',
        'unit_cost',
        'total_cost',
    ];

    protected $casts = [
        'quantity'   => 'decimal:4',
        'unit_cost'  => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    public function foodOrderItem(): BelongsTo
    {
        return $this->belongsTo(FoodOrderItem::class, 'food_order_item_id');
    }

    public function productionBatch(): BelongsTo
    {
        return $this->belongsTo(KitchenProductionBatch::class, 'production_batch_id');
    }
}
