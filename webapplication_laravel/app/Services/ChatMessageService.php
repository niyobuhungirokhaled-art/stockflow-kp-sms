<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Events\Chat\MessageSent;
use App\Events\Chat\MessageEdited;
use App\Events\Chat\MessageDeleted;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ChatMessageService
{
    protected MessageStatusService $statusService;

    public function __construct(MessageStatusService $statusService)
    {
        $this->statusService = $statusService;
    }

    /**
     * Send a message from guest.
     */
    public function sendGuestMessage(Conversation $conversation, string $guestSessionId, string $messageText, ?int $replyToId = null, string $messageType = Message::TYPE_TEXT, ?array $metadata = null): Message
    {
        $messageText = trim($messageText);
        if (empty($messageText)) {
            throw new InvalidArgumentException("Message cannot be empty.");
        }

        return DB::transaction(function () use ($conversation, $guestSessionId, $messageText, $replyToId, $messageType, $metadata) {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_type' => Message::SENDER_GUEST,
                'sender_id' => null,
                'guest_session_id' => $guestSessionId,
                'message_type' => $messageType,
                'message' => $messageText,
                'reply_to_id' => $replyToId,
                'metadata' => $metadata,
            ]);

            // Create recipient status records
            $this->statusService->createStatusesForMessage($message);

            // Update conversation last_message
            $conversation->updateLastMessage($message->id, $message->created_at);

            // Broadcast real-time event
            broadcast(new MessageSent($message))->toOthers();

            return $message->load(['conversation', 'sender', 'replyTo']);
        });
    }

    /**
     * Send a message from staff.
     */
    public function sendStaffMessage(Conversation $conversation, int $staffUserId, string $messageText, ?int $replyToId = null, string $messageType = Message::TYPE_TEXT, ?array $metadata = null): Message
    {
        $messageText = trim($messageText);
        if (empty($messageText)) {
            throw new InvalidArgumentException("Message cannot be empty.");
        }

        return DB::transaction(function () use ($conversation, $staffUserId, $messageText, $replyToId, $messageType, $metadata) {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_type' => Message::SENDER_STAFF,
                'sender_id' => $staffUserId,
                'guest_session_id' => null,
                'message_type' => $messageType,
                'message' => $messageText,
                'reply_to_id' => $replyToId,
                'metadata' => $metadata,
            ]);

            // Ensure staff participant exists
            $conversation->addStaffParticipant($staffUserId);

            // Create recipient status records
            $this->statusService->createStatusesForMessage($message);

            // Update conversation last_message
            $conversation->updateLastMessage($message->id, $message->created_at);

            // Broadcast real-time event
            broadcast(new MessageSent($message))->toOthers();

            return $message->load(['conversation', 'sender', 'replyTo']);
        });
    }

    /**
     * Send a bot message into conversation.
     */
    public function sendBotMessage(Conversation $conversation, string $messageText, ?int $replyToId = null, ?array $metadata = null): Message
    {
        $messageText = trim($messageText);
        if (empty($messageText)) {
            throw new InvalidArgumentException("Bot message cannot be empty.");
        }

        return DB::transaction(function () use ($conversation, $messageText, $replyToId, $metadata) {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_type' => Message::SENDER_BOT,
                'sender_id' => null,
                'guest_session_id' => null,
                'message_type' => Message::TYPE_TEXT,
                'message' => $messageText,
                'reply_to_id' => $replyToId,
                'metadata' => $metadata,
            ]);

            $this->statusService->createStatusesForMessage($message);
            $conversation->updateLastMessage($message->id, $message->created_at);
            broadcast(new MessageSent($message));

            return $message->load(['conversation', 'replyTo']);
        });
    }

    /**
     * Send a system message into conversation.
     */
    public function sendSystemMessage(Conversation $conversation, string $messageText, ?array $metadata = null): Message
    {
        return DB::transaction(function () use ($conversation, $messageText, $metadata) {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_type' => Message::SENDER_SYSTEM,
                'sender_id' => null,
                'guest_session_id' => null,
                'message_type' => Message::TYPE_SYSTEM,
                'message' => $messageText,
                'metadata' => $metadata,
            ]);

            $conversation->updateLastMessage($message->id, $message->created_at);
            broadcast(new MessageSent($message));

            return $message;
        });
    }

    /**
     * Edit message content (within edit window).
     */
    public function editMessage(Message $message, string $newContent): Message
    {
        $newContent = trim($newContent);
        if (empty($newContent)) {
            throw new InvalidArgumentException("Message content cannot be empty.");
        }

        $message->update([
            'message' => $newContent,
            'is_edited' => true,
            'edited_at' => now(),
        ]);

        broadcast(new MessageEdited($message));

        return $message;
    }

    /**
     * Soft delete message.
     */
    public function deleteMessage(Message $message): bool
    {
        broadcast(new MessageDeleted($message));
        return (bool) $message->delete();
    }

    /**
     * Fetch paginated chronological messages for a conversation.
     */
    public function getConversationMessages(Conversation $conversation, int $perPage = 50, ?int $beforeId = null)
    {
        $query = Message::with(['sender', 'replyTo', 'statuses'])
            ->where('conversation_id', $conversation->id);

        if ($beforeId) {
            $query->where('id', '<', $beforeId);
        }

        return $query->orderBy('created_at', 'asc')->take($perPage)->get();
    }
}
