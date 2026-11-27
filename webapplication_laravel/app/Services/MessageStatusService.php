<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageStatus;
use App\Models\ConversationUser;
use Illuminate\Support\Facades\DB;

class MessageStatusService
{
    /**
     * Create recipient delivery statuses for a newly created message.
     */
    public function createStatusesForMessage(Message $message): void
    {
        $conversation = $message->conversation;
        $participants = $conversation->participants()->where('is_active', true)->get();

        foreach ($participants as $participant) {
            // Do not create status record for the sender
            if ($message->sender_type === 'staff' && $participant->participant_type === 'staff' && $participant->user_id == $message->sender_id) {
                continue;
            }
            if ($message->sender_type === 'guest' && $participant->participant_type === 'guest' && $participant->guest_session_id == $message->guest_session_id) {
                continue;
            }

            MessageStatus::firstOrCreate([
                'message_id' => $message->id,
                'user_id' => $participant->user_id,
                'guest_session_id' => $participant->guest_session_id,
            ], [
                'status' => MessageStatus::STATUS_SENT,
            ]);
        }
    }

    /**
     * Mark message as delivered for specific recipient user or guest.
     */
    public function markMessageDelivered(Message $message, ?int $userId = null, ?string $guestSessionId = null): void
    {
        $query = MessageStatus::where('message_id', $message->id);

        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($guestSessionId) {
            $query->where('guest_session_id', $guestSessionId);
        } else {
            return;
        }

        $statusRecord = $query->first();
        if ($statusRecord) {
            $statusRecord->markDelivered();
        }
    }

    /**
     * Mark all unread messages in a conversation as read for specified recipient.
     */
    public function markConversationAsRead(Conversation $conversation, ?int $userId = null, ?string $guestSessionId = null): array
    {
        $updatedMessageIds = [];

        DB::transaction(function () use ($conversation, $userId, $guestSessionId, &$updatedMessageIds) {
            $messageIds = Message::where('conversation_id', $conversation->id)->pluck('id');

            if ($messageIds->isEmpty()) {
                return;
            }

            $query = MessageStatus::whereIn('message_id', $messageIds)
                ->where('status', '!=', MessageStatus::STATUS_READ);

            if ($userId) {
                $query->where('user_id', $userId);
            } elseif ($guestSessionId) {
                $query->where('guest_session_id', $guestSessionId);
            } else {
                return;
            }

            $statuses = $query->get();
            foreach ($statuses as $st) {
                $st->markRead();
                $updatedMessageIds[] = $st->message_id;
            }
        });

        return $updatedMessageIds;
    }

    /**
     * Get unread messages count for a specific conversation and recipient.
     */
    public function getUnreadCount(int $conversationId, ?int $userId = null, ?string $guestSessionId = null): int
    {
        $messageIds = Message::where('conversation_id', $conversationId)->pluck('id');
        if ($messageIds->isEmpty()) {
            return 0;
        }

        $query = MessageStatus::whereIn('message_id', $messageIds)
            ->where('status', '!=', MessageStatus::STATUS_READ);

        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($guestSessionId) {
            $query->where('guest_session_id', $guestSessionId);
        } else {
            return 0;
        }

        return $query->count();
    }
}
