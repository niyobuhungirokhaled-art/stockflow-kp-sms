<?php

namespace Tests\Unit;

use App\Models\{Product, SaleItem, Unit};
use App\Services\StockFlowKP\ReturnUnitService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReturnUnitConversionTest extends TestCase
{
    private function item(): SaleItem
    {
        $product = new Product(['unit_id' => 1, 'purchase_unit_id' => 2, 'purchase_unit_factor' => 1000, 'allows_decimal' => false]);
        $product->setRelation('unit', new Unit(['name' => 'Metre']));
        $product->setRelation('purchaseUnit', new Unit(['name' => 'Roller']));
        $item = new SaleItem(['quantity' => 5000, 'price' => 6000, 'conversion_factor' => 1]);
        $item->setRelation('product', $product);
        return $item;
    }

    public function test_related_units_convert_to_base_and_use_original_refund_price(): void
    {
        $item = $this->item();
        $service = new ReturnUnitService;
        $this->assertSame(1000.0, $service->toBase($item, 1, 'package'));
        $this->assertSame(500.0, $service->toBase($item, 0.5, 'package'));
        $this->assertSame(2.0, $service->toBase($item, 2, 'base'));
        $item->product->purchase_unit_sell_price = 999;
        $this->assertSame(6000000.0, $service->toBase($item, 1, 'package') * (float) $item->price);
    }

    public function test_original_sale_conversion_survives_product_edits(): void
    {
        $item = $this->item();
        $item->conversion_factor = 100;
        $item->input_unit_name = 'Original Roller';
        $this->assertSame(100.0, (new ReturnUnitService)->toBase($item, 1, 'package'));
    }

    public function test_unknown_units_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new ReturnUnitService)->toBase($this->item(), 1, 'unknown');
    }

    public function test_fractional_package_must_convert_to_valid_stock_quantity(): void
    {
        $this->expectException(ValidationException::class);
        (new ReturnUnitService)->toBase($this->item(), 0.0005, 'package');
    }
}
