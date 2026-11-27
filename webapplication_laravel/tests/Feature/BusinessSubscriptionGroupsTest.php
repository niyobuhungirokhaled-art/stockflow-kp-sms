<?php

namespace Tests\Feature;

use App\Models\Business;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class BusinessSubscriptionGroupsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->travelTo(\Carbon\Carbon::parse('2026-11-21 23:00:00'));
        Schema::create('businesses', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->timestamps();
        });
        (require database_path('migrations/2026_11_21_210000_add_testing_account_to_businesses.php'))->up();
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->string('status');
            $table->date('end_date')->nullable(); $table->date('trial_ends_at')->nullable();
        });
    }

    private function business(string $name, ?string $status = null, ?string $end = null, bool $testing = false): int
    {
        $id = DB::table('businesses')->insertGetId(['name' => $name, 'is_testing_account' => $testing]);
        if ($status) {
            DB::table('subscriptions')->insert(['business_id' => $id, 'status' => $status,
                'end_date' => $status === 'active' ? $end : null, 'trial_ends_at' => $status === 'trial' ? $end : null]);
        }
        return $id;
    }

    public function test_superadmin_can_mark_and_unmark_testing_without_changing_subscription(): void
    {
        $id = $this->business('Customer', 'active', '2026-12-30');
        $other = $this->business('Other', 'active', '2026-12-30');
        $subscription = (array) DB::table('subscriptions')->where('business_id', $id)->first();
        $admin = (new \App\Models\User)->forceFill(['id' => 1, 'role' => 'super_admin']);
        $controller = app(\App\Http\Controllers\SuperAdmin\SuperAdminController::class);
        foreach ([1, 1, 0, 0] as $value) {
            $request = \Illuminate\Http\Request::create('/', 'POST', ['is_testing_account' => $value]);
            $request->setUserResolver(fn () => $admin);
            $this->assertSame(302, $controller->updateTestingAccount($request, $id)->getStatusCode());
            $this->assertSame((bool) $value, Business::findOrFail($id)->is_testing_account);
            $this->assertTrue(Business::subscriptionGroup($value === 1 ? 'testing' : 'live')->whereKey($id)->exists());
        }
        $this->assertFalse(Business::findOrFail($other)->is_testing_account);
        $this->assertSame($subscription, (array) DB::table('subscriptions')->where('business_id', $id)->first());
    }

    public function test_business_owner_cannot_mark_a_testing_account(): void
    {
        $id = $this->business('Customer');
        $owner = (new \App\Models\User)->forceFill(['role' => 'business_owner']);
        $request = \Illuminate\Http\Request::create('/', 'POST', ['is_testing_account' => 1]);
        $request->setUserResolver(fn () => $owner);
        try {
            app(\App\Http\Controllers\SuperAdmin\SuperAdminController::class)->updateTestingAccount($request, $id);
            $this->fail('Business owner was authorized');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }
        $this->assertFalse(Business::findOrFail($id)->is_testing_account);
    }

    public function test_invalid_testing_value_is_rejected(): void
    {
        $id = $this->business('Customer');
        $request = \Illuminate\Http\Request::create('/', 'POST', ['is_testing_account' => 'yes']);
        $request->setUserResolver(fn () => (new \App\Models\User)->forceFill(['role' => 'super_admin']));
        try {
            app(\App\Http\Controllers\SuperAdmin\SuperAdminController::class)->updateTestingAccount($request, $id);
            $this->fail('Invalid value accepted');
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->assertArrayHasKey('is_testing_account', $error->errors());
        }
        $this->assertFalse(Business::findOrFail($id)->is_testing_account);
    }

    public function test_live_expired_and_testing_are_separate_and_use_latest_subscription_dates(): void
    {
        $this->business('Paid today', 'active', '2026-11-21');
        $this->business('Paid unlimited', 'active');
        $this->business('Trial today', 'trial', '2026-11-21');
        $this->business('Expired paid', 'active', '2026-11-20');
        $this->business('Expired trial', 'trial', '2026-11-20');
        $this->business('Missing trial end', 'trial');
        $this->business('Cancelled', 'cancelled');
        $this->business('No subscription');
        $old = $this->business('Latest expired', 'active', '2026-12-30');
        DB::table('subscriptions')->insert(['business_id' => $old, 'status' => 'expired']);
        $this->business('TESTIONG PETSON', 'active', '2026-12-30', true);
        $live = Business::subscriptionGroup('live')->pluck('name')->all();
        $this->assertEqualsCanonicalizing(['Paid today', 'Paid unlimited', 'Trial today'], $live);
        $this->assertSame(6, Business::subscriptionGroup('expired')->count());
        $this->assertSame(['TESTIONG PETSON'], Business::subscriptionGroup('testing')->pluck('name')->all());
        $this->assertSame(10, Business::subscriptionGroup('all')->count());
        $this->assertTrue(Business::where('name', 'TESTIONG PETSON')->firstOrFail()->is_testing_account);
        foreach (Business::with('activeSubscription')->where('is_testing_account', false)->get() as $business) {
            $expectedLive = $business->activeSubscription && !$business->activeSubscription->isExpired();
            $this->assertSame((bool) $expectedLive, in_array($business->name, $live, true));
        }
    }
}
