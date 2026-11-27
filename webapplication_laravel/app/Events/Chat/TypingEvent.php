<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TypingEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $conversationId;
    public string $conversationUuid;
    public int $businessId;
    public int $branchId;
    public string $senderName;
    public string $senderType;
    public bool $isTyping;

    public function __construct(int $conversationId, string $conversationUuid, int $businessId, int $branchId, string $senderName, string $senderType, bool $isTyping = true)
    {
        $this->conversationId = $conversationId;
        $this->conversationUuid = $conversationUuid;
        $this->businessId = $businessId;
        $this->branchId = $branchId;
        $this->senderName = $senderName;
        $this->senderType = $senderType;
        $this->isTyping = $isTyping;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("business.{$this->businessId}.branch.{$this->branchId}.chat"),
            new PrivateChannel("conversation.{$this->conversationId}"),
            new Channel("conversation.uuid.{$this->conversationUuid}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'TypingEvent';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'conversation_uuid' => $this->conversationUuid,
            'sender_name' => $this->senderName,
            'sender_type' => $this->senderType,
            'is_typing' => $this->isTyping,
        ];
    }
}
