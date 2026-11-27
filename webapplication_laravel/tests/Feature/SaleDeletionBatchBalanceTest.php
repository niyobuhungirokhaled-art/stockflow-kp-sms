<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\SaleController;
use App\Models\{ProductStock, PurchaseItem, Sale, SaleItemAllocation};
use App\Services\StockFlowKP\{SaleService, StockIntegrityService, StockService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleDeletionBatchBalanceTest extends \Tests\Support\StockLifecycleTestCase
{
    private function sell(float $quantity): Sale
    {
        return app(SaleService::class)->create(['branch_id' => 1, 'items' => [
            ['product_id' => $this->wire->id, 'quantity' => $quantity, 'price' => 2000],
        ]]);
    }

    public function test_bulk_deletion_restores_sales_despite_an_existing_batch_excess(): void
    {
        app(StockService::class)->setOpeningStock($this->wire, 20, 1000);
        PurchaseItem::query()->update(['remaining_qty' => 23]);
        $first = $this->sell(2);
        $second = $this->sell(3);

        $response = app(SaleController::class)->bulkDestroy(new Request([
            'sale_ids' => [$first->id, $second->id],
        ]));

        $this->assertFalse(session()->has('error'));
        $this->assertSame('2 sales deleted successfully.', session('success'));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(0, Sale::count());
        $this->assertEquals(20, ProductStock::firstOrFail()->quantity);
        $this->assertEquals(23, PurchaseItem::sum('remaining_qty'));
        app(SaleService::class)->delete($first);
        $this->assertEquals(20, ProductStock::firstOrFail()->quantity);
    }

    public function test_partly_unallocated_sale_records_only_the_unallocated_return_as_a_new_batch(): void
    {
        app(StockService::class)->setOpeningStock($this->wire, 20, 1000);
        PurchaseItem::query()->update(['remaining_qty' => 1]);
        $sale = $this->sell(3);
        $batch = PurchaseItem::firstOrFail();
        app(SaleService::class)->delete($sale);

        $this->assertSame(0, Sale::count());
        $this->assertEquals(20, ProductStock::firstOrFail()->quantity);
        $this->assertEquals(1, $batch->fresh()->remaining_qty);
        $this->assertEquals(2, PurchaseItem::where('id', '!=', $batch->id)->sum('remaining_qty'));
        $this->assertSame(['batch_balance'], app(StockIntegrityService::class)->inspect(1, $this->wire->id, 1)['issues']);
    }

    public function test_legacy_sale_without_allocations_can_be_deleted(): void
    {
        app(StockService::class)->setOpeningStock($this->wire, 20, 1000);
        $sale = $this->sell(3);
        SaleItemAllocation::query()->delete();
        app(SaleService::class)->delete($sale);

        $this->assertSame([], app(StockIntegrityService::class)->inspect(1, $this->wire->id, 1)['issues']);
        $this->assertEquals(20, ProductStock::firstOrFail()->quantity);
        $this->assertEquals(20, PurchaseItem::sum('remaining_qty'));
    }

    public function test_partial_return_then_delete_restores_each_quantity_once_with_missing_batches(): void
    {
        app(StockService::class)->setOpeningStock($this->wire, 20, 1000);
        PurchaseItem::query()->update(['remaining_qty' => 1]);
        $sale = $this->sell(3);
        app(SaleService::class)->returnItems($sale, [$sale->items->first()->id => 2], 'cash', 'Return', null, 1);
        $this->assertEquals(19, ProductStock::firstOrFail()->quantity);
        $this->assertEquals(2, PurchaseItem::sum('remaining_qty'));
        app(SaleService::class)->delete($sale);
        app(SaleService::class)->delete($sale);
        $this->assertEquals(20, ProductStock::firstOrFail()->quantity);
        $this->assertEquals(3, PurchaseItem::sum('remaining_qty'));
    }

    public function test_negative_stock_sale_deletion_settles_deficit_and_restores_available_batches(): void
    {
        $stock = new class(app(\App\Services\Tenant\FIFOStockService::class)) extends StockService {
            protected function setting($key, $default = null) { return $key === 'allow_negative_stock' ? true : $default; }
        };
        app()->instance(StockService::class, $stock);
        $stock->setOpeningStock($this->wire, 2, 1000);
        $sale = $this->sell(6);
        $this->assertEquals(-4, ProductStock::firstOrFail()->quantity);
        app(SaleService::class)->delete($sale);
        $this->assertSame([], app(StockIntegrityService::class)->inspect(1, $this->wire->id, 1)['issues']);
        $this->assertEquals(2, PurchaseItem::sum('remaining_qty'));
    }

    public function test_multiple_returned_lines_sharing_a_batch_do_not_overwrite_its_balance(): void
    {
        app(StockService::class)->setOpeningStock($this->wire, 20, 1000);
        $sale = app(SaleService::class)->create(['branch_id' => 1, 'items' => [
            ['product_id' => $this->wire->id, 'quantity' => 2, 'price' => 2000],
            ['product_id' => $this->wire->id, 'quantity' => 3, 'price' => 2000],
        ]]);
        $returns = $sale->items->mapWithKeys(fn ($item) => [$item->id => 1])->all();
        app(SaleService::class)->returnItems($sale, $returns, 'cash', 'Return', null, 1);
        $this->assertEquals(17, PurchaseItem::sum('remaining_qty'));
        app(SaleService::class)->delete($sale);
        $this->assertEquals(20, PurchaseItem::sum('remaining_qty'));
        $this->assertSame([], app(StockIntegrityService::class)->inspect(1, $this->wire->id, 1)['issues']);
    }

    public function test_history_mismatch_still_rolls_back_the_entire_bulk_deletion(): void
    {
        app(StockService::class)->setOpeningStock($this->wire, 20, 1000);
        $first = $this->sell(2);
        $other = $this->wire->replicate();
        $other->sku = 'OTHER';
        $other->save();
        app(StockService::class)->setOpeningStock($other, 5, 1000);
        $second = app(SaleService::class)->create(['branch_id' => 1, 'items' => [
            ['product_id' => $other->id, 'quantity' => 2, 'price' => 2000],
        ]]);
        DB::table('stock_movements')->where('type', 'sale')->where('product_id', $other->id)->update(['after_quantity' => 99]);
        app(SaleController::class)->bulkDestroy(new Request(['sale_ids' => [$first->id, $second->id]]));
        $this->assertTrue(session()->has('error'));
        $this->assertSame(2, Sale::count());
        $this->assertEquals(18, ProductStock::where('product_id', $this->wire->id)->firstOrFail()->quantity);
        $this->assertEquals(18, PurchaseItem::where('product_id', $this->wire->id)->sum('remaining_qty'));
        $this->assertEquals(3, ProductStock::where('product_id', $other->id)->firstOrFail()->quantity);
        $this->assertEquals(3, PurchaseItem::where('product_id', $other->id)->sum('remaining_qty'));
    }
}
