<?php

namespace Tests\Feature;

use App\Models\{StockCountTeamMember, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Password, Schema};
use Tests\TestCase;

class StockCountTeamTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'email', 'password', 'role', 'status'] as $field) $table->string($field);
            
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id(); $table->morphs('tokenable'); $table->string('name');
            $table->string('token', 64)->unique(); $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable(); $table->timestamp('expires_at')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/2026_11_23_120000_create_stock_count_team_members_table.php'))->up();
    }

    private function actor(string $role = 'super_admin'): User
    {
        $user = User::create(['name' => 'Actor', 'email' => uniqid().'@example.test', 'password' => 'secret', 'role' => $role, 'status' => 'active']);
        $this->actingAs($user);
        return $user;
    }

    private function payload(): array
    {
        return ['name' => 'Asha Counter', 'email' => 'asha@example.test', 'phone' => '0712345678', 'employee_code' => 'KP001', 'role' => 'supervisor', 'status' => 'active'];
    }

    public function test_only_super_admin_can_manage_members(): void
    {
        $this->get('/superadmin/stock-count-team')->assertRedirect('/login');
        $member = $this->actor('stock_count_member')->stockCountTeamMember()->create(['employee_code' => 'KP0', 'role' => 'admin', 'status' => 'active']);
        $this->getJson('/superadmin/stock-count-team')->assertForbidden();
        $this->postJson('/superadmin/stock-count-team', $this->payload())->assertForbidden();
        $this->putJson('/superadmin/stock-count-team/'.$member->id, $this->payload())->assertForbidden();
        $this->postJson('/superadmin/stock-count-team/'.$member->id.'/invite')->assertForbidden();
        $this->postJson('/superadmin/stock-count-team/'.$member->id.'/reset-password')->assertForbidden();
    }

    public function test_super_admin_can_reset_member_password_to_default(): void
    {
        $user = $this->actor('stock_count_member');
        $member = $user->stockCountTeamMember()->create(['employee_code' => 'KP001', 'role' => 'counter', 'status' => 'active']);
        $this->actor();

        $this->from('/superadmin/stock-count-team')
            ->post('/superadmin/stock-count-team/'.$member->id.'/reset-password')
            ->assertRedirect('/superadmin/stock-count-team')
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('12345678', $user->password));
        $this->assertNotSame('12345678', $user->password);
        $this->assertSame('stock_count_member', $user->role);
        $this->postJson('/api/stock-count/login', ['email' => $user->email, 'password' => 'secret'])->assertUnauthorized();
        $this->postJson('/api/stock-count/login', ['email' => $user->email, 'password' => '12345678'])->assertOk();
    }

    public function test_new_member_has_no_business_privileges_and_duplicates_are_rejected(): void
    {
        $this->actor();
        $this->post('/superadmin/stock-count-team', $this->payload())->assertRedirect(route('superadmin.stock-count-team.index'));
        $user = User::where('email', 'asha@example.test')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('12345678', $user->password));
        $this->assertNotSame('12345678', $user->password);
        $this->assertNull($user->business_id);
        $this->assertNull($user->branch_id);
        $this->assertFalse($user->isStaff());
        $this->assertFalse($user->isSuperAdmin());
        $this->assertTrue($user->belongsToStockCountTeam());
        $this->post('/superadmin/stock-count-team', array_merge($this->payload(), ['employee_code' => 'KP002']))->assertSessionHasErrors('email');
        $this->assertSame(1, StockCountTeamMember::count());
        $member = $user->stockCountTeamMember;
        $this->put('/superadmin/stock-count-team/'.$member->id, ['employee_code' => 'KP001', 'role' => 'counter', 'status' => 'inactive'])->assertRedirect();
        $this->assertFalse($user->belongsToStockCountTeam());
        Password::shouldReceive('sendResetLink')->never();
        $this->post('/superadmin/stock-count-team/'.$member->id.'/invite')->assertSessionHas('error');
    }

    public function test_linking_existing_account_preserves_identity_and_authorization(): void
    {
        $existing = $this->actor('seller');
        $before = $existing->fresh()->getAttributes();
        $this->actor();
        $data = array_merge($this->payload(), ['email' => $existing->email]);
        $this->post('/superadmin/stock-count-team', $data)->assertRedirect();
        $this->assertSame($before, $existing->fresh()->getAttributes());
        $member = StockCountTeamMember::firstOrFail();
        $this->assertEquals($existing->id, $member->user_id);
        Password::shouldReceive('sendResetLink')->once()->with(['email' => $existing->email])->andReturn(Password::RESET_LINK_SENT);
        $this->post('/superadmin/stock-count-team/'.$member->id.'/invite')->assertSessionHas('success');
    }

    public function test_invalid_roles_and_duplicate_employee_codes_are_rejected(): void
    {
        $this->actor();
        $this->post('/superadmin/stock-count-team', array_merge($this->payload(), ['role' => 'super_admin']))->assertSessionHasErrors('role');
        $this->post('/superadmin/stock-count-team', $this->payload())->assertRedirect();
        $this->post('/superadmin/stock-count-team', array_merge($this->payload(), ['email' => 'other@example.test']))->assertSessionHasErrors('employee_code');
        $this->assertSame(1, StockCountTeamMember::count());
    }

    public function test_count_login_requires_correct_password_and_active_membership(): void
    {
        $user = User::create(['name' => 'Counter', 'email' => 'count@example.test',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'), 'role' => 'stock_count_member', 'status' => 'active']);
        $credentials = ['email' => $user->email, 'password' => 'password123'];
        $this->postJson('/api/stock-count/login', array_merge($credentials, ['password' => 'wrong']))->assertUnauthorized();
        $this->postJson('/api/stock-count/login', $credentials)->assertForbidden();
        $member = $user->stockCountTeamMember()->create(['employee_code' => 'COUNT1', 'role' => 'counter', 'status' => 'active']);
        $response = $this->postJson('/api/stock-count/login', $credentials)->assertOk()
            ->assertJsonPath('user.role', 'counter')->assertJsonPath('user.employee_code', 'COUNT1');
        $this->assertNotEmpty($response->json('token'));
        $this->assertSame(['stock-count'], $user->tokens()->firstOrFail()->abilities);
        $member->update(['status' => 'inactive']);
        $this->postJson('/api/stock-count/login', $credentials)->assertForbidden();
    }

    public function test_session_profile_rechecks_membership_and_logout_revokes_token(): void
    {
        $user = $this->actor('stock_count_member');
        $member = $user->stockCountTeamMember()->create(['employee_code' => 'COUNT1', 'role' => 'supervisor', 'status' => 'active']);
        $token = $user->createToken('stockflow-count', ['stock-count']);
        $this->app['auth']->forgetGuards();
        $this->withToken($token->plainTextToken);
        $this->getJson('/api/stock-count/me')->assertOk()->assertJsonPath('user.role', 'supervisor');
        $member->update(['status' => 'inactive']);
        $this->getJson('/api/stock-count/me')->assertForbidden();
        $this->postJson('/api/stock-count/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_count_token_cannot_access_business_apis(): void
    {
        $user = $this->actor('seller');
        $token = $user->createToken('stockflow-count', ['stock-count'])->plainTextToken;
        $this->withToken($token)->getJson('/api/business-categories')->assertForbidden()
            ->assertJsonPath('message', 'This token is restricted to StockFlow Count.');
    }
}
