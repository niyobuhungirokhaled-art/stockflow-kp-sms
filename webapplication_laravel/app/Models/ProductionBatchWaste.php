<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionBatchWaste extends Model
{
    use HasFactory;

    protected $table = 'production_batch_wastes';

    public const REASON_SPOILAGE      = 'spoilage';
    public const REASON_EXPIRED       = 'expired';
    public const REASON_QUALITY_REJECT = 'quality_reject';
    public const REASON_DAMAGED       = 'damaged';
    public const REASON_OVERPRODUCTION = 'overproduction';
    public const REASON_CONTAMINATION  = 'contamination';
    public const REASON_OTHER         = 'other';

    protected $fillable = [
        'business_id',
        'branch_id',
        'kitchen_production_batch_id',
        'product_id',
        'quantity',
        'unit_cost',
        'total_cost',
        'reason',
        'notes',
        'stock_movement_id',
        'recorded_by',
        'recorded_at',
    ];

    protected $casts = [
        'quantity'    => 'decimal:4',
        'unit_cost'   => 'decimal:2',
        'total_cost'  => 'decimal:2',
        'recorded_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(KitchenProductionBatch::class, 'kitchen_production_batch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'stock_movement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
