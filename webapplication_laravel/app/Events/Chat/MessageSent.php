<?php

namespace App\Events\Chat;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Message $message;

    public function __construct(Message $message)
    {
        $message->loadMissing(['conversation', 'sender', 'replyTo']);
        $this->message = $message;
    }

    public function broadcastOn(): array
    {
        $conv = $this->message->conversation;

        return [
            new PrivateChannel("business.{$conv->business_id}.branch.{$conv->branch_id}.chat"),
            new PrivateChannel("conversation.{$conv->id}"),
            new Channel("conversation.uuid.{$conv->uuid}"),
            new Channel("hotel-room-service"),
            new Channel("hotel-reservations"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'MessageSent';
    }

    public function broadcastWith(): array
    {
        $conv = $this->message->conversation;

        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'conversation_uuid' => $conv->uuid,
            'sender_type' => $this->message->sender_type,
            'sender_id' => $this->message->sender_id,
            'sender_name' => $this->message->sender ? $this->message->sender->name : ($this->message->sender_type === 'guest' ? 'Guest' : 'System'),
            'guest_session_id' => $this->message->guest_session_id,
            'message_type' => $this->message->message_type,
            'message' => $this->message->message,
            'reply_to_id' => $this->message->reply_to_id,
            'reply_to' => $this->message->replyTo ? [
                'id' => $this->message->replyTo->id,
                'message' => $this->message->replyTo->message,
                'sender_type' => $this->message->replyTo->sender_type,
            ] : null,
            'is_edited' => (bool) $this->message->is_edited,
            'metadata' => $this->message->metadata,
            'created_at' => $this->message->created_at->toIso8601String(),
            'time' => $this->message->created_at->format('H:i'),
        ];
    }
}
