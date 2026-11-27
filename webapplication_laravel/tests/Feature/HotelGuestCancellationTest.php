<?php

namespace Tests\Feature;

use App\Models\ReservationHotel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HotelGuestCancellationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'app.key' => 'hotel-test-key']);
        DB::purge('sqlite');
        Schema::create('reservationshotel', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number');
            $table->string('status');
            $table->unsignedBigInteger('guest_id')->nullable();
            $table->decimal('paid_amount')->default(0);
            $table->string('payment_status')->default('unpaid');
            $table->timestamps();
        });
        Schema::create('rooms', function (Blueprint $table) { $table->id(); });
        Schema::create('reservation_rooms', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('room_id'); $table->unsignedBigInteger('reservation_id');
            $table->decimal('price_per_night')->default(0);
        });
    }

    private function booking(string $status = 'pending'): ReservationHotel
    {
        return ReservationHotel::create(['booking_number' => 'BK-TEST1234', 'status' => $status, 'paid_amount' => 30000, 'payment_status' => 'partially_paid']);
    }

    private function token(ReservationHotel $booking): string
    {
        return hash_hmac('sha256', 'hotel-cancel:' . $booking->id . ':' . $booking->booking_number, config('app.key'));
    }

    public function test_guest_can_cancel_and_retry_without_changing_payments(): void
    {
        $booking = $this->booking('confirmed');
        $payload = ['cancellation_token' => $this->token($booking)];
        $this->postJson('/api/hotel/reservations/BK-TEST1234/cancel', $payload)->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson('/api/hotel/reservations/BK-TEST1234/cancel', $payload)->assertOk();
        $this->assertDatabaseHas('reservationshotel', ['id' => $booking->id, 'status' => 'cancelled', 'paid_amount' => 30000, 'payment_status' => 'partially_paid']);
    }

    public function test_booking_reference_alone_does_not_authorize_cancellation(): void
    {
        $booking = $this->booking();
        $this->postJson('/api/hotel/reservations/BK-TEST1234/cancel')->assertUnprocessable();
        $this->postJson('/api/hotel/reservations/BK-TEST1234/cancel', ['cancellation_token' => str_repeat('x', 64)])->assertForbidden();
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_another_booking_token_cannot_cancel_this_booking(): void
    {
        $booking = $this->booking();
        $other = ReservationHotel::create(['booking_number' => 'BK-OTHER', 'status' => 'pending']);
        $this->postJson('/api/hotel/reservations/BK-TEST1234/cancel', ['cancellation_token' => $this->token($other)])->assertForbidden();
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_checked_in_booking_requires_reception(): void
    {
        $booking = $this->booking('checked_in');
        $this->postJson('/api/hotel/reservations/BK-TEST1234/cancel', ['cancellation_token' => $this->token($booking)])->assertStatus(409);
        $this->assertSame('checked_in', $booking->fresh()->status);
    }

    public function test_cancelled_booking_cannot_be_revived_by_payment_actions(): void
    {
        $booking = $this->booking('cancelled');
        $this->postJson('/api/hotel/reservations/BK-TEST1234/upload-proof')->assertStatus(409);
        $this->postJson('/api/hotel/reservations/BK-TEST1234/verify')->assertStatus(409);
        $this->assertSame('cancelled', $booking->fresh()->status);
    }
}
