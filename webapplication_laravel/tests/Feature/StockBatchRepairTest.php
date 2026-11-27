<?php

namespace Tests\Feature;

use App\Models\{Product, ProductStock, PurchaseItem};
use App\Services\StockFlowKP\{StockService, StockIntegrityService};
use Illuminate\Support\Facades\{DB, Storage};

class StockBatchRepairTest extends \Tests\Support\StockLifecycleTestCase
{
    private function prepareExcess(): PurchaseItem
    {
        Storage::fake('local');
        $product = Product::firstOrFail();
        app(StockService::class)->setOpeningStock($product, 42, 4000000);
        return PurchaseItem::create([
            'business_id' => 1, 'branch_id' => 1, 'product_id' => $product->id,
            'purchase_id' => PurchaseItem::firstOrFail()->purchase_id,
            'quantity' => 3, 'remaining_qty' => 3, 'buy_price' => 300000, 'subtotal' => 900000,
        ]);
    }

    private function repairOptions(PurchaseItem $batch): array
    {
        return ['product' => $batch->product_id, '--business' => 1, '--branch' => 1,
            '--batch' => $batch->id, '--count' => 42, '--expected-remaining' => 3,
            '--reason' => 'Physical count verified as 42; legacy excess batch has no receipt movement.'];
    }

    public function test_preview_does_not_change_records_or_write_a_backup(): void
    {
        $batch = $this->prepareExcess();
        $this->artisan('stock:repair-batch-balance', $this->repairOptions($batch))->assertExitCode(0);
        $this->assertEquals(3, $batch->fresh()->remaining_qty);
        $this->assertEquals(42, ProductStock::firstOrFail()->quantity);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_apply_backs_up_and_corrects_only_remainder_then_allows_a_sale(): void
    {
        $batch = $this->prepareExcess();
        $beforeMovements = DB::table('stock_movements')->get()->toJson();
        $this->artisan('stock:repair-batch-balance', $this->repairOptions($batch) + ['--apply' => true])->assertExitCode(0);
        $batch->refresh();
        $this->assertEquals(0, $batch->remaining_qty);
        $this->assertEquals(3, $batch->quantity);
        $this->assertEquals(300000, $batch->buy_price);
        $this->assertEquals(900000, $batch->subtotal);
        $this->assertEquals(42, ProductStock::firstOrFail()->quantity);
        $this->assertSame($beforeMovements, DB::table('stock_movements')->get()->toJson());
        $files = Storage::disk('local')->allFiles('stock-batch-repairs');
        $this->assertCount(1, $files);
        $backup = json_decode(Storage::disk('local')->get($files[0]), true);
        $this->assertSame(['batch_id' => $batch->id, 'old_remaining' => 3, 'new_remaining' => 0], $backup['correction']);
        $this->artisan('stock:repair-batch-balance', $this->repairOptions($batch) + ['--apply' => true])->assertExitCode(0);
        $this->assertCount(1, Storage::disk('local')->allFiles('stock-batch-repairs'));
        app(StockService::class)->reduceStock($batch->product, 2, branchId: 1);
        $result = app(StockIntegrityService::class)->inspect(1, $batch->product_id, 1);
        $this->assertSame([], $result['issues']);
        $this->assertEquals(40, $result['stock']);
        $this->assertEquals(40, $result['batch']);
    }

    public function test_changed_stock_or_batch_rejects_without_mutation(): void
    {
        $batch = $this->prepareExcess();
        $options = $this->repairOptions($batch) + ['--apply' => true];
        $this->artisan('stock:repair-batch-balance', array_replace($options, ['--expected-remaining' => 2]))->assertExitCode(1);
        ProductStock::query()->update(['quantity' => 41]);
        $this->artisan('stock:repair-batch-balance', $options)->assertExitCode(1);
        $this->assertEquals(3, $batch->fresh()->remaining_qty);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
