<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\SaleController;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\Support\StockLifecycleTestCase;

class PosServicePriceTest extends StockLifecycleTestCase
{
    public function test_sale_catalog_uses_service_selling_price_and_keeps_branch_scope(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->string('status')->default('active');
        });
        Schema::table('services', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->boolean('status')->default(true);
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('cost', 15, 2)->default(0);
            $table->string('image')->nullable();
        });
        foreach ([
            [1, 1, 1, true, 25000, 6000],
            [2, 1, null, true, 18000, 4000],
            [3, 1, 2, true, 30000, 5000],
            [4, 2, 1, true, 35000, 5000],
            [5, 1, 1, false, 40000, 5000],
        ] as [$id, $business, $branch, $active, $price, $cost]) {
            DB::table('services')->insert([
                'id' => $id, 'name' => 'Service '.$id, 'business_id' => $business,
                'branch_id' => $branch, 'status' => $active, 'price' => $price, 'cost' => $cost,
            ]);
        }

        $products = \Mockery::mock(\Illuminate\Database\Eloquent\Builder::class);
        $products->shouldReceive('orderBy')->once()->with('products.name')->andReturnSelf();
        $products->shouldReceive('get')->once()->andReturn(new Collection);
        $controller = \Mockery::mock(SaleController::class)->makePartial();
        $controller->shouldReceive('posProductsQuery')->once()->with(1, 1)->andReturn($products);
        $controller->shouldReceive('loadPosDeviceIdentifiers')->once();

        $view = $controller->create(Request::create('/tenant/sales/create', 'GET', ['branch_id' => 1]));
        $services = $view->getData()['services']->keyBy('id');

        $this->assertEqualsCanonicalizing([1, 2], $services->keys()->all());
        $this->assertEquals(25000, $services[1]->price);
        $this->assertEquals(18000, $services[2]->price);
        $this->assertEquals(6000, $services[1]->cost);
    }
}
