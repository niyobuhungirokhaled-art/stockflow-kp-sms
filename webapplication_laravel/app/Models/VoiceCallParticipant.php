<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VoiceCallParticipant extends Model
{
    use HasFactory;

    protected $table = 'voice_call_participants';

    protected $fillable = [
        'voice_call_id',
        'participant_type',
        'user_id',
        'guest_session_id',
        'identity',
        'joined_at',
        'left_at',
        'is_muted',
        'is_speaking',
        'connection_state',
        'metadata',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
        'is_muted' => 'boolean',
        'is_speaking' => 'boolean',
        'metadata' => 'array',
    ];

    public function voiceCall()
    {
        return $this->belongsTo(VoiceCall::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
