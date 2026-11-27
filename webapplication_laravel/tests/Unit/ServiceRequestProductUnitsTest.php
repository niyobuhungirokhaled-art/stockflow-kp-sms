<?php

namespace Tests\Unit;

use App\Models\{Product, Unit};
use App\Services\Tenant\ServiceRequestProductUnits;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ServiceRequestProductUnitsTest extends TestCase
{
    private function product(): Product
    {
        $product = new Product([
            'unit_id' => 1, 'purchase_unit_id' => 2, 'purchase_unit_factor' => 10,
            'sell_price' => 45000, 'buy_price' => 30000, 'purchase_unit_sell_price' => 500000,
            'allows_decimal' => false,
        ]);
        $product->setRelation('unit', new Unit(['name' => 'Length']));
        $product->setRelation('purchaseUnit', new Unit(['name' => 'Bundle']));
        return $product;
    }

    public function test_bundle_uses_independent_price_and_normalizes_stock_and_cost(): void
    {
        $service = new ServiceRequestProductUnits;
        $row = $service->normalize($this->product(), ['unit_id' => 2, 'quantity' => 2, 'unit_cost' => 300000], 'items.0');
        $this->assertSame(20.0, $row['quantity']);
        $this->assertSame(50000.0, $row['unit_price']);
        $this->assertSame(30000.0, $row['unit_cost']);
        $this->assertSame(2.0, $row['input_quantity']);
        $this->assertSame(500000.0, $row['input_price']);
        $this->assertSame('Bundle', $row['input_unit_name']);
        $this->assertSame(10.0, $row['conversion_factor']);
        $this->assertSame(500000.0, $service->options($this->product())[1]['price']);
    }

    public function test_legacy_base_unit_rows_keep_their_quantities_and_prices(): void
    {
        $row = (new ServiceRequestProductUnits)->normalize($this->product(), ['quantity' => 2, 'unit_price' => 40000, 'unit_cost' => 29000], 'items.0');
        $this->assertSame(2.0, $row['quantity']);
        $this->assertSame(40000.0, $row['unit_price']);
        $this->assertSame(29000.0, $row['unit_cost']);
    }

    public function test_fractional_quantities_keep_three_decimal_places(): void
    {
        $product = $this->product();
        $product->allows_decimal = true;
        $row = (new ServiceRequestProductUnits)->normalize($product, ['quantity' => 0.125, 'unit_id' => 2], 'items.0');
        $this->assertSame(1.25, $row['quantity']);
        $this->assertSame(0.125, $row['input_quantity']);
    }

    public function test_unknown_units_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new ServiceRequestProductUnits)->normalize($this->product(), ['quantity' => 1, 'unit_id' => 9], 'items.0');
    }

    public function test_fractional_bundles_are_rejected_for_whole_unit_products(): void
    {
        $this->expectException(ValidationException::class);
        (new ServiceRequestProductUnits)->normalize($this->product(), ['quantity' => 0.5, 'unit_id' => 2], 'items.0');
    }

    public function test_missing_bundle_price_requires_an_explicit_price(): void
    {
        $product = $this->product();
        $product->purchase_unit_sell_price = null;
        $this->expectException(ValidationException::class);
        (new ServiceRequestProductUnits)->normalize($product, ['quantity' => 1, 'unit_id' => 2], 'items.0');
    }
    public function test_saved_conversion_factor_survives_a_product_settings_change(): void
    {
        $product = $this->product();
        $product->id = 7;
        $product->purchase_unit_factor = 20;
        $saved = (object) ['product_id' => 7, 'input_unit_id' => 2, 'conversion_factor' => 10, 'input_unit_name' => 'Bundle'];
        $row = (new ServiceRequestProductUnits)->normalize($product, [
            'unit_id' => 2, 'quantity' => 1, 'unit_price' => 500000, 'unit_cost' => 300000,
        ], 'items.0', $saved);
        $this->assertSame(10.0, $row['quantity']);
        $this->assertSame(30000.0, $row['unit_cost']);
        $this->assertSame(50000.0, $row['unit_price']);
    }

}
