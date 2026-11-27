<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductStock extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'inventory_location_id',
        'product_id',
        'quantity',
        'reserved_quantity',
        'average_cost',
        'is_stock_correct',
        'stock_checked_at',
        'stock_checked_by',
    ];

    protected $casts = [
        'id'                    => 'integer',
        'business_id'           => 'integer',
        'branch_id'             => 'integer',
        'inventory_location_id' => 'integer',
        'product_id'            => 'integer',
        'quantity'              => 'decimal:3',
        'reserved_quantity'     => 'decimal:4',
        'average_cost'          => 'decimal:6',
        'is_stock_correct'      => 'boolean',
        'stock_checked_at'      => 'datetime',
        'stock_checked_by'      => 'integer',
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

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockChecker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'stock_checked_by');
    }

    /**
     * Get available stock quantity (On Hand Quantity minus Reserved Quantity).
     */
    public function getAvailableQuantityAttribute(): float
    {
        return (float) max(0, (float) $this->quantity - (float) ($this->reserved_quantity ?? 0));
    }
}
