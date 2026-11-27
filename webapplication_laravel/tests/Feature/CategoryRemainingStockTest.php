<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\CategoryUnitController;
use App\Models\{Business, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Blade, DB, Schema};
use Tests\TestCase;

class CategoryRemainingStockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('CATEGORY_STOCK_TEST_SOCKET')) {
            config(['database.default' => 'category_stock_test', 'database.connections.category_stock_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'category_stock_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('category_stock_test');
        } else {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        }

        Schema::dropAllTables();
        foreach (['categories', 'units', 'branches'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->unsignedBigInteger('business_id');
                $table->string('name');
                $table->string('status')->default('active');
                if ($name === 'units') $table->string('short_name');
                if ($name === 'branches') $table->boolean('is_main')->default(false);
                $table->timestamps();
            });
        }
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('unit_id');
            $table->boolean('is_service')->default(false);
            $table->boolean('track_inventory')->default(true);
        });
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity', 15, 3);
        });

        DB::table('branches')->insert([
            ['id' => 10, 'business_id' => 1, 'name' => 'Main', 'is_main' => true],
            ['id' => 11, 'business_id' => 1, 'name' => 'Second', 'is_main' => false],
            ['id' => 20, 'business_id' => 2, 'name' => 'Other business', 'is_main' => true],
        ]);
        DB::table('categories')->insert([
            ['id' => 1, 'business_id' => 1, 'name' => 'Food'],
            ['id' => 2, 'business_id' => 1, 'name' => 'Empty'],
            ['id' => 3, 'business_id' => 2, 'name' => 'Private category'],
        ]);
        DB::table('units')->insert([
            ['id' => 1, 'business_id' => 1, 'name' => 'Pieces', 'short_name' => 'pcs'],
            ['id' => 2, 'business_id' => 1, 'name' => 'Kilograms', 'short_name' => 'kg'],
        ]);
        foreach ([1, 2, 3, 4, 5, 6] as $id) {
            DB::table('products')->insert([
                'id' => $id, 'business_id' => $id === 6 ? 2 : 1, 'category_id' => 1,
                'unit_id' => $id === 3 ? 2 : 1, 'is_service' => $id === 4, 'track_inventory' => $id !== 5,
            ]);
        }
        foreach ([[1, 10, 1, 8], [1, 10, 1, 2], [1, 10, 2, 4], [1, 10, 3, 1.125],
            [1, 10, 4, 100], [1, 10, 5, 100], [2, 10, 6, 100], [2, 10, 1, 100],
            [1, 11, 1, 50]] as [$business, $branch, $product, $quantity]) {
            DB::table('product_stocks')->insert([
                'business_id' => $business, 'branch_id' => $branch, 'product_id' => $product, 'quantity' => $quantity,
            ]);
        }
        $user = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => 'business_owner']);
        $user->setRelation('business', (new Business)->forceFill(['id' => 1]));
        $this->actingAs($user);
    }

    public function test_remaining_stock_is_scoped_to_business_and_branch_and_keeps_units_separate(): void
    {
        $data = app(CategoryUnitController::class)->index(Request::create('/', 'GET', ['branch_id' => 10]))->getData();
        $stocks = $data['categoryStocks']->get(1)->keyBy('short_name');
        $this->assertEquals(14, $stocks['pcs']->remaining_quantity);
        $this->assertEquals(1.125, $stocks['kg']->remaining_quantity);
        $this->assertFalse($data['categoryStocks']->has(2));
        $this->assertCount(2, $data['categories']);

        app()->setLocale('sw');
        $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/categories_units/index.blade.php')));
        $html = Blade::render($source."\n@yield('content')", $data);
        $this->assertStringContainsString('Kiasi kilichobaki', $html);
        $this->assertStringContainsString('Stoo ya tawi: Main', $html);
        $this->assertStringContainsString('1.125', $html);
        $this->assertStringContainsString('pcs', $html);
        $this->assertStringNotContainsString('Private category', $html);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame('0', trim($xpath->query('//tr[td[contains(., "Empty")]]/td[2]')->item(0)->textContent));
        $this->assertSame('10', $xpath->query('//select[@id="category-stock-branch"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertCount(2, $xpath->query('//select[@id="category-stock-branch"]/option'));
    }

    public function test_branch_selection_search_and_main_branch_fallback(): void
    {
        session(['branch_id' => 11]);
        $data = app(CategoryUnitController::class)->index(Request::create('/', 'GET', ['search_category' => 'Food']))->getData();
        $this->assertEquals(11, $data['stockBranch']->id);
        $this->assertEquals(50, $data['categoryStocks']->get(1)->first()->remaining_quantity);
        $this->assertCount(1, $data['categories']);

        $data = app(CategoryUnitController::class)->index(Request::create('/', 'GET', ['branch_id' => 20]))->getData();
        $this->assertEquals(10, $data['stockBranch']->id);
        $this->assertEquals(14, $data['categoryStocks']->get(1)->keyBy('short_name')['pcs']->remaining_quantity);
    }

    public function test_changing_branch_updates_stock_and_remembers_the_selection(): void
    {
        session(['branch_id' => 10, 'branch_name' => 'Main']);
        $controller = app(CategoryUnitController::class);
        $data = $controller->index(Request::create('/', 'GET', ['branch_id' => 11]))->getData();
        $this->assertEquals(50, $data['categoryStocks']->get(1)->first()->remaining_quantity);
        $this->assertEquals(11, session('branch_id'));
        $this->assertSame('Second', session('branch_name'));

        $data = $controller->index(Request::create('/'))->getData();
        $this->assertEquals(11, $data['stockBranch']->id);
        $this->assertEquals(50, $data['categoryStocks']->get(1)->first()->remaining_quantity);

        $data = $controller->index(Request::create('/', 'GET', ['branch_id' => 10]))->getData();
        $this->assertEquals(14, $data['categoryStocks']->get(1)->keyBy('short_name')['pcs']->remaining_quantity);
        $this->assertEquals(10, session('branch_id'));
    }

    public function test_unit_search_never_returns_another_business_unit(): void
    {
        DB::table('units')->insert(['business_id' => 2, 'name' => 'Private unit', 'short_name' => 'pcs']);
        $data = app(CategoryUnitController::class)->index(Request::create('/', 'GET', ['search_unit' => 'pcs']))->getData();
        $this->assertCount(1, $data['units']);
        $this->assertSame('Pieces', $data['units']->first()->name);
    }
}
