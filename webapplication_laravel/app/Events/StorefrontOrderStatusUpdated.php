<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StorefrontOrderStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('storefront-orders'),
            new Channel('storefront-order-status.' . $this->order->order_number),
            new Channel('storefront-orders.' . $this->order->business_id . '.' . $this->order->branch_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'StorefrontOrderStatusUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'business_id' => $this->order->business_id,
            'branch_id' => $this->order->branch_id,
            'status' => $this->order->status,
            'payment_status' => $this->order->payment_status,
            'updated_at' => $this->order->updated_at->toIso8601String(),
            'customer_confirmed_at' => $this->order->customer_confirmed_at,
        ];
    }
}
