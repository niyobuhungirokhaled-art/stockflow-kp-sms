<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ProductController;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\PurchaseItem;
use Illuminate\Http\Request;
use Tests\Support\StockLifecycleTestCase;

class ProductCreationStockStatusTest extends StockLifecycleTestCase
{
    public function test_new_products_are_correct_with_or_without_opening_stock(): void
    {
        foreach ([0, 10] as $quantity) {
            $response = app(ProductController::class)->store(Request::create('/', 'POST', [
                'name' => "New product {$quantity}", 'category_id' => 1,
                'branch_id' => 1, 'unit_id' => $this->metre->id,
                'buy_price' => 500, 'sell_price' => 1000,
                'initial_stock' => $quantity, 'status' => 'active',
            ]));

            $this->assertSame(302, $response->getStatusCode());
            $product = Product::where('name', "New product {$quantity}")->firstOrFail();
            $stock = ProductStock::where('product_id', $product->id)->sole();
            $this->assertTrue($stock->is_stock_correct);
            $this->assertNotNull($stock->stock_checked_at);
            $this->assertSame(auth()->id(), $stock->stock_checked_by);
            $this->assertSame(1, $stock->branch_id);
            $this->assertSame(1, $stock->business_id);
            $this->assertEquals($quantity, $stock->quantity);
            $this->assertEquals($quantity, PurchaseItem::where('product_id', $product->id)->sum('remaining_qty'));
            $this->assertSame($quantity > 0 ? 1 : 0, $product->stockMovements()->count());
        }
    }
}
