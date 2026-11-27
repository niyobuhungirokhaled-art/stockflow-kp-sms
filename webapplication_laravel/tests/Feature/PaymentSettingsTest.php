<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class PaymentSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('currency')->nullable();
            foreach (['lipa_namba', 'lipa_name', 'lipa_operator', 'bank_name', 'bank_account_number', 'bank_account_name', 'payment_instructions'] as $field) {
                $table->text($field)->nullable();
            }
            $table->timestamps();
        });
        DB::table('businesses')->insert(['id' => 1, 'name' => 'Business']);
        DB::table('settings')->insert(['business_id' => 1, 'currency' => 'TZS']);
        $user = new User(['name' => 'Owner', 'business_id' => 1, 'role' => 'business_owner']);
        $user->id = 1;
        $this->actingAs($user);
    }

    public function test_payment_fields_are_saved_without_overwriting_other_settings(): void
    {
        $fields = [
            'lipa_namba' => '5544332', 'lipa_name' => 'Demo Store', 'lipa_operator' => 'M-Pesa',
            'bank_name' => 'NMB', 'bank_account_number' => '0150123456700',
            'bank_account_name' => 'Demo Store Ltd', 'payment_instructions' => 'Use our till number.',
        ];
        $this->putJson('/api/settings', $fields)->assertOk()->assertJsonPath('data.bank_account_number', '0150123456700');
        $this->assertDatabaseHas('settings', $fields + ['business_id' => 1, 'currency' => 'TZS']);
        $this->putJson('/api/settings', ['lipa_namba' => ''])->assertOk();
        $this->assertDatabaseHas('settings', ['business_id' => 1, 'lipa_namba' => null, 'bank_name' => 'NMB']);
    }

    public function test_payment_fields_use_the_same_limits_as_the_web(): void
    {
        $this->putJson('/api/settings', ['lipa_namba' => str_repeat('1', 101)])
            ->assertUnprocessable()->assertJsonValidationErrors('lipa_namba');
    }
}
