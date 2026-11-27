<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'customer_id',
        'service_request_id',
        'sale_no',
        'sale_date',
        'subtotal',
        'discount',
        'tax',
        'additional_charges',
        'round_off',
        'total',
        'paid_amount',
        'due_amount',
        'payment_status',
        'sale_status',
        'note',
        'created_by',
        'historical_import_id',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'additional_charges' => 'decimal:2',
        'round_off' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
    ];

    public function scopeProforma(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('sales.sale_status', 'proforma')->orWhere('sales.payment_status', 'proforma');
        });
    }

    public function scopeWithoutProforma(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereNull('sales.sale_status')->orWhere('sales.sale_status', '!=', 'proforma');
        })->where(function (Builder $query) {
            $query->whereNull('sales.payment_status')->orWhere('sales.payment_status', '!=', 'proforma');
        });
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->withoutProforma()
            ->where(function (Builder $query) {
                $query->where('due_amount', '>', 0)->orWhereIn('payment_status', ['due', 'partial']);
            })
            ->where(function (Builder $query) {
                $query->whereNull('payment_status')->orWhere('payment_status', '!=', 'returned');
            });
    }

    public function scopeWithoutFullyReturned(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereNull('sales.payment_status')->orWhere('sales.payment_status', '!=', 'returned');
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function order(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    // Service-request additional charges are outside materials, passed through to the customer.
    public function getProfitAdditionalChargesAttribute(): float
    {
        return $this->service_request_id ? 0.0 : (float) ($this->additional_charges ?? 0);
    }

    public static function profitAdditionalChargesSql(string $table = 'sales'): string
    {
        return "CASE WHEN {$table}.service_request_id IS NULL THEN COALESCE({$table}.additional_charges, 0) ELSE 0 END";
    }

    public function getProfitAttribute(): float
    {
        $itemsProfit = $this->items_sum_profit_amount ?? $this->items()->sum('profit_amount') ?? 0;
        $discount = $this->discount ?? 0;
        $additionalCharges = $this->profit_additional_charges;

        return (float) ($itemsProfit - $discount + $additionalCharges);
    }
}
