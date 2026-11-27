<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchPriceAdjustment extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'old_price' => 'decimal:6',
        'new_price' => 'decimal:6',
        'remaining_qty' => 'decimal:3',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
