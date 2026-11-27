<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomMinibarStock extends Model
{
    use HasFactory;

    protected $table = 'room_minibar_stocks';

    protected $fillable = [
        'business_id',
        'branch_id',
        'room_id',
        'minibar_product_id',
        'current_stock',
        'par_level',
        'reorder_level',
        'last_checked_at',
        'last_restocked_at',
    ];

    protected $casts = [
        'current_stock' => 'integer',
        'par_level' => 'integer',
        'reorder_level' => 'integer',
        'last_checked_at' => 'datetime',
        'last_restocked_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function minibarProduct(): BelongsTo
    {
        return $this->belongsTo(MinibarProduct::class, 'minibar_product_id');
    }
}
