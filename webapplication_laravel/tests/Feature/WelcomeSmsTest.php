<?php

namespace Tests\Feature;

use App\Jobs\SendWelcomeSms;
use App\Models\User;
use App\Services\SmsMessageTemplates;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WelcomeSmsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'services.mshastra.welcome_enabled' => true,
            'services.mshastra.api_url' => 'https://mshastra.test/sendsms_api_json.aspx',
            'services.mshastra.profile_id' => 'test-profile',
            'services.mshastra.password' => 'test-password',
            'services.mshastra.sender_id' => 'STOCKFLOW',
        ]);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('role');
            $table->string('status')->default('active');
            $table->timestamps();
        });
        Bus::fake();
        Http::preventStrayRequests();
    }

    private function newUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Asha', 'phone' => '0712345678', 'role' => 'business_owner', 'status' => 'active',
        ], $attributes));
    }

    public function test_welcome_is_queued_after_commit_and_updates_do_not_queue_it_again(): void
    {
        DB::beginTransaction();
        $user = $this->newUser();
        Bus::assertNothingDispatched();
        DB::commit();
        Bus::assertDispatchedAfterResponse(SendWelcomeSms::class, fn ($job) => $job->userId === $user->id);
        $user->update(['name' => 'Asha Updated']);
        Bus::assertDispatchedAfterResponseTimes(SendWelcomeSms::class, 1);
    }

    public function test_rolled_back_registration_does_not_queue_a_message(): void
    {
        DB::beginTransaction();
        $this->newUser();
        DB::rollBack();
        Bus::assertNothingDispatched();
    }

    public function test_missing_or_invalid_numbers_staff_inactive_and_disabled_accounts_are_skipped(): void
    {
        foreach ([['phone' => null], ['phone' => 'invalid'], ['role' => 'seller'], ['status' => 'inactive']] as $attributes) {
            $this->newUser($attributes);
        }
        config(['services.mshastra.welcome_enabled' => false]);
        $this->newUser();
        Bus::assertNothingDispatched();
    }

    public function test_customer_registration_also_queues_a_welcome(): void
    {
        $user = $this->newUser(['role' => 'customer']);
        Bus::assertDispatchedAfterResponse(SendWelcomeSms::class, fn ($job) => $job->userId === $user->id);
    }

    public function test_job_sends_a_personalized_welcome_without_passwords(): void
    {
        $user = $this->newUser();
        Http::fake(['*' => Http::response([['msg_id' => '123', 'response' => 'send success']])]);
        (new SendWelcomeSms($user->id))->handle();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request[0]['number'] === '255712345678'
            && $request[0]['msg'] === SmsMessageTemplates::welcome($user)
            && str_contains($request[0]['msg'], 'Asha')
            && str_contains($request[0]['msg'], 'https://www.stockflow.world'));
        $this->assertStringContainsString('oda zako', SmsMessageTemplates::welcome(new User(['role' => 'customer'])));
    }

    public function test_gateway_failure_does_not_remove_the_registered_user_or_retry_the_job(): void
    {
        $user = $this->newUser();
        Http::fake(['*' => Http::response([['response' => 'No More Credits']])]);
        $job = new SendWelcomeSms($user->id);
        $job->handle();
        $this->assertSame(1, $job->tries);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        Http::assertSentCount(1);
    }
}
