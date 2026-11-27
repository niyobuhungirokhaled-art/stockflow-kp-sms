<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransferReceipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_transfer_id',
        'business_id',
        'branch_id',
        'receipt_number',
        'total_received_quantity',
        'received_by',
        'received_at',
        'notes',
    ];

    protected $casts = [
        'total_received_quantity' => 'decimal:3',
        'received_at' => 'datetime',
    ];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferReceiptItem::class, 'stock_transfer_receipt_id');
    }
}
