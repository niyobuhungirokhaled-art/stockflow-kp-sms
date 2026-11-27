<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ServiceModuleReportController;
use App\Models\User;
use App\Services\Tenant\Reports\ServiceModuleReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class ServiceModuleReportsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('SERVICE_REPORT_TEST_SOCKET')) {
            config(['database.default' => 'service_reports_test', 'database.connections.service_reports_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_service_reports_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('service_reports_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('Requires SQLite or an isolated SERVICE_REPORT_TEST_SOCKET database.');
        }
        $tables = [
            'users' => ['business_id', 'branch_id', 'name', 'role'],
            'branches' => ['business_id', 'name'],
            'customers' => ['business_id', 'name'],
            'service_categories' => ['business_id', 'name', 'description', 'status'],
            'services' => ['business_id', 'branch_id', 'service_category_id', 'name', 'cost', 'status'],
            'service_images' => ['service_id', 'image_path', 'is_primary'],
            'service_requests' => ['business_id', 'branch_id', 'service_id', 'customer_id', 'request_number', 'status', 'priority', 'requested_date', 'target_date'],
            'service_records' => ['business_id', 'branch_id', 'service_id', 'technician_id', 'record_no', 'status', 'started_at', 'completed_at', 'actual_duration', 'verified_at'],
            'sales' => ['business_id', 'branch_id', 'service_request_id', 'sale_no', 'sale_date', 'sale_status', 'payment_status', 'total', 'paid_amount'],
            'sale_items' => ['sale_id', 'service_id', 'quantity', 'price', 'subtotal', 'total_cost', 'profit_amount'],
            'service_staff_commissions' => ['business_id', 'branch_id', 'sale_id', 'sale_item_id', 'service_id', 'staff_id', 'service_amount', 'commission_type', 'commission_rate', 'commission_amount', 'payout_status', 'paid_at'],
            'branch_tools' => ['business_id', 'branch_id', 'name', 'code', 'type', 'unit', 'condition', 'stock_quantity', 'cost_price'],
            'branch_tool_stock_movements' => ['business_id', 'branch_id', 'branch_tool_id', 'type', 'source', 'quantity', 'before_quantity', 'after_quantity', 'note'],
            'branch_tool_transfers' => ['business_id', 'branch_tool_id', 'from_branch_id', 'to_branch_id', 'quantity', 'status'],
        ];
        foreach ($tables as $name => $columns) {
            Schema::dropIfExists($name);
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                foreach ($columns as $column) {
                    if ($column === 'business_id' || str_ends_with($column, '_id')) {
                        $table->unsignedBigInteger($column)->nullable();
                    } elseif (in_array($column, ['cost', 'total', 'paid_amount', 'quantity', 'price', 'subtotal', 'total_cost', 'profit_amount', 'service_amount', 'commission_rate', 'commission_amount', 'stock_quantity', 'cost_price', 'before_quantity', 'after_quantity', 'actual_duration'])) {
                        $table->decimal($column, 14, 2)->default(0);
                    } else {
                        $table->string($column)->nullable();
                    }
                }
                $table->timestamps();
            });
        }
        foreach ([1, 2] as $id) {
            $common = ['id' => $id, 'business_id' => $id, 'created_at' => '2026-10-01 10:00:00'];
            DB::table('branches')->insert($common + ['name' => 'Branch '.$id]);
            DB::table('users')->insert($common + ['name' => 'Owner '.$id, 'role' => 'business_owner']);
            DB::table('customers')->insert($common + ['name' => 'Customer '.$id]);
            DB::table('service_categories')->insert($common + ['name' => 'Category '.$id, 'status' => '1']);
            DB::table('services')->insert($common + ['branch_id' => $id, 'service_category_id' => $id, 'name' => 'Service '.$id, 'cost' => 100, 'status' => '1']);
            DB::table('service_images')->insert(['id' => $id, 'service_id' => $id, 'image_path' => 'image.png', 'is_primary' => '1', 'created_at' => $common['created_at']]);
            DB::table('service_requests')->insert($common + ['branch_id' => $id, 'service_id' => $id, 'customer_id' => $id, 'request_number' => 'REQ-'.$id, 'status' => 'completed', 'priority' => 'high', 'requested_date' => '2026-10-02']);
            DB::table('service_records')->insert($common + ['branch_id' => $id, 'service_id' => $id, 'technician_id' => $id, 'record_no' => 'WORK-'.$id, 'status' => 'completed', 'started_at' => '2026-10-03', 'actual_duration' => 30]);
            DB::table('sales')->insert($common + ['branch_id' => $id, 'service_request_id' => $id, 'sale_no' => 'SALE-'.$id, 'sale_date' => '2026-10-04', 'total' => 100, 'paid_amount' => 60]);
            DB::table('sale_items')->insert(['id' => $id, 'sale_id' => $id, 'service_id' => $id, 'quantity' => 1, 'subtotal' => 100, 'total_cost' => 20, 'profit_amount' => 80]);
            DB::table('service_staff_commissions')->insert($common + ['branch_id' => $id, 'sale_id' => $id, 'sale_item_id' => $id, 'service_id' => $id, 'staff_id' => $id, 'service_amount' => 100, 'commission_amount' => 10, 'payout_status' => 'unpaid']);
            DB::table('branch_tools')->insert($common + ['branch_id' => $id, 'name' => 'Tool '.$id]);
            DB::table('branch_tool_stock_movements')->insert($common + ['branch_id' => $id, 'branch_tool_id' => $id, 'quantity' => 2]);
            DB::table('branch_tool_transfers')->insert($common + ['branch_tool_id' => $id, 'from_branch_id' => $id, 'to_branch_id' => $id, 'quantity' => 1, 'status' => 'pending']);
        }
        DB::table('branches')->insert(['id' => 3, 'business_id' => 1, 'name' => 'Other branch']);
        $this->actingAs(User::find(1));
    }

    private function report(array $filters = [])
    {
        $request = Request::create('/tenant/reports/service-module', 'GET', $filters);
        $request->setUserResolver(fn () => auth()->user());
        $request->setLaravelSession(app('session.store'));
        return app(ServiceModuleReportController::class)->index($request, app(ServiceModuleReportService::class));
    }

    public function test_every_report_scopes_tenant_and_has_correct_columns(): void
    {
        foreach (ServiceModuleReportService::TYPES as $type) {
            $data = $this->report(['report' => $type])->getData();
            $this->assertSame(1, $data['count'], $type);
            $this->assertSame($data['columns'], array_keys((array) $data['rows']->first()), $type);
            $this->assertTrue($data['available']);
        }
    }

    public function test_request_financial_totals_do_not_duplicate_rows_and_exclude_proforma(): void
    {
        DB::table('sales')->insert(['id' => 3, 'business_id' => 1, 'branch_id' => 1, 'service_request_id' => 1, 'sale_no' => 'PRO', 'sale_date' => '2026-10-04', 'sale_status' => 'proforma', 'total' => 900]);
        $data = $this->report()->getData();
        $this->assertSame(1, $data['count']);
        $this->assertEquals(['sales_amount' => 100, 'paid_amount' => 60, 'due_amount' => 40], $data['totals']);
    }

    public function test_proforma_sales_and_commissions_are_excluded(): void
    {
        foreach (['sale_status', 'payment_status'] as $marker) {
            DB::table('sales')->where('id', 1)->update(['sale_status' => null, 'payment_status' => null, $marker => 'proforma']);
            foreach (['sales', 'commissions'] as $type) {
                $this->assertSame(0, $this->report(['report' => $type])->getData()['count']);
            }
        }
    }

    public function test_branch_and_date_filters_and_inactive_status(): void
    {
        $this->assertSame(0, $this->report(['branch_id' => 3])->getData()['count']);
        $this->assertSame(0, $this->report(['start_date' => '2026-10-03'])->getData()['count']);
        $this->assertSame(1, $this->report(['start_date' => '2026-10-02', 'end_date' => '2026-10-02'])->getData()['count']);
        DB::table('services')->where('id', 1)->update(['status' => '0']);
        $this->assertSame(1, $this->report(['report' => 'services', 'status' => '0'])->getData()['count']);
    }

    public function test_shared_catalog_is_visible_in_branch_but_other_branch_catalog_is_not(): void
    {
        DB::table('services')->where('id', 1)->update(['branch_id' => null]);
        foreach (['services', 'images', 'categories'] as $type) {
            $this->assertSame(1, $this->report(['report' => $type, 'branch_id' => 3])->getData()['count']);
        }
    }

    public function test_employee_cannot_widen_assigned_branch(): void
    {
        $user = User::find(1);
        $user->role = 'staff';
        $user->branch_id = 1;
        $user->setRelation('permissions', collect([(object) ['name' => 'view_reports']]));
        $this->actingAs($user);
        $data = $this->report(['branch_id' => 3])->getData();
        $this->assertEquals(1, $data['filters']['branch_id']);
        $this->assertSame(1, $data['count']);
        $this->assertSame([1], $data['branches']->pluck('id')->all());
    }

    public function test_csv_is_filtered_and_escapes_formulas(): void
    {
        DB::table('services')->where('id', 1)->update(['name' => '=1+1']);
        $response = $this->report(['report' => 'services', 'export' => 'csv']);
        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringNotContainsString('Service 2', $csv);
    }

    public function test_pdf_export_renders(): void
    {
        $response = $this->report(['report' => 'requests', 'export' => 'pdf']);
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_commissions_missing_table_is_explained(): void
    {
        Schema::drop('service_staff_commissions');
        $data = $this->report(['report' => 'commissions'])->getData();
        $this->assertFalse($data['available']);
        $this->assertNull($data['rows']);
    }

    public function test_foreign_branch_and_invalid_date_ranges_are_rejected(): void
    {
        foreach ([['branch_id' => 2], ['start_date' => '2026-10-10', 'end_date' => '2026-10-01'], ['report' => 'unknown']] as $filters) {
            try {
                $this->report($filters);
                $this->fail('Invalid filters were accepted.');
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }

    public function test_commission_totals_and_sales_use_sale_date_instead_of_creation_date(): void
    {
        foreach (['sales', 'commissions'] as $type) {
            $data = $this->report(['report' => $type, 'start_date' => '2026-10-04', 'end_date' => '2026-10-04'])->getData();
            $this->assertSame(1, $data['count']);
        }
        $this->assertEquals(10, $data['totals']['commission_amount']);
        $this->assertEquals(100, $data['totals']['service_amount']);
    }

    public function test_reports_require_permission(): void
    {
        $user = User::find(1);
        $user->role = 'staff';
        $user->setRelation('permissions', collect());
        $this->actingAs($user);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->report();
    }
}
