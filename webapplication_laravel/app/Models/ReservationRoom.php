<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'reservation_id',
        'room_id',
        'room_type_id',
        'price_per_night',
        'nights',
        'adults',
        'children',
        'subtotal',
        'status',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function reservation()
    {
        return $this->belongsTo(ReservationHotel::class, 'reservation_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }
}
