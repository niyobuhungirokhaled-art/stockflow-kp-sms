<?php

namespace App\Services\Hotel;

use App\Events\NewReservationEvent;
use App\Models\ReservationHotel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class ReservationNotification
{
    public function afterResponse(ReservationHotel $reservation): void
    {
        app()->terminating(function () use ($reservation) {
            try {
                Event::dispatch(new NewReservationEvent($reservation));
            } catch (\Throwable $exception) {
                Log::warning('Reservation saved; reception notification failed.', [
                    'reservation_id' => $reservation->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        });
    }
}
