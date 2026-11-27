<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Tenant\Reports\ProfitReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class StockCorrectionProfitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $database = getenv('PROFIT_REPORT_TEST_DATABASE');
        if ($database && preg_match('/^stockflow_profit_test_[a-f0-9]+$/', $database)) {
            config(['database.default' => 'profit_test', 'database.connections.profit_test' => array_merge(config('database.connections.mysql'), ['database' => $database])]);
            DB::purge('profit_test');
            Schema::dropAllTables();
        } elseif ($socket = getenv('STOCK_PROFIT_TEST_SOCKET')) {
            config(['database.default' => 'stock_profit_test', 'database.connections.stock_profit_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_stock_profit_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('stock_profit_test');
            Schema::dropAllTables();
        } else {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        }
        foreach (['sales', 'service_requests', 'expenses', 'stock_movements'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id');
                $table->unsignedBigInteger('branch_id');
                $table->timestamps();
            });
        }
        Schema::table('sales', function (Blueprint $table) {
            $table->date('sale_date'); $table->decimal('total'); $table->decimal('tax')->nullable();
            $table->string('sale_status')->nullable(); $table->string('payment_status')->nullable();
            $table->unsignedBigInteger('service_request_id')->nullable(); $table->decimal('additional_charges')->default(0);
        });
        Schema::table('service_requests', function (Blueprint $table) {
            $table->date('requested_date'); $table->string('status'); $table->string('payment_status');
        });
        Schema::table('expenses', function (Blueprint $table) {
            $table->date('expense_date'); $table->decimal('amount');
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('type'); $table->text('note')->nullable(); $table->decimal('total_cost', 15, 2);
        });
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('sale_id'); $table->decimal('total_cost');
        });
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('sale_id')->nullable();
        });
        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->unsignedBigInteger('sale_return_id'); $table->unsignedBigInteger('sale_item_id');
            $table->decimal('quantity'); $table->decimal('unit_cost');
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id');
        });
        $user = new User(['business_id' => 53, 'role' => 'business_owner']);
        $user->id = 1;
        $this->actingAs($user);
        DB::table('stock_movements')->insert([
            'business_id' => 53, 'branch_id' => 64, 'type' => 'adjustment_reduce',
            'note' => 'Stock count correction from product Excel import',
            'total_cost' => 286496, 'created_at' => '2026-10-16 12:00:00',
        ]);
    }

    private function summary(): array
    {
        return app(ProfitReportService::class)->getProfitSummary([
            'branch_id' => 64, 'date_range' => 'custom', 'from_date' => '2026-10-01', 'to_date' => '2026-10-31',
        ]);
    }

    public function test_profit_report_ignores_proforma_revenue_and_costs(): void
    {
        DB::table('sales')->insert([
            ['id' => 1, 'business_id' => 53, 'branch_id' => 64, 'sale_date' => '2026-10-16', 'total' => 120, 'tax' => 20, 'sale_status' => 'completed', 'payment_status' => 'paid'],
            ['id' => 2, 'business_id' => 53, 'branch_id' => 64, 'sale_date' => '2026-10-16', 'total' => 1000, 'tax' => 0, 'sale_status' => 'proforma', 'payment_status' => 'proforma'],
            ['id' => 3, 'business_id' => 53, 'branch_id' => 64, 'sale_date' => '2026-10-16', 'total' => 500, 'tax' => 0, 'sale_status' => 'completed', 'payment_status' => 'proforma'],
        ]);
        DB::table('sale_items')->insert([
            ['sale_id' => 1, 'total_cost' => 40],
            ['sale_id' => 2, 'total_cost' => 300],
            ['sale_id' => 3, 'total_cost' => 200],
        ]);

        $summary = $this->summary();

        $this->assertSame(100.0, $summary['product_revenue']);
        $this->assertSame(40.0, $summary['cogs']);
        $this->assertSame(60.0, $summary['gross_profit']);
    }

    public function test_profit_report_excludes_returned_sales_and_their_costs_like_sales_report(): void
    {
        DB::table('sales')->insert([
            ['id' => 1, 'business_id' => 53, 'branch_id' => 64, 'sale_date' => '2026-10-16', 'total' => 120, 'tax' => 0, 'payment_status' => 'paid'],
            ['id' => 2, 'business_id' => 53, 'branch_id' => 64, 'sale_date' => '2026-10-16', 'total' => 100, 'tax' => 0, 'payment_status' => 'returned'],
            ['id' => 3, 'business_id' => 53, 'branch_id' => 64, 'sale_date' => '2026-10-16', 'total' => 80, 'tax' => 0, 'payment_status' => 'paid'],
        ]);
        DB::table('sale_items')->insert([
            ['sale_id' => 1, 'total_cost' => 40],
            ['sale_id' => 2, 'total_cost' => 30],
            ['sale_id' => 3, 'total_cost' => 20],
        ]);
        DB::table('sale_returns')->insert(['business_id' => 53, 'sale_id' => 3]);
        DB::table('expenses')->insert([
            'business_id' => 53, 'branch_id' => 64, 'expense_date' => '2026-10-16', 'amount' => 5,
        ]);

        $summary = $this->summary();

        $this->assertSame(120.0, $summary['product_revenue']);
        $this->assertSame(40.0, $summary['cogs']);
        $this->assertSame(80.0, $summary['gross_profit']);
        $this->assertSame(75.0, $summary['net_profit']);
    }

    public function test_stock_count_corrections_do_not_create_profit_losses(): void
    {
        DB::table('stock_movements')->insert([
            'business_id' => 53, 'branch_id' => 64, 'type' => 'adjustment_reduce',
            'note' => '[Reconciliation] Physical count was lower',
            'total_cost' => 15000, 'created_at' => '2026-10-16 12:00:00',
        ]);
        $summary = $this->summary();
        $this->assertSame(0.0, $summary['adjustment_losses']);
        $this->assertSame(0.0, $summary['net_profit']);
        $this->assertDatabaseHas('stock_movements', ['total_cost' => 286496]);
    }

    public function test_real_damage_losses_still_count_and_other_branches_are_excluded(): void
    {
        DB::table('stock_movements')->insert([
            ['business_id' => 53, 'branch_id' => 64, 'type' => 'adjustment_reduce', 'note' => 'Damaged stock', 'total_cost' => 10000, 'created_at' => '2026-10-16 12:00:00'],
            ['business_id' => 53, 'branch_id' => 65, 'type' => 'adjustment_reduce', 'note' => 'Damaged stock', 'total_cost' => 50000, 'created_at' => '2026-10-16 12:00:00'],
        ]);
        $summary = $this->summary();
        $this->assertSame(10000.0, $summary['adjustment_losses']);
        $this->assertSame(-10000.0, $summary['net_profit']);
    }
    public function test_batch_losses_include_legacy_theft_damage_and_lost_reasons_but_exclude_corrections(): void
    {
        foreach (['[Reconciliation]', '[Stock loss]'] as $prefix) {
            foreach (['Lost', 'Damaged', 'Theft'] as $cause) {
                DB::table('stock_movements')->insert([
                    'business_id' => 53, 'branch_id' => 64, 'type' => 'adjustment_reduce',
                    'note' => $prefix.' Batch #17: ['.$cause.'] Recorded during stock correction review',
                    'total_cost' => 1000, 'created_at' => '2026-10-16 12:00:00',
                ]);
            }
        }
        DB::table('stock_movements')->insert([
            'business_id' => 53, 'branch_id' => 64, 'type' => 'adjustment_reduce',
            'note' => '[Reconciliation] Batch #17: [Stock count correction] No theft; recount only',
            'total_cost' => 25000, 'created_at' => '2026-10-16 12:00:00',
        ]);
        $summary = $this->summary();
        $this->assertSame(6000.0, $summary['adjustment_losses']);
        $this->assertSame(-6000.0, $summary['net_profit']);
        $this->assertSame(6, \App\Models\StockMovement::financialLosses()->count());
        $this->assertSame(2, \App\Models\StockMovement::reconciliations()->count());
        foreach (\App\Models\StockMovement::all() as $movement) {
            $this->assertSame(
                \App\Models\StockMovement::reconciliations()->whereKey($movement->id)->exists(),
                $movement->isReconciliation()
            );
        }
    }

    public function test_explicit_losses_respect_business_branch_and_period_filters(): void
    {
        foreach ([[53, 64, '2026-10-16', 1200], [53, 65, '2026-10-16', 5000], [54, 64, '2026-10-16', 6000], [53, 64, '2026-09-30', 7000]] as [$business, $branch, $date, $cost]) {
            DB::table('stock_movements')->insert([
                'business_id' => $business, 'branch_id' => $branch, 'type' => 'adjustment_reduce',
                'note' => '[Stock loss] Batch #17: [Theft] Missing from shelf',
                'total_cost' => $cost, 'created_at' => $date.' 12:00:00',
            ]);
        }
        $summary = $this->summary();
        $this->assertSame(1200.0, $summary['adjustment_losses']);
        $this->assertSame(-1200.0, $summary['net_profit']);
    }

    public function test_consolidated_profit_matches_profit_loss_for_each_branch_and_custom_period(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->string('name');
            $table->string('status'); $table->string('code')->nullable(); $table->boolean('is_main')->default(false);
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('paid_amount')->default(0); $table->decimal('due_amount')->default(0);
        });
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('profit_share_enabled')->default(false); $table->decimal('profit_share_percentage')->default(0);
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id');
            $table->string('status'); $table->string('product_type');
            $table->decimal('buy_price'); $table->decimal('stock_alert_level');
        });
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id'); $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id'); $table->decimal('quantity');
        });
        Schema::create('purchases', function (Blueprint $table) {
            $table->id(); $table->date('purchase_date'); $table->string('store_status');
        });
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('purchase_id'); $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id');
            $table->decimal('remaining_qty'); $table->decimal('buy_price'); $table->decimal('stock_buy_price')->nullable();
        });
        DB::table('branches')->insert([
            ['id' => 64, 'business_id' => 53, 'name' => 'Main', 'status' => 'active'],
            ['id' => 65, 'business_id' => 53, 'name' => 'Second', 'status' => 'active'],
        ]);
        $business = (new \App\Models\Business())->forceFill(['id' => 53]);
        auth()->user()->setRelation('business', $business);
        DB::table('settings')->insert(['business_id' => 53, 'profit_share_enabled' => true, 'profit_share_percentage' => 25]);
        DB::table('sales')->insert([
            ['id' => 1, 'business_id' => 53, 'branch_id' => 64, 'sale_date' => '2026-10-01', 'total' => 120, 'tax' => 20, 'sale_status' => 'completed', 'payment_status' => 'paid'],
            ['id' => 2, 'business_id' => 53, 'branch_id' => 65, 'sale_date' => '2026-10-31', 'total' => 200, 'tax' => 0, 'sale_status' => 'completed', 'payment_status' => 'paid'],
            ['id' => 3, 'business_id' => 53, 'branch_id' => 64, 'sale_date' => '2026-09-30', 'total' => 1000, 'tax' => 0, 'sale_status' => 'completed', 'payment_status' => 'paid'],
            ['id' => 4, 'business_id' => 53, 'branch_id' => 64, 'sale_date' => '2026-10-16', 'total' => 1000, 'tax' => 0, 'sale_status' => 'proforma', 'payment_status' => 'proforma'],
        ]);
        DB::table('sale_items')->insert([
            ['id' => 1, 'sale_id' => 1, 'total_cost' => 40], ['id' => 2, 'sale_id' => 2, 'total_cost' => 50],
            ['id' => 3, 'sale_id' => 3, 'total_cost' => 500], ['id' => 4, 'sale_id' => 4, 'total_cost' => 500],
        ]);
        DB::table('sale_returns')->insert(['id' => 1, 'business_id' => 53]);
        DB::table('sale_return_items')->insert(['sale_return_id' => 1, 'sale_item_id' => 1, 'quantity' => 1, 'unit_cost' => 10]);
        DB::table('expenses')->insert([
            ['business_id' => 53, 'branch_id' => 64, 'expense_date' => '2026-10-16', 'amount' => 5],
            ['business_id' => 53, 'branch_id' => 65, 'expense_date' => '2026-10-16', 'amount' => 3],
        ]);
        DB::table('stock_movements')->insert([
            'business_id' => 53, 'branch_id' => 64, 'type' => 'adjustment_reduce',
            'note' => 'Damaged stock', 'total_cost' => 7, 'created_at' => '2026-10-16 12:00:00',
        ]);
        $controller = app(\App\Http\Controllers\Tenant\ReportController::class);
        $method = new \ReflectionMethod($controller, 'getConsolidatedReportData');
        $data = $method->invoke($controller, new \Illuminate\Http\Request([
            'date_range' => 'custom', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31',
        ]));
        foreach ($data['branchMetrics'] as $branch) {
            $profit = app(ProfitReportService::class)->getProfitSummary([
                'branch_id' => $branch['id'], 'date_range' => 'custom', 'from_date' => '2026-10-01', 'to_date' => '2026-10-31',
            ]);
            $this->assertSame($profit['net_profit'], $branch['net_profit']);
            $this->assertSame($profit['revenue'], $branch['total_sales']);
            $this->assertSame($profit['cogs'], $branch['cogs']);
            $this->assertSame($profit['expenses'] + $profit['adjustment_losses'], $branch['expenses']);
            $this->assertSame($profit['net_profit_after_share'], $branch['net_profit_after_share']);
        }
        $this->assertSame(205.0, $data['grandSummary']['net_profit']);
        $this->assertSame(300.0, $data['grandSummary']['total_sales']);
        $this->assertSame(15.0, $data['grandSummary']['expenses']);
        $this->assertSame(51.25, $data['grandSummary']['profit_share_amount']);
        \Carbon\Carbon::setTestNow('2026-10-20 12:00:00');
        try {
            $view = $controller->profit(new \Illuminate\Http\Request(['branch_id' => 64]));
            $this->assertSame('this_month', $view->getData()['filters']['date_range']);
            $this->assertSame(58.0, $view->getData()['profitData']['net_profit']);
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }

}
