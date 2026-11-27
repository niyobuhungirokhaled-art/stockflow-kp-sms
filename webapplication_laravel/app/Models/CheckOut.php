<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckOut extends Model
{
    use HasFactory;

    protected $table = 'check_outs';

    protected $fillable = [
        'business_id',
        'branch_id',
        'check_in_id',
        'reservation_id',
        'checked_out_by',
        'check_out_time',
        'room_charges',
        'additional_charges',
        'discount',
        'tax',
        'total_amount',
        'paid_amount',
        'balance',
        'notes',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function reservation()
    {
        return $this->belongsTo(ReservationHotel::class, 'reservation_id');
    }

    public function checkedOutBy()
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }
}
