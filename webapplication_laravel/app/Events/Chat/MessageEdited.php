<?php

namespace App\Events\Chat;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageEdited implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Message $message;

    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    public function broadcastOn(): array
    {
        $conv = $this->message->conversation;
        return [
            new PrivateChannel("business.{$conv->business_id}.branch.{$conv->branch_id}.chat"),
            new PrivateChannel("conversation.{$conv->id}"),
            new Channel("conversation.uuid.{$conv->uuid}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'MessageEdited';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'message' => $this->message->message,
            'is_edited' => true,
            'edited_at' => $this->message->edited_at ? $this->message->edited_at->toIso8601String() : now()->toIso8601String(),
        ];
    }
}
