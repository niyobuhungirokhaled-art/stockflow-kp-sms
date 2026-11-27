<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationHotel extends Model
{
    use HasFactory;

    protected $table = 'reservationshotel';

    protected $fillable = [
        'business_id',
        'branch_id',
        'guest_id',
        'booking_number',
        'booking_source',
        'client_request_id',
        'request_fingerprint',
        'check_in_date',
        'check_out_date',
        'adults',
        'children',
        'special_requests',
        'room_rate',
        'number_of_nights',
        'room_subtotal',
        'currency',
        'subtotal',
        'discount',
        'tax',
        'total_amount',
        'paid_amount',
        'payment_status',
        'payment_proof_image',
        'transaction_reference',
        'payment_option',
        'holding_amount',
        'status',
        'created_by',
    ];

    protected $hidden = ['client_request_id', 'request_fingerprint'];

    protected $casts = [
        'check_in_date' => 'date:Y-m-d',
        'check_out_date' => 'date:Y-m-d',
        'room_rate' => 'decimal:2',
        'number_of_nights' => 'integer',
        'room_subtotal' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'holding_amount' => 'decimal:2',
    ];

    protected $appends = ['payment_proof_url'];

    public function getPaymentProofUrlAttribute()
    {
        if (empty($this->payment_proof_image)) {
            return null;
        }
        if (str_starts_with($this->payment_proof_image, 'http')) {
            return $this->payment_proof_image;
        }
        return asset($this->payment_proof_image);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function guest()
    {
        return $this->belongsTo(Guest::class, 'guest_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reservationRooms()
    {
        return $this->hasMany(ReservationRoom::class, 'reservation_id');
    }

    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'reservation_rooms', 'reservation_id', 'room_id')
            ->withPivot('price_per_night');
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class, 'reservation_id');
    }

    public function folios()
    {
        return $this->hasMany(GuestFolio::class, 'reservation_id');
    }
}
