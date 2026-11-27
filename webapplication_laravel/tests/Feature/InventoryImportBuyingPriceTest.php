<?php

namespace Tests\Feature;

use App\Imports\Tenant\ProductImport;
use App\Models\{Business, Product, User};
use App\Http\Controllers\Tenant\InventoryController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class InventoryImportBuyingPriceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->decimal('buy_price', 15, 2);
            $table->decimal('sell_price', 15, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->decimal('buy_price', 15, 2);
            $table->decimal('remaining_qty', 15, 3);
        });
        $user = new User(['name' => 'Owner', 'business_id' => 1, 'role' => 'business_owner']);
        $user->id = 1;
        $this->actingAs($user);
    }

    public function test_latest_active_batch_price_is_shown_instead_of_product_default_or_average(): void
    {
        $product = Product::create(['business_id' => 1, 'name' => 'Item', 'buy_price' => 2000]);
        DB::table('purchase_items')->insert(['product_id' => $product->id, 'business_id' => 1,
            'branch_id' => 40, 'buy_price' => 2000, 'remaining_qty' => 10]);

        $import = $this->importCsv("Product ID,Buying Price\n{$product->id},\"7,500\"\n");
        $product->refresh();
        $this->assertSame('7500.00', $product->buy_price);
        $this->assertSame(1, $import->getUpdatedCount());
        $this->assertDatabaseHas('purchase_items', ['product_id' => $product->id, 'buy_price' => 2000]);
        $product->average_buy_price = 2000;
        $product->active_batch_buy_price = 6000;
        $product->setRelation('activeRecipe', null);

        $html = view('tenant.inventory.partials.buying-price', [
            'product' => $product, 'currency' => 'TZS', 'stockUnitLabel' => 'pcs',
        ])->render();
        $this->assertStringContainsString('data-buying-price="6000.00"', $html);
        $this->assertStringContainsString(__('messages.average_stock_cost') . ': 2,000.00', $html);
    }

    public function test_zero_prices_are_imported_and_blank_prices_keep_the_existing_value(): void
    {
        $zero = Product::create(['business_id' => 1, 'name' => 'Zero', 'buy_price' => 2000]);
        $blank = Product::create(['business_id' => 1, 'name' => 'Blank', 'buy_price' => 3000]);
        $this->importCsv("Product ID,Buy Price\n{$zero->id},0\n{$blank->id},\n");
        $this->assertSame('0.00', $zero->fresh()->buy_price);
        $this->assertSame('3000.00', $blank->fresh()->buy_price);
    }

    public function test_inventory_quick_price_update_changes_selling_price_only(): void
    {
        $product = Product::create([
            'business_id' => 1,
            'name' => 'Item',
            'buy_price' => 2000,
            'sell_price' => 3000,
        ]);
        auth()->user()->setRelation('business', (new Business())->forceFill(['id' => 1]));

        $request = \Illuminate\Http\Request::create('/', 'POST', [
            'buy_price' => 7500,
            'sell_price' => 4500,
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = app(InventoryController::class)->quickUpdatePrice($request, $product);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('2000.00', $product->fresh()->buy_price);
        $this->assertSame('4500.00', $product->fresh()->sell_price);
    }

    public function test_recipe_items_keep_their_estimated_cost_display(): void
    {
        $product = new Product(['buy_price' => 7500]);
        $product->average_buy_price = 2000;
        $product->setRelation('activeRecipe', new \App\Models\ProductRecipe(['name' => 'Recipe']));
        $html = view('tenant.inventory.partials.buying-price', [
            'product' => $product, 'currency' => 'TZS', 'stockUnitLabel' => 'pcs',
        ])->render();
        $this->assertStringContainsString('data-buying-price="2000.00"', $html);
        $this->assertStringNotContainsString(__('messages.average_stock_cost'), $html);
    }

    private function importCsv(string $content): ProductImport
    {
        $path = tempnam(sys_get_temp_dir(), 'inventory-price-');
        try {
            file_put_contents($path, $content);
            $import = new ProductImport(40);
            Excel::import($import, $path, null, \Maatwebsite\Excel\Excel::CSV);
            return $import;
        } finally {
            unlink($path);
        }
    }
}
