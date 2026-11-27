<?php

namespace Tests\Unit;

use App\Models\{Business, BusinessCategory, Product};
use App\Services\StockFlowKP\SerialTrackingService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SerialTrackingRulesTest extends TestCase
{
    private function business(string $category): Business
    {
        $business = new Business();
        $business->setRelation('category', new BusinessCategory(['name' => $category, 'slug' => strtolower($category)]));
        return $business;
    }

    public function test_tracking_is_opt_in_and_only_electronics_can_enable_it(): void
    {
        $service = new SerialTrackingService();
        $this->assertFalse($service->productSettings($this->business('Electronics'), [])['track_serials']);
        $data = $service->productSettings($this->business('Electronics'), ['track_serials' => true]);
        $this->assertTrue($data['track_serials']);
        $this->assertTrue($data['track_inventory']);
        $this->assertFalse($data['allows_decimal']);
        $this->expectException(ValidationException::class);
        $service->productSettings($this->business('Grocery'), ['track_serials' => true]);
    }

    public function test_two_imeis_are_one_device_and_identifiers_are_normalized(): void
    {
        $entries = (new SerialTrackingService())->entries("  imei-a, imei-b\r\nserial-c\n");
        $this->assertSame([['IMEI-A', 'IMEI-B'], ['SERIAL-C']], $entries);
        (new SerialTrackingService())->requireCount(2, count($entries), 'serial_entries');
    }

    public function test_primary_and_secondary_duplicates_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new SerialTrackingService())->entries("a,b\nB");
    }

    public function test_quantity_must_match_device_count(): void
    {
        $this->expectException(ValidationException::class);
        (new SerialTrackingService())->requireCount(30, 29, 'serial_entries');
    }

    public function test_serialized_products_reject_fractional_units(): void
    {
        $product = new Product(['track_serials' => true, 'allows_decimal' => true]);
        $this->expectException(ValidationException::class);
        $product->validateQuantity(1.5);
    }

    public function test_other_categories_keep_the_normal_product_flow(): void
    {
        $data = (new SerialTrackingService())->productSettings($this->business('Grocery'), ['allows_decimal' => true]);
        $this->assertFalse($data['track_serials']);
        $this->assertTrue($data['allows_decimal']);
    }
    public function test_existing_stock_setup_is_restricted_to_the_product_business_owner(): void
    {
        $controller = new \App\Http\Controllers\Tenant\ProductSerialController();
        foreach ([['seller', 1, 403], ['business_owner', 2, 404]] as [$role, $productBusinessId, $status]) {
            $user = (new \App\Models\User())->forceFill(['business_id' => 1, 'role' => $role]);
            $product = (new Product())->forceFill(['business_id' => $productBusinessId]);
            $request = \Illuminate\Http\Request::create('/');
            $request->setUserResolver(fn () => $user);
            try { $controller->setup($request, $product); $this->fail('Unauthorized setup must fail'); }
            catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame($status, $e->getStatusCode()); }
        }
    }

    public function test_device_table_accepts_serials_asset_tags_and_multiple_unique_identifiers(): void
    {
        $entries = (new SerialTrackingService())->deviceEntries([
            ['identifier' => '00001234', 'additional_identifiers' => 'sn-0001, AA:BB:CC:DD:EE:FF, ASSET-01'],
            ['identifier' => 'tv-serial-002'],
        ]);
        $this->assertSame([['00001234', 'SN-0001', 'AA:BB:CC:DD:EE:FF', 'ASSET-01'], ['TV-SERIAL-002']], $entries);
    }

    public function test_device_table_requires_a_primary_unique_number(): void
    {
        $this->expectException(ValidationException::class);
        (new SerialTrackingService())->deviceEntries([['identifier' => '', 'additional_identifiers' => 'SN-01']]);
    }

    public function test_branch_capability_uses_category_not_branch_number_or_contact_text(): void
    {
        $grocery = new \App\Models\Branch(['name' => 'Electronics support', 'email' => 'electronics@example.com']);
        $grocery->id = 44;
        $grocery->setRelation('business', $this->business('Grocery'));
        $this->assertFalse($grocery->isElectronics());
        $electronics = new \App\Models\Branch(['name' => 'Main Branch']);
        $electronics->id = 91;
        $electronics->setRelation('business', $this->business('Electronics'));
        $this->assertTrue($electronics->isElectronics());
    }

    public function test_more_device_ids_than_purchase_stock_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new SerialTrackingService())->requireCount(30, 31, 'serial_entries');
    }

    public function test_extra_identifiers_belong_to_one_device_and_do_not_fill_extra_stock(): void
    {
        $service = new SerialTrackingService();
        $entries = $service->deviceEntries([
            ['identifier' => 'IMEI-1', 'additional_identifiers' => 'IMEI-2, SERIAL-1'],
        ]);
        $this->assertCount(1, $entries);
        $service->requireCount(1, count($entries), 'serial_entries');
        $this->expectException(ValidationException::class);
        $service->requireCount(2, count($entries), 'serial_entries');
    }

}
