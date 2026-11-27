<?php

namespace Tests\Feature;

use App\Models\{Product, Sale};
use App\Services\StockFlowKP\{SaleService, StockService};
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class ServiceRequestPaymentStockTest extends TestCase
{
    private function service(?object $material, StockService $stock): SaleService
    {
        return new class($stock, $material) extends SaleService {
            public function __construct(StockService $stock, private ?object $material)
            {
                parent::__construct($stock);
            }

            protected function requestMaterialForSale(array $data, array $item, int $businessId, int $branchId): ?object
            {
                return $this->material;
            }

            public function consume(Product $product, Sale $sale): array
            {
                return $this->consumeSaleItemStock($product, $sale, ['quantity' => 2.5], [], false);
            }
        };
    }

    private function sale(): Sale
    {
        return (new Sale())->forceFill(['id' => 80, 'business_id' => 1, 'branch_id' => 43]);
    }

    public function test_previously_consumed_material_does_not_deduct_again_and_preserves_cost(): void
    {
        $stock = Mockery::mock(StockService::class);
        $stock->shouldNotReceive('reduceStock');
        $service = $this->service((object) ['stock_deducted' => true, 'unit_cost' => 1200], $stock);
        $result = $service->consume(new Product(['buy_price' => 2000]), $this->sale());
        $this->assertEquals(1200, $result['unit_cost']);
        $this->assertEquals(3000, $result['total_cost']);
        $this->assertSame([], $result['consumed_batches']);
    }

    public function test_unconsumed_material_and_ordinary_sales_still_require_stock(): void
    {
        foreach ([null, (object) ['stock_deducted' => false]] as $material) {
            $stock = Mockery::mock(StockService::class);
            $stock->shouldReceive('reduceStock')->once()
                ->withArgs(fn ($product, $quantity, $type, $referenceType, $referenceId, $note, $branchId) =>
                    $quantity === 2.5 && $type === 'sale' && $referenceId === 80 && $branchId === 43)
                ->andThrow(new \Exception('Stock haitoshi'));
            try {
                $this->service($material, $stock)->consume(new Product(), $this->sale());
                $this->fail('Insufficient inventory must still reject unconsumed items.');
            } catch (\Exception $e) {
                $this->assertSame('Stock haitoshi', $e->getMessage());
            }
        }
    }

    public function test_new_material_uses_fifo_result_for_cost_and_allocations(): void
    {
        $stock = Mockery::mock(StockService::class);
        $expected = ['unit_cost' => 400, 'total_cost' => 1000,
            'consumed_batches' => [['purchase_item_id' => 4, 'quantity' => 2.5, 'unit_cost' => 400]]];
        $stock->shouldReceive('reduceStock')->once()->andReturn($expected);
        $result = $this->service((object) ['stock_deducted' => false], $stock)
            ->consume(new Product(), $this->sale());
        $this->assertSame($expected, $result);
    }

    public function test_material_lookup_scopes_the_persisted_row_and_rejects_quantity_changes(): void
    {
        $query = Mockery::mock(Builder::class);
        DB::shouldReceive('table')->once()->with('service_request_products as materials')->andReturn($query);
        $query->shouldReceive('join')->once()->with('service_requests as requests', 'requests.id', '=', 'materials.service_request_id')->andReturnSelf();
        foreach (['materials.id' => 17, 'materials.service_request_id' => 30,
            'materials.product_id' => 7, 'materials.is_billable' => true,
            'materials.branch_id' => 43, 'requests.business_id' => 1, 'requests.branch_id' => 43] as $column => $value) {
            $query->shouldReceive('where')->once()->with($column, $value)->andReturnSelf();
        }
        $query->shouldReceive('select')->once()->with('materials.*')->andReturnSelf();
        $query->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn((object) ['quantity' => 2, 'stock_deducted' => true]);
        $service = new class(Mockery::mock(StockService::class)) extends SaleService {
            public function lookup(): ?object
            {
                return $this->requestMaterialForSale(['service_request_id' => 30],
                    ['service_request_product_id' => 17, 'product_id' => 7, 'quantity' => 3], 1, 43);
            }
        };
        $this->expectException(ValidationException::class);
        $service->lookup();
    }
}
