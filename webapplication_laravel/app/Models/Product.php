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

    public const TYPE_SELLABLE = 'sellable';
    public const TYPE_INGREDIENT = 'ingredient';
    public const TYPE_BOTH = 'both';

    protected $fillable = [
        'business_id',
        'branch_id',
        'category_id',
        'unit_id',
        'purchase_unit_id',
        'purchase_unit_factor',
        'purchase_unit_sell_price',
        'allows_decimal',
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
        'product_type',
        'track_inventory',
        'track_serials',
        'status',
    ];

    protected $casts = [
        'track_serials' => 'boolean',
        'purchase_unit_factor' => 'decimal:6',
        'purchase_unit_sell_price' => 'decimal:2',
        'allows_decimal' => 'boolean',
        'buy_price'         => 'decimal:2',
        'sell_price'        => 'decimal:2',
        'wholesale_price'   => 'decimal:2',
        'stock_alert_level' => 'decimal:3',
        'is_service'        => 'boolean',
        'track_inventory'   => 'boolean',
    ];

    protected $appends = ['image_url', 'trust_rating'];

    public function getImageUrlAttribute(): ?string
    {
        if ($this->image) {
            return url('storage/' . $this->image);
        }
        return null;
    }

    public function getTrustRatingAttribute(): string
    {
        $base = 3.5;
        // Default to counting relationships if the withCount wasn't loaded
        $likesCount = $this->likes_count ?? 0; 
        
        // Count completed orders. OrderItem -> Order (status = completed)
        $ordersCount = $this->completed_orders_count ?? 0;

        // +0.1 for each like (Max 1.0)
        $likesBonus = min(1.0, $likesCount * 0.1);
        // +0.05 for each completed order (Max 0.5)
        $ordersBonus = min(0.5, $ordersCount * 0.05);

        $total = min(5.0, $base + $likesBonus + $ordersBonus);
        return number_format($total, 1);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function galleryImages(): HasMany
    {
        return $this->hasMany(ProductGalleryImage::class)->orderBy('position');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function purchaseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'purchase_unit_id');
    }

    public function acceptsDecimalQuantity(): bool
    {
        return $this->allows_decimal ?? true;
    }

    public function validateQuantity(float $quantity, string $field = 'quantity'): void
    {
        if ($this->track_serials && abs($quantity - round($quantity)) > 0.0000001) {
            throw \Illuminate\Validation\ValidationException::withMessages([$field => __('serial_tracking.whole_units')]);
        }
        if (!is_finite($quantity) || $quantity <= 0 || abs($quantity - round($quantity, 3)) > 0.0000001) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'Enter a positive quantity with at most 3 decimal places.',
            ]);
        }
        if (!$this->acceptsDecimalQuantity() && abs($quantity - round($quantity)) > 0.0000001) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => "{$this->name} must be entered in whole units.",
            ]);
        }
    }

    protected static function booted(): void
    {
        static::deleting(fn (Product $product) => $product->ensureNoRemainingInventory());

        static::saving(function (Product $product) {
            if ($product->exists && $product->isDirty('status') && $product->status === 'inactive') {
                $product->ensureNoRemainingInventory();
            }

            if ($product->track_serials) {
                if ($product->is_service || $product->track_inventory === false) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['track_serials' => __('serial_tracking.physical_only')]);
                }
                $product->allows_decimal = false;
            }
        });
    }

    /** Deactivation must follow an explicit sale, write-off or stock correction. */
    public function ensureNoRemainingInventory(): void
    {
        if ($this->stocks()->where('business_id', $this->business_id)->where('quantity', '!=', 0)->exists()
            || $this->purchaseItems()->where('business_id', $this->business_id)->where('remaining_qty', '>', 0)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'status' => __('inventory_reconciliation.stock_before_deactivation'),
            ]);
        }
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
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

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function foodOrderItems(): HasMany
    {
        return $this->hasMany(FoodOrderItem::class, 'product_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ProductLike::class);
    }

    /**
     * Get the default or branch-specific description.
     */
    public function description_data(): HasOne
    {
        return $this->hasOne(ProductDescription::class)->whereNull('branch_id');
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function activeRecipe(): HasOne
    {
        return $this->hasOne(ProductRecipe::class)->where('is_active', true)->latestOfMany();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    public function scopeIngredients($query)
    {
        return $query->whereIn('product_type', [self::TYPE_INGREDIENT, self::TYPE_BOTH]);
    }

    public function scopeSellable($query)
    {
        return $query->whereIn('product_type', [self::TYPE_SELLABLE, self::TYPE_BOTH]);
    }

    public function scopeInventoryTracked($query)
    {
        return $query->where('is_service', false)->where('track_inventory', true);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */
    public function isIngredient(): bool
    {
        return in_array($this->product_type, [self::TYPE_INGREDIENT, self::TYPE_BOTH], true);
    }

    public function isSellable(): bool
    {
        return in_array($this->product_type, [self::TYPE_SELLABLE, self::TYPE_BOTH], true) || empty($this->product_type);
    }

    public function tracksInventory(): bool
    {
        return !$this->is_service && ($this->track_inventory ?? true);
    }

    public function inventoryBatches(): HasMany
    {
        return $this->hasMany(InventoryStockBatch::class);
    }

    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(ProductRecipeItem::class, 'ingredient_product_id');
    }

    public function unitConversions(): HasMany
    {
        return $this->hasMany(UnitConversion::class);
    }

    public function productionBatches(): HasMany
    {
        return $this->hasMany(KitchenProductionBatch::class);
    }
}
