<?php

namespace Tests\Feature;

use App\Models\BranchTool;
use App\Models\ServiceRequest;
use Tests\TestCase;

class ServiceRequestToolCostsTest extends TestCase
{
    private function tool(string $type, float $price, float $quantity): BranchTool
    {
        $tool = new BranchTool(['type' => $type, 'cost_price' => $price]);
        $tool->setRelation('pivot', (object) ['quantity_used' => $quantity]);
        return $tool;
    }

    public function test_reusable_tool_purchase_price_is_not_charged_on_each_job(): void
    {
        $drill = $this->tool('non-consumable', 70000, 1);

        foreach ([1, 2, 10] as $uses) {
            $this->assertSame(0.0, $drill->serviceUsageCost($uses));
        }

        foreach ([1, 2] as $job) {
            $request = new ServiceRequest(['service_price' => 50000, 'labour_cost' => 10000]);
            $request->setRelation('products', collect());
            $request->setRelation('sales', collect());
            $request->setRelation('tools', collect([$drill]));
            $this->assertSame(0.0, $request->total_material_cost);
            $this->assertSame(10000.0, $request->total_actual_cost);
            $this->assertSame(50000.0, $request->final_customer_cost);
            $this->assertSame(40000.0, $request->estimated_profit);
        }
    }

    public function test_only_consumed_materials_add_cost_when_dispatched_with_reusable_equipment(): void
    {
        $request = new ServiceRequest(['service_price' => 50000, 'labour_cost' => 10000]);
        $request->setRelation('products', collect());
        $request->setRelation('sales', collect());
        $request->setRelation('tools', collect([
            $this->tool('non-consumable', 70000, 1),
            $this->tool('consumable', 2000, 2.5),
        ]));

        $this->assertSame(5000.0, $request->total_material_cost);
        $this->assertSame(15000.0, $request->total_actual_cost);
        $this->assertSame(50000.0, $request->final_customer_cost);
        $this->assertSame(35000.0, $request->estimated_profit);
    }
}
