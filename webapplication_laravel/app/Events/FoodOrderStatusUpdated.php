<?php

namespace App\Events;

use App\Models\FoodOrder;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FoodOrderStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public FoodOrder $order)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('hotel-room-service'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'FoodOrderStatusUpdated';
    }
}
