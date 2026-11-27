<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Hash, Schema};

class SuperAdminAppTest extends \Tests\Support\StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('role')->default('seller');
            $table->string('status')->default('active');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->timestamps();
        });
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price', 15, 2);
            $table->integer('max_dukas')->default(1);
            $table->integer('max_staff')->default(2);
            $table->boolean('is_active')->default(true);
        });
        Schema::create('plan_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('plan_id');
            $table->decimal('amount', 15, 2);
            $table->string('reference')->nullable();
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        foreach ([
            '2026_10_10_181000_create_customer_prospects_table.php',
            '2026_10_10_181100_create_customer_visits_table.php',
            '2026_10_10_172118_create_finance_transactions_table.php',
            '2026_10_24_230000_add_coordinates_to_customer_prospects_and_visits.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
    }

    public function test_super_admin_login_works_without_a_tenant_and_returns_no_tenant_inventory(): void
    {
        auth()->forgetGuards();
        DB::table('users')->insert([
            'id' => 20, 'name' => 'System Administrator', 'email' => 'admin@example.test',
            'password' => Hash::make('test-password'), 'role' => 'super_admin', 'status' => 'active',
        ]);
        $response = $this->postJson('/api/login', ['email' => 'admin@example.test', 'password' => 'test-password']);
        $response->assertOk()->assertJsonPath('user.role', 'super_admin')
            ->assertJsonPath('context.scope_level', 'global')->assertJsonStructure(['token']);
        $this->assertArrayNotHasKey('products', $response->json());
        $this->assertArrayNotHasKey('password', $response->json('user'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_non_admin_roles_cannot_read_any_super_admin_endpoint(): void
    {
        foreach (['business_owner', 'seller', 'manager', 'customer'] as $role) {
            $this->actingAs(new User(['role' => $role, 'status' => 'active']), 'sanctum');
            foreach (['dashboard', 'businesses', 'plans', 'payments', 'branches', 'customer-prospects', 'customer-visits', 'finance-transactions'] as $section) {
                $this->getJson('/api/superadmin/'.$section)->assertForbidden();
            }
            foreach (['customer-prospects', 'customer-visits', 'finance-transactions'] as $resource) {
                $this->postJson('/api/superadmin/'.$resource, [])->assertForbidden();
                $this->putJson('/api/superadmin/'.$resource.'/1', [])->assertForbidden();
                $this->deleteJson('/api/superadmin/'.$resource.'/1')->assertForbidden();
            }
        }
    }

    public function test_guests_and_inactive_admins_cannot_read_platform_data(): void
    {
        auth()->forgetGuards();
        $this->getJson('/api/superadmin/dashboard')->assertUnauthorized();
        $this->actingAs(new User(['role' => 'super_admin', 'status' => 'inactive']), 'sanctum');
        $this->getJson('/api/superadmin/dashboard')->assertForbidden();
    }

    public function test_admin_can_read_global_statistics_and_search_businesses(): void
    {
        $this->actingAs(new User(['role' => 'super_admin', 'status' => 'active']), 'sanctum');
        DB::table('businesses')->insert(['id' => 2, 'name' => 'Second tenant', 'status' => 'suspended']);
        DB::table('plans')->insert(['id' => 1, 'name' => 'Starter', 'price' => 25000]);
        DB::table('plan_payments')->insert([
            ['business_id' => 1, 'plan_id' => 1, 'amount' => 25000, 'status' => 'approved'],
            ['business_id' => 2, 'plan_id' => 1, 'amount' => 50000, 'status' => 'pending'],
        ]);
        $this->getJson('/api/superadmin/dashboard')->assertOk()
            ->assertJsonPath('data.total_businesses', 2)
            ->assertJsonPath('data.suspended_businesses', 1)
            ->assertJsonPath('data.pending_payments', 1)
            ->assertJsonPath('data.approved_revenue', 25000);
        $this->getJson('/api/superadmin/businesses?search=Second')->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.name', 'Second tenant');
        $this->getJson('/api/superadmin/plans')->assertOk()->assertJsonPath('data.0.name', 'Starter');
        $this->getJson('/api/superadmin/payments')->assertOk()->assertJsonPath('total', 2);
    }

    private function admin(): void
    {
        DB::table('users')->insert(['id' => 20, 'name' => 'Administrator', 'role' => 'super_admin', 'status' => 'active']);
        $this->actingAs(User::findOrFail(20), 'sanctum');
    }

    private function prospectData(): array
    {
        return ['customer_name' => 'Asha', 'shop_name' => 'Asha Shop', 'owner_role' => 'owner', 'status' => 'new'];
    }

    public function test_customer_and_visit_lifecycle_updates_status_and_preserves_actor(): void
    {
        $this->admin();
        $id = $this->postJson('/api/superadmin/customer-prospects', $this->prospectData() + ['created_by' => 99])
            ->assertCreated()->assertJsonPath('data.created_by', 20)->json('data.id');
        $data = ['customer_prospect_id' => $id, 'visit_date' => '2026-10-24', 'feedback_sentiment' => 'positive',
            'interest_level' => 'high', 'outcome' => 'follow_up', 'follow_up_date' => '2026-10-25'];
        $visit = $this->postJson('/api/superadmin/customer-visits', $data + ['visited_by' => 99])
            ->assertCreated()->assertJsonPath('data.visited_by', 20)->json('data.id');
        $this->assertDatabaseHas('customer_prospects', ['id' => $id, 'status' => 'follow_up']);
        $this->getJson('/api/superadmin/customer-visits?search=Asha&to=2026-10-24')->assertOk()->assertJsonPath('total', 1);
        $this->putJson('/api/superadmin/customer-visits/'.$visit, array_replace($data, ['outcome' => 'not_interested']))->assertOk();
        $this->assertDatabaseHas('customer_prospects', ['id' => $id, 'status' => 'not_interested']);
        $this->deleteJson('/api/superadmin/customer-visits/'.$visit)->assertOk();
        $this->assertDatabaseHas('customer_prospects', ['id' => $id, 'status' => 'new']);
        $this->postJson('/api/superadmin/customer-visits', array_replace($data, ['follow_up_date' => '2026-10-23']))->assertUnprocessable();
        $this->postJson('/api/superadmin/customer-visits', $data)->assertCreated();
        $this->putJson('/api/superadmin/customer-prospects/'.$id, array_replace($this->prospectData(), ['shop_name' => 'Updated Shop']))->assertOk();
        $this->deleteJson('/api/superadmin/customer-prospects/'.$id)->assertOk();
        $this->assertDatabaseMissing('customer_visits', ['customer_prospect_id' => $id]);
    }

    public function test_finance_crud_totals_filters_and_validation(): void
    {
        $this->admin();
        $data = ['type' => 'income', 'category' => 'Consulting', 'amount' => '100000.25', 'transaction_date' => '2026-10-24', 'status' => 'paid'];
        $id = $this->postJson('/api/superadmin/finance-transactions', $data + ['created_by' => 99])
            ->assertCreated()->assertJsonPath('data.created_by', 20)->json('data.id');
        $this->postJson('/api/superadmin/finance-transactions', array_replace($data, ['type' => 'expense', 'category' => 'Travel', 'amount' => '20000.10']))->assertCreated();
        $this->postJson('/api/superadmin/finance-transactions', array_replace($data, ['amount' => 500, 'status' => 'pending']))->assertCreated();
        $this->getJson('/api/superadmin/finance-transactions?status=paid&type=income&from=2026-10-24&to=2026-10-24')
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('summary.income', 100000.25)
            ->assertJsonPath('summary.expense', 20000.1)->assertJsonPath('summary.balance', 80000.15);
        $this->postJson('/api/superadmin/finance-transactions', array_replace($data, ['amount' => -1]))->assertUnprocessable();
        $this->postJson('/api/superadmin/finance-transactions', array_replace($data, ['type' => 'invalid']))->assertUnprocessable();
        $this->putJson('/api/superadmin/finance-transactions/'.$id, array_replace($data, ['amount' => 50000]))->assertOk();
        $this->deleteJson('/api/superadmin/finance-transactions/'.$id)->assertOk();
        $this->assertDatabaseMissing('finance_transactions', ['id' => $id]);
    }

    public function test_customer_and_visit_coordinates_are_optional_paired_and_validated(): void
    {
        $this->admin();
        $data = $this->prospectData() + ['latitude' => '-6.7924000', 'longitude' => '39.2083000'];
        $id = $this->postJson('/api/superadmin/customer-prospects', $data)->assertCreated()
            ->assertJsonPath('data.latitude', '-6.7924000')->assertJsonPath('data.longitude', '39.2083000')->json('data.id');
        $this->postJson('/api/superadmin/customer-prospects', array_replace($data, ['latitude' => 91]))
            ->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $this->postJson('/api/superadmin/customer-prospects', array_replace($data, ['longitude' => null]))
            ->assertUnprocessable()->assertJsonValidationErrors('longitude');
        $visit = ['customer_prospect_id' => $id, 'visit_date' => '2026-10-24', 'feedback_sentiment' => 'neutral',
            'interest_level' => 'medium', 'outcome' => 'follow_up', 'latitude' => 0, 'longitude' => 0];
        $this->postJson('/api/superadmin/customer-visits', $visit)->assertCreated()
            ->assertJsonPath('data.latitude', '0.0000000')->assertJsonPath('data.longitude', '0.0000000');
        $this->postJson('/api/superadmin/customer-visits', array_replace($visit, ['longitude' => -181]))
            ->assertUnprocessable()->assertJsonValidationErrors('longitude');
        $this->getJson('/api/superadmin/customer-visits')->assertOk()->assertJsonPath('data.0.prospect.latitude', '-6.7924000');
        $this->putJson('/api/superadmin/customer-prospects/'.$id, array_replace($data, ['latitude' => null, 'longitude' => null]))
            ->assertOk()->assertJsonPath('data.latitude', null)->assertJsonPath('data.longitude', null);
    }
}
