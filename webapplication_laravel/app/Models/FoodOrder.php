<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodOrder extends Model
{
    use HasFactory;

    protected $table = 'food_orders';

    // Order Types
    public const TYPE_ROOM_SERVICE = 'room_service';
    public const TYPE_RESTAURANT   = 'restaurant';
    public const TYPE_TAKEAWAY     = 'takeaway';

    // Statuses
    public const STATUS_PENDING    = 'pending';
    public const STATUS_ACCEPTED   = 'accepted';
    public const STATUS_PREPARING  = 'preparing';
    public const STATUS_READY      = 'ready';
    public const STATUS_DELIVERING = 'delivering';
    public const STATUS_DELIVERED  = 'delivered';
    public const STATUS_CANCELLED  = 'cancelled';

    protected $fillable = [
        'business_id',
        'branch_id',
        'room_service_request_id',
        'reservation_id',
        'checkin_id',
        'room_id',
        'guest_id',
        'order_no',
        'order_type',
        'status',
        'subtotal',
        'tax_amount',
        'service_charge',
        'discount_amount',
        'total_amount',
        'total_food_cost',
        'gross_profit',
        'charged_to_room',
        'folio_posted_at',
        'guest_notes',
        'kitchen_notes',
        'cancel_reason',
        'created_by',
        'accepted_by',
        'prepared_by',
        'delivered_by',
        'cancelled_by',
        'ordered_at',
        'accepted_at',
        'preparing_at',
        'ready_at',
        'delivering_at',
        'delivered_at',
        'cancelled_at',
    ];

    protected $casts = [
        'subtotal'        => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'service_charge'  => 'decimal:2',
        'discount_amount'  => 'decimal:2',
        'total_amount'    => 'decimal:2',
        'total_food_cost' => 'decimal:2',
        'gross_profit'    => 'decimal:2',
        'charged_to_room' => 'boolean',
        'folio_posted_at' => 'datetime',
        'ordered_at'      => 'datetime',
        'accepted_at'     => 'datetime',
        'preparing_at'    => 'datetime',
        'ready_at'        => 'datetime',
        'delivering_at'   => 'datetime',
        'delivered_at'    => 'datetime',
        'cancelled_at'    => 'datetime',
    ];

    // Relationships
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function roomServiceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'room_service_request_id');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(ReservationHotel::class, 'reservation_id');
    }

    public function checkin(): BelongsTo
    {
        return $this->belongsTo(CheckIn::class, 'checkin_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FoodOrderItem::class, 'food_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function deliveredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
