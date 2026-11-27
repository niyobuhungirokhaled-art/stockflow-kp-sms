<?php

namespace Tests\Unit;

use App\Models\{Product, Unit};
use App\Services\StockFlowKP\SaleUnitService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class IndependentSaleUnitPriceTest extends TestCase
{
    private function product(): Product
    {
        $product = new Product([
            'unit_id' => 1, 'purchase_unit_id' => 2, 'purchase_unit_factor' => 100,
            'sell_price' => 1500, 'purchase_unit_sell_price' => 90000, 'allows_decimal' => true,
        ]);
        $product->setRelation('unit', new Unit(['name' => 'Metre']));
        $product->setRelation('purchaseUnit', new Unit(['name' => 'Roller']));
        return $product;
    }

    public function test_small_price_and_ratio_changes_do_not_change_large_selling_price(): void
    {
        $product = $this->product();
        $service = new SaleUnitService;
        foreach ([100, 200] as $factor) {
            $product->sell_price = 2000;
            $product->purchase_unit_factor = $factor;
            $item = $service->normalize($product, ['unit_id' => 2, 'quantity' => 1], 'items.0');
            $this->assertSame(90000.0, $item['input_price']);
            $this->assertSame(90000.0, $item['subtotal']);
            $this->assertSame((float) $factor, $item['quantity']);
        }
        $product->purchase_unit_sell_price = 80000;
        $small = $service->normalize($product, ['quantity' => 1], 'items.0');
        $this->assertSame(2000.0, $small['input_price']);
    }

    public function test_missing_large_price_is_not_calculated_from_small_price(): void
    {
        $product = $this->product();
        $product->purchase_unit_sell_price = null;
        $this->expectException(ValidationException::class);
        (new SaleUnitService)->normalize($product, ['unit_id' => 2, 'quantity' => 1], 'items.0');
    }

    public function test_explicit_large_price_can_be_entered_when_no_price_is_saved(): void
    {
        $product = $this->product();
        $product->purchase_unit_sell_price = null;
        $item = (new SaleUnitService)->normalize($product, ['unit_id' => 2, 'quantity' => 1, 'price' => 75000], 'items.0');
        $this->assertSame(75000.0, $item['input_price']);
    }
}
