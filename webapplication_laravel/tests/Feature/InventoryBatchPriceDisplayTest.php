<?php

namespace Tests\Feature;

use App\Livewire\Tenant\InventoryLiveSearch;
use App\Models\Business;
use App\Models\User;
use App\Services\Tenant\Reports\InventoryValueService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryBatchPriceDisplayTest extends TestCase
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

            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        }
        Schema::dropAllTables();
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('name');
            $table->string('sku')->nullable();
            $table->string('barcode')->nullable();
            $table->string('status')->default('active');
            $table->string('product_type')->default('sellable');
            $table->decimal('buy_price', 15, 6);
            $table->decimal('sell_price', 15, 2)->default(10000);
        });
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->decimal('quantity', 15, 3);
            $table->boolean('is_stock_correct')->default(false);
            $table->timestamp('stock_checked_at')->nullable();
        });
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->decimal('buy_price', 15, 6);
            $table->decimal('stock_buy_price', 15, 6)->nullable();
            $table->decimal('remaining_qty', 15, 3);
        });
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->date('purchase_date');
            $table->string('store_status');
        });
        Schema::create('product_recipes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->boolean('is_active');
            $table->softDeletes();
        });
        Schema::create('product_descriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('branch_id');
        });
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
        });
        DB::table('products')->insert(['id' => 1, 'business_id' => 1, 'branch_id' => 41, 'name' => 'Absolute Care Papaya CREAM 150ml', 'buy_price' => 5138]);
        DB::table('product_stocks')->insert(['product_id' => 1, 'business_id' => 1, 'branch_id' => 41, 'quantity' => 66]);
        DB::table('purchases')->insert(['id' => 1, 'purchase_date' => '2026-10-17', 'store_status' => 'active']);
        DB::table('purchase_items')->insert(['purchase_id' => 1, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 41, 'buy_price' => 5138, 'stock_buy_price' => 7000, 'remaining_qty' => 66]);
        $user = new User(['business_id' => 1, 'role' => 'business_owner']);
        $user->id = 9;
        $user->setRelation('business', (new Business)->forceFill(['id' => 1]));
        $this->actingAs($user);
    }

    public function test_live_search_preserves_the_repriced_batch_in_rows_and_totals(): void
    {
        $component = new InventoryLiveSearch;
        $component->mount(selectedBranch: 41, search: 'Absolute Care Papaya');
        $data = $component->render()->getData();
        $product = $data['products']->first();
        $this->assertEquals(7000, $product->active_batch_buy_price);
        $this->assertEquals(7000, $product->average_buy_price);
        $this->assertEquals(66 * 7000, $data['totalValue']);
        $this->assertEquals(5138, $product->buy_price);
        $html = view('tenant.inventory.partials.buying-price', [
            'product' => $product, 'currency' => 'TZS', 'stockUnitLabel' => 'pcs',
        ])->render();
        $this->assertStringContainsString('data-buying-price="7000.00"', $html);
    }

    public function test_search_updates_keep_valid_forms_and_stable_product_rows(): void
    {
        auth()->user()->business->setRelation('settings', null);
        for ($id = 2; $id <= 17; $id++) {
            DB::table('products')->insert(['id' => $id, 'business_id' => 1, 'branch_id' => 41,
                'name' => "Absolute Care variant {$id}", 'buy_price' => 100]);
        }
        DB::table('products')->insert(['id' => 18, 'business_id' => 1, 'branch_id' => 42,
            'name' => 'Absolute Care other branch', 'buy_price' => 100]);

        $component = Livewire::test(InventoryLiveSearch::class, ['selectedBranch' => 41])
            ->call('setPage', 2)
            ->set('search', 'Papaya')
            ->assertSet('paginators.page', 1)
            ->assertSee('Absolute Care Papaya CREAM 150ml')
            ->assertDontSee('Absolute Care variant 2')
            ->assertSeeHtml('wire:key="inventory-product-1"')
            ->assertSeeHtml('wire:key="inventory-price-modal-1"');

        $html = $component->html();
        preg_match_all('/<\/?form\b[^>]*>/i', $html, $tags);
        $depth = 0;
        foreach ($tags[0] as $tag) {
            $depth += str_starts_with($tag, '</') ? -1 : 1;
            $this->assertContains($depth, [0, 1], 'Inventory forms must be balanced and never nested.');
        }
        $this->assertSame(0, $depth);
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//input[@name="product_ids[]" and @form="bulkDeleteForm"]')->length);
        $this->assertSame(1, $xpath->query('//button[@type="submit" and @form="bulkDeleteForm"]')->length);
        $this->assertSame(1, $xpath->query('//tr//form[contains(@action, "/products/1")]')->length);

        $component->set('search', 'No matching product')->assertDontSee('Absolute Care Papaya CREAM 150ml')
            ->set('search', 'Absolute Care')
            ->assertViewHas('products', fn ($products) => $products->total() === 17)
            ->assertDontSee('Absolute Care other branch')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSee('Absolute Care Papaya CREAM 150ml');
    }

    public function test_live_search_total_uses_all_remaining_fifo_layers_instead_of_latest_unit_price(): void
    {
        DB::table('purchase_items')->where('id', 1)->update(['remaining_qty' => 65]);
        DB::table('purchases')->insert(['id' => 2, 'purchase_date' => '2026-10-18', 'store_status' => 'active']);
        DB::table('purchase_items')->insert(['purchase_id' => 2, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 41,
            'buy_price' => 3000, 'stock_buy_price' => null, 'remaining_qty' => 1]);
        $component = new InventoryLiveSearch;
        $component->mount(selectedBranch: 41);
        $data = $component->render()->getData();
        $this->assertEquals(3000, $data['products']->first()->active_batch_buy_price);
        $this->assertEquals(458000, $data['totalValue']);
        $this->assertEquals(458000, InventoryValueService::total(
            InventoryValueService::branchProducts(1, 41),
            InventoryValueService::activeBatchPrice(1, 41)
        ));
    }

    public function test_original_price_is_used_when_there_is_no_stock_price_override(): void
    {
        DB::table('purchase_items')->update(['stock_buy_price' => null]);
        $component = new InventoryLiveSearch;
        $component->mount(selectedBranch: 41, search: 'Absolute Care Papaya');
        $data = $component->render()->getData();
        $this->assertEquals(5138, $data['products']->first()->active_batch_buy_price);
        $this->assertEquals(5138, $data['products']->first()->average_buy_price);
        $this->assertEquals(66 * 5138, $data['totalValue']);
    }

    public function test_inventory_cannot_change_stock_through_the_removed_endpoint(): void
    {
        $this->withoutMiddleware();
        $this->post('/tenant/inventory/1/exact-stock', [
            'branch_id' => 41,
            'quantity' => 999,
            'note' => 'Manual correction',
        ])->assertNotFound();
        $this->assertDatabaseHas('product_stocks', ['product_id' => 1, 'branch_id' => 41, 'quantity' => 66]);
        $this->assertDatabaseHas('purchase_items', ['product_id' => 1, 'remaining_qty' => 66]);
    }

    public function test_stock_status_counts_cover_all_matching_products_before_pagination(): void
    {
        DB::table('product_stocks')->update(['is_stock_correct' => true]);
        // Multiple stock rows must still count as a single product, matching the table status.
        DB::table('product_stocks')->insert(['product_id' => 1, 'business_id' => 1, 'branch_id' => 41,
            'quantity' => 1, 'is_stock_correct' => false]);
        for ($id = 2; $id <= 17; $id++) {
            DB::table('products')->insert(['id' => $id, 'business_id' => 1, 'branch_id' => 41,
                'name' => "Unchecked product {$id}", 'buy_price' => 100]);
        }
        foreach ([['branch_id' => 42], ['business_id' => 2], ['status' => 'inactive'], ['product_type' => 'ingredient']] as $excluded) {
            DB::table('products')->insert(array_merge(['business_id' => 1, 'branch_id' => 41,
                'name' => 'Excluded product', 'buy_price' => 100], $excluded));
        }

        $component = new InventoryLiveSearch;
        $component->mount(selectedBranch: 41);
        $data = $component->render()->getData();
        $this->assertCount(15, $data['products']);
        $this->assertSame(1, $data['correctStockCount']);
        $this->assertSame(16, $data['notCorrectStockCount']);

        $component->search = 'Absolute Care';
        $data = $component->render()->getData();
        $this->assertSame(1, $data['correctStockCount']);
        $this->assertSame(0, $data['notCorrectStockCount']);

        $component->search = 'Unchecked';
        $data = $component->render()->getData();
        $this->assertSame(0, $data['correctStockCount']);
        $this->assertSame(16, $data['notCorrectStockCount']);

        $component->search = 'No matching product';
        $data = $component->render()->getData();
        $this->assertSame(0, $data['correctStockCount']);
        $this->assertSame(0, $data['notCorrectStockCount']);
    }

    public function test_below_cost_alert_uses_repriced_batch_cost_and_updates_after_price_changes(): void
    {
        auth()->user()->business->setRelation('settings', null);
        DB::table('products')->where('id', 1)->update(['sell_price' => 6000]);
        $component = Livewire::test(InventoryLiveSearch::class, ['selectedBranch' => 41])
            ->assertViewHas('belowCostProductCount', 1)
            ->assertSeeHtml('data-batch-price-alert="1"')
            ->assertSee('7,000.00')->assertSee('1,000.00')
            ->assertSee(__('inventory_prices.below_cost'));
        DB::table('products')->where('id', 1)->update(['sell_price' => 7000]);
        $component->call('performSearch')->assertViewHas('belowCostProductCount', 0)
            ->assertDontSeeHtml('data-batch-price-alert="1"');
        DB::table('purchase_items')->where('id', 1)->update(['stock_buy_price' => 8000]);
        $component->call('performSearch')->assertViewHas('belowCostProductCount', 1)
            ->assertSeeHtml('data-batch-price-alert="1"');
    }

    public function test_older_expensive_batches_are_flagged_even_when_latest_batch_is_profitable(): void
    {
        DB::table('products')->where('id', 1)->update(['sell_price' => 6000]);
        DB::table('purchases')->insert(['id' => 2, 'purchase_date' => '2026-10-18', 'store_status' => 'active']);
        DB::table('purchase_items')->insert(['purchase_id' => 2, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 41,
            'buy_price' => 3000, 'stock_buy_price' => null, 'remaining_qty' => 1]);
        $component = new InventoryLiveSearch;
        $component->mount(selectedBranch: 41);
        $data = $component->render()->getData();
        $this->assertSame(1, $data['belowCostProductCount']);
        $this->assertEquals(3000, $data['products']->first()->active_batch_buy_price);
        $this->assertEquals(1, $data['products']->first()->loss_batch_count);
        $this->assertEquals(7000, $data['products']->first()->highest_loss_buy_price);
    }

    public function test_alert_ignores_empty_draft_other_branch_and_other_tenant_batches_but_includes_transfers(): void
    {
        DB::table('purchase_items')->where('id', 1)->update(['remaining_qty' => 0]);
        DB::table('products')->where('id', 1)->update(['sell_price' => 6000]);
        DB::table('purchases')->insert(['id' => 2, 'purchase_date' => '2026-10-18', 'store_status' => 'draft']);
        foreach ([
            ['purchase_id' => 2], ['branch_id' => 42], ['business_id' => 2],
        ] as $excluded) {
            DB::table('purchase_items')->insert(array_replace([
                'purchase_id' => 1, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 41,
                'buy_price' => 9000, 'stock_buy_price' => null, 'remaining_qty' => 5,
            ], $excluded));
        }
        $component = new InventoryLiveSearch;
        $component->mount(selectedBranch: 41);
        $this->assertSame(0, $component->render()->getData()['belowCostProductCount']);
        DB::table('purchase_items')->insert(['purchase_id' => null, 'product_id' => 1, 'business_id' => 1, 'branch_id' => 41,
            'buy_price' => 6500, 'stock_buy_price' => null, 'remaining_qty' => 5]);
        $data = $component->render()->getData();
        $this->assertSame(1, $data['belowCostProductCount']);
        $this->assertEquals(1, $data['products']->first()->loss_batch_count);
        $this->assertEquals(6500, $data['products']->first()->highest_loss_buy_price);
    }

    public function test_alert_count_covers_all_filtered_products_before_pagination_and_counts_each_product_once(): void
    {
        for ($id = 2; $id <= 17; $id++) {
            DB::table('products')->insert(['id' => $id, 'business_id' => 1, 'branch_id' => 41,
                'name' => "Loss product {$id}", 'buy_price' => 100, 'sell_price' => 50]);
            foreach ([1, 2] as $batch) {
                DB::table('purchase_items')->insert(['purchase_id' => 1, 'product_id' => $id, 'business_id' => 1, 'branch_id' => 41,
                    'buy_price' => 100, 'stock_buy_price' => null, 'remaining_qty' => 1]);
            }
        }
        $component = new InventoryLiveSearch;
        $component->mount(selectedBranch: 41);
        $data = $component->render()->getData();
        $this->assertCount(15, $data['products']);
        $this->assertSame(16, $data['belowCostProductCount']);
        $this->assertEquals(2, $data['products']->firstWhere('id', 2)->loss_batch_count);
        $component->search = 'Absolute Care';
        $this->assertSame(0, $component->render()->getData()['belowCostProductCount']);
        $component->search = 'Loss product 17';
        $this->assertSame(1, $component->render()->getData()['belowCostProductCount']);
    }

    public function test_clicking_alert_filters_products_resets_pagination_and_can_return_to_all_products(): void
    {
        auth()->user()->business->setRelation('settings', null);
        DB::table('products')->where('id', 1)->update(['sell_price' => 6000]);
        for ($id = 2; $id <= 17; $id++) {
            DB::table('products')->insert(['id' => $id, 'business_id' => 1, 'branch_id' => 41,
                'name' => "Profitable product {$id}", 'buy_price' => 100]);
        }
        $component = Livewire::test(InventoryLiveSearch::class, ['selectedBranch' => 41])
            ->assertSeeHtml('wire:click="toggleBelowCost"')
            ->assertSee(__('inventory_prices.view_products'))
            ->call('setPage', 2)
            ->call('toggleBelowCost')
            ->assertSet('belowCostOnly', true)->assertSet('paginators.page', 1)
            ->assertViewHas('products', fn ($products) => $products->total() === 1 && $products->first()->id === 1)
            ->assertDontSee('Profitable product')
            ->assertSee(__('inventory_prices.show_all'))
            ->assertViewHas('totalStockQty', 66);
        $component->set('search', 'No matching product')->call('performSearch')
            ->assertViewHas('products', fn ($products) => $products->total() === 0)
            ->assertSee(__('inventory_prices.show_all'))
            ->set('search', '')->call('toggleBelowCost')
            ->assertSet('belowCostOnly', false)
            ->assertViewHas('products', fn ($products) => $products->total() === 17);
        $component->call('toggleBelowCost')->call('resetFilters')
            ->assertSet('belowCostOnly', false)
            ->assertViewHas('products', fn ($products) => $products->total() === 17);
    }
}
