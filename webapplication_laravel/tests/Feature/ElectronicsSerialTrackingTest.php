<?php
namespace Tests\Feature;

use App\Models\{Product, ProductSerial, ProductStock, PurchaseItem, Sale, User};
use App\Services\StockFlowKP\{SerialTrackingService, StockService};
use App\Services\Tenant\FIFOStockService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ElectronicsSerialTrackingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $database = getenv('SERIAL_TRACKING_TEST_DATABASE');
        if ($database && preg_match('/^stockflow_serial_test_[a-f0-9]+$/', $database)) {
            config(['database.default' => 'serial_test', 'database.connections.serial_test' => array_merge(config('database.connections.mysql'), ['database' => $database])]);
            DB::purge('serial_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('Requires SQLite or an isolated SERIAL_TRACKING_TEST_DATABASE.');
        }
        Schema::dropAllTables();
        Schema::create('products', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->unsignedBigInteger('branch_id'); $t->string('name');
            $t->boolean('is_service')->default(false); $t->boolean('allows_decimal')->default(false);
            $t->boolean('track_inventory')->default(true); $t->timestamps();
        });
        Schema::create('purchase_items', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->unsignedBigInteger('branch_id');
            $t->unsignedBigInteger('product_id'); $t->unsignedBigInteger('purchase_id')->nullable();
            foreach (['quantity', 'remaining_qty', 'buy_price'] as $c) $t->decimal($c, 15, 6);
            $t->timestamps();
        });
        Schema::create('sale_items', fn (Blueprint $t) => $t->id());
        Schema::create('product_stocks', function (Blueprint $t) {
            $t->id(); foreach (['business_id', 'branch_id', 'product_id'] as $c) $t->unsignedBigInteger($c);
            $t->decimal('quantity', 15, 3); $t->decimal('average_cost', 15, 6); $t->timestamps();
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id(); foreach (['business_id', 'branch_id', 'product_id', 'reference_id', 'created_by'] as $c) $t->unsignedBigInteger($c)->nullable();
            foreach (['type', 'reference_type', 'note'] as $c) $t->string($c)->nullable();
            foreach (['quantity', 'before_quantity', 'after_quantity', 'unit_cost', 'total_cost'] as $c) $t->decimal($c, 15, 6)->nullable();
            $t->timestamps();
        });
        Schema::create('stock_movement_allocations', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('stock_movement_id'); $t->unsignedBigInteger('purchase_item_id');
            $t->decimal('quantity', 15, 3); $t->decimal('unit_cost', 15, 6); $t->timestamps();
        });
        (require database_path('migrations/2026_10_19_180000_add_electronics_serial_tracking.php'))->up();
        $this->actingAs((new User())->forceFill(['id' => 1, 'business_id' => 1, 'branch_id' => 10]));
    }

    private function stock(): StockService
    {
        return new class(\Mockery::mock(FIFOStockService::class)) extends StockService {
            protected function setting($key, $default = null) { return $default; }
        };
    }

    private function receive(string $identifiers, float $cost = 100): PurchaseItem
    {
        $product = Product::firstOrCreate(['id' => 1], ['name' => 'Phone', 'business_id' => 1, 'branch_id' => 10, 'track_serials' => true]);
        return DB::transaction(function () use ($product, $identifiers, $cost) {
            $entries = (new SerialTrackingService())->entries($identifiers);
            $item = PurchaseItem::create(['business_id' => 1, 'branch_id' => 10, 'product_id' => $product->id,
                'quantity' => count($entries), 'remaining_qty' => count($entries), 'buy_price' => $cost, 'serial_entries' => $entries]);
            (new SerialTrackingService())->receive($item);
            $this->stock()->addStock($product, count($entries), $cost, branchId: 10, serialOperation: true);
            return $item;
        });
    }

    private function editableDevice(): array
    {
        $batch = $this->receive('OLD1,OLD2');
        $batch->update(['purchase_id' => 55]);
        $purchase = (new \App\Models\Purchase())->forceFill(['id' => 55, 'business_id' => 1, 'branch_id' => 10]);
        return [$purchase, $batch, ProductSerial::where('purchase_item_id', $batch->id)->firstOrFail()];
    }

    public function test_purchase_device_identifiers_can_be_corrected_without_changing_stock_or_costs(): void
    {
        [$purchase, $batch, $device] = $this->editableDevice();
        $before = ProductStock::first()->toArray();
        (new SerialTrackingService())->updatePurchaseDevice($purchase, $device, '6201100033996, second-imei');
        $this->assertSame(['6201100033996', 'SECOND-IMEI'], $device->identifiers()->orderBy('id')->pluck('identifier')->all());
        $this->assertSame([['6201100033996', 'SECOND-IMEI']], $batch->fresh()->serial_entries);
        $this->assertSame($before, ProductStock::first()->toArray());
        $this->assertEquals(1, $batch->fresh()->remaining_qty);
        $this->assertEquals(100, $batch->fresh()->buy_price);
        $this->assertDatabaseMissing('product_serial_identifiers', ['identifier' => 'OLD1']);
    }

    public function test_identifier_correction_rejects_another_device_number_without_erasing_old_identifiers(): void
    {
        [$purchase, $batch, $device] = $this->editableDevice();
        $this->receive('OTHER');
        try {
            (new SerialTrackingService())->updatePurchaseDevice($purchase, $device, 'OTHER');
            $this->fail('Duplicate identifiers must be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('identifiers', $error->errors());
        }
        $this->assertSame(['OLD1', 'OLD2'], $device->identifiers()->orderBy('id')->pluck('identifier')->all());
        $this->assertSame([['OLD1', 'OLD2']], $batch->fresh()->serial_entries);
    }

    public function test_sold_device_identifiers_cannot_be_edited_from_a_purchase(): void
    {
        [$purchase, $batch, $device] = $this->editableDevice();
        $device->update(['status' => 'sold']);
        $this->expectException(ValidationException::class);
        (new SerialTrackingService())->updatePurchaseDevice($purchase, $device, 'NEW');
    }

    public function test_device_identifier_edit_must_belong_to_the_selected_purchase(): void
    {
        [$purchase, $batch, $device] = $this->editableDevice();
        $purchase->id = 999;
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new SerialTrackingService())->updatePurchaseDevice($purchase, $device, 'NEW');
    }

    public function test_sale_by_second_imei_consumes_the_exact_device_purchase_batch(): void
    {
        $first = $this->receive('A1,A2', 100);
        $second = $this->receive('B1,B2', 200);
        $sale = (new Sale())->forceFill(['id' => 5, 'business_id' => 1, 'branch_id' => 10]);
        $result = DB::transaction(fn () => (new SerialTrackingService())->sell(Product::find(1), $sale,
            ['quantity' => 1, 'serial_numbers' => 'B2'], $this->stock()));
        $this->assertEquals(200, $result['total_cost']);
        $this->assertSame(['B1 / B2'], $result['serial_numbers']);
        $this->assertEquals(1, $first->fresh()->remaining_qty);
        $this->assertEquals(0, $second->fresh()->remaining_qty);
        $this->assertEquals(1, ProductStock::first()->quantity);
        $this->assertSame(1, ProductSerial::where('status', 'sold')->count());
        $this->expectException(ValidationException::class);
        DB::transaction(fn () => (new SerialTrackingService())->sell(Product::find(1), $sale,
            ['quantity' => 1, 'serial_numbers' => 'B1'], $this->stock()));
    }

    public function test_duplicate_secondary_imei_rolls_back_receiving(): void
    {
        $this->receive('A1,A2');
        try { $this->receive('B1,A2'); $this->fail('Duplicate identifiers must be rejected'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('serial_entries', $e->errors()); }
        $this->assertSame(1, PurchaseItem::count());
        $this->assertSame(1, ProductSerial::count());
        $this->assertEquals(1, ProductStock::first()->quantity);
    }

    public function test_branch_scope_and_duplicate_device_selection_are_enforced(): void
    {
        $this->receive('A1,A2');
        foreach ([[1, 20, 1, 'A1'], [2, 10, 1, 'A1'], [1, 10, 2, "A1\nA2"]] as [$business, $branch, $quantity, $identifiers]) {
            $sale = (new Sale())->forceFill(['id' => 5, 'business_id' => $business, 'branch_id' => $branch]);
            try {
                DB::transaction(fn () => (new SerialTrackingService())->sell(Product::find(1), $sale,
                    ['quantity' => $quantity, 'serial_numbers' => $identifiers], $this->stock()));
                $this->fail('Unavailable device must be rejected');
            } catch (ValidationException $e) { $this->assertArrayHasKey('serial_numbers', $e->errors()); }
        }
        $this->assertEquals(1, ProductStock::first()->quantity);
    }

    public function test_quantity_only_stock_changes_are_rejected(): void
    {
        $this->receive('A1');
        $this->expectException(ValidationException::class);
        $this->stock()->reduceStock(Product::find(1), 1);
    }
    public function test_purchase_sale_and_proforma_conversion_preserve_device_identifiers(): void
    {
        // Minimal supporting schema for exercising the real purchase and sale services together.
        $numeric = ['quantity', 'remaining_qty', 'buy_price', 'sell_price', 'price', 'cost_price', 'total_cost',
            'profit_amount', 'subtotal', 'total', 'paid_amount', 'due_amount', 'discount', 'tax', 'additional_charges',
            'round_off', 'input_quantity', 'input_buy_price', 'input_price', 'conversion_factor', 'amount', 'unit_cost',
            'return_value', 'refund_amount'];
        foreach ([
            'purchases' => new \App\Models\Purchase(), 'sales' => new Sale(), 'sale_items' => new \App\Models\SaleItem(),
            'purchase_items' => new PurchaseItem(), 'payments' => new \App\Models\Payment(),
            'sale_item_allocations' => new \App\Models\SaleItemAllocation(),
            'sale_returns' => new \App\Models\SaleReturn(), 'sale_return_items' => new \App\Models\SaleReturnItem(),
        ] as $table => $model) {
            if (!Schema::hasTable($table)) Schema::create($table, function (Blueprint $t) { $t->id(); $t->timestamps(); });
            $existing = Schema::getColumnListing($table);
            Schema::table($table, function (Blueprint $t) use ($model, $existing, $numeric) {
                foreach ($model->getFillable() as $column) {
                    if (in_array($column, $existing, true)) continue;
                    if (str_ends_with($column, '_id') || $column === 'created_by') $t->unsignedBigInteger($column)->nullable();
                    elseif (in_array($column, $numeric, true)) $t->decimal($column, 15, 6)->nullable();
                    else $t->text($column)->nullable();
                }
            });
        }
        Schema::table('sale_items', fn (Blueprint $t) => $t->timestamps());
        foreach (['branches', 'users', 'customers', 'suppliers', 'units'] as $table) {
            Schema::create($table, function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('business_id')->nullable(); $t->string('name')->nullable(); });
        }
        DB::table('branches')->insert(['id' => 10, 'business_id' => 1, 'name' => 'Main']);
        Product::create(['id' => 1, 'name' => 'Phone', 'business_id' => 1, 'branch_id' => 10, 'track_serials' => true]);
        $stock = $this->stock();
        $purchaseService = new \App\Services\StockFlowKP\PurchaseService($stock);
        $saleService = new \App\Services\StockFlowKP\SaleService($stock);
        $purchase = $purchaseService->create(['branch_id' => 10, 'purchase_date' => '2026-10-19', 'items' => [
            ['product_id' => 1, 'quantity' => 2, 'buy_price' => 100, 'serial_entries' => "A1,A2\nB1,B2"],
        ]]);
        $this->assertEquals(2, ProductStock::first()->quantity);
        $this->assertEquals(2, $purchase->items->first()->remaining_qty);
        $this->assertSame(2, ProductSerial::where('purchase_item_id', $purchase->items->first()->id)->count());
        try {
            $purchaseService->create(['branch_id' => 10, 'purchase_date' => '2026-10-20', 'items' => [
                ['product_id' => 1, 'quantity' => 1, 'buy_price' => 100, 'serial_entries' => 'A1'],
            ]]);
            $this->fail('An already received device must reject the purchase.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('serial_entries', $error->errors());
        }
        $this->assertEquals(2, ProductStock::first()->fresh()->quantity);
        $this->assertSame(1, \App\Models\Purchase::count());
        $sale = $saleService->create(['branch_id' => 10, 'items' => [
            ['product_id' => 1, 'quantity' => 1, 'price' => 150, 'serial_numbers' => 'A2'],
        ]]);
        $this->assertSame(['A1 / A2'], $sale->items->first()->serial_numbers);
        $this->assertEquals($sale->items->first()->id, ProductSerial::where('status', 'sold')->first()->sale_item_id);
        $proforma = $saleService->create(['branch_id' => 10, 'sale_status' => 'proforma', 'items' => [
            ['product_id' => 1, 'quantity' => 1, 'price' => 160],
        ]]);
        $this->assertEquals(1, ProductStock::first()->quantity);
        $converted = $saleService->convertProformaToSale($proforma, ['paid_amount' => 0,
            'serial_numbers' => [$proforma->items->first()->id => 'B2']]);
        $this->assertSame(['B1 / B2'], $converted->items->first()->serial_numbers);
        $this->assertEquals(0, ProductStock::first()->quantity);
        $this->assertSame(2, ProductSerial::where('status', 'sold')->count());
        $saleService->returnItems($sale, [$sale->items->first()->id => 1], 'cash', 'Device returned', null, 1);
        $this->assertEquals(1, ProductStock::first()->quantity);
        $this->assertSame(1, ProductSerial::where('status', 'in_stock')->count());
        $saleService->delete($converted);
        $this->assertEquals(2, ProductStock::first()->quantity);
        $this->assertSame(2, ProductSerial::where('status', 'in_stock')->count());

        // The app's confirmed deletion must reverse device sales before deleting the purchase.
        $anotherPurchase = $purchaseService->create(['branch_id' => 10, 'purchase_date' => '2026-10-20', 'items' => [
            ['product_id' => 1, 'quantity' => 1, 'buy_price' => 100, 'serial_entries' => 'C1,C2'],
        ]]);
        $anotherSale = $saleService->create(['branch_id' => 10, 'items' => [
            ['product_id' => 1, 'quantity' => 1, 'price' => 150, 'serial_numbers' => 'C2'],
        ]]);
        // Legacy device records may have their sale link without FIFO allocation rows.
        \App\Models\SaleItemAllocation::where('sale_item_id', $anotherSale->items->first()->id)->delete();
        auth()->user()->setRelation('business', (new \App\Models\Business())->forceFill(['id' => 1]));
        $controller = new \App\Http\Controllers\Api\PurchaseController($purchaseService);
        $response = $controller->destroy($anotherPurchase, $saleService);
        $this->assertSame(200, $response->getStatusCode(), $response->getContent());
        $this->assertNull($anotherPurchase->fresh());
        $this->assertNull($anotherSale->fresh());
        $this->assertEquals(2, ProductStock::first()->fresh()->quantity);
        $this->assertSame(0, ProductSerial::where('purchase_item_id', $anotherPurchase->items->first()->id)->count());
        $this->assertNotNull($purchase->fresh());

        // A normal product requires neither a barcode nor IMEI entries to receive stock.
        $normal = Product::create(['id' => 2, 'name' => 'Normal item', 'business_id' => 1, 'branch_id' => 10, 'track_serials' => false]);
        $normalPurchase = $purchaseService->create(['branch_id' => 10, 'purchase_date' => '2026-10-20', 'items' => [
            ['product_id' => $normal->id, 'quantity' => 3, 'buy_price' => 10],
        ]]);
        $this->assertEquals(3, $normalPurchase->items->first()->remaining_qty);
        $this->assertEquals(3, ProductStock::where('product_id', $normal->id)->first()->quantity);
        $this->assertSame(0, ProductSerial::where('product_id', $normal->id)->count());

        // Add Stock can replenish a sold-out tracked batch while preserving the sold device.
        $restockPurchase = $purchaseService->create(['branch_id' => 10, 'purchase_date' => '2026-10-20', 'items' => [
            ['product_id' => 1, 'quantity' => 1, 'buy_price' => 100, 'serial_entries' => 'RESTOCK-OLD'],
        ]]);
        $restockSale = $saleService->create(['branch_id' => 10, 'items' => [
            ['product_id' => 1, 'quantity' => 1, 'price' => 150, 'serial_numbers' => 'RESTOCK-OLD'],
        ]]);
        $batch = $restockPurchase->items->first();
        $this->assertEquals(0, $batch->fresh()->remaining_qty);
        $tracking = new SerialTrackingService();
        $product = Product::findOrFail(1);
        $tracking->addToPurchaseBatch($product, 10, $batch->id, $restockPurchase->id, 2, 100, "RESTOCK-NEW1,RESTOCK-NEW2\nRESTOCK-NEW3", 'Restock', $stock);
        $this->assertEquals(3, $batch->fresh()->quantity);
        $this->assertEquals(2, $batch->fresh()->remaining_qty);
        $this->assertEquals(4, ProductStock::where('product_id', 1)->first()->quantity);
        $this->assertEquals(300, $restockPurchase->fresh()->total);
        $this->assertSame(2, ProductSerial::where('purchase_item_id', $batch->id)->where('status', 'in_stock')->count());
        $this->assertSame(1, ProductSerial::where('purchase_item_id', $batch->id)->where('status', 'sold')->count());
        $this->assertCount(3, $batch->fresh()->serial_entries);
        foreach ([
            [10, 1, 100, 'RESTOCK-NEW1'], // Duplicate identifier.
            [10, 2, 100, 'ONLY-ONE'], // Quantity mismatch.
            [11, 1, 100, 'WRONG-BRANCH'],
            [10, 1, 200, 'DIFFERENT-COST'],
        ] as [$branch, $quantity, $cost, $entries]) {
            try {
                $tracking->addToPurchaseBatch($product, $branch, $batch->id, $restockPurchase->id, $quantity, $cost, $entries, null, $stock);
                $this->fail('Invalid restocking must fail atomically.');
            } catch (ValidationException $error) {
                $this->assertNotEmpty($error->errors());
            }
            $this->assertEquals(2, $batch->fresh()->remaining_qty);
            $this->assertEquals(300, $restockPurchase->fresh()->total);
            $this->assertSame(3, ProductSerial::where('purchase_item_id', $batch->id)->count());
        }


    }

    private function legacyBatches(): array
    {
        Schema::create('purchases', function (Blueprint $t) { $t->id(); $t->string('store_status'); });
        Schema::create('stock_transfers', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('business_id'); $t->string('status'); });
        Schema::create('stock_transfer_items', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('stock_transfer_id'); $t->unsignedBigInteger('product_id'); });
        $product = Product::create(['name' => 'Existing Phone', 'business_id' => 1, 'branch_id' => 10]);
        DB::table('purchases')->insert(['id' => 1, 'store_status' => 'active']);
        $batches = collect();
        foreach ([[10, 10, 6, 100], [20, 5, 3, 200]] as [$branch, $original, $remaining, $cost]) {
            $batches->push(PurchaseItem::create(['business_id' => 1, 'branch_id' => $branch, 'product_id' => $product->id,
                'purchase_id' => 1, 'quantity' => $original, 'remaining_qty' => $remaining, 'buy_price' => $cost]));
            ProductStock::create(['business_id' => 1, 'branch_id' => $branch, 'product_id' => $product->id,
                'quantity' => $remaining, 'average_cost' => $cost]);
        }
        $business = (new \App\Models\Business())->forceFill(['id' => 1]);
        $business->setRelation('category', new \App\Models\BusinessCategory(['name' => 'Electronics']));
        $input = [
            $batches[0]->id => ['expected_quantity' => 6, 'serial_entries' => "A1,A2\nB\nC\nD\nE\nF"],
            $batches[1]->id => ['expected_quantity' => 3, 'serial_entries' => "G\nH\nI"],
        ];
        return [$business, $product, $batches, $input];
    }

    public function test_existing_remaining_batches_are_registered_without_changing_stock_or_costs(): void
    {
        [$business, $product, $batches, $input] = $this->legacyBatches();
        $stockBefore = ProductStock::orderBy('id')->get()->toArray();
        $batchBefore = $batches->map->only(['quantity', 'remaining_qty', 'buy_price'])->all();
        (new SerialTrackingService())->onboardExistingStock($business, $product, $input);
        $this->assertTrue($product->fresh()->track_serials);
        $this->assertSame(9, ProductSerial::count());
        $this->assertSame($stockBefore, ProductStock::orderBy('id')->get()->toArray());
        $this->assertSame($batchBefore, $batches->map(fn ($b) => $b->fresh()->only(['quantity', 'remaining_qty', 'buy_price']))->all());
        $this->assertSame(0, DB::table('stock_movements')->count());
        $this->assertSame(6, ProductSerial::where('purchase_item_id', $batches[0]->id)->count());
        $sale = (new Sale())->forceFill(['id' => 5, 'business_id' => 1, 'branch_id' => 20]);
        $result = DB::transaction(fn () => (new SerialTrackingService())->sell($product->fresh(), $sale,
            ['quantity' => 1, 'serial_numbers' => 'G'], $this->stock()));
        $this->assertEquals(200, $result['total_cost']);
        $this->assertEquals(2, $batches[1]->fresh()->remaining_qty);
    }

    public function test_existing_batch_setup_is_atomic_when_identifiers_repeat_across_batches(): void
    {
        [$business, $product, $batches, $input] = $this->legacyBatches();
        $input[$batches[1]->id]['serial_entries'] = "G\nH\nA2";
        try { (new SerialTrackingService())->onboardExistingStock($business, $product, $input); $this->fail('Duplicate must fail'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('serial_entries', $e->errors()); }
        $this->assertSame(0, ProductSerial::count());
        $this->assertFalse($product->fresh()->track_serials);
        $this->assertNull($batches[0]->fresh()->serial_entries);
        $this->assertEquals(9, ProductStock::sum('quantity'));
    }

    public function test_setup_rejects_missing_branches_stale_batches_and_unreconciled_stock(): void
    {
        [$business, $product, $batches, $input] = $this->legacyBatches();
        foreach (['missing', 'stale', 'balance'] as $scenario) {
            $submitted = $input;
            if ($scenario === 'missing') unset($submitted[$batches[1]->id]);
            if ($scenario === 'stale') $submitted[$batches[0]->id]['expected_quantity'] = 7;
            if ($scenario === 'balance') ProductStock::where('branch_id', 10)->update(['quantity' => 5]);
            try { (new SerialTrackingService())->onboardExistingStock($business, $product, $submitted); $this->fail('Invalid setup must fail'); }
            catch (ValidationException $e) { $this->assertNotEmpty($e->errors()); }
            $this->assertSame(0, ProductSerial::count());
            $this->assertFalse($product->fresh()->track_serials);
        }
    }

    public function test_a_stale_product_instance_cannot_change_quantity_after_setup(): void
    {
        [$business, $product, $batches, $input] = $this->legacyBatches();
        (new SerialTrackingService())->onboardExistingStock($business, $product, $input);
        $this->expectException(ValidationException::class);
        $this->stock()->reduceStock($product, 1, branchId: 10);
    }

    public function test_setup_rejects_other_categories_drafts_and_pending_transfers(): void
    {
        [$business, $product, $batches, $input] = $this->legacyBatches();
        foreach (['category', 'draft', 'transfer'] as $scenario) {
            $business->setRelation('category', new \App\Models\BusinessCategory(['name' => $scenario === 'category' ? 'Grocery' : 'Electronics']));
            DB::table('purchases')->where('id', 1)->update(['store_status' => $scenario === 'draft' ? 'draft' : 'active']);
            if ($scenario === 'transfer') {
                DB::table('stock_transfers')->insert(['id' => 1, 'business_id' => 1, 'status' => 'in_transit']);
                DB::table('stock_transfer_items')->insert(['stock_transfer_id' => 1, 'product_id' => $product->id]);
            }
            try { (new SerialTrackingService())->onboardExistingStock($business, $product, $input); $this->fail('Unsafe setup must fail'); }
            catch (ValidationException $e) { $this->assertNotEmpty($e->errors()); }
            $this->assertFalse($product->fresh()->track_serials);
            $this->assertSame(0, ProductSerial::count());
        }
    }

    public function test_existing_device_table_can_be_sold_using_any_registered_unique_number(): void
    {
        [$business, $product, $batches, $input] = $this->legacyBatches();
        foreach ($input as &$batchInput) {
            $batchInput['devices'] = array_map(function ($line) {
                $parts = explode(',', $line);
                return ['identifier' => array_shift($parts), 'additional_identifiers' => implode(',', $parts)];
            }, explode("\n", $batchInput['serial_entries']));
            unset($batchInput['serial_entries']);
        }
        unset($batchInput);
        $input[$batches[0]->id]['devices'][0]['additional_identifiers'] .= ', SN-0001, ASSET-01';
        (new SerialTrackingService())->onboardExistingStock($business, $product, $input);
        $this->assertSame(9, ProductSerial::count());
        $catalogProducts = Product::whereKey($product->id)->get();
        app(\App\Http\Controllers\Tenant\SaleController::class)->loadPosDeviceIdentifiers($catalogProducts, 1, 10);
        $this->assertSame(6, $catalogProducts->first()->serials->count());
        $this->assertSame(4, $catalogProducts->first()->serials->first()->identifiers->count());
        $sale = (new Sale())->forceFill(['id' => 5, 'business_id' => 1, 'branch_id' => 10]);
        $result = DB::transaction(fn () => (new SerialTrackingService())->sell($product->fresh(), $sale,
            ['quantity' => 1, 'serial_numbers' => 'SN-0001'], $this->stock()));
        $this->assertSame(['A1 / A2 / SN-0001 / ASSET-01'], $result['serial_numbers']);
        $this->assertEquals(100, $result['total_cost']);
        $this->assertEquals(5, $batches[0]->fresh()->remaining_qty);
    }

}
