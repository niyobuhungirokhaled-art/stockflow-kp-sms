<?php

namespace Tests\Support;

use App\Models\{Business, Product, Unit, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

abstract class StockLifecycleTestCase extends TestCase
{
    protected Product $wire;
    protected Unit $metre;
    protected Unit $roll;

    protected function setUp(): void
    {
        parent::setUp();
        // These focused schemas avoid unrelated historical MySQL-only migrations.
        $database = getenv('STOCK_INTEGRITY_TEST_DATABASE');
        if ($database && preg_match('/^stockflow_integrity_test_[a-f0-9]+$/', $database)) {
            config(['database.default' => 'integrity_test', 'database.connections.integrity_test' => array_merge(config('database.connections.mysql'), ['database' => $database])]);
            DB::purge('integrity_test');
            Schema::dropAllTables();
        } else {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        }
        Schema::disableForeignKeyConstraints();
        foreach (['businesses', 'users', 'customers', 'suppliers', 'services', 'categories'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
            });
        }
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
        });
        foreach ([
            '2026_04_04_000004_create_units_table.php',
            '2026_04_04_000005_create_products_table.php',
            '2026_04_04_000006_create_product_stocks_table.php',
            '2026_10_13_000001_add_stock_check_fields_to_product_stocks_table.php',
            '2026_04_04_000007_create_stock_movements_table.php',
            '2026_04_04_000010_create_purchases_table.php',
            '2026_04_04_000012_create_sales_table.php',
            '2026_04_04_000013_create_sale_items_table.php',
            '2026_04_04_000015_create_payments_table.php',
            '2026_04_04_000014_create_expenses_table.php',
            '2026_04_06_165332_add_total_cost_and_profit_amount_to_sale_items_table.php',
            '2026_04_21_050317_add_cost_to_stock_movements_table.php',
            '2026_08_30_123646_create_sale_item_allocations_table.php',
            '2026_08_30_125804_create_stock_movement_allocations_table.php',
            '2026_10_12_150000_create_sale_returns_tables.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        // Current transfer batches have a nullable purchase_id; SQLite cannot alter it without DBAL.
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id')->nullable();
            $table->json('serial_entries')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity', 18, 3);
            $table->decimal('buy_price', 18, 6);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->decimal('remaining_qty', 15, 2)->nullable();
        });
        Schema::table('products', function (Blueprint $table) {
            $table->string('product_type')->default('sellable');
            $table->boolean('track_inventory')->default(true);
            $table->boolean('track_serials')->default(false);
        });
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('store_status')->default('active');
            $table->date('due_date')->nullable();
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedBigInteger('service_request_id')->nullable();
            $table->unsignedBigInteger('historical_import_id')->nullable();
            $table->decimal('additional_charges', 15, 2)->default(0);
            $table->decimal('round_off', 15, 2)->default(0);
        });
        Schema::table('sale_items', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable();
            $table->json('serial_numbers')->nullable();
        });
        (require database_path('migrations/2026_10_15_120000_add_product_purchase_units_and_quantity_precision.php'))->up();
        (require database_path('migrations/2026_10_15_130000_add_sale_unit_pricing.php'))->up();

        foreach ([
            '2026_09_28_234100_create_stock_transfers_table.php',
            '2026_09_29_003500_add_shipping_cost_to_stock_transfers_table.php',
            '2026_10_12_230000_create_stock_transfer_receipts_tables.php',
            '2026_10_15_140000_add_stock_transfer_units_and_precision.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }

        DB::table('businesses')->insert(['id' => 1, 'name' => 'Electrical shop']);
        DB::table('branches')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Main']);
        DB::table('categories')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Electrical']);
        $business = new Business;
        $business->id = 1;
        $business->setRelation('settings', null);
        $business->setRelation('activeSubscription', null);
        $user = new User(['business_id' => 1, 'branch_id' => 1, 'name' => 'Owner', 'role' => 'business_owner']);
        $user->id = 1;
        $user->setRelation('business', $business);
        $this->actingAs($user);
        $this->metre = Unit::create(['business_id' => 1, 'name' => 'Metre', 'short_name' => 'm']);
        $this->roll = Unit::create(['business_id' => 1, 'name' => 'Roll', 'short_name' => 'roll']);
        $this->wire = Product::create([
            'business_id' => 1, 'branch_id' => 1, 'unit_id' => $this->metre->id,
            'purchase_unit_id' => $this->roll->id, 'purchase_unit_factor' => 100,
            'allows_decimal' => true, 'name' => 'Wire', 'sku' => 'WIRE',
            'buy_price' => 1000, 'sell_price' => 2000,
        ]);
    }

}
