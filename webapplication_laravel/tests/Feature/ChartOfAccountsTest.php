<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Http\Middleware\SetBusinessTimezone;
use App\Models\AccountingAccount;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ChartOfAccountsTest extends TestCase
{
    private string $viewDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('ACCOUNTING_TEST_SOCKET')) {
            config(['database.default' => 'accounting_test', 'database.connections.accounting_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_accounting_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('accounting_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('Requires SQLite or an isolated ACCOUNTING_TEST_SOCKET database.');
        }
        Schema::dropAllTables();
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->string('status')->default('active');
            $table->boolean('is_main')->default(true);
        });
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->string('module');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('plan_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('permission_id');
            $table->timestamps();
        });
        (require database_path('migrations/2026_07_23_200000_create_role_default_permissions_table.php'))->up();
        DB::table('businesses')->insert([['id' => 1, 'name' => 'Enterprise Shop'], ['id' => 2, 'name' => 'Other Shop']]);
        DB::table('branches')->insert([['id' => 10, 'business_id' => 1, 'name' => 'Main'], ['id' => 20, 'business_id' => 2, 'name' => 'Other']]);
        DB::table('plans')->insert([['id' => 1, 'name' => 'Enterprise'], ['id' => 2, 'name' => 'Professional']]);
        (require database_path('migrations/2026_10_27_100000_create_accounting_accounts_table.php'))->up();
        (require database_path('migrations/2026_10_27_100100_add_chart_of_accounts_permissions.php'))->up();
        $this->withoutMiddleware(SetBusinessTimezone::class);

        // Exercise the actual module views without unrelated dashboard widgets and their tables.
        $this->viewDirectory = sys_get_temp_dir().'/stockflow-accounting-views-'.uniqid();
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

    private function actor(string $role = 'business_owner', string $plan = 'Enterprise', array $permissions = []): User
    {
        $business = Business::findOrFail(1);
        $business->setRelation('activeSubscription', (new Subscription(['status' => 'active']))
            ->setRelation('plan', new Plan(['name' => $plan])));
        $business->setRelation('settings', null);
        $user = (new User)->forceFill(['id' => 1, 'name' => 'Owner', 'business_id' => 1, 'branch_id' => 10, 'role' => $role]);
        $user->setRelation('business', $business);
        $user->setRelation('permissions', collect($permissions)->map(fn ($name) => new Permission(['name' => $name])));
        if ($role === 'accountant') {
            $user->setRelation('managedBranches', collect());
        }
        $this->actingAs($user);

        return $user;
    }

    private function initialize(): void
    {
        app(ChartOfAccountsService::class)->initialize(1);
    }

    private function account(string $code, int $businessId = 1): AccountingAccount
    {
        return AccountingAccount::where('business_id', $businessId)->where('code', $code)->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['code' => '5290', 'name' => 'Internet Expense', 'parent_id' => $this->account('5200')->id,
            'is_group' => false, 'is_active' => true, 'description' => 'Connectivity'], $overrides);
    }

    public function test_enterprise_owner_can_initialize_and_render_tree_and_edit_forms(): void
    {
        $this->get(route('tenant.accounting.accounts.index'))->assertOk()->assertSee(__('accounting.initialize'));
        $this->post(route('tenant.accounting.accounts.initialize'))->assertRedirect(route('tenant.accounting.accounts.index'));
        $this->post(route('tenant.accounting.accounts.initialize'))->assertRedirect();
        $this->assertSame(count(config('accounting.default_accounts')), AccountingAccount::count());
        $this->assertSame(5, AccountingAccount::whereNull('parent_id')->count());
        $this->assertSame('credit', $this->account('1220')->normal_balance);
        $this->assertSame('debit', $this->account('3300')->normal_balance);
        $this->get(route('tenant.accounting.accounts.index'))->assertOk()->assertSee('Cash on Hand')->assertSee('Accumulated Depreciation');
        $this->get(route('tenant.accounting.accounts.create'))->assertOk()->assertSee('name="parent_id"', false);
        $this->get(route('tenant.accounting.accounts.edit', $this->account('1000')))->assertOk();
        $this->get(route('tenant.accounting.accounts.edit', $this->account('1110')))->assertOk();
    }

    public function test_other_plans_cannot_read_initialize_create_or_update_even_as_owner(): void
    {
        $this->initialize();
        $this->actor(plan: 'Professional');
        $this->getJson(route('tenant.accounting.accounts.index'))->assertForbidden();
        $this->getJson(route('tenant.accounting.accounts.create'))->assertForbidden();
        $this->postJson(route('tenant.accounting.accounts.initialize'))->assertForbidden();
        $this->postJson(route('tenant.accounting.accounts.store'), $this->payload())->assertForbidden();
        $this->putJson(route('tenant.accounting.accounts.update', $this->account('1110')), $this->payload())->assertForbidden();
    }

    public function test_staff_permissions_separate_reading_and_managing(): void
    {
        $this->initialize();
        $this->actor('accountant');
        $this->getJson(route('tenant.accounting.accounts.index'))->assertForbidden();
        $this->actor('accountant', permissions: ['view_chart_of_accounts']);
        $this->get(route('tenant.accounting.accounts.index'))->assertOk()->assertDontSee(__('accounting.add'));
        $this->getJson(route('tenant.accounting.accounts.create'))->assertForbidden();
        $this->postJson(route('tenant.accounting.accounts.initialize'))->assertForbidden();
        $this->postJson(route('tenant.accounting.accounts.store'), $this->payload())->assertForbidden();
        $this->actor('accountant', permissions: ['manage_chart_of_accounts']);
        $this->post(route('tenant.accounting.accounts.store'), $this->payload())->assertRedirect();
        $this->assertDatabaseHas('accounting_accounts', ['business_id' => 1, 'code' => '5290', 'type' => 'expense']);
    }

    public function test_classification_and_business_are_derived_and_duplicate_codes_are_rejected(): void
    {
        $this->initialize();
        $this->post(route('tenant.accounting.accounts.store'), $this->payload(['business_id' => 2, 'type' => 'asset', 'is_system' => true]))->assertRedirect();
        $account = $this->account('5290');
        $this->assertSame(AccountType::Expense, $account->type);
        $this->assertFalse($account->is_system);
        $this->assertSame('debit', $account->normal_balance);
        $this->postJson(route('tenant.accounting.accounts.store'), $this->payload())->assertUnprocessable()->assertJsonValidationErrors('code');
        app(ChartOfAccountsService::class)->initialize(2);
        $this->assertSame(2, AccountingAccount::where('code', '1000')->count());
    }

    public function test_cross_business_parent_and_record_access_are_rejected(): void
    {
        $this->initialize();
        app(ChartOfAccountsService::class)->initialize(2);
        $other = $this->account('5200', 2);
        $this->postJson(route('tenant.accounting.accounts.store'), $this->payload(['parent_id' => $other->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->get(route('tenant.accounting.accounts.edit', $other))->assertNotFound();
        $this->putJson(route('tenant.accounting.accounts.update', $other), $this->payload())->assertNotFound();
    }

    public function test_cycles_posting_parents_and_cross_classification_moves_are_rejected(): void
    {
        $this->initialize();
        $group = $this->account('1100');
        $child = $this->account('1120');
        foreach ([$group->id, $child->id, $this->account('5200')->id, $this->account('1110')->id] as $parentId) {
            $data = $group->only(['code', 'name', 'normal_balance', 'is_group', 'is_active']);
            $data['parent_id'] = $parentId;
            $this->putJson(route('tenant.accounting.accounts.update', $group), $data)
                ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        }
        $this->assertSame($this->account('1000')->id, $group->fresh()->parent_id);
    }

    public function test_group_and_root_protection_and_inactive_parent_rules(): void
    {
        $this->initialize();
        $root = $this->account('1000');
        $data = $root->only(['code', 'name', 'normal_balance', 'is_group', 'is_active']);
        $this->putJson(route('tenant.accounting.accounts.update', $root), array_merge($data, ['is_active' => false]))
            ->assertUnprocessable();
        $group = $this->account('5200');
        $data = $group->only(['code', 'name', 'parent_id', 'normal_balance', 'is_group', 'is_active']);
        $this->putJson(route('tenant.accounting.accounts.update', $group), array_merge($data, ['is_group' => false]))
            ->assertUnprocessable()->assertJsonValidationErrors('is_group');
        $this->putJson(route('tenant.accounting.accounts.update', $group), array_merge($data, ['is_active' => false]))
            ->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $service = app(ChartOfAccountsService::class);
        $inactive = $service->save(1, $this->payload(['is_group' => true, 'is_active' => false]));
        $this->postJson(route('tenant.accounting.accounts.store'), $this->payload(['code' => '5291', 'parent_id' => $inactive->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    }

    public function test_updates_preserve_identity_and_initialization_does_not_reset_customizations(): void
    {
        $this->initialize();
        $cash = $this->account('1110');
        $data = $cash->only(['code', 'name', 'parent_id', 'normal_balance', 'is_group', 'is_active']);
        $this->put(route('tenant.accounting.accounts.update', $cash), array_merge($data, ['name' => 'Petty Cash']))->assertRedirect();
        $this->initialize();
        $this->assertSame('Petty Cash', $cash->fresh()->name);
        $this->assertSame($cash->id, $this->account('1110')->id);
        $this->assertTrue($this->app['router']->getRoutes()->hasNamedRoute('tenant.accounting.accounts.destroy'));
    }

    public function test_database_rejects_cross_business_parent_even_without_service_validation(): void
    {
        $this->initialize();
        app(ChartOfAccountsService::class)->initialize(2);
        $this->expectException(QueryException::class);
        DB::table('accounting_accounts')->insert([
            'business_id' => 1, 'parent_id' => $this->account('5200', 2)->id, 'code' => '9999',
            'name' => 'Invalid', 'type' => 'expense', 'normal_balance' => 'debit',
        ]);
    }

    public function test_permission_migration_grants_enterprise_only_and_is_repeatable(): void
    {
        (require database_path('migrations/2026_10_27_100100_add_chart_of_accounts_permissions.php'))->up();
        $this->assertSame(2, Plan::findOrFail(1)->permissions()->count());
        $this->assertSame(0, Plan::findOrFail(2)->permissions()->count());
        $this->assertSame(2, Permission::count());
    }

    public function test_accounting_permission_seeder_is_repeatable_and_preserves_existing_plan_permissions(): void
    {
        $existing = Permission::create(['name' => 'view_dashboard', 'label' => 'Dashboard', 'module' => 'Dashboard']);
        Plan::findOrFail(1)->permissions()->attach($existing->id);
        Plan::findOrFail(2)->permissions()->attach($existing->id);
        $originalId = Permission::where('name', 'view_chart_of_accounts')->value('id');
        Permission::whereKey($originalId)->update(['is_active' => false]);
        $additionalPlan = Plan::create(['name' => ' ENTERPRISE ']);

        $this->seed(\Database\Seeders\EnterpriseAccountingPermissionSeeder::class);
        $this->seed(\Database\Seeders\EnterpriseAccountingPermissionSeeder::class);

        $this->assertSame(24, Permission::where('module', 'Finance')->where('is_active', true)->count());
        $this->assertSame($originalId, Permission::where('name', 'view_chart_of_accounts')->value('id'));
        $this->assertSame(25, Plan::findOrFail(1)->permissions()->count());
        $this->assertSame([$existing->id], Plan::findOrFail(2)->permissions()->pluck('permissions.id')->all());
        $this->assertSame(24, $additionalPlan->permissions()->count());
        $this->assertSame(50, DB::table('plan_permissions')->count());
        $this->assertSame(24, DB::table('role_default_permissions')->where('role', 'accountant')->count());
        $this->assertSame(24, DB::table('role_default_permissions')->where('role', 'manager')->count());
    }

    public function test_standard_permission_seeder_includes_enterprise_accounting_permissions(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $this->assertSame(24, Plan::findOrFail(1)->permissions()->where('module', 'Finance')->count());
        $this->assertSame(0, Plan::findOrFail(2)->permissions()->count());
        $this->assertDatabaseHas('permissions', [
            'name' => 'manage_cash_bank', 'module' => 'Finance', 'is_active' => true,
        ]);
    }

    public function test_contra_balance_is_preserved_when_an_update_omits_normal_balance(): void
    {
        $this->initialize();
        $account = $this->account('1220');
        $data = $account->only(['code', 'name', 'parent_id', 'is_group', 'is_active']);
        $this->put(route('tenant.accounting.accounts.update', $account), $data)->assertRedirect();
        $this->assertSame('credit', $account->fresh()->normal_balance);
        $this->put(route('tenant.accounting.accounts.update', $account), array_merge($data, ['normal_balance' => null]))->assertRedirect();
        $this->assertSame('debit', $account->fresh()->normal_balance);
    }

    public function test_leaf_can_be_deactivated_and_business_deletion_keeps_existing_cascade_behavior(): void
    {
        $this->initialize();
        $account = $this->account('1110');
        $data = $account->only(['code', 'name', 'parent_id', 'normal_balance', 'is_group', 'is_active']);
        $this->put(route('tenant.accounting.accounts.update', $account), array_merge($data, ['is_active' => false]))->assertRedirect();
        $this->assertFalse($account->fresh()->is_active);
        DB::table('businesses')->where('id', 1)->delete();
        $this->assertSame(0, AccountingAccount::count());
    }

    public function test_root_name_can_be_localized_and_schema_can_be_rolled_back(): void
    {
        $this->initialize();
        $root = $this->account('1000');
        $this->put(route('tenant.accounting.accounts.update', $root), [
            'code' => '1000', 'name' => 'Mali', 'is_group' => 1, 'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame('Mali', $root->fresh()->name);
        $migration = require database_path('migrations/2026_10_27_100000_create_accounting_accounts_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('accounting_accounts'));
        $migration->up();
        $this->initialize();
        $this->assertSame(count(config('accounting.default_accounts')), AccountingAccount::count());
    }

    public function test_account_codes_including_root_codes_can_change_without_changing_identity_or_classification(): void
    {
        $this->initialize();
        $root = $this->account('1000');
        $data = $root->only(['name', 'is_group', 'is_active', 'normal_balance']);
        $this->put(route('tenant.accounting.accounts.update', $root), $data + ['code' => 'A1000'])->assertRedirect();
        $this->assertSame('A1000', $root->fresh()->code);
        $this->assertSame(AccountType::Asset, $root->fresh()->type);
        $this->assertNull($root->fresh()->parent_id);
        $this->assertSame($root->id, $this->account('1100')->parent_id);
        $this->putJson(route('tenant.accounting.accounts.update', $root), $data + ['code' => '2000'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->get(route('tenant.accounting.accounts.edit', $root))->assertOk()->assertDontSee('required readonly', false);
    }

    public function test_unneeded_leaf_and_empty_group_can_be_deleted_but_roots_and_parents_cannot(): void
    {
        $this->initialize();
        $leaf = $this->account('1110');
        $this->get(route('tenant.accounting.accounts.edit', $leaf))->assertOk()->assertSee('id="coa-delete-form"', false);
        $this->delete(route('tenant.accounting.accounts.destroy', $leaf))->assertRedirect();
        $this->assertDatabaseMissing('accounting_accounts', ['id' => $leaf->id]);
        $group = app(ChartOfAccountsService::class)->save(1, $this->payload(['is_group' => true]));
        $this->delete(route('tenant.accounting.accounts.destroy', $group))->assertRedirect();
        foreach (['1000', '1100'] as $code) {
            $this->deleteJson(route('tenant.accounting.accounts.destroy', $this->account($code)))
                ->assertUnprocessable()->assertJsonValidationErrors('account');
        }
    }

    public function test_deletion_respects_tenants_permissions_and_referenced_accounts(): void
    {
        $this->initialize();
        app(ChartOfAccountsService::class)->initialize(2);
        $this->deleteJson(route('tenant.accounting.accounts.destroy', $this->account('1110', 2)))->assertNotFound();
        $this->actor('accountant', permissions: ['view_chart_of_accounts']);
        $this->deleteJson(route('tenant.accounting.accounts.destroy', $this->account('1110')))->assertForbidden();
        $this->actor();
        Schema::create('test_account_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounting_accounts')->restrictOnDelete();
        });
        $leaf = $this->account('1110');
        DB::table('test_account_references')->insert(['account_id' => $leaf->id]);
        $this->deleteJson(route('tenant.accounting.accounts.destroy', $leaf))
            ->assertUnprocessable()->assertJsonValidationErrors('account');
        $this->assertDatabaseHas('accounting_accounts', ['id' => $leaf->id]);
    }
}
