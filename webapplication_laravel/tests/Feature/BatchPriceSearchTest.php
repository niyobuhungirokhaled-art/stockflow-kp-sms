<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\BatchPriceController;
use App\Models\Product;
use App\Models\PurchaseItem;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Tests\Support\StockLifecycleTestCase;

class BatchPriceSearchTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('branches', fn (Blueprint $table) => $table->string('status')->default('active'));
        (require database_path('migrations/2026_10_18_120000_add_batch_stock_price_adjustments.php'))->up();
        (require database_path('migrations/2026_10_18_130000_create_batch_stock_adjustments.php'))->up();
    }

    private function search(array $parameters = []): array
    {
        $request = Request::create('/', 'GET', array_merge(['view' => 'search', 'q' => 'Wire', 'branch_id' => 1], $parameters));
        $request->setUserResolver(fn () => auth()->user());

        return app(BatchPriceController::class)->index($request)->getData();
    }

    public function test_search_shows_a_zero_stock_product_without_creating_a_batch(): void
    {
        foreach ([['business_id' => 2, 'branch_id' => 1], ['business_id' => 1, 'branch_id' => 2]] as $scope) {
            Product::create(array_merge($scope, ['name' => 'Wire excluded', 'buy_price' => 1, 'sell_price' => 2]));
        }
        $data = $this->search();
        $this->assertSame([$this->wire->id], $data['productsWithoutBatches']->pluck('id')->all());
        $this->assertEquals(0, $data['productsWithoutBatches']->first()->available_stock ?? 0);
        $this->assertCount(0, $data['batches']);
        $this->assertDatabaseCount('purchase_items', 0);
        $this->assertDatabaseCount('product_stocks', 0);
        $source = file_get_contents(resource_path('views/tenant/purchases/batch-prices.blade.php'));
        $source = str_replace(["@extends('layouts.business')", "@section('title', __('batch_prices.title'))", "@section('content')", '@endsection'], '', $source);
        $html = \Illuminate\Support\Facades\Blade::render($source, $data + ['errors' => new \Illuminate\Support\ViewErrorBag]);
        $this->assertStringContainsString('Wire', $html);
        $this->assertStringContainsString(__('batch_prices.no_batch'), $html);
        $this->assertStringNotContainsString(__('batch_prices.empty'), $html);
    }

    public function test_sold_out_batches_remain_searchable_without_duplicate_product_rows(): void
    {
        PurchaseItem::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $this->wire->id,
            'quantity' => 10, 'remaining_qty' => 0, 'buy_price' => 100, 'subtotal' => 1000]);
        $data = $this->search();
        $this->assertCount(1, $data['batches']);
        $this->assertEquals(0, $data['batches']->first()->remaining_qty);
        $this->assertCount(0, $data['productsWithoutBatches']);
    }

    public function test_changed_view_and_empty_search_do_not_include_products_without_batches(): void
    {
        $this->assertCount(0, $this->search(['view' => 'changed'])['productsWithoutBatches']);
        $this->assertCount(0, $this->search(['q' => ''])['productsWithoutBatches']);
        $this->assertCount(0, $this->search(['q' => 'Unmatched'])['productsWithoutBatches']);
    }
}
