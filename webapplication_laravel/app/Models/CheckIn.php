<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckIn extends Model
{
    use HasFactory;

    protected $table = 'check_ins';

    protected $fillable = [
        'business_id',
        'branch_id',
        'reservation_id',
        'room_id',
        'guest_id',
        'checked_in_by',
        'check_in_time',
        'adults',
        'children',
        'room_rate',
        'deposit_amount',
        'notes',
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

    public function guest()
    {
        return $this->belongsTo(Guest::class);
    }

    public function checkedInBy()
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkOut()
    {
        return $this->hasOne(CheckOut::class, 'check_in_id');
    }

    public function folio()
    {
        return $this->hasOne(GuestFolio::class, 'check_in_id');
    }

    public function guestFolio()
    {
        return $this->hasOne(GuestFolio::class, 'check_in_id');
    }

    public function serviceRequests()
    {
        return $this->hasMany(ServiceRequest::class, 'customer_id', 'guest_id');
    }
}
