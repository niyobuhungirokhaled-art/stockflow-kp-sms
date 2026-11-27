<?php

namespace App\Events;

use App\Models\ReservationHotel;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewReservationEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $reservation;
    public $message;

    public function __construct(ReservationHotel $reservation)
    {
        $reservation->loadMissing(['guest', 'rooms']);
        $this->reservation = $reservation;
        $firstRoom = $reservation->rooms->first();
        $roomNumber = $firstRoom ? ($firstRoom->room_number ?? $firstRoom->name ?? 'N/A') : 'N/A';
        $guestName = $reservation->guest->full_name ?? 'Guest';
        $amount = number_format($reservation->total_amount, 0);

        $this->message = "New reservation #{$reservation->booking_number} from {$guestName} for Room {$roomNumber} (TZS {$amount})";

        \Illuminate\Support\Facades\Log::info("📢 [REVERB BROADCAST] NewReservationEvent created for Booking #{$reservation->booking_number} (Business ID: {$reservation->business_id})");
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('hotel-reservations'),
            new Channel('hotel-reservations.' . $this->reservation->business_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'NewReservationEvent';
    }

    public function broadcastWith(): array
    {
        $firstRoom = $this->reservation->rooms->first();
        $roomNumber = $firstRoom ? ($firstRoom->room_number ?? $firstRoom->name ?? 'N/A') : 'N/A';
        $guestName = $this->reservation->guest->full_name ?? 'Guest';

        return [
            'id' => $this->reservation->id,
            'booking_number' => $this->reservation->booking_number,
            'guest_name' => $guestName,
            'guest_phone' => $this->reservation->guest->phone ?? '',
            'room_number' => $roomNumber,
            'check_in_date' => $this->reservation->check_in_date,
            'check_out_date' => $this->reservation->check_out_date,
            'total_amount' => (float)$this->reservation->total_amount,
            'formatted_amount' => 'TZS ' . number_format($this->reservation->total_amount, 0),
            'paid_amount' => (float)$this->reservation->paid_amount,
            'payment_status' => $this->reservation->payment_status,
            'payment_option' => $this->reservation->payment_option ?? 'full',
            'holding_amount' => (float)($this->reservation->holding_amount ?? 0),
            'formatted_holding_amount' => 'TZS ' . number_format($this->reservation->holding_amount ?? 0, 0),
            'transaction_reference' => $this->reservation->transaction_reference,
            'payment_proof_url' => $this->reservation->payment_proof_url,
            'status' => $this->reservation->status,
            'message' => $this->message,
            'created_at' => now()->toIso8601String(),
        ];
    }
}
