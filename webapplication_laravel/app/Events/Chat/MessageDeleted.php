<?php

namespace App\Events\Chat;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $messageId;
    public int $conversationId;

    public function __construct(Message $message)
    {
        $this->messageId = $message->id;
        $this->conversationId = $message->conversation_id;
    }

    public function broadcastOn(): array
    {
        $conv = Message::withTrashed()->find($this->messageId)?->conversation;
        if (!$conv) {
            return [];
        }

        return [
            new PrivateChannel("business.{$conv->business_id}.branch.{$conv->branch_id}.chat"),
            new PrivateChannel("conversation.{$conv->id}"),
            new Channel("conversation.uuid.{$conv->uuid}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'MessageDeleted';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->messageId,
            'conversation_id' => $this->conversationId,
            'is_deleted' => true,
        ];
    }
}
