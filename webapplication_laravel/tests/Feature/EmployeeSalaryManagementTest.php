<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\EnsureHasBranch;
use App\Http\Middleware\EnforceProductSalesPermissions;
use App\Http\Middleware\ManagerBranchAccess;
use App\Models\Branch;
use App\Models\Business;
use App\Models\EmployeeSalary;
use App\Models\EmployeeSalaryItem;
use App\Models\SalaryType;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmployeeSalaryManagementTest extends TestCase
{
    private string $viewDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        DB::table('businesses')->insert([
            ['id' => 1, 'name' => 'Business One'],
            ['id' => 2, 'name' => 'Business Two'],
        ]);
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
            ['id' => 1, 'business_id' => 1, 'branch_id' => null, 'name' => 'Owner One', 'email' => 'owner@one.test', 'phone' => null, 'job_title' => null, 'role' => 'business_owner', 'status' => 'active'],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Amina Seller', 'email' => 'amina@one.test', 'phone' => null, 'job_title' => 'Cashier', 'role' => 'seller', 'status' => 'active'],
            ['id' => 3, 'business_id' => 1, 'branch_id' => 10, 'name' => 'HR Manager', 'email' => 'hr@one.test', 'phone' => null, 'job_title' => null, 'role' => 'manager', 'status' => 'active'],
            ['id' => 4, 'business_id' => 2, 'branch_id' => 20, 'name' => 'Other Seller', 'email' => 'seller@two.test', 'phone' => null, 'job_title' => null, 'role' => 'seller', 'status' => 'active'],
        ]);
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
        });
        DB::table('branches')->insert([
            ['id' => 10, 'business_id' => 1, 'name' => 'Main Branch'],
            ['id' => 11, 'business_id' => 1, 'name' => 'Second Branch'],
            ['id' => 20, 'business_id' => 2, 'name' => 'Other Branch'],
        ]);
        Schema::create('branch_user', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id');
        });
        (require database_path('migrations/2026_11_10_110000_create_employee_salaries_table.php'))->up();
        (require database_path('migrations/2026_11_10_110200_create_salary_types_and_items_tables.php'))->up();

        $this->withoutMiddleware([
            CheckSubscription::class,
            EnsureHasBranch::class,
            EnforceProductSalesPermissions::class,
            ManagerBranchAccess::class,
        ]);

        $this->viewDirectory = sys_get_temp_dir().'/stockflow-salaries-'.uniqid();
        mkdir($this->viewDirectory.'/layouts', 0700, true);
        file_put_contents($this->viewDirectory.'/layouts/business.blade.php', "@yield('content')");
        $this->app['view']->getFinder()->prependLocation($this->viewDirectory);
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

    private function actor(int $id = 1, array $permissions = [], string $planName = 'Enterprise'): User
    {
        $user = User::findOrFail($id);
        $business = (new Business)->forceFill(['id' => $user->business_id, 'name' => 'Business']);
        $subscription = (new Subscription(['status' => 'active']))
            ->setRelation('plan', new Plan(['name' => $planName]));
        $business->setRelation('activeSubscription', $subscription)->setRelation('settings', null);
        $user->setRelation('business', $business);
        $user->setRelation('permissions', collect($permissions)->map(
            fn ($name) => (new Permission)->forceFill(['name' => $name])
        ));
        $this->actingAs($user);

        return $user;
    }

    private function salaryData(array $overrides = []): array
    {
        return array_merge([
            'employee_id' => 2,
            'basic_salary' => '100000.00',
            'house_allowance' => '25000.00',
            'transport_allowance' => '10000.00',
            'other_allowance' => '5000.00',
            'payment_frequency' => 'monthly',
            'effective_from' => '2026-01-01',
            'effective_to' => null,
            'status' => 'active',
        ], $overrides);
    }

    private function createSalary(array $overrides = []): EmployeeSalary
    {
        return EmployeeSalary::create([
            ...$this->salaryData($overrides),
            'business_id' => 1,
            'user_id' => 2,
            'created_by' => 1,
        ]);
    }

    public function test_business_owner_can_create_salary_profile(): void
    {
        $this->actor();

        $this->post(route('tenant.hr.salaries.store'), $this->salaryData())
            ->assertRedirect();

        $this->assertDatabaseHas('employee_salaries', [
            'business_id' => 1,
            'user_id' => 2,
            'basic_salary' => '100000.00',
            'created_by' => 1,
        ]);
    }

    public function test_authorized_hr_user_can_create_salary_but_manage_users_is_not_enough(): void
    {
        $this->actor(3, ['manage_employee_salaries']);

        $this->post(route('tenant.hr.salaries.store'), $this->salaryData())
            ->assertRedirect();
        $this->assertDatabaseHas('employee_salaries', ['user_id' => 2, 'created_by' => 3]);

        $this->actor(3, ['manage_users']);
        $this->getJson(route('tenant.hr.salaries.index'))->assertForbidden();
    }

    public function test_unauthorized_user_cannot_view_salary_records(): void
    {
        $this->actor(3, ['manage_users']);

        $this->getJson(route('tenant.hr.salaries.index'))->assertForbidden();
    }

    public function test_salary_details_are_tenant_scoped(): void
    {
        $salary = EmployeeSalary::create([
            ...$this->salaryData(),
            'business_id' => 2,
            'user_id' => 4,
            'created_by' => 4,
        ]);
        $this->actor();

        $this->getJson(route('tenant.hr.salaries.show', $salary))->assertNotFound();
    }

    public function test_overlapping_salary_periods_are_rejected(): void
    {
        $this->actor();
        $this->post(route('tenant.hr.salaries.store'), $this->salaryData())->assertRedirect();

        $this->postJson(route('tenant.hr.salaries.store'), $this->salaryData([
            'effective_from' => '2026-01-01',
            'basic_salary' => '110000.00',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('effective_from');

        $this->assertDatabaseCount('employee_salaries', 1);
    }

    public function test_end_date_cannot_precede_start_date(): void
    {
        $this->actor();

        $this->postJson(route('tenant.hr.salaries.store'), $this->salaryData([
            'effective_from' => '2026-03-10',
            'effective_to' => '2026-03-09',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('effective_to');
    }

    public function test_salary_change_ends_previous_record_and_preserves_history(): void
    {
        $this->actor();
        $salary = $this->createSalary();

        $this->put(route('tenant.hr.salaries.update', $salary), $this->salaryData([
            'effective_from' => '2026-02-01',
            'basic_salary' => '120000.00',
        ]))->assertRedirect();

        $previous = EmployeeSalary::findOrFail($salary->id);
        $current = EmployeeSalary::where('user_id', 2)->where('id', '!=', $salary->id)->firstOrFail();
        $this->assertSame('2026-01-01', $previous->effective_from->toDateString());
        $this->assertSame('2026-01-31', $previous->effective_to->toDateString());
        $this->assertSame('active', $previous->status);
        $this->assertSame('100000.00', $previous->basic_salary);
        $this->assertSame('2026-02-01', $current->effective_from->toDateString());
        $this->assertNull($current->effective_to);
        $this->assertSame('120000.00', $current->basic_salary);
    }

    public function test_salary_change_can_save_with_the_same_or_an_earlier_start_date(): void
    {
        $this->actor();
        $salary = $this->createSalary(['effective_from' => '2026-08-01']);

        foreach (['2026-08-01', '2026-07-01'] as $effectiveFrom) {
            $this->put(route('tenant.hr.salaries.update', $salary), $this->salaryData([
                'effective_from' => $effectiveFrom,
                'basic_salary' => '30000.00',
            ]))->assertSessionHasNoErrors()
                ->assertRedirect(route('tenant.hr.salaries.show', $salary));

            $salary->refresh();
            $this->assertSame($effectiveFrom, $salary->effective_from->toDateString());
            $this->assertSame('30000.00', $salary->basic_salary);
            $this->assertNull($salary->effective_to);
            $this->assertDatabaseCount('employee_salaries', 1);
        }
    }

    public function test_backdated_salary_correction_closes_the_preceding_period(): void
    {
        $this->actor();
        $previous = $this->createSalary(['effective_to' => '2026-07-31']);
        $salary = $this->createSalary(['effective_from' => '2026-08-01']);

        $this->put(route('tenant.hr.salaries.update', $salary), $this->salaryData([
            'effective_from' => '2026-07-01',
            'basic_salary' => '30000.00',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('2026-06-30', $previous->fresh()->effective_to->toDateString());
        $this->assertSame('100000.00', $previous->fresh()->basic_salary);
        $this->assertSame('2026-07-01', $salary->fresh()->effective_from->toDateString());
        $this->assertDatabaseCount('employee_salaries', 2);
    }

    public function test_january_salary_can_be_saved_before_intermediate_salary_history(): void
    {
        $this->actor();
        $intermediate = $this->createSalary([
            'effective_from' => '2026-03-01',
            'effective_to' => '2026-07-31',
        ]);
        $salary = $this->createSalary(['effective_from' => '2026-08-01']);

        $this->put(route('tenant.hr.salaries.update', $salary), $this->salaryData([
            'effective_from' => '2026-01-22',
            'basic_salary' => '30000.00',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $january = EmployeeSalary::whereDate('effective_from', '2026-01-22')->firstOrFail();
        $this->assertSame('30000.00', $january->basic_salary);
        $this->assertSame('2026-02-28', $january->effective_to->toDateString());
        $this->assertSame('2026-03-01', $intermediate->fresh()->effective_from->toDateString());
        $this->assertSame('2026-08-01', $salary->fresh()->effective_from->toDateString());
        $this->assertNull($salary->fresh()->effective_to);
        $this->assertDatabaseCount('employee_salaries', 3);
    }

    public function test_backdated_change_updates_a_record_with_the_same_january_start_date(): void
    {
        $this->actor();
        $january = $this->createSalary([
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-07-31',
        ]);
        $salary = $this->createSalary(['effective_from' => '2026-08-01']);

        $this->put(route('tenant.hr.salaries.update', $salary), $this->salaryData([
            'effective_from' => '2026-01-01',
            'basic_salary' => '30000.00',
        ]))->assertSessionHasNoErrors()
            ->assertRedirect(route('tenant.hr.salaries.show', $january));

        $this->assertSame('30000.00', $january->fresh()->basic_salary);
        $this->assertSame('2026-07-31', $january->fresh()->effective_to->toDateString());
        $this->assertSame('2026-08-01', $salary->fresh()->effective_from->toDateString());
        $this->assertNull($salary->fresh()->effective_to);
        $this->assertDatabaseCount('employee_salaries', 2);
    }

    public function test_salary_correction_replaces_allowances_without_duplicates(): void
    {
        $this->actor();
        $type = SalaryType::create([
            'business_id' => 1, 'branch_id' => null, 'name' => 'Meal allowance',
            'kind' => 'addition', 'is_active' => true, 'created_by' => 1,
        ]);
        $this->post(route('tenant.hr.salaries.store'), $this->salaryData([
            'salary_items' => [$type->id => '5000.00'],
        ]))->assertSessionHasNoErrors()->assertRedirect();
        $salary = EmployeeSalary::firstOrFail();

        $this->put(route('tenant.hr.salaries.update', $salary), $this->salaryData([
            'salary_items' => [$type->id => '7000.00'],
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseCount('employee_salary_items', 1);
        $this->assertSame('147000.00', $salary->fresh()->gross_salary);

        $this->put(route('tenant.hr.salaries.update', $salary), $this->salaryData())
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseCount('employee_salary_items', 0);
        $this->assertSame('140000.00', $salary->fresh()->gross_salary);
    }

    public function test_future_salary_change_keeps_the_current_record_effective_until_its_start_date(): void
    {
        $this->actor();
        $today = now()->toDateString();
        $startOfChange = now()->addMonth()->toDateString();
        $salary = $this->createSalary(['effective_from' => $today]);

        $this->put(route('tenant.hr.salaries.update', $salary), $this->salaryData([
            'effective_from' => $startOfChange,
            'basic_salary' => '120000.00',
        ]))->assertRedirect();

        $this->assertSame($salary->id, User::findOrFail(2)->currentSalary->id);
    }

    public function test_gross_salary_uses_exact_decimal_addition(): void
    {
        $salary = new EmployeeSalary([
            'basic_salary' => '9999999999999999.99',
            'house_allowance' => '0.01',
            'transport_allowance' => '0.00',
            'other_allowance' => '0.00',
        ]);

        $this->assertSame('10000000000000000.00', $salary->gross_salary);
    }

    public function test_net_salary_uses_exact_decimal_subtraction_for_large_amounts(): void
    {
        $salary = new EmployeeSalary([
            'basic_salary' => '9999999999999999.99',
            'house_allowance' => '0.00',
            'transport_allowance' => '0.00',
            'other_allowance' => '0.00',
        ]);
        $salary->setRelation('salaryItems', collect([
            new EmployeeSalaryItem(['type_kind' => 'addition', 'amount' => '0.01']),
            new EmployeeSalaryItem(['type_kind' => 'deduction', 'amount' => '9999999999999999.98']),
        ]));

        $this->assertSame('10000000000000000.00', $salary->gross_salary);
        $this->assertSame('9999999999999999.98', $salary->salary_deductions_total);
        $this->assertSame('0.02', $salary->net_salary);
    }

    public function test_salary_amount_formatter_groups_thousands_without_float_precision_loss(): void
    {
        $this->assertSame('140,000.00', EmployeeSalary::formatAmount('140000'));
        $this->assertSame('9,999,999,999,999,999.99', EmployeeSalary::formatAmount('9999999999999999.99'));
        $this->assertSame('-1,250.50', EmployeeSalary::formatAmount('-1250.5'));
        $this->assertSame('0.00', EmployeeSalary::formatAmount('-0.00'));
    }

    public function test_company_and_branch_salary_types_are_available_to_the_employee(): void
    {
        $this->actor();
        $this->post(route('tenant.hr.salaries.types.store'), [
            'name' => 'Meal allowance',
            'kind' => 'addition',
            'branch_id' => '',
        ])->assertRedirect(route('tenant.hr.salaries.types.index'));
        $this->post(route('tenant.hr.salaries.types.store'), [
            'name' => 'Union fee',
            'kind' => 'deduction',
            'branch_id' => 10,
        ])->assertRedirect(route('tenant.hr.salaries.types.index'));

        $this->assertDatabaseCount('salary_types', 2);
        $this->get(route('tenant.hr.salaries.types.index'))
            ->assertOk()
            ->assertSee('Meal allowance')
            ->assertSee('Union fee')
            ->assertSee(__('hr.company_wide'));
        $this->getJson(route('tenant.hr.salaries.types.for-employee', 2))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Meal allowance', 'kind' => 'addition'])
            ->assertJsonFragment(['name' => 'Union fee', 'kind' => 'deduction']);

        $mealTypeId = SalaryType::where('name', 'Meal allowance')->value('id');
        $unionTypeId = SalaryType::where('name', 'Union fee')->value('id');
        $this->get(route('tenant.hr.salaries.create', ['employee_id' => 2]))
            ->assertOk()
            ->assertSee('salary_items['.$mealTypeId.']', false)
            ->assertSee('salary_items['.$unionTypeId.']', false);
    }

    public function test_branch_salary_type_managers_cannot_create_company_or_other_branch_types(): void
    {
        $this->actor();
        $this->post(route('tenant.hr.salaries.types.store'), [
            'name' => 'Company allowance',
            'kind' => 'addition',
            'branch_id' => '',
        ])->assertRedirect();

        $this->actor(3, ['manage_employee_salaries']);

        $this->postJson(route('tenant.hr.salaries.types.store'), [
            'name' => 'Meal allowance',
            'kind' => 'addition',
            'branch_id' => '',
        ])->assertForbidden();
        $this->postJson(route('tenant.hr.salaries.types.store'), [
            'name' => 'Remote branch deduction',
            'kind' => 'deduction',
            'branch_id' => 11,
        ])->assertForbidden();

        $this->post(route('tenant.hr.salaries.types.store'), [
            'name' => 'Local bonus',
            'kind' => 'addition',
            'branch_id' => 10,
        ])->assertRedirect();
        $this->get(route('tenant.hr.salaries.types.index'))
            ->assertOk()
            ->assertSee('Company allowance')
            ->assertSee(__('hr.read_only'))
            ->assertSee('Local bonus');
        $this->assertDatabaseHas('salary_types', [
            'business_id' => 1,
            'branch_id' => 10,
            'name' => 'Local bonus',
        ]);
    }

    public function test_salary_additions_and_deductions_are_saved_as_historical_snapshots(): void
    {
        $this->actor();
        $addition = SalaryType::create([
            'business_id' => 1, 'branch_id' => null, 'name' => 'Meal allowance',
            'kind' => 'addition', 'is_active' => true, 'created_by' => 1,
        ]);
        $deduction = SalaryType::create([
            'business_id' => 1, 'branch_id' => 10, 'name' => 'Union fee',
            'kind' => 'deduction', 'is_active' => true, 'created_by' => 1,
        ]);

        $this->post(route('tenant.hr.salaries.store'), $this->salaryData([
            'salary_items' => [
                $addition->id => '5000.25',
                $deduction->id => '1250.10',
            ],
        ]))->assertRedirect();

        $salary = EmployeeSalary::with('salaryItems')->firstOrFail();
        $this->assertSame('145000.25', $salary->gross_salary);
        $this->assertSame('1250.10', $salary->salary_deductions_total);
        $this->assertSame('143750.15', $salary->net_salary);
        $this->assertDatabaseHas('employee_salary_items', [
            'salary_id' => $salary->id,
            'salary_type_id' => $addition->id,
            'type_name' => 'Meal allowance',
            'type_kind' => 'addition',
            'amount' => '5000.25',
        ]);

        $addition->update(['name' => 'Renamed meal', 'kind' => 'deduction']);
        $salary->refresh()->load('salaryItems');
        $this->assertSame('145000.25', $salary->gross_salary);
        $this->assertSame('Meal allowance', $salary->salaryItems->firstWhere('salary_type_id', $addition->id)->type_name);
        $this->assertSame('addition', $salary->salaryItems->firstWhere('salary_type_id', $addition->id)->type_kind);
    }

    public function test_salary_type_from_another_business_cannot_be_applied(): void
    {
        $this->actor();
        $otherBusinessType = SalaryType::create([
            'business_id' => 2, 'branch_id' => 20, 'name' => 'Other business type',
            'kind' => 'addition', 'is_active' => true, 'created_by' => 4,
        ]);

        $this->postJson(route('tenant.hr.salaries.store'), $this->salaryData([
            'salary_items' => [$otherBusinessType->id => '100.00'],
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('salary_items');

        $this->assertDatabaseCount('employee_salaries', 0);
    }

    public function test_salary_directory_details_and_history_are_available_to_the_owner(): void
    {
        $this->actor();
        $salary = $this->createSalary([
            'effective_from' => now()->toDateString(),
        ]);

        $this->get(route('tenant.hr.salaries.index'))->assertOk()
            ->assertSee('Amina Seller')->assertSee('140,000.00');
        $this->get(route('tenant.hr.salaries.show', $salary))->assertOk()
            ->assertSee(__('hr.salary_breakdown'))->assertSee('140,000.00');
        $this->get(route('tenant.hr.salaries.history', 2))->assertOk()
            ->assertSee('Amina Seller')->assertSee('140000.00');
    }

    public function test_employees_without_salary_profiles_remain_visible_in_hr_directory(): void
    {
        $this->actor();

        $this->get(route('tenant.hr.users.index'))->assertOk()->assertSee('Amina Seller');
        $this->assertDatabaseCount('employee_salaries', 0);
    }

    public function test_employee_from_another_business_cannot_receive_salary(): void
    {
        $this->actor();

        $this->postJson(route('tenant.hr.salaries.store'), $this->salaryData([
            'employee_id' => 4,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('employee_id');

        $this->assertDatabaseCount('employee_salaries', 0);
    }

    public function test_staff_with_salary_history_cannot_be_deleted_automatically(): void
    {
        $this->actor();
        $salary = $this->createSalary();

        $this->delete(route('tenant.staff.destroy', 2))
            ->assertRedirect(route('tenant.staff.index'))
            ->assertSessionHas('error', __('hr.staff_has_salary_history'));

        $this->assertDatabaseHas('users', ['id' => 2]);
        $this->assertDatabaseHas('employee_salaries', ['id' => $salary->id]);
    }

    public function test_salary_permissions_are_registered_only_for_enterprise_plans(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->string('module')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('plan_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('permission_id');
            $table->timestamps();
        });
        DB::table('plans')->insert([
            ['id' => 1, 'name' => 'Enterprise'],
            ['id' => 2, 'name' => 'Professional'],
        ]);

        (require database_path('migrations/2026_11_10_110100_add_employee_salary_permissions.php'))->up();

        $this->assertDatabaseCount('permissions', 3);
        $this->assertDatabaseCount('plan_permissions', 3);
        $this->assertSame(
            3,
            DB::table('plan_permissions')->where('plan_id', 1)->count()
        );
        $this->assertSame(
            0,
            DB::table('plan_permissions')->where('plan_id', 2)->count()
        );
    }

    public function test_salary_types_can_be_updated_and_deleted(): void
    {
        $this->actor();
        $type = SalaryType::create([
            'business_id' => 1,
            'branch_id' => null,
            'name' => 'Transport Bonus',
            'kind' => 'addition',
            'is_active' => true,
            'created_by' => 1,
        ]);

        $this->put(route('tenant.hr.salaries.types.update', $type), [
            'name' => 'Updated Transport Bonus',
            'kind' => 'deduction',
            'branch_id' => 10,
            'is_active' => '0',
        ])->assertRedirect(route('tenant.hr.salaries.types.index'));

        $this->assertDatabaseHas('salary_types', [
            'id' => $type->id,
            'name' => 'Updated Transport Bonus',
            'kind' => 'deduction',
            'branch_id' => 10,
            'is_active' => 0,
        ]);

        $this->delete(route('tenant.hr.salaries.types.destroy', $type))
            ->assertRedirect(route('tenant.hr.salaries.types.index'));

        $this->assertDatabaseMissing('salary_types', ['id' => $type->id]);
    }
    public function test_salary_types_accept_the_integer_branch_selected_by_staff_middleware(): void
    {
        $this->actor(3, ['manage_employee_salaries']);
        $this->withMiddleware(ManagerBranchAccess::class);
        SalaryType::create([
            'business_id' => 1, 'branch_id' => 10, 'name' => 'Main branch allowance',
            'kind' => 'addition', 'is_active' => true, 'created_by' => 1,
        ]);
        SalaryType::create([
            'business_id' => 1, 'branch_id' => 11, 'name' => 'Restricted branch allowance',
            'kind' => 'addition', 'is_active' => true, 'created_by' => 1,
        ]);
        $this->get(route('tenant.hr.salaries.types.index'))
            ->assertOk()->assertSessionHasNoErrors()
            ->assertSee('Main branch allowance')->assertDontSee('Restricted branch allowance');
        $this->get(route('tenant.hr.salaries.index'))->assertOk()->assertSessionHasNoErrors();
        $this->getJson(route('tenant.hr.salaries.types.index', ['branch_id' => 11]))->assertForbidden();
    }

    public function test_salary_type_branch_filter_validates_ids_and_preserves_company_scope(): void
    {
        $this->actor();
        SalaryType::create([
            'business_id' => 1, 'branch_id' => null, 'name' => 'Company allowance',
            'kind' => 'addition', 'is_active' => true, 'created_by' => 1,
        ]);
        SalaryType::create([
            'business_id' => 1, 'branch_id' => 10, 'name' => 'Branch allowance',
            'kind' => 'addition', 'is_active' => true, 'created_by' => 1,
        ]);
        $this->get(route('tenant.hr.salaries.types.index', ['branch_id' => 'company']))
            ->assertOk()->assertSee('Company allowance')->assertDontSee('Branch allowance');
        $this->getJson(route('tenant.hr.salaries.types.index', ['branch_id' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $this->getJson(route('tenant.hr.salaries.types.index', ['branch_id' => 20]))
            ->assertUnprocessable()->assertJsonValidationErrors('branch_id');
    }

}
