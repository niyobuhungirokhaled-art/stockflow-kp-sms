<?php

namespace Tests\Feature;

use App\Models\{Product, ProductStock, ServiceRequest, Unit};
use Illuminate\Database\Eloquent\Relations\Pivot;
use Tests\TestCase;

class ServiceRequestRemainingStockTest extends TestCase
{
    private function renderStock(array $stocks, ?int $materialBranch = null, bool $tracked = true): string
    {
        app()->setLocale('en');
        $product = new Product(['name' => 'Cable', 'track_inventory' => $tracked]);
        $product->setRelation('unit', new Unit(['short_name' => 'm']));
        $product->setRelation('pivot', new Pivot([
            'quantity' => 2.5, 'branch_id' => $materialBranch, 'stock_deducted' => true,
        ]));
        $product->setRelation('stocks', collect($stocks)->map(fn ($stock) => new ProductStock($stock)));
        $request = new ServiceRequest(['business_id' => 1, 'branch_id' => 10]);
        $request->setRelation('products', collect([$product]));

        return view('tenant.service-requests.partials.remaining-stock', ['req' => $request])->render();
    }

    public function test_remaining_stock_sums_locations_in_the_source_branch_without_deducting_again(): void
    {
        $html = $this->renderStock([
            ['business_id' => 1, 'branch_id' => 20, 'quantity' => 7.125],
            ['business_id' => 1, 'branch_id' => 20, 'quantity' => 1.5],
            ['business_id' => 1, 'branch_id' => 10, 'quantity' => 100],
            ['business_id' => 2, 'branch_id' => 20, 'quantity' => 500],
        ], 20);

        $this->assertStringContainsString('Request quantity: 2.500 m', $html);
        $this->assertStringContainsString('Stock remaining: 8.625 m', $html);
    }

    public function test_missing_stock_shows_zero_and_untracked_products_are_labelled(): void
    {
        $this->assertStringContainsString('Stock remaining: 0.000 m', $this->renderStock([]));
        $this->assertStringContainsString('Stock remaining: 4.250 m', $this->renderStock([
            ['business_id' => 1, 'branch_id' => 10, 'quantity' => 4.25],
        ]));
        $html = $this->renderStock([], null, false);
        $this->assertStringContainsString('Stock is not tracked', $html);
        $this->assertStringNotContainsString('Stock remaining:', $html);
    }
}
