<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class GuestFolioItem extends Model
{
    use HasFactory;

    protected $table = 'guest_folio_items';

    /*
    |--------------------------------------------------------------------------
    | Entry Types
    |--------------------------------------------------------------------------
    */
    public const TYPE_CHARGE = 'charge';
    public const TYPE_CREDIT = 'credit';
    public const TYPE_DISCOUNT = 'discount';
    public const TYPE_ADJUSTMENT = 'adjustment';

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    */
    public const CATEGORY_ROOM_CHARGE = 'room_charge';
    public const CATEGORY_RESTAURANT = 'restaurant';
    public const CATEGORY_ROOM_SERVICE = 'room_service';
    public const CATEGORY_FOOD_BEVERAGE = 'food_beverage';
    public const CATEGORY_LAUNDRY = 'laundry';
    public const CATEGORY_MINIBAR = 'minibar';
    public const CATEGORY_EXTRA_BED = 'extra_bed';
    public const CATEGORY_DAMAGE = 'damage';
    public const CATEGORY_LATE_CHECKOUT = 'late_checkout';
    public const CATEGORY_EARLY_CHECKIN = 'early_checkin';
    public const CATEGORY_TAX = 'tax';
    public const CATEGORY_DISCOUNT = 'discount';
    public const CATEGORY_OTHER = 'other';

    /*
    |--------------------------------------------------------------------------
    | Statuses
    |--------------------------------------------------------------------------
    */
    public const STATUS_PENDING = 'pending';
    public const STATUS_POSTED = 'posted';
    public const STATUS_VOIDED = 'voided';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Fields
    |--------------------------------------------------------------------------
    */
    protected $fillable = [
        'business_id',
        'branch_id',
        'guest_folio_id',
        'room_id',

        'entry_type',
        'category',
        'description',

        'quantity',
        'unit_price',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',

        'service_date',
        'posted_at',

        'source_type',
        'source_id',
        'posting_key',

        'status',

        'posted_by',
        'voided_by',
        'voided_at',
        'void_reason',

        'metadata',
    ];

    /*
    |--------------------------------------------------------------------------
    | Attribute Casts
    |--------------------------------------------------------------------------
    */
    protected $casts = [
        'quantity' => 'decimal:3',

        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',

        'service_date' => 'date',
        'posted_at' => 'datetime',
        'voided_at' => 'datetime',

        'metadata' => 'array',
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

    public function folio(): BelongsTo
    {
        return $this->belongsTo(GuestFolio::class, 'guest_folio_id');
    }

    public function guestFolio(): BelongsTo
    {
        return $this->belongsTo(GuestFolio::class, 'guest_folio_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * Dynamically resolve product names / food item summary for ledger display.
     */
    public function getItemProductsSummaryAttribute(): ?string
    {
        // 1. Check metadata
        if (!empty($this->metadata['items_summary'])) {
            return $this->metadata['items_summary'];
        }
        if (!empty($this->metadata['product_name'])) {
            return $this->metadata['product_name'];
        }

        // 2. Check FoodOrder
        $foodOrder = null;
        if ($this->source instanceof FoodOrder) {
            $foodOrder = $this->source;
        } elseif (($this->source_type === FoodOrder::class || str_starts_with($this->posting_key ?? '', 'food_order_')) && $this->source_id) {
            $foodOrder = FoodOrder::with('items.product')->find($this->source_id);
        } elseif (str_starts_with($this->posting_key ?? '', 'food_order_')) {
            $orderId = (int) str_replace('food_order_', '', $this->posting_key);
            if ($orderId > 0) {
                $foodOrder = FoodOrder::with('items.product')->find($orderId);
            }
        }

        if ($foodOrder && $foodOrder->items->count() > 0) {
            return $foodOrder->items->map(function ($item) {
                $productName = $item->product?->name ?? 'Food Item';
                $qty = (float)$item->quantity == (int)$item->quantity ? (int)$item->quantity : $item->quantity;
                return "{$qty}x {$productName}";
            })->join(', ');
        }

        // 3. Check LaundryOrder
        $laundryOrder = null;
        if ($this->source instanceof LaundryOrder) {
            $laundryOrder = $this->source;
        } elseif (str_starts_with($this->posting_key ?? '', 'LAUNDRY_ORDER_') && $this->source_id) {
            $laundryOrder = LaundryOrder::with('items.laundryService')->find($this->source_id);
        } elseif (str_starts_with($this->posting_key ?? '', 'LAUNDRY_ORDER_')) {
            $laundryId = (int) str_replace('LAUNDRY_ORDER_', '', $this->posting_key);
            if ($laundryId > 0) {
                $laundryOrder = LaundryOrder::with('items.laundryService')->find($laundryId);
            }
        }

        if ($laundryOrder && $laundryOrder->items->count() > 0) {
            return $laundryOrder->items->map(function ($item) {
                $serviceName = $item->laundryService?->name ?? 'Laundry Item';
                return "{$item->quantity}x {$serviceName}";
            })->join(', ');
        }

        // 4. Check ServiceRequest
        if ($this->source instanceof ServiceRequest) {
            $sr = $this->source;
            if (!empty($sr->problem)) {
                return $sr->problem;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function isVoided(): bool
    {
        return $this->status === self::STATUS_VOIDED;
    }

    public function increasesBalance(): bool
    {
        return in_array(
            $this->entry_type,
            [
                self::TYPE_CHARGE,
                self::TYPE_ADJUSTMENT,
            ],
            true
        );
    }

    public function decreasesBalance(): bool
    {
        return in_array(
            $this->entry_type,
            [
                self::TYPE_CREDIT,
                self::TYPE_DISCOUNT,
            ],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    public function scopePosted($query)
    {
        return $query->where('status', self::STATUS_POSTED);
    }

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where('business_id', $businessId);
    }

    public function scopeCharges($query)
    {
        return $query->whereIn('entry_type', [self::TYPE_CHARGE, self::TYPE_ADJUSTMENT]);
    }

    public function scopeCredits($query)
    {
        return $query->whereIn('entry_type', [self::TYPE_CREDIT, self::TYPE_DISCOUNT]);
    }

    public function scopeActive($query)
    {
        return $query->where('status', '!=', self::STATUS_VOIDED);
    }
}
