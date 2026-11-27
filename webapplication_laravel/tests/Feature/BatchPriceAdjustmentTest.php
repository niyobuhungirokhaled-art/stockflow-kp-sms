<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StockFlowKP\BatchPriceService;
use App\Services\Tenant\FIFOStockService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BatchPriceAdjustmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('BATCH_REASON_TEST_SOCKET')) {
            config(['database.default' => 'batch_reason_test', 'database.connections.batch_reason_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_batch_reason_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('batch_reason_test');
            Schema::dropAllTables();
        } else {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        }
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('store_status');
            $table->decimal('total', 20, 2);
            $table->decimal('due_amount', 20, 2);
        });
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id')->nullable();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity', 20, 3);
            $table->decimal('remaining_qty', 20, 3);
            $table->decimal('buy_price', 20, 6);
            $table->decimal('subtotal', 20, 2);
            $table->timestamps();
        });
        (require database_path('migrations/2026_10_18_120000_add_batch_stock_price_adjustments.php'))->up();
        (require database_path('migrations/2026_10_18_130000_create_batch_stock_adjustments.php'))->up();
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity', 20, 3);
            $table->decimal('average_cost', 20, 6);
            $table->timestamps();
        });
        Schema::create('sale_item_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_item_id');
            $table->decimal('quantity', 20, 3);
            $table->decimal('unit_cost', 20, 6);
        });
        DB::table('purchases')->insert(['id' => 1, 'store_status' => 'active', 'total' => 1000, 'due_amount' => 400]);
        DB::table('purchase_items')->insert([
            ['id' => 1, 'purchase_id' => 1, 'business_id' => 1, 'branch_id' => 10, 'product_id' => 7, 'quantity' => 10, 'remaining_qty' => 6, 'buy_price' => 100, 'subtotal' => 1000, 'created_at' => '2026-01-01 00:00:00'],
            ['id' => 2, 'purchase_id' => null, 'business_id' => 1, 'branch_id' => 10, 'product_id' => 7, 'quantity' => 5, 'remaining_qty' => 5, 'buy_price' => 200, 'subtotal' => 1000, 'created_at' => '2026-02-01 00:00:00'],
        ]);
        DB::table('product_stocks')->insert(['business_id' => 1, 'branch_id' => 10, 'product_id' => 7, 'quantity' => 11, 'average_cost' => 1600 / 11]);
        DB::table('sale_item_allocations')->insert(['purchase_item_id' => 1, 'quantity' => 4, 'unit_cost' => 100]);
    }

    private function change(array $overrides = [], int $businessId = 1, ?int $branchId = 10): void
    {
        app(BatchPriceService::class)->update(1, $businessId, $branchId, 9, array_merge([
            'new_price' => '150', 'expected_price' => '100', 'reason' => 'Correct remaining stock cost',
        ], $overrides));
    }

    public function test_repricing_preserves_invoice_sales_quantities_and_fifo_order(): void
    {
        $this->change();
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'buy_price' => 100, 'stock_buy_price' => 150, 'quantity' => 10, 'remaining_qty' => 6, 'subtotal' => 1000, 'created_at' => '2026-01-01 00:00:00']);
        $this->assertDatabaseHas('purchases', ['id' => 1, 'total' => 1000, 'due_amount' => 400]);
        $this->assertDatabaseHas('sale_item_allocations', ['purchase_item_id' => 1, 'quantity' => 4, 'unit_cost' => 100]);
        $this->assertDatabaseHas('batch_price_adjustments', ['purchase_item_id' => 1, 'old_price' => 100, 'new_price' => 150, 'remaining_qty' => 6, 'created_by' => 9]);
        $this->assertEqualsWithDelta(1900 / 11, DB::table('product_stocks')->value('average_cost'), 0.000001);
        $result = DB::transaction(fn () => app(FIFOStockService::class)->consumeStock(7, 7, 1, 10));
        $this->assertEquals(1100, $result['total_cost']);
        $this->assertSame([1, 2], array_column($result['consumed_batches'], 'purchase_item_id'));
        $this->assertEquals(150, $result['consumed_batches'][0]['unit_cost']);
        $this->assertDatabaseHas('purchase_items', ['id' => 2, 'remaining_qty' => 4]);
    }

    public function test_stale_price_is_rejected_without_another_change(): void
    {
        $this->change();
        try {
            $this->change(['new_price' => 175]);
            $this->fail('Expected stale-price validation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('new_price', $e->errors());
        }
        $this->assertDatabaseCount('batch_price_adjustments', 1);
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'stock_buy_price' => 150]);
    }

    public function test_sold_out_and_draft_batches_are_rejected(): void
    {
        foreach (['sold_out', 'draft'] as $state) {
            DB::table('purchase_items')->where('id', 1)->update(['remaining_qty' => $state === 'sold_out' ? 0 : 6]);
            DB::table('purchases')->where('id', 1)->update(['store_status' => $state === 'draft' ? 'draft' : 'active']);
            try {
                $this->change();
                $this->fail('Expected unavailable batch validation.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('new_price', $e->errors());
            }
        }
        $this->assertDatabaseCount('batch_price_adjustments', 0);
    }

    public function test_business_and_branch_scopes_prevent_access(): void
    {
        foreach ([[2, 10], [1, 20]] as [$businessId, $branchId]) {
            try {
                $this->change([], $businessId, $branchId);
                $this->fail('Expected a scoped batch lookup failure.');
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                $this->assertNotEmpty($e->getIds());
            }
        }
        $this->assertDatabaseCount('batch_price_adjustments', 0);
    }

    public function test_zero_and_six_decimal_prices_are_supported_and_same_price_is_a_noop(): void
    {
        $this->change(['new_price' => 100]);
        $this->assertDatabaseCount('batch_price_adjustments', 0);
        $this->change(['new_price' => 0]);
        $result = DB::transaction(fn () => app(FIFOStockService::class)->consumeStock(7, 1, 1, 10));
        $this->assertEquals(0, $result['total_cost']);
        $this->change(['new_price' => '1.123456', 'expected_price' => 0]);
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'stock_buy_price' => 1.123456]);
        $this->assertDatabaseCount('batch_price_adjustments', 2);
    }

    public function test_http_validation_and_cross_tenant_lookup(): void
    {
        $this->withoutMiddleware();
        $user = new User(['business_id' => 1, 'role' => 'business_owner']);
        $user->id = 9;
        $this->actingAs($user);
        $url = route('tenant.purchases.batch-prices.update', 1);
        $this->patch($url, ['new_price' => -1, 'expected_price' => 100, 'reason' => '   '])
            ->assertSessionHasErrors(['new_price', 'reason']);
        $this->patch($url, ['new_price' => '1.1234567', 'expected_price' => 100, 'reason' => 'Correction'])
            ->assertSessionHasErrors('new_price');
        $this->patch($url, ['new_price' => 125, 'expected_price' => 100, 'reason' => 'Correction', 'q' => 'Soap'])
            ->assertRedirect(route('tenant.purchases.batch-prices.index', ['q' => 'Soap']))
            ->assertSessionHas('success');
        $user->business_id = 2;
        $this->patch($url, ['new_price' => 140, 'expected_price' => 125, 'reason' => 'Correction'])->assertNotFound();
        $this->assertDatabaseCount('batch_price_adjustments', 1);
    }
    public function test_product_search_is_scoped_and_supports_name_barcode_and_sku(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->string('status');
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('name');
            $table->string('barcode');
            $table->string('sku');
        });
        DB::table('branches')->insert(['id' => 10, 'business_id' => 1, 'name' => 'Main', 'status' => 'active']);
        DB::table('products')->insert(['id' => 7, 'business_id' => 1, 'name' => 'Laundry Soap', 'barcode' => '123456', 'sku' => 'SOAP-1']);
        $row = (array) DB::table('purchase_items')->where('id', 2)->first();
        DB::table('purchase_items')->insert(array_merge($row, ['id' => 3, 'business_id' => 2]));
        DB::table('purchase_items')->insert(array_merge($row, ['id' => 4, 'branch_id' => 20]));
        $user = \Mockery::mock(User::class)->makePartial();
        $user->forceFill(['id' => 9, 'role' => 'seller', 'business_id' => 1, 'branch_id' => 10]);
        $user->setRelation('business', (new \App\Models\Business)->forceFill(['id' => 1])->setRelation('settings', null));
        $user->shouldReceive('hasPermission')->with('manage_purchases')->andReturn(true);
        $this->actingAs($user);
        foreach (['Soap', '123456', 'SOAP-1', 'missing', ''] as $term) {
            $request = \Illuminate\Http\Request::create('/tenant/purchases/batch-prices', 'GET', ['q' => $term, 'branch_id' => 20]);
            $request->setUserResolver(fn () => $user);
            $data = app(\App\Http\Controllers\Tenant\BatchPriceController::class)->index($request)->getData();
            if ($term === 'Soap') {
                $source = file_get_contents(resource_path('views/tenant/purchases/batch-prices.blade.php'));
                $source = str_replace(["@extends('layouts.business')", "@section('title', __('batch_prices.title'))", "@section('content')", '@endsection'], '', $source);
                $html = \Illuminate\Support\Facades\Blade::render($source, $data + ['errors' => new \Illuminate\Support\ViewErrorBag]);
                $this->assertStringContainsString('Laundry Soap', $html);
                $this->assertStringContainsString('name="expected_price" value="100.000000"', $html);
                $this->assertStringContainsString('name="reason"', $html);
                $this->assertStringContainsString('/purchases/batch-prices/pdf?', $html);
                $pdf = app(\App\Http\Controllers\Tenant\BatchPriceController::class)->pdf($request);
                $this->assertStringStartsWith('%PDF-', $pdf->getContent());
                $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
                $this->assertStringContainsString('attachment;', $pdf->headers->get('Content-Disposition'));

            }
            $this->assertSame(10, $data['branchId']);
            $this->assertSame(in_array($term, ['missing', '']) ? [] : [1, 2], $data['batches']->pluck('id')->all());
        }

        // The changed menu includes both audit types, while excluding untouched and out-of-scope batches.
        DB::table('purchase_items')->insert(array_merge($row, ['id' => 5]));
        foreach ([1, 3, 4] as $id) {
            DB::table('batch_price_adjustments')->insert([
                'purchase_item_id' => $id, 'business_id' => $id === 3 ? 2 : 1,
                'old_price' => 100, 'new_price' => 150, 'remaining_qty' => 6,
                'reason' => 'Price corrected', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('batch_stock_adjustments')->insert([
            'purchase_item_id' => 2, 'business_id' => 1, 'branch_id' => 10, 'stock_movement_id' => 1,
            'old_quantity' => 6, 'new_quantity' => 5, 'unit_cost' => 200,
            'reason' => 'Stock corrected', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('purchase_items')->where('id', 1)->update(['updated_at' => '2026-10-17 10:00:00']);
        DB::table('purchase_items')->where('id', 2)->update(['updated_at' => '2026-10-18 10:00:00']);
        foreach (['' => [2, 1], 'Soap' => [2, 1], 'missing' => []] as $term => $expected) {
            $request = \Illuminate\Http\Request::create('/tenant/purchases/batch-prices', 'GET', ['view' => 'changed', 'q' => $term, 'branch_id' => 20]);
            $request->setUserResolver(fn () => $user);
            $data = app(\App\Http\Controllers\Tenant\BatchPriceController::class)->index($request)->getData();
            $this->assertTrue($data['changedOnly']);
            $this->assertSame($expected, $data['batches']->pluck('id')->all());
            if ($term === '') {
                $html = \Illuminate\Support\Facades\Blade::render($source, $data + ['errors' => new \Illuminate\Support\ViewErrorBag]);
                $this->assertStringContainsString('view=changed', $html);
                $this->assertStringContainsString('Stock corrected', $html);
                $pdf = app(\App\Http\Controllers\Tenant\BatchPriceController::class)->pdf($request);
                $this->assertStringStartsWith('%PDF-', $pdf->getContent());
            }
        }
    }

    public function test_seller_without_purchase_permission_is_denied(): void
    {
        $this->withoutMiddleware();
        $user = \Mockery::mock(User::class)->makePartial();
        $user->forceFill(['id' => 9, 'role' => 'seller', 'business_id' => 1, 'branch_id' => 10]);
        $user->shouldReceive('hasPermission')->with('manage_purchases')->andReturn(false);
        $this->actingAs($user);
        $this->get(route('tenant.purchases.batch-prices.index'))->assertForbidden();
        $this->get(route('tenant.purchases.batch-prices.pdf', ['q' => 'Soap']))->assertForbidden();
        $this->patch(route('tenant.purchases.batch-prices.update', 1), [
            'new_price' => 150, 'expected_price' => 100, 'reason' => 'Correction',
        ])->assertForbidden();
        $this->patch(route('tenant.purchases.batch-prices.stock', 1), [])->assertForbidden();
        $this->patch(route('tenant.purchases.batch-prices.stock-reason', ['batch' => 1, 'adjustment' => 1]), [])->assertForbidden();
        $this->assertDatabaseCount('batch_price_adjustments', 0);
    }

    private function prepareStockAdjustment(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->boolean('allows_decimal')->default(true);
            $table->boolean('track_inventory')->default(true);
        });
        DB::table('products')->insert(['id' => 7, 'business_id' => 1, 'name' => 'Soap']);
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            foreach (['business_id', 'branch_id', 'product_id', 'created_by', 'reference_id'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            $table->string('type');
            $table->string('reference_type')->nullable();
            foreach (['quantity', 'before_quantity', 'after_quantity', 'unit_cost', 'total_cost'] as $column) {
                $table->decimal($column, 20, 6);
            }
            $table->text('note')->nullable();
            $table->timestamps();
        });
        Schema::create('stock_movement_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_movement_id');
            $table->unsignedBigInteger('purchase_item_id');
            $table->decimal('quantity', 20, 3);
            $table->decimal('unit_cost', 20, 6);
            $table->timestamps();
        });
    }

    private function adjustBatchStock(array $overrides = [], int $businessId = 1, ?int $branchId = 10): void
    {
        app(\App\Services\StockFlowKP\BatchStockService::class)->update(1, $businessId, $branchId, 9, array_merge([
            'new_quantity' => 4, 'expected_quantity' => 6, 'expected_stock_price' => 100,
            'stock_reason' => 'Physical count for this batch',
        ], $overrides));
    }

    public function test_stock_reduction_only_affects_selected_batch_and_preserves_fifo_invoice_and_sales(): void
    {
        $this->prepareStockAdjustment();
        $this->change();
        $this->adjustBatchStock(['expected_stock_price' => 150]);
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'remaining_qty' => 4, 'quantity' => 10, 'buy_price' => 100, 'subtotal' => 1000, 'created_at' => '2026-01-01 00:00:00']);
        $this->assertDatabaseHas('purchase_items', ['id' => 2, 'remaining_qty' => 5]);
        $this->assertDatabaseHas('product_stocks', ['product_id' => 7, 'quantity' => 9]);
        $this->assertDatabaseHas('purchases', ['id' => 1, 'total' => 1000, 'due_amount' => 400]);
        $this->assertDatabaseHas('sale_item_allocations', ['purchase_item_id' => 1, 'quantity' => 4, 'unit_cost' => 100]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'adjustment_reduce', 'quantity' => 2, 'unit_cost' => 150, 'total_cost' => 300]);
        $this->assertDatabaseHas('stock_movement_allocations', ['purchase_item_id' => 1, 'quantity' => 2, 'unit_cost' => 150]);
        $this->assertDatabaseHas('batch_stock_adjustments', ['purchase_item_id' => 1, 'old_quantity' => 6, 'new_quantity' => 4, 'created_by' => 9]);
        $this->assertTrue(\App\Models\StockMovement::first()->isReconciliation());
        $result = DB::transaction(fn () => app(FIFOStockService::class)->consumeStock(7, 5, 1, 10));
        $this->assertEquals(800, $result['total_cost']);
        $this->assertSame([1, 2], array_column($result['consumed_batches'], 'purchase_item_id'));
    }

    public function test_missing_stock_reasons_are_recorded_in_audit_and_movement_notes(): void
    {
        $this->prepareStockAdjustment();
        foreach (['lost' => 'Lost', 'damaged' => 'Damaged', 'theft' => 'Theft'] as $type => $label) {
            $before = (float) DB::table('purchase_items')->where('id', 1)->value('remaining_qty');
            $this->adjustBatchStock(['expected_quantity' => $before, 'new_quantity' => $before - 1, 'stock_reason_type' => $type, 'stock_reason' => 'Shelf inspection']);
            $this->assertDatabaseHas('batch_stock_adjustments', ['old_quantity' => $before, 'new_quantity' => $before - 1, 'reason' => '['.$label.'] Shelf inspection']);
            $this->assertDatabaseHas('stock_movements', ['type' => 'adjustment_reduce', 'note' => '[Stock loss] Batch #1: ['.$label.'] Shelf inspection']);
        }
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'quantity' => 10, 'remaining_qty' => 3, 'subtotal' => 1000]);
        $this->assertDatabaseHas('purchase_items', ['id' => 2, 'remaining_qty' => 5]);
        $this->assertDatabaseHas('product_stocks', ['quantity' => 8]);
        $this->assertEquals(300, \App\Models\StockMovement::financialLosses()->sum('total_cost'));
        $this->assertFalse(\App\Models\StockMovement::first()->isReconciliation());
    }

    public function test_loss_reasons_cannot_add_stock_or_use_unknown_categories(): void
    {
        $this->prepareStockAdjustment();
        foreach (['lost', 'damaged', 'theft', 'invalid'] as $type) {
            foreach ([6, 8] as $newQuantity) {
                try {
                    $this->adjustBatchStock(['new_quantity' => $newQuantity, 'stock_reason_type' => $type]);
                    $this->fail('Expected reason validation.');
                } catch (ValidationException $exception) {
                    $this->assertArrayHasKey('stock_reason_type', $exception->errors());
                }
            }
        }
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('batch_stock_adjustments', 0);
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'remaining_qty' => 6]);
    }

    private function editStockReason(array $overrides = [], int $businessId = 1, ?int $branchId = 10, int $batchId = 1): void
    {
        $change = \App\Models\BatchStockAdjustment::firstOrFail();
        app(\App\Services\StockFlowKP\BatchStockService::class)->updateReason($batchId, $change->id, $businessId, $branchId, 9, array_merge([
            'stock_reason_type' => 'count_correction', 'stock_reason' => 'Recount confirmed the correct quantity',
            'expected_reason' => $change->reason,
        ], $overrides));
    }

    public function test_reason_changes_reclassify_losses_without_changing_stock_or_costs(): void
    {
        $this->prepareStockAdjustment();
        $this->adjustBatchStock(['stock_reason_type' => 'theft', 'stock_reason' => 'Missing from shelf']);
        $tables = ['purchase_items', 'product_stocks', 'purchases', 'stock_movement_allocations', 'sale_item_allocations'];
        $snapshots = [];
        foreach ($tables as $table) {
            $snapshots[$table] = DB::table($table)->get()->toJson();
        }
        $movementBefore = DB::table('stock_movements')->first();
        $this->assertEquals(200, \App\Models\StockMovement::financialLosses()->sum('total_cost'));
        $this->editStockReason();
        $this->assertEquals(0, \App\Models\StockMovement::financialLosses()->sum('total_cost'));
        $this->assertTrue(\App\Models\StockMovement::first()->isReconciliation());
        $this->assertDatabaseHas('batch_stock_adjustments', ['old_quantity' => 6, 'new_quantity' => 4, 'created_by' => 9, 'reason' => '[Stock count correction] Recount confirmed the correct quantity']);
        $this->editStockReason(['stock_reason_type' => 'damaged', 'stock_reason' => 'Broken packaging']);
        $this->assertEquals(200, \App\Models\StockMovement::financialLosses()->sum('total_cost'));
        $this->assertDatabaseHas('stock_movements', ['note' => '[Stock loss] Batch #1: [Damaged] Broken packaging']);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('batch_stock_adjustments', 1);
        foreach ($tables as $table) {
            $this->assertSame($snapshots[$table], DB::table($table)->get()->toJson(), $table);
        }
        $movementAfter = DB::table('stock_movements')->first();
        foreach (['quantity', 'before_quantity', 'after_quantity', 'unit_cost', 'total_cost', 'created_by', 'created_at'] as $column) {
            $this->assertEquals($movementBefore->$column, $movementAfter->$column, $column);
        }
    }

    public function test_reason_edits_reject_stale_data_cross_tenant_branch_and_batch(): void
    {
        $this->prepareStockAdjustment();
        $this->adjustBatchStock();
        $originalReason = \App\Models\BatchStockAdjustment::first()->reason;
        $this->editStockReason(['stock_reason' => 'Updated reason']);
        try {
            $this->editStockReason(['expected_reason' => $originalReason]);
            $this->fail('Expected stale reason validation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('stock_reason', $exception->errors());
        }
        foreach ([[2, 10, 1], [1, 20, 1], [1, 10, 2]] as [$businessId, $branchId, $batchId]) {
            try {
                $this->editStockReason([], $businessId, $branchId, $batchId);
                $this->fail('Expected scoped lookup failure.');
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $exception) {
                $this->assertNotEmpty($exception->getIds());
            }
        }
        $this->assertDatabaseHas('batch_stock_adjustments', ['reason' => '[Stock count correction] Updated reason']);
    }

    public function test_stock_addition_cannot_be_relabelled_as_theft(): void
    {
        $this->prepareStockAdjustment();
        $this->adjustBatchStock(['new_quantity' => 8]);
        $this->expectException(ValidationException::class);
        $this->editStockReason(['stock_reason_type' => 'theft']);
    }

    public function test_reason_edit_endpoint_validates_and_saves_without_adjusting_stock(): void
    {
        $this->prepareStockAdjustment();
        $this->adjustBatchStock();
        $this->withoutMiddleware();
        $user = new User(['business_id' => 1, 'role' => 'business_owner']);
        $user->id = 9;
        $this->actingAs($user);
        $change = \App\Models\BatchStockAdjustment::first();
        $url = route('tenant.purchases.batch-prices.stock-reason', ['batch' => 1, 'adjustment' => $change->id]);
        $this->patch($url, [])->assertSessionHasErrors(['stock_reason_type', 'stock_reason', 'expected_reason']);
        $this->patch($url, ['stock_reason_type' => 'theft', 'stock_reason' => 'Confirmed missing', 'expected_reason' => $change->reason, 'q' => 'Soap'])
            ->assertRedirect(route('tenant.purchases.batch-prices.index', ['q' => 'Soap']))->assertSessionHas('success');
        $this->assertDatabaseHas('batch_stock_adjustments', ['reason' => '[Theft] Confirmed missing']);
        $this->assertDatabaseHas('product_stocks', ['quantity' => 9]);
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'remaining_qty' => 4]);
    }

    public function test_stock_addition_updates_branch_and_batch_without_changing_original_purchase(): void
    {
        $this->prepareStockAdjustment();
        $this->adjustBatchStock(['new_quantity' => 8]);
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'quantity' => 10, 'remaining_qty' => 8, 'subtotal' => 1000]);
        $this->assertDatabaseHas('product_stocks', ['product_id' => 7, 'quantity' => 13]);
        $this->assertEqualsWithDelta(1800 / 13, DB::table('product_stocks')->value('average_cost'), 0.000001);
        $this->assertDatabaseHas('stock_movements', ['type' => 'adjustment_add', 'quantity' => 2, 'total_cost' => 200]);
        $this->assertDatabaseCount('batch_stock_adjustments', 1);
    }

    public function test_stock_adjustment_supports_zero_and_same_quantity_is_a_noop(): void
    {
        $this->prepareStockAdjustment();
        $this->adjustBatchStock(['new_quantity' => 6]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->adjustBatchStock(['new_quantity' => 0]);
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'remaining_qty' => 0]);
        $this->assertDatabaseHas('product_stocks', ['product_id' => 7, 'quantity' => 5]);
        $this->adjustBatchStock(['expected_quantity' => 0, 'new_quantity' => 1.125]);
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'remaining_qty' => 1.125]);
        $this->assertDatabaseHas('product_stocks', ['product_id' => 7, 'quantity' => 6.125]);
    }

    public function test_concurrent_stock_or_price_changes_prevent_stale_adjustments(): void
    {
        $this->prepareStockAdjustment();
        foreach ([['expected_quantity' => 7], ['expected_stock_price' => 99]] as $data) {
            try {
                $this->adjustBatchStock($data);
                $this->fail('Expected stale stock validation.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('new_quantity', $e->errors());
            }
        }
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'remaining_qty' => 6]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('batch_stock_adjustments', 0);
    }

    public function test_stock_adjustments_respect_business_branch_and_whole_units(): void
    {
        $this->prepareStockAdjustment();
        foreach ([[2, 10], [1, 20]] as [$businessId, $branchId]) {
            try {
                $this->adjustBatchStock([], $businessId, $branchId);
                $this->fail('Expected scoped lookup failure.');
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                $this->assertNotEmpty($e->getIds());
            }
        }
        DB::table('products')->where('id', 7)->update(['allows_decimal' => false]);
        try {
            $this->adjustBatchStock(['new_quantity' => 1.125]);
            $this->fail('Expected whole-unit validation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('new_quantity', $e->errors());
        }
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_stock_endpoint_validates_input_and_records_adjustment(): void
    {
        $this->prepareStockAdjustment();
        $this->withoutMiddleware();
        $user = new User(['business_id' => 1, 'role' => 'business_owner']);
        $user->id = 9;
        $this->actingAs($user);
        $url = route('tenant.purchases.batch-prices.stock', 1);
        $payload = ['stock_reason_type' => 'count_correction', 'expected_quantity' => 6, 'expected_stock_price' => 100, 'stock_reason' => 'Physical count', 'q' => 'Soap'];
        $this->patch($url, array_merge($payload, ['stock_reason_type' => null, 'new_quantity' => 4]))->assertSessionHasErrors('stock_reason_type');
        $this->patch($url, array_merge($payload, ['stock_reason_type' => 'invalid', 'new_quantity' => 4]))->assertSessionHasErrors('stock_reason_type');
        $this->patch($url, $payload + ['new_quantity' => -1])->assertSessionHasErrors('new_quantity');
        $this->patch($url, $payload + ['new_quantity' => '1.1234'])->assertSessionHasErrors('new_quantity');
        $this->patch($url, array_merge($payload, ['new_quantity' => 4, 'stock_reason' => '  ']))->assertSessionHasErrors('stock_reason');
        $this->patch($url, $payload + ['new_quantity' => 4])
            ->assertRedirect(route('tenant.purchases.batch-prices.index', ['q' => 'Soap']))->assertSessionHas('success');
        $this->assertDatabaseHas('batch_stock_adjustments', ['old_quantity' => 6, 'new_quantity' => 4]);
    }

    public function test_stock_adjustments_reject_drafts_untracked_products_and_reserved_stock(): void
    {
        $this->prepareStockAdjustment();
        Schema::table('product_stocks', fn (Blueprint $table) => $table->decimal('reserved_quantity', 20, 3)->default(0));
        foreach (['draft', 'untracked', 'reserved'] as $case) {
            DB::table('purchases')->update(['store_status' => $case === 'draft' ? 'draft' : 'active']);
            DB::table('products')->update(['track_inventory' => $case !== 'untracked']);
            DB::table('product_stocks')->update(['reserved_quantity' => $case === 'reserved' ? 10 : 0]);
            try {
                $this->adjustBatchStock();
                $this->fail('Expected stock validation for '.$case);
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('new_quantity', $e->errors());
            }
        }
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'remaining_qty' => 6]);
        $this->assertDatabaseHas('product_stocks', ['product_id' => 7, 'quantity' => 11]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('batch_stock_adjustments', 0);
    }

    private function mobilePriceRequest(array $overrides = [], ?User $user = null)
    {
        if (!Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id');
                $table->decimal('sell_price', 20, 2);
                $table->timestamps();
            });
            DB::table('products')->insert(['id' => 7, 'business_id' => 1, 'sell_price' => 250]);
        }
        $user ??= new User(['role' => 'business_owner', 'business_id' => 1, 'branch_id' => 10]);
        $user->id = 9;
        $request = \Illuminate\Http\Request::create('/api/purchase-batches/1/prices', 'PATCH', array_merge([
            'buy_price' => '150', 'expected_buy_price' => '100',
            'sell_price' => '275', 'expected_sell_price' => '250', 'reason' => 'Correct prices',
        ], $overrides));
        $request->setUserResolver(fn () => $user);
        return app(\App\Http\Controllers\Api\BatchPriceController::class)
            ->update($request, 1, app(BatchPriceService::class));
    }

    public function test_mobile_prices_update_stock_cost_and_product_price_without_rewriting_invoice(): void
    {
        $this->assertSame(200, $this->mobilePriceRequest()->getStatusCode());
        $this->assertDatabaseHas('products', ['id' => 7, 'sell_price' => 275]);
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'buy_price' => 100, 'stock_buy_price' => 150]);
        $this->assertDatabaseHas('purchases', ['id' => 1, 'total' => 1000, 'due_amount' => 400]);
        $this->assertDatabaseHas('sale_item_allocations', ['purchase_item_id' => 1, 'unit_cost' => 100]);
        $this->assertDatabaseCount('batch_price_adjustments', 1);
    }

    public function test_mobile_stale_selling_price_rolls_back_buying_price_and_audit(): void
    {
        try {
            $this->mobilePriceRequest(['expected_sell_price' => 240]);
            $this->fail('Expected stale selling price validation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('sell_price', $e->errors());
        }
        $this->assertDatabaseHas('purchase_items', ['id' => 1, 'stock_buy_price' => null]);
        $this->assertDatabaseCount('batch_price_adjustments', 0);
        $this->assertDatabaseHas('products', ['id' => 7, 'sell_price' => 250]);
    }

    public function test_mobile_cannot_edit_another_business_batch(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->mobilePriceRequest([], new User(['role' => 'business_owner', 'business_id' => 2]));
    }

    public function test_mobile_staff_cannot_cross_assigned_branch(): void
    {
        $staff = new User(['role' => 'store_keeper', 'business_id' => 1, 'branch_id' => 20]);
        $staff->setRelation('permissions', collect([(object) ['name' => 'manage_purchases']]));
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->mobilePriceRequest([], $staff);
    }

}
