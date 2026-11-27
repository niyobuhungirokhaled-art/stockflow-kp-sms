<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id', 'branch_id', 'table_id', 'customer_id', 'event_id', 
        'guests_count', 'reserved_from', 'reserved_until', 'status', 'is_paid'
    ];

    public function business() { return $this->belongsTo(Business::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function table() { return $this->belongsTo(Table::class); }
    public function event() { return $this->belongsTo(Event::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
}
