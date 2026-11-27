<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MinibarCheck extends Model
{
    use HasFactory;

    protected $table = 'minibar_checks';

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CHARGED = 'charged';
    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_DAILY_CHECK = 'daily_check';
    public const TYPE_CHECKOUT_CHECK = 'checkout_check';
    public const TYPE_RESTOCK_CHECK = 'restock_check';

    protected $fillable = [
        'business_id',
        'branch_id',
        'room_id',
        'check_in_id',
        'guest_folio_id',
        'checked_by',
        'check_type',
        'status',
        'total_consumption_amount',
        'checked_at',
        'voided_at',
        'voided_by',
        'void_reason',
        'notes',
    ];

    protected $casts = [
        'total_consumption_amount' => 'decimal:2',
        'checked_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function checkIn(): BelongsTo
    {
        return $this->belongsTo(CheckIn::class, 'check_in_id');
    }

    public function folio(): BelongsTo
    {
        return $this->belongsTo(GuestFolio::class, 'guest_folio_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MinibarCheckItem::class, 'minibar_check_id');
    }

    public function isVoided(): bool
    {
        return $this->status === self::STATUS_CANCELLED || !empty($this->voided_at);
    }
}
