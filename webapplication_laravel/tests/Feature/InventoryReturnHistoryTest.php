<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\InventoryController;
use App\Models\SaleReturn;
use App\Services\StockFlowKP\{SaleService, StockService};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\Support\StockLifecycleTestCase;

class InventoryReturnHistoryTest extends StockLifecycleTestCase
{
    public function test_stock_history_loads_returns_and_the_staff_who_processed_them(): void
    {
        Schema::table('branches', fn (Blueprint $table) => $table->string('status')->default('active'));
        Schema::table('users', fn (Blueprint $table) => $table->string('role')->nullable());
        DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Return clerk', 'role' => 'business_owner']);
        app(StockService::class)->setOpeningStock($this->wire, 20, 1000);
        $sales = app(SaleService::class);
        $sale = $sales->create(['branch_id' => 1, 'items' => [
            ['product_id' => $this->wire->id, 'quantity' => 5, 'price' => 2000],
        ]]);
        $return = $sales->returnItems($sale, [$sale->items->first()->id => 2], 'cash', 'Customer return', null, 1);

        $view = app(InventoryController::class)->history(Request::create('/', 'GET', ['branch_id' => 1]), $this->wire);
        $movement = $view->getData()['movements']->first(fn ($movement) => $movement->reference instanceof SaleReturn);

        $this->assertNotNull($movement);
        $this->assertSame($return->id, $movement->reference->id);
        $this->assertTrue($movement->reference->relationLoaded('returnedBy'));
        $this->assertSame('Return clerk', $movement->reference->returnedBy->name);
        $this->assertEquals(17, $movement->after_quantity);
    }
}
