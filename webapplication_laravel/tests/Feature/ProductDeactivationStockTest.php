<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\StockLifecycleTestCase;

class ProductDeactivationStockTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::table('product_stocks')->insert([
            'business_id' => 1, 'branch_id' => 1, 'product_id' => $this->wire->id, 'quantity' => 2,
        ]);
        DB::table('purchase_items')->insert([
            'business_id' => 1, 'branch_id' => 1, 'product_id' => $this->wire->id,
            'quantity' => 2, 'remaining_qty' => 2, 'buy_price' => 1000, 'subtotal' => 2000,
        ]);
    }

    public function test_product_with_stock_cannot_be_deactivated(): void
    {
        $this->expectException(ValidationException::class);
        $this->wire->update(['status' => 'inactive']);
    }

    public function test_remaining_batch_blocks_deactivation_even_when_stock_is_zero(): void
    {
        DB::table('product_stocks')->where('product_id', $this->wire->id)->update(['quantity' => 0]);
        $this->expectException(ValidationException::class);
        $this->wire->update(['status' => 'inactive']);
    }

    public function test_product_with_stock_cannot_be_deleted_directly(): void
    {
        $this->expectException(ValidationException::class);
        $this->wire->delete();
    }

    public function test_zero_stock_and_zero_batches_allow_deactivation(): void
    {
        DB::table('product_stocks')->where('product_id', $this->wire->id)->update(['quantity' => 0]);
        DB::table('purchase_items')->where('product_id', $this->wire->id)->update(['remaining_qty' => 0]);
        $this->wire->update(['status' => 'inactive']);
        $this->assertSame('inactive', $this->wire->fresh()->status);
    }
}
