<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Guest;
use App\Models\GuestFolio;
use App\Models\GuestFolioPaymentAllocation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\Tenant\Seller\SellerDashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class FolioDashboardHardeningTest extends TestCase
{
    use DatabaseTransactions;

    protected Business $business;
    protected Branch $branch1;
    protected Branch $branch2;
    protected User $user;
    protected Room $room1;
    protected Room $room2;
    protected SellerDashboardService $dashboardService;

    protected function setUp(): void
    {
        parent::setUp();

        $rand = Str::random(5);

        $this->business = Business::create([
            'name' => 'Grand Palace Hotel ' . $rand,
            'code' => 'BIZ-' . strtoupper($rand),
            'email' => 'info_' . $rand . '@grandpalace.com',
            'phone' => '0700000000',
            'status' => 'active',
            'timezone' => 'Africa/Dar_es_Salaam',
        ]);

        $this->branch1 = Branch::create([
            'business_id' => $this->business->id,
            'name' => 'Main Branch',
            'code' => 'MB01-' . $rand,
            'status' => 'active',
        ]);

        $this->branch2 = Branch::create([
            'business_id' => $this->business->id,
            'name' => 'Beach Annex',
            'code' => 'BA02-' . $rand,
            'status' => 'active',
        ]);

        $this->user = User::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'name' => 'Reception Manager',
            'email' => 'reception_' . $rand . '@grandpalace.com',
            'password' => bcrypt('password'),
            'role' => 'manager',
        ]);

        $roomType1 = RoomType::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'name' => 'Deluxe ' . $rand,
            'code' => 'RT1-' . $rand,
            'capacity' => 2,
            'base_price' => 50000.00,
        ]);

        $this->room1 = Room::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'room_type_id' => $roomType1->id,
            'room_number' => '101-' . $rand,
        ]);

        $this->room2 = Room::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'room_type_id' => $roomType1->id,
            'room_number' => '102-' . $rand,
        ]);

        $this->actingAs($this->user);
        $this->dashboardService = app(SellerDashboardService::class);
    }

    /** @test */
    public function todays_posted_payment_is_counted_in_today_folio_payments()
    {
        $guest = Guest::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'full_name' => 'Alice Johnson',
            'phone' => '0712345678',
        ]);

        $checkIn = CheckIn::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'guest_id' => $guest->id,
            'room_id' => $this->room1->id,
            'room_rate' => 50000.00,
            'checked_in_by' => $this->user->id,
            'check_in_date' => now()->toDateString(),
            'check_in_time' => now(),
            'status' => 'checked_in',
        ]);

        $folio = GuestFolio::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'check_in_id' => $checkIn->id,
            'guest_id' => $guest->id,
            'folio_number' => 'FOL-TEST-' . Str::random(5),
            'currency' => 'TZS',
            'status' => GuestFolio::STATUS_OPEN,
        ]);

        GuestFolioPaymentAllocation::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'guest_folio_id' => $folio->id,
            'payment_method' => 'cash',
            'amount' => 50000.00,
            'currency' => 'TZS',
            'payment_date' => now(),
            'status' => GuestFolioPaymentAllocation::STATUS_POSTED,
            'received_by' => $this->user->id,
        ]);

        $stats = $this->dashboardService->getStats($this->user->id, $this->business->id, $this->branch1->id);

        $this->assertEquals(50000.00, $stats['today_folio_payments']);
        $this->assertEquals(1, $stats['open_folios_count']);
        $this->assertEquals(1, $stats['active_checkins_count']);
    }

    /** @test */
    public function yesterdays_posted_payment_and_voided_payments_are_excluded_from_today_folio_payments()
    {
        $guest = Guest::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'full_name' => 'Bob Smith',
            'phone' => '0712345679',
        ]);

        $checkIn = CheckIn::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'guest_id' => $guest->id,
            'room_id' => $this->room2->id,
            'room_rate' => 50000.00,
            'checked_in_by' => $this->user->id,
            'check_in_date' => now()->subDay()->toDateString(),
            'check_in_time' => now()->subDay(),
            'status' => 'checked_in',
        ]);

        $folio = GuestFolio::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'check_in_id' => $checkIn->id,
            'guest_id' => $guest->id,
            'folio_number' => 'FOL-TEST-' . Str::random(5),
            'currency' => 'TZS',
            'status' => GuestFolio::STATUS_OPEN,
            'payments_total' => 67000.00,
        ]);

        // Yesterday's Posted Payment (17,000)
        GuestFolioPaymentAllocation::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'guest_folio_id' => $folio->id,
            'payment_method' => 'cash',
            'amount' => 17000.00,
            'currency' => 'TZS',
            'payment_date' => now()->subDay(),
            'status' => GuestFolioPaymentAllocation::STATUS_POSTED,
            'received_by' => $this->user->id,
        ]);

        // Today's Posted Payment (50,000)
        GuestFolioPaymentAllocation::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'guest_folio_id' => $folio->id,
            'payment_method' => 'cash',
            'amount' => 50000.00,
            'currency' => 'TZS',
            'payment_date' => now(),
            'status' => GuestFolioPaymentAllocation::STATUS_POSTED,
            'received_by' => $this->user->id,
        ]);

        // Today's Voided Payment (10,000 - should be EXCLUDED)
        GuestFolioPaymentAllocation::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch1->id,
            'guest_folio_id' => $folio->id,
            'payment_method' => 'cash',
            'amount' => 10000.00,
            'currency' => 'TZS',
            'payment_date' => now(),
            'status' => GuestFolioPaymentAllocation::STATUS_VOIDED,
            'received_by' => $this->user->id,
        ]);

        $stats = $this->dashboardService->getStats($this->user->id, $this->business->id, $this->branch1->id);

        // Today Folio Payments = 50,000 (excludes 17,000 yesterday & 10,000 voided)
        $this->assertEquals(50000.00, $stats['today_folio_payments']);

        // Cumulative Folio Payments_total is 67,000
        $this->assertEquals(67000.00, (float)$folio->payments_total);
    }

    /** @test */
    public function branch_scoping_excludes_payments_from_other_branches()
    {
        $guest = Guest::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch2->id,
            'full_name' => 'Charlie Brown',
            'phone' => '0712345680',
        ]);

        $folio = GuestFolio::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch2->id,
            'guest_id' => $guest->id,
            'folio_number' => 'FOL-BR2-' . Str::random(5),
            'currency' => 'TZS',
            'status' => GuestFolio::STATUS_OPEN,
        ]);

        // Branch 2 Payment (30,000)
        GuestFolioPaymentAllocation::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch2->id,
            'guest_folio_id' => $folio->id,
            'payment_method' => 'cash',
            'amount' => 30000.00,
            'currency' => 'TZS',
            'payment_date' => now(),
            'status' => GuestFolioPaymentAllocation::STATUS_POSTED,
            'received_by' => $this->user->id,
        ]);

        // Querying for Branch 1 stats should be 0
        $branch1Stats = $this->dashboardService->getStats($this->user->id, $this->business->id, $this->branch1->id);
        $this->assertEquals(0.00, $branch1Stats['today_folio_payments']);
        $this->assertEquals(0, $branch1Stats['open_folios_count']);

        // Querying for Branch 2 stats should be 30,000
        $branch2Stats = $this->dashboardService->getStats($this->user->id, $this->business->id, $this->branch2->id);
        $this->assertEquals(30000.00, $branch2Stats['today_folio_payments']);
        $this->assertEquals(1, $branch2Stats['open_folios_count']);
    }
}
