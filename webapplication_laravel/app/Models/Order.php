<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'sale_id',
        'user_id',
        'order_number',
        'total_amount',
        'status',
        'payment_status',
        'payment_method',
        'customer_name',
        'customer_phone',
        'note',
        'table_id',
        'customer_confirmed_at',
        'delivery_method',
        'delivery_fee',
        'delivery_latitude',
        'delivery_longitude',
        'transaction_id',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'customer_confirmed_at' => 'datetime',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }
}
