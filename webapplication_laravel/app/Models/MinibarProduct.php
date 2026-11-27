<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MinibarProduct extends Model
{
    use HasFactory;

    protected $table = 'minibar_products';

    public const TYPE_FOOD = 'food';
    public const TYPE_BEVERAGE = 'beverage';
    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'business_id',
        'branch_id',
        'product_id',
        'item_type',
        'price_override',
        'par_level_default',
        'reorder_level',
        'is_active',
    ];

    protected $casts = [
        'price_override' => 'decimal:2',
        'par_level_default' => 'integer',
        'reorder_level' => 'integer',
        'is_active' => 'boolean',
    ];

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

    public function roomStocks(): HasMany
    {
        return $this->hasMany(RoomMinibarStock::class, 'minibar_product_id');
    }

    /**
     * Get effective selling price for minibar.
     * Uses price_override if set, otherwise falls back to POS product selling price.
     */
    public function getEffectivePriceAttribute(): float
    {
        if ($this->price_override !== null && (float)$this->price_override > 0) {
            return (float)$this->price_override;
        }

        return (float)($this->product?->sell_price ?? $this->product?->buy_price ?? 0);
    }
}
