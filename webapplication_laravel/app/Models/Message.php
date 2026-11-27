<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use HasFactory, SoftDeletes;

    public const SENDER_GUEST = 'guest';
    public const SENDER_STAFF = 'staff';
    public const SENDER_BOT = 'bot';
    public const SENDER_SYSTEM = 'system';

    public const TYPE_TEXT = 'text';
    public const TYPE_IMAGE = 'image';
    public const TYPE_FILE = 'file';
    public const TYPE_AUDIO = 'audio';
    public const TYPE_VOICE_NOTE = 'voice_note';
    public const TYPE_SYSTEM = 'system';
    public const TYPE_CALL = 'call';

    protected $table = 'messages';

    protected $fillable = [
        'conversation_id',
        'sender_type',
        'sender_id',
        'guest_session_id',
        'message_type',
        'message',
        'reply_to_id',
        'is_edited',
        'edited_at',
        'deleted_at',
        'metadata',
    ];

    protected $casts = [
        'is_edited' => 'boolean',
        'edited_at' => 'datetime',
        'deleted_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function replyTo()
    {
        return $this->belongsTo(Message::class, 'reply_to_id');
    }

    public function replies()
    {
        return $this->hasMany(Message::class, 'reply_to_id');
    }

    public function statuses()
    {
        return $this->hasMany(MessageStatus::class);
    }
}
