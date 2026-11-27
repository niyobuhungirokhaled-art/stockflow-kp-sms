<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaundryOrderItem extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Status
    |--------------------------------------------------------------------------
    */

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'laundry_order_id',
        'laundry_service_id',

        'item_name',
        'service_name',
        'service_type',

        'quantity',

        'unit_price',
        'subtotal',

        'condition_before',
        'color',
        'brand',

        'stain_notes',
        'damage_notes',
        'special_instructions',

        'status',
        'completed_at',
    ];

    protected $casts = [
        'quantity' => 'integer',

        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',

        'completed_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function order()
    {
        return $this->belongsTo(
            LaundryOrder::class,
            'laundry_order_id'
        );
    }

    public function service()
    {
        return $this->belongsTo(
            LaundryService::class,
            'laundry_service_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePending($query)
    {
        return $query->where(
            'status',
            self::STATUS_PENDING
        );
    }

    public function scopeProcessing($query)
    {
        return $query->where(
            'status',
            self::STATUS_PROCESSING
        );
    }

    public function scopeCompleted($query)
    {
        return $query->where(
            'status',
            self::STATUS_COMPLETED
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function calculateSubtotal(): float
    {
        return round(
            ((float) $this->unit_price) * $this->quantity,
            2
        );
    }
}
