<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Table extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'branch_id', 'table_number', 'capacity', 'shape', 'width', 'height', 'area',
        'x_position', 'y_position', 'qr_code_token', 'status'
    ];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function reservations() { return $this->hasMany(Reservation::class); }
    public function orders() { return $this->hasMany(Order::class); }
}
