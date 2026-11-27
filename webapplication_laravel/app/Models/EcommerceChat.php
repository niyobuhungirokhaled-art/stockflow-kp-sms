<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EcommerceChat extends Model
{
    protected $fillable = [
        'uuid',
        'business_id',
        'branch_id',
        'customer_id',
        'guest_session_id',
        'status',
        'assigned_to',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function messages()
    {
        return $this->hasMany(EcommerceChatMessage::class);
    }

    public function lastMessage()
    {
        return $this->hasOne(EcommerceChatMessage::class)->latestOfMany();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
