<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'serial_numbers',
        'sale_id',
        'product_id',
        'service_id',
        'quantity',
        'price',
        'cost_price',
        'total_cost',
        'profit_amount',
        'subtotal',
        'input_unit_name',
        'input_quantity',
        'input_price',
        'conversion_factor',
    ];

    protected $casts = [
        'serial_numbers' => 'array',
        'quantity' => 'decimal:3',
        'price' => 'decimal:6',
        'input_quantity' => 'decimal:3',
        'input_price' => 'decimal:2',
        'conversion_factor' => 'decimal:6',
        'cost_price' => 'decimal:6',
        'total_cost' => 'decimal:2',
        'profit_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SaleItemAllocation::class);
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class, 'sale_item_id');
    }

    public function getUnitProfitAttribute(): float
    {
        $quantity = (float) $this->quantity;

        if ($quantity <= 0) {
            return 0;
        }

        return (float) $this->profit_amount / $quantity;
    }

    public function getDisplayQuantityAttribute(): float
    {
        return (float) ($this->input_quantity ?? $this->quantity);
    }

    public function displayQuantityFor(float $baseQuantity): float
    {
        // Returns are stored in stock units; display them in this sale's original unit.
        $factor = $this->input_unit_name && (float) $this->conversion_factor > 0
            ? (float) $this->conversion_factor : 1.0;

        return $baseQuantity / $factor;
    }

    public function getDisplayPriceAttribute(): float
    {
        return (float) ($this->input_price ?? $this->price);
    }

    public function getDisplayUnitAttribute(): string
    {
        return $this->input_unit_name ?? $this->product?->unit?->short_name ?? '';
    }
}
