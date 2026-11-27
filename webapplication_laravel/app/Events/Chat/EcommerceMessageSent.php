<?php

namespace App\Events\Chat;

use App\Models\EcommerceChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EcommerceMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(EcommerceChatMessage $message)
    {
        $this->message = $message->load('chat');
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return [
            new Channel('ecommerce-chat.' . $this->message->ecommerce_chat_id)
        ];
    }

    public function broadcastAs()
    {
        return 'EcommerceMessageSent';
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->message->id,
            'ecommerce_chat_id' => $this->message->ecommerce_chat_id,
            'sender_type' => $this->message->sender_type,
            'message' => $this->message->message,
            'attachment_url' => $this->message->attachment_url,
            'created_at' => $this->message->created_at,
        ];
    }
}
