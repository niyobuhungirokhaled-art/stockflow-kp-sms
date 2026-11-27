<?php

namespace Tests\Feature;

use App\Exports\Tenant\SalesExport;
use App\Http\Controllers\Tenant\SaleController;
use App\Models\{Sale, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ProformaSalesIndexTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('BULK_IMAGE_TEST_SOCKET')) {
            config(['database.default' => 'proforma_test', 'database.connections.proforma_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_proforma_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('proforma_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('Requires SQLite or an isolated BULK_IMAGE_TEST_SOCKET database.');
        }
        Schema::disableForeignKeyConstraints();
        foreach (['sales', 'sale_items', 'sale_returns', 'sale_return_items', 'customers', 'branches', 'businesses', 'users', 'orders', 'payments'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
        Schema::create('sales', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('created_by'); $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('service_request_id')->nullable();
            $table->string('sale_no'); $table->date('sale_date');
            $table->string('sale_status')->nullable(); $table->string('payment_status')->nullable();
            foreach (['total', 'subtotal', 'tax', 'discount', 'additional_charges', 'paid_amount', 'due_amount'] as $column) {
                $table->decimal($column, 14, 2)->default(0);
            }
            $table->timestamps();
        });
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('sale_id');
            $table->unsignedBigInteger('product_id')->nullable(); $table->unsignedBigInteger('service_id')->nullable();
            foreach (['quantity', 'subtotal', 'profit_amount', 'total_cost'] as $column) { $table->decimal($column, 14, 2)->default(0); }
        });
        Schema::create('sale_returns', function (Blueprint $table) { $table->id(); $table->unsignedBigInteger('sale_id'); $table->decimal('return_value', 14, 2)->default(0); });
        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('sale_return_id'); $table->unsignedBigInteger('sale_item_id'); $table->decimal('quantity', 14, 2);
        });
        Schema::create('businesses', function (Blueprint $table) { $table->id(); $table->string('name'); });
        Schema::create('branches', function (Blueprint $table) { $table->id(); $table->unsignedBigInteger('business_id'); $table->string('status'); });
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id')->nullable(); $table->string('role'); $table->string('name');
        });
        Schema::create('customers', function (Blueprint $table) { $table->id(); $table->string('name'); });
        Schema::create('orders', function (Blueprint $table) { $table->id(); $table->unsignedBigInteger('sale_id'); $table->unsignedBigInteger('user_id')->nullable(); });
        Schema::create('payments', function (Blueprint $table) { $table->id(); $table->string('payable_type'); $table->unsignedBigInteger('payable_id'); });
        DB::table('businesses')->insert(['id' => 1, 'name' => 'Shop']);
        DB::table('branches')->insert(['id' => 66, 'business_id' => 1, 'status' => 'active']);
        DB::table('users')->insert(['id' => 7, 'business_id' => 1, 'branch_id' => 66, 'role' => 'business_owner', 'name' => 'Owner']);
        $this->actingAs(User::find(7));
        auth()->user()->business->setRelation('settings', null);
        foreach ([
            [1, 'completed', 'paid', 50500, 2],
            [2, 'proforma', 'proforma', 85500, 3],
            [3, null, 'proforma', 10000, 1],
            [4, 'proforma', 'due', 20000, 1],
            [5, null, null, 1000, 1],
        ] as [$id, $status, $payment, $total, $quantity]) {
            DB::table('sales')->insert([
                'id' => $id, 'business_id' => 1, 'branch_id' => 66, 'created_by' => 7,
                'sale_no' => 'TEST-' . $id, 'sale_date' => now()->toDateString(),
                'sale_status' => $status, 'payment_status' => $payment, 'total' => $total,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('sale_items')->insert(['sale_id' => $id, 'quantity' => $quantity, 'profit_amount' => 1000]);
        }
    }

    private function index(array $filters = [], string $controller = SaleController::class): array
    {
        return app($controller)->index(Request::create('/tenant/sales', 'GET', $filters))->getData();
    }

    public function test_creator_filter_limits_rows_and_totals_and_preserves_pagination_filters(): void
    {
        DB::table('users')->insert(['id' => 8, 'business_id' => 1, 'branch_id' => 66, 'role' => 'seller', 'name' => 'Amina']);
        DB::table('sales')->where('id', 1)->update(['created_by' => 8, 'sale_date' => '2026-11-01']);
        $data = $this->index(['created_by' => 8, 'date_range' => 'custom', 'start_date' => '2026-11-01']);
        $this->assertSame([1], $data['sales']->pluck('id')->all());
        $this->assertEquals(50500, $data['totalSalesAmount']);
        $this->assertSame('Amina', $data['selectedSeller']->name);
        $this->assertStringContainsString('created_by=8', $data['sales']->url(2));
        $this->assertStringContainsString('start_date=2026-11-01', $data['sales']->url(2));
        $this->assertCount(0, $this->index(['created_by' => 8, 'date_range' => 'custom', 'end_date' => '2026-10-31'])['sales']);
    }

    public function test_creator_filter_does_not_allow_seller_to_view_another_sellers_sales(): void
    {
        DB::table('users')->insert(['id' => 8, 'business_id' => 1, 'branch_id' => 66, 'role' => 'seller', 'name' => 'Amina']);
        DB::table('sales')->where('id', 1)->update(['created_by' => 8]);
        DB::table('users')->where('id', 7)->update(['role' => 'seller']);
        $this->actingAs(User::find(7));
        $data = $this->index(['created_by' => 8]);
        $this->assertCount(0, $data['sales']);
        $this->assertEquals(0, $data['totalSalesAmount']);
    }

    public function test_creator_filter_rejects_users_from_another_business(): void
    {
        DB::table('users')->insert(['id' => 9, 'business_id' => 2, 'branch_id' => 66, 'role' => 'seller', 'name' => 'Other tenant']);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->index(['created_by' => 9]);
    }

    public function test_default_sales_rows_and_totals_exclude_both_proforma_markers(): void
    {
        $data = $this->index();
        $this->assertEqualsCanonicalizing([1, 5], $data['sales']->pluck('id')->all());
        $this->assertEquals(51500, $data['totalSalesAmount']);
        $this->assertEquals(51500, $data['netSalesAmount']);
        $this->assertEquals(3, $data['totalQuantitySold']);
        $this->assertFalse($data['isProformaList']);
    }

    public function test_proforma_tab_is_separate_and_legacy_link_still_works(): void
    {
        $data = $this->index(['document_type' => 'proforma']);
        $this->assertTrue($data['isProformaList']);
        $this->assertEqualsCanonicalizing([2, 3, 4], $data['sales']->pluck('id')->all());
        $legacy = $this->index(['payment_status' => 'proforma']);
        $this->assertTrue($legacy['isProformaList']);
        $this->assertEqualsCanonicalizing([2, 3], $legacy['sales']->pluck('id')->all());
    }

    public function test_loan_filter_does_not_treat_proforma_due_as_a_loan(): void
    {
        $data = $this->index(['payment_status' => 'loan']);
        $this->assertCount(0, $data['sales']);
        $this->assertEquals(0, $data['totalSalesAmount']);
    }

    public function test_collected_and_due_totals_include_partial_payments_across_all_pages(): void
    {
        Sale::whereKey(1)->update(['paid_amount' => 50500]);
        Sale::whereKey(5)->update(['payment_status' => 'due', 'due_amount' => 1000]);
        for ($id = 10; $id < 26; $id++) {
            Sale::create([
                'business_id' => 1, 'branch_id' => 66, 'created_by' => 7,
                'sale_no' => 'PARTIAL-'.$id, 'sale_date' => now()->toDateString(),
                'sale_status' => 'completed', 'payment_status' => 'partial',
                'total' => 10000, 'paid_amount' => 4000, 'due_amount' => 6000,
            ]);
        }

        $all = $this->index();
        $this->assertCount(15, $all['sales']);
        $this->assertEquals(114500, $all['totalPaidAmount']);
        $this->assertEquals(97000, $all['totalDueAmount']);

        $loans = $this->index(['payment_status' => 'loan']);
        $this->assertEquals(17, $loans['sales']->total());
        $this->assertEquals(64000, $loans['totalPaidAmount']);
        $this->assertEquals(97000, $loans['totalDueAmount']);

        $due = $this->index(['payment_status' => 'due']);
        $this->assertEquals([5], $due['sales']->pluck('id')->all());
        $this->assertEquals(0, $due['totalPaidAmount']);
        $this->assertEquals(1000, $due['totalDueAmount']);
    }

    public function test_converted_document_moves_from_proforma_to_sales(): void
    {
        Sale::whereKey(2)->update(['sale_status' => 'completed', 'payment_status' => 'paid']);
        $this->assertContains(2, $this->index()['sales']->pluck('id')->all());
        $this->assertNotContains(2, $this->index(['document_type' => 'proforma'])['sales']->pluck('id')->all());
    }

    public function test_seller_list_applies_the_same_separation(): void
    {
        DB::table('users')->where('id', 7)->update(['role' => 'seller']);
        $this->actingAs(User::find(7));
        $data = $this->index([], SaleController::class);
        $this->assertEqualsCanonicalizing([1, 5], $data['sales']->pluck('id')->all());
        $this->assertEquals(51500, $data['totalSalesAmount']);
        $quotes = $this->index(['document_type' => 'proforma'], SaleController::class);
        $this->assertEqualsCanonicalizing([2, 3, 4], $quotes['sales']->pluck('id')->all());
    }

    public function test_excel_sales_export_excludes_quotes(): void
    {
        Excel::fake();
        app(SaleController::class)->index(Request::create('/tenant/sales', 'GET', ['export' => 'excel']));
        Excel::assertDownloaded('sales_records_' . now()->format('Ymd_His') . '.xlsx', function (SalesExport $export) {
            $this->assertEqualsCanonicalizing([1, 5], $export->query()->pluck('id')->all());
            return true;
        });
    }
    public function test_pdf_sales_export_excludes_quotes_and_uses_real_sales_totals(): void
    {
        $pdf = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $pdf->shouldReceive('setPaper')->with('a4', 'landscape')->once()->andReturnSelf();
        $response = new \Illuminate\Http\Response('pdf-download');
        $pdf->shouldReceive('stream')->once()->andReturn($response);
        \Barryvdh\DomPDF\Facade\Pdf::shouldReceive('loadView')->once()->with(
            'tenant.reports.exports.sales_pdf',
            \Mockery::on(function ($data) {
                $this->assertEqualsCanonicalizing([1, 5], $data['sales']->pluck('id')->all());
                $this->assertEquals(51500, $data['summary']['gross_sales']);
                return true;
            })
        )->andReturn($pdf);
        $this->assertSame($response, app(SaleController::class)->index(Request::create('/tenant/sales', 'GET', ['export' => 'pdf'])));
    }

    public function test_quotation_tab_cannot_export_quotes_as_a_sales_report(): void
    {
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(SaleController::class)->index(Request::create('/tenant/sales', 'GET', ['document_type' => 'proforma', 'export' => 'excel']));
    }

    public function test_returned_sales_includes_partial_and_legacy_returns_and_respects_scope(): void
    {
        DB::table('sales')->where('id', 5)->update(['payment_status' => 'returned']);
        $row = (array) DB::table('sales')->where('id', 1)->first();
        DB::table('sales')->insert(array_merge($row, ['id' => 6, 'sale_no' => 'OTHER-BRANCH', 'branch_id' => 67]));
        DB::table('sales')->insert(array_merge($row, ['id' => 7, 'sale_no' => 'OTHER-BUSINESS', 'business_id' => 2]));
        DB::table('sales')->insert(array_merge($row, ['id' => 8, 'sale_no' => 'OTHER-SELLER', 'created_by' => 8]));
        foreach ([1, 2, 6, 7, 8] as $saleId) {
            DB::table('sale_returns')->insert(['sale_id' => $saleId]);
        }
        $data = $this->index(['return_status' => 'returned', 'branch_id' => 66]);
        $this->assertTrue($data['isReturnedList']);
        $this->assertEqualsCanonicalizing([1, 5, 8], $data['sales']->pluck('id')->all());
        $paid = $this->index(['return_status' => 'returned', 'branch_id' => 66, 'payment_status' => 'paid']);
        $this->assertEqualsCanonicalizing([1, 8], $paid['sales']->pluck('id')->all());
        $quotes = $this->index(['document_type' => 'proforma', 'return_status' => 'returned']);
        $this->assertFalse($quotes['isReturnedList']);
        $this->assertEqualsCanonicalizing([2, 3, 4], $quotes['sales']->pluck('id')->all());

        Excel::fake();
        app(SaleController::class)->index(Request::create('/tenant/sales', 'GET', ['return_status' => 'returned', 'branch_id' => 66, 'export' => 'excel']));
        Excel::assertDownloaded('sales_records_' . now()->format('Ymd_His') . '.xlsx', function (SalesExport $export) {
            $this->assertEqualsCanonicalizing([1, 5, 8], $export->query()->pluck('id')->all());
            return true;
        });

        DB::table('users')->where('id', 7)->update(['role' => 'seller']);
        $this->actingAs(User::find(7));
        $seller = $this->index(['return_status' => 'returned', 'branch_id' => 67]);
        $this->assertEqualsCanonicalizing([1, 5], $seller['sales']->pluck('id')->all());
    }

    public function test_returned_menu_is_active_and_other_document_tabs_clear_its_filter(): void
    {
        $request = Request::create('/tenant/sales', 'GET', ['return_status' => 'returned', 'branch_id' => 66, 'page' => 3]);
        $this->app->instance('request', $request);
        $html = view('tenant.sales.partials.document-tabs', ['salesListRoute' => 'tenant.sales.index', 'isProformaList' => false])->render();
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        $this->assertStringContainsString('return_status=returned', $html);
        $this->assertStringNotContainsString('page=3', $html);
        $this->assertMatchesRegularExpression('/document_type=sales[^\"]*" class="btn btn-outline-primary/', $html);
        $this->assertMatchesRegularExpression('/return_status=returned[^\"]*" class="btn btn-primary/', $html);
    }

    public function test_sales_records_include_remaining_partial_sales_and_exclude_full_returns(): void
    {
        // Partial returns can retain their paid status; legacy full returns may have no return record.
        DB::table('sale_returns')->insert(['sale_id' => 1]);
        DB::table('sales')->where('id', 5)->update(['payment_status' => 'returned']);
        $row = (array) DB::table('sales')->where('id', 1)->first();
        DB::table('sales')->insert(array_merge($row, ['id' => 6, 'sale_no' => 'NO-RETURNS', 'total' => 100]));
        DB::table('sale_items')->insert(['sale_id' => 6, 'quantity' => 1]);
        foreach ([[], ['document_type' => 'sales']] as $filters) {
            $data = $this->index($filters);
            $this->assertEqualsCanonicalizing([1, 6], $data['sales']->pluck('id')->all());
            $this->assertEquals(50600, $data['totalSalesAmount']);
            $this->assertEquals(3, $data['totalQuantitySold']);
        }
        $returned = $this->index(['return_status' => 'returned']);
        $this->assertEqualsCanonicalizing([1, 5], $returned['sales']->pluck('id')->all());
        $quotes = $this->index(['document_type' => 'proforma']);
        $this->assertEqualsCanonicalizing([2, 3, 4], $quotes['sales']->pluck('id')->all());
        Excel::fake();
        app(SaleController::class)->index(Request::create('/tenant/sales', 'GET', ['document_type' => 'sales', 'export' => 'excel']));
        Excel::assertDownloaded('sales_records_' . now()->format('Ymd_His') . '.xlsx', function (SalesExport $export) {
            $this->assertEqualsCanonicalizing([1, 6], $export->query()->pluck('id')->all());
            return true;
        });
    }

    public function test_returned_date_groups_count_all_sales_and_sum_multiple_returns_without_duplicates(): void
    {
        DB::table('sales')->where('id', 1)->update(['sale_date' => '2026-11-10']);
        DB::table('sales')->where('id', 5)->update(['sale_date' => '2026-11-09', 'payment_status' => 'returned']);
        DB::table('sale_returns')->insert([
            ['sale_id' => 1, 'return_value' => 10.25], ['sale_id' => 1, 'return_value' => 20.50],
            ['sale_id' => 2, 'return_value' => 999],
        ]);
        $row = (array) DB::table('sales')->where('id', 1)->first();
        for ($id = 6; $id <= 22; $id++) {
            DB::table('sales')->insert(array_replace($row, ['id' => $id, 'sale_no' => 'RET-'.$id]));
            DB::table('sale_returns')->insert(['sale_id' => $id, 'return_value' => 1]);
        }
        DB::table('sales')->insert(array_replace($row, ['id' => 23, 'business_id' => 2]));
        DB::table('sale_returns')->insert(['sale_id' => 23, 'return_value' => 999]);
        $data = $this->index(['return_status' => 'returned', 'branch_id' => 66]);
        $groups = $data['returnedDateGroups'];
        $this->assertSame(2, $groups->total());
        $this->assertSame('2026-11-10', $groups->first()->sale_day);
        $this->assertEquals(18, $groups->first()->sales_count);
        $this->assertEquals(47.75, $groups->first()->returned_value);
        $this->assertEquals(0, $groups->last()->returned_value);
        $day = $this->index(['return_status' => 'returned', 'branch_id' => 66, 'return_date' => '2026-11-10']);
        $this->assertSame(18, $day['sales']->total());
        $this->assertCount(15, $day['sales']);
        $this->assertNull($day['returnedDateGroups']);
        $this->assertEquals(18 * 50500, $day['totalSalesAmount']);
        $this->assertStringContainsString('return_date=2026-11-10', $day['sales']->url(2));
        $this->assertNotContains(5, $day['sales']->pluck('id')->all());
    }

    public function test_returned_day_links_preserve_date_branch_and_seller_filters(): void
    {
        auth()->user()->business->setRelation('settings', null);
        DB::table('sales')->where('id', 1)->update(['sale_date' => '2026-11-10']);
        DB::table('sale_returns')->insert(['sale_id' => 1, 'return_value' => 12.50]);
        $filters = ['return_status' => 'returned', 'branch_id' => 66, 'created_by' => 7,
            'date_range' => 'custom', 'start_date' => '2026-11-10', 'end_date' => '2026-11-10'];
        $request = Request::create('/tenant/sales', 'GET', $filters);
        $this->app->instance('request', $request);
        $data = $this->index($filters);
        $html = view('tenant.sales.partials.returned-dates', $data)->render();
        $this->assertStringContainsString('10 Nov 2026', $html);
        $this->assertStringContainsString('12.50', $html);
        foreach (['return_date=2026-11-10', 'branch_id=66', 'created_by=7', 'start_date=2026-11-10', 'end_date=2026-11-10'] as $filter) {
            $this->assertStringContainsString($filter, $html);
        }
        $outOfRange = $this->index(array_merge($filters, ['return_date' => '2026-11-09']));
        $this->assertSame(0, $outOfRange['sales']->total());
        Excel::fake();
        app(SaleController::class)->index(Request::create('/tenant/sales', 'GET', array_merge($filters, ['return_date' => '2026-11-10', 'export' => 'excel'])));
        Excel::assertDownloaded('sales_records_'.now()->format('Ymd_His').'.xlsx', fn (SalesExport $export) => $export->query()->pluck('id')->all() === [1]);
    }

    public function test_daily_paid_groups_filtered_sales_by_sale_date(): void
    {
        DB::table('sales')->where('id', 1)->update(['sale_date' => '2026-11-10', 'paid_amount' => 100]);
        DB::table('sales')->where('id', 5)->update(['sale_date' => '2026-11-10', 'paid_amount' => 25]);
        DB::table('sales')->where('id', 2)->update(['sale_date' => '2026-11-10', 'paid_amount' => 999]);
        $data = $this->index(['view' => 'daily_paid', 'branch_id' => 66, 'date_range' => 'custom',
            'start_date' => '2026-11-10', 'end_date' => '2026-11-10']);
        $this->assertCount(1, $data['dailyPaid']);
        $this->assertSame('2026-11-10', $data['dailyPaid']['2026-11']->first()->sale_day);
        $this->assertEquals(125, $data['dailyPaid']['2026-11']->first()->paid_total);
    }

    public function test_partial_return_remains_in_daily_paid_and_excludes_returned_quantity(): void
    {
        DB::table('sales')->where('id', 1)->update(['sale_date' => '2026-11-10', 'total' => 100, 'paid_amount' => 100]);
        $itemId = DB::table('sale_items')->where('sale_id', 1)->value('id');
        $returnId = DB::table('sale_returns')->insertGetId(['sale_id' => 1, 'return_value' => 50]);
        DB::table('sale_return_items')->insert(['sale_return_id' => $returnId, 'sale_item_id' => $itemId, 'quantity' => 1]);
        $filters = ['date_range' => 'custom', 'start_date' => '2026-11-10', 'end_date' => '2026-11-10'];
        $sales = $this->index($filters);
        $this->assertEquals(100, $sales['totalSalesAmount']);
        $this->assertEquals(1, $sales['totalQuantitySold']);
        $days = $this->index($filters + ['view' => 'daily_paid'])['dailyPaid'];
        $this->assertEquals(100, $days['2026-11']->first()->paid_total);
    }

    public function test_outstanding_scope_excludes_proformas_and_returned_sales(): void
    {
        DB::table('sales')->where('id', 1)->update(['payment_status' => 'partial', 'due_amount' => 50]);
        DB::table('sales')->where('id', 2)->update(['due_amount' => 900]);
        DB::table('sales')->where('id', 5)->update(['payment_status' => 'returned', 'due_amount' => 800]);
        $this->assertEquals(50, Sale::outstanding()->where('business_id', 1)->where('branch_id', 66)->sum('due_amount'));
    }

    public function test_dashboard_sales_scope_keeps_partial_returns_and_excludes_fully_returned(): void
    {
        DB::table('sales')->where('id', 1)->update(['due_amount' => 50]);
        DB::table('sales')->where('id', 5)->update(['payment_status' => 'returned', 'due_amount' => 20]);
        DB::table('sale_returns')->insert(['sale_id' => 1, 'return_value' => 10]);
        $this->assertSame(1, Sale::withoutProforma()->withoutFullyReturned()->where('business_id', 1)->count());
        $this->assertEquals(50, Sale::outstanding()->withoutFullyReturned()->where('business_id', 1)->sum('due_amount'));
    }

    public function test_daily_paid_shows_all_days_grouped_by_month(): void
    {
        DB::table('sales')->whereIn('id', [1, 5])->delete();
        for ($day = 1; $day <= 20; $day++) {
            DB::table('sales')->insert([
                'business_id' => 1, 'branch_id' => 66, 'created_by' => 7,
                'sale_no' => 'DAILY-'.$day, 'sale_date' => sprintf('2026-11-%02d', $day),
                'sale_status' => 'completed', 'payment_status' => 'paid', 'paid_amount' => 10,
            ]);
        }
        DB::table('sales')->insert([
            'business_id' => 1, 'branch_id' => 66, 'created_by' => 7,
            'sale_no' => 'OCTOBER', 'sale_date' => '2026-10-31',
            'sale_status' => 'completed', 'payment_status' => 'paid', 'paid_amount' => 50,
        ]);
        $groups = $this->index(['view' => 'daily_paid'])['dailyPaid'];
        $this->assertSame(['2026-11', '2026-10'], $groups->keys()->all());
        $this->assertCount(20, $groups['2026-11']);
        $this->assertEquals(200, $groups['2026-11']->sum('paid_total'));
        $this->assertEquals(50, $groups['2026-10']->sum('paid_total'));
        $template = file_get_contents(resource_path('views/tenant/sales/daily-paid.blade.php'));
        $template = str_replace(["@extends('layouts.business')", "@section('title', __('daily_paid.title'))", "@section('content')", '@endsection'], '', $template);
        $html = \Illuminate\Support\Facades\Blade::render($template, ['dailyPaid' => $groups]);
        $this->assertStringContainsString(__('daily_paid.total_paid'), $html);
        $this->assertStringContainsString('250.00', $html);
    }

    public function test_daily_paid_day_links_open_sales_for_that_date_with_existing_filters(): void
    {
        DB::table('sales')->where('id', 1)->update(['sale_date' => '2026-11-10', 'paid_amount' => 100]);
        $filters = ['view' => 'daily_paid', 'branch_id' => 66, 'created_by' => 7,
            'date_range' => 'custom', 'start_date' => '2026-11-01', 'end_date' => '2026-11-30'];
        $this->app->instance('request', Request::create('/tenant/sales', 'GET', $filters));
        $template = file_get_contents(resource_path('views/tenant/sales/daily-paid.blade.php'));
        $template = str_replace(["@extends('layouts.business')", "@section('title', __('daily_paid.title'))", "@section('content')", '@endsection'], '', $template);
        $html = \Illuminate\Support\Facades\Blade::render($template, $this->index($filters));
        $this->assertStringContainsString('branch_id=66', $html);
        $this->assertStringContainsString('created_by=7', $html);
        $this->assertStringContainsString('start_date=2026-11-10', $html);
        $this->assertStringContainsString('end_date=2026-11-10', $html);
        $this->assertStringContainsString('calendar-link', $html);
    }

    public function test_invalid_returned_day_is_rejected(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->index(['return_status' => 'returned', 'return_date' => '2026-99-01']);
    }

    public function test_excel_header_uses_business_branch_and_selected_custom_dates(): void
    {
        Schema::table('branches', fn (Blueprint $table) => $table->string('name')->nullable());
        DB::table('branches')->where('id', 66)->update(['name' => 'Main Branch']);
        Excel::fake();
        app(SaleController::class)->index(Request::create('/tenant/sales', 'GET', [
            'export' => 'excel', 'branch_id' => 66, 'date_range' => 'custom',
            'start_date' => '2026-11-10', 'end_date' => '2026-11-10', 'has_tax' => '',
        ]));
        Excel::assertDownloaded('sales_records_'.now()->format('Ymd_His').'.xlsx', function (SalesExport $export) {
            $workbook = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
            $sheet = $workbook->getActiveSheet();
            $sheet->fromArray($export->headings());
            $export->styles($sheet);
            $this->assertSame('Shop', $sheet->getCell('A1')->getValue());
            $this->assertSame('Period: 10 Nov 2026 to 10 Nov 2026', $sheet->getCell('A3')->getValue());
            $this->assertSame('Branch: Main Branch', $sheet->getCell('A4')->getValue());
            $this->assertStringContainsString('Currency: TZS', $sheet->getCell('E4')->getValue());
            $this->assertStringNotContainsString('Tax:', $sheet->getCell('A8')->getValue());
            $workbook->disconnectWorksheets();

            return true;
        });
    }
}
