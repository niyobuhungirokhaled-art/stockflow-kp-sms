<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\ServiceRequest;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ServiceRequestExternalMaterialsTest extends TestCase
{
    private function requestWithMaterials(array $materials): ServiceRequest
    {
        $request = new ServiceRequest([
            'service_price' => 10000,
            'labour_cost' => 1000,
            'external_materials' => $materials,
        ]);
        $request->setRelation('products', new Collection());
        $request->setRelation('tools', new Collection());
        $request->setRelation('sales', new Collection());
        return $request;
    }

    public function test_outside_materials_add_selling_price_times_quantity_to_the_bill(): void
    {
        $request = $this->requestWithMaterials([
            ['name' => 'Cable from supplier', 'source' => 'external', 'quantity' => 2.5, 'unit_price' => 3000],
        ]);

        $this->assertSame(7500.0, $request->external_materials_price);
        $this->assertSame(17500.0, $request->final_customer_cost);
        $this->assertSame(17500.0, $request->total_due_amount);
        $this->assertCount(0, $request->products);
    }

    public function test_customer_supplied_materials_cannot_be_charged_even_with_a_submitted_price(): void
    {
        $request = $this->requestWithMaterials([
            ['name' => '  Customer cable  ', 'source' => 'customer', 'quantity' => 3, 'unit_price' => 9000],
        ]);

        $this->assertSame('Customer cable', $request->external_materials[0]['name']);
        $this->assertEquals(0, $request->external_materials[0]['unit_price']);
        $this->assertSame(0.0, $request->external_materials_price);
        $this->assertSame(10000.0, $request->final_customer_cost);
    }

    public function test_stock_and_outside_materials_are_combined_and_payments_use_the_full_bill(): void
    {
        $request = $this->requestWithMaterials([
            ['name' => 'Outside part', 'source' => 'external', 'quantity' => 2, 'unit_price' => 1500],
            ['name' => 'Customer part', 'source' => 'customer', 'quantity' => 1, 'unit_price' => 5000],
        ]);
        $product = new Product(['name' => 'Shop part', 'sell_price' => 2000, 'buy_price' => 500]);
        $product->setRelation('pivot', (object) ['quantity' => 2, 'unit_price' => 2000, 'unit_cost' => 500, 'is_billable' => true]);
        $request->setRelation('products', collect([$product]));
        $request->setRelation('sales', collect([new Sale(['total' => 17000, 'paid_amount' => 6000])]));

        $this->assertSame(7000.0, $request->billable_materials_price);
        $this->assertSame(17000.0, $request->final_customer_cost);
        $this->assertSame(11000.0, $request->total_due_amount);
        $this->assertSame(1000.0, $request->total_material_cost);
    }

    public function test_removing_all_outside_materials_clears_the_charge(): void
    {
        $request = $this->requestWithMaterials([
            ['name' => 'Part', 'source' => 'external', 'quantity' => 1, 'unit_price' => 4000],
        ]);
        $request->external_materials = [];

        $this->assertSame([], $request->external_materials);
        $this->assertSame(10000.0, $request->final_customer_cost);
    }
    public function test_invoice_charges_external_materials_without_creating_catalogue_products(): void
    {
        $request = $this->requestWithMaterials([
            ['name' => 'Outside cable', 'source' => 'external', 'quantity' => 2.5, 'unit_price' => 3000],
            ['name' => 'Customer part', 'source' => 'customer', 'quantity' => 1, 'unit_price' => 9000],
        ]);
        $request->forceFill(['id' => 34, 'business_id' => 33, 'branch_id' => 44]);
        $request->setRelation('service', new \App\Models\Service(['name' => 'Repair']));
        $request = \Mockery::mock($request)->makePartial();
        $sales = \Mockery::mock(\Illuminate\Database\Eloquent\Relations\HasMany::class);
        $sales->shouldReceive('exists')->once()->andReturnFalse();
        $request->shouldReceive('sales')->once()->andReturn($sales);

        $materials = \Mockery::mock(\Illuminate\Database\Query\Builder::class);
        \Illuminate\Support\Facades\DB::shouldReceive('table')->once()->with('service_request_products')->andReturn($materials);
        $materials->shouldReceive('where')->with('service_request_id', 34)->once()->andReturnSelf();
        $materials->shouldReceive('where')->with('is_billable', true)->once()->andReturnSelf();
        $materials->shouldReceive('get')->once()->andReturn(collect());

        // Only the existing service product may be read. No external product may be inserted.
        $connection = \Mockery::mock(\Illuminate\Database\MySqlConnection::class)->makePartial();
        $connection->setQueryGrammar(new \Illuminate\Database\Query\Grammars\MySqlGrammar);
        $connection->setPostProcessor(new \Illuminate\Database\Query\Processors\MySqlProcessor);
        $connection->shouldReceive('select')->once()->andReturn([(object) ['id' => 42, 'name' => 'Repair']]);
        $connection->shouldNotReceive('insert');
        $resolver = \Mockery::mock(\Illuminate\Database\ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $originalResolver = Product::getConnectionResolver();
        Product::setConnectionResolver($resolver);

        $saleService = \Mockery::mock(\App\Services\StockFlowKP\SaleService::class);
        $saleService->shouldReceive('create')->once()->withArgs(function (array $data) {
            $this->assertSame(7500.0, $data['additional_charges']);
            $this->assertCount(1, $data['items']);
            $this->assertEquals(42, $data['items'][0]['product_id']);
            $this->assertSame(10000.0, $data['items'][0]['price']);
            return true;
        })->andReturn(new Sale(['total' => 17500]));
        $this->app->instance(\App\Services\StockFlowKP\SaleService::class, $saleService);
        try {
            $sale = (new \ReflectionMethod(ServiceRequest::class, 'createRequestSale'))->invoke($request, 0, 'cash');
            $this->assertEquals(17500, $sale->total);
        } finally {
            Product::setConnectionResolver($originalResolver);
        }
    }

}
