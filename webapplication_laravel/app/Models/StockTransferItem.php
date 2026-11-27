<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransferItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_transfer_id',
        'product_id',
        'quantity_sent',
        'quantity_received',
        'unit_cost',
        'total_cost',
        'notes',
        'input_unit_name',
        'input_quantity',
        'conversion_factor',
    ];

    protected $casts = [
        'input_quantity' => 'decimal:3',
        'conversion_factor' => 'decimal:6',
        'quantity_sent' => 'decimal:3',
        'quantity_received' => 'decimal:3',
        'unit_cost' => 'decimal:6',
        'total_cost' => 'decimal:2',
    ];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function receiptItems(): HasMany
    {
        return $this->hasMany(StockTransferReceiptItem::class, 'stock_transfer_item_id');
    }
}
