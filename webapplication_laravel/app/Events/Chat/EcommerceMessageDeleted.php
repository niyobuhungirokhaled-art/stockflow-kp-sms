<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EcommerceMessageDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $messageId;
    public $chatId;

    public function __construct($messageId, $chatId)
    {
        $this->messageId = $messageId;
        $this->chatId = $chatId;
    }

    public function broadcastOn()
    {
        return [
            new Channel('ecommerce-chat.' . $this->chatId)
        ];
    }

    public function broadcastAs()
    {
        return 'EcommerceMessageDeleted';
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->messageId,
            'ecommerce_chat_id' => $this->chatId,
        ];
    }
}


