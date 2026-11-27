<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaundryOrder extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Statuses
    |--------------------------------------------------------------------------
    */

    public const STATUS_PENDING = 'pending';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_WASHING = 'washing';
    public const STATUS_DRYING = 'drying';
    public const STATUS_IRONING = 'ironing';
    public const STATUS_READY = 'ready';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    /*
    |--------------------------------------------------------------------------
    | Priority
    |--------------------------------------------------------------------------
    */

    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_EXPRESS = 'express';

    /*
    |--------------------------------------------------------------------------
    | Sources
    |--------------------------------------------------------------------------
    */

    public const SOURCE_RECEPTION = 'reception';
    public const SOURCE_GUEST_QR = 'guest_qr';
    public const SOURCE_ROOM_SERVICE = 'room_service';
    public const SOURCE_STAFF = 'staff';

    /*
    |--------------------------------------------------------------------------
    | Billing Methods
    |--------------------------------------------------------------------------
    */

    public const BILLING_FOLIO = 'folio';
    public const BILLING_DIRECT = 'direct';
    public const BILLING_COMPLIMENTARY = 'complimentary';

    protected $fillable = [
        'business_id',
        'branch_id',

        'order_number',

        'guest_id',
        'room_id',
        'check_in_id',
        'guest_folio_id',

        'source',
        'priority',
        'status',

        'order_date',
        'received_at',
        'processing_started_at',
        'expected_ready_at',
        'ready_at',
        'delivered_at',
        'cancelled_at',

        'subtotal',
        'discount',
        'express_charge',
        'additional_charge',
        'tax',
        'total',

        'billing_method',

        'posted_to_folio',
        'posted_to_folio_at',
        'guest_folio_item_id',

        'guest_notes',
        'internal_notes',
        'special_instructions',

        'received_by',
        'assigned_to',
        'ready_by',
        'delivered_by',
        'created_by',

        'cancelled_by',
        'cancel_reason',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'received_at' => 'datetime',
        'processing_started_at' => 'datetime',
        'expected_ready_at' => 'datetime',
        'ready_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',

        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'express_charge' => 'decimal:2',
        'additional_charge' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',

        'posted_to_folio' => 'boolean',
        'posted_to_folio_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function guest()
    {
        return $this->belongsTo(
            Customer::class,
            'guest_id'
        );
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function checkIn()
    {
        return $this->belongsTo(
            CheckIn::class,
            'check_in_id'
        );
    }

    public function guestFolio()
    {
        return $this->belongsTo(
            GuestFolio::class,
            'guest_folio_id'
        );
    }

    public function guestFolioItem()
    {
        return $this->belongsTo(
            GuestFolioItem::class,
            'guest_folio_item_id'
        );
    }

    public function items()
    {
        return $this->hasMany(
            LaundryOrderItem::class,
            'laundry_order_id'
        );
    }

    public function statusHistories()
    {
        return $this->hasMany(
            LaundryOrderStatusHistory::class,
            'laundry_order_id'
        )->orderBy('changed_at');
    }

    public function receiver()
    {
        return $this->belongsTo(
            User::class,
            'received_by'
        );
    }

    public function assignedStaff()
    {
        return $this->belongsTo(
            User::class,
            'assigned_to'
        );
    }

    public function readyBy()
    {
        return $this->belongsTo(
            User::class,
            'ready_by'
        );
    }

    public function deliveredBy()
    {
        return $this->belongsTo(
            User::class,
            'delivered_by'
        );
    }

    public function creator()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function cancelledBy()
    {
        return $this->belongsTo(
            User::class,
            'cancelled_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where(
            'business_id',
            $businessId
        );
    }

    public function scopeForBranch($query, ?int $branchId)
    {
        return $query->when(
            $branchId,
            fn ($q) => $q->where(
                'branch_id',
                $branchId
            )
        );
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', [
            self::STATUS_DELIVERED,
            self::STATUS_CANCELLED,
        ]);
    }

    public function scopePending($query)
    {
        return $query->where(
            'status',
            self::STATUS_PENDING
        );
    }

    public function scopeReady($query)
    {
        return $query->where(
            'status',
            self::STATUS_READY
        );
    }

    public function scopeExpress($query)
    {
        return $query->where(
            'priority',
            self::PRIORITY_EXPRESS
        );
    }

    public function scopeDelivered($query)
    {
        return $query->where(
            'status',
            self::STATUS_DELIVERED
        );
    }

    public function scopeNotCancelled($query)
    {
        return $query->where(
            'status',
            '!=',
            self::STATUS_CANCELLED
        );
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

    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY;
    }

    public function isDelivered(): bool
    {
        return $this->status === self::STATUS_DELIVERED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isExpress(): bool
    {
        return $this->priority === self::PRIORITY_EXPRESS;
    }

    public function canBeCancelled(): bool
    {
        return !in_array(
            $this->status,
            [
                self::STATUS_DELIVERED,
                self::STATUS_CANCELLED,
            ],
            true
        );
    }

    public function canPostToFolio(): bool
    {
        return $this->billing_method === self::BILLING_FOLIO
            && !$this->posted_to_folio
            && !empty($this->guest_folio_id)
            && !$this->isCancelled();
    }

    public function hasBeenPostedToFolio(): bool
    {
        return (bool) $this->posted_to_folio;
    }

    public function getItemsCountAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }
}
