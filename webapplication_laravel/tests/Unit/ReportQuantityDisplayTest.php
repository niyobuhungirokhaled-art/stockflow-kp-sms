<?php

namespace Tests\Unit;

use App\Models\{Product, Unit};
use Tests\TestCase;

class ReportQuantityDisplayTest extends TestCase
{
    public function test_report_shows_base_unit_and_fractional_related_unit(): void
    {
        $product = new Product(['unit_id' => 1, 'purchase_unit_id' => 2, 'purchase_unit_factor' => 1000]);
        $product->setRelation('unit', new Unit(['name' => 'Metre', 'short_name' => 'm']));
        $product->setRelation('purchaseUnit', new Unit(['name' => 'Roller', 'short_name' => 'Roller']));
        $html = view('tenant.reports.partials.product-quantity', ['quantityProduct' => $product, 'quantity' => 500])->render();
        $this->assertStringContainsString('500 m', $html);
        $this->assertStringContainsString('0.5 Roller', $html);
    }

    public function test_report_preserves_fractional_quantities_without_related_unit(): void
    {
        $product = new Product(['unit_id' => 1]);
        $product->setRelation('unit', new Unit(['name' => 'Kilogram', 'short_name' => 'kg']));
        $product->setRelation('purchaseUnit', null);
        $html = view('tenant.reports.partials.product-quantity', ['quantityProduct' => $product, 'quantity' => 0.5])->render();
        $this->assertStringContainsString('0.5 kg', $html);
        $this->assertStringNotContainsString('= ', $html);
    }

    public function test_deleted_product_quantity_can_still_be_shown(): void
    {
        $html = view('tenant.reports.partials.product-quantity', ['quantityProduct' => null, 'quantity' => 1.5])->render();
        $this->assertStringContainsString('1.5', $html);
    }
}
