<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StorefrontOrderPlaced implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order->load(['items.product', 'branch', 'user']);
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('storefront-orders'),
            new Channel('storefront-orders.' . $this->order->business_id . '.' . $this->order->branch_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'StorefrontOrderPlaced';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'business_id' => $this->order->business_id,
            'branch_id' => $this->order->branch_id,
            'total_amount' => $this->order->total_amount,
            'status' => $this->order->status,
            'payment_status' => $this->order->payment_status,
            'customer_name' => $this->order->customer_name,
            'customer_phone' => $this->order->customer_phone,
            'note' => $this->order->note,
            'created_at' => $this->order->created_at->toIso8601String(),
            'items_count' => $this->order->items->count(),
            'branch_name' => $this->order->branch->name ?? 'N/A',
        ];
    }
}
