<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransfer extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'transfer_number',
        'from_branch_id',
        'to_branch_id',
        'status',
        'total_items',
        'total_sent_quantity',
        'total_received_quantity',
        'total_cost',
        'shipping_cost',
        'notes',
        'rejection_reason',
        'created_by',
        'dispatched_at',
        'received_by',
        'received_at',
        'cancelled_by',
        'cancelled_at',
    ];

    protected $casts = [
        'total_sent_quantity' => 'decimal:3',
        'total_received_quantity' => 'decimal:3',
        'total_cost' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'dispatched_at' => 'datetime',
        'received_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class, 'stock_transfer_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(StockTransferReceipt::class, 'stock_transfer_id')
            ->oldest('received_at')
            ->oldest('id');
    }
}
