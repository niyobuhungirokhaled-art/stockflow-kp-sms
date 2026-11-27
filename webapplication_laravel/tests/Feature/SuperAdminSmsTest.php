<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SuperAdminSmsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('role');
            $table->string('status')->default('active');
            $table->unsignedBigInteger('business_id')->nullable();
        });
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        foreach (['plan_payments', 'contact_messages'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('status');
            });
        }
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Administrator', 'email' => 'admin@example.test', 'phone' => null, 'role' => 'super_admin', 'business_id' => null],
            ['id' => 2, 'name' => 'Asha Owner', 'email' => 'asha@example.test', 'phone' => '0712345678', 'role' => 'business_owner', 'business_id' => 1],
            ['id' => 3, 'name' => 'No Phone', 'email' => 'missing@example.test', 'phone' => null, 'role' => 'seller', 'business_id' => null],
        ]);
        DB::table('businesses')->insert(['id' => 1, 'name' => 'Asha Shop']);
        config(['services.mshastra' => [
            'api_url' => 'https://mshastra.test/sendsms_api_json.aspx',
            'profile_id' => 'test-profile', 'password' => 'test-password', 'sender_id' => 'STOCKFLOW',
        ]]);
        Http::preventStrayRequests();
    }

    private function admin(): void
    {
        $this->actingAs(User::findOrFail(1));
    }

    public function test_guests_and_non_admins_cannot_view_or_send_sms(): void
    {
        Http::fake();
        $this->get('/superadmin/sms')->assertRedirect('/login');
        $this->post('/superadmin/sms', ['user_id' => 2, 'message' => 'Hello'])->assertRedirect('/login');
        foreach (['business_owner', 'seller', 'manager', 'customer'] as $role) {
            $this->actingAs(new User(['id' => 50, 'role' => $role, 'status' => 'active']));
            $this->getJson('/superadmin/sms')->assertForbidden();
            $this->postJson('/superadmin/sms', ['user_id' => 2, 'message' => 'Hello'])->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_admin_can_render_the_form_and_search_by_business_and_phone(): void
    {
        $this->admin();
        $this->get('/superadmin/sms?search=Asha+Shop')->assertOk()
            ->assertSee('Send SMS')->assertSee('Asha Owner')->assertSee('0712345678')
            ->assertDontSee('missing@example.test');
        $this->get('/superadmin/sms?search=0712345678')->assertOk()->assertSee('Asha Owner');
        $this->get('/superadmin/sms?search=unmatched')->assertOk()->assertSee('No users found.');
    }

    public function test_admin_can_send_to_the_selected_users_saved_number(): void
    {
        $this->admin();
        Http::fake(['*' => Http::response([['msg_id' => '123', 'number' => '255712345678', 'str_response' => '123,255712345678,Send Successful']])]);
        $this->post('/superadmin/sms', ['user_id' => 2, 'message' => 'Hello Asha', 'phone' => '255799999999'])
            ->assertRedirect('/superadmin/sms')->assertSessionHas('success');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request[0]['number'] === '255712345678' && $request[0]['msg'] === 'Hello Asha');
    }

    public function test_invalid_selection_message_or_phone_does_not_send_sms(): void
    {
        $this->admin();
        Http::fake();
        foreach ([
            ['user_id' => 999, 'message' => 'Hello'],
            ['user_id' => 3, 'message' => 'Hello'],
            ['message' => 'Hello'],
        ] as $data) {
            $this->from('/superadmin/sms')->post('/superadmin/sms', $data)->assertSessionHasErrors('user_id');
        }
        foreach (['', '  ', str_repeat('a', 1601)] as $message) {
            $this->post('/superadmin/sms', ['user_id' => 2, 'message' => $message])->assertSessionHasErrors('message');
        }
        Http::assertNothingSent();
    }

    public function test_gateway_failure_keeps_the_message_for_review_and_does_not_report_success(): void
    {
        $this->admin();
        Http::fake(['*' => Http::response([['response' => 'Invalid password']], 200)]);
        $this->from('/superadmin/sms')->post('/superadmin/sms', ['user_id' => 2, 'message' => 'Hello Asha'])
            ->assertRedirect('/superadmin/sms')->assertSessionHasErrors('message')
            ->assertSessionHasInput('message', 'Hello Asha')->assertSessionMissing('success');
        Http::assertSentCount(1);
    }

    public function test_ip_rejection_is_displayed_with_instructions_without_exposing_credentials(): void
    {
        $this->admin();
        Http::fake(['*' => Http::response([['response' => 'IP address not allowed.']], 200)]);
        $this->from('/superadmin/sms')->post('/superadmin/sms', ['user_id' => 2, 'message' => 'Hello Asha'])
            ->assertRedirect('/superadmin/sms')->assertSessionHasErrors('message');
        $this->get('/superadmin/sms')->assertOk()
            ->assertSee('allowed IP list')->assertDontSee('test-password');
        Http::assertSentCount(1);
    }

    public function test_business_shortcut_filters_users_and_preselects_the_requested_owner(): void
    {
        $this->admin();
        DB::table('businesses')->insert(['id' => 2, 'name' => 'Other Business']);
        DB::table('users')->insert(['id' => 4, 'name' => 'Other Owner', 'email' => 'other@example.test',
            'phone' => '0712345680', 'role' => 'business_owner', 'business_id' => 2]);
        $this->get('/superadmin/sms?business_id=1&user_id=2')->assertOk()
            ->assertSee('Asha Shop')->assertSee('Asha Owner')->assertSee('Rudi Businesses')
            ->assertDontSee('other@example.test')->assertDontSee('admin@example.test')
            ->assertSee('name="business_id" value="1"', false)
            ->assertViewHas('selectedUser', fn ($user) => $user->id === 2);
        $this->get('/superadmin/sms?business_id=1&search=Other')->assertOk()->assertSee('No users found.');
    }

    public function test_business_context_can_send_to_one_specific_staff_member(): void
    {
        $this->admin();
        DB::table('users')->where('id', 3)->update(['business_id' => 1, 'phone' => '0712345679']);
        Http::fake(['*' => Http::response([['msg_id' => '123', 'number' => '255712345679',
            'str_response' => '123,255712345679,Send Successful']])]);
        $this->post('/superadmin/sms', ['business_id' => 1, 'user_id' => 3, 'message' => 'Hello staff'])
            ->assertRedirect('/superadmin/sms?business_id=1')->assertSessionHas('success');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => count($request->data()) === 1 && $request[0]['number'] === '255712345679');
    }

    public function test_business_context_cannot_select_or_send_to_a_user_outside_that_business(): void
    {
        $this->admin();
        Http::fake();
        $this->get('/superadmin/sms?business_id=1&user_id=3')->assertNotFound();
        $this->post('/superadmin/sms', ['business_id' => 1, 'user_id' => 3, 'message' => 'Hello'])->assertNotFound();
        Http::assertNothingSent();
    }
}
