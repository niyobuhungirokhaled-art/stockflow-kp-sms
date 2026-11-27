<?php

namespace App\Jobs;

use App\Models\ReservationHotel;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotifyVerifiedHotelReservation
{
    use Dispatchable, Queueable, SerializesModels;

    public function __construct(public ReservationHotel $reservation, public string $businessName)
    {
    }

    public function handle(): void
    {
        // Re-broadcast Reverb event so real-time clients & guest portal update status
        try {
            event(new \App\Events\NewReservationEvent($this->reservation));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Reverb Broadcast Error during verification: ' . $e->getMessage());
        }

        // Send automated confirmation email to guest if email exists
        if (!empty($this->reservation->guest?->email)) {
            try {
                $guestEmail = $this->reservation->guest->email;
                $guestName = e($this->reservation->guest->full_name);
                $bookingNo = e($this->reservation->booking_number);
                $checkIn = e($this->reservation->check_in_date);
                $checkOut = e($this->reservation->check_out_date);
                $totalAmount = number_format($this->reservation->total_amount, 0);
                $paidAmount = number_format($this->reservation->paid_amount, 0);
                $businessName = e($this->businessName);

                \Illuminate\Support\Facades\Mail::html("
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background: #0f172a; color: #ffffff; padding: 30px; border-radius: 16px; border: 1px solid #1e293b;'>
                        <div style='text-align: center; margin-bottom: 24px;'>
                            <h1 style='color: #10b981; margin-bottom: 8px;'>🎉 Reservation Confirmed!</h1>
                            <p style='color: #94a3b8; font-size: 14px;'>Dear {$guestName}, your reservation at <strong>{$businessName}</strong> has been successfully verified & confirmed.</p>
                        </div>
                        <div style='background: #1e293b; padding: 20px; border-radius: 12px; margin-bottom: 20px;'>
                            <table style='width: 100%; color: #ffffff; font-size: 14px;' cellpadding='8'>
                                <tr><td><strong>Booking Reference:</strong></td><td style='color: #f59e0b; font-weight: bold;'>#{$bookingNo}</td></tr>
                                <tr><td><strong>Check-in Date:</strong></td><td>{$checkIn}</td></tr>
                                <tr><td><strong>Check-out Date:</strong></td><td>{$checkOut}</td></tr>
                                <tr><td><strong>Total Amount:</strong></td><td>TZS {$totalAmount}</td></tr>
                                <tr><td><strong>Amount Paid:</strong></td><td style='color: #10b981; font-weight: bold;'>TZS {$paidAmount}</td></tr>
                                <tr><td><strong>Status:</strong></td><td><span style='background: #10b981; color: #fff; padding: 4px 12px; border-radius: 12px; font-weight: bold; font-size: 12px;'>CONFIRMED</span></td></tr>
                            </table>
                        </div>
                        <p style='color: #94a3b8; font-size: 13px; text-align: center;'>We look forward to hosting you! If you have any questions, please contact our reception.</p>
                    </div>
                ", function ($message) use ($guestEmail, $bookingNo, $businessName) {
                    $message->to($guestEmail)
                            ->subject("Reservation Confirmed - Booking #{$bookingNo} | {$businessName}");
                });
                \Illuminate\Support\Facades\Log::info("📧 Automated confirmation email dispatched to {$guestEmail} for Booking #{$bookingNo}");
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("❌ Failed to send reservation confirmation email: " . $e->getMessage());
            }
        }

    }
}
