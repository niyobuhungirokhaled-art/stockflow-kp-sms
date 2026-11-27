<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Guest extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'full_name',
        'phone',
        'email',
        'gender',
        'nationality',
        'id_type',
        'id_number',
        'address',
        'notes',
    ];

    public function getNameAttribute(): string
    {
        return $this->full_name ?? '';
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function reservations()
    {
        return $this->hasMany(ReservationHotel::class, 'guest_id');
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class);
    }

    public function folios()
    {
        return $this->hasMany(GuestFolio::class, 'guest_id');
    }
}
