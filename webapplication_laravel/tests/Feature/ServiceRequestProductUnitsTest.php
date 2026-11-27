<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ServiceRequestController;
use App\Models\{ProductStock, Service, ServiceRequest};
use App\Services\StockFlowKP\PurchaseService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\Support\StockLifecycleTestCase;

class ServiceRequestProductUnitsTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        if (!getenv('STOCK_INTEGRITY_TEST_DATABASE') && !in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('An isolated test database or SQLite is required.');
        }
        parent::setUp();
        DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Owner']);
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('request_number');
            $table->string('status')->default('pending');
            $table->decimal('service_price', 15, 2)->default(10000);
            $table->decimal('labour_cost', 15, 2)->default(1000);
            $table->timestamps();
        });
        (require database_path('migrations/2026_07_13_075001_create_service_request_products_table.php'))->up();
        (require database_path('migrations/2026_10_23_230000_add_units_to_service_request_products.php'))->up();
        $this->wire->update(['purchase_unit_sell_price' => 90000]);
    }

    private function job(): ServiceRequest
    {
        $job = ServiceRequest::create(['business_id' => 1, 'branch_id' => 1, 'request_number' => 'REQ-TEST', 'service_price' => 10000, 'labour_cost' => 1000]);
        $job->setRelation('tools', collect());
        $job->setRelation('service', new Service(['name' => 'Wiring']));
        return $job;
    }

    private function sync(ServiceRequest $job, array $rows): void
    {
        $controller = new class extends ServiceRequestController {
            public function syncForTest(ServiceRequest $job, array $rows): void { $this->syncItemsUsed($job, $rows); }
        };
        DB::transaction(fn () => $controller->syncForTest($job, $rows));
    }

    private function purchaseStock(): void
    {
        app(PurchaseService::class)->create([
            'branch_id' => 1, 'store_status' => 'active', 'purchase_date' => '2026-10-23',
            'items' => [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 2, 'buy_price' => 100000]],
        ]);
    }

    public function test_bundle_is_stored_in_base_units_and_invoice_deducts_once_with_correct_display(): void
    {
        $this->purchaseStock();
        $job = $this->job();
        $this->sync($job, [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 1, 'unit_price' => 90000, 'unit_cost' => 100000, 'is_billable' => 1]]);
        $material = DB::table('service_request_products')->first();
        $this->assertEquals(100, $material->quantity);
        $this->assertEquals(900, $material->unit_price);
        $this->assertEquals(1000, $material->unit_cost);
        $this->assertEquals(1, $material->input_quantity);
        $this->assertEquals(200, ProductStock::where('product_id', $this->wire->id)->value('quantity'));
        $sale = $job->createSaleFromRequest();
        $item = $sale->items->firstWhere('product_id', $this->wire->id);
        $this->assertEquals(100, $item->quantity);
        $this->assertEquals(1, $item->display_quantity);
        $this->assertEquals(90000, $item->display_price);
        $this->assertSame('roll', $item->display_unit);
        $this->assertEquals(100000, $sale->total);
        $this->assertEquals(100, ProductStock::where('product_id', $this->wire->id)->value('quantity'));
        $this->assertNull($job->createSaleFromRequest());
        $this->assertEquals(100, ProductStock::where('product_id', $this->wire->id)->value('quantity'));
    }

    public function test_same_product_in_different_units_keeps_both_prices_and_quantities(): void
    {
        $this->purchaseStock();
        $job = $this->job();
        $this->sync($job, [
            ['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 1, 'unit_price' => 90000, 'is_billable' => 1],
            ['product_id' => $this->wire->id, 'unit_id' => $this->metre->id, 'quantity' => 2, 'unit_price' => 2000, 'is_billable' => 1],
        ]);
        $this->assertSame(2, DB::table('service_request_products')->count());
        $job->load('products');
        $this->assertSame(94000.0, $job->billable_materials_price);
        $sale = $job->createSaleFromRequest();
        $this->assertEquals(104000, $sale->total);
        $materials = $sale->items->where('product_id', $this->wire->id)->values();
        $this->assertEquals(90000, $materials[0]->display_price);
        $this->assertEquals(2000, $materials[1]->display_price);
        $this->assertEquals(98, ProductStock::where('product_id', $this->wire->id)->value('quantity'));
    }

    public function test_invalid_unit_cannot_delete_existing_materials(): void
    {
        $job = $this->job();
        $this->sync($job, [['product_id' => $this->wire->id, 'quantity' => 2, 'is_billable' => 1]]);
        try {
            $this->sync($job, [['product_id' => $this->wire->id, 'unit_id' => 999999, 'quantity' => 1]]);
            $this->fail('Invalid unit must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items_used.0.unit_id', $e->errors());
        }
        $this->assertEquals(2, DB::table('service_request_products')->value('quantity'));
    }
}
