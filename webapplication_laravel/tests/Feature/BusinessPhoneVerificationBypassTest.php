<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Services\StockFlowKP\BusinessService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BusinessPhoneVerificationBypassTest extends TestCase
{
    public function test_phone_bypass_only_disables_pending_users_in_selected_business(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->boolean('phone_verification_required')->default(true);
            $table->timestamp('phone_verified_at')->nullable();
            $table->boolean('email_verification_required')->default(true);
            $table->timestamps();
        });
        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 75, 'phone_verified_at' => null],
            ['id' => 2, 'business_id' => 76, 'phone_verified_at' => null],
            ['id' => 3, 'business_id' => 75, 'phone_verified_at' => now()],
        ]);
        $business = new Business;
        $business->id = 75;
        $this->mock(BusinessService::class, function ($mock) use ($business) {
            $mock->shouldReceive('getById')->with('75')->andReturn($business);
        });
        $this->withoutMiddleware();
        $this->post(route('superadmin.businesses.bypass-phone-verification', 75))
            ->assertRedirect(route('superadmin.businesses.edit', 75))
            ->assertSessionHas('success', 'Phone verification bypassed for 1 user(s).');

        $this->assertFalse((bool) User::findOrFail(1)->phone_verification_required);
        $this->assertNull(User::findOrFail(1)->phone_verified_at);
        $this->assertTrue((bool) User::findOrFail(1)->email_verification_required);
        $this->assertTrue((bool) User::findOrFail(2)->phone_verification_required);
        $this->assertTrue((bool) User::findOrFail(3)->phone_verification_required);
    }
}
