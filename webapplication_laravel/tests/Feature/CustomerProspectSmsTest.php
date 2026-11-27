<?php

namespace Tests\Feature;

use App\Models\CustomerProspect;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerProspectSmsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role');
            $table->string('status')->default('active');
        });
        foreach (['plan_payments', 'contact_messages'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('status');
            });
        }
        foreach (['2026_10_10_181000_create_customer_prospects_table.php', '2026_10_10_181100_create_customer_visits_table.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        DB::table('users')->insert(['id' => 1, 'name' => 'Administrator', 'role' => 'super_admin']);
        $this->actingAs(User::findOrFail(1));
        config(['services.mshastra' => [
            'api_url' => 'https://mshastra.test/sendsms_api_json.aspx',
            'profile_id' => 'test-profile', 'password' => 'test-password', 'sender_id' => 'STOCKFLOW',
        ]]);
        Http::preventStrayRequests();
    }

    private function prospect(array $data = []): CustomerProspect
    {
        return CustomerProspect::create(array_merge([
            'customer_name' => 'Asha', 'shop_name' => 'Asha Shop', 'owner_phone' => '0712345678',
            'status' => 'new', 'area_address' => 'Kinondoni',
        ], $data));
    }

    private function payload(array $data = []): array
    {
        return array_merge(['select_all' => '0', 'message' => 'Karibu StockFlow. Msaada: 0746118221',
            'submission_token' => (string) Str::uuid()], $data);
    }

    private function fakeSuccess(): void
    {
        Http::fake(fn ($request) => Http::response(array_map(fn ($recipient) => [
            'msg_id' => '123', 'number' => $recipient['number'],
            'str_response' => '123,'.$recipient['number'].',Send Successful',
        ], $request->data())));
    }

    public function test_prospect_page_renders_bulk_controls_and_both_support_numbers(): void
    {
        $this->prospect();
        $this->prospect(['owner_phone' => null]);
        $this->get('/superadmin/customer-prospects')->assertOk()->assertSee('Chagua wote (2)')
            ->assertSee('prospect-select-page')->assertSee('prospect_ids[]', false)
            ->assertSee('0622080947 / 0746118221')->assertSee('form="prospect-sms-form"', false);
    }

    public function test_selected_prospects_use_saved_numbers_and_deduplicate_and_skip_invalid_numbers(): void
    {
        $a = $this->prospect();
        $b = $this->prospect(['owner_phone' => '+255 712 345 678']);
        $c = $this->prospect(['owner_phone' => 'not-a-number']);
        $this->prospect(['owner_phone' => '0712345679']);
        $this->fakeSuccess();
        $this->post('/superadmin/customer-prospects/send-sms', $this->payload(['prospect_ids' => [$a->id, $b->id, $c->id]]))
            ->assertRedirect('/superadmin/customer-prospects')
            ->assertSessionHas('success', fn ($message) => str_contains($message, '1 kati ya 1') && str_contains($message, 'Rekodi 2'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => count($request->data()) === 1 && $request[0]['number'] === '255712345678');
    }

    public function test_select_all_applies_filters_and_includes_records_beyond_the_first_page(): void
    {
        for ($i = 0; $i < 17; $i++) {
            $this->prospect(['owner_phone' => '07123456'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }
        $this->prospect(['status' => 'converted', 'owner_phone' => '0712345699']);
        $this->prospect(['area_address' => 'Arusha', 'owner_phone' => '0712345698']);
        $this->fakeSuccess();
        $this->post('/superadmin/customer-prospects/send-sms', $this->payload([
            'select_all' => '1', 'status' => 'new', 'area' => 'Kinondoni', 'search' => 'Asha',
        ]))->assertSessionHas('success', fn ($message) => str_contains($message, '17 kati ya 17'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => count($request->data()) === 17);
    }

    public function test_validation_and_empty_eligible_selection_do_not_send_sms(): void
    {
        Http::fake();
        $this->from('/superadmin/customer-prospects');
        $this->post('/superadmin/customer-prospects/send-sms', $this->payload())->assertSessionHasErrors('prospect_ids');
        $invalid = $this->prospect(['owner_phone' => null]);
        $this->post('/superadmin/customer-prospects/send-sms', $this->payload(['prospect_ids' => [$invalid->id]]))->assertSessionHasErrors('prospect_ids');
        $this->post('/superadmin/customer-prospects/send-sms', $this->payload(['select_all' => '1', 'message' => ' ']))->assertSessionHasErrors('message');
        $this->post('/superadmin/customer-prospects/send-sms', $this->payload(['select_all' => '1', 'message' => str_repeat('x', 1601)]))->assertSessionHasErrors('message');
        $this->post('/superadmin/customer-prospects/send-sms', $this->payload(['prospect_ids' => [999]]))->assertSessionHasErrors('prospect_ids.0');
        Http::assertNothingSent();
    }

    public function test_repeating_a_submission_token_does_not_send_the_campaign_twice(): void
    {
        $a = $this->prospect();
        $data = $this->payload(['prospect_ids' => [$a->id]]);
        $this->fakeSuccess();
        $this->post('/superadmin/customer-prospects/send-sms', $data)->assertSessionHas('success');
        $this->post('/superadmin/customer-prospects/send-sms', $data)->assertSessionHasErrors('message');
        Http::assertSentCount(1);
    }

    public function test_partial_gateway_acceptance_reports_counts_without_retrying(): void
    {
        $this->prospect();
        $this->prospect(['owner_phone' => '0712345679']);
        Http::fake(['*' => Http::response([
            ['msg_id' => '123', 'number' => '255712345678', 'str_response' => '123,255712345678,Send Successful'],
            ['number' => '255712345679', 'str_response' => 'Invalid Mobile No'],
        ])]);
        $this->post('/superadmin/customer-prospects/send-sms', $this->payload(['select_all' => '1']))
            ->assertSessionHas('sms_warning', fn ($message) => str_contains($message, '1 kati ya 2'));
        Http::assertSentCount(1);
    }

    public function test_non_admins_cannot_send_prospect_sms(): void
    {
        Http::fake();
        $this->actingAs(new User(['id' => 2, 'role' => 'seller', 'status' => 'active']));
        $this->postJson('/superadmin/customer-prospects/send-sms', $this->payload(['select_all' => '1']))->assertForbidden();
        auth()->forgetGuards();
        $this->postJson('/superadmin/customer-prospects/send-sms', $this->payload(['select_all' => '1']))->assertUnauthorized();
        Http::assertNothingSent();
    }
}
