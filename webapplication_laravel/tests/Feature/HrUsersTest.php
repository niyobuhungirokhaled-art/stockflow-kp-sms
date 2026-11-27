<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\EnsureHasBranch;
use App\Http\Middleware\ManagerBranchAccess;
use App\Http\Middleware\SetBusinessTimezone;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HrUsersTest extends TestCase
{
    private string $viewDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('role');
            $table->string('status')->default('active');
            $table->timestamps();
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('business_id');
        });
        Schema::create('employee_salaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
        });
        Schema::create('sales', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('created_by'); $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('sale_no'); $table->date('sale_date');
            $table->string('sale_status')->nullable(); $table->string('payment_status')->nullable();
            foreach (['total', 'paid_amount', 'due_amount'] as $field) { $table->decimal($field, 18, 2)->default(0); }
        });
        Schema::create('customers', function (Blueprint $table) {
            $table->id(); $table->string('name');
        });
        DB::table('branches')->insert(['id' => 10, 'business_id' => 1, 'name' => 'Main Branch']);
        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => null, 'name' => 'Owner One', 'email' => 'owner@one.test', 'phone' => null, 'role' => 'business_owner', 'status' => 'active'],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Amina Seller', 'email' => 'amina@one.test', 'phone' => '0712345678', 'role' => 'seller', 'status' => 'inactive'],
            ['id' => 3, 'business_id' => 2, 'branch_id' => null, 'name' => 'Other Business User', 'email' => 'other@two.test', 'phone' => null, 'role' => 'manager', 'status' => 'active'],
            ['id' => 4, 'business_id' => 1, 'branch_id' => null, 'name' => 'System Admin', 'email' => 'system@one.test', 'phone' => null, 'role' => 'super_admin', 'status' => 'active'],
        ]);
        $this->withoutMiddleware([CheckSubscription::class, EnsureHasBranch::class, SetBusinessTimezone::class, ManagerBranchAccess::class]);
        // Render the real directory without unrelated dashboard queries.
        $this->viewDirectory = sys_get_temp_dir().'/stockflow-hr-'.uniqid();
        mkdir($this->viewDirectory.'/layouts', 0700, true);
        file_put_contents($this->viewDirectory.'/layouts/business.blade.php', "@yield('content')");
        $this->app['view']->getFinder()->prependLocation($this->viewDirectory);
        $this->actor();
    }

    protected function tearDown(): void
    {
        if (isset($this->viewDirectory)) {
            unlink($this->viewDirectory.'/layouts/business.blade.php');
            rmdir($this->viewDirectory.'/layouts');
            rmdir($this->viewDirectory);
        }
        parent::tearDown();
    }

    private function actor(string $plan = 'Enterprise', string $role = 'business_owner', array $permissions = [], string $status = 'active'): User
    {
        $subscription = (new Subscription(['status' => $status]))->setRelation('plan', new Plan(['name' => $plan]));
        $business = (new Business)->forceFill(['id' => 1, 'name' => 'Enterprise Business']);
        $business->setRelation('activeSubscription', $subscription);
        $user = User::findOrFail(1)->forceFill(['role' => $role]);
        $user->setRelation('business', $business);
        $user->setRelation('permissions', collect($permissions)->map(fn ($name) => new Permission(['name' => $name])));
        $user->setRelation('managedBranches', collect());
        $this->actingAs($user);

        return $user;
    }

    public function test_enterprise_directory_includes_owner_and_staff_only_from_the_current_business(): void
    {
        $this->get(route('tenant.hr.users.index'))->assertOk()
            ->assertSee('Owner One')->assertSee('Amina Seller')->assertSee('Main Branch')
            ->assertSee(route('tenant.staff.create'))
            ->assertSee(route('tenant.staff.edit', 2))
            ->assertSee(route('tenant.staff.destroy', 2))
            ->assertSee(__('hr.delete_confirm', ['name' => 'Amina Seller']))
            ->assertDontSee(route('tenant.staff.edit', 1))
            ->assertDontSee(route('tenant.staff.destroy', 1))
            ->assertDontSee('Other Business User')->assertDontSee('System Admin')
            ->assertViewHas('totals', ['all' => 2, 'active' => 1, 'inactive' => 1]);
    }

    public function test_deleting_a_user_from_hr_returns_to_the_directory(): void
    {
        $response = $this->delete(route('tenant.staff.destroy', 2), ['return_to' => 'hr_users']);

        $response->assertRedirect(route('tenant.hr.users.index'))
            ->assertSessionHas('success', __('messages.staff_deleted_successfully'));
        $this->assertDatabaseMissing('users', ['id' => 2]);
    }

    public function test_non_enterprise_expired_and_missing_subscriptions_cannot_open_hr(): void
    {
        foreach (['Basic', 'Professional'] as $plan) {
            $this->actor($plan);
            $this->getJson(route('tenant.hr.users.index'))->assertForbidden();
        }
        $this->actor(status: 'expired');
        $this->getJson(route('tenant.hr.users.index'))->assertForbidden();
        $user = $this->actor();
        $user->business->setRelation('activeSubscription', null);
        $this->getJson(route('tenant.hr.users.index'))->assertForbidden();
    }

    public function test_staff_need_manage_users_permission_even_on_enterprise(): void
    {
        $this->actor(role: 'manager');
        $this->getJson(route('tenant.hr.users.index'))->assertForbidden();
        $this->actor(role: 'manager', permissions: ['manage_users']);
        $this->get(route('tenant.hr.users.index'))->assertOk();
        $this->actor(plan: 'Professional', role: 'manager', permissions: ['manage_users']);
        $this->getJson(route('tenant.hr.users.index'))->assertForbidden();
    }

    public function test_search_role_and_status_filters_are_scoped_to_the_business(): void
    {
        $this->get(route('tenant.hr.users.index', ['search' => '071234', 'role' => 'seller', 'status' => 'inactive']))
            ->assertOk()->assertSee('Amina Seller')->assertDontSee('Owner One')
            ->assertViewHas('users', fn ($users) => $users->total() === 1);
        $this->get(route('tenant.hr.users.index', ['search' => 'other@two.test']))
            ->assertOk()->assertDontSee('Other Business User')->assertSee(__('hr.empty'));
        $this->get(route('tenant.hr.users.index', ['status' => 'invalid']))->assertSessionHasErrors('status');
    }

    public function test_pagination_preserves_search_filters(): void
    {
        for ($i = 10; $i < 35; $i++) {
            DB::table('users')->insert(['business_id' => 1, 'name' => 'Member '.$i, 'email' => $i.'@one.test', 'role' => 'seller', 'status' => 'active']);
        }
        $this->get(route('tenant.hr.users.index', ['search' => 'Member', 'page' => 2]))
            ->assertOk()->assertViewHas('users', fn ($users) => $users->total() === 25 && $users->count() === 5)
            ->assertSee('search=Member');
    }

    public function test_profile_rejects_other_businesses_super_admins_and_unauthorized_viewers(): void
    {
        $this->get(route('tenant.hr.users.show', 3))->assertNotFound();
        $this->get(route('tenant.hr.users.show', 4))->assertNotFound();
        $this->actor(role: 'manager');
        $this->getJson(route('tenant.hr.users.show', 2))->assertForbidden();
        $this->actor(plan: 'Professional');
        $this->getJson(route('tenant.hr.users.show', 2))->assertForbidden();
    }

    public function test_directory_links_to_profile_and_manage_users_does_not_grant_financial_access(): void
    {
        $this->actor(role: 'manager', permissions: ['manage_users']);
        $this->get(route('tenant.hr.users.index'))->assertSee(route('tenant.hr.users.show', 2));
        $this->get(route('tenant.hr.users.show', 2))->assertOk()->assertSee('Amina Seller')
            ->assertSee('0712345678')->assertSee('Main Branch')
            ->assertViewHas('currentSalary', null)->assertViewHas('payrollItems', null)
            ->assertViewHas('loans', null)->assertDontSee(__('hr.current_salary'));
    }

    private function createProfileFinancialTables(): void
    {
        Schema::table('employee_salaries', function (Blueprint $table) {
            $table->unsignedBigInteger('business_id')->default(1);
            foreach (['basic_salary', 'house_allowance', 'transport_allowance', 'other_allowance'] as $field) {
                $table->decimal($field, 18, 2)->default(0);
            }
            $table->string('payment_frequency')->default('monthly');
            $table->string('status')->default('active');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
        });
        Schema::create('employee_salary_items', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('salary_id');
            $table->string('type_name'); $table->string('type_kind'); $table->decimal('amount', 18, 2);
        });
        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id(); $table->date('start_date'); $table->date('end_date');
        });
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('payroll_period_id');
            $table->string('run_number'); $table->string('status');
        });
        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id'); $table->unsignedBigInteger('payroll_run_id'); $table->unsignedBigInteger('payroll_period_id');
            foreach (['basic_salary', 'total_allowances', 'gross_salary', 'total_deductions', 'net_salary', 'employer_contributions'] as $field) {
                $table->decimal($field, 18, 2)->default(0);
            }
        });
        Schema::create('payroll_item_components', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('payroll_item_id'); $table->string('name'); $table->decimal('amount', 18, 2);
        });
        Schema::create('payroll_payments', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('payroll_item_id');
            $table->unsignedBigInteger('payment_account_id'); $table->date('payment_date');
            $table->string('payment_method'); $table->string('reference'); $table->decimal('amount', 18, 2);
        });
        Schema::create('accounting_accounts', function (Blueprint $table) {
            $table->id(); $table->string('code'); $table->string('name');
        });
        Schema::create('employee_loans', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id'); $table->string('kind'); $table->string('status'); $table->date('start_date');
            foreach (['principal_amount', 'monthly_installment', 'remaining_balance'] as $field) {
                $table->decimal($field, 18, 2);
            }
        });
    }

    private function seedProfileFinances(): void
    {
        $this->createProfileFinancialTables();
        DB::table('employee_salaries')->insert([
            ['id' => 1, 'user_id' => 2, 'basic_salary' => 750000, 'effective_from' => '2020-01-01', 'effective_to' => '2020-12-31'],
            ['id' => 2, 'user_id' => 2, 'basic_salary' => 850000, 'effective_from' => '2021-01-01', 'effective_to' => null],
            ['id' => 3, 'user_id' => 2, 'basic_salary' => 990000, 'effective_from' => '2099-01-01', 'effective_to' => null],
        ]);
        DB::table('employee_salary_items')->insert(['salary_id' => 2, 'type_name' => 'NHIF', 'type_kind' => 'deduction', 'amount' => 506.67]);
        DB::table('payroll_periods')->insert(['id' => 1, 'start_date' => '2026-11-01', 'end_date' => '2026-11-30']);
        foreach (['paid', 'draft', 'cancelled'] as $index => $status) {
            $id = $index + 1;
            DB::table('payroll_runs')->insert(['id' => $id, 'business_id' => 1, 'payroll_period_id' => 1, 'run_number' => 'RUN-'.$id, 'status' => $status]);
            DB::table('payroll_items')->insert(['id' => $id, 'business_id' => 1, 'user_id' => 2, 'branch_id' => 10, 'payroll_run_id' => $id, 'payroll_period_id' => 1, 'gross_salary' => 850000, 'total_deductions' => 506.67, 'net_salary' => 849493.33]);
        }
        DB::table('accounting_accounts')->insert(['id' => 1, 'code' => '1110', 'name' => 'Cash on Hand']);
        DB::table('payroll_payments')->insert(['business_id' => 1, 'payroll_item_id' => 1, 'payment_account_id' => 1, 'payment_date' => '2026-11-12', 'payment_method' => 'cash', 'reference' => 'PAY-001', 'amount' => 849493.33]);
        DB::table('employee_loans')->insert(['business_id' => 1, 'user_id' => 2, 'branch_id' => 10, 'kind' => 'loan', 'status' => 'active', 'start_date' => '2026-11-01', 'principal_amount' => 50000, 'monthly_installment' => 10000, 'remaining_balance' => 40000]);
    }

    public function test_owner_profile_shows_effective_salary_payroll_payments_and_loans(): void
    {
        $this->seedProfileFinances();
        $this->get(route('tenant.hr.users.show', 2))->assertOk()
            ->assertViewHas('currentSalary', fn ($salary) => $salary->id === 2 && $salary->net_salary === '849493.33')
            ->assertViewHas('salaryHistory', fn ($history) => $history->total() === 3)
            ->assertViewHas('payrollSummary', fn ($summary) => (string) $summary['gross'] === '850000'
                && $summary['outstanding'] === '0.00')
            ->assertSee('NHIF')->assertSee('Cash on Hand')->assertSee('PAY-001')
            ->assertSee('849,493.33')->assertSee('40,000.00')->assertSee('RUN-2')->assertSee('RUN-3');
    }

    public function test_profile_without_financial_records_renders_empty_states(): void
    {
        $this->createProfileFinancialTables();
        $this->get(route('tenant.hr.users.show', 2))->assertOk()
            ->assertSee(__('hr.profile_no_current_salary'))
            ->assertSee(__('hr.profile_no_salary_history'))
            ->assertSee(__('hr.profile_no_payroll'))->assertSee(__('hr.loan_empty'))
            ->assertViewHas('payrollSummary', fn ($summary) => $summary['outstanding'] === '0.00');
    }

    public function test_salary_permission_does_not_expose_payroll_loans_or_salary_history(): void
    {
        $this->seedProfileFinances();
        $actor = $this->actor(role: 'manager', permissions: ['manage_users', 'view_employee_salaries']);
        $actor->forceFill(['branch_id' => 10]);
        $this->get(route('tenant.hr.users.show', 2))->assertOk()->assertSee('NHIF')
            ->assertViewHas('currentSalary', fn ($salary) => $salary?->id === 2)
            ->assertViewHas('salaryHistory', null)->assertViewHas('payrollItems', null)
            ->assertViewHas('loans', null)->assertDontSee('PAY-001')->assertDontSee('RUN-1');
    }

    public function test_profile_financial_permissions_respect_branch_and_salary_history_access(): void
    {
        $this->seedProfileFinances();
        $actor = $this->actor(role: 'manager', permissions: ['manage_users', 'view_employee_salaries', 'view_payroll', 'view_employee_loans']);
        $this->get(route('tenant.hr.users.show', 2))->assertOk()
            ->assertViewHas('currentSalary', null)
            ->assertViewHas('payrollItems', fn ($items) => $items->total() === 0)
            ->assertViewHas('loans', fn ($loans) => $loans->total() === 0)->assertDontSee('PAY-001');
        $actor->forceFill(['branch_id' => 10]);
        $this->get(route('tenant.hr.users.show', 2))->assertOk()
            ->assertViewHas('currentSalary', fn ($salary) => $salary?->id === 2)
            ->assertViewHas('salaryHistory', null)->assertDontSee(__('hr.salary_history'));
    }

    private function seedProfileSales(): void
    {
        foreach ([
            [1, 1, 10, 2, '2026-11-01', 'completed', 'partial', 600, 400, 200],
            [2, 1, 10, 1, '2026-11-01', 'completed', 'paid', 400, 400, 0],
            [3, 1, 10, 2, '2026-11-02', 'proforma', 'proforma', 9000, 0, 9000],
            [4, 2, 10, 2, '2026-11-01', 'completed', 'paid', 9000, 9000, 0],
            [5, 1, 20, 2, '2026-11-03', 'completed', 'paid', 1000, 1000, 0],
            [6, 1, 10, 2, '2026-10-01', 'completed', 'paid', 200, 200, 0],
            [7, 1, 10, 2, '2026-11-01', 'cancelled', 'paid', 9000, 9000, 0],
            [8, 1, 10, 2, '2026-11-01', null, 'proforma', 9000, 9000, 0],
            [9, 1, 10, 2, '2026-11-01', 'draft', 'due', 9000, 0, 9000],
            // Fully returned invoices have already been reduced to zero by SaleService.
            [10, 1, 10, 2, '2026-11-01', 'completed', 'returned', 0, 0, 0],
        ] as [$id, $business, $branch, $creator, $date, $status, $payment, $total, $paid, $due]) {
            DB::table('sales')->insert(['id' => $id, 'business_id' => $business, 'branch_id' => $branch,
                'created_by' => $creator, 'sale_no' => 'SALE-'.$id, 'sale_date' => $date,
                'sale_status' => $status, 'payment_status' => $payment, 'total' => $total, 'paid_amount' => $paid, 'due_amount' => $due]);
        }
    }

    public function test_profile_sales_totals_use_creator_business_dates_and_completed_invoices(): void
    {
        $this->createProfileFinancialTables();
        $this->seedProfileSales();
        $this->get(route('tenant.hr.users.show', ['user' => 2, 'sales_from' => '2026-11-01', 'sales_to' => '2026-11-02']))
            ->assertOk()->assertSee('60.00%')->assertSee('SALE-1')->assertSee('SALE-10')
            ->assertSee(__('hr.profile_view_all_sales'))->assertSee('created_by=2')
            ->assertSee('start_date=2026-11-01')->assertSee('end_date=2026-11-02')
            ->assertDontSee('SALE-2</a>', false)->assertDontSee('SALE-3</a>', false)
            ->assertViewHas('salesSummary', fn ($summary) => $summary->transactions === 2
                && (float) $summary->total === 600.0 && (float) $summary->paid === 400.0 && (float) $summary->due === 200.0)
            ->assertViewHas('salesHistory', fn ($history) => $history->pluck('id')->all() === [10, 1]);
    }

    public function test_profile_sales_require_report_permission_and_restrict_branch_totals_and_share(): void
    {
        $this->seedProfileSales();
        $actor = $this->actor(role: 'manager', permissions: ['manage_users']);
        $this->get(route('tenant.hr.users.show', 2))->assertOk()
            ->assertViewHas('salesSummary', null)->assertDontSee('SALE-1');
        $actor = $this->actor(role: 'manager', permissions: ['manage_users', 'view_sales_reports']);
        $actor->forceFill(['branch_id' => 10]);
        $this->get(route('tenant.hr.users.show', ['user' => 2, 'sales_from' => '2026-11-01']))
            ->assertOk()->assertSee('60.00%')
            ->assertViewHas('salesHistory', fn ($history) => $history->total() === 2)
            ->assertViewHas('canOpenSales', false);
        $actor->forceFill(['branch_id' => null]);
        $this->get(route('tenant.hr.users.show', 2))->assertOk()
            ->assertViewHas('salesHistory', fn ($history) => $history->total() === 0)
            ->assertViewHas('salesSummary', fn ($summary) => $summary->share === 0);
    }

    public function test_profile_sales_support_end_date_only_and_reject_invalid_date_ranges(): void
    {
        $this->createProfileFinancialTables();
        $this->seedProfileSales();
        $this->get(route('tenant.hr.users.show', ['user' => 2, 'sales_to' => '2026-10-31']))->assertOk()
            ->assertViewHas('salesHistory', fn ($history) => $history->pluck('id')->all() === [6]);
        $this->get(route('tenant.hr.users.show', ['user' => 2, 'sales_from' => '2026-11-02', 'sales_to' => '2026-11-01']))
            ->assertSessionHasErrors('sales_to');
    }
}
