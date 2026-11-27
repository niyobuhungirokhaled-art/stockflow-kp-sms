<?php

namespace Tests\Feature;

use App\Models\EmployeeSalary;
use App\Models\PayrollItemComponent;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Tenant\Hr\PayrollCalculationService;
use App\Services\Tenant\Hr\PayrollWorkflowService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PayrollCalculationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse("2026-11-24 12:00:00"));
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        DB::table('businesses')->insert(['id' => 1, 'name' => 'Business']);

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->unique(['id', 'business_id']);
        });
        DB::table('branches')->insert(['id' => 10, 'business_id' => 1, 'name' => 'Main Branch']);

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('password')->default('password');
            $table->string('phone')->nullable();
            $table->string('job_title')->nullable();
            $table->string('role');
            $table->string('status')->default('active');
            $table->timestamps();
        });
        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => null, 'name' => 'Owner', 'email' => 'owner@test', 'role' => 'business_owner', 'status' => 'active'],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 10, 'name' => 'MAURIDI NKNGE', 'email' => 'staff@test', 'role' => 'manager', 'status' => 'active'],
        ]);

        (require database_path('migrations/2026_11_10_110000_create_employee_salaries_table.php'))->up();
        (require database_path('migrations/2026_11_10_110200_create_salary_types_and_items_tables.php'))->up();
        (require database_path('migrations/2026_11_10_110300_create_payroll_run_management_tables.php'))->up();
        (require database_path('migrations/2026_11_22_200000_add_planned_payment_to_payroll_items.php'))->up();
        (require database_path('migrations/2026_11_11_084500_add_employment_dates_to_users_and_proration_to_salaries.php'))->up();
    }

    public function test_draft_preview_shows_pay_without_saving_or_changing_the_run(): void
    {
        $actor = User::findOrFail(1);
        EmployeeSalary::create([
            'business_id' => 1, 'user_id' => 2, 'basic_salary' => '30000.00',
            'house_allowance' => '5000.00', 'transport_allowance' => '1000.00',
            'other_allowance' => '0.00', 'payment_frequency' => 'monthly',
            'effective_from' => '2026-01-01', 'status' => 'active', 'created_by' => 1,
        ]);
        $period = PayrollPeriod::create([
            'business_id' => 1, 'year' => 2026, 'month' => 10,
            'start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1, 'payroll_period_id' => $period->id, 'branch_id' => 10,
            'run_number' => 'PR-202610-0001', 'status' => PayrollRun::DRAFT, 'created_by' => 1,
        ]);
        $original = $run->fresh()->getAttributes();
        $preview = app(PayrollCalculationService::class)->preview($actor, $run);

        $this->assertSame(PayrollRun::DRAFT, $preview->status);
        $this->assertSame(1, $preview->employee_count);
        $this->assertSame('36000.00', $preview->total_net);
        $this->assertSame('MAURIDI NKNGE', $preview->items->first()->employee->name);
        $this->assertSame('Main Branch', $preview->items->first()->branch->name);
        $this->assertFalse($preview->items->first()->exists);
        $this->assertSame([], $preview->currentCalculationErrors());
        $this->assertSame($original, $run->fresh()->getAttributes());
        $this->assertDatabaseCount('payroll_items', 0);
        $this->assertDatabaseCount('payroll_item_components', 0);

        $viewDirectory = sys_get_temp_dir().'/stockflow-payroll-preview-'.uniqid();
        mkdir($viewDirectory.'/layouts', 0700, true);
        file_put_contents($viewDirectory.'/layouts/business.blade.php', "@yield('content')");
        $this->app['view']->getFinder()->prependLocation($viewDirectory);
        $preview->setRelation('branch', $preview->items->first()->branch);
        $preview->setRelation('expenseAccount', null);
        $preview->setRelation('approvals', new \Illuminate\Database\Eloquent\Collection);
        try {
            $html = view('tenant.hr.payroll.show', [
                'run' => $preview, 'branches' => collect(), 'expenseAccounts' => collect(),
                'accountingEntries' => collect(), 'calculationErrors' => [],
                'canCalculate' => true, 'canApprove' => true, 'canPay' => true,
                'canViewPayslips' => true, 'canDelete' => true, 'isOwner' => true,
                'errors' => new \Illuminate\Support\ViewErrorBag,
            ])->render();
            $this->assertStringContainsString('MAURIDI NKNGE', $html);
            $this->assertStringContainsString('36,000.00', $html);
            $this->assertStringContainsString(__('hr.payroll_draft_preview_note'), $html);
            $this->assertStringNotContainsString('edit-item-', $html);
        } finally {
            unlink($viewDirectory.'/layouts/business.blade.php');
            rmdir($viewDirectory.'/layouts');
            rmdir($viewDirectory);
        }

        $calculated = app(PayrollCalculationService::class)->calculate($actor, $run);
        $this->assertSame($preview->total_net, $calculated->total_net);
        $this->assertSame(PayrollRun::CALCULATED, $calculated->status);
    }

    public function test_draft_preview_includes_staff_without_salary_and_respects_branch_scope(): void
    {
        $actor = User::findOrFail(1);
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Other Branch']);
        DB::table('users')->insert([
            ['id' => 3, 'business_id' => 1, 'branch_id' => 11, 'name' => 'Other Staff', 'email' => 'other@test', 'role' => 'seller', 'status' => 'active'],
            ['id' => 4, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Inactive Staff', 'email' => 'inactive@test', 'role' => 'seller', 'status' => 'inactive'],
        ]);
        $period = PayrollPeriod::create([
            'business_id' => 1, 'year' => 2026, 'month' => 10,
            'start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1, 'payroll_period_id' => $period->id, 'branch_id' => null,
            'run_number' => 'PR-202610-0001', 'status' => PayrollRun::DRAFT, 'created_by' => 1,
        ]);

        $preview = app(PayrollCalculationService::class)->preview($actor, $run);
        $this->assertSame([2, 3], $preview->items->pluck('user_id')->all());
        $this->assertTrue($preview->items->every(fn ($item) => $item->status === 'blocked'));
        $this->assertNotEmpty($preview->currentCalculationErrors());

        $run->update(['branch_id' => 10]);
        $preview = app(PayrollCalculationService::class)->preview($actor, $run);
        $this->assertSame([2], $preview->items->pluck('user_id')->all());
        $this->assertDatabaseCount('payroll_items', 0);
    }

    public function test_payroll_zip_downloads_all_filtered_payslips_and_requires_permission(): void
    {
        $actor = User::findOrFail(1);
        $actor->business->setRelation('settings', null);
        $actor->business->setRelation('activeSubscription', (new \App\Models\Subscription(['status' => 'active']))
            ->setRelation('plan', new \App\Models\Plan(['name' => 'Enterprise'])));
        $this->actingAs($actor)->withoutMiddleware();
        $period = PayrollPeriod::create([
            'business_id' => 1, 'year' => 2026, 'month' => 11,
            'start_date' => '2026-11-01', 'end_date' => '2026-11-30', 'status' => 'open',
        ]);
        foreach (range(1, 23) as $number) {
            $run = PayrollRun::create([
                'business_id' => 1, 'payroll_period_id' => $period->id, 'branch_id' => 10,
                'run_number' => '../PR:'.$number, 'status' => PayrollRun::APPROVED, 'created_by' => 1,
            ]);
            $run->items()->create([
                'business_id' => 1, 'payroll_period_id' => $period->id, 'branch_id' => 10, 'user_id' => 2,
                'basic_salary' => '100.00', 'total_allowances' => '0.00', 'gross_salary' => '100.00',
                'taxable_income' => '100.00', 'total_deductions' => '0.00', 'net_salary' => '100.00',
                'employer_contributions' => '0.00', 'status' => $number === 23 ? 'blocked' : 'calculated',
            ]);
        }
        $url = route('tenant.accounting.payroll.download-zip', ['year' => 2026, 'month' => 11, 'status' => 'approved']);
        $response = $this->get($url)->assertOk()->assertDownload('payroll-payslips-'.now()->format('Y-m-d').'.zip');
        $this->assertTrue($response->baseResponse->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->baseResponse->headers->hasCacheControlDirective('no-store'));
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $this->assertSame(22, $zip->numFiles);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+\/[A-Za-z0-9_-]+\.pdf$/', $zip->getNameIndex($i));
            $this->assertStringStartsWith('%PDF-', $zip->getFromIndex($i));
        }
        $zip->close();
        ob_start();
        try {
            $response->baseResponse->sendContent();
        } finally {
            ob_end_clean();
        }
        $this->assertFileDoesNotExist($path);
        $this->getJson(route('tenant.accounting.payroll.download-zip', ['month' => 10]))
            ->assertUnprocessable()->assertJsonValidationErrors('payroll');
        $run->update(['status' => PayrollRun::PAID]);
        $this->getJson(route('tenant.accounting.payroll.download-zip', ['status' => 'paid']))
            ->assertUnprocessable()->assertJsonValidationErrors('payroll');

        // A company-wide run must not expose another branch's payslips to staff.
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Restricted Branch']);
        $run->update(['status' => PayrollRun::APPROVED, 'branch_id' => null]);
        $run->items()->update(['status' => 'calculated', 'branch_id' => 11]);
        $actor->forceFill(['role' => 'accountant', 'branch_id' => 10]);
        $actor->setRelation('managedBranches', collect());
        $actor->setRelation('permissions', collect(['view_payroll', 'view_payslips'])
            ->map(fn ($name) => new \App\Models\Permission(['name' => $name])));
        $staffResponse = $this->get($url)->assertOk();
        $staffPath = $staffResponse->baseResponse->getFile()->getPathname();
        $this->assertTrue($zip->open($staffPath));
        try {
            $this->assertSame(22, $zip->numFiles);
        } finally {
            $zip->close();
            unlink($staffPath);
        }
        $actor->setRelation('permissions', collect([new \App\Models\Permission(['name' => 'view_payroll'])]));
        $this->getJson($url)->assertForbidden();
        $actor->business->activeSubscription->plan->name = 'Professional';
        $this->getJson($url)->assertForbidden();
    }

    public function test_bulk_disbursement_controller_accepts_supported_payment_methods(): void
    {
        $actor = User::findOrFail(1);
        Schema::create('accounting_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
        });
        DB::table('accounting_accounts')->insert(['id' => 97, 'business_id' => 1]);
        $period = PayrollPeriod::create([
            'business_id' => 1, 'year' => 2026, 'month' => 11,
            'start_date' => '2026-11-01', 'end_date' => '2026-11-30', 'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1, 'payroll_period_id' => $period->id, 'branch_id' => 10,
            'run_number' => 'PR-202611-0001', 'status' => PayrollRun::APPROVED, 'created_by' => 1,
        ]);
        $access = \Mockery::mock(\App\Services\Tenant\Hr\PayrollAccess::class);
        $access->shouldReceive('canPay')->andReturn(true);
        $access->shouldReceive('canAccessBranch')->andReturn(true);
        $workflow = \Mockery::mock(PayrollWorkflowService::class);
        foreach (['bank_transfer', 'cash', 'mobile_money', 'cheque', 'other'] as $method) {
            $workflow->shouldReceive('disburseAll')->once()
                ->withArgs(fn ($user, $record, $date, $paymentMethod, $reference, $accountId, $debitId) =>
                    $user->id === 1 && $record->id === $run->id && $date === '2026-11-12'
                    && $paymentMethod === $method && $reference === null && $accountId === 97 && $debitId === null)
                ->andReturn(1);
            $request = \Illuminate\Http\Request::create('/payroll/disburse-all', 'POST', [
                'payment_date' => '2026-11-12', 'payment_method' => $method, 'payment_account_id' => 97,
            ]);
            $request->setUserResolver(fn () => $actor);
            $response = app(\App\Http\Controllers\Tenant\AccountingPayrollController::class)
                ->disburseAll($request, $run, $access, $workflow);
            $this->assertSame(route('tenant.accounting.payroll.show', $run), $response->getTargetUrl());
        }
    }

    public function test_payment_references_are_generated_for_individual_and_bulk_payments(): void
    {
        $actor = User::findOrFail(1);
        EmployeeSalary::create([
            'business_id' => 1, 'user_id' => 2, 'basic_salary' => '100.00',
            'house_allowance' => '0.00', 'transport_allowance' => '0.00', 'other_allowance' => '0.00',
            'payment_frequency' => 'monthly', 'effective_from' => '2026-09-01',
            'status' => 'active', 'created_by' => $actor->id,
        ]);
        $period = PayrollPeriod::create([
            'business_id' => 1, 'year' => 2026, 'month' => 9,
            'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1, 'payroll_period_id' => $period->id, 'branch_id' => 10,
            'run_number' => 'PR-202609-0001', 'status' => PayrollRun::DRAFT, 'created_by' => $actor->id,
        ]);
        app(PayrollCalculationService::class)->calculate($actor, $run);
        $run->update(['status' => PayrollRun::APPROVED]);
        $item = $run->items()->firstOrFail();
        $accounting = \Mockery::mock(\App\Services\Tenant\Hr\PayrollAccountingService::class);
        $accounting->shouldReceive('postPayment')->times(3)
            ->withArgs(function ($actor, $run, $payment) {
                $this->assertNotEmpty($payment->reference);
                $this->assertSame($payment->reference, $payment->fresh()->reference);
                return true;
            })->andReturn(new \App\Models\AccountingJournalEntry);
        $workflow = new PayrollWorkflowService($accounting);
        $first = $workflow->recordPayment($actor, $run, $item, '20.00', '2026-09-30', 'bank_transfer', null);
        $manual = $workflow->recordPayment($actor, $run, $item, '20.00', '2026-09-30', 'bank_transfer', 'BANK-123');
        $this->assertSame('BANK-123', $manual->reference);
        $this->assertSame(1, $workflow->disburseAll($actor, $run, '2026-09-30', 'bank_transfer', null, 1));
        $last = $item->payments()->latest('id')->firstOrFail();
        $this->assertSame('PAY-'.str_pad((string) $first->id, 8, '0', STR_PAD_LEFT), $first->reference);
        $this->assertSame('PAY-'.str_pad((string) $last->id, 8, '0', STR_PAD_LEFT), $last->reference);
        $this->assertNotSame($first->reference, $last->reference);
        $this->assertSame(PayrollRun::PAID, $run->fresh()->status);
    }

    public function test_partial_salary_payment_leaves_balance_until_paid(): void
    {
        $actor = User::findOrFail(1);
        EmployeeSalary::create([
            'business_id' => 1, 'user_id' => 2, 'basic_salary' => '6000.00',
            'house_allowance' => '0.00', 'transport_allowance' => '0.00', 'other_allowance' => '0.00',
            'payment_frequency' => 'monthly', 'effective_from' => '2026-09-01',
            'status' => 'active', 'created_by' => $actor->id,
        ]);
        $period = PayrollPeriod::create([
            'business_id' => 1, 'year' => 2026, 'month' => 9,
            'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1, 'payroll_period_id' => $period->id, 'branch_id' => 10,
            'run_number' => 'PR-202609-0001', 'status' => PayrollRun::DRAFT, 'created_by' => $actor->id,
        ]);
        app(PayrollCalculationService::class)->calculate($actor, $run);
        $item = $run->items()->firstOrFail();
        $accounting = \Mockery::mock(\App\Services\Tenant\Hr\PayrollAccountingService::class);
        $accounting->shouldReceive('postPayment')->twice()->andReturn(new \App\Models\AccountingJournalEntry);
        $workflow = new PayrollWorkflowService($accounting);
        $planned = $workflow->planPayment($actor, $run, $item, '4000.00');
        $this->assertSame('4000.00', $planned->planned_payment_amount);
        $this->assertSame('6000.00', $planned->net_salary);
        $this->assertSame(0, $item->payments()->count());
        foreach (['6000.01', '-1.00'] as $invalid) {
            try {
                $workflow->planPayment($actor, $run, $item, $invalid);
                $this->fail('Invalid plan accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('planned_payment_amount', $e->errors());
            }
        }
        $workflow->submit($actor, $run);
        foreach ([PayrollRun::PENDING_APPROVAL, PayrollRun::APPROVED] as $status) {
            $run->update(['status' => $status]);
            try {
                $workflow->planPayment($actor, $run, $item, '1000.00');
                $this->fail('Submitted or approved plan was editable.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('payroll', $e->errors());
            }
        }

        // Approved salary is owed even before its first installment.
        $balanceRequest = \Illuminate\Http\Request::create('/tenant/hr/payroll/balances');
        $balanceRequest->setUserResolver(fn () => $actor);
        $balanceAccess = \Mockery::mock(\App\Services\Tenant\Hr\PayrollAccess::class);
        $balanceAccess->shouldReceive('canView')->andReturn(true);
        $balanceController = new \App\Http\Controllers\Tenant\Hr\PayrollBalanceReportController;
        $unpaidReport = $balanceController($balanceRequest, $balanceAccess)->getData();
        $this->assertSame(1, $unpaidReport['rows']->total());
        $this->assertEquals(0, $unpaidReport['rows']->first()->paid_amount);
        $this->assertEquals(6000, $unpaidReport['summary']->balance);
        foreach ([PayrollRun::DRAFT, PayrollRun::PENDING_APPROVAL, PayrollRun::CANCELLED] as $excludedStatus) {
            $run->update(['status' => $excludedStatus]);
            $this->assertSame(0, $balanceController($balanceRequest, $balanceAccess)->getData()['rows']->total());
        }
        $run->update(['status' => PayrollRun::APPROVED]);

        $this->assertSame(1, $workflow->disburseAll($actor, $run, '2026-09-30', 'cash', null, 1));
        $this->assertSame(0, $workflow->disburseAll($actor, $run, '2026-09-30', 'cash', null, 1));
        $this->assertSame('4000.00', (string) $item->payments()->firstOrFail()->amount);
        $this->assertSame('partially_paid', $item->fresh()->status);
        $this->assertSame(PayrollRun::PARTIALLY_PAID, $run->fresh()->status);
        $this->assertSame('2000.00', \App\Support\PayrollMoney::subtract($item->net_salary, \App\Support\PayrollMoney::sum($item->payments()->pluck('amount')->all())));

        $request = \Illuminate\Http\Request::create('/tenant/hr/payroll/balances');
        $request->setUserResolver(fn () => $actor);
        $access = \Mockery::mock(\App\Services\Tenant\Hr\PayrollAccess::class);
        $access->shouldReceive('canView')->andReturn(true);
        $controller = new \App\Http\Controllers\Tenant\Hr\PayrollBalanceReportController;
        $report = $controller($request, $access)->getData();
        $this->assertSame(1, $report['rows']->total());
        $this->assertSame('2000.00', \App\Support\PayrollMoney::decimal(\App\Support\PayrollMoney::minorUnits($report['rows']->first()->balance)));
        $this->assertSame(1, (int) $report['summary']->employees);
        $this->assertSame(1, $report['payrolls']->total());
        $this->assertEquals($run->id, $report['payrolls']->first()->payroll_run_id);
        $this->assertEquals(2000, $report['payrolls']->first()->balance);
        $this->assertEquals(9, $report['payrolls']->first()->month);
        $detailRequest = \Illuminate\Http\Request::create('/tenant/hr/payroll/balances', 'GET', ['payroll_run_id' => $run->id]);
        $detailRequest->setUserResolver(fn () => $actor);
        $detail = $controller($detailRequest, $access)->getData();
        $this->assertSame(1, $detail['rows']->total());
        $this->assertEquals($run->id, $detail['rows']->first()->payroll_run_id);
        $detailRequest->query->set('payroll_run_id', $run->id + 1);
        $this->assertSame(0, $controller($detailRequest, $access)->getData()['rows']->total());
        $run->update(['status' => PayrollRun::CANCELLED]);
        $this->assertSame(0, $controller($request, $access)->getData()['rows']->total());
        $run->update(['status' => PayrollRun::PARTIALLY_PAID]);
        $actor->business_id = 99;
        $this->assertSame(0, $controller($request, $access)->getData()['rows']->total());
        $actor->business_id = 1;

        $workflow->recordPayment($actor, $run, $item, '2000.00', '2026-10-01', 'cash', null);
        $this->assertSame('paid', $item->fresh()->status);
        $this->assertSame(PayrollRun::PAID, $run->fresh()->status);
        $this->assertSame(0, $controller($request, $access)->getData()['rows']->total());
    }

    public function test_full_month_salary_is_paid_when_effective_from_is_mid_month_without_mid_month_joining(): void
    {
        $actor = User::findOrFail(1);
        $employee = User::findOrFail(2);
        EmployeeSalary::create([
            'business_id' => 1,
            'user_id' => $employee->id,
            'basic_salary' => '700000.00',
            'house_allowance' => '30000.00',
            'transport_allowance' => '20000.00',
            'other_allowance' => '0.00',
            'payment_frequency' => 'monthly',
            'effective_from' => '2026-09-11',
            'effective_to' => null,
            'status' => 'active',
            'created_by' => $actor->id,
        ]);

        $period = PayrollPeriod::create([
            'business_id' => 1,
            'year' => 2026,
            'month' => 9,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1,
            'payroll_period_id' => $period->id,
            'branch_id' => 10,
            'run_number' => 'PR-202609-0001',
            'status' => PayrollRun::DRAFT,
            'created_by' => $actor->id,
        ]);

        $calculated = app(PayrollCalculationService::class)->calculate($actor, $run);

        $this->assertSame(1, $calculated->employee_count);
        $this->assertSame([], $calculated->calculation_errors);
        $this->assertSame('700000.00', (string) $calculated->total_basic_salary);
        $this->assertSame('50000.00', (string) $calculated->total_allowances);
        $this->assertSame('750000.00', (string) $calculated->total_gross);
        $this->assertSame('750000.00', (string) $calculated->total_net);

        $this->assertDatabaseHas('payroll_items', [
            'payroll_run_id' => $run->id,
            'user_id' => $employee->id,
            'basic_salary' => '700000.00',
            'total_allowances' => '50000.00',
            'gross_salary' => '750000.00',
            'net_salary' => '750000.00',
            'status' => 'calculated',
        ]);

        $basicComponent = PayrollItemComponent::where('code', 'like', '%:basic')->firstOrFail();
        $this->assertSame(30, $basicComponent->calculation_details['eligible_days']);
        $this->assertSame(30, $basicComponent->calculation_details['period_days']);
        $this->assertSame('1.0000', $basicComponent->calculation_details['proration_factor']);
        $this->assertSame('full_period', $basicComponent->calculation_details['proration_reason']);
    }

    public function test_mid_month_joining_pays_the_full_monthly_salary(): void
    {
        $actor = User::findOrFail(1);
        $employee = User::findOrFail(2);
        $employee->update(['joining_date' => '2026-09-11']);

        EmployeeSalary::create([
            'business_id' => 1,
            'user_id' => $employee->id,
            'basic_salary' => '700000.00',
            'house_allowance' => '50000.00',
            'transport_allowance' => '0.00',
            'other_allowance' => '0.00',
            'payment_frequency' => 'monthly',
            'effective_from' => '2026-09-11',
            'effective_to' => null,
            'status' => 'active',
            'created_by' => $actor->id,
        ]);

        $period = PayrollPeriod::create([
            'business_id' => 1,
            'year' => 2026,
            'month' => 9,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1,
            'payroll_period_id' => $period->id,
            'branch_id' => 10,
            'run_number' => 'PR-202609-0001',
            'status' => PayrollRun::DRAFT,
            'created_by' => $actor->id,
        ]);

        $calculated = app(PayrollCalculationService::class)->calculate($actor, $run);

        $this->assertDatabaseHas('payroll_items', [
            'payroll_run_id' => $run->id,
            'user_id' => $employee->id,
            'basic_salary' => '700000.00',
            'total_allowances' => '50000.00',
            'gross_salary' => '750000.00',
            'net_salary' => '750000.00',
            'status' => 'calculated',
        ]);

        $basicComponent = PayrollItemComponent::where('code', 'like', '%:basic')->firstOrFail();
        $this->assertSame(30, $basicComponent->calculation_details['eligible_days']);
        $this->assertSame(30, $basicComponent->calculation_details['period_days']);
        $this->assertSame('1.0000', $basicComponent->calculation_details['proration_factor']);
        $this->assertSame('full_period', $basicComponent->calculation_details['proration_reason']);
    }

    public function test_mid_month_salary_change_pays_the_latest_monthly_salary_in_full(): void
    {
        $actor = User::findOrFail(1);
        $employee = User::findOrFail(2);

        EmployeeSalary::create([
            'business_id' => 1,
            'user_id' => $employee->id,
            'basic_salary' => '600000.00',
            'house_allowance' => '30000.00',
            'transport_allowance' => '0.00',
            'other_allowance' => '0.00',
            'payment_frequency' => 'monthly',
            'effective_from' => '2026-08-01',
            'effective_to' => '2026-09-15',
            'status' => 'active',
            'created_by' => $actor->id,
        ]);
        EmployeeSalary::create([
            'business_id' => 1,
            'user_id' => $employee->id,
            'basic_salary' => '900000.00',
            'house_allowance' => '60000.00',
            'transport_allowance' => '0.00',
            'other_allowance' => '0.00',
            'payment_frequency' => 'monthly',
            'effective_from' => '2026-09-16',
            'effective_to' => null,
            'status' => 'active',
            'created_by' => $actor->id,
        ]);

        $period = PayrollPeriod::create([
            'business_id' => 1,
            'year' => 2026,
            'month' => 9,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1,
            'payroll_period_id' => $period->id,
            'branch_id' => 10,
            'run_number' => 'PR-202609-0001',
            'status' => PayrollRun::DRAFT,
            'created_by' => $actor->id,
        ]);

        $calculated = app(PayrollCalculationService::class)->calculate($actor, $run);

        $this->assertSame([], $calculated->calculation_errors);
        $this->assertDatabaseHas('payroll_items', [
            'payroll_run_id' => $run->id,
            'user_id' => $employee->id,
            'basic_salary' => '900000.00',
            'total_allowances' => '60000.00',
            'gross_salary' => '960000.00',
            'net_salary' => '960000.00',
            'status' => 'calculated',
        ]);

        $basicSlices = PayrollItemComponent::where('code', 'like', '%:basic')->orderBy('id')->get();
        $this->assertCount(1, $basicSlices);
        $this->assertSame('full_period', $basicSlices[0]->calculation_details['proration_reason']);
    }

    public function test_past_payroll_uses_current_salary_and_ignores_historical_and_future_salaries(): void
    {
        $actor = User::findOrFail(1);
        User::findOrFail(2)->update([
            'joining_date' => '2026-10-22', 'termination_date' => '2026-10-25',
        ]);
        $attributes = [
            'business_id' => 1, 'user_id' => 2, 'house_allowance' => '0.00',
            'transport_allowance' => '0.00', 'other_allowance' => '0.00',
            'payment_frequency' => 'monthly', 'status' => 'active', 'created_by' => 1,
        ];
        EmployeeSalary::create($attributes + [
            'basic_salary' => '300000.00', 'effective_from' => '2026-08-01',
            'effective_to' => '2026-10-21',
        ]);
        EmployeeSalary::create($attributes + [
            'basic_salary' => '30000.00', 'effective_from' => '2026-10-22',
            'effective_to' => '2026-10-31', 'prorate_initial_period' => true,
        ]);
        $salary = EmployeeSalary::create($attributes + [
            'basic_salary' => '300000.00', 'effective_from' => '2026-11-01',
            'effective_to' => '2026-11-30',
        ]);
        EmployeeSalary::create($attributes + [
            'basic_salary' => '40000.00', 'effective_from' => '2026-12-01',
        ]);
        $period = PayrollPeriod::create([
            'business_id' => 1, 'year' => 2026, 'month' => 10,
            'start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1, 'payroll_period_id' => $period->id, 'branch_id' => 10,
            'run_number' => 'PR-202610-0001', 'status' => PayrollRun::DRAFT, 'created_by' => 1,
        ]);
        $calculation = app(PayrollCalculationService::class);
        $preview = $calculation->preview($actor, $run);
        $calculated = $calculation->calculate($actor, $run);

        foreach ([$preview, $calculated] as $result) {
            $this->assertSame([], $result->currentCalculationErrors());
            $this->assertSame('300000.00', $result->total_basic_salary);
            $this->assertSame('300000.00', $result->total_net);
            $this->assertSame($salary->id, $result->items->first()->employee_salary_id);
        }
    }

    public function test_approved_payroll_run_cannot_be_silently_recalculated_and_uses_audited_reversal_replacement(): void
    {
        $actor = User::findOrFail(1);
        $employee = User::findOrFail(2);

        EmployeeSalary::create([
            'business_id' => 1,
            'user_id' => $employee->id,
            'basic_salary' => '700000.00',
            'house_allowance' => '50000.00',
            'transport_allowance' => '0.00',
            'other_allowance' => '0.00',
            'payment_frequency' => 'monthly',
            'effective_from' => '2026-09-11',
            'effective_to' => null,
            'status' => 'active',
            'created_by' => $actor->id,
        ]);

        $period = PayrollPeriod::create([
            'business_id' => 1,
            'year' => 2026,
            'month' => 9,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'status' => 'open',
        ]);
        $approvedRun = PayrollRun::create([
            'business_id' => 1,
            'payroll_period_id' => $period->id,
            'branch_id' => 10,
            'run_number' => 'PR-202609-0001',
            'status' => PayrollRun::APPROVED,
            'total_basic_salary' => '466666.67',
            'total_allowances' => '33333.33',
            'total_gross' => '500000.00',
            'total_net' => '500000.00',
            'created_by' => $actor->id,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        try {
            app(PayrollCalculationService::class)->calculate($actor, $approvedRun);
        } finally {
            $this->assertSame('500000.00', (string) $approvedRun->fresh()->total_gross);
        }
    }

    public function test_audited_reverse_and_replace_cancels_approved_run_and_creates_recalculated_replacement(): void
    {
        $actor = User::findOrFail(1);
        $employee = User::findOrFail(2);

        EmployeeSalary::create([
            'business_id' => 1,
            'user_id' => $employee->id,
            'basic_salary' => '700000.00',
            'house_allowance' => '50000.00',
            'transport_allowance' => '0.00',
            'other_allowance' => '0.00',
            'payment_frequency' => 'monthly',
            'effective_from' => '2026-09-11',
            'effective_to' => null,
            'status' => 'active',
            'created_by' => $actor->id,
        ]);

        $period = PayrollPeriod::create([
            'business_id' => 1,
            'year' => 2026,
            'month' => 9,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'status' => 'open',
        ]);
        $approvedRun = PayrollRun::create([
            'business_id' => 1,
            'payroll_period_id' => $period->id,
            'branch_id' => 10,
            'run_number' => 'PR-202609-0001',
            'status' => PayrollRun::APPROVED,
            'total_basic_salary' => '466666.67',
            'total_allowances' => '33333.33',
            'total_gross' => '500000.00',
            'total_net' => '500000.00',
            'created_by' => $actor->id,
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        $replacement = app(PayrollWorkflowService::class)->reverseAndReplace(
            $actor,
            $approvedRun,
            'Correcting erroneous 20/30 proration for September 2026'
        );

        $this->assertSame(PayrollRun::CANCELLED, $approvedRun->fresh()->status);
        $this->assertSame('500000.00', (string) $approvedRun->fresh()->total_gross);
        $this->assertDatabaseHas('payroll_approvals', [
            'payroll_run_id' => $approvedRun->id,
            'action' => 'cancelled',
            'comments' => 'Correcting erroneous 20/30 proration for September 2026',
        ]);

        $this->assertNotSame($approvedRun->id, $replacement->id);
        $this->assertSame(PayrollRun::CALCULATED, $replacement->status);
        $this->assertSame('700000.00', (string) $replacement->total_basic_salary);
        $this->assertSame('50000.00', (string) $replacement->total_allowances);
        $this->assertSame('750000.00', (string) $replacement->total_gross);
        $this->assertSame('750000.00', (string) $replacement->total_net);
    }
}
