<?php

namespace Tests\Feature;

use App\Events\NewReservationEvent;
use App\Http\Controllers\Tenant\ReservationHotelController;
use App\Jobs\NotifyVerifiedHotelReservation;
use App\Models\{Business, Guest, ReservationHotel, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Bus, DB, Event, Mail, Schema};
use Tests\TestCase;

class HotelReservationVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $business = (new Business)->forceFill(['id' => 7, 'name' => 'Test Hotel']);
        $owner = (new User)->forceFill(['id' => 1, 'business_id' => 7, 'role' => 'business_owner']);
        $owner->setRelation('business', $business);
        $this->actingAs($owner);
        Bus::fake();
        Mail::shouldReceive('html')->never();
    }

    private function reservation(array $overrides = []): ReservationHotel
    {
        $database = getenv('STOCK_INTEGRITY_TEST_DATABASE');
        if (!$database || !preg_match('/^stockflow_integrity_test_[a-f0-9]+$/', $database)) {
            $this->markTestSkipped('An isolated test database is required.');
        }
        config(['database.default' => 'verification_test', 'database.connections.verification_test' => array_merge(config('database.connections.mysql'), ['database' => $database])]);
        DB::purge('verification_test');
        Schema::dropAllTables();
        Schema::create('reservationshotel', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->string('booking_number');
            $table->string('status'); $table->string('payment_option'); $table->string('payment_status');
            foreach (['paid_amount', 'holding_amount', 'total_amount'] as $field) $table->decimal($field, 15, 2);
            $table->timestamps();
        });
        return ReservationHotel::create(array_merge([
            'business_id' => 7, 'booking_number' => 'BK-TEST', 'status' => 'waiting_verification',
            'payment_option' => 'full', 'payment_status' => 'unpaid', 'paid_amount' => 0,
            'holding_amount' => 0, 'total_amount' => 100000,
        ], $overrides));
    }

    private function verify(ReservationHotel $reservation)
    {
        return (new ReservationHotelController)->verifyReservation(Request::create('/verify', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']), $reservation);
    }

    public function test_verification_returns_updated_bill_without_waiting_for_email_or_broadcast(): void
    {
        $reservation = $this->reservation();
        $response = $this->verify($reservation);
        $this->assertSame(200, $response->status());
        $this->assertSame('confirmed', $response->getData(true)['status']);
        $this->assertSame('100,000.00', $response->getData(true)['paid_amount']);
        $this->assertSame((string) strlen($response->getContent()), $response->headers->get('Content-Length'));
        $this->assertDatabaseHas('reservationshotel', ['id' => $reservation->id, 'status' => 'confirmed', 'payment_status' => 'paid', 'paid_amount' => 100000]);
        Bus::assertDispatchedAfterResponse(NotifyVerifiedHotelReservation::class, fn ($job) => $job->reservation->id === $reservation->id && $job->businessName === 'Test Hotel');
        Bus::assertNotDispatchedSync(NotifyVerifiedHotelReservation::class);
    }

    public function test_holding_payment_preserves_deposit_and_remaining_balance(): void
    {
        $reservation = $this->reservation(['payment_option' => 'holding', 'holding_amount' => 30000]);
        $response = $this->verify($reservation);
        $this->assertSame('30,000.00', $response->getData(true)['paid_amount']);
        $this->assertSame('partially_paid', $response->getData(true)['payment_status']);
    }

    public function test_repeated_verification_does_not_resend_or_overwrite_payment(): void
    {
        $reservation = $this->reservation();
        $this->verify($reservation);
        Bus::fake();
        $response = $this->verify($reservation);
        $this->assertSame(409, $response->status());
        Bus::assertNothingDispatched();
    }

    public function test_checked_out_reservation_cannot_be_reconfirmed(): void
    {
        $reservation = $this->reservation(['status' => 'checked_out', 'paid_amount' => 30000]);
        $this->assertSame(409, $this->verify($reservation)->status());
        $this->assertSame('checked_out', $reservation->fresh()->status);
        Bus::assertNothingDispatched();
    }

    public function test_verification_rejects_another_business(): void
    {
        $reservation = (new ReservationHotel)->forceFill(['id' => 8, 'business_id' => 99]);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->verify($reservation);
    }

    public function test_deferred_notifications_still_broadcast_and_send_confirmation_email(): void
    {
        Event::fake([NewReservationEvent::class]);
        $reservation = (new ReservationHotel)->forceFill(['id' => 1, 'business_id' => 7, 'booking_number' => 'BK-TEST', 'status' => 'confirmed', 'paid_amount' => 100000, 'total_amount' => 100000]);
        $reservation->setRelation('guest', (new Guest)->forceFill(['full_name' => 'Asha', 'email' => 'asha@example.com']));
        $reservation->setRelation('rooms', collect());
        // Replace the request-path guard with the deferred delivery expectation.
        Mail::swap(\Mockery::mock(\Illuminate\Contracts\Mail\Mailer::class));
        Mail::shouldReceive('html')->once()->withArgs(function ($html, $callback) {
            $this->assertStringContainsString('BK-TEST', $html);
            $message = \Mockery::mock(\Illuminate\Mail\Message::class);
            $message->shouldReceive('to')->with('asha@example.com')->once()->andReturnSelf();
            $message->shouldReceive('subject')->with('Reservation Confirmed - Booking #BK-TEST | Test Hotel')->once()->andReturnSelf();
            $callback($message);
            return true;
        });
        (new NotifyVerifiedHotelReservation($reservation, 'Test Hotel'))->handle();
        Event::assertDispatched(NewReservationEvent::class);
    }
}
