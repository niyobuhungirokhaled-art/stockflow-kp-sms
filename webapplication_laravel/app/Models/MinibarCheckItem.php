<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MinibarCheckItem extends Model
{
    use HasFactory;

    protected $table = 'minibar_check_items';

    protected $fillable = [
        'minibar_check_id',
        'minibar_product_id',
        'initial_stock',
        'consumed_qty',
        'restocked_qty',
        'unit_price',
        'total_amount',
        'notes',
    ];

    protected $casts = [
        'initial_stock' => 'integer',
        'consumed_qty' => 'integer',
        'restocked_qty' => 'integer',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function check(): BelongsTo
    {
        return $this->belongsTo(MinibarCheck::class, 'minibar_check_id');
    }

    public function minibarProduct(): BelongsTo
    {
        return $this->belongsTo(MinibarProduct::class, 'minibar_product_id');
    }
}
