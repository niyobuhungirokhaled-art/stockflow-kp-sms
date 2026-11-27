<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\CheckIn;
use App\Models\Guest;
use App\Models\GuestFolio;
use App\Models\GuestFolioItem;
use App\Models\MinibarCheck;
use App\Models\MinibarCheckItem;
use App\Models\MinibarProduct;
use App\Models\Product;
use App\Models\Room;
use App\Models\RoomMinibarStock;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\GuestFolioPostingService;
use App\Services\MinibarService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MinibarHardeningTest extends TestCase
{
    use DatabaseTransactions;

    protected Business $business;
    protected Branch $branch;
    protected User $user;
    protected Room $room;
    protected Product $product;
    protected MinibarProduct $minibarProduct;
    protected MinibarService $minibarService;

    protected function setUp(): void
    {
        parent::setUp();

        $rand = Str::random(5);

        $this->business = Business::create([
            'name' => 'Test Hotel Business ' . $rand,
            'code' => 'BIZ-' . strtoupper($rand),
            'email' => 'hotel_' . $rand . '@test.com',
        ]);

        $this->branch = Branch::create([
            'business_id' => $this->business->id,
            'name' => 'Main Branch ' . $rand,
            'code' => 'BR-' . strtoupper($rand),
            'status' => 'active',
        ]);

        $this->user = User::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'name' => 'Test Inspector ' . $rand,
            'email' => 'inspector_' . $rand . '@test.com',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($this->user);

        // Enable minibar settings
        DB::table('settings')->updateOrInsert(
            ['business_id' => $this->business->id],
            [
                'hotel_minibar_enabled' => true,
                'minibar_auto_charge_consumption' => true,
                'minibar_allow_beverage' => true,
                'minibar_require_staff_confirmation' => true,
                'updated_at' => now(),
            ]
        );

        $roomType = \App\Models\RoomType::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'name' => 'Suite ' . $rand,
            'code' => 'RT-' . strtoupper($rand),
            'capacity' => 2,
            'base_price' => 50000.00,
        ]);

        $this->room = Room::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'room_type_id' => $roomType->id,
            'has_minibar' => true,
            'room_number' => '102_' . $rand,
        ]);

        $this->product = Product::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'name' => 'Heineken Beer 500ml',
            'code' => 'HEIN-' . strtoupper($rand),
            'selling_price' => 4500.00,
            'status' => 'active',
        ]);

        $this->minibarProduct = MinibarProduct::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'product_id' => $this->product->id,
            'item_type' => MinibarProduct::TYPE_BEVERAGE,
            'price_override' => 4500.00,
            'par_level_default' => 4,
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        RoomMinibarStock::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'room_id' => $this->room->id,
            'minibar_product_id' => $this->minibarProduct->id,
            'current_stock' => 4,
            'par_level' => 4,
        ]);

        $this->minibarService = app(MinibarService::class);
    }

    /** @test */
    public function active_product_appears_in_inspection_setup_and_inspection_can_be_created()
    {
        $check = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 2,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);

        $this->assertEquals(1, $check->items->count());
        $this->assertEquals(2, $check->items->first()->consumed_qty);
        $this->assertEquals(9000.00, (float)$check->total_consumption_amount);
    }

    /** @test */
    public function deactivating_product_preserves_historical_inspection_items()
    {
        $check = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 2,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);

        // Deactivate minibar product
        $this->minibarProduct->update(['is_active' => false]);

        // Reload check items
        $check = $check->fresh(['items.minibarProduct.product']);
        $this->assertCount(1, $check->items);
        $this->assertEquals('Heineken Beer 500ml', $check->items->first()->minibarProduct->product->name);
        $this->assertFalse($check->items->first()->minibarProduct->is_active);
    }

    /** @test */
    public function draft_inspection_without_history_can_be_deleted()
    {
        $check = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 4,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);

        $this->assertEquals('pending', $check->status);

        $res = $this->minibarService->deleteInspection($check, $this->business->id);
        $this->assertTrue($res);
        $this->assertDatabaseMissing('minibar_checks', ['id' => $check->id]);
    }

    /** @test */
    public function charged_inspection_cannot_be_hard_deleted()
    {
        $check = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 2,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);

        $check->update(['status' => MinibarCheck::STATUS_CHARGED]);

        $this->expectException(DomainException::class);
        $this->minibarService->deleteInspection($check, $this->business->id);
    }

    /** @test */
    public function billing_void_reverses_charge_without_restoring_room_stock()
    {
        $rand = Str::random(4);
        $guest = Guest::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'full_name' => 'John Doe',
            'phone' => '0700' . rand(100000, 999999),
        ]);

        $checkIn = CheckIn::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'guest_id' => $guest->id,
            'room_id' => $this->room->id,
            'checked_in_by' => $this->user->id,
            'check_in_date' => now()->toDateString(),
            'check_in_time' => now(),
            'expected_checkout_date' => now()->addDays(1)->toDateString(),
            'room_rate' => 50000.00,
            'status' => 'checked_in',
        ]);

        $folio = GuestFolio::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'check_in_id' => $checkIn->id,
            'guest_id' => $guest->id,
            'folio_number' => 'FOL-' . strtoupper($rand),
            'currency' => 'TZS',
            'status' => GuestFolio::STATUS_OPEN,
        ]);

        $check = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 2,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);

        $chargedCheck = $this->minibarService->confirmAndChargeMinibarCheck($check, $this->user->id);

        // Room stock after consumption is 2
        $roomStockBeforeVoid = RoomMinibarStock::where('room_id', $this->room->id)
            ->where('minibar_product_id', $this->minibarProduct->id)
            ->first()->current_stock;
        $this->assertEquals(2, $roomStockBeforeVoid);

        // Execute Billing Void
        $voidedCheck = $this->minibarService->voidBilling($chargedCheck, 'Complimentary waiver for VIP guest', $this->user->id);

        // 1. Folio item is voided and charges_total is 0
        $folioItem = GuestFolioItem::where('guest_folio_id', $folio->id)->first();
        $this->assertEquals('voided', $folioItem->status);
        $recalculatedFolio = app(GuestFolioPostingService::class)->recalculateFolio($folio->fresh());
        $this->assertEquals(0.00, (float)$recalculatedFolio->charges_total);

        // 2. Room stock remains UNCHANGED (2)
        $roomStockAfterVoid = RoomMinibarStock::where('room_id', $this->room->id)
            ->where('minibar_product_id', $this->minibarProduct->id)
            ->first()->current_stock;
        $this->assertEquals(2, $roomStockAfterVoid);
    }

    /** @test */
    public function inspection_error_reversal_reverses_charge_and_restores_room_stock()
    {
        $rand = Str::random(4);
        $guest = Guest::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'full_name' => 'Jane Smith',
            'phone' => '0700' . rand(100000, 999999),
        ]);

        $checkIn = CheckIn::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'guest_id' => $guest->id,
            'room_id' => $this->room->id,
            'checked_in_by' => $this->user->id,
            'check_in_date' => now()->toDateString(),
            'check_in_time' => now(),
            'expected_checkout_date' => now()->addDays(1)->toDateString(),
            'room_rate' => 50000.00,
            'status' => 'checked_in',
        ]);

        $folio = GuestFolio::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'check_in_id' => $checkIn->id,
            'guest_id' => $guest->id,
            'folio_number' => 'FOL-' . strtoupper($rand),
            'currency' => 'TZS',
            'status' => GuestFolio::STATUS_OPEN,
        ]);

        $check = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 2,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);

        $chargedCheck = $this->minibarService->confirmAndChargeMinibarCheck($check, $this->user->id);

        // Execute Inspection Error Reversal
        $voidedCheck = $this->minibarService->reverseInspectionError($chargedCheck, 'Housekeeping miscount correction', $this->user->id);

        // 1. Folio item is voided
        $folioItem = GuestFolioItem::where('guest_folio_id', $folio->id)->first();
        $this->assertEquals('voided', $folioItem->status);

        // 2. Room stock is RESTORED from 2 back to 4
        $roomStockAfterReversal = RoomMinibarStock::where('room_id', $this->room->id)
            ->where('minibar_product_id', $this->minibarProduct->id)
            ->first()->current_stock;
        $this->assertEquals(4, $roomStockAfterReversal);

        // 3. StockMovement IN audit log created
        $this->assertDatabaseHas('stock_movements', [
            'reference_type' => MinibarCheck::class,
            'reference_id' => $chargedCheck->id,
            'type' => 'in',
            'quantity' => 2,
        ]);
    }

    /** @test */
    public function repeating_void_is_idempotent()
    {
        $check = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 2,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);

        $chargedCheck = $this->minibarService->confirmAndChargeMinibarCheck($check, $this->user->id);
        $firstVoid = $this->minibarService->voidMinibarCheck($chargedCheck, 'First void', $this->user->id);
        $secondVoid = $this->minibarService->voidMinibarCheck($firstVoid, 'Second void', $this->user->id);

        $this->assertEquals($firstVoid->id, $secondVoid->id);
        $this->assertEquals(MinibarCheck::STATUS_CANCELLED, $secondVoid->status);
    }

    /** @test */
    public function cross_tenant_delete_is_rejected()
    {
        $rand = Str::random(5);
        $otherBusiness = Business::create([
            'name' => 'Other Hotel ' . $rand,
            'code' => 'OTHER-' . strtoupper($rand),
            'email' => 'other_' . $rand . '@test.com',
        ]);

        $check = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 4,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);

        $this->expectException(DomainException::class);
        $this->minibarService->deleteInspection($check, $otherBusiness->id);
    }

    /** @test */
    public function bulk_delete_preserves_charged_inspections()
    {
        $draftCheck = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 4,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);

        $chargedCheck = $this->minibarService->createMinibarCheck($this->room, [
            [
                'minibar_product_id' => $this->minibarProduct->id,
                'initial_stock' => 4,
                'remaining_stock' => 2,
                'restocked_qty' => 0,
            ]
        ], $this->user->id);
        $chargedCheck->update(['status' => MinibarCheck::STATUS_CHARGED]);

        $result = $this->minibarService->bulkDeleteInspections([$draftCheck->id, $chargedCheck->id], $this->business->id);

        $this->assertEquals(1, $result['deleted_count']);
        $this->assertEquals(1, $result['preserved_count']);
        $this->assertDatabaseMissing('minibar_checks', ['id' => $draftCheck->id]);
        $this->assertDatabaseHas('minibar_checks', ['id' => $chargedCheck->id]);
    }

    /** @test */
    public function unassigning_room_product_with_current_stock_greater_than_zero_is_blocked()
    {
        $request = \Illuminate\Http\Request::create(route('tenant.minibar.rooms.stock', $this->room->id), 'POST', [
            'has_minibar' => '1',
            'stocks' => [
                $this->minibarProduct->id => [
                    'par_level' => '4',
                ]
            ]
        ]);

        $controller = app(\App\Http\Controllers\Tenant\MinibarController::class);
        $response = $controller->storeRoomStock($request, $this->room);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('Return or adjust remaining minibar stock before removing this product from the room.', session('error'));
        $this->assertDatabaseHas('room_minibar_stocks', [
            'room_id' => $this->room->id,
            'minibar_product_id' => $this->minibarProduct->id,
        ]);
    }
}
