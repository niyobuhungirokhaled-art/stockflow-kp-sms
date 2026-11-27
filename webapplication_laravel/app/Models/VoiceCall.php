<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class VoiceCall extends Model
{
    use HasFactory;

    public const STATUS_INITIATED = 'initiated';
    public const STATUS_RINGING = 'ringing';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_CONNECTING = 'connecting';
    public const STATUS_CONNECTED = 'connected';
    public const STATUS_RECONNECTING = 'reconnecting';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_MISSED = 'missed';
    public const STATUS_BUSY = 'busy';
    public const STATUS_FAILED = 'failed';
    public const STATUS_ENDED = 'ended';

    protected $table = 'voice_calls';

    protected $fillable = [
        'uuid',
        'conversation_id',
        'business_id',
        'branch_id',
        'room_id',
        'check_in_id',
        'caller_type',
        'caller_id',
        'caller_guest_session_id',
        'receiver_type',
        'receiver_id',
        'receiver_guest_session_id',
        'livekit_room_name',
        'status',
        'initiated_at',
        'ringing_at',
        'answered_at',
        'connecting_at',
        'connected_at',
        'ended_at',
        'duration_seconds',
        'ended_by_type',
        'ended_by_id',
        'ended_by_guest_session_id',
        'failure_reason',
        'metadata',
    ];

    protected $casts = [
        'initiated_at' => 'datetime',
        'ringing_at' => 'datetime',
        'answered_at' => 'datetime',
        'connecting_at' => 'datetime',
        'connected_at' => 'datetime',
        'ended_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function participants()
    {
        return $this->hasMany(VoiceCallParticipant::class);
    }

    public function caller()
    {
        return $this->belongsTo(User::class, 'caller_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
}
