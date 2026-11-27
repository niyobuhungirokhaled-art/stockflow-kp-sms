<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MessageStatus extends Model
{
    use HasFactory;

    public const STATUS_SENT = 'sent';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_READ = 'read';

    protected $fillable = [
        'message_id',
        'user_id',
        'guest_session_id',
        'status',
        'delivered_at',
        'read_at',
    ];

    protected $casts = [
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    public function message()
    {
        return $this->belongsTo(Message::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function markDelivered(): bool
    {
        if ($this->status === self::STATUS_READ) {
            return true;
        }

        return $this->update([
            'status' => self::STATUS_DELIVERED,
            'delivered_at' => $this->delivered_at ?: now(),
        ]);
    }

    public function markRead(): bool
    {
        return $this->update([
            'status' => self::STATUS_READ,
            'delivered_at' => $this->delivered_at ?: now(),
            'read_at' => $this->read_at ?: now(),
        ]);
    }
}