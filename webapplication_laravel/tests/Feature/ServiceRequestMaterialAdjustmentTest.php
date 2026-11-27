<?php

namespace Tests\Feature;

use App\Models\{Product, ProductStock, Sale, Service, ServiceRequest};
use App\Services\Tenant\ServiceRequestMaterialService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\{Blade, DB};
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class ServiceRequestMaterialAdjustmentTest extends TestCase
{
    private function material(): object
    {
        return (object) ['id' => 9, 'quantity' => 10, 'unit_cost' => 100, 'unit_price' => 200,
            'stock_deducted' => false, 'is_billable' => true];
    }

    public function test_shortage_can_be_split_between_shop_and_outside_without_changing_total_bill(): void
    {
        $product = new Product(['name' => 'Aluminium Sliding Profile']);
        $adjustment = (new ServiceRequestMaterialService)->plan($product, $this->material(), 4, true, 200);
        $this->assertSame(4.0, $adjustment['quantity']);
        $this->assertSame(6.0, $adjustment['external']['quantity']);
        $this->assertSame('external', $adjustment['external']['source']);
        $request = new ServiceRequest(['service_price' => 1000, 'labour_cost' => 100,
            'external_materials' => [$adjustment['external']]]);
        $product->setRelation('pivot', (object) array_merge((array) $this->material(), ['quantity' => 4]));
        $request->setRelation('products', collect([$product]));
        $request->setRelation('tools', collect());
        $request->setRelation('sales', collect());
        $this->assertSame(3000.0, $request->final_customer_cost);
        $this->assertSame(1200.0, $request->external_materials_price);
    }

    public function test_all_materials_can_be_bought_outside_when_shop_stock_is_zero(): void
    {
        $result = (new ServiceRequestMaterialService)->plan(new Product(['name' => 'Profile']), $this->material(), 0, true, 250);
        $this->assertSame(0.0, $result['quantity']);
        $this->assertSame(10.0, $result['external']['quantity']);
        $this->assertSame(250.0, $result['external']['unit_price']);
    }

    public function test_reducing_quantity_without_buying_outside_removes_the_remainder(): void
    {
        $result = (new ServiceRequestMaterialService)->plan(new Product(), $this->material(), 3, false, 0);
        $this->assertSame(['quantity' => 3.0, 'external' => null], $result);
    }

    public function test_deducted_stock_and_invalid_quantities_cannot_be_changed(): void
    {
        $service = new ServiceRequestMaterialService;
        foreach ([[-1, false], [11, false], [0.1234, false], [2, true]] as [$quantity, $deducted]) {
            $material = $this->material();
            $material->stock_deducted = $deducted;
            try {
                $service->plan(new Product(), $material, $quantity, true, 200);
                $this->fail('Invalid material adjustment was accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('quantity', $e->errors());
            }
        }
        $this->expectException(ValidationException::class);
        $service->plan(new Product(['allows_decimal' => false]), $this->material(), 1.5, true, 200);
    }

    public function test_materials_are_locked_after_billing_even_for_a_direct_update(): void
    {
        $request = Mockery::mock(ServiceRequest::class)->makePartial();
        $request->id = 30;
        $query = Mockery::mock(Builder::class);
        $request->shouldReceive('newQuery')->once()->andReturn($query);
        $query->shouldReceive('whereKey')->with(30)->once()->andReturnSelf();
        $query->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $query->shouldReceive('firstOrFail')->once()->andReturn($request);
        $sales = Mockery::mock(HasMany::class);
        $request->shouldReceive('sales')->once()->andReturn($sales);
        $sales->shouldReceive('exists')->once()->andReturnTrue();
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($callback) => $callback());
        DB::shouldNotReceive('table');
        $this->expectException(ValidationException::class);
        (new ServiceRequestMaterialService)->update($request, 9, 0, true, 200);
    }

    public function test_details_show_controls_for_unbilled_materials_and_list_outside_materials(): void
    {
        $source = file_get_contents(resource_path('views/tenant/service-requests/show.blade.php'));
        $source = preg_replace('/^@extends.*$|^@section.*$|^@endsection.*$/m', '', $source);
        $request = (new ServiceRequest)->setDateFormat('Y-m-d H:i:s')->forceFill(['id' => 30, 'request_number' => 'REQ-30',
            'service_price' => 1000, 'labour_cost' => 100, 'status' => 'completed', 'priority' => 'medium',
            'requested_date' => now(), 'external_materials' => [
                ['name' => 'Outside Profile', 'source' => 'external', 'quantity' => 6, 'unit_price' => 200],
            ]]);
        $service = new Service(['name' => 'Repair']);
        $service->setRelation('category', null);
        $request->setRelation('service', $service);
        $request->setRelation('customer', null);
        $request->setRelation('branch', null);
        foreach (['tools', 'sales', 'technicians'] as $name) $request->setRelation($name, collect());
        $product = new Product(['name' => 'Shop Profile']);
        $product->setRelation('pivot', $this->material());
        $product->setRelation('stocks', collect([new ProductStock(['quantity' => 4])]));
        $request->setRelation('products', collect([$product]));
        $render = fn () => Blade::render($source, ['service_request' => $request,
            'errors' => new \Illuminate\Support\ViewErrorBag()], true);
        $html = $render();
        $this->assertStringContainsString('/tenant/service-requests/30/materials/9', $html);
        $this->assertStringContainsString('name="buy_outside"', $html);
        $this->assertStringContainsString('Outside Profile', $html);
        $request->setRelation('sales', collect([(new Sale)->forceFill(['id' => 80, 'total' => 3000, 'paid_amount' => 0])]));
        $this->assertStringNotContainsString('name="buy_outside"', $render());
    }
}
