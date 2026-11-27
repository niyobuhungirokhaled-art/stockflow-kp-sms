<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuestFolio extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Folio Statuses
    |--------------------------------------------------------------------------
    */

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_VOID = 'void';

    public const PAYMENT_STATUS_UNPAID = 'unpaid';
    public const PAYMENT_STATUS_PARTIAL = 'partial';
    public const PAYMENT_STATUS_PAID = 'paid';
    public const PAYMENT_STATUS_CREDIT = 'credit';


    /*
    |--------------------------------------------------------------------------
    | Mass Assignable Fields
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'business_id',
        'branch_id',

        'folio_number',

        'guest_id',
        'reservation_id',
        'check_in_id',

        'currency',

        'status',
        'payment_status',

        'opened_at',
        'closed_at',

        'subtotal',
        'discount_total',
        'tax_total',
        'charges_total',
        'payments_total',
        'balance_due',

        'notes',

        'created_by',
        'closed_by',
    ];


    /*
    |--------------------------------------------------------------------------
    | Casts
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',

        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'charges_total' => 'decimal:2',
        'payments_total' => 'decimal:2',
        'balance_due' => 'decimal:2',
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

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(
            ReservationHotel::class,
            'reservation_id'
        );
    }

    public function checkIn(): BelongsTo
    {
        return $this->belongsTo(
            CheckIn::class,
            'check_in_id'
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(
            GuestFolioItem::class,
            'guest_folio_id'
        );
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(
            GuestFolioPaymentAllocation::class,
            'guest_folio_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    */

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'closed_by'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isVoid(): bool
    {
        return $this->status === self::STATUS_VOID;
    }

    /**
     * Generate a unique, concurrency-safe folio number for a business and year.
     * Example: FOL-2026-000001
     * MUST be called inside a transaction that locks the Business row.
     */
    public static function generateFolioNumber(int $businessId, ?string $year = null): string
    {
        $year = $year ?? date('Y');
        $prefix = "FOL-{$year}-";

        $existingNumbers = static::where('business_id', $businessId)
            ->where('folio_number', 'like', "{$prefix}%")
            ->pluck('folio_number');

        $maxNumber = 0;

        foreach ($existingNumbers as $folioNum) {
            $parts = explode('-', $folioNum);
            $lastPart = end($parts);
            if (is_numeric($lastPart)) {
                $num = (int) $lastPart;
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNum = $maxNumber + 1;

        return $prefix . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
    }


    /*
    |--------------------------------------------------------------------------
    | Recalculate Folio Totals (Placeholder for Phase 2)
    |--------------------------------------------------------------------------
    */

    public function recalculateTotals(): void
    {
        // Placeholder method: Full recalculation will be implemented in Phase 2
        // when GuestFolioItem and PaymentAllocations models are introduced.
    }
}