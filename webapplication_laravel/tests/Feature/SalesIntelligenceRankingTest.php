<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Tenant\Reports\SalesReportService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalesIntelligenceRankingTest extends TestCase
{
    public function test_top_product_by_revenue_can_differ_from_top_product_by_quantity(): void
    {
        Carbon::setTestNow('2026-11-14 12:00:00');

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->nullable();
        });
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->date('sale_date');
            $table->string('sale_status')->nullable();
            $table->string('payment_status')->nullable();
            $table->unsignedBigInteger('service_request_id')->nullable();
            foreach (['total', 'tax', 'discount', 'additional_charges', 'paid_amount', 'due_amount'] as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
        });
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sale_id');
        });
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sale_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('service_id')->nullable();
            $table->decimal('quantity', 15, 2);
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->decimal('profit_amount', 15, 2)->default(0);
        });
        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('sale_item_id');
            $table->decimal('quantity', 15, 2); $table->decimal('return_value', 15, 2); $table->decimal('unit_cost', 15, 2);
        });

        $this->be((new User)->forceFill(['business_id' => 64]));
        DB::table('products')->insert([
            ['id' => 1, 'name' => 'Pens', 'sku' => 'PEN'],
            ['id' => 2, 'name' => 'Printer', 'sku' => 'PRINTER'],
        ]);
        DB::table('sales')->insert([
            ['id' => 1, 'business_id' => 64, 'branch_id' => 76, 'sale_date' => '2026-11-14', 'payment_status' => null, 'total' => 1600],
            ['id' => 2, 'business_id' => 65, 'branch_id' => 77, 'sale_date' => '2026-11-14', 'payment_status' => null, 'total' => 0],
            ['id' => 3, 'business_id' => 64, 'branch_id' => 76, 'sale_date' => '2026-11-14', 'payment_status' => 'returned', 'total' => 10000],
            ['id' => 4, 'business_id' => 64, 'branch_id' => 76, 'sale_date' => '2026-11-14', 'payment_status' => 'returned', 'total' => 8000],
        ]);
        DB::table('sale_returns')->insert(['sale_id' => 4]);
        DB::table('sale_items')->insert([
            ['sale_id' => 1, 'product_id' => 1, 'quantity' => 10, 'subtotal' => 100],
            ['sale_id' => 1, 'product_id' => 2, 'quantity' => 1, 'subtotal' => 500],
            ['sale_id' => 1, 'product_id' => null, 'quantity' => 1, 'subtotal' => 1000],
            ['sale_id' => 2, 'product_id' => 1, 'quantity' => 1, 'subtotal' => 5000],
            ['sale_id' => 3, 'product_id' => 1, 'quantity' => 1, 'subtotal' => 10000],
            ['sale_id' => 4, 'product_id' => 1, 'quantity' => 1, 'subtotal' => 8000],
        ]);

        DB::table('services')->insert(['id' => 1, 'name' => 'Printing']);
        DB::table('sale_items')->whereNull('product_id')->update(['service_id' => 1]);

        $service = app(SalesReportService::class);
        $filters = ['date_range' => 'this_month', 'branch_id' => 76];

        $this->assertSame(1, $service->getSalesByProduct($filters)->first()->product_id);
        $printing = $service->getSalesByProduct($filters)->firstWhere('service_id', 1);
        $this->assertSame('Printing', $printing->product_name);
        $this->assertEquals(1000, $printing->total_revenue);
        $this->assertEquals(1, $printing->example_sale_id);
        $revenueLeader = $service->getSalesByProduct($filters, true)->first();
        $this->assertSame(2, $revenueLeader->product_id);
        $this->assertEquals(500, $revenueLeader->total_revenue);
        $this->assertEquals(1600, $service->getSalesReportSummary($filters)['gross_sales']);
        $this->assertSame(1, $service->getSalesReportSummary($filters)['transactions_count']);
        $this->assertEquals(1600, $service->getSalesTrend($filters)->sum('gross_sales'));

        DB::table('sales')->insert(['id' => 5, 'business_id' => 64, 'branch_id' => 76,
            'sale_date' => '2026-11-14', 'payment_status' => 'paid', 'total' => 150, 'paid_amount' => 150]);
        $itemId = DB::table('sale_items')->insertGetId(['sale_id' => 5, 'product_id' => 2,
            'quantity' => 2, 'price' => 150, 'subtotal' => 300, 'total_cost' => 180, 'profit_amount' => 120]);
        DB::table('sale_returns')->insert(['sale_id' => 5]);
        DB::table('sale_return_items')->insert(['sale_item_id' => $itemId, 'quantity' => 1, 'return_value' => 150, 'unit_cost' => 90]);
        $summary = $service->getSalesReportSummary($filters);
        $this->assertEquals(1750, $summary['gross_sales']);
        $this->assertEquals(13, $summary['items_sold']);
        $this->assertEquals(90, $summary['cogs']);
        $this->assertEquals(60, $summary['item_gross_profit']);
        $printer = $service->getSalesByProduct($filters, true)->firstWhere('product_id', 2);
        $this->assertEquals(2, $printer->quantity_sold);
        $this->assertEquals(650, $printer->total_revenue);

        Carbon::setTestNow();
    }
}
