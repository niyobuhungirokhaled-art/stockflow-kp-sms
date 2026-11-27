<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCountEntry extends Model
{
    protected $fillable = ['uuid', 'project_id', 'temp_product_id', 'official_product_id', 'user_id', 'device_id', 'zone_id', 'quantity', 'counted_at', 'submission_hash'];

    protected $hidden = ['submission_hash'];

    protected $casts = ['quantity' => 'decimal:3', 'counted_at' => 'datetime'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(StockCountProject::class, 'project_id');
    }

    public function tempProduct(): BelongsTo
    {
        return $this->belongsTo(StockCountTempProduct::class, 'temp_product_id');
    }

    public function officialProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'official_product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(StockCountZone::class, 'zone_id');
    }
}
