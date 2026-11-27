<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\EnsureHasBranch;
use App\Mail\CustomerMessageMail;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerMessageTest extends TestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'services.mshastra.api_url' => 'https://sms.example.test/send', 'services.mshastra.profile_id' => 'test',
            'services.mshastra.password' => 'test', 'services.mshastra.sender_id' => 'STOCKFLOW']);
        DB::purge('sqlite');
        Http::preventStrayRequests();
        Http::fake(['sms.example.test/*' => Http::response([
            ['msg_id' => '123', 'number' => '255712345678', 'str_response' => '123,255712345678,Send Successful'],
        ])]);
        Mail::fake();
        $this->withoutMiddleware([CheckSubscription::class, EnsureHasBranch::class]);
        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable();
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('name');
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('branch_id');
            $t->string('name');
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('branch_id');
            $t->string('status');
        });
        DB::table('businesses')->insert(['id' => 1, 'name' => 'Test Shop', 'email' => 'shop@example.test']);
        DB::table('branches')->insert([
            ['id' => 10, 'business_id' => 1, 'name' => 'Main'],
            ['id' => 11, 'business_id' => 1, 'name' => 'Second'],
        ]);
        DB::table('customers')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Asha', 'phone' => '0712345678', 'email' => 'asha@example.test'],
            ['id' => 2, 'business_id' => 2, 'branch_id' => 20, 'name' => 'Other tenant', 'phone' => null, 'email' => null],
            ['id' => 3, 'business_id' => 1, 'branch_id' => 11, 'name' => 'Other branch', 'phone' => '0712345678', 'email' => null],
        ]);
        $business = Business::find(1)->setRelation('category', null)->setRelation('activeSubscription', null)
            ->setRelation('settings', new Setting(['low_stock_notification' => false]));
        $this->owner = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Owner', 'role' => 'business_owner'])
            ->setRelation('business', $business);
        $this->actingAs($this->owner);
    }

    private function payload(string $channel = 'sms'): array
    {
        $token = (string) Str::uuid();
        $this->withSession(['customer_message_token' => [1 => $token]]);

        return ['channel' => $channel, 'message' => 'Hello Asha, your order is ready.', 'token' => $token];
    }

    public function test_compose_uses_parent_layout_and_only_available_channels(): void
    {
        $this->get('/tenant/customers/1/message')->assertOk()->assertSee('class="sf-shell"', false)
            ->assertSee('value="sms"', false)->assertSee('value="email"', false)->assertSee('asha@example.test');
        DB::table('customers')->where('id', 1)->update(['phone' => null]);
        $this->get('/tenant/customers/1/message')->assertOk()->assertDontSee('value="sms"', false)->assertSee('value="email"', false);
        DB::table('customers')->where('id', 1)->update(['email' => null]);
        $this->get('/tenant/customers/1/message')->assertOk()->assertSee(__('customer_messages.no_contact'))
            ->assertDontSee('id="customerMessageForm"', false);
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_sms_uses_saved_customer_phone_and_duplicate_submission_is_rejected(): void
    {
        $data = $this->payload();
        $data['phone'] = '255799999999';
        $this->post('/tenant/customers/1/message', $data)->assertSessionHas('success')->assertRedirect('/tenant/customers?branch_id=10');
        $this->post('/tenant/customers/1/message', $data)->assertSessionHasErrors('message');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request[0]['number'] === '255712345678' && $request[0]['msg'] === $data['message']);
        Mail::assertNothingSent();
    }

    public function test_email_uses_saved_address_and_business_reply_to(): void
    {
        $data = $this->payload('email');
        $data['email'] = 'unexpected@example.test';
        $this->post('/tenant/customers/1/message', $data)->assertSessionHas('success');
        Mail::assertSent(CustomerMessageMail::class, fn ($mail) => $mail->hasTo('asha@example.test')
            && $mail->messageBody === $data['message'] && $mail->replyAddress === 'shop@example.test');
        $this->post('/tenant/customers/1/message', $data)->assertSessionHasErrors('message');
        Mail::assertSentCount(1);
        Http::assertNothingSent();
        $html = (new CustomerMessageMail('Shop', "Hello <script>alert(1)</script>\nNext line"))->render();
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('<br', $html);
    }

    public function test_invalid_channel_contact_message_or_token_never_sends(): void
    {
        $data = $this->payload();
        $this->post('/tenant/customers/1/message', array_replace($data, ['message' => '   ']))->assertSessionHasErrors('message');
        $this->post('/tenant/customers/1/message', array_replace($data, ['message' => str_repeat('a', 1601)]))->assertSessionHasErrors('message');
        $this->post('/tenant/customers/1/message', array_replace($data, ['channel' => 'whatsapp']))->assertSessionHasErrors('channel');
        $this->post('/tenant/customers/1/message', array_replace($data, ['token' => (string) Str::uuid()]))->assertSessionHasErrors('message');
        DB::table('customers')->where('id', 1)->update(['email' => null, 'phone' => 'invalid']);
        $this->post('/tenant/customers/1/message', $data)->assertSessionHasErrors('channel');
        $this->post('/tenant/customers/1/message', array_replace($data, ['channel' => 'email']))->assertSessionHasErrors('channel');
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_customer_permission_tenant_and_branch_boundaries_are_enforced(): void
    {
        $this->getJson('/tenant/customers/2/message')->assertForbidden();
        $this->postJson('/tenant/customers/2/message', $this->payload())->assertForbidden();
        $this->owner->role = 'seller';
        $this->owner->setRelation('permissions', collect([new Permission(['name' => 'view_customers'])]));
        $this->getJson('/tenant/customers/1/message')->assertForbidden();
        $this->postJson('/tenant/customers/1/message', $this->payload())->assertForbidden();
        $this->owner->setRelation('permissions', collect([new Permission(['name' => 'edit_customers'])]));
        $this->postJson('/tenant/customers/3/message', $this->payload())->assertForbidden();
        $this->get('/tenant/customers/1/message')->assertOk();
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_gateway_failure_preserves_message_and_does_not_report_success_or_retry(): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['sms.example.test/*' => Http::response(['error' => 'Rejected'], 500)]);
        $data = $this->payload();
        $this->post('/tenant/customers/1/message', $data)->assertRedirect('/tenant/customers/1/message')
            ->assertSessionHas('error')->assertSessionMissing('success')->assertSessionHasInput('message', $data['message']);
        $this->post('/tenant/customers/1/message', $data)->assertSessionHasErrors('message');
        Http::assertSentCount(1);
    }

    public function test_email_transport_failure_preserves_message_without_reporting_success(): void
    {
        Mail::shouldReceive('to')->once()->with('asha@example.test')->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Transport unavailable'));
        $data = $this->payload('email');
        $this->post('/tenant/customers/1/message', $data)->assertRedirect('/tenant/customers/1/message')
            ->assertSessionHas('error')->assertSessionMissing('success')->assertSessionHasInput('message', $data['message']);
        Http::assertNothingSent();
    }
}
