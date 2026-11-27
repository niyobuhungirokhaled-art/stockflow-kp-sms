<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingPeriod;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\Subscription;
use App\Services\StockFlowKP\SaleService;
use App\Services\StockFlowKP\StockService;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Accounting\OpeningBalanceService;
use App\Services\Tenant\Accounting\SaleJournalService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\StockLifecycleTestCase;

class SaleJournalPostingTest extends StockLifecycleTestCase
{
    public function test_receivables_collects_invoice_payment_once_and_updates_sales_and_ledger(): void
    {
        $sale = $this->sell(['paid_amount' => 1000]);
        $service = app(\App\Services\Tenant\Accounting\SalesReceivablePaymentService::class);
        $data = ['token' => (string) \Illuminate\Support\Str::uuid(), 'amount' => '1500.00', 'method' => 'bank', 'paid_at' => '2026-10-28'];
        $payment = $service->receive(auth()->user(), $sale, $data);
        $this->assertSame($payment->id, $service->receive(auth()->user(), $sale, $data)->id);
        $this->assertSame('2500.00', $sale->fresh()->paid_amount);
        $this->assertSame('1500.00', $sale->fresh()->due_amount);
        $this->assertSame(1500.0, $this->balance('1140'));
        $this->assertSame(1500.0, $this->balance('1121'));
        $this->assertSame(2, Payment::count());
        try {
            $service->receive(auth()->user(), $sale, array_replace($data, ['token' => (string) \Illuminate\Support\Str::uuid(), 'amount' => 2000]));
            $this->fail('Overpayment accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('amount', $error->errors());
        }
        $this->assertSame(2, Payment::count());
        $service->receive(auth()->user(), $sale, array_replace($data, ['token' => (string) \Illuminate\Support\Str::uuid()]));
        $this->assertSame('0.00', $sale->fresh()->due_amount);
        $this->assertSame('paid', $sale->fresh()->payment_status);
    }

    public function test_legacy_invoice_collection_updates_summary_on_payment_date_and_later_sync_does_not_duplicate(): void
    {
        $this->plan('Professional');
        $sale = $this->sell(['paid_amount' => 1000]);
        $this->plan('Enterprise');
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(3000.0, $this->balance('1140'));
        $this->travelTo(Carbon::parse('2026-11-03 12:00:00'));
        app(\App\Services\Tenant\Accounting\SalesReceivablePaymentService::class)->receive(auth()->user(), $sale, [
            'token' => (string) \Illuminate\Support\Str::uuid(), 'amount' => 1500, 'method' => 'bank', 'paid_at' => '2026-11-02',
        ]);
        $adjustment = AccountingJournalEntry::where('entry_type', 'adjusting')->sole();
        $this->assertSame('2026-11-02', $adjustment->entry_date->toDateString());
        $this->assertSame(1500.0, $this->balance('1140'));
        $this->assertSame(1500.0, $this->balance('1121'));
        $count = AccountingJournalEntry::count();
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame($count, AccountingJournalEntry::count());
        $this->assertSame(1500.0, $this->balance('1140'));
        $this->assertSame(1500.0, $this->balance('1121'));
    }

    public function test_receivables_collection_rejects_other_business_and_missing_legacy_ledger(): void
    {
        $this->plan('Professional');
        $sale = $this->sell(['paid_amount' => 1000]);
        $this->plan('Enterprise');
        $service = app(\App\Services\Tenant\Accounting\SalesReceivablePaymentService::class);
        try {
            $service->receive(auth()->user(), $sale, ['token' => (string) \Illuminate\Support\Str::uuid(),
                'amount' => 500, 'method' => 'cash', 'paid_at' => '2026-10-28']);
            $this->fail('An invoice without a posted receivable was collected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('amount', $error->errors());
        }
        $this->assertSame('3000.00', $sale->fresh()->due_amount);
        $this->assertSame(1, Payment::count());
        $sale->business_id = 2;
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $service->authorize(auth()->user(), $sale);
    }

    private function editSale(Sale $sale, array $changes): Sale
    {
        $editing = app(\App\Services\StockFlowKP\SaleEditingService::class);

        return $editing->update(auth()->user(), $sale, array_replace([
            'version' => $editing->version($sale), 'customer_id' => $sale->customer_id,
            'sale_date' => $sale->sale_date->toDateString(),
            'discount' => $sale->discount, 'tax' => $sale->tax, 'additional_charges' => $sale->additional_charges,
            'round_off' => $sale->round_off, 'note' => $sale->note,
        ], $changes));
    }

    public function test_sale_date_can_be_changed_without_changing_amounts_payments_or_stock(): void
    {
        $sale = $this->sell();
        $payment = $sale->payments()->sole()->getAttributes();
        $stock = DB::table('product_stocks')->value('quantity');
        $edited = $this->editSale($sale, ['sale_date' => '2026-10-30']);

        $this->assertSame('2026-10-30', $edited->sale_date->toDateString());
        $this->assertSame($sale->total, $edited->total);
        $this->assertSame($sale->paid_amount, $edited->paid_amount);
        $this->assertSame($sale->due_amount, $edited->due_amount);
        $this->assertSame($payment, $edited->payments()->sole()->getAttributes());
        $this->assertEquals($stock, DB::table('product_stocks')->value('quantity'));
    }

    public function test_invalid_sale_dates_are_rejected(): void
    {
        $sale = $this->sell();
        foreach ([null, '', 'invalid', '2026-02-30'] as $date) {
            try {
                $this->editSale($sale, ['sale_date' => $date]);
                $this->fail('An invalid sale date was accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('sale_date', $error->errors());
            }
        }
        $this->assertSame($sale->sale_date->toDateString(), $sale->fresh()->sale_date->toDateString());
    }

    public function test_date_change_invalidates_a_previously_opened_edit_form(): void
    {
        $sale = $this->sell();
        $editing = app(\App\Services\StockFlowKP\SaleEditingService::class);
        $version = $editing->version($sale);
        // Bypass timestamps to exercise date-specific conflict detection.
        DB::table('sales')->where('id', $sale->id)->update(['sale_date' => '2026-10-30']);
        try {
            $this->editSale($sale, ['version' => $version, 'note' => 'Stale edit']);
            $this->fail('A stale edit was accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('version', $error->errors());
        }
        $this->assertSame('2026-10-30', $sale->fresh()->sale_date->toDateString());
        $this->assertSame($sale->note, $sale->fresh()->note);
    }

    public function test_discount_on_paid_sale_records_confirmed_refund_and_balances_cash_and_receivable(): void
    {
        $sale = $this->sell();
        $sale = $this->editSale($sale, ['discount' => 500, 'record_refund' => 1, 'refund_method' => 'cash']);
        $this->assertSame('3500.00', $sale->total);
        $this->assertSame('3500.00', $sale->paid_amount);
        $this->assertSame('0.00', $sale->due_amount);
        $this->assertSame('paid', $sale->payment_status);
        $refund = $sale->payments()->where('amount', '<', 0)->firstOrFail();
        $this->assertSame('-500.00', $refund->amount);
        $this->assertSame('cash', $refund->method);
        $this->assertSame(3500.0, $this->balance('1110'));
        $this->assertSame(-3500.0, $this->balance('4110'));
        $this->assertSame(0.0, $this->balance('1140'));
        $this->assertSame(2000.0, $this->balance('5110'));
        $this->assertEquals(18, DB::table('product_stocks')->value('quantity'));
        $this->assertSame(2, Payment::count());
        $this->editSale($sale, ['record_refund' => 1, 'refund_method' => 'cash']);
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(2, Payment::count());
        $this->assertSame(3500.0, $this->balance('1110'));
        app(SaleService::class)->delete($sale);
        foreach (['1110', '4110', '1140', '5110', '1150'] as $code) {
            $this->assertSame(0.0, $this->balance($code), $code);
        }
    }

    public function test_refund_requires_confirmation_and_method_and_uses_selected_bank_channel(): void
    {
        $sale = $this->sell();
        foreach ([['refund_method' => 'cash'], ['record_refund' => 1]] as $confirmation) {
            try {
                $this->editSale($sale, ['discount' => 500] + $confirmation);
                $this->fail('An unconfirmed refund was recorded.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('record_refund', $error->errors());
            }
        }
        $this->assertSame(1, Payment::count());
        $this->editSale($sale, ['discount' => 500, 'record_refund' => 1, 'refund_method' => 'bank_transfer']);
        $this->assertSame(4000.0, $this->balance('1110'));
        $this->assertSame(-500.0, $this->balance('1121'));
        $this->assertSame(0.0, $this->balance('1140'));
    }

    public function test_legacy_paid_sale_refund_reconciles_summary_only_once(): void
    {
        $this->plan('Professional');
        $sale = $this->sell();
        $this->plan('Enterprise');
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->editSale($sale, ['discount' => 500, 'record_refund' => 1, 'refund_method' => 'cash']);
        $this->assertSame(3500.0, $this->balance('1110'));
        $this->assertSame(-3500.0, $this->balance('4110'));
        $this->assertSame(0.0, $this->balance('1140'));
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(3500.0, $this->balance('1110'));
    }

    public function test_refund_posting_failure_rolls_back_sale_payment_and_price_adjustment(): void
    {
        $sale = $this->sell();
        $this->travelTo(Carbon::parse('2026-11-02 12:00:00'));
        app(AccountingJournalService::class)->resolveOrCreateOpenPeriodForDate(1, '2026-11-02', 1)
            ->forceFill(['status' => 'closed'])->save();
        $count = AccountingJournalEntry::count();
        try {
            $this->editSale($sale, ['discount' => 500, 'record_refund' => 1, 'refund_method' => 'cash']);
            $this->fail('A refund was posted into a closed period.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('entry_date', $error->errors());
        }
        $this->assertSame('4000.00', $sale->fresh()->total);
        $this->assertSame('4000.00', $sale->fresh()->paid_amount);
        $this->assertSame(1, Payment::count());
        $this->assertSame($count, AccountingJournalEntry::count());
        $this->assertSame(4000.0, $this->balance('1110'));
        $this->assertSame(-4000.0, $this->balance('4110'));
    }

    public function test_editing_discount_updates_receivable_and_revenue_without_changing_stock_or_payments(): void
    {
        $sale = $this->sell(['paid_amount' => 1000]);
        $source = AccountingJournalEntry::where('sync_key', 'sales:sale:'.$sale->id)->firstOrFail();
        $edited = $this->editSale($sale, ['discount' => '500.00', 'tax' => '90.00', 'additional_charges' => '100.00', 'round_off' => '-0.50']);
        $this->assertSame('3689.50', $edited->total);
        $this->assertSame('2689.50', $edited->due_amount);
        $this->assertSame('partial', $edited->payment_status);
        $this->assertSame('0.00', $source->fresh()->lines()->where('credit', 4000)->first()->debit);
        $this->assertSame(-3689.5, $this->balance('4110'));
        $this->assertSame(2689.5, $this->balance('1140'));
        $this->assertSame(1000.0, $this->balance('1110'));
        $this->assertSame(2000.0, $this->balance('5110'));
        $this->assertEquals(18, DB::table('product_stocks')->value('quantity'));
        $this->assertSame(1, Payment::count());
        $count = AccountingJournalEntry::count();
        $this->editSale($edited, ['note' => 'Corrected invoice']);
        $this->assertSame($count, AccountingJournalEntry::count());
    }

    public function test_repeated_edits_and_deletion_cancel_the_adjusted_amounts(): void
    {
        $this->travelTo(Carbon::parse('2026-10-28 12:00:00'));
        $sale = $this->sell(['paid_amount' => 1000]);
        $sale = $this->editSale($sale, ['discount' => 500]);
        $sale = $this->editSale($sale, ['discount' => 750]);
        $this->assertSame(-3250.0, $this->balance('4110'));
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(-3250.0, $this->balance('4110'));
        app(SaleService::class)->delete($sale);
        foreach (['1110', '4110', '1140', '5110', '1150'] as $code) {
            $this->assertSame(0.0, $this->balance($code), $code);
        }
    }

    public function test_edit_rejects_overpayment_stale_versions_and_invalid_customers(): void
    {
        $sale = $this->sell();
        foreach ([['discount' => 500], ['version' => str_repeat('0', 64)], ['customer_id' => 999]] as $change) {
            try {
                $this->editSale($sale, $change);
                $this->fail('An invalid edit was accepted.');
            } catch (ValidationException $error) {
                $this->assertNotEmpty($error->errors());
            }
        }
        $this->assertSame('4000.00', $sale->fresh()->total);
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_edit_rolls_back_when_the_accounting_period_is_closed(): void
    {
        $sale = $this->sell(['paid_amount' => 1000]);
        AccountingPeriod::query()->update(['status' => 'closed']);
        try {
            $this->editSale($sale, ['discount' => 500]);
            $this->fail('A closed-period sale was changed.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('entry_date', $error->errors());
        }
        $this->assertSame('4000.00', $sale->fresh()->total);
        $this->assertSame(-4000.0, $this->balance('4110'));
    }

    public function test_editing_legacy_sale_reconciles_its_summary_without_duplicate_revenue(): void
    {
        $this->plan('Professional');
        $sale = $this->sell(['paid_amount' => 1000]);
        $this->plan('Enterprise');
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->editSale($sale, ['discount' => 500]);
        $this->assertSame(-3500.0, $this->balance('4110'));
        $this->assertSame(2500.0, $this->balance('1140'));
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(-3500.0, $this->balance('4110'));
    }

    public function test_proforma_edit_updates_totals_without_stock_payments_or_journals(): void
    {
        $sale = $this->sell(['sale_status' => 'proforma']);
        $sale = $this->editSale($sale, ['discount' => 500]);
        $this->assertSame('3500.00', $sale->total);
        $this->assertSame('proforma', $sale->payment_status);
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->assertSame(0, Payment::count());
        $this->assertEquals(20, DB::table('product_stocks')->value('quantity'));
    }

    public function test_editing_returned_sale_is_rejected_without_further_changes(): void
    {
        $sale = $this->sell();
        app(SaleService::class)->returnItems($sale, [$sale->items->first()->id => 1], 'cash', 'Return', null, 1);
        $sale = $sale->fresh();
        $count = AccountingJournalEntry::count();
        try {
            $this->editSale($sale, ['note' => 'Changed after return']);
            $this->fail('A returned sale was edited.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('sale', $error->errors());
        }
        $this->assertSame($count, AccountingJournalEntry::count());
        $this->assertSame($sale->note, $sale->fresh()->note);
    }

    public function test_sale_edit_authorization_checks_business_branch_and_creator(): void
    {
        $sale = $this->sell();
        $editing = app(\App\Services\StockFlowKP\SaleEditingService::class);
        $actor = clone auth()->user();
        $cases = [
            ['business_owner', 2, 1, [], 404],
            ['seller', 1, 1, [], 403],
            ['seller', 1, 2, ['edit_sales'], 404],
        ];
        foreach ($cases as [$role, $business, $branch, $permissions, $status]) {
            $actor->forceFill(['role' => $role, 'business_id' => $business, 'branch_id' => $branch]);
            $actor->setRelation('permissions', collect($permissions)->map(fn ($name) => new \App\Models\Permission(['name' => $name])));
            try {
                $editing->authorize($actor, $sale);
                $this->fail('Unauthorized editing was accepted.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
                $this->assertSame($status, $error->getStatusCode());
            }
        }
        $actor->forceFill(['branch_id' => 1, 'id' => 99]);
        try {
            $editing->authorize($actor, $sale);
            $this->fail('A seller accessed another creator’s sale.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            $this->assertSame(404, $error->getStatusCode());
        }
    }

    public function test_sale_edit_form_renders_saved_amounts_and_update_route(): void
    {
        $sale = $this->sell(['paid_amount' => 1000]);
        $directory = sys_get_temp_dir().'/stockflow-sale-edit-'.uniqid();
        mkdir($directory.'/layouts', 0700, true);
        file_put_contents($directory.'/layouts/business.blade.php', "@yield('content')");
        $this->app['view']->getFinder()->prependLocation($directory);
        try {
            $view = app(\App\Http\Controllers\Tenant\SaleController::class)->edit($sale,
                app(\App\Services\StockFlowKP\SaleEditingService::class));
            $html = $view->with('errors', new \Illuminate\Support\ViewErrorBag)->render();
            $this->assertStringContainsString(route('tenant.sales.update', $sale), $html);
            $this->assertStringContainsString('type="date" id="sale-date" name="sale_date" value="'.$sale->sale_date->toDateString().'"', $html);
            $this->assertStringContainsString('name="discount"', $html);
            $this->assertStringContainsString('name="tax"', $html);
            $this->assertStringContainsString('3,000.00', $html);
            request()->setLaravelSession(app('session.store'));
            session()->flashInput(['sale_date' => '2026-10-20']);
            $this->assertStringContainsString('name="sale_date" value="2026-10-20"', $view->render());
        } finally {
            unlink($directory.'/layouts/business.blade.php');
            rmdir($directory.'/layouts');
            rmdir($directory);
        }
    }
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-28 12:00:00'));
        DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Cashier']);
        foreach (['2026_10_27_100000_create_accounting_accounts_table.php',
            '2026_10_27_110000_create_accounting_calendar_tables.php',
            '2026_10_27_120000_create_accounting_journals_tables.php',
            '2026_10_27_140000_create_accounting_account_mappings_table.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        $this->plan('Professional');
        app(StockService::class)->setOpeningStock($this->wire, 20, 1000);
        $this->plan('Enterprise');
    }

    private function plan(string $name): void
    {
        auth()->user()->business->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => $name])));
    }

    private function sell(array $overrides = []): Sale
    {
        return app(SaleService::class)->create(array_replace([
            'branch_id' => 1, 'sale_date' => '2026-10-28', 'paid_amount' => 4000, 'payment_method' => 'cash',
            'items' => [['product_id' => $this->wire->id, 'quantity' => 2, 'price' => 2000]],
        ], $overrides));
    }

    private function balance(string $code): float
    {
        $id = AccountingAccount::where('business_id', 1)->where('code', $code)->value('id');

        return (float) DB::table('accounting_journal_lines')->where('account_id', $id)
            ->selectRaw('COALESCE(SUM(debit - credit), 0) as net')->value('net');
    }

    public function test_new_cash_sale_posts_automatically_and_sync_and_retries_do_not_duplicate_it(): void
    {
        $sale = $this->sell();
        $this->assertSame(4000.0, $this->balance('1110'));
        $this->assertSame(-4000.0, $this->balance('4110'));
        $this->assertSame(0.0, $this->balance('1140'));
        $this->assertSame(2000.0, $this->balance('5110'));
        $this->assertSame(-2000.0, $this->balance('1150'));
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame([1], AccountingJournalEntry::pluck('branch_id')->unique()->all());
        app(SaleJournalService::class)->sale(auth()->user(), $sale);
        app(SaleJournalService::class)->payment(auth()->user(), $sale, $sale->payments->first());
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame(4000.0, $this->balance('1110'));
    }

    public function test_manual_sync_still_includes_legacy_sales_but_excludes_automatic_sales(): void
    {
        $this->plan('Professional');
        $legacy = $this->sell();
        $this->plan('Enterprise');
        $automatic = $this->sell();
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(8000.0, $this->balance('1110'));
        $this->assertSame(-8000.0, $this->balance('4110'));
        $this->assertSame(4000.0, $this->balance('5110'));
        $this->assertFalse(AccountingJournalEntry::where('sync_key', 'sales:sale:'.$legacy->id)->exists());
        $this->assertTrue(AccountingJournalEntry::where('sync_key', 'sales:sale:'.$automatic->id)->exists());
        $this->assertSame(3, AccountingJournalEntry::count());
    }

    public function test_cashier_uses_enterprise_business_plan_and_mobile_mapping(): void
    {
        auth()->user()->role = 'cashier';
        app(ChartOfAccountsService::class)->initialize(1);
        $bankId = AccountingAccount::where('business_id', 1)->where('code', '1121')->value('id');
        DB::table('accounting_account_mappings')->insert(['business_id' => 1, 'mapping_key' => 'payment_mobile', 'account_id' => $bankId]);
        $this->sell(['payment_method' => 'M-Pesa']);
        $this->assertSame(4000.0, $this->balance('1121'));
        $this->assertSame(0.0, $this->balance('1110'));
        $this->assertSame(-4000.0, $this->balance('4110'));
    }

    public function test_entries_follow_the_sale_branch_even_when_cashier_has_a_different_default_branch(): void
    {
        $this->sell(['payment_method' => 'bank']);
        DB::table('branches')->insert(['id' => 2, 'business_id' => 1, 'name' => 'Second']);
        $product = $this->wire->replicate();
        $product->branch_id = 2;
        $product->sku = 'WIRE-SECOND';
        $product->save();
        app(StockService::class)->setOpeningStock($product, 10, 1000);
        $sale = $this->sell(['branch_id' => 2, 'paid_amount' => 2000, 'payment_method' => 'M-Pesa',
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'price' => 2000]]]);
        $entry = AccountingJournalEntry::where('sync_key', 'sales:sale:'.$sale->id)->firstOrFail();
        $this->assertSame(2, (int) $entry->branch_id);
        $paymentEntry = AccountingJournalEntry::where('sync_key', 'sales:payment:'.$sale->payments->first()->id)->firstOrFail();
        $this->assertSame(2, (int) $paymentEntry->branch_id);
        $this->assertSame(4000.0, $this->balance('1121'));
        $this->assertSame(2000.0, $this->balance('1131'));
        $this->assertSame(-6000.0, $this->balance('4110'));
    }

    public function test_other_plans_and_expired_enterprise_subscriptions_do_not_initialize_accounting(): void
    {
        foreach (['Starter', 'Professional', 'Premium'] as $plan) {
            $this->plan($plan);
            $this->sell();
        }
        $this->plan('Enterprise');
        auth()->user()->business->activeSubscription->status = 'expired';
        $this->sell();
        $this->assertSame(4, Sale::count());
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->assertSame(0, AccountingAccount::count());
        $this->assertSame(0, AccountingPeriod::count());
    }

    public function test_proforma_only_posts_after_conversion(): void
    {
        $sale = $this->sell(['sale_status' => 'proforma']);
        $this->assertSame(0, AccountingJournalEntry::count());
        app(SaleService::class)->convertProformaToSale($sale, ['sale_date' => '2026-10-28', 'payment_method' => 'bank', 'paid_amount' => 4000]);
        $this->assertSame(4000.0, $this->balance('1121'));
        $this->assertSame(-4000.0, $this->balance('4110'));
    }

    public function test_later_credit_payment_uses_its_own_date_and_original_receivable_account(): void
    {
        $sale = $this->sell(['paid_amount' => 1000, 'payment_method' => 'mobile']);
        $this->assertSame(3000.0, $this->balance('1140'));
        AccountingPeriod::whereDate('starts_on', '2026-10-01')->update(['status' => 'closed']);
        $id = AccountingAccount::where('business_id', 1)->where('code', '1160')->value('id');
        DB::table('accounting_account_mappings')->insert(['business_id' => 1, 'mapping_key' => 'accounts_receivable', 'account_id' => $id]);
        $payment = app(SaleService::class)->recordPayment($sale, ['amount' => 3000, 'method' => 'bank', 'paid_at' => '2026-11-02']);
        $entry = AccountingJournalEntry::where('sync_key', 'sales:payment:'.$payment->id)->firstOrFail();
        $this->assertSame('2026-11-02', $entry->entry_date->toDateString());
        $this->assertSame(0.0, $this->balance('1140'));
        $this->assertSame(0.0, $this->balance('1160'));
        $this->assertSame(3000.0, $this->balance('1121'));
    }

    public function test_closed_period_rolls_back_sale_payment_and_stock_together(): void
    {
        app(AccountingJournalService::class)->resolveOrCreateOpenPeriodForDate(1, '2026-10-28', 1)->forceFill(['status' => 'closed'])->save();
        try {
            $this->sell();
            $this->fail('A sale in a closed accounting period was accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('entry_date', $error->errors());
        }
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->assertEquals(20, DB::table('product_stocks')->where('product_id', $this->wire->id)->value('quantity'));
    }

    public function test_return_and_delete_reverse_their_net_amounts_without_deleting_journals(): void
    {
        $this->travelTo(Carbon::parse('2026-10-28 12:00:00'));
        $sale = $this->sell();
        $return = app(SaleService::class)->returnItems($sale, [$sale->items->first()->id => 1], 'cash', 'Return', null, 1);
        $this->assertSame(2000.0, $this->balance('1110'));
        $this->assertSame(-2000.0, $this->balance('4110'));
        $this->assertSame(1000.0, $this->balance('5110'));
        app(SaleJournalService::class)->returned(auth()->user(), $sale, $return);
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(3, AccountingJournalEntry::count());
        app(SaleService::class)->delete($sale);
        foreach (['1110', '4110', '1140', '5110', '1150'] as $code) {
            $this->assertSame(0.0, $this->balance($code), $code);
        }
        $this->assertSame(4, AccountingJournalEntry::count());
        $this->assertSame(0, Sale::count());
    }

    public function test_return_line_rounding_cannot_create_a_receivable_credit(): void
    {
        $sale = $this->sell([
            'discount' => 0.01, 'paid_amount' => 2.99,
            'items' => array_fill(0, 3, ['product_id' => $this->wire->id, 'quantity' => 1, 'price' => 1]),
        ]);
        $return = app(SaleService::class)->returnItems(
            $sale, $sale->items->pluck('quantity', 'id')->all(), 'cash', 'Return', null, 1
        );

        $this->assertSame('2.99', $return->return_value);
        $this->assertSame('2.99', $return->refund_amount);
        $this->assertEquals(2.99, $return->items->sum('return_value'));
        $this->assertSame('0.00', $sale->fresh()->due_amount);
        $this->assertSame(0.0, $this->balance('1140'));
        $this->assertSame(0.0, $this->balance('4110'));
        $this->assertSame(0.0, $this->balance('1110'));
    }
}
