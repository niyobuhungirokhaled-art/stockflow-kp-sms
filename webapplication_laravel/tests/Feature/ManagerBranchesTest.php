<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\StaffController;
use App\Http\Controllers\Tenant\BranchController;
use App\Models\{Branch, Business, Plan, User, Permission};
use App\Http\Controllers\Tenant\ReportController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Route, Schema};
use Tests\TestCase;

class ManagerBranchesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \App\Http\Middleware\SetBusinessTimezone::class]);
        $database = getenv('MANAGER_BRANCH_TEST_DATABASE');
        if ($socket = getenv('ACCOUNTING_TEST_SOCKET')) {
            config(['database.default' => 'manager_test', 'database.connections.manager_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_accounting_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('manager_test');
        } elseif ($database && preg_match('/^stockflow_manager_test_[a-f0-9]+$/', $database)) {
            config(['database.default' => 'manager_test', 'database.connections.manager_test' => array_merge(config('database.connections.mysql'), ['database' => $database])]);
            DB::purge('manager_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('Requires SQLite or an isolated MANAGER_BRANCH_TEST_DATABASE.');
        }
        Schema::dropAllTables();
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->unsignedBigInteger('branch_id')->nullable();
            foreach (['name', 'email', 'password', 'role', 'status'] as $field) $t->string($field);
            $t->string('phone')->nullable(); $t->timestamps();
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->string('name'); $t->string('status')->default('active'); $t->timestamps();
        });
        Schema::create('user_permissions', function (Blueprint $t) {
            $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('permission_id'); $t->timestamps();
        });
        (require database_path('migrations/2026_10_21_120000_create_branch_user_table.php'))->up();
        foreach ([10, 11, 12, 13, 14] as $id) {
            DB::table('branches')->insert(['id' => $id, 'business_id' => 1, 'name' => 'Branch '.$id]);
        }
        DB::table('branches')->insert(['id' => 20, 'business_id' => 2, 'name' => 'Other business']);
        Route::middleware('web')->get('/manager-test', function () {
            return response()->json([
                'branch' => auth()->user()->branch_id,
                'input' => request('branch_id'),
                'visible' => Branch::orderBy('id')->pluck('id')->all(),
            ]);
        })->name('tenant.manager-test');
        Route::middleware('web')->get('/consolidated-dashboard-test', function () {
            $controller = \Mockery::mock(ReportController::class)->makePartial()->shouldAllowMockingProtectedMethods();
            $controller->shouldReceive('getConsolidatedReportData')->andReturnUsing(function () {
                return ['branches' => Branch::where('business_id', auth()->user()->business_id)->orderBy('id')->get()];
            });
            $result = $controller->consolidatedDashboard(request());
            if ($result instanceof \Illuminate\View\View) {
                return response()->json(['branches' => $result->getData()['branches']->pluck('id')->all()]);
            }
            return $result;
        })->name('tenant.consolidated-dashboard-test');
        Route::middleware('web')->get('/normal-dashboard-test', function () {
            return app(ReportController::class)->dashboard(request());
        })->name('tenant.normal-dashboard-test');
        Route::middleware('web')->get('/manager-switch-test/{branch}', [BranchController::class, 'switchBranch'])->name('tenant.manager-switch-test');
        Route::middleware('web')->post('/manager-staff-test', [StaffController::class, 'store'])->name('tenant.staff.test-store');
        Route::middleware('web')->put('/manager-staff-test/{staff}', [StaffController::class, 'update'])->name('tenant.staff.test-update');
    }

    private function actor(string $role = 'manager'): User
    {
        $user = User::create(['business_id' => 1, 'branch_id' => 10, 'name' => 'Test', 'email' => uniqid().'@example.test', 'password' => 'password123', 'role' => $role, 'status' => 'active']);
        $business = (new Business)->forceFill(['id' => 1]);
        $business->setRelation('plan', (new Plan)->forceFill(['max_staff' => 20]));
        $user->setRelation('business', $business);
        $this->actingAs($user);
        return $user;
    }

    private function payload(array $extra = []): array
    {
        return array_merge(['name' => 'Dodoma Manager', 'email' => 'manager@example.test', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'manager', 'status' => 'active', 'branch_id' => 10, 'branch_ids' => [11]], $extra);
    }

    public function test_accountant_can_be_created_and_edited_with_multiple_assigned_branches(): void
    {
        $owner = $this->actor('business_owner');
        $this->post('/manager-staff-test', $this->payload([
            'role' => 'accountant', 'branch_id' => '', 'branch_ids' => [10, 11],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('tenant.staff.index'));
        $accountant = User::where('email', 'manager@example.test')->sole();
        $this->assertSame('accountant', $accountant->role);
        $this->assertFalse($accountant->isManager());
        $this->assertSame([10, 11], $accountant->assignedBranchIds());
        $this->put('/manager-staff-test/'.$accountant->id, $this->payload([
            'role' => 'accountant', 'branch_id' => '', 'branch_ids' => [11, 12],
        ]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([11, 12], $accountant->fresh()->assignedBranchIds());
        $this->assertSame(11, $accountant->fresh()->branch_id);
        $this->actingAs($accountant->fresh()->setRelation('business', $owner->business));
        $this->getJson('/manager-test?branch_id=10')->assertForbidden();
        $this->getJson('/manager-test?branch_id=12')->assertOk()->assertJson(['branch' => 12, 'visible' => [11, 12]]);
    }

    public function test_accountant_switches_assigned_branches_without_becoming_a_manager(): void
    {
        $accountant = $this->actor('accountant');
        $accountant->setRelation('permissions', collect([new Permission(['name' => 'view_dashboard'])]));
        $accountant->managedBranches()->sync([10, 11]);
        $this->withSession(['branch_id' => 10])->get('/manager-switch-test/11')
            ->assertRedirect()->assertSessionHas('branch_id', 11);
        $this->getJson('/manager-test')->assertOk()->assertJson(['branch' => 11, 'input' => 11, 'visible' => [10, 11]]);
        $this->assertSame(10, (int) DB::table('users')->where('id', $accountant->id)->value('branch_id'));
        foreach ([12, 20] as $branch) {
            $this->getJson('/manager-test?branch_id='.$branch)->assertForbidden();
            $this->getJson('/manager-switch-test/'.$branch)->assertForbidden();
        }
        $this->getJson('/consolidated-dashboard-test')->assertForbidden();
    }

    public function test_accountant_branch_assignments_cannot_include_another_business_and_are_cleared_on_role_change(): void
    {
        $this->actor('business_owner');
        $this->postJson('/manager-staff-test', $this->payload(['role' => 'accountant', 'branch_ids' => [20]]))
            ->assertUnprocessable()->assertJsonValidationErrors('branch_ids.0');
        $accountant = User::create($this->payload(['role' => 'accountant', 'business_id' => 1]));
        $accountant->managedBranches()->sync([10, 11]);
        $this->put('/manager-staff-test/'.$accountant->id, $this->payload(['role' => 'seller', 'branch_ids' => [11]]))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([10], $accountant->fresh()->assignedBranchIds());
        $this->assertSame(0, DB::table('branch_user')->where('user_id', $accountant->id)->count());
    }

    public function test_owner_can_create_manager_for_two_of_five_branches(): void
    {
        $this->actor('business_owner');
        $this->post('/manager-staff-test', $this->payload())->assertRedirect(route('tenant.staff.index'));
        $manager = User::where('email', 'manager@example.test')->firstOrFail();
        $this->assertSame([10, 11], $manager->managedBranches()->orderBy('branches.id')->pluck('branches.id')->all());
        $this->assertSame(10, $manager->branch_id);
    }

    public function test_manager_can_be_created_with_checked_branches_and_no_primary_selection(): void
    {
        $this->actor('business_owner');
        $this->post('/manager-staff-test', $this->payload(['branch_id' => '', 'branch_ids' => [10, 11, 12, 13, 14]]))
            ->assertRedirect(route('tenant.staff.index'));
        $manager = User::where('email', 'manager@example.test')->firstOrFail();
        $this->assertSame(10, (int) $manager->branch_id);
        $this->assertCount(5, $manager->assignedBranchIds());
        $this->put('/manager-staff-test/'.$manager->id, $this->payload(['branch_id' => null, 'branch_ids' => [11, 12]]))
            ->assertRedirect(route('tenant.staff.index'));
        $this->assertSame(11, (int) $manager->fresh()->branch_id);
        $this->assertSame([11, 12], $manager->fresh()->assignedBranchIds());
    }

    public function test_auto_selected_branch_is_validated_and_other_roles_still_require_a_branch(): void
    {
        $this->actor('business_owner');
        $this->postJson('/manager-staff-test', $this->payload(['branch_id' => '', 'branch_ids' => [20]]))
            ->assertUnprocessable()->assertJsonValidationErrors(['branch_id', 'branch_ids.0']);
        $this->postJson('/manager-staff-test', $this->payload(['branch_id' => '', 'branch_ids' => []]))
            ->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $this->postJson('/manager-staff-test', $this->payload(['role' => 'seller', 'branch_id' => '', 'branch_ids' => [10]]))
            ->assertUnprocessable()->assertJsonValidationErrors('branch_id');
    }

    public function test_other_business_cannot_be_assigned(): void
    {
        $this->actor('business_owner');
        $this->postJson('/manager-staff-test', $this->payload(['branch_ids' => [20]]))
            ->assertUnprocessable()->assertJsonValidationErrors('branch_ids.0');
        $this->assertFalse(User::where('email', 'manager@example.test')->exists());
    }

    public function test_manager_switches_selected_branch_without_changing_saved_primary(): void
    {
        $manager = $this->actor();
        $manager->managedBranches()->sync([10, 11]);
        $this->withSession(['branch_id' => 10])->getJson('/manager-test?branch_id=11')
            ->assertOk()->assertJson(['branch' => 11, 'input' => 11, 'visible' => [10, 11]])->assertSessionHas('branch_id', 11);
        $this->assertSame(10, (int) DB::table('users')->where('id', $manager->id)->value('branch_id'));
    }

    public function test_manager_cannot_request_unassigned_or_foreign_branch(): void
    {
        $manager = $this->actor();
        $manager->managedBranches()->sync([10, 11]);
        foreach ([12, 20, 'all'] as $id) $this->getJson('/manager-test?branch_id='.$id)->assertForbidden();
    }

    public function test_switch_endpoint_accepts_assigned_branch_and_denies_other_branches(): void
    {
        $manager = $this->actor();
        $manager->managedBranches()->sync([10, 11]);
        $this->withSession(['branch_id' => 10])->get('/manager-switch-test/11')
            ->assertRedirect()->assertSessionHas('branch_id', 11);
        $this->getJson('/manager-switch-test/12')->assertForbidden();
        $this->getJson('/manager-switch-test/20')->assertForbidden();
    }

    public function test_posted_branch_and_array_input_cannot_bypass_access_check(): void
    {
        $manager = $this->actor();
        $manager->managedBranches()->sync([10, 11]);
        $this->getJson('/manager-test?branch_id[]=11')->assertForbidden();
        $this->postJson('/manager-staff-test', $this->payload(['branch_id' => 12]))->assertForbidden();
    }

    public function test_consolidated_dashboard_contains_only_managers_assigned_branches(): void
    {
        $manager = $this->actor();
        $manager->setRelation('permissions', collect([(new Permission)->forceFill(['name' => 'view_dashboard'])]));
        $manager->managedBranches()->sync([10, 11]);
        $this->withSession(['branch_id' => 10])->getJson('/consolidated-dashboard-test')
            ->assertOk()->assertExactJson(['branches' => [10, 11]])->assertSessionHas('dashboard_consolidated', true);
        $this->get('/normal-dashboard-test')->assertRedirect(route('tenant.dashboard.consolidated'));
        $this->getJson('/manager-test')->assertJson(['branch' => 10, 'input' => 10]);
        $this->from(route('tenant.dashboard.consolidated'))->get('/manager-switch-test/11')
            ->assertRedirect(route('tenant.dashboard'))->assertSessionMissing('dashboard_consolidated')->assertSessionHas('branch_id', 11);
    }

    public function test_owner_sees_all_business_branches_in_consolidated_dashboard(): void
    {
        $this->actor('business_owner');
        $this->getJson('/consolidated-dashboard-test')->assertOk()
            ->assertExactJson(['branches' => [10, 11, 12, 13, 14]]);
    }

    public function test_consolidated_dashboard_requires_multiple_branches_and_permission(): void
    {
        $manager = $this->actor();
        $manager->setRelation('permissions', collect());
        $this->getJson('/consolidated-dashboard-test')->assertForbidden();
        $manager->setRelation('permissions', collect([(new Permission)->forceFill(['name' => 'view_dashboard'])]));
        $this->withSession(['dashboard_consolidated' => true])->get('/consolidated-dashboard-test')
            ->assertRedirect(route('tenant.dashboard'))->assertSessionMissing('dashboard_consolidated');
    }

    public function test_consolidated_dashboard_rejects_reversed_custom_dates(): void
    {
        $this->actor('business_owner');
        $this->getJson('/consolidated-dashboard-test?date_range=custom&start_date=2026-10-21&end_date=2026-10-01')
            ->assertUnprocessable()->assertJsonValidationErrors('end_date');
    }

    public function test_old_manager_retains_primary_branch_and_stale_session_is_reset(): void
    {
        $this->actor();
        $this->withSession(['branch_id' => 14])->getJson('/manager-test')
            ->assertOk()->assertJson(['branch' => 10, 'visible' => [10]])->assertSessionHas('branch_id', 10);
    }

    public function test_owner_branch_access_is_unchanged(): void
    {
        $this->actor('business_owner');
        $this->getJson('/manager-test')->assertOk()->assertJsonCount(6, 'visible');
    }

    public function test_removing_assignment_and_changing_role_clear_additional_access(): void
    {
        $owner = $this->actor('business_owner');
        $manager = User::create($this->payload(['email' => 'existing@example.test', 'business_id' => 1]));
        $manager->managedBranches()->sync([10, 11]);
        $this->put('/manager-staff-test/'.$manager->id, $this->payload(['email' => $manager->email, 'branch_ids' => [12]]))->assertRedirect();
        $this->assertSame([10, 12], $manager->fresh()->assignedBranchIds());
        $this->put('/manager-staff-test/'.$manager->id, $this->payload(['email' => $manager->email, 'role' => 'seller', 'branch_ids' => [12]]))->assertRedirect();
        $this->assertSame([10], $manager->fresh()->assignedBranchIds());
        $this->assertSame(0, DB::table('branch_user')->where('user_id', $manager->id)->count());
    }
}
