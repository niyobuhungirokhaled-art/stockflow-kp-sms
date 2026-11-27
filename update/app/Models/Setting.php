<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'currency',
        'timezone',
        'low_stock_notification',
        'allow_negative_stock',
        'receipt_footer',
    ];

    protected $casts = [
        'low_stock_notification' => 'boolean',
        'allow_negative_stock' => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
