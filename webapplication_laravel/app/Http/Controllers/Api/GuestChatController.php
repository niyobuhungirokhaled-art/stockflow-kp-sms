<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\GuestChatIdentityService;
use App\Services\ConversationService;
use App\Services\ChatMessageService;
use App\Services\MessageStatusService;
use App\Events\Chat\TypingEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class GuestChatController extends Controller
{
    protected GuestChatIdentityService $identityService;
    protected ConversationService $conversationService;
    protected ChatMessageService $messageService;
    protected MessageStatusService $statusService;

    public function __construct(
        GuestChatIdentityService $identityService,
        ConversationService $conversationService,
        ChatMessageService $messageService,
        MessageStatusService $statusService
    ) {
        $this->identityService = $identityService;
        $this->conversationService = $conversationService;
        $this->messageService = $messageService;
        $this->statusService = $statusService;
    }

    /**
     * Get or initialize guest conversation for a room.
     */
    public function getOrCreateConversation(Request $request)
    {
        $validated = $request->validate([
            'business_id' => 'required|integer',
            'branch_id' => 'required|integer',
            'room_id' => 'required|integer',
            'guest_session_id' => 'nullable|string',
            'guest_name' => 'nullable|string|max:100',
        ]);

        $identity = $this->identityService->resolveGuestIdentity(
            $validated['business_id'],
            $validated['branch_id'],
            $validated['room_id'],
            $validated['guest_session_id'] ?? null
        );

        $conversation = $this->conversationService->getOrCreateGuestConversation(
            $identity['business_id'],
            $identity['branch_id'],
            $identity['room']->id,
            $identity['guest_session_id'],
            $validated['guest_name'] ?? null
        );

        $guestToken = $this->identityService->generateGuestToken(
            $conversation->uuid,
            $identity['guest_session_id'],
            $identity['room']->id
        );

        return response()->json([
            'success' => true,
            'is_occupied' => (bool) $identity['check_in'],
            'check_in' => $identity['check_in'] ? [
                'id' => $identity['check_in']->id,
                'guest_name' => $identity['check_in']->guest->name ?? null,
                'check_in_date' => $identity['check_in']->check_in_date,
                'expected_check_out' => $identity['check_in']->expected_check_out,
                'status' => $identity['check_in']->status,
            ] : null,
            'conversation' => [
                'id' => $conversation->id,
                'uuid' => $conversation->uuid,
                'business_id' => $conversation->business_id,
                'branch_id' => $conversation->branch_id,
                'room_id' => $conversation->room_id,
                'room_number' => $conversation->room->room_number ?? $conversation->room->name ?? (string) $conversation->room_id,
                'title' => $conversation->title,
                'status' => $conversation->status,
                'type' => $conversation->type,
            ],
            'guest_session_id' => $identity['guest_session_id'],
            'guest_token' => $guestToken,
        ]);
    }

    /**
     * Fetch messages for a guest conversation.
     */
    public function getMessages(Request $request, string $conversationUuid)
    {
        $request->validate([
            'guest_session_id' => 'required|string',
            'before_id' => 'nullable|integer',
        ]);

        $conversation = Conversation::where('uuid', $conversationUuid)->firstOrFail();

        // Privacy & Security: If conversation is closed, do NOT return messages to guest
        if ($conversation->status !== Conversation::STATUS_ACTIVE) {
            return response()->json([
                'success' => true,
                'messages' => [],
                'is_closed' => true,
            ]);
        }

        // Mark conversation messages as read for guest
        $this->statusService->markConversationAsRead($conversation, null, $request->guest_session_id);

        $messages = $this->messageService->getConversationMessages(
            $conversation,
            50,
            $request->before_id ? (int) $request->before_id : null
        );

        $formatted = $messages->map(function ($msg) {
            return [
                'id' => $msg->id,
                'conversation_id' => $msg->conversation_id,
                'sender_type' => $msg->sender_type,
                'sender_id' => $msg->sender_id,
                'sender_name' => $msg->sender ? $msg->sender->name : ($msg->sender_type === 'guest' ? 'Guest' : 'System'),
                'guest_session_id' => $msg->guest_session_id,
                'message_type' => $msg->message_type,
                'message' => $msg->message,
                'reply_to_id' => $msg->reply_to_id,
                'reply_to' => $msg->replyTo ? [
                    'id' => $msg->replyTo->id,
                    'message' => $msg->replyTo->message,
                    'sender_type' => $msg->replyTo->sender_type,
                ] : null,
                'is_edited' => (bool) $msg->is_edited,
                'metadata' => $msg->metadata,
                'created_at' => $msg->created_at->toIso8601String(),
                'time' => $msg->created_at->format('H:i'),
            ];
        });

        return response()->json([
            'success' => true,
            'messages' => $formatted,
        ]);
    }

    /**
     * Send a message from guest.
     */
    public function sendMessage(Request $request, string $conversationUuid)
    {
        $validated = $request->validate([
            'guest_session_id' => 'required|string',
            'message' => 'required|string|max:5000',
            'reply_to_id' => 'nullable|integer',
            'message_type' => 'nullable|string|in:text,image,file,audio,voice_note',
        ]);

        $conversation = Conversation::where('uuid', $conversationUuid)->firstOrFail();

        $message = $this->messageService->sendGuestMessage(
            $conversation,
            $validated['guest_session_id'],
            $validated['message'],
            $validated['reply_to_id'] ?? null,
            $validated['message_type'] ?? Message::TYPE_TEXT
        );

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'conversation_id' => $message->conversation_id,
                'sender_type' => $message->sender_type,
                'sender_id' => $message->sender_id,
                'sender_name' => 'Guest',
                'guest_session_id' => $message->guest_session_id,
                'message_type' => $message->message_type,
                'message' => $message->message,
                'reply_to_id' => $message->reply_to_id,
                'is_edited' => false,
                'created_at' => $message->created_at->toIso8601String(),
                'time' => $message->created_at->format('H:i'),
            ],
            'auto_reply' => null,
        ], 201);
    }

    /**
     * Mark conversation as read by guest.
     */
    public function markAsRead(Request $request, string $conversationUuid)
    {
        $validated = $request->validate([
            'guest_session_id' => 'required|string',
        ]);

        $conversation = Conversation::where('uuid', $conversationUuid)->firstOrFail();
        $this->statusService->markConversationAsRead($conversation, null, $validated['guest_session_id']);

        return response()->json(['success' => true]);
    }

    /**
     * Broadcast typing indicator event.
     */
    public function sendTyping(Request $request, string $conversationUuid)
    {
        $validated = $request->validate([
            'guest_session_id' => 'required|string',
            'is_typing' => 'required|boolean',
            'guest_name' => 'nullable|string',
        ]);

        $conversation = Conversation::where('uuid', $conversationUuid)->firstOrFail();

        broadcast(new TypingEvent(
            $conversation->id,
            $conversation->uuid,
            $conversation->business_id,
            $conversation->branch_id,
            $validated['guest_name'] ?? 'Guest',
            'guest',
            (bool) $validated['is_typing']
        ))->toOthers();

        return response()->json(['success' => true]);
    }
}
