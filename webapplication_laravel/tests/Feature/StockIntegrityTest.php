<?php

namespace Tests\Feature;

use App\Imports\Tenant\ProductUpdateImport;
use App\Imports\Tenant\ProductImport;
use App\Models\{Product, ProductStock, PurchaseItem, Sale};
use App\Services\StockFlowKP\{PurchaseService, SaleService, StockIntegrityService, StockService};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockIntegrityTest extends \Tests\Support\StockLifecycleTestCase
{
    private function product(): Product
    {
        return Product::firstOrFail();
    }

    private function stock(): StockService
    {
        return app(StockService::class);
    }

    private function assertConsistent(float $quantity): void
    {
        $result = app(StockIntegrityService::class)->inspect(1, $this->product()->id, 1);
        $this->assertSame([], $result['issues'], json_encode($result));
        $this->assertEquals($quantity, $result['stock']);
        $this->assertEquals($quantity, $result['batch']);
        $this->assertEquals($quantity, $result['history']);
    }

    public function test_integrity_opening_sale_return_and_repeated_delete(): void
    {
        $product = $this->product();
        $this->stock()->setOpeningStock($product, 20, 1000);
        $sale = app(SaleService::class)->create(['branch_id' => 1, 'items' => [
            ['product_id' => $product->id, 'quantity' => 5, 'price' => 2000],
        ]]);
        $this->assertConsistent(15);
        $itemId = $sale->items->first()->id;
        app(SaleService::class)->returnItems($sale, [$itemId => 2], 'cash', 'Customer return', null, 1);
        $this->assertConsistent(17);
        app(SaleService::class)->delete($sale);
        $this->assertConsistent(20);
        app(SaleService::class)->delete($sale);
        $this->assertConsistent(20);
    }

    public function test_integrity_opening_cannot_overwrite_existing_inventory(): void
    {
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        try {
            $this->stock()->setOpeningStock($this->product(), 89, 1000);
            $this->fail('Repeated opening stock was allowed.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('initial_stock', $error->errors());
        }
        $this->assertConsistent(20);
    }

    public function test_integrity_excel_count_updates_batches_with_stock(): void
    {
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        $import = new class(1, $this->stock()) extends ProductUpdateImport {
            public function count(Product $product, float $quantity): void
            {
                DB::transaction(fn () => $this->setBranchStock($product, $quantity));
            }
        };
        $import->count($this->product(), 25);
        $this->assertConsistent(25);
        $import->count($this->product(), 7);
        $this->assertConsistent(7);
    }

    public function test_integrity_general_excel_import_keeps_counts_batches_and_sales_in_agreement(): void
    {
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        $import = new class(1, stockService: $this->stock()) extends ProductImport {
            public function count(Product $product, float $quantity): void
            {
                $this->updateExistingProduct($product->id, ['quantity' => $quantity], 2);
            }
        };
        $import->count($this->product(), 25);
        $this->assertConsistent(25);
        $import->count($this->product(), 7);
        $this->assertConsistent(7);
        $import->count($this->product(), 7);
        $this->assertSame(3, DB::table('stock_movements')->count());
        app(SaleService::class)->create(['branch_id' => 1, 'items' => [
            ['product_id' => $this->product()->id, 'quantity' => 2, 'price' => 2000],
        ]]);
        $this->assertConsistent(5);
        $this->assertSame(3, $import->getUpdatedCount());
    }

    public function test_integrity_receipts_settle_negative_stock_before_becoming_available(): void
    {
        $this->stock()->setOpeningStock($this->product(), 2, 1000);
        $service = new class(app(\App\Services\Tenant\FIFOStockService::class)) extends StockService {
            protected function setting($key, $default = null) { return $key === 'allow_negative_stock' ? true : $default; }
        };
        $service->reduceStock($this->product(), 6, branchId: 1);
        $this->assertDatabaseHas('product_stocks', ['quantity' => -4]);
        $service->addStock($this->product(), 4, 1000, branchId: 1);
        $this->assertConsistent(0);
        $service->addStock($this->product(), 5, 1000, branchId: 1);
        $this->assertConsistent(5);
    }

    public function test_integrity_adjustments_and_transfers_always_create_consumable_batches(): void
    {
        $product = $this->product();
        $this->stock()->setOpeningStock($product, 20, 1000);
        $this->stock()->addStock($product, 5, 1200, 'adjustment_add', branchId: 1);
        $this->assertConsistent(25);
        $this->stock()->reduceStock($product, 3, 'transfer_out', branchId: 1);
        $this->assertConsistent(22);
        $this->stock()->addStock($product, 3, 1000, 'transfer_cancel', branchId: 1);
        $this->assertConsistent(25);
        $this->stock()->reduceStock($product, 2, 'adjustment_reduce', branchId: 1, overrideUnitCost: 500, overrideTotalCost: 1000);
        $this->assertConsistent(23);
    }

    public function test_integrity_draft_batches_cannot_supply_sales(): void
    {
        $product = $this->product();
        $this->stock()->setOpeningStock($product, 2, 1000);
        $draft = app(PurchaseService::class)->create(['branch_id' => 1, 'purchase_date' => '2026-10-22', 'store_status' => 'draft', 'items' => [
            ['product_id' => $product->id, 'quantity' => 100, 'buy_price' => 1],
        ]]);
        $this->stock()->reduceStock($product, 1, branchId: 1);
        $this->assertConsistent(1);
        $this->assertEquals(100, $draft->items->first()->fresh()->remaining_qty);
        app(PurchaseService::class)->activatePurchase($draft);
        $this->assertConsistent(101);
        app(PurchaseService::class)->activatePurchase($draft);
        $this->assertConsistent(101);
    }

    public function test_integrity_missing_history_blocks_changes_without_guessing_data(): void
    {
        $product = $this->product();
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $product->id, 'quantity' => 89]);
        $this->expectException(ValidationException::class);
        try {
            $this->stock()->addStock($product, 1, 1000, branchId: 1);
        } finally {
            $this->assertDatabaseHas('product_stocks', ['product_id' => $product->id, 'quantity' => 89]);
            $this->assertSame(0, DB::table('stock_movements')->count());
        }
    }

    public function test_integrity_missing_batches_allow_sale_with_fallback_cost(): void
    {
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        PurchaseItem::query()->update(['remaining_qty' => 0]);
        $sale = app(SaleService::class)->create(['branch_id' => 1, 'items' => [
            ['product_id' => $this->product()->id, 'quantity' => 1, 'price' => 2000],
        ]]);
        $this->assertSame(1, Sale::count());
        $this->assertDatabaseHas('product_stocks', ['quantity' => 19]);
        $this->assertEquals(0, PurchaseItem::firstOrFail()->remaining_qty);
        $this->assertEquals(1000, $sale->items->first()->total_cost);
        $this->assertDatabaseHas('stock_movements', ['type' => 'sale', 'before_quantity' => 20, 'after_quantity' => 19]);
        $this->assertContains('batch_balance', app(StockIntegrityService::class)->inspect(1, $this->product()->id, 1)['issues']);
    }

    public function test_integrity_excess_batches_allow_repeated_sales_without_rewriting_batches(): void
    {
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        PurchaseItem::query()->update(['remaining_qty' => 23]);
        for ($i = 0; $i < 2; $i++) {
            $sale = app(SaleService::class)->create(['branch_id' => 1, 'items' => [
                ['product_id' => $this->product()->id, 'quantity' => 1, 'price' => 2000],
            ]]);
            $this->assertEquals(1000, $sale->items->first()->total_cost);
        }
        $this->assertSame(2, Sale::count());
        $this->assertDatabaseHas('product_stocks', ['quantity' => 18]);
        $this->assertDatabaseHas('purchase_items', ['quantity' => 20, 'remaining_qty' => 21]);
        $this->assertEquals(2, DB::table('sale_item_allocations')->sum('quantity'));
    }

    public function test_integrity_partial_batches_use_fifo_and_fallback_for_missing_quantity(): void
    {
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        PurchaseItem::query()->update(['remaining_qty' => 1]);
        $sale = app(SaleService::class)->create(['branch_id' => 1, 'items' => [
            ['product_id' => $this->product()->id, 'quantity' => 3, 'price' => 2000],
        ]]);
        $this->assertDatabaseHas('product_stocks', ['quantity' => 17]);
        $this->assertEquals(0, PurchaseItem::firstOrFail()->remaining_qty);
        $this->assertEquals(3000, $sale->items->first()->total_cost);
        $this->assertEquals(1, DB::table('sale_item_allocations')->sum('quantity'));
    }

    public function test_integrity_batch_discrepancy_does_not_allow_overselling(): void
    {
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        PurchaseItem::query()->update(['remaining_qty' => 23]);
        $this->expectException(ValidationException::class);
        try {
            app(SaleService::class)->create(['branch_id' => 1, 'items' => [
                ['product_id' => $this->product()->id, 'quantity' => 21, 'price' => 2000],
            ]]);
        } finally {
            $this->assertSame(0, Sale::count());
            $this->assertDatabaseHas('product_stocks', ['quantity' => 20]);
            $this->assertEquals(23, PurchaseItem::firstOrFail()->remaining_qty);
        }
    }

    public function test_integrity_batch_discrepancy_still_blocks_transfers(): void
    {
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        PurchaseItem::query()->update(['remaining_qty' => 23]);
        $this->expectException(ValidationException::class);
        try {
            $this->stock()->reduceStock($this->product(), 1, 'transfer_out', branchId: 1);
        } finally {
            $this->assertDatabaseHas('product_stocks', ['quantity' => 20]);
            $this->assertEquals(23, PurchaseItem::firstOrFail()->remaining_qty);
        }
    }

    public function test_integrity_batch_discrepancy_does_not_bypass_serial_batch_availability(): void
    {
        $product = $this->product();
        $this->stock()->setOpeningStock($product, 20, 1000);
        $product->update(['track_serials' => true]);
        $batch = PurchaseItem::firstOrFail();
        $batch->update(['remaining_qty' => 0]);
        try {
            $this->stock()->reduceStock($product, 1, branchId: 1, purchaseItemId: $batch->id, serialOperation: true);
            $this->fail('A serialized sale consumed an exhausted batch.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('quantity', $error->errors());
        }
        $this->assertDatabaseHas('product_stocks', ['quantity' => 20]);
        $this->assertEquals(0, $batch->fresh()->remaining_qty);
    }

    public function test_integrity_sale_uses_current_balances_after_another_connection_commits(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Requires MySQL repeatable-read snapshots.');
        }
        $product = $this->product();
        $this->stock()->setOpeningStock($product, 42, 1000);
        config(['database.connections.stock_concurrent' => DB::connection()->getConfig()]);
        $other = DB::connection('stock_concurrent');
        try {
            DB::transaction(function () use ($product, $other) {
                // Establish the snapshot before a different sale commits.
                $this->assertEquals(42, DB::table('product_stocks')->value('quantity'));
                $other->transaction(function () use ($product, $other) {
                    $other->table('product_stocks')->update(['quantity' => 40]);
                    $other->table('purchase_items')->update(['remaining_qty' => 40]);
                    $other->table('stock_movements')->insert([
                        'business_id' => 1, 'branch_id' => 1, 'product_id' => $product->id,
                        'type' => 'sale', 'quantity' => 2, 'before_quantity' => 42,
                        'after_quantity' => 40, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                });
                $currentStock = ProductStock::where('product_id', $product->id)->lockForUpdate()->firstOrFail();
                $this->stock()->assertBatchBalance($currentStock);
                $result = $this->stock()->reduceStock($product, 2, branchId: 1);
                $this->assertEquals(38, $result['stock']->quantity);
            });
        } finally {
            DB::disconnect('stock_concurrent');
        }
        $this->assertConsistent(38);
    }

    public function test_negative_total_is_rejected_without_deducting_stock(): void
    {
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        try {
            app(SaleService::class)->create(['branch_id' => 1, 'round_off' => -2001, 'items' => [
                ['product_id' => $this->product()->id, 'quantity' => 1, 'price' => 2000],
            ]]);
            $this->fail('A negative total was accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('round_off', $error->errors());
        }
        $this->assertSame(0, Sale::count());
        $this->assertConsistent(20);
    }

    public function test_integrity_sale_retries_do_not_deduct_twice_and_deleted_sales_stay_deleted(): void
    {
        (require database_path('migrations/2026_10_22_220000_create_stock_operation_requests_table.php'))->up();
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        $data = ['client_request_id' => 'device-request-123', 'branch_id' => 1, 'items' => [
            ['product_id' => $this->product()->id, 'quantity' => 2, 'price' => 2000],
        ]];
        $service = app(SaleService::class);
        $sale = $service->create($data);
        $this->assertSame($sale->id, $service->create($data)->id);
        $this->assertConsistent(18);
        $this->assertSame(1, Sale::count());
        $service->delete($sale);
        $this->assertConsistent(20);
        $this->expectException(ValidationException::class);
        $service->create($data);
    }

    public function test_integrity_changed_payload_cannot_reuse_request_id(): void
    {
        (require database_path('migrations/2026_10_22_220000_create_stock_operation_requests_table.php'))->up();
        $this->stock()->setOpeningStock($this->product(), 20, 1000);
        $data = ['client_request_id' => 'same-key', 'branch_id' => 1, 'items' => [
            ['product_id' => $this->product()->id, 'quantity' => 2, 'price' => 2000],
        ]];
        app(SaleService::class)->create($data);
        $data['items'][0]['quantity'] = 3;
        $this->expectException(ValidationException::class);
        app(SaleService::class)->create($data);
    }

    public function test_integrity_audit_detects_redme_case_and_does_not_repair_it(): void
    {
        DB::table('stock_movements')->insert([
            'business_id' => 1, 'branch_id' => 1, 'product_id' => $this->product()->id,
            'type' => 'sale', 'quantity' => 1, 'before_quantity' => 89, 'after_quantity' => 88,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $result = app(StockIntegrityService::class)->inspect(1, $this->product()->id, 1);
        $this->assertContains('missing_opening', $result['issues']);
        $this->assertContains('history_balance', $result['issues']);
        $this->artisan('stock:audit', ['--business' => 1])->assertExitCode(1);
        $this->assertDatabaseHas('stock_movements', ['before_quantity' => 89, 'after_quantity' => 88]);
    }
}
