<?php

namespace App\Events\VoiceCall;

use App\Models\VoiceCall;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

abstract class VoiceCallEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public VoiceCall $call;

    public function __construct(VoiceCall $call)
    {
        $this->call = $call->loadMissing(['conversation', 'room']);
    }

    public function broadcastOn(): array
    {
        $conv = $this->call->conversation;

        $channels = [
            new Channel("hotel-reservations.{$this->call->business_id}"),
            new Channel("hotel-reservations"),
            new Channel("hotel-room-service.{$this->call->business_id}"),
            new Channel("hotel-room-service"),
            new Channel("storefront-orders.{$this->call->business_id}"),
            new Channel("storefront-orders"),
            new Channel("ecommerce-chat.{$this->call->conversation_id}"),
            new PrivateChannel("call.{$this->call->uuid}"),
        ];

        if ($this->call->business_id) {
            $channels[] = new Channel("business.{$this->call->business_id}.voice-calls");
            $channels[] = new PrivateChannel("business.{$this->call->business_id}.voice-calls");
            if ($this->call->branch_id) {
                $channels[] = new Channel("business.{$this->call->business_id}.branch.{$this->call->branch_id}.voice-calls");
                $channels[] = new PrivateChannel("business.{$this->call->business_id}.branch.{$this->call->branch_id}.voice-calls");
            }
        }

        if ($this->call->caller_id) {
            $channels[] = new PrivateChannel("user.{$this->call->caller_id}.voice-calls");
        }

        if ($this->call->receiver_id) {
            $channels[] = new PrivateChannel("user.{$this->call->receiver_id}.voice-calls");
        }

        if ($conv && $conv->uuid) {
            if ($this->call->caller_guest_session_id) {
                $channels[] = new Channel("guest-call.{$conv->uuid}.{$this->call->caller_guest_session_id}");
            }

            if ($this->call->receiver_guest_session_id) {
                $channels[] = new Channel("guest-call.{$conv->uuid}.{$this->call->receiver_guest_session_id}");
            }
        }

        return array_values(array_filter($channels));
    }

    public function broadcastAs(): string
    {
        // Extracts event class name like VoiceCallRinging
        $classParts = explode('\\', get_class($this));
        return end($classParts);
    }

    public function broadcastWith(): array
    {
        return [
            'call_uuid' => $this->call->uuid,
            'conversation_id' => $this->call->conversation_id,
            'conversation_uuid' => $this->call->conversation->uuid,
            'room_number' => $this->call->room->room_number ?? $this->call->room->name ?? 'Guest',
            'caller_type' => $this->call->caller_type,
            'caller_name' => $this->call->caller ? $this->call->caller->name : 'Guest',
            'receiver_type' => $this->call->receiver_type,
            'receiver_name' => $this->call->receiver ? $this->call->receiver->name : 'Reception',
            'livekit_room_name' => $this->call->livekit_room_name,
            'status' => $this->call->status,
            'started_at' => $this->call->initiated_at ? $this->call->initiated_at->toIso8601String() : null,
            'duration_seconds' => $this->call->duration_seconds,
            'failure_reason' => $this->call->failure_reason,
        ];
    }
}
