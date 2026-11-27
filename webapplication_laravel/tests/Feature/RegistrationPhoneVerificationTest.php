<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireRegistrationEmailVerification;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistrationPhoneVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'services.mshastra' => ['api_url' => 'https://mshastra.test/send', 'profile_id' => 'test', 'password' => 'test', 'sender_id' => 'TEST']]);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email'); $table->string('phone');
            $table->string('password'); $table->boolean('email_verification_required')->default(false);
            $table->timestamp('email_verified_at')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/2026_11_21_120000_add_registration_phone_verification.php'))->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test',
            'phone' => '0712345678', 'password' => Hash::make('password'), 'phone_verification_required' => true]);
        Http::fake(['mshastra.test/*' => Http::response([['msg_id' => '123', 'response' => 'send success']])]);
        $this->withoutMiddleware();
    }

    public function test_sms_code_is_hashed_and_verification_unblocks_user(): void
    {
        $user = User::findOrFail(1);
        $this->actingAs($user)->post(route('phone-verification.send'))->assertSessionHas('status');
        preg_match('/\b([0-9]{6})\b/', Http::recorded()->last()[0]->data()[0]['msg'], $match);
        $this->assertTrue(Hash::check($match[1], DB::table('registration_phone_codes')->value('code_hash')));
        $this->post(route('phone-verification.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->phone_verified_at);
        $this->post(route('phone-verification.verify'), ['code' => $match[1]])->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertDatabaseCount('registration_phone_codes', 0);
    }

    public function test_unverified_phone_blocks_web_and_api(): void
    {
        $user = User::findOrFail(1);
        $middleware = new RequireRegistrationEmailVerification;
        foreach (['/dashboard' => 302, '/api/products' => 403] as $path => $status) {
            $request = Request::create($path);
            $request->setUserResolver(fn () => $user);
            $this->assertSame($status, $middleware->handle($request, fn () => response('allowed'))->getStatusCode());
        }
    }
}
