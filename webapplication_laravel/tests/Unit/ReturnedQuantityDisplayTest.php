<?php

namespace Tests\Unit;

use App\Models\SaleItem;
use PHPUnit\Framework\TestCase;

class ReturnedQuantityDisplayTest extends TestCase
{
    public function test_returned_quantity_matches_original_sale_unit(): void
    {
        $item = new SaleItem(['input_unit_name' => 'Roller', 'conversion_factor' => 1000]);
        $this->assertSame('Roller', $item->display_unit);
        $this->assertSame(1.0, $item->displayQuantityFor(1000));
        $this->assertSame(0.5, $item->displayQuantityFor(500));
    }

    public function test_metre_returns_keep_the_recorded_metre_unit(): void
    {
        $item = new SaleItem(['input_unit_name' => 'Meter', 'conversion_factor' => 1]);
        $this->assertSame(1000.0, $item->displayQuantityFor(1000));
        $this->assertSame('Meter', $item->display_unit);
    }

    public function test_legacy_returns_without_recorded_unit_remain_in_stock_units(): void
    {
        $item = new SaleItem;
        $this->assertSame(500.0, $item->displayQuantityFor(500));
    }
}
