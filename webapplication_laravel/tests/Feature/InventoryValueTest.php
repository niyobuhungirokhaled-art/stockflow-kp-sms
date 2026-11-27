<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\Tenant\Reports\InventoryValueService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InventoryValueTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('ACCOUNTING_TEST_SOCKET')) {
            config(['database.default' => 'accounting_test', 'database.connections.accounting_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_accounting_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('accounting_test');
        } else {

            $database = getenv('INVENTORY_VALUE_TEST_DATABASE');
            if ($database && preg_match('/^stockflow_inventory_test_[a-f0-9]+$/', $database)) {
                config(['database.default' => 'inventory_test', 'database.connections.inventory_test' => array_merge(config('database.connections.mysql'), ['database' => $database])]);
                DB::purge('inventory_test');
            } else {
                config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
                DB::purge('sqlite');
            }
        }
        Schema::dropAllTables();
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('category_id');
            $table->string('name');
            $table->unsignedBigInteger('branch_id')->default(64);
            $table->string('status')->default('active');
            $table->string('product_type')->default('product');
            $table->decimal('stock_alert_level', 15, 3)->default(0);
            $table->decimal('buy_price', 15, 2)->nullable();
        });
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->decimal('quantity', 15, 3);
        });
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->decimal('buy_price', 15, 2);
            $table->decimal('stock_buy_price', 15, 2)->nullable();
            $table->decimal('remaining_qty', 15, 3);
        });
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->date('purchase_date');
            $table->string('store_status');
        });
        DB::table('products')->insert([
            ['id' => 1, 'business_id' => 1, 'category_id' => 1, 'name' => 'Fresh Lime', 'buy_price' => 5138],
            ['id' => 2, 'business_id' => 1, 'category_id' => 2, 'name' => 'Papaya', 'buy_price' => 15416],
            ['id' => 3, 'business_id' => 2, 'category_id' => 1, 'name' => 'Other business', 'buy_price' => 99999],
        ]);
        DB::table('product_stocks')->insert([
            ['product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'quantity' => 70],
            ['product_id' => 2, 'business_id' => 1, 'branch_id' => 64, 'quantity' => 23],
            ['product_id' => 1, 'business_id' => 1, 'branch_id' => 40, 'quantity' => 500],
            ['product_id' => 3, 'business_id' => 2, 'branch_id' => 64, 'quantity' => 50],
        ]);
        DB::table('purchase_items')->insert([
            ['product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 0, 'remaining_qty' => 70],
            ['product_id' => 2, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 1000, 'remaining_qty' => 23],
        ]);
    }

    private function products(): Builder
    {
        $stock = DB::table('product_stocks')->select('product_id', DB::raw('SUM(quantity) as available_stock'))
            ->where('business_id', 1)->where('branch_id', 64)->groupBy('product_id');
        $cost = DB::table('purchase_items')->select('product_id', DB::raw('SUM(remaining_qty * buy_price) / SUM(remaining_qty) as wac_price'))
            ->where('business_id', 1)->where('branch_id', 64)->groupBy('product_id');

        return Product::query()->leftJoinSub($stock, 'ps', 'products.id', '=', 'ps.product_id')
            ->leftJoinSub($cost, 'wac', 'products.id', '=', 'wac.product_id')->where('products.business_id', 1);
    }

    public function test_current_prices_value_stock_even_with_zero_or_older_batch_costs(): void
    {
        $this->assertSame(70 * 5138.0 + 23 * 15416.0, InventoryValueService::total($this->products()));
        $this->assertDatabaseHas('purchase_items', ['product_id' => 1, 'buy_price' => 0]);
    }

    public function test_filtered_value_uses_only_matching_products_and_selected_branch(): void
    {
        $query = $this->products()->where('products.category_id', 1)->where('products.name', 'like', '%Lime%');
        $this->assertSame(359660.0, InventoryValueService::total($query));
        $this->assertSame(1, $query->count());
    }

    public function test_buying_price_updates_change_value_and_empty_results_are_zero(): void
    {
        DB::table('products')->where('id', 1)->update(['buy_price' => 6000]);
        $this->assertSame(420000.0, InventoryValueService::total($this->products()->where('products.id', 1)));
        $this->assertSame(0.0, InventoryValueService::total($this->products()->where('products.id', 99)));
    }

    public function test_inventory_value_sums_every_active_remaining_batch_at_its_own_cost(): void
    {
        DB::table('purchases')->insert([
            ['id' => 1, 'purchase_date' => '2026-01-01', 'store_status' => 'active'],
            ['id' => 2, 'purchase_date' => '2026-02-01', 'store_status' => 'active'],
            ['id' => 3, 'purchase_date' => '2026-03-01', 'store_status' => 'draft'],
        ]);
        DB::table('purchase_items')->insert([
            ['purchase_id' => 1, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 5000, 'remaining_qty' => 10],
            ['purchase_id' => 2, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 7000, 'remaining_qty' => 5],
            ['purchase_id' => 3, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 9000, 'remaining_qty' => 10],
        ]);
        $latestActiveBatchPrice = DB::table('purchase_items')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->select('purchase_items.buy_price')
            ->whereColumn('purchase_items.product_id', 'products.id')
            ->where('purchase_items.business_id', 1)
            ->where('purchase_items.branch_id', 64)
            ->where('purchase_items.remaining_qty', '>', 0)
            ->where('purchases.store_status', 'active')
            ->orderByDesc('purchases.purchase_date')
            ->orderByDesc('purchase_items.id')
            ->limit(1);

        $this->assertSame(
            85000.0,
            InventoryValueService::total($this->products()->where('products.id', 1), $latestActiveBatchPrice)
        );
    }

    public function test_consolidated_branch_value_matches_inventory_instead_of_product_master_price(): void
    {
        DB::table('products')->where('id', 1)->update(['buy_price' => 601500000]);
        DB::table('product_stocks')->where('product_id', 1)->where('branch_id', 64)->update(['quantity' => 1]);
        DB::table('purchases')->insert([
            ['id' => 1, 'purchase_date' => '2026-10-01', 'store_status' => 'active'],
            ['id' => 2, 'purchase_date' => '2026-10-02', 'store_status' => 'active'],
            ['id' => 3, 'purchase_date' => '2026-10-03', 'store_status' => 'draft'],
        ]);
        DB::table('purchase_items')->insert([
            ['purchase_id' => 1, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 500000000, 'stock_buy_price' => 391500000, 'remaining_qty' => 1],
            ['purchase_id' => 2, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 40, 'buy_price' => 800000000, 'stock_buy_price' => null, 'remaining_qty' => 1],
            ['purchase_id' => 2, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 900000000, 'stock_buy_price' => null, 'remaining_qty' => 0],
            ['purchase_id' => 3, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 950000000, 'stock_buy_price' => null, 'remaining_qty' => 1],
        ]);
        $query = InventoryValueService::branchProducts(1, 64)->where('products.id', 1);
        $price = InventoryValueService::activeBatchPrice(1, 64);
        $this->assertSame(391500000.0, InventoryValueService::total($query, $price));
        $this->assertSame(InventoryValueService::total($this->products()->where('products.id', 1), $price), InventoryValueService::total($query, $price));
    }

    public function test_branch_inventory_excludes_hidden_products_and_values_transferred_stock(): void
    {
        DB::table('products')->where('id', 1)->update(['status' => 'inactive']);
        DB::table('products')->where('id', 2)->update(['product_type' => 'ingredient']);
        $query = InventoryValueService::branchProducts(1, 64);
        $this->assertSame(0.0, InventoryValueService::total($query, InventoryValueService::activeBatchPrice(1, 64)));
        DB::table('products')->where('id', 2)->update(['product_type' => 'product', 'branch_id' => 40]);
        // Transfer/correction layers without a purchase header retain their own FIFO cost.
        $this->assertSame(23000.0, InventoryValueService::total($query, InventoryValueService::activeBatchPrice(1, 64)));
        $this->assertSame([2], $query->pluck('products.id')->all());
    }

    public function test_branch_value_aggregates_stock_rows_and_keeps_zero_batch_cost(): void
    {
        DB::table('product_stocks')->insert(['product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'quantity' => -10]);
        DB::table('purchases')->insert(['id' => 1, 'purchase_date' => '2026-10-01', 'store_status' => 'active']);
        DB::table('purchase_items')->insert(['purchase_id' => 1, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 9000, 'stock_buy_price' => 0, 'remaining_qty' => 60]);
        $query = InventoryValueService::branchProducts(1, 64)->where('products.id', 1);
        $this->assertSame(0.0, InventoryValueService::total($query, InventoryValueService::activeBatchPrice(1, 64)));
        DB::table('purchase_items')->where('purchase_id', 1)->update(['stock_buy_price' => 1000]);
        $this->assertSame(60000.0, InventoryValueService::total($query, InventoryValueService::activeBatchPrice(1, 64)));
        $this->assertSame(1, $query->count());
    }

    public function test_multiple_products_with_mixed_batch_costs_match_fifo_value_and_filters(): void
    {
        DB::table('purchase_items')->delete();
        DB::table('product_stocks')->where('business_id', 1)->where('branch_id', 64)->where('product_id', 1)->update(['quantity' => 19]);
        DB::table('product_stocks')->where('business_id', 1)->where('branch_id', 64)->where('product_id', 2)->update(['quantity' => 20]);
        DB::table('purchases')->insert([
            ['id' => 1, 'purchase_date' => '2026-10-26', 'store_status' => 'active'],
            ['id' => 2, 'purchase_date' => '2026-10-27', 'store_status' => 'active'],
            ['id' => 3, 'purchase_date' => '2026-10-28', 'store_status' => 'draft'],
        ]);
        DB::table('purchase_items')->insert([
            ['purchase_id' => 1, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 5000, 'remaining_qty' => 19],
            ['purchase_id' => 1, 'product_id' => 2, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 8000, 'remaining_qty' => 19],
            ['purchase_id' => 2, 'product_id' => 2, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 3000, 'remaining_qty' => 1],
            ['purchase_id' => 3, 'product_id' => 2, 'business_id' => 1, 'branch_id' => 64, 'buy_price' => 99999, 'remaining_qty' => 100],
            ['purchase_id' => 1, 'product_id' => 2, 'business_id' => 1, 'branch_id' => 40, 'buy_price' => 99999, 'remaining_qty' => 100],
            ['purchase_id' => 1, 'product_id' => 3, 'business_id' => 2, 'branch_id' => 64, 'buy_price' => 99999, 'remaining_qty' => 100],
        ]);
        $products = InventoryValueService::branchProducts(1, 64);
        $price = InventoryValueService::activeBatchPrice(1, 64);
        $this->assertEquals(250000, InventoryValueService::total($products, $price));
        $this->assertEquals(155000, InventoryValueService::displayedTotal($products, $price));
        $this->assertEquals(60000, InventoryValueService::displayedTotal((clone $products)->where('products.id', 2), $price));
        $this->assertEquals(95000, InventoryValueService::displayedTotal((clone $products)->where('products.id', 1), $price));
        $this->assertSame(0.0, InventoryValueService::displayedTotal((clone $products)->where('products.id', 99), $price));
        $this->assertEquals(155000, InventoryValueService::total((clone $products)->where('products.id', 2), $price));
        $this->assertEquals(95000, InventoryValueService::total((clone $products)->where('products.id', 1), $price));
        $this->assertSame(0.0, InventoryValueService::total((clone $products)->where('products.id', 99), $price));
        $this->assertSame(2, $products->count());
    }
}
