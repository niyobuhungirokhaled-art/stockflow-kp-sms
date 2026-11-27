<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageDelivered implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $conversationId;
    public string $conversationUuid;
    public int $businessId;
    public int $branchId;
    public array $messageIds;
    public ?int $userId;
    public ?string $guestSessionId;

    public function __construct(int $conversationId, string $conversationUuid, int $businessId, int $branchId, array $messageIds, ?int $userId = null, ?string $guestSessionId = null)
    {
        $this->conversationId = $conversationId;
        $this->conversationUuid = $conversationUuid;
        $this->businessId = $businessId;
        $this->branchId = $branchId;
        $this->messageIds = $messageIds;
        $this->userId = $userId;
        $this->guestSessionId = $guestSessionId;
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
        return 'MessageDelivered';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'conversation_uuid' => $this->conversationUuid,
            'message_ids' => $this->messageIds,
            'status' => 'delivered',
            'delivered_at' => now()->toIso8601String(),
        ];
    }
}
