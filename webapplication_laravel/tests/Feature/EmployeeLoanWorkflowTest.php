<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\Hr\EmployeeLoanController;
use App\Http\Controllers\Tenant\StaffController;
use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\EnforceProductSalesPermissions;
use App\Http\Middleware\EnsureHasBranch;
use App\Http\Middleware\ManagerBranchAccess;
use App\Http\Middleware\SetBusinessTimezone;
use App\Http\Middleware\SetLocale;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Branch;
use App\Models\Business;
use App\Models\EmployeeLoan;
use App\Models\EmployeeLoanPayment;
use App\Models\EmployeeLoanRepayment;
use App\Models\EmployeeSalary;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Hr\EmployeeLoanAccess;
use App\Services\Tenant\Hr\EmployeeLoanService;
use App\Services\Tenant\Hr\PayrollAccountingService;
use App\Services\Tenant\Hr\PayrollCalculationService;
use App\Services\Tenant\Hr\PayrollWorkflowService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EmployeeLoanWorkflowTest extends TestCase
{
    private User $actor;

    private EmployeeLoanService $loans;

    private PayrollWorkflowService $workflow;

    protected function setUp(): void
    {
        parent::setUp();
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
        (require database_path('migrations/2026_11_11_084500_add_employment_dates_to_users_and_proration_to_salaries.php'))->up();
        foreach ([
            '2026_10_27_100000_create_accounting_accounts_table.php',
            '2026_10_27_110000_create_accounting_calendar_tables.php',
            '2026_10_27_120000_create_accounting_journals_tables.php',
            '2026_11_11_070100_add_payroll_accounting_accounts_to_runs.php',
            '2026_11_11_100000_create_employee_loans_tables.php',
            '2026_11_11_120000_create_employee_loan_payments_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->string('module');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('plan_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('permission_id');
            $table->timestamps();
            $table->unique(['plan_id', 'permission_id']);
        });
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('permission_id');
            $table->timestamps();
            $table->unique(['user_id', 'permission_id']);
        });
        Plan::create(['name' => 'Enterprise']);
        $business = Business::findOrFail(1);
        $business->setRelation('activeSubscription', (new Subscription(['status' => 'active']))
            ->setRelation('plan', new Plan(['name' => 'Enterprise'])));
        $this->actor = User::findOrFail(1)->setRelation('business', $business);
        app(ChartOfAccountsService::class)->ensurePayrollAccounts(1);
        $this->loans = app(EmployeeLoanService::class);
        $this->workflow = app(PayrollWorkflowService::class);
        EmployeeSalary::create([
            'business_id' => 1, 'user_id' => 2, 'basic_salary' => '750000.00',
            'house_allowance' => 0, 'transport_allowance' => 0, 'other_allowance' => 0,
            'payment_frequency' => 'monthly', 'effective_from' => '2026-01-01',
            'status' => 'active', 'created_by' => 1,
        ]);
    }

    private function requestLoan(array $overrides = []): EmployeeLoan
    {
        return $this->loans->request($this->actor, array_replace([
            'user_id' => 2, 'kind' => 'loan', 'principal_amount' => '300000.00',
            'monthly_installment' => '100000.00', 'start_date' => '2026-09-01', 'reason' => 'School fees',
        ], $overrides));
    }

    private function disburse(EmployeeLoan $loan): EmployeeLoan
    {
        return $this->loans->disburse($this->actor, $loan, [
            'payment_account_id' => AccountingAccount::where('code', '1110')->value('id'),
            'disbursed_at' => '2026-08-20', 'reference' => 'LOAN-TEST',
        ]);
    }

    private function calculate(int $month = 9): PayrollRun
    {
        $period = PayrollPeriod::firstOrCreate(['business_id' => 1, 'year' => 2026, 'month' => $month], [
            'start_date' => sprintf('2026-%02d-01', $month),
            'end_date' => CarbonImmutable::create(2026, $month, 1)->endOfMonth()->toDateString(), 'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1, 'payroll_period_id' => $period->id, 'branch_id' => 10,
            'run_number' => 'TEST-'.(PayrollRun::count() + 1), 'status' => PayrollRun::DRAFT, 'created_by' => 1,
        ]);

        return app(PayrollCalculationService::class)->calculate($this->actor, $run);
    }

    private function approve(PayrollRun $run): PayrollRun
    {
        $this->workflow->submit($this->actor, $run);

        return $this->workflow->approve($this->actor, $run, null);
    }

    public function test_full_lifecycle_posts_asset_and_recovers_only_on_approval_until_completed(): void
    {
        $loan = $this->requestLoan();
        $this->assertSame('0.00', $loan->remaining_balance);
        $this->assertSame(0, AccountingJournalEntry::count());
        $loan = $this->disburse($loan);
        $entry = AccountingJournalEntry::with('lines.account')->firstOrFail();
        $this->assertSame('300000.00', $entry->lines->firstWhere('account.code', '1145')->debit);
        $this->assertSame('300000.00', $entry->lines->firstWhere('account.code', '1110')->credit);
        $this->assertSame('active', $loan->status);

        foreach ([9 => '200000.00', 10 => '100000.00', 11 => '0.00'] as $month => $balance) {
            $run = $this->calculate($month);
            $this->assertSame('750000.00', $run->total_gross);
            $this->assertSame('100000.00', $run->total_deductions);
            $this->assertSame('650000.00', $run->total_net);
            $before = $loan->fresh()->remaining_balance;
            app(PayrollCalculationService::class)->calculate($this->actor, $run);
            $this->assertSame($before, $loan->fresh()->remaining_balance);
            $run = $this->approve($run);
            $this->assertSame($balance, $loan->fresh()->remaining_balance);
            $accrual = AccountingJournalEntry::where('sync_key', 'payroll:accrual:'.$run->id)->with('lines.account')->firstOrFail();
            $this->assertSame('750000.00', $accrual->lines->firstWhere('account.code', '5220')->debit);
            $this->assertSame('650000.00', $accrual->lines->firstWhere('account.code', '2150')->credit);
            $this->assertSame('100000.00', $accrual->lines->firstWhere('account.code', '1145')->credit);
            $this->assertNull($accrual->lines->firstWhere('account.code', '2160'));
            app(PayrollAccountingService::class)->postAccrual($this->actor, $run);
            $this->assertSame($balance, $loan->fresh()->remaining_balance);
        }
        $this->assertSame('completed', $loan->fresh()->status);
        $this->assertSame(3, EmployeeLoanRepayment::count());
    }

    public function test_final_partial_installment_and_salary_advance_are_recovered_exactly(): void
    {
        $loan = $this->disburse($this->requestLoan(['principal_amount' => '150000.01']));
        $advance = $this->disburse($this->requestLoan(['kind' => 'advance', 'principal_amount' => '50000.00']));
        $this->assertSame('50000.00', $advance->monthly_installment);
        $run = $this->approve($this->calculate());
        $this->assertSame('150000.00', $run->total_deductions);
        $this->assertSame('completed', $advance->fresh()->status);
        $run = $this->approve($this->calculate(10));
        $this->assertSame('50000.01', $run->total_deductions);
        $this->assertSame('0.00', $loan->fresh()->remaining_balance);
        $this->assertSame('completed', $loan->fresh()->status);
    }

    public function test_reverse_and_replace_restores_loan_and_deducts_again_once(): void
    {
        $loan = $this->disburse($this->requestLoan());
        $run = $this->approve($this->calculate());
        $replacement = $this->workflow->reverseAndReplace($this->actor, $run, 'Correct payroll');
        $this->assertSame('300000.00', $loan->fresh()->remaining_balance);
        $this->assertNotNull(EmployeeLoanRepayment::firstOrFail()->reversed_at);
        $this->assertSame('100000.00', $replacement->total_deductions);
        $this->approve($replacement);
        $this->assertSame('200000.00', $loan->fresh()->remaining_balance);
        $this->assertSame(1, EmployeeLoanRepayment::whereNull('reversed_at')->count());
        $this->assertSame(1, AccountingJournalEntry::where('entry_type', 'reversal')->count());
    }

    public function test_pending_future_and_other_business_loans_are_excluded(): void
    {
        $this->requestLoan();
        $this->disburse($this->requestLoan(['start_date' => '2026-10-01']));
        DB::table('businesses')->insert(['id' => 2, 'name' => 'Other Business']);
        DB::table('branches')->insert(['id' => 20, 'business_id' => 2, 'name' => 'Other Branch']);
        DB::table('users')->insert(['id' => 3, 'business_id' => 2, 'branch_id' => 20, 'name' => 'Other Staff', 'email' => 'other@test', 'role' => 'manager']);
        EmployeeLoan::create([
            'business_id' => 2, 'user_id' => 3, 'branch_id' => 20, 'created_by' => 3,
            'kind' => 'loan', 'principal_amount' => '100000.00', 'monthly_installment' => '10000.00',
            'remaining_balance' => '100000.00', 'status' => 'active', 'start_date' => '2026-09-01',
            'disbursed_at' => '2026-08-20', 'reason' => 'Other tenant',
        ]);
        $this->assertSame('0.00', $this->calculate()->total_deductions);
    }

    public function test_approval_requires_recalculation_after_a_new_disbursement(): void
    {
        $loan = $this->requestLoan();
        $run = $this->calculate();
        $this->disburse($loan);
        $this->workflow->submit($this->actor, $run);
        try {
            $this->workflow->approve($this->actor, $run, null);
            $this->fail('Stale calculation approved');
        } catch (ValidationException $exception) {
            $this->assertSame(__('hr.loan_recalculate_required'), $exception->errors()['loan'][0]);
        }
        $this->assertSame('300000.00', $loan->fresh()->remaining_balance);
        $this->assertSame(0, EmployeeLoanRepayment::count());
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_closed_accounting_period_rolls_back_balance_recovery(): void
    {
        $loan = $this->disburse($this->requestLoan());
        $run = $this->calculate();
        app(AccountingJournalService::class)->resolveOrCreateOpenPeriodForDate(1, '2026-09-30', 1)->forceFill(['status' => 'closed'])->save();
        try {
            $this->approve($run);
            $this->fail('Closed period accepted');
        } catch (ValidationException) {
            $this->assertSame('300000.00', $loan->fresh()->remaining_balance);
            $this->assertSame(0, EmployeeLoanRepayment::count());
            $this->assertSame(PayrollRun::PENDING_APPROVAL, $run->fresh()->status);
        }
    }

    public function test_excessive_deductions_block_payroll_without_reducing_balance(): void
    {
        $loan = $this->disburse($this->requestLoan(['principal_amount' => '800000.00', 'monthly_installment' => '800000.00']));
        $run = $this->calculate();
        $this->assertNotEmpty($run->calculation_errors);
        try {
            $this->approve($run);
            $this->fail('Negative net payroll accepted');
        } catch (ValidationException) {
            $this->assertSame('800000.00', $loan->fresh()->remaining_balance);
        }
    }

    public function test_disbursement_cannot_repeat_or_be_reversed_as_a_manual_journal(): void
    {
        $loan = $this->disburse($this->requestLoan());
        try {
            $this->disburse($loan);
            $this->fail('Duplicate disbursement accepted');
        } catch (ValidationException) {
            $this->assertSame(1, AccountingJournalEntry::count());
        }
        $this->expectException(ValidationException::class);
        app(AccountingJournalService::class)->reverse($this->actor, AccountingJournalEntry::firstOrFail()->id, ['reason' => 'Manual reversal']);
    }

    public function test_hr_permission_does_not_grant_finance_disbursement(): void
    {
        $loan = $this->requestLoan();
        $actor = User::findOrFail(2)->setRelation('business', $this->actor->business)
            ->setRelation('permissions', collect([new Permission(['name' => 'manage_employee_loans'])]))
            ->setRelation('managedBranches', collect());
        $this->expectException(HttpException::class);
        $this->loans->disburse($actor, $loan, ['payment_account_id' => 1, 'disbursed_at' => '2026-08-20']);
    }

    public function test_hr_and_finance_pages_render_and_finance_actions_stay_in_finance(): void
    {
        $loan = $this->requestLoan();
        $directory = sys_get_temp_dir().'/stockflow-loan-views-'.uniqid();
        mkdir($directory.'/layouts', 0700, true);
        file_put_contents($directory.'/layouts/business.blade.php', "@yield('content')");
        $this->app['view']->getFinder()->prependLocation($directory);
        view()->share('errors', new ViewErrorBag);
        $this->actingAs($this->actor)->withoutMiddleware([
            CheckSubscription::class,
            EnsureHasBranch::class,
            EnforceProductSalesPermissions::class,
            ManagerBranchAccess::class,
            SetBusinessTimezone::class,
            SetLocale::class,
        ])->withoutExceptionHandling();
        try {
            foreach (['en', 'sw'] as $locale) {
                app()->setLocale($locale);
                $this->get(route('tenant.hr.loans.create'))->assertOk()->assertSee(__('hr.loan_submit'));
                $this->get(route('tenant.hr.loans.index'))->assertOk()->assertSee('EL-'.$loan->id);
                $this->get(route('tenant.hr.loans.show', $loan))->assertOk()->assertDontSee(__('hr.loan_approve_disburse'));
                $this->get(route('tenant.accounting.employee-loans.index'))->assertOk()
                    ->assertSee(__('hr.loan_approve_disburse'))
                    ->assertSee(route('tenant.accounting.employee-loans.show', $loan).'#loan-approval', false);
                $this->get(route('tenant.accounting.employee-loans.show', $loan))->assertOk()->assertSee(__('hr.loan_approve_disburse'));
            }
            $this->disburse($loan);
            $this->get(route('tenant.accounting.employee-loans.index'))->assertOk()->assertSee(__('hr.loan_record_repayment'));
            $this->get(route('tenant.accounting.employee-loans.show', $loan))->assertOk()->assertSee('id="loan-repayment"', false);
            $this->post(route('tenant.accounting.employee-loans.repayments.store', $loan), [
                'request_id' => (string) Str::uuid(), 'amount' => '100000.00',
                'payment_date' => '2026-09-15', 'payment_account_id' => AccountingAccount::where('code', '1110')->value('id'),
                'reference' => 'WEB-REPAYMENT',
            ])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('200000.00', $loan->fresh()->remaining_balance);
            $this->get(route('tenant.accounting.employee-loans.show', $loan))->assertOk()->assertSee('WEB-REPAYMENT');
        } finally {
            unlink($directory.'/layouts/business.blade.php');
            rmdir($directory.'/layouts');
            rmdir($directory);
        }
    }

    public function test_disbursement_rejects_a_receivable_as_the_cash_source(): void
    {
        $loan = $this->requestLoan();
        try {
            $this->loans->disburse($this->actor, $loan, [
                'payment_account_id' => AccountingAccount::where('code', '1140')->value('id'),
                'disbursed_at' => '2026-08-20',
            ]);
            $this->fail('Receivable accepted as cash');
        } catch (ValidationException) {
            $this->assertSame('pending_approval', $loan->fresh()->status);
            $this->assertSame(0, AccountingJournalEntry::count());
        }
    }

    public function test_recovery_is_once_per_calendar_month_and_cancellation_restores_balance(): void
    {
        $loan = $this->disburse($this->requestLoan());
        $run = $this->approve($this->calculate());
        $this->assertSame([], $this->loans->deductionComponents(1, 2, '2026-09-30'));
        $this->workflow->cancel($this->actor, $run, 'Cancel unpaid payroll');
        $this->assertSame('300000.00', $loan->fresh()->remaining_balance);
        $this->assertCount(1, $this->loans->deductionComponents(1, 2, '2026-09-30'));
        $this->expectException(ValidationException::class);
        $this->workflow->deleteDraft($this->actor, $run);
    }

    public function test_loan_deductions_cannot_be_erased_by_manual_payroll_item_edits(): void
    {
        $this->disburse($this->requestLoan());
        $run = $this->calculate();
        $this->expectException(ValidationException::class);
        $this->workflow->updateItem($this->actor, $run, $run->items()->firstOrFail(), [
            'basic_salary' => '750000.00', 'total_deductions' => '0.00',
        ]);
    }

    public function test_other_deductions_remain_liabilities_while_loan_recovery_credits_the_asset(): void
    {
        $typeId = DB::table('salary_types')->insertGetId([
            'business_id' => 1, 'name' => 'Other Deduction', 'kind' => 'deduction', 'is_active' => true,
        ]);
        DB::table('employee_salary_items')->insert([
            'business_id' => 1, 'salary_id' => EmployeeSalary::firstOrFail()->id, 'salary_type_id' => $typeId,
            'type_name' => 'Other Deduction', 'type_kind' => 'deduction', 'amount' => '25000.00',
        ]);
        $this->disburse($this->requestLoan());
        $run = $this->approve($this->calculate());
        $entry = AccountingJournalEntry::where('sync_key', 'payroll:accrual:'.$run->id)->with('lines.account')->firstOrFail();
        $this->assertSame('625000.00', $entry->lines->firstWhere('account.code', '2150')->credit);
        $this->assertSame('25000.00', $entry->lines->firstWhere('account.code', '2160')->credit);
        $this->assertSame('100000.00', $entry->lines->firstWhere('account.code', '1145')->credit);
        $this->assertSame($entry->total_debit, $entry->total_credit);
    }

    private function saveLoanPermissions(User $actor, array $permissions): void
    {
        $request = Request::create('/tenant/accounting/employee-loans/permissions', 'POST', [
            'permissions_form' => '1', 'staff_permissions' => $permissions,
        ]);
        $request->setUserResolver(fn () => $actor);
        app(EmployeeLoanController::class)->updatePermissions(
            $request, app(EmployeeLoanAccess::class)
        );
    }

    public function test_owner_can_grant_and_revoke_approval_without_changing_other_permissions(): void
    {
        $unrelated = Permission::create(['name' => 'view_reports', 'label' => 'Reports', 'module' => 'Reports']);
        $employee = User::findOrFail(2);
        $employee->permissions()->attach($unrelated->id);
        $this->saveLoanPermissions($this->actor, [2 => ['disburse_employee_loans']]);
        $employee->refresh()->setRelation('business', $this->actor->business);
        $access = app(EmployeeLoanAccess::class);
        $this->assertTrue($access->canDisburse($employee));
        $this->assertTrue($employee->permissions->contains('name', 'view_employee_loans'));
        $this->assertTrue($employee->permissions->contains('name', 'view_reports'));
        $this->assertFalse($access->canManagePermissions($employee));
        $permissionId = Permission::where('name', 'disburse_employee_loans')->value('id');
        $this->assertDatabaseHas('plan_permissions', ['plan_id' => 1, 'permission_id' => $permissionId]);
        $this->saveLoanPermissions($this->actor, []);
        $employee->refresh()->setRelation('business', $this->actor->business);
        $this->assertFalse($access->canDisburse($employee));
        $this->assertTrue($employee->permissions->contains('name', 'view_reports'));
    }

    public function test_approver_cannot_assign_loan_permissions(): void
    {
        $employee = User::findOrFail(2)->setRelation('business', $this->actor->business)
            ->setRelation('permissions', collect([new Permission(['name' => 'disburse_employee_loans'])]));
        $this->expectException(HttpException::class);
        $this->saveLoanPermissions($employee, [2 => ['manage_employee_loans']]);
    }

    public function test_permission_assignment_rejects_users_outside_the_business(): void
    {
        $this->expectException(ValidationException::class);
        $this->saveLoanPermissions($this->actor, [999 => ['disburse_employee_loans']]);
    }

    public function test_staff_edit_form_lists_assignable_loan_permissions_in_a_visible_group(): void
    {
        $this->actor->business->setRelation('plan', Plan::firstOrFail())->setRelation('category', null);
        $this->actingAs($this->actor);
        $controller = app(StaffController::class);
        $method = new \ReflectionMethod($controller, 'getFilteredPermissions');
        $permissions = $method->invoke($controller, $this->actor);
        $loanPermissions = $permissions->get(__('hr.employee_loans'));
        $this->assertCount(4, $loanPermissions);
        $this->assertEqualsCanonicalizing([
            'view_employee_loans', 'manage_employee_loans', 'disburse_employee_loans', 'record_employee_loan_repayments',
        ], $loanPermissions->pluck('name')->all());
        $staff = User::findOrFail(2)->setRelation('managedBranches', collect())->setRelation('permissions', collect());
        $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/staff/edit.blade.php')));
        $html = Blade::render($source."\n@yield('content')", [
            'staff' => $staff, 'permissions' => $permissions,
            'branches' => Branch::all(), 'errors' => new ViewErrorBag,
            'roleDefaults' => collect(), 'jobTitles' => collect(),
        ]);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        foreach ($loanPermissions as $permission) {
            $this->assertCount(1, $xpath->query('//div[@data-always-visible="true"]//input[@name="permissions[]" and @value="'.$permission->id.'"]'));
        }
        $this->assertStringContainsString(__('hr.loan_perm_approve'), $dom->textContent);
        $this->assertStringContainsString(route('tenant.staff.update', $staff), $html);
    }

    public function test_loan_access_requires_an_active_enterprise_subscription_even_for_owners(): void
    {
        $access = app(EmployeeLoanAccess::class);
        $this->assertTrue($access->availableTo($this->actor));
        $subscriptions = [
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => 'Professional'])),
            (new Subscription(['status' => 'active', 'end_date' => now()->subDay()]))->setRelation('plan', new Plan(['name' => 'Enterprise'])),
            null,
        ];
        foreach ($subscriptions as $subscription) {
            $this->actor->business->setRelation('activeSubscription', $subscription);
            foreach (['availableTo', 'canView', 'canViewOwn', 'canManage', 'canDisburse', 'canRepay', 'canManagePermissions'] as $method) {
                $this->assertFalse($access->$method($this->actor));
            }
        }
    }

    public function test_non_enterprise_staff_form_excludes_loan_permissions_even_if_attached_to_plan(): void
    {
        $access = app(EmployeeLoanAccess::class);
        $access->ensurePermissionsExist();
        $plan = Plan::create(['name' => 'Professional']);
        $plan->permissions()->sync(Permission::pluck('id'));
        $this->actor->business->setRelation('plan', $plan)->setRelation('category', null)
            ->setRelation('activeSubscription', (new Subscription(['status' => 'active']))->setRelation('plan', $plan));
        $controller = app(StaffController::class);
        $method = new \ReflectionMethod($controller, 'getFilteredPermissions');
        $permissions = $method->invoke($controller, $this->actor);
        $this->assertFalse($permissions->has(__('hr.employee_loans')));
        $this->assertEmpty($permissions->flatten()->whereIn('name', array_keys(EmployeeLoanAccess::PERMISSIONS)));
    }

    public function test_enterprise_owner_can_approve_without_assigned_staff_permissions(): void
    {
        $this->actor->setRelation('permissions', collect());
        $access = app(EmployeeLoanAccess::class);
        $this->assertTrue($access->canDisburse($this->actor));
        $loan = $this->disburse($this->requestLoan());
        $this->assertSame('active', $loan->status);
        $this->assertSame($this->actor->id, (int) $loan->approved_by);
        $this->assertSame('300000.00', $loan->remaining_balance);
    }

    private function directRepayment(EmployeeLoan $loan, array $overrides = []): EmployeeLoanPayment
    {
        return $this->loans->repay($this->actor, $loan, array_replace([
            'request_id' => (string) Str::uuid(), 'amount' => '100000.00',
            'payment_date' => '2026-09-15',
            'payment_account_id' => AccountingAccount::where('code', '1110')->value('id'),
            'reference' => 'MANUAL-REPAYMENT',
        ], $overrides));
    }

    public function test_employee_can_repay_without_a_salary_and_journal_credits_receivable(): void
    {
        EmployeeSalary::query()->delete();
        $loan = $this->disburse($this->requestLoan());
        $payment = $this->directRepayment($loan);
        $this->assertSame('200000.00', $loan->fresh()->remaining_balance);
        $entry = AccountingJournalEntry::where('sync_key', 'employee-loans:repayment:'.$payment->id)->with('lines.account')->firstOrFail();
        $this->assertSame('employee_loan_repayment', $entry->entry_type);
        $this->assertSame('100000.00', $entry->lines->firstWhere('account.code', '1110')->debit);
        $this->assertSame('100000.00', $entry->lines->firstWhere('account.code', '1145')->credit);
        $this->assertSame($entry->total_debit, $entry->total_credit);
        $this->assertSame(0, EmployeeLoanRepayment::count());
        $this->directRepayment($loan, ['amount' => '200000.00']);
        $this->assertSame('completed', $loan->fresh()->status);
        $this->assertSame('0.00', $loan->fresh()->remaining_balance);
    }

    public function test_direct_repayments_offset_the_monthly_payroll_installment(): void
    {
        $loan = $this->disburse($this->requestLoan());
        $this->directRepayment($loan, ['amount' => '40000.00']);
        $run = $this->calculate();
        $this->assertSame('60000.00', $run->total_deductions);
        $this->approve($run);
        $this->assertSame('200000.00', $loan->fresh()->remaining_balance);
        $nextMonth = $this->calculate(10);
        $this->assertSame('100000.00', $nextMonth->total_deductions);
    }

    public function test_fully_paid_monthly_installment_is_not_deducted_again_through_payroll(): void
    {
        $loan = $this->disburse($this->requestLoan());
        $this->directRepayment($loan);
        $run = $this->approve($this->calculate());
        $this->assertSame('0.00', $run->total_deductions);
        $this->assertSame('750000.00', $run->total_net);
        $this->assertSame('200000.00', $loan->fresh()->remaining_balance);
    }

    public function test_direct_repayment_requires_recalculation_of_a_pending_payroll(): void
    {
        $loan = $this->disburse($this->requestLoan());
        $run = $this->calculate();
        $this->directRepayment($loan);
        try {
            $this->approve($run);
            $this->fail('Payroll used an outdated loan deduction');
        } catch (ValidationException) {
            $this->assertSame('200000.00', $loan->fresh()->remaining_balance);
            $this->assertSame(0, EmployeeLoanRepayment::count());
        }
    }

    public function test_direct_repayment_retries_do_not_duplicate_and_changed_requests_are_rejected(): void
    {
        $loan = $this->disburse($this->requestLoan());
        $requestId = (string) Str::uuid();
        $payment = $this->directRepayment($loan, ['request_id' => $requestId, 'amount' => '300000.00']);
        $retry = $this->directRepayment($loan, ['request_id' => $requestId, 'amount' => '300000.00']);
        $this->assertSame($payment->id, $retry->id);
        $this->assertSame(1, EmployeeLoanPayment::count());
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame('0.00', $loan->fresh()->remaining_balance);
        $this->expectException(ValidationException::class);
        $this->directRepayment($loan, ['request_id' => $requestId, 'amount' => '200000.00']);
    }

    public function test_direct_repayment_rejects_overpayments_and_pending_requests(): void
    {
        $loan = $this->requestLoan();
        try {
            $this->directRepayment($loan);
            $this->fail('Undisbursed loan accepted repayment');
        } catch (ValidationException) {
            $this->assertSame(0, EmployeeLoanPayment::count());
        }
        $loan = $this->disburse($loan);
        $this->expectException(ValidationException::class);
        $this->directRepayment($loan, ['amount' => '300000.01']);
    }

    public function test_closed_accounting_period_rolls_back_a_direct_repayment(): void
    {
        $loan = $this->disburse($this->requestLoan());
        app(AccountingJournalService::class)->resolveOrCreateOpenPeriodForDate(1, '2026-09-15', 1)->forceFill(['status' => 'closed'])->save();
        try {
            $this->directRepayment($loan);
            $this->fail('Closed period accepted direct repayment');
        } catch (ValidationException) {
            $this->assertSame(0, EmployeeLoanPayment::count());
            $this->assertSame('300000.00', $loan->fresh()->remaining_balance);
            $this->assertSame(1, AccountingJournalEntry::count());
        }
    }

    public function test_repayment_permission_does_not_grant_approval_and_branch_limits_apply(): void
    {
        $loan = $this->disburse($this->requestLoan());
        $employee = User::findOrFail(2)->setRelation('business', $this->actor->business)
            ->setRelation('permissions', collect([new Permission(['name' => 'record_employee_loan_repayments'])]))
            ->setRelation('managedBranches', collect());
        $access = app(EmployeeLoanAccess::class);
        $this->assertTrue($access->canRepay($employee));
        $this->assertTrue($access->canView($employee));
        $this->assertFalse($access->canDisburse($employee));
        $employee->branch_id = 11;
        $employee->syncOriginalAttribute('branch_id');
        $this->expectException(HttpException::class);
        $this->loans->repay($employee, $loan, [
            'request_id' => (string) Str::uuid(), 'amount' => '10.00',
            'payment_date' => '2026-09-15', 'payment_account_id' => AccountingAccount::where('code', '1110')->value('id'),
        ]);
    }

    public function test_direct_repayment_rejects_invalid_dates_amounts_and_receiving_accounts(): void
    {
        $loan = $this->disburse($this->requestLoan());
        foreach ([
            ['amount' => '0.00'], ['amount' => '-1.00'], ['amount' => '1.001'],
            ['payment_date' => '2026-08-19'], ['payment_date' => now()->addDay()->toDateString()],
            ['payment_account_id' => AccountingAccount::where('code', '1140')->value('id')],
        ] as $data) {
            try {
                $this->directRepayment($loan, $data);
                $this->fail('Invalid repayment accepted');
            } catch (ValidationException) {
                $this->assertSame('300000.00', $loan->fresh()->remaining_balance);
                $this->assertSame(0, EmployeeLoanPayment::count());
            }
        }
    }
    public function test_saving_staff_hr_permissions_enables_the_hr_sidebar_for_that_staff(): void
    {
        Schema::create('branch_user', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
        app(\App\Services\Tenant\Hr\PayrollAccess::class)->ensurePermissionsExist();
        $hrNames = array_diff(
            array_keys(\App\Services\Tenant\Hr\PayrollAccess::HR_PERMISSIONS),
            array_keys(\App\Services\Tenant\Hr\EmployeeLoanAccess::PERMISSIONS)
        );
        $permissionIds = Permission::whereIn('name', $hrNames)->pluck('id')->all();
        $staff = User::findOrFail(2);
        $request = \Illuminate\Http\Request::create('/tenant/staff/2', 'PUT', [
            'name' => $staff->name, 'email' => 'staff@example.test', 'role' => 'manager',
            'status' => 'active', 'branch_id' => 10, 'branch_ids' => [10], 'permissions' => $permissionIds,
        ]);
        $this->actingAs($this->actor);
        app(\App\Http\Controllers\Tenant\StaffController::class)->update($request, $staff);
        $staff = $staff->fresh('permissions');
        $this->assertEqualsCanonicalizing($hrNames, $staff->permissions->pluck('name')->all());
        $business = $this->actor->business->forceFill(['type' => 'pos'])
            ->setRelation('settings', null)->setRelation('category', null)
            ->setRelation('branches', \App\Models\Branch::all());
        $staff->setRelation('business', $business)->setRelation('managedBranches', \App\Models\Branch::all());
        $this->actingAs($staff);
        $this->app['request']->setLaravelSession($this->app['session']->driver());
        $html = view('layouts.partials.business.sidebar')->render();
        $this->assertStringContainsString('sidebar-hr-group', $html);
        $this->assertStringContainsString(route('tenant.hr.salaries.index'), $html);
        $this->assertStringContainsString(route('tenant.hr.payroll.index'), $html);
    }

    public function test_staff_without_loan_permissions_can_only_read_their_own_requests(): void
    {
        $own = $this->requestLoan(['reason' => 'My education request']);
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Previous Branch']);
        $own->update(['branch_id' => 11]);
        DB::table('users')->insert([
            'id' => 3, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Other Employee',
            'email' => 'other@example.test', 'role' => 'seller', 'status' => 'active',
        ]);
        $other = $this->requestLoan(['user_id' => 3, 'reason' => 'Another employee private request']);
        $viewer = User::findOrFail(2)->setRelation('business', $this->actor->business)
            ->setRelation('permissions', collect())->setRelation('managedBranches', collect());
        $this->actingAs($viewer)->withoutMiddleware([
            CheckSubscription::class, EnsureHasBranch::class, EnforceProductSalesPermissions::class,
            SetBusinessTimezone::class, SetLocale::class,
        ]);
        $directory = sys_get_temp_dir().'/stockflow-own-loan-views-'.uniqid();
        mkdir($directory.'/layouts', 0700, true);
        file_put_contents($directory.'/layouts/business.blade.php', "@yield('content')");
        $this->app['view']->getFinder()->prependLocation($directory);
        try {
            $this->get(route('tenant.hr.loans.index'))->assertOk()
                ->assertViewHas('ownOnly', true)
                ->assertViewHas('loans', fn ($loans) => $loans->pluck('id')->all() === [$own->id])
                ->assertSee(__('hr.my_loan_requests'))->assertDontSee(__('hr.loan_new'));
            $this->get(route('tenant.hr.loans.index', ['user_id' => 3]))->assertOk()
                ->assertViewHas('loans', fn ($loans) => $loans->isEmpty());
            $this->get(route('tenant.hr.loans.show', $own))->assertOk()->assertSee('My education request')
                ->assertDontSee(__('hr.loan_approve_disburse'))->assertDontSee('id="loan-repayment"', false);
            $this->getJson(route('tenant.hr.loans.show', $other))->assertForbidden();
            $this->getJson(route('tenant.accounting.employee-loans.index'))->assertForbidden();
            $this->getJson(route('tenant.accounting.employee-loans.show', $own))->assertForbidden();
            $this->getJson(route('tenant.hr.loans.create'))->assertForbidden();
            $this->postJson(route('tenant.hr.loans.store'), [])->assertForbidden();
            $this->postJson(route('tenant.accounting.employee-loans.disburse', $own), [])->assertForbidden();
            $this->postJson(route('tenant.accounting.employee-loans.reject', $own), [])->assertForbidden();
            $this->postJson(route('tenant.accounting.employee-loans.repayments.store', $own), [])->assertForbidden();
            $this->postJson(route('tenant.accounting.employee-loans.permissions.update'), [])->assertForbidden();
        } finally {
            unlink($directory.'/layouts/business.blade.php');
            rmdir($directory.'/layouts');
            rmdir($directory);
        }
    }

    public function test_personal_loan_view_does_not_allow_customers_or_other_tenants(): void
    {
        $access = app(EmployeeLoanAccess::class);
        $viewer = User::findOrFail(2)->setRelation('business', $this->actor->business)
            ->setRelation('permissions', collect());
        $this->assertTrue($access->canViewOwn($viewer));
        $viewer->role = 'customer';
        $this->assertFalse($access->canViewOwn($viewer));
        $viewer->role = 'manager';
        $loan = $this->requestLoan();
        $viewer->business_id = 2;
        $request = Request::create('/tenant/hr/loans/'.$loan->id, 'GET');
        $request->setUserResolver(fn () => $viewer);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('tenant.hr.loans.show'));
        $this->expectException(HttpException::class);
        app(EmployeeLoanController::class)->show($request, $loan, $access, $this->loans);
    }

    public function test_loan_interest_posts_receivable_and_interest_income_on_disbursement_and_active_update(): void
    {
        $loan = $this->requestLoan(['principal_amount' => '300000.00', 'interest_rate' => '10.00', 'monthly_installment' => '110000.00']);
        $this->assertSame('10.00', (string) $loan->interest_rate);
        $this->assertSame('30000.00', (string) $loan->interest_amount);
        $this->assertSame('330000.00', (string) $loan->total_payable);

        $loan = $this->disburse($loan);
        $this->assertSame('330000.00', (string) $loan->remaining_balance);
        $entry = AccountingJournalEntry::where('sync_key', 'employee-loans:disbursement:'.$loan->id)->with('lines.account')->firstOrFail();
        $this->assertSame('330000.00', (string) $entry->lines->firstWhere('account.code', '1145')->debit);
        $this->assertSame('300000.00', (string) $entry->lines->firstWhere('account.code', '1110')->credit);
        $this->assertSame('30000.00', (string) $entry->lines->firstWhere('account.code', '4210')->credit);

        // Updating interest on an active loan adjusts remaining balance and posts interest journal
        $updated = $this->loans->updateInterest($this->actor, $loan, [
            'interest_rate' => '15.00',
            'monthly_installment' => '115000.00',
        ]);
        $this->assertSame('45000.00', (string) $updated->interest_amount);
        $this->assertSame('345000.00', (string) $updated->total_payable);
        $this->assertSame('345000.00', (string) $updated->remaining_balance);
    }
}
