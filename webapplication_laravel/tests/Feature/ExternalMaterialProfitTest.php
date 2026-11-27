<?php

namespace Tests\Feature;

use App\Models\{Sale, ServiceRequest};
use Tests\TestCase;

class ExternalMaterialProfitTest extends TestCase
{
    public function test_external_materials_do_not_increase_sale_profit_or_change_the_bill(): void
    {
        $sale = (new Sale)->forceFill([
            'service_request_id' => 35, 'additional_charges' => 7000,
            'items_sum_profit_amount' => 600000, 'discount' => 0,
            'total' => 607000, 'paid_amount' => 607000, 'due_amount' => 0,
        ]);
        $this->assertSame(600000.0, $sale->profit);
        $this->assertSame(0.0, $sale->profit_additional_charges);
        $this->assertEquals(607000, $sale->total);
        $this->assertEquals(607000, $sale->paid_amount);
        $this->assertEquals(0, $sale->due_amount);
    }

    public function test_ordinary_sale_charges_still_contribute_to_profit(): void
    {
        $sale = (new Sale)->forceFill([
            'additional_charges' => 7000, 'items_sum_profit_amount' => 10000, 'discount' => 2000,
        ]);
        $this->assertSame(15000.0, $sale->profit);
    }

    public function test_external_materials_cannot_hide_a_loss(): void
    {
        $sale = (new Sale)->forceFill([
            'service_request_id' => 35, 'additional_charges' => 7000,
            'items_sum_profit_amount' => -1000, 'discount' => 500,
        ]);
        $this->assertSame(-1500.0, $sale->profit);
    }

    public function test_request_profit_excludes_outside_charges_but_bill_keeps_them(): void
    {
        $request = new ServiceRequest([
            'service_price' => 10000, 'labour_cost' => 1000,
            'external_materials' => [
                ['name' => 'Cable', 'source' => 'external', 'quantity' => 2.5, 'unit_price' => 3000],
            ],
        ]);
        $request->setRelation('products', collect());
        $request->setRelation('tools', collect());
        $request->setRelation('sales', collect());
        $this->assertSame(17500.0, $request->final_customer_cost);
        $this->assertSame(9000.0, $request->estimated_profit);
    }
}
