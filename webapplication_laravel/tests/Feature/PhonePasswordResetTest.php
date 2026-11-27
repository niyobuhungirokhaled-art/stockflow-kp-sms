<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PhonePasswordResetTest extends TestCase
{
    private bool $smsAccepted = true;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'services.mshastra' => [
                'api_url' => 'https://mshastra.test/send', 'profile_id' => 'test-profile',
                'password' => 'test-password', 'sender_id' => 'STOCKFLOW', 'welcome_enabled' => false,
            ],
        ]);
        DB::purge('sqlite');
        Schema::create('contact_infos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('password');
            $table->string('role')->default('business_owner');
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();
        });
        foreach (['2014_10_12_100000_create_password_reset_tokens_table.php', '2019_12_14_000001_create_personal_access_tokens_table.php', '2026_11_16_120000_create_phone_password_resets_table.php', '2026_11_16_133000_add_account_candidates_to_phone_password_resets_table.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        DB::table('users')->insert([
            'id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test',
            'phone' => '0712345678', 'password' => Hash::make('original-password'),
        ]);
        Http::preventStrayRequests();
        Http::fake(['mshastra.test/*' => fn () => Http::response($this->smsAccepted
            ? [['msg_id' => '123', 'response' => 'send success']]
            : [['response' => 'Insufficient balance']])]);
    }

    private function sendCode(array $fields = []): string
    {
        $this->post(route('password.otp.send'), $fields + ['phone' => '+255712345678'])
            ->assertRedirect(route('password.otp.verify'))->assertSessionHas('status', __('password_otp.sent'));
        $requests = Http::recorded();
        preg_match('/\b([0-9]{6})\b/', $requests->last()[0]->data()[0]['msg'], $matches);

        return $matches[1];
    }

    private function newPassword(array $fields = []): array
    {
        return $fields + ['password' => 'replacement-password', 'password_confirmation' => 'replacement-password'];
    }

    public function test_full_phone_verification_reset_and_one_time_consumption(): void
    {
        $user = User::findOrFail(1);
        $user->createToken('Existing device');
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'old-email-token']);
        $code = $this->sendCode();
        $record = DB::table('phone_password_resets')->sole();
        $this->assertNotSame($code, $record->otp_hash);
        $this->assertTrue(Hash::check($code, $record->otp_hash));
        $this->assertStringNotContainsString($code, json_encode(session('password_recovery')));
        Http::assertSent(fn ($request) => $request[0]['number'] === '255712345678');
        $this->get(route('password.otp.verify'))->assertOk()->assertSee('one-time-code', false);
        $this->post(route('password.otp.check'), ['otp' => $code])->assertRedirect(route('password.otp.reset'));
        $this->assertNull(DB::table('phone_password_resets')->sole()->otp_hash);
        $this->get(route('password.otp.reset'))->assertOk()->assertSee('name="password_confirmation"', false);
        $state = session('password_recovery');
        $this->post(route('password.otp.update'), $this->newPassword())->assertRedirect(route('login'))
            ->assertSessionHas('status', __('password_otp.success'))->assertSessionMissing('password_recovery');
        $this->assertTrue(Hash::check('replacement-password', $user->fresh()->password));
        $this->assertFalse(Hash::check('original-password', $user->fresh()->password));
        $this->assertNotNull($user->fresh()->remember_token);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertDatabaseCount('phone_password_resets', 0);
        $this->withSession(['password_recovery' => $state])->post(route('password.otp.update'), $this->newPassword())
            ->assertRedirect(route('password.request'));
        $this->assertGuest();
        $this->assertTrue(auth()->validate(['email' => $user->email, 'password' => 'replacement-password']));
    }

    public function test_new_password_cannot_be_viewed_or_saved_before_otp_verification(): void
    {
        $this->get(route('password.otp.reset'))->assertRedirect(route('password.request'));
        $this->sendCode();
        $this->get(route('password.otp.reset'))->assertRedirect(route('password.request'));
        $this->post(route('password.otp.update'), $this->newPassword())->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('original-password', User::find(1)->password));
    }

    public function test_five_wrong_codes_lock_the_challenge_even_when_the_correct_code_is_later_submitted(): void
    {
        $code = $this->sendCode();
        for ($i = 0; $i < 5; $i++) {
            $this->from(route('password.otp.verify'))->post(route('password.otp.check'), ['otp' => '000000'])
                ->assertSessionHasErrors('otp');
        }
        $this->assertSame(5, DB::table('phone_password_resets')->sole()->attempts);
        $this->post(route('password.otp.check'), ['otp' => $code])->assertSessionHasErrors('otp');
        $this->get(route('password.otp.reset'))->assertRedirect(route('password.request'));
    }

    public function test_expired_codes_and_verified_sessions_are_rejected(): void
    {
        $code = $this->sendCode();
        $this->travel(11)->minutes();
        $this->post(route('password.otp.check'), ['otp' => $code])->assertSessionHasErrors('otp');
        $code = $this->sendCode();
        $this->post(route('password.otp.check'), ['otp' => $code])->assertRedirect(route('password.otp.reset'));
        $this->travel(11)->minutes();
        $this->post(route('password.otp.update'), $this->newPassword())->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('original-password', User::find(1)->password));
    }

    public function test_unknown_numbers_do_not_expose_account_existence(): void
    {
        $this->post(route('password.otp.send'), ['phone' => '0711111111'])
            ->assertRedirect(route('password.otp.verify'))->assertSessionHas('status', __('password_otp.sent'));
        Http::assertNothingSent();
        $this->get(route('password.otp.verify'))->assertOk();
        $this->post(route('password.otp.check'), ['otp' => '123456'])->assertSessionHasErrors('otp');
    }

    public function test_shared_number_receives_one_sms_and_requires_account_selection_after_verification(): void
    {
        DB::table('users')->insert([
            'id' => 2, 'name' => 'Other', 'email' => 'other@example.test',
            'phone' => '+255 712 345 678', 'password' => Hash::make('other-password'),
        ]);
        $code = $this->sendCode();
        Http::assertSentCount(1);
        $this->get(route('password.otp.verify'))->assertOk()->assertDontSee('owner@example.test')->assertDontSee('other@example.test');
        $this->get(route('password.otp.reset'))->assertRedirect(route('password.request'));
        $this->post(route('password.otp.check'), ['otp' => $code])->assertRedirect(route('password.otp.reset'));
        $this->get(route('password.otp.reset'))->assertOk()->assertSee('owner@example.test')->assertSee('other@example.test');
        $this->post(route('password.otp.update'), $this->newPassword())->assertSessionHasErrors('account_id');
        $this->post(route('password.otp.update'), $this->newPassword(['account_id' => 999]))->assertSessionHasErrors('account_id');
        $this->assertTrue(Hash::check('original-password', User::find(1)->password));
        $this->assertTrue(Hash::check('other-password', User::find(2)->password));
        $this->post(route('password.otp.update'), $this->newPassword(['account_id' => 2]))->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('original-password', User::find(1)->password));
        $this->assertTrue(Hash::check('replacement-password', User::find(2)->password));
    }

    public function test_optional_email_still_limits_recovery_to_the_requested_account(): void
    {
        DB::table('users')->insert([
            'id' => 2, 'name' => 'Other', 'email' => 'other@example.test',
            'phone' => '+255 712 345 678', 'password' => Hash::make('other-password'),
        ]);
        $code = $this->sendCode(['email' => 'other@example.test']);
        $this->post(route('password.otp.check'), ['otp' => $code])->assertRedirect(route('password.otp.reset'));
        $this->get(route('password.otp.reset'))->assertOk()->assertDontSee('owner@example.test');
        $this->post(route('password.otp.update'), $this->newPassword(['account_id' => 1]))->assertSessionHasErrors('account_id');
        $this->post(route('password.otp.update'), $this->newPassword())->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('original-password', User::find(1)->password));
        $this->assertTrue(Hash::check('replacement-password', User::find(2)->password));
    }

    public function test_resend_cooldown_uses_normalized_phone_and_new_code_invalidates_the_previous_challenge(): void
    {
        $oldCode = $this->sendCode();
        $oldState = session('password_recovery');
        $this->post(route('password.otp.send'), ['phone' => '0712345678'])->assertSessionHasErrors('phone');
        Http::assertSentCount(1);
        $this->travel(61)->seconds();
        $newCode = $this->sendCode();
        $newState = session('password_recovery');
        $this->assertNotSame($oldState['id'], $newState['id']);
        $this->assertDatabaseMissing('phone_password_resets', ['id' => $oldState['id']]);
        $this->withSession(['password_recovery' => $oldState])->post(route('password.otp.check'), ['otp' => $oldCode])->assertSessionHasErrors('otp');
        $this->withSession(['password_recovery' => $newState])->post(route('password.otp.check'), ['otp' => $newCode])->assertRedirect(route('password.otp.reset'));
    }

    public function test_otp_and_verified_proof_cannot_be_used_from_another_session(): void
    {
        $code = $this->sendCode();
        $state = session('password_recovery');
        $this->withSession(['password_recovery' => array_replace($state, ['secret' => 'different-browser'])])
            ->post(route('password.otp.check'), ['otp' => $code])->assertSessionHasErrors('otp');
        $this->withSession(['password_recovery' => $state])->post(route('password.otp.check'), ['otp' => $code])
            ->assertRedirect(route('password.otp.reset'));
        $this->withSession(['password_recovery' => array_replace($state, ['secret' => 'different-browser'])])
            ->post(route('password.otp.update'), $this->newPassword())->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('original-password', User::find(1)->password));
    }

    public function test_sms_failure_does_not_create_a_usable_challenge_or_reveal_account_existence(): void
    {
        $this->smsAccepted = false;
        $this->post(route('password.otp.send'), ['phone' => '0712345678'])
            ->assertRedirect(route('password.otp.verify'))->assertSessionHas('status', __('password_otp.sent'));
        $this->assertDatabaseCount('phone_password_resets', 0);
        $this->post(route('password.otp.check'), ['otp' => '123456'])->assertSessionHasErrors('otp');
    }

    public function test_password_confirmation_and_minimum_length_are_enforced_after_verification(): void
    {
        $code = $this->sendCode();
        $this->post(route('password.otp.check'), ['otp' => $code]);
        foreach ([['password_confirmation' => 'wrong-password'], ['password' => 'short', 'password_confirmation' => 'short']] as $fields) {
            $this->post(route('password.otp.update'), $this->newPassword($fields))->assertSessionHasErrors('password');
            $this->assertTrue(Hash::check('original-password', User::find(1)->password));
        }
        $this->post(route('password.otp.update'), $this->newPassword())->assertRedirect(route('login'));
    }

    public function test_changing_the_registered_phone_or_password_invalidates_the_verified_proof(): void
    {
        $code = $this->sendCode();
        $this->post(route('password.otp.check'), ['otp' => $code]);
        DB::table('users')->where('id', 1)->update(['phone' => '0712345679']);
        $this->post(route('password.otp.update'), $this->newPassword())->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('original-password', User::find(1)->password));
        $code = $this->sendCode(['phone' => '0712345679']);
        $this->post(route('password.otp.check'), ['otp' => $code]);
        DB::table('users')->where('id', 1)->update(['password' => Hash::make('changed-elsewhere')]);
        $this->post(route('password.otp.update'), $this->newPassword())->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('changed-elsewhere', User::find(1)->password));
    }

    public function test_phone_validation_and_hourly_limit(): void
    {
        $this->post(route('password.otp.send'), ['phone' => 'not-a-number'])->assertSessionHasErrors('phone');
        for ($i = 0; $i < 5; $i++) {
            $this->sendCode();
            $this->travel(61)->seconds();
        }
        $this->post(route('password.otp.send'), ['phone' => '0712345678'])->assertSessionHasErrors('phone');
        Http::assertSentCount(5);
    }

    public function test_recovery_screen_translations_and_login_entry_point(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false);
        foreach (['en', 'sw'] as $locale) {
            $this->withSession(['user_selected_locale' => $locale])->get(route('password.request'))
                ->assertOk()->assertSee('name="phone"', false)->assertSee('name="email"', false)
                ->assertDontSee('password_otp.')->assertHeader('Cache-Control', 'no-store, private');
        }
    }

    public function test_otp_is_not_flashed_to_the_session_on_validation_errors(): void
    {
        $this->sendCode();
        $this->post(route('password.otp.check'), ['otp' => '12345'])
            ->assertSessionHasErrors('otp')->assertSessionMissing('_old_input.otp');
        $this->assertSame(0, DB::table('phone_password_resets')->sole()->attempts);
    }

    public function test_send_and_verify_requests_have_separate_ip_limits(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('password.otp.send'), ['phone' => '071111111'.$i])->assertRedirect(route('password.otp.verify'));
        }
        $this->post(route('password.otp.send'), ['phone' => '0711111119'])->assertStatus(429);
        for ($i = 0; $i < 15; $i++) {
            $this->post(route('password.otp.check'), ['otp' => '123456'])->assertSessionHasErrors('otp');
        }
        $this->post(route('password.otp.check'), ['otp' => '123456'])->assertStatus(429);
        Http::assertNothingSent();
    }
}
