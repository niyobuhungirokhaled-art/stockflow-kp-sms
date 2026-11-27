<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\StaffController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StaffPasswordUpdateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('job_title')->nullable();
            $table->string('role');
            $table->string('status')->default('active');
            $table->timestamps();
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
        });
        Schema::create('branch_user', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id');
            $table->timestamps();
        });
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('permission_id');
        });
        DB::table('branches')->insert(['id' => 10, 'business_id' => 1]);
        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => null, 'name' => 'Owner', 'email' => 'owner@example.test', 'role' => 'business_owner', 'password' => Hash::make('owner-test-password')],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Staff', 'email' => 'staff@example.test', 'role' => 'seller', 'password' => Hash::make('original-test-password')],
        ]);
        $this->actingAs(User::findOrFail(1));
    }

    private function updateStaff(array $fields): void
    {
        $request = Request::create('/tenant/staff/2', 'PUT', array_replace([
            'name' => 'Updated Staff', 'email' => 'staff@example.test', 'role' => 'seller',
            'status' => 'active', 'branch_id' => 10,
        ], $fields));
        app(StaffController::class)->update($request, User::findOrFail(2));
    }

    public function test_blank_null_or_omitted_password_preserves_the_exact_existing_hash(): void
    {
        $original = User::findOrFail(2)->getRawOriginal('password');
        foreach ([[], ['password' => '', 'password_confirmation' => ''], ['password' => null, 'password_confirmation' => null]] as $fields) {
            $this->updateStaff($fields);
            $staff = User::findOrFail(2);
            $this->assertSame('Updated Staff', $staff->name);
            $this->assertSame($original, $staff->getRawOriginal('password'));
            $this->assertTrue(Hash::check('original-test-password', $staff->password));
        }
    }

    public function test_a_confirmed_new_password_replaces_the_old_password(): void
    {
        $this->updateStaff(['password' => 'replacement-test-password', 'password_confirmation' => 'replacement-test-password']);
        $password = User::findOrFail(2)->password;
        $this->assertTrue(Hash::check('replacement-test-password', $password));
        $this->assertFalse(Hash::check('original-test-password', $password));
    }

    public function test_mismatched_confirmation_preserves_the_existing_password(): void
    {
        $original = User::findOrFail(2)->getRawOriginal('password');
        try {
            $this->updateStaff(['password' => 'replacement-test-password', 'password_confirmation' => 'different-test-password']);
            $this->fail('Mismatched confirmation accepted');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('password', $exception->errors());
            $this->assertSame($original, User::findOrFail(2)->getRawOriginal('password'));
        }
    }
}
