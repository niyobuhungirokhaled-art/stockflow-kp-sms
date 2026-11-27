<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'category_id',
        'unit_id',
        'name',
        'slug',
        'sku',
        'barcode',
        'buy_price',
        'sell_price',
        'wholesale_price',
        'stock_alert_level',
        'image',
        'description',
        'is_service',
        'status',
    ];

    protected $casts = [
        'buy_price'         => 'decimal:2',
        'sell_price'        => 'decimal:2',
        'wholesale_price'   => 'decimal:2',
        'stock_alert_level' => 'decimal:2',
        'is_service'        => 'boolean',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): string
    {
        if ($this->image) {
            return url('storage/' . $this->image);
        }
        return 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000'; // Default placeholder
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function descriptions(): HasMany
    {
        return $this->hasMany(ProductDescription::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the default or branch-specific description.
     */
    public function description_data(): HasOne
    {
        return $this->hasOne(ProductDescription::class)->whereNull('branch_id');
    }
}
