<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'serial_entries',
        'purchase_id',
        'product_id',
        'business_id',
        'branch_id',
        'quantity',
        'remaining_qty',
        'buy_price',
        'subtotal',
        'input_unit_id',
        'input_quantity',
        'input_buy_price',
        'conversion_factor',
    ];

    protected $casts = [
        'serial_entries' => 'array',
        'input_quantity' => 'decimal:3',
        'input_buy_price' => 'decimal:6',
        'conversion_factor' => 'decimal:6',
        'quantity' => 'decimal:3',
        'remaining_qty' => 'decimal:3',
        'buy_price' => 'decimal:6',
        'stock_buy_price' => 'decimal:6',
        'subtotal' => 'decimal:2',
    ];

    // Invoice price stays immutable when the remaining stock is revalued.
    public function getEffectiveBuyPriceAttribute(): float
    {
        return (float) ($this->stock_buy_price ?? $this->buy_price);
    }

    /** Draft purchases are not physical inventory; transfers have no purchase header. */
    public function scopeInInventory(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where(function ($query) {
            $query->whereNull('purchase_id')->orWhereHas('purchase', fn ($purchase) => $purchase->where('store_status', 'active'));
        });
    }

    public function priceAdjustments(): HasMany
    {
        return $this->hasMany(BatchPriceAdjustment::class)->latest('id');
    }

    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(BatchStockAdjustment::class)->latest('id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function inputUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'input_unit_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function saleItemAllocations()
    {
        return $this->hasMany(SaleItemAllocation::class);
    }

    public function stockMovementAllocations()
    {
        return $this->hasMany(StockMovementAllocation::class);
    }

    public function saleReturnItems(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class, 'purchase_item_id');
    }
}
