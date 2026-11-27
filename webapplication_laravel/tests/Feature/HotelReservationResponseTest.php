<?php

namespace Tests\Feature;

use App\Events\NewReservationEvent;
use App\Models\ReservationHotel;
use App\Services\Hotel\ReservationNotification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HotelReservationResponseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'app.key' => 'hotel-test-key']);
        DB::purge('sqlite');
        Schema::create('branches', function (Blueprint $t) { $t->id(); $t->integer('business_id'); });
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->integer('business_id'); });
        Schema::create('guests', function (Blueprint $t) {
            $t->id(); $t->integer('business_id'); $t->integer('branch_id');
            foreach (['phone','full_name','email','gender','nationality','id_type','id_number','address'] as $field) $t->string($field)->nullable();
            $t->timestamps();
        });
        Schema::create('room_types', function (Blueprint $t) { $t->id(); $t->integer('base_price'); });
        Schema::create('rooms', function (Blueprint $t) { $t->id(); $t->integer('business_id'); $t->integer('branch_id'); $t->integer('room_type_id'); $t->integer('price_override')->default(0); $t->string('name'); });
        Schema::create('settings', function (Blueprint $t) { $t->id(); $t->integer('business_id'); });
        Schema::create('reservationshotel', function (Blueprint $t) {
            $t->id();
            foreach (['business_id','branch_id','guest_id','adults','children','created_by'] as $field) $t->integer($field)->nullable();
            foreach (['booking_number','booking_source','check_in_date','check_out_date','special_requests','payment_status','payment_proof_image','transaction_reference','payment_option','status'] as $field) $t->string($field)->nullable();
            foreach (['subtotal','discount','tax','total_amount','paid_amount','holding_amount'] as $field) $t->decimal($field)->default(0);
            $t->timestamps();
        });
        (require database_path('migrations/2026_11_22_120000_add_hotel_reservation_request_key.php'))->up();
        Schema::create('reservation_rooms', function (Blueprint $t) {
            $t->id();
            foreach (['business_id','branch_id','reservation_id','room_id','room_type_id','price_per_night','nights','adults','children','subtotal'] as $field) $t->integer($field)->nullable();
            $t->string('status'); $t->timestamps();
        });
        DB::table('branches')->insert(['id' => 3, 'business_id' => 1]);
        DB::table('users')->insert(['id' => 1, 'business_id' => 1]);
        DB::table('room_types')->insert(['id' => 1, 'base_price' => 60000]);
        DB::table('rooms')->insert(['id' => 1, 'business_id' => 1, 'branch_id' => 3, 'room_type_id' => 1, 'name' => 'Deluxe']);
    }

    private function payload(): array
    {
        return ['client_request_id' => 'f50cdf53-3a10-4d33-98ba-4d8d954c51fa', 'room_id' => 1, 'guest_name' => 'Test Guest', 'guest_phone' => '+255712345678', 'check_in_date' => '2027-01-10', 'check_out_date' => '2027-01-11', 'adults' => 2, 'payment_option' => 'holding'];
    }

    public function test_creation_returns_before_broadcast_and_same_request_reuses_booking(): void
    {
        $this->mock(ReservationNotification::class)->shouldReceive('afterResponse')->once();
        $response = $this->postJson('/api/hotel/reservations?b=Mw==', $this->payload())->assertCreated();
        $number = $response->json('data.booking_number');
        $this->postJson('/api/hotel/reservations?b=Mw==', $this->payload())->assertOk()->assertJsonPath('data.booking_number', $number);
        $this->assertDatabaseCount('reservationshotel', 1);
        $this->assertDatabaseCount('reservation_rooms', 1);
        $this->assertArrayNotHasKey('client_request_id', $response->json('data.reservation'));
        $this->assertArrayNotHasKey('request_fingerprint', $response->json('data.reservation'));
    }

    public function test_reusing_key_for_changed_details_is_rejected(): void
    {
        $this->mock(ReservationNotification::class)->shouldReceive('afterResponse')->once();
        $this->postJson('/api/hotel/reservations?b=Mw==', $this->payload())->assertCreated();
        $changed = $this->payload(); $changed['adults'] = 1;
        $this->postJson('/api/hotel/reservations?b=Mw==', $changed)->assertStatus(409);
        $this->assertDatabaseCount('reservationshotel', 1);
    }

    public function test_notification_is_not_dispatched_until_application_termination(): void
    {
        Event::fake([NewReservationEvent::class]);
        $reservation = new ReservationHotel(['booking_number' => 'BK-DEFERRED', 'total_amount' => 60000]);
        $reservation->setRelation('guest', null)->setRelation('rooms', collect());
        app(ReservationNotification::class)->afterResponse($reservation);
        Event::assertNotDispatched(NewReservationEvent::class);
        $this->app->terminate();
        Event::assertDispatchedTimes(NewReservationEvent::class, 1);
    }
}
