<?php

namespace Tests\Feature;

use Tests\TestCase;

class InventoryAdjustmentRouteTest extends TestCase
{
    public function test_history_renders_with_the_current_batch_adjustment_link(): void
    {
        $user = new \App\Models\User(['role' => 'business_owner']);
        $user->id = 1;
        $this->actingAs($user);

        $source = file_get_contents(resource_path('views/tenant/inventory/history.blade.php'));
        $source = preg_replace('/^@extends.*$|^@section.*$|^@endsection.*$/m', '', $source);
        $product = (object) [
            'id' => 3767, 'name' => 'History test product', 'sku' => 'HISTORY-3767',
            'barcode' => null, 'unit' => null, 'purchaseUnit' => null,
            'purchase_unit_factor' => 1,
        ];
        $html = \Illuminate\Support\Facades\Blade::render($source, [
            'product' => $product,
            'branchId' => null, 'branches' => collect(), 'batches' => collect(),
            'movements' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20),
            'startDate' => null, 'endDate' => null, 'type' => null,
            'salesContributionPercentage' => 0, 'salesContributionPrecision' => 2,
            'productRevenue' => 0, 'totalSalesRevenue' => 0,
        ], true);

        $this->assertStringContainsString(e(route('tenant.purchases.batch-prices.index', ['q' => 'HISTORY-3767'])), $html);
        $this->assertStringNotContainsString('adjustStockModal', $html);
        $this->assertStringContainsString('History test product', $html);
    }

    public function test_legacy_inventory_adjustment_cannot_mutate_stock(): void
    {
        $this->withoutMiddleware();
        $this->post('/tenant/inventory/2187/adjust', [
            'branch_id' => 41,
            'type' => 'add',
            'quantity' => 999,
            'purchase_item_id' => 1,
            'note' => 'Legacy form submission',
        ])->assertNotFound();
    }
}
