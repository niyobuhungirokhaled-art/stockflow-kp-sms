<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EcommerceChatMessage extends Model
{
    protected $fillable = [
        'ecommerce_chat_id',
        'sender_type',
        'sender_id',
        'message',
        'attachment_url',
        'is_read_by_staff',
        'is_read_by_customer',
    ];

    protected $appends = ['staff_name'];

    protected $casts = [
        'is_read_by_staff' => 'boolean',
        'is_read_by_customer' => 'boolean',
    ];

    public function chat()
    {
        return $this->belongsTo(EcommerceChat::class, 'ecommerce_chat_id');
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function getStaffNameAttribute()
    {
        if ($this->sender_type === 'staff' && $this->staff) {
            return $this->staff->name;
        }
        return null;
    }
}
