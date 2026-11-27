<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'branch_id', 'title', 'banner_image', 
        'start_time', 'end_time', 'description'
    ];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function reservations() { return $this->hasMany(Reservation::class); }
}
