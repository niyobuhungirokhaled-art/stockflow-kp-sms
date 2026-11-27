<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\ProductStock;
use App\Models\Subscription;
use App\Services\StockFlowKP\PurchaseService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Support\StockLifecycleTestCase;

class EnterprisePurchaseWorkflowTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('product_serials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_item_id');
        });
        (require database_path('migrations/2026_11_17_110000_add_correction_review_to_purchases.php'))->up();
        $this->plan('Enterprise');
    }

    private function plan(string $name, string $status = 'active'): void
    {
        auth()->user()->business->setRelation('activeSubscription',
            (new Subscription(['status' => $status]))->setRelation('plan', new Plan(['name' => $name])));
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'branch_id' => 1, 'supplier_id' => null, 'purchase_date' => '2026-11-16',
            'store_status' => 'active', 'paid_amount' => 1000,
            'items' => [['product_id' => $this->wire->id, 'quantity' => 2, 'buy_price' => 500]],
        ], $overrides);
    }

    private function staffWithDecisions(array $permissions): void
    {
        $staff = new \App\Models\User(['business_id' => 1, 'branch_id' => 1, 'name' => 'Storekeeper', 'role' => 'store_keeper']);
        $staff->id = 2;
        $staff->setRelation('business', auth()->user()->business);
        $staff->setRelation('permissions', collect($permissions)->map(fn ($name) => new \App\Models\Permission(['name' => $name])));
        $this->actingAs($staff);
    }

    public function test_enterprise_draft_permission_allows_drafts_and_denies_receiving_stock(): void
    {
        $this->staffWithDecisions(['submit_purchase_drafts']);
        $this->postJson('/api/purchases', $this->payload(['store_status' => 'draft']))->assertCreated();
        $draft = \App\Models\Purchase::firstOrFail();
        $this->postJson('/api/purchases', $this->payload())->assertForbidden();
        $this->putJson('/api/purchases/'.$draft->id, $this->payload())->assertForbidden();
        $this->postJson('/api/purchases/'.$draft->id.'/activate')->assertForbidden();
        $this->postJson(route('tenant.purchases.activate', $draft))->assertForbidden();
        $this->assertSame('draft', $draft->fresh()->store_status);
        $this->assertEquals(0, ProductStock::sum('quantity'));
    }

    public function test_enterprise_receive_permission_allows_receiving_and_denies_draft_submission(): void
    {
        $draft = app(PurchaseService::class)->create($this->payload(['store_status' => 'draft']));
        $this->staffWithDecisions(['receive_purchase_stock']);
        $this->postJson('/api/purchases', $this->payload(['store_status' => 'draft']))->assertForbidden();
        $this->putJson('/api/purchases/'.$draft->id, $this->payload(['store_status' => 'draft']))->assertForbidden();
        $this->postJson('/api/purchases/'.$draft->id.'/activate')->assertOk();
        $this->postJson('/api/purchases', $this->payload())->assertCreated();
        $this->assertEquals(4, ProductStock::sum('quantity'));
    }

    public function test_finance_cannot_auto_receive_a_draft_through_payment_without_receive_permission(): void
    {
        $draft = app(PurchaseService::class)->create($this->payload(['store_status' => 'draft']));
        $this->staffWithDecisions(['manage_supplier_payments']);
        $this->postJson('/api/purchases/'.$draft->id.'/payments', [
            'amount' => 100, 'method' => 'cash', 'paid_at' => '2026-11-17',
        ])->assertForbidden();
        $this->assertSame('draft', $draft->fresh()->store_status);
        $this->assertEquals(0, $draft->fresh()->paid_amount);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_other_plans_keep_both_actions_without_enterprise_permissions(): void
    {
        $this->plan('Professional');
        $this->staffWithDecisions(['manage_purchases']);
        $this->postJson('/api/purchases', $this->payload(['store_status' => 'draft']))->assertCreated();
        $this->postJson('/api/purchases', $this->payload())->assertCreated();
    }

    public function test_direct_service_calls_cannot_bypass_enterprise_decision_permissions(): void
    {
        $this->staffWithDecisions(['submit_purchase_drafts']);
        try {
            app(PurchaseService::class)->create($this->payload());
            $this->fail('Receiving stock was allowed without permission.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_manage_purchases_alone_does_not_grant_enterprise_purchase_decisions(): void
    {
        $this->staffWithDecisions(['manage_purchases']);
        $this->postJson('/api/purchases', $this->payload(['store_status' => 'draft']))->assertForbidden();
        $this->postJson('/api/purchases', $this->payload())->assertForbidden();
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_api_ignores_client_paid_amount_for_enterprise_and_returns_supplier_debt(): void
    {
        $response = $this->postJson('/api/purchases', $this->payload(['plan' => 'Professional', 'payment_status' => 'paid']));
        $response->assertCreated()->assertJsonPath('data.paid_amount', '0.00')
            ->assertJsonPath('data.due_amount', '1000.00')->assertJsonPath('data.status', 'unpaid');
        $this->assertDatabaseCount('payments', 0);
        $this->assertEquals(2, ProductStock::where('product_id', $this->wire->id)->sum('quantity'));
    }

    public function test_direct_service_calls_follow_the_same_enterprise_rule(): void
    {
        $purchase = app(PurchaseService::class)->create($this->payload());
        $this->assertEquals(0, $purchase->paid_amount);
        $this->assertEquals(1000, $purchase->due_amount);
        $this->assertSame('unpaid', $purchase->status);
        $this->assertSame(0, Payment::count());
    }

    public function test_draft_edit_and_receive_cannot_create_an_enterprise_initial_payment(): void
    {
        $draft = app(PurchaseService::class)->create($this->payload(['store_status' => 'draft']));
        $this->assertEquals(0, $draft->paid_amount);
        $response = $this->putJson('/api/purchases/'.$draft->id, $this->payload());
        $response->assertOk()->assertJsonPath('data.store_status', 'active')
            ->assertJsonPath('data.paid_amount', '0.00')->assertJsonPath('data.due_amount', '1000.00');
        $this->assertSame(0, Payment::count());
        $this->assertEquals(2, ProductStock::where('product_id', $this->wire->id)->sum('quantity'));
    }

    public function test_resubmission_marks_the_return_corrected_and_notifies_only_the_requester(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        Schema::table('users', fn (Blueprint $table) => $table->string('email')->nullable());
        \Illuminate\Support\Facades\DB::table('users')->insert([
            ['id' => 2, 'business_id' => 1, 'name' => 'Reviewer', 'email' => 'reviewer@example.com'],
            ['id' => 3, 'business_id' => 1, 'name' => 'Other reviewer', 'email' => 'other@example.com'],
        ]);
        $service = app(PurchaseService::class);
        $draft = $service->create($this->payload(['store_status' => 'draft']));
        $draft->forceFill(['correction_review' => [
            'status' => 'returned', 'requested_by_id' => 2, 'requested_by_name' => 'Reviewer',
            'reason' => 'Correct quantity', 'requested_at' => now()->toIso8601String(),
        ]])->save();

        $service->update($draft, $this->payload(['store_status' => 'draft', 'supplier_id' => null]));

        $review = $draft->fresh()->correction_review;
        $this->assertSame('corrected', $review['status']);
        $this->assertSame(1, $review['corrected_by_id']);
        $this->assertNotEmpty($review['corrected_at']);
        $reviewer = \App\Models\User::findOrFail(2);
        $sent = \Illuminate\Support\Facades\Notification::sent($reviewer, \App\Notifications\PurchaseCorrectionSubmitted::class);
        $this->assertCount(2, $sent); // Database now, email after commit.
        $data = $sent->first()->toArray($reviewer);
        $this->assertSame(route('tenant.accounting.payables.index', ['purchase_id' => $draft->id]), $data['url']);
        $this->assertSame($draft->id, $data['purchase_id']);
        \Illuminate\Support\Facades\Notification::assertNotSentTo(\App\Models\User::findOrFail(3), \App\Notifications\PurchaseCorrectionSubmitted::class);

        $service->update($draft, $this->payload(['store_status' => 'draft', 'supplier_id' => null]));
        $this->assertCount(2, \Illuminate\Support\Facades\Notification::sent($reviewer, \App\Notifications\PurchaseCorrectionSubmitted::class));
    }

    public function test_failed_edit_preserves_returned_state_and_sends_no_completion_notice(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $draft = app(PurchaseService::class)->create($this->payload(['store_status' => 'draft']));
        $draft->forceFill(['correction_review' => ['status' => 'returned', 'requested_by_id' => 2]])->save();
        $this->putJson('/api/purchases/'.$draft->id, $this->payload([
            'items' => [['product_id' => $this->wire->id, 'quantity' => 0, 'buy_price' => 500]],
        ]))->assertUnprocessable();
        $this->assertSame('returned', $draft->fresh()->correction_review['status']);
        \Illuminate\Support\Facades\Notification::assertNothingSent();
    }

    public function test_resubmitting_a_corrected_purchase_clears_only_its_correction_notifications(): void
    {
        (require database_path('migrations/2026_07_16_193939_create_notifications_table.php'))->up();
        \Illuminate\Support\Facades\DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Creator']);
        $service = app(PurchaseService::class);
        $draft = $service->create($this->payload(['store_status' => 'draft']));
        $other = $service->create($this->payload(['store_status' => 'draft']));
        $creator = \App\Models\User::findOrFail(1);
        foreach ([$draft, $draft, $other] as $purchase) {
            $creator->notifyNow(new \App\Notifications\PurchaseCorrectionRequested($purchase, 'Correct quantity', 'Finance'), ['database']);
        }
        $creator->notifyNow(new \App\Notifications\UnpaidPurchaseNotification($draft), ['database']);
        $this->assertSame(4, $creator->unreadNotifications()->count());

        $service->update($draft, $this->payload(['store_status' => 'draft', 'supplier_id' => null]));

        $this->assertSame(2, $creator->unreadNotifications()->count());
        $this->assertSame(2, $creator->readNotifications()->count());
        $this->assertSame(1, $creator->unreadNotifications()->where('data->purchase_id', $other->id)->count());
        $this->assertSame(1, $creator->unreadNotifications()->where('type', \App\Notifications\UnpaidPurchaseNotification::class)->count());
        $this->assertSame('draft', $draft->fresh()->store_status);
    }

    public function test_receiving_a_legacy_draft_discards_unapproved_client_payment_fields(): void
    {
        $draft = app(PurchaseService::class)->create($this->payload(['store_status' => 'draft']));
        $draft->update(['paid_amount' => 1000, 'due_amount' => 0, 'status' => 'paid']);
        $this->postJson('/api/purchases/'.$draft->id.'/activate')->assertOk()
            ->assertJsonPath('data.paid_amount', '0.00')->assertJsonPath('data.due_amount', '1000.00');
        $this->assertSame(0, Payment::count());
    }

    public function test_enterprise_online_api_payment_records_supplier_payment(): void
    {
        $purchase = app(PurchaseService::class)->create($this->payload());
        $this->postJson('/api/purchases/'.$purchase->id.'/payments', [
            'amount' => 100, 'method' => 'cash', 'paid_at' => '2026-11-16',
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertEquals(100, $purchase->fresh()->paid_amount);
        $this->assertEquals(900, $purchase->fresh()->due_amount);
        $this->assertSame(1, Payment::count());
    }

    public function test_enterprise_online_api_payment_denies_staff_without_payment_permission(): void
    {
        $purchase = app(PurchaseService::class)->create($this->payload());
        $staff = new \App\Models\User(['business_id' => 1, 'branch_id' => 1, 'name' => 'Storekeeper', 'role' => 'store_keeper']);
        $staff->id = 2;
        $staff->setRelation('business', auth()->user()->business);
        $staff->setRelation('permissions', collect([new \App\Models\Permission(['name' => 'manage_purchases'])]));
        $this->actingAs($staff);

        $this->postJson('/api/purchases/'.$purchase->id.'/payments', [
            'amount' => 100, 'method' => 'cash', 'paid_at' => '2026-11-16',
        ])->assertForbidden()->assertJsonPath('message', 'You do not have permission to record supplier payments.');
        $this->assertEquals(0, $purchase->fresh()->paid_amount);
        $this->assertSame(0, Payment::count());
    }

    public function test_repeated_activation_does_not_erase_a_payment_already_recorded_by_finance(): void
    {
        $service = app(PurchaseService::class);
        $purchase = $service->create($this->payload());
        $service->recordPayment($purchase, ['amount' => 250, 'method' => 'cash', 'paid_at' => '2026-11-16']);
        $service->activatePurchase($purchase->fresh());
        $this->assertEquals(250, $purchase->fresh()->paid_amount);
        $this->assertEquals(750, $purchase->fresh()->due_amount);
        $this->assertSame(1, Payment::count());
    }

    public function test_non_enterprise_and_expired_enterprise_keep_their_initial_payment_workflow(): void
    {
        foreach ([['Professional', 'active'], ['Starter', 'active'], ['Enterprise', 'expired']] as [$name, $status]) {
            $this->plan($name, $status);
            $purchase = app(PurchaseService::class)->create($this->payload(['paid_amount' => 250]));
            $this->assertEquals(250, $purchase->paid_amount);
            $this->assertEquals(750, $purchase->due_amount);
            $this->assertSame('partial', $purchase->status);
            $this->assertEquals(250, $purchase->payments()->sum('amount'));
        }
    }

    public function test_active_purchase_supplier_can_be_updated_without_modifying_products(): void
    {
        \Illuminate\Support\Facades\DB::table('suppliers')->insert([
            ['id' => 10, 'business_id' => 1, 'name' => 'Supplier A'],
            ['id' => 11, 'business_id' => 1, 'name' => 'Supplier B'],
            ['id' => 12, 'business_id' => 2, 'name' => 'Foreign Supplier'],
        ]);

        $purchase = app(PurchaseService::class)->create($this->payload(['supplier_id' => 10]));
        $originalTotal = (float) $purchase->total;
        $originalItem = $purchase->items()->firstOrFail();

        $this->withoutMiddleware([
            \App\Http\Middleware\CheckSubscription::class,
            \App\Http\Middleware\EnsureHasBranch::class,
            \App\Http\Middleware\EnforceProductSalesPermissions::class,
            \App\Http\Middleware\SetBusinessTimezone::class,
        ]);

        $this->put(route('tenant.purchases.update', $purchase), [
            'action' => 'update_supplier',
            'supplier_id' => 11,
            'items' => [['product_id' => $this->wire->id, 'quantity' => 99, 'buy_price' => 1]],
        ])->assertRedirect(route('tenant.purchases.show', $purchase));

        $fresh = $purchase->fresh();
        $this->assertSame(11, (int) $fresh->supplier_id);
        $this->assertEquals($originalTotal, (float) $fresh->total);
        $this->assertSame(1, $fresh->items()->count());
        $this->assertEquals((float) $originalItem->quantity, (float) $fresh->items()->first()->quantity);
        $this->assertEquals((float) $originalItem->buy_price, (float) $fresh->items()->first()->buy_price);

        $this->put(route('tenant.purchases.update', $purchase), [
            'action' => 'update_supplier',
            'supplier_id' => 12,
        ])->assertSessionHasErrors('supplier_id');
        $this->assertSame(11, (int) $purchase->fresh()->supplier_id);
    }
}
