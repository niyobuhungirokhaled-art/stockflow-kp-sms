<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Conversation extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_ARCHIVED = 'archived';

    public const TYPE_ROOM_SERVICE = 'room_service';
    public const TYPE_FRONT_DESK = 'front_desk';
    public const TYPE_HOUSEKEEPING = 'housekeeping';
    public const TYPE_MAINTENANCE = 'maintenance';
    public const TYPE_RESTAURANT = 'restaurant';
    public const TYPE_GENERAL = 'general';

    protected $table = 'conversations';

    protected $fillable = [
        'uuid',
        'business_id',
        'branch_id',
        'room_id',
        'check_in_id',
        'type',
        'status',
        'title',
        'assigned_to',
        'last_message_id',
        'last_message_at',
        'created_by',
        'closed_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'closed_at' => 'datetime',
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

    // --- Relationships ---

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants()
    {
        return $this->hasMany(ConversationUser::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'conversation_users')
                    ->withPivot(['participant_type', 'guest_session_id', 'display_name', 'joined_at', 'left_at', 'is_active'])
                    ->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function voiceCalls()
    {
        return $this->hasMany(VoiceCall::class);
    }

    public function lastMessage()
    {
        return $this->belongsTo(Message::class, 'last_message_id');
    }

    // --- Scopes ---

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeForBusiness($query, $businessId)
    {
        return $query->where('business_id', $businessId);
    }

    public function scopeForBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeForRoom($query, $roomId)
    {
        return $query->where('room_id', $roomId);
    }

    public function scopeForCheckIn($query, $checkInId)
    {
        return $query->where('check_in_id', $checkInId);
    }

    public function scopeRecent($query)
    {
        return $query->orderByDesc('last_message_at');
    }

    // --- Helper Methods ---

    public static function findOrCreateRoomConversation($businessId, $branchId, $roomId, $checkInId = null, $type = self::TYPE_ROOM_SERVICE, $title = null)
    {
        // GUEST ISOLATION & CHECKOUT RESET:
        // Close previous conversations for this room if check_in_id is different or if room has no active checkin
        if ($checkInId) {
            static::where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('room_id', $roomId)
                ->where('status', self::STATUS_ACTIVE)
                ->where(function ($q) use ($checkInId) {
                    $q->whereNull('check_in_id')
                      ->orWhere('check_in_id', '!=', $checkInId);
                })
                ->update(['status' => self::STATUS_CLOSED, 'closed_at' => now()]);
        } else {
            // Close active conversations with old check-ins if room currently has no active stay
            static::where('business_id', $businessId)
                ->where('branch_id', $branchId)
                ->where('room_id', $roomId)
                ->where('status', self::STATUS_ACTIVE)
                ->whereNotNull('check_in_id')
                ->update(['status' => self::STATUS_CLOSED, 'closed_at' => now()]);
        }

        $query = static::where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('room_id', $roomId)
            ->where('status', self::STATUS_ACTIVE);

        if ($checkInId) {
            $query->where('check_in_id', $checkInId);
        } else {
            $query->whereNull('check_in_id');
        }

        $conversation = $query->first();

        if (!$conversation) {
            $conversation = static::create([
                'uuid' => (string) Str::uuid(),
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'room_id' => $roomId,
                'check_in_id' => $checkInId,
                'type' => $type,
                'status' => self::STATUS_ACTIVE,
                'title' => $title ?? "Room Service Chat",
            ]);
        }

        return $conversation;
    }

    public function addStaffParticipant($userId, $displayName = null)
    {
        return ConversationUser::firstOrCreate(
            [
                'conversation_id' => $this->id,
                'user_id' => $userId,
            ],
            [
                'participant_type' => 'staff',
                'display_name' => $displayName,
                'joined_at' => now(),
                'is_active' => true,
            ]
        );
    }

    public function addGuestParticipant($guestSessionId, $displayName = null)
    {
        return ConversationUser::firstOrCreate(
            [
                'conversation_id' => $this->id,
                'guest_session_id' => $guestSessionId,
            ],
            [
                'user_id' => null,
                'participant_type' => 'guest',
                'display_name' => $displayName ?? 'Guest',
                'joined_at' => now(),
                'is_active' => true,
            ]
        );
    }

    public function close()
    {
        return $this->update([
            'status' => self::STATUS_CLOSED,
            'closed_at' => now(),
        ]);
    }

    public function archive()
    {
        return $this->update([
            'status' => self::STATUS_ARCHIVED,
        ]);
    }

    public function reopen()
    {
        return $this->update([
            'status' => self::STATUS_ACTIVE,
            'closed_at' => null,
        ]);
    }

    public function updateLastMessage($messageId, $messageTime = null)
    {
        return $this->update([
            'last_message_id' => $messageId,
            'last_message_at' => $messageTime ?? now(),
        ]);
    }
}
