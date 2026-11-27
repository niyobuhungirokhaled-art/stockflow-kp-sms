<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionActualUsage extends Model
{
    use HasFactory;

    protected $table = 'production_actual_usages';

    protected $fillable = [
        'kitchen_production_batch_id',
        'production_ingredient_requirement_id',
        'ingredient_product_id',
        'actual_qty',
        'unit_id',
        'opening_qty',
        'issued_qty',
        'topup_qty',
        'closing_qty',
        'actual_consumed_qty',
        'variance_qty',
        'unit_cost',
        'total_cost',
        'withdrawn_by',
        'notes',
    ];

    protected $casts = [
        'actual_qty'          => 'decimal:4',
        'opening_qty'         => 'decimal:4',
        'issued_qty'          => 'decimal:4',
        'topup_qty'           => 'decimal:4',
        'closing_qty'         => 'decimal:4',
        'actual_consumed_qty' => 'decimal:4',
        'variance_qty'        => 'decimal:4',
        'unit_cost'           => 'decimal:2',
        'total_cost'          => 'decimal:2',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(KitchenProductionBatch::class, 'kitchen_production_batch_id');
    }

    public function kitchenProductionBatch(): BelongsTo
    {
        return $this->belongsTo(KitchenProductionBatch::class, 'kitchen_production_batch_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(ProductionIngredientRequirement::class, 'production_ingredient_requirement_id');
    }

    public function ingredientProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ingredient_product_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'withdrawn_by');
    }
}
