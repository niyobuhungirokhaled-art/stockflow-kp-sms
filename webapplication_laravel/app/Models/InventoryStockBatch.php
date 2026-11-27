<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryStockBatch extends Model
{
    use HasFactory;

    protected $table = 'inventory_stock_batches';

    protected $fillable = [
        'business_id',
        'branch_id',
        'inventory_location_id',
        'product_id',
        'purchase_id',
        'purchase_item_id',
        'batch_no',
        'quantity_received',
        'quantity_remaining',
        'unit_cost',
        'total_cost',
        'received_at',
        'expiry_date',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'quantity_received'  => 'decimal:4',
        'quantity_remaining' => 'decimal:4',
        'unit_cost'          => 'decimal:4',
        'total_cost'         => 'decimal:2',
        'received_at'        => 'datetime',
        'expiry_date'        => 'date',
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

    public function inventoryLocation(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'inventory_location_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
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
    | Accessors & Helpers
    |--------------------------------------------------------------------------
    */

    public function getConsumedQuantityAttribute(): float
    {
        return (float) ($this->quantity_received - $this->quantity_remaining);
    }

    public function getRemainingValueAttribute(): float
    {
        return (float) ($this->quantity_remaining * $this->unit_cost);
    }

    public function getIsDepletedAttribute(): bool
    {
        return $this->quantity_remaining <= 0;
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

    public function scopeForBranch(Builder $query, int $branchId): Builder
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeForLocation(Builder $query, int $locationId): Builder
    {
        return $query->where('inventory_location_id', $locationId);
    }

    public function scopeForProduct(Builder $query, int $productId): Builder
    {
        return $query->where('product_id', $productId);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('quantity_remaining', '>', 0);
    }

    public function scopeFifo(Builder $query): Builder
    {
        return $query->orderBy('received_at', 'asc')->orderBy('id', 'asc');
    }
}
