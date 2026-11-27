<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestFolioPaymentAllocation extends Model
{
    use HasFactory;

    protected $table = 'guest_folio_payment_allocations';

    public const STATUS_POSTED = 'posted';
    public const STATUS_VOIDED = 'voided';

    public const METHOD_CASH = 'cash';
    public const METHOD_CARD = 'card';
    public const METHOD_MOBILE_MONEY = 'mobile_money';
    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_DEPOSIT = 'deposit';
    public const METHOD_OTHER = 'other';

    protected $fillable = [
        'business_id',
        'branch_id',
        'guest_folio_id',
        'payment_method',
        'amount',
        'currency',
        'reference_number',
        'external_transaction_id',
        'payment_date',
        'status',
        'source_type',
        'source_id',
        'allocation_key',
        'notes',
        'metadata',
        'received_by',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'voided_at' => 'datetime',
        'metadata' => 'array',
    ];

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

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function isVoided(): bool
    {
        return $this->status === self::STATUS_VOIDED;
    }

    /**
     * Scope a query to only include active, posted payment allocations (excludes voided allocations).
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePosted($query)
    {
        return $query
            ->where('status', self::STATUS_POSTED)
            ->whereNull('voided_at');
    }
}
