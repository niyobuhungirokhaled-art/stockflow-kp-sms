<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackUserActivity;
use App\Models\{Branch, Business, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class OnlineBranchUsersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('name');
            $t->string('status')->default('active');
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id')->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->string('name');
            $t->string('role')->default('seller');
            $t->string('job_title')->nullable();
            $t->string('profile_image')->nullable();
            $t->string('status')->default('active');
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });
        Schema::create('branch_user', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('branch_id');
            $t->timestamps();
        });

        DB::table('businesses')->insert([
            ['id' => 1, 'name' => 'Alpha Biz'],
            ['id' => 2, 'name' => 'Beta Biz'],
        ]);
        DB::table('branches')->insert([
            ['id' => 1, 'business_id' => 1, 'name' => 'Main Branch', 'status' => 'active'],
            ['id' => 2, 'business_id' => 1, 'name' => 'Kariakoo Branch', 'status' => 'active'],
            ['id' => 3, 'business_id' => 2, 'name' => 'Foreign Branch', 'status' => 'active'],
        ]);
        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => null, 'name' => 'Owner One', 'role' => 'business_owner', 'last_seen_at' => now()],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 2, 'name' => 'Active Seller', 'role' => 'seller', 'last_seen_at' => now()->subMinutes(2)],
            ['id' => 3, 'business_id' => 1, 'branch_id' => 1, 'name' => 'Offline Seller', 'role' => 'seller', 'last_seen_at' => now()->subMinutes(10)],
            ['id' => 4, 'business_id' => 2, 'branch_id' => 3, 'name' => 'Foreign User', 'role' => 'seller', 'last_seen_at' => now()],
        ]);
    }

    public function test_track_user_activity_updates_last_seen_at_with_throttle(): void
    {
        $user = User::findOrFail(3);
        $stale = \Illuminate\Support\Carbon::parse($user->last_seen_at);

        $request = Request::create('/tenant/dashboard', 'GET');
        $request->setUserResolver(fn () => $user);

        (new TrackUserActivity())->handle($request, fn () => response('ok'));
        $firstSeen = \Illuminate\Support\Carbon::parse($user->fresh()->last_seen_at);
        $this->assertTrue($firstSeen->gt($stale));

        $updatedAt = $firstSeen->toDateTimeString();
        $this->travel(20)->seconds();
        (new TrackUserActivity())->handle($request, fn () => response('ok'));
        $this->assertSame($updatedAt, \Illuminate\Support\Carbon::parse($user->fresh()->last_seen_at)->toDateTimeString());
    }

    public function test_online_branch_users_partial_only_shows_active_business_users_to_owner(): void
    {
        $owner = User::findOrFail(1);
        $this->actingAs($owner);

        $method = new \ReflectionMethod(\App\Http\Controllers\Tenant\ReportController::class, 'onlineBranchUsers');
        $method->setAccessible(true);
        $controller = app(\App\Http\Controllers\Tenant\ReportController::class);

        $data = $method->invoke($controller, $owner);
        $this->assertSame(3, $data['totalBusinessUsersCount']);
        $this->assertSame(['Owner One', 'Active Seller'], $data['onlineBranchUsers']->pluck('name')->all());

        $html = view('tenant.partials.online-branch-users', $data)->render();
        $this->assertStringContainsString('Online Branch Users', $html);
        $this->assertStringContainsString('Active Seller', $html);
        $this->assertStringContainsString('Kariakoo Branch', $html);
        $this->assertStringNotContainsString('Offline Seller', $html);
        $this->assertStringNotContainsString('Foreign User', $html);

        $seller = User::findOrFail(2);
        $this->actingAs($seller);
        $sellerData = $method->invoke($controller, $seller);
        $this->assertCount(0, $sellerData['onlineBranchUsers']);
        $this->assertSame('', trim(view('tenant.partials.online-branch-users', $sellerData)->render()));
    }
}
