<?php

namespace Tests\Feature;

use App\Models\{Business, Permission, Plan, ProductStock, SalesLead, SalesLeadFollowUp, Subscription, User};
use App\Services\Tenant\Leads\LeadReminderService;
use App\Services\StockFlowKP\PurchaseService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Notification, Schema};
use Tests\Support\StockLifecycleTestCase;

class SalesLeadsTest extends StockLifecycleTestCase
{
    private string $layoutDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('users', function (Blueprint $t) {
            $t->unsignedBigInteger('branch_id')->nullable(); $t->string('role')->default('seller');
            $t->string('status')->default('active'); $t->string('email')->nullable();
        });
        Schema::table('customers', function (Blueprint $t) {
            $t->unsignedBigInteger('branch_id')->nullable(); $t->string('phone')->nullable();
            $t->string('email')->nullable(); $t->string('status')->default('active'); $t->timestamps();
        });
        Schema::create('plans', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->unsignedBigInteger('plan_id');
            $t->string('status'); $t->date('end_date')->nullable(); $t->date('trial_ends_at')->nullable();
        });
        Schema::create('permissions', function (Blueprint $t) { $t->id(); $t->string('name'); $t->timestamps(); });
        Schema::create('user_permissions', function (Blueprint $t) { $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('permission_id'); $t->timestamps(); });
        DB::table('plans')->insert(['id' => 1, 'name' => 'Enterprise']);
        DB::table('subscriptions')->insert(['business_id' => 1, 'plan_id' => 1, 'status' => 'active']);
        DB::table('branches')->insert([['id' => 2, 'business_id' => 1, 'name' => 'Second'], ['id' => 3, 'business_id' => 2, 'name' => 'Foreign']]);
        DB::table('businesses')->insert(['id' => 2, 'name' => 'Other business']);
        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => 1, 'name' => 'Owner', 'role' => 'business_owner', 'email' => 'owner@example.com'],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 1, 'name' => 'Salesperson', 'role' => 'seller', 'email' => 'seller@example.com'],
            ['id' => 3, 'business_id' => 1, 'branch_id' => 2, 'name' => 'Other branch', 'role' => 'seller', 'email' => null],
            ['id' => 4, 'business_id' => 2, 'branch_id' => 3, 'name' => 'Foreign', 'role' => 'business_owner', 'email' => null],
        ]);
        (require database_path('migrations/2026_11_17_120000_create_sales_leads_tables.php'))->up();
        (require database_path('migrations/2026_07_16_193939_create_notifications_table.php'))->up();
        $this->withoutMiddleware(\App\Http\Middleware\SetBusinessTimezone::class);
        $this->layoutDirectory = sys_get_temp_dir().'/stockflow-leads-'.uniqid();
        mkdir($this->layoutDirectory.'/layouts', 0700, true);
        file_put_contents($this->layoutDirectory.'/layouts/business.blade.php', "@yield('content') @stack('styles') @stack('scripts')");
        $this->app['view']->getFinder()->prependLocation($this->layoutDirectory);
        $this->actor();
    }
    protected function tearDown(): void
    {
        if (isset($this->layoutDirectory)) {
            unlink($this->layoutDirectory.'/layouts/business.blade.php');
            rmdir($this->layoutDirectory.'/layouts'); rmdir($this->layoutDirectory);
        }
        parent::tearDown();
    }
    private function actor(int $id = 1, array $permissions = []): User
    {
        $user = User::findOrFail($id);
        $business = Business::findOrFail($user->business_id);
        $business->setRelation('settings', null);
        if ($id === 4) $business->setRelation('activeSubscription', (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => 'Enterprise'])));
        $user->setRelation('business', $business);
        foreach ($permissions as $name) {
            $permission = Permission::firstOrCreate(['name' => $name]);
            $user->permissions()->syncWithoutDetaching([$permission->id]);
        }
        $this->actingAs($user);
        return $user;
    }
    private function payload(array $overrides = []): array
    {
        return array_replace([
            'branch_id' => 1, 'customer_name' => 'Prospective customer', 'phone' => '+255712345678',
            'source' => 'whatsapp', 'status' => 'new', 'estimated_value' => 4000, 'assigned_to' => 2,
            'items' => [['product_id' => $this->wire->id, 'quantity' => 2, 'price' => 2000]],
        ], $overrides);
    }
    private function lead(array $overrides = []): SalesLead
    {
        $this->postJson('/api/leads', $this->payload($overrides))->assertCreated();
        return SalesLead::latest('id')->firstOrFail();
    }
    public function test_create_models_items_and_all_web_pages_render(): void
    {
        $this->get(route('tenant.leads.create'))->assertOk()->assertSee(__('leads.customer_details'));
        $lead = $this->lead();
        $this->assertSame(1, (int) $lead->business_id);
        $this->assertSame(1, $lead->items()->count());
        $this->assertDatabaseCount('sales', 0);
        $this->assertEquals(0, ProductStock::sum('quantity'));
        $this->get(route('tenant.leads.index'))->assertOk()->assertSee($lead->customer_name);
        $this->get(route('tenant.leads.show', $lead))->assertOk()->assertSee(__('leads.activities'));
        $this->get(route('tenant.leads.edit', $lead))->assertOk();
        $this->getJson('/api/leads/options?branch_id=1')->assertOk()->assertJsonPath('data.products.0.id', $this->wire->id);
    }
    public function test_enterprise_and_crm_permissions_are_enforced_on_api_and_web(): void
    {
        $this->actor(2);
        $this->getJson('/api/leads')->assertForbidden();
        $this->postJson('/api/leads', $this->payload())->assertForbidden();
        $this->actor(2, ['view_customers']);
        $this->getJson('/api/leads')->assertOk();
        $this->postJson('/api/leads', $this->payload())->assertForbidden();
        $this->actor(2, ['create_customers']);
        $lead = $this->lead();
        $this->putJson('/api/leads/'.$lead->id, $this->payload())->assertForbidden();
        DB::table('plans')->where('id', 1)->update(['name' => 'Professional']);
        $this->actor(1);
        $this->getJson('/api/leads')->assertForbidden();
        $this->getJson(route('tenant.leads.index'))->assertForbidden();
    }
    public function test_tenant_and_branch_scoping_blocks_reads_updates_and_options(): void
    {
        $lead = $this->lead();
        $this->actor(3, ['manage_customers']);
        $this->getJson('/api/leads/'.$lead->id)->assertNotFound();
        $this->getJson('/api/leads')->assertJsonPath('data.total', 0);
        $this->putJson('/api/leads/'.$lead->id, $this->payload())->assertNotFound();
        $this->getJson('/api/leads/options?branch_id=1')->assertForbidden();
        $this->postJson('/api/leads', $this->payload())->assertForbidden();
        $this->actor(4);
        $this->getJson('/api/leads/'.$lead->id)->assertNotFound();
        $this->deleteJson('/api/leads/'.$lead->id)->assertNotFound();
    }
    public function test_foreign_customer_product_and_wrong_branch_assignee_are_rejected(): void
    {
        DB::table('customers')->insert(['id' => 9, 'business_id' => 2, 'branch_id' => 3, 'name' => 'Foreign']);
        $this->postJson('/api/leads', $this->payload(['customer_id' => 9]))->assertUnprocessable();
        $this->postJson('/api/leads', $this->payload(['assigned_to' => 3]))->assertUnprocessable();
        $this->postJson('/api/leads', $this->payload(['items' => [['product_id' => 999, 'quantity' => 1, 'price' => 10]]]))->assertUnprocessable();
        $this->postJson('/api/leads', $this->payload(['phone' => '++++']))->assertUnprocessable();
        $this->assertDatabaseCount('sales_leads', 0);
    }
    public function test_status_activities_follow_ups_and_dashboard_work(): void
    {
        $lead = $this->lead();
        $this->patchJson('/api/leads/'.$lead->id.'/status', ['status' => 'contacted'])->assertOk();
        $this->postJson('/api/leads/'.$lead->id.'/activities', ['type' => 'call', 'body' => 'Customer asked for a quote'])->assertCreated();
        $this->postJson('/api/leads/'.$lead->id.'/follow-ups', ['type' => 'whatsapp', 'scheduled_at' => now()->addHour()->toDateTimeString(), 'notes' => 'Share quotation'])->assertCreated();
        $follow = $lead->followUps()->firstOrFail();
        $this->getJson('/api/leads/dashboard')->assertJsonPath('data.total_leads', 1)->assertJsonPath('data.pending_follow_ups', 1);
        $this->getJson('/api/leads?status=contacted&search=Prospective')->assertJsonPath('data.total', 1);
        $this->patchJson('/api/leads/'.$lead->id.'/follow-ups/'.$follow->id.'/complete')->assertOk();
        $this->getJson('/api/leads/follow-ups')->assertJsonPath('data.total', 0);
        $this->assertNotNull($follow->fresh()->completed_at);
        $this->getJson('/api/leads/'.$lead->id.'/activities')->assertOk()->assertJsonPath('data.total', 5);
    }
    public function test_quotation_reuses_sales_flow_without_stock_and_conversion_is_idempotent(): void
    {
        $lead = $this->lead();
        $this->postJson('/api/leads/'.$lead->id.'/convert', ['target' => 'quotation'])->assertOk()->assertJsonPath('data.sale_status', 'proforma');
        $this->postJson('/api/leads/'.$lead->id.'/convert', ['target' => 'quotation'])->assertOk();
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('customers', 1);
        $this->assertEquals(0, ProductStock::sum('quantity'));
        $this->assertSame('quoted', $lead->fresh()->status);
        $this->get(route('tenant.leads.show', $lead))->assertOk()->assertSee('PRF-');
    }
    public function test_sale_conversion_consumes_stock_once_and_preserves_unpaid_amount(): void
    {
        app(PurchaseService::class)->create(['branch_id' => 1, 'purchase_date' => now()->toDateString(), 'store_status' => 'active', 'items' => [['product_id' => $this->wire->id, 'quantity' => 5, 'buy_price' => 1000]]]);
        $lead = $this->lead();
        $this->postJson('/api/leads/'.$lead->id.'/convert', ['target' => 'quotation'])->assertOk();
        $this->postJson('/api/leads/'.$lead->id.'/convert', ['target' => 'sale', 'paid_amount' => 0])->assertOk()->assertJsonPath('data.sale_status', 'completed');
        $this->postJson('/api/leads/'.$lead->id.'/convert', ['target' => 'sale', 'paid_amount' => 0])->assertOk();
        $this->assertDatabaseCount('sales', 1);
        $this->assertEquals(3, ProductStock::sum('quantity'));
        $this->assertSame('won', $lead->fresh()->status);
        $this->assertEquals(4000, $lead->fresh()->sale->due_amount);
    }
    public function test_failed_conversion_rolls_back_customer_and_sale(): void
    {
        $lead = $this->lead();
        $this->postJson('/api/leads/'.$lead->id.'/convert', ['target' => 'sale'])->assertUnprocessable();
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertNull($lead->fresh()->sale_id);
        $this->assertSame('new', $lead->fresh()->status);
    }
    public function test_conversion_requires_sales_permission(): void
    {
        $lead = $this->lead();
        $this->actor(2, ['manage_customers']);
        $this->postJson('/api/leads/'.$lead->id.'/convert', ['target' => 'quotation'])->assertForbidden();
    }
    public function test_due_reminder_goes_once_to_assigned_salesperson_and_closed_work_is_skipped(): void
    {
        $lead = $this->lead();
        $this->actor(2, ['view_customers']);
        Notification::fake();
        $follow = $lead->followUps()->create(['type' => 'call', 'scheduled_at' => now()->subMinute()]);
        $reminders = app(LeadReminderService::class);
        $this->assertTrue($reminders->send($follow));
        $this->assertFalse($reminders->send($follow));
        Notification::assertSentTo(User::find(2), \App\Notifications\LeadFollowUpDue::class);
        Notification::assertNotSentTo(User::find(1), \App\Notifications\LeadFollowUpDue::class);
        $lead->update(['status' => 'lost']);
        $other = $lead->followUps()->create(['type' => 'call', 'scheduled_at' => now()->subMinute()]);
        $this->assertFalse($reminders->send($other));
        $this->assertNull($other->fresh()->reminded_at);
    }
}
