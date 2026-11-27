<?php

namespace Tests\Feature;

use App\Http\Middleware\SetBusinessTimezone;
use App\Models\AccountingAccount;
use App\Models\AccountingFiscalYear;
use App\Models\AccountingJournalEntry;
use App\Models\Business;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\Subscription;
use App\Models\User;
use App\Services\StockFlowKP\PurchaseService;
use App\Services\StockFlowKP\StockService;
use App\Services\Tenant\Accounting\AccountingCalendarService;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\AccountingMappingService;
use App\Services\Tenant\Accounting\AccountingReportService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Accounting\InventoryAccountingReconciliation;
use App\Services\Tenant\Accounting\OpeningBalanceService;
use App\Services\Tenant\Accounting\PurchaseJournalService;
use App\Services\Tenant\Accounting\PurchaseSyncAudit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PayableJournalPostingTest extends TestCase
{
    private string $viewDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('ACCOUNTING_TEST_SOCKET')) {
            config(['database.default' => 'accounting_test', 'database.connections.accounting_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_accounting_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('accounting_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('Requires SQLite or an isolated ACCOUNTING_TEST_SOCKET database.');
        }

        Schema::dropAllTables();
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->string('status')->default('active');
            $table->boolean('is_main')->default(true);
        });
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->string('module');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('plan_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('permission_id');
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('name');
            $table->string('role');
            $table->timestamps();
        });
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->date('sale_date');
            $table->string('sale_status')->nullable();
            $table->string('payment_status')->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
        });
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sale_id');
            $table->decimal('total_cost', 15, 2)->default(0);
        });
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_no')->nullable();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->date('purchase_date');
            $table->string('store_status')->default('active');
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
        });
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name')->nullable();
        });
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->date('expense_date');
            $table->decimal('amount', 15, 2)->default(0);
        });

        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Owner', 'role' => 'business_owner'],
            ['id' => 2, 'business_id' => 2, 'branch_id' => 20, 'name' => 'Other Owner', 'role' => 'business_owner'],
        ]);
        DB::table('businesses')->insert([['id' => 1, 'name' => 'Enterprise Shop'], ['id' => 2, 'name' => 'Other Shop']]);
        DB::table('branches')->insert([['id' => 10, 'business_id' => 1, 'name' => 'Main'], ['id' => 20, 'business_id' => 2, 'name' => 'Other']]);
        DB::table('plans')->insert([['id' => 1, 'name' => 'Enterprise'], ['id' => 2, 'name' => 'Professional']]);

        (require database_path('migrations/2026_10_27_100000_create_accounting_accounts_table.php'))->up();
        (require database_path('migrations/2026_10_27_100100_add_chart_of_accounts_permissions.php'))->up();
        (require database_path('migrations/2026_10_27_110000_create_accounting_calendar_tables.php'))->up();
        (require database_path('migrations/2026_10_27_110100_add_accounting_calendar_permissions.php'))->up();
        (require database_path('migrations/2026_10_27_120000_create_accounting_journals_tables.php'))->up();
        (require database_path('migrations/2026_10_27_120100_add_accounting_journal_and_statement_permissions.php'))->up();

        Schema::table('purchases', function (Blueprint $table) {
            $table->string('status')->default('unpaid');
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_11_17_110000_add_correction_review_to_purchases.php'))->up();
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id');
            $table->unsignedBigInteger('product_id');
        });
        (require database_path('migrations/2026_08_30_123646_create_sale_item_allocations_table.php'))->up();
        (require database_path('migrations/2026_04_04_000015_create_payments_table.php'))->up();
        (require database_path('migrations/2026_10_29_120000_add_supplier_payment_funding_source.php'))->up();
        (require database_path('migrations/2026_11_14_190000_add_purchase_payment_reversals_and_discount_adjustments.php'))->up();
        (require database_path('migrations/2026_10_27_140000_create_accounting_account_mappings_table.php'))->up();
        (require database_path('migrations/2026_10_27_160000_create_cash_bank_accounts_table.php'))->up();
        (require database_path('migrations/2026_10_29_130000_add_cash_bank_branch_access.php'))->up();
        $this->withoutMiddleware(SetBusinessTimezone::class);

        $this->viewDirectory = sys_get_temp_dir().'/stockflow-accounting-views-'.uniqid();
        mkdir($this->viewDirectory.'/layouts', 0700, true);
        file_put_contents($this->viewDirectory.'/layouts/business.blade.php', "@yield('content') @stack('scripts')");
        $this->app['view']->getFinder()->prependLocation($this->viewDirectory);
        $this->actor();
    }

    protected function tearDown(): void
    {
        if (isset($this->viewDirectory)) {
            unlink($this->viewDirectory.'/layouts/business.blade.php');
            rmdir($this->viewDirectory.'/layouts');
            rmdir($this->viewDirectory);
        }
        parent::tearDown();
    }

    private function actor(string $role = 'business_owner', string $plan = 'Enterprise', array $permissions = [], int $businessId = 1): User
    {
        $business = Business::findOrFail($businessId);
        $business->setRelation('activeSubscription', (new Subscription(['status' => 'active']))
            ->setRelation('plan', new Plan(['name' => $plan])));
        $business->setRelation('settings', null);
        $user = (new User)->forceFill(['id' => $businessId, 'name' => 'Owner', 'business_id' => $businessId, 'branch_id' => $businessId === 1 ? 10 : 20, 'role' => $role]);
        $user->setRelation('business', $business);
        $user->setRelation('permissions', collect($permissions)->map(fn ($name) => new Permission(['name' => $name])));
        if ($role === 'accountant') {
            $user->setRelation('managedBranches', collect());
        }
        $this->actingAs($user);

        return $user;
    }

    private function setupChartAndYear(): AccountingFiscalYear
    {
        app(ChartOfAccountsService::class)->initialize(1);

        return app(AccountingCalendarService::class)->create(auth()->user(), [
            'name' => 'FY 2026',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
        ]);
    }

    private function configureFundingAccount(string $code, ?int $owner = null, array $branches = [10]): \App\Models\CashBankAccount
    {
        return app(\App\Services\Tenant\Accounting\CashBankService::class)->save(auth()->user(), [
            'name' => 'Funding '.$code, 'account_id' => $this->accountId($code),
            'type' => $code === '1110' ? 'cash' : ($code === '1131' ? 'mobile' : 'bank'),
            'is_active' => true, 'branch_id' => $owner, 'sharing_configured' => 1,
            'owner_branch_id' => $owner, 'allowed_branch_ids' => $branches,
        ]);
    }

    private function accountId(string $code): int
    {
        return (int) AccountingAccount::where('business_id', 1)->where('code', $code)->value('id');
    }

    private function purchase(array $overrides = []): Purchase
    {
        return Purchase::create(array_merge([
            'business_id' => 1, 'branch_id' => 10, 'purchase_no' => 'PUR-'.(Purchase::count() + 1),
            'purchase_date' => '2026-09-15', 'total' => 1000, 'paid_amount' => 0,
            'due_amount' => 1000, 'store_status' => 'active', 'status' => 'unpaid', 'created_by' => 1,
        ], $overrides));
    }

    private function entry(string $key): AccountingJournalEntry
    {
        return AccountingJournalEntry::where('business_id', 1)->where('sync_key', $key)->with('lines.account')->firstOrFail();
    }

    private function assertLine(AccountingJournalEntry $entry, string $code, float $debit, float $credit): void
    {
        $line = $entry->lines->first(fn ($line) => $line->account->code === $code);
        $this->assertNotNull($line, 'Missing account '.$code);
        $this->assertSame($debit, (float) $line->debit);
        $this->assertSame($credit, (float) $line->credit);
    }

    public function test_supplier_payment_reversal_restores_due_preserves_history_and_allows_repayment(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14'));
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 1000, 'method' => 'cash', 'paid_at' => '2026-10-02']);
        $original = $this->entry('payables:payment:'.$payment->id);
        $url = route('tenant.accounting.payables.payments.reverse', [$purchase, $payment]);
        $this->post($url, ['reason' => 'Wrong payment', 'reversal_date' => '2026-11-14'])->assertSessionHasNoErrors()->assertRedirect();
        $purchase->refresh();
        $this->assertEquals(0, $purchase->paid_amount);
        $this->assertEquals(1000, $purchase->due_amount);
        $this->assertSame('unpaid', $purchase->status);
        $this->assertEquals(1000, $payment->fresh()->amount);
        $this->assertEquals(-1000, $payment->reversal->amount);
        $this->assertSame('reversed', $original->fresh()->status);
        $this->assertLine($this->entry('payables:payment:'.$payment->reversal->id), '1110', 1000, 0);
        $this->assertLine($this->entry('payables:payment:'.$payment->reversal->id), '2110', 0, 1000);
        $this->assertEquals(0, $purchase->payments()->sum('amount'));
        $this->assertEquals(1000, app(AccountingReportService::class)->financialStatements(1, ['to_date' => '2026-11-14'])['totalLiabilities']);
        $this->postJson($url, ['reason' => 'Retry', 'reversal_date' => '2026-11-14'])->assertUnprocessable();
        $this->assertSame(2, Payment::count());
        app(PurchaseService::class)->recordPayment($purchase, ['amount' => 500, 'method' => 'cash', 'paid_at' => '2026-11-14']);
        $this->assertEquals(500, $purchase->fresh()->due_amount);
    }

    public function test_purchase_with_any_sold_stock_hides_reversal_and_rejects_direct_requests(): void
    {
        $this->setupChartAndYear();
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        DB::table('products')->insert(['id' => 1, 'name' => 'Test item']);
        DB::table('sale_items')->insert(['id' => 1, 'sale_id' => 1]);
        $purchase = $this->purchase();
        $itemId = DB::table('purchase_items')->insertGetId(['purchase_id' => $purchase->id, 'product_id' => 1]);
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 500, 'method' => 'cash', 'paid_at' => '2026-10-02']);
        $journal = $this->entry('payables:payment:'.$payment->id);

        // The page was available before the sale, then even a fractional sale blocks reversal.
        $this->get(route('tenant.accounting.payables.index'))->assertOk()
            ->assertSee('data-bs-target="#reversePurchasePayments-'.$purchase->id.'"', false);
        DB::table('sale_item_allocations')->insert([
            'sale_item_id' => 1, 'purchase_item_id' => $itemId, 'quantity' => 0.25, 'unit_cost' => 100,
        ]);
        $this->get(route('tenant.accounting.payables.index'))->assertOk()
            ->assertDontSee('data-bs-target="#reversePurchasePayments-'.$purchase->id.'"', false)
            ->assertDontSee('id="reversePurchasePayments-'.$purchase->id.'"', false);
        $this->postJson(route('tenant.accounting.payables.payments.reverse', [$purchase, $payment]), [
            'reason' => 'Reverse payment', 'reversal_date' => now()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('payment');
        $this->assertEquals(500, $purchase->fresh()->paid_amount);
        $this->assertEquals(500, $purchase->fresh()->due_amount);
        $this->assertSame('posted', $journal->fresh()->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('sale_item_allocations', 1);

        // A different purchase of the same product remains reversible if its own stock was not sold.
        $unsold = $this->purchase();
        DB::table('purchase_items')->insert(['purchase_id' => $unsold->id, 'product_id' => 1]);
        $unsoldPayment = app(PurchaseService::class)->recordPayment($unsold, ['amount' => 500, 'method' => 'cash', 'paid_at' => '2026-10-02']);
        $this->get(route('tenant.accounting.payables.index'))->assertOk()
            ->assertSee('data-bs-target="#reversePurchasePayments-'.$unsold->id.'"', false);
        $this->post(route('tenant.accounting.payables.payments.reverse', [$unsold, $unsoldPayment]), [
            'reason' => 'Wrong payment', 'reversal_date' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(0, $unsold->fresh()->paid_amount);
    }

    public function test_company_funded_reversal_reverses_all_three_entries_atomically(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14'));
        $this->setupChartAndYear();
        $this->configureFundingAccount('1121');
        $purchase = $this->purchase();
        $payment = app(PurchaseService::class)->recordPayment($purchase, [
            'amount' => 500, 'method' => 'bank', 'paid_at' => '2026-10-02',
            'funding_scope' => 'company', 'credit_account_id' => $this->accountId('1121'),
        ]);
        $reversal = app(\App\Services\Tenant\Accounting\PurchaseCorrectionService::class)->reversePayment(auth()->user(), $purchase, $payment,
            ['reason' => 'Wrong bank payment', 'reversal_date' => '2026-11-14']);
        foreach (['payment', 'allocation', 'funding'] as $kind) {
            $this->assertSame('reversed', $this->entry('payables:'.$kind.':'.$payment->id)->status);
            $this->assertSame('reversal', $this->entry('payables:'.$kind.':'.$reversal->id)->entry_type);
        }
        $this->assertEquals(1000, $purchase->fresh()->due_amount);
    }

    public function test_closed_period_and_unauthorized_reversals_leave_payment_unchanged(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14'));
        $year = $this->setupChartAndYear();
        $purchase = $this->purchase();
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 500, 'method' => 'cash', 'paid_at' => '2026-10-02']);
        $year->periods()->where('period_number', 11)->update(['status' => 'closed']);
        $url = route('tenant.accounting.payables.payments.reverse', [$purchase, $payment]);
        $this->postJson($url, ['reason' => 'Correction', 'reversal_date' => '2026-11-14'])->assertUnprocessable();
        $this->assertSame(1, Payment::count());
        $this->assertEquals(500, $purchase->fresh()->paid_amount);
        $this->assertSame('posted', $this->entry('payables:payment:'.$payment->id)->status);
        $this->actor(role: 'seller');
        $this->postJson($url, ['reason' => 'Correction', 'reversal_date' => '2026-11-14'])->assertForbidden();
        $this->actor(businessId: 2);
        $this->postJson($url, ['reason' => 'Correction', 'reversal_date' => '2026-11-14'])->assertNotFound();
    }

    public function test_active_purchase_discount_updates_due_and_posts_delta_without_replacing_receipt(): void
    {
        $this->addDiscountColumns();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14'));
        $this->setupChartAndYear();
        $purchase = $this->purchase(['tax' => 180, 'total' => 1180, 'due_amount' => 1180]);
        $receipt = app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase, true);
        $this->get(route('tenant.purchases.edit', $purchase))->assertOk()->assertSee('name="discount"', false);
        $this->put(route('tenant.purchases.update', $purchase), [
            'discount' => 100, 'expected_discount' => 0, 'expected_total' => 1180,
            'reason' => 'Agreed supplier discount', 'entry_date' => '2026-11-14',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $purchase->refresh();
        $this->assertEquals(1062, $purchase->total);
        $this->assertEquals(162, $purchase->tax);
        $this->assertEquals(100, $purchase->discount);
        $this->assertEquals(1062, $purchase->due_amount);
        $this->assertEquals(1180, $receipt->fresh()->total_debit);
        $this->assertSame($receipt->id, app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase)->id);
        $this->assertSame(1, DB::table('purchase_discount_adjustments')->count());
        $this->assertLine($this->entry('payables:discount:1'), '2110', 118, 0);
        $this->assertLine($this->entry('payables:discount:1'), '1150', 0, 118);
        app(PurchaseService::class)->recordPayment($purchase, ['amount' => 100, 'method' => 'cash', 'paid_at' => '2026-11-14']);
        $this->assertEquals(962, $purchase->fresh()->due_amount);
    }

    public function test_discount_cannot_exceed_subtotal_or_paid_balance_or_overwrite_a_stale_form(): void
    {
        $this->addDiscountColumns();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14'));
        $this->setupChartAndYear();
        $purchase = $this->purchase(['paid_amount' => 1000, 'due_amount' => 0, 'status' => 'paid']);
        $data = ['expected_discount' => 0, 'expected_total' => 1000, 'reason' => 'Correction', 'entry_date' => '2026-11-14'];
        foreach ([['discount' => 1001], ['discount' => 100], ['discount' => 0, 'expected_total' => 999]] as $invalid) {
            $this->putJson(route('tenant.purchases.update', $purchase), array_replace($data, $invalid))
                ->assertUnprocessable()->assertJsonValidationErrors('discount');
        }
        $this->assertEquals(1000, $purchase->fresh()->total);
        $this->assertSame(0, DB::table('purchase_discount_adjustments')->count());
    }

    private function addDiscountColumns(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->decimal('subtotal', 15, 2)->default(1000);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
        });
    }

    public function test_full_discount_and_restoring_it_preserve_the_original_tax_rate(): void
    {
        $this->addDiscountColumns();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14'));
        $this->setupChartAndYear();
        $purchase = $this->purchase(['tax' => 180, 'total' => 1180, 'due_amount' => 1180]);
        $service = app(\App\Services\Tenant\Accounting\PurchaseCorrectionService::class);
        $data = ['reason' => 'Correct discount', 'entry_date' => '2026-11-14'];
        $service->discount(auth()->user(), $purchase, $data + ['discount' => 1000, 'expected_discount' => 0, 'expected_total' => 1180]);
        $this->assertEquals(0, $purchase->fresh()->total);
        $service->discount(auth()->user(), $purchase, $data + ['discount' => 0, 'expected_discount' => 1000, 'expected_total' => 0]);
        $this->assertEquals(1180, $purchase->fresh()->total);
        $this->assertEquals(180, $purchase->fresh()->tax);
        $this->assertNotNull(app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase->fresh()));
    }

    public function test_closed_discount_period_rolls_back_the_audit_and_purchase(): void
    {
        $this->addDiscountColumns();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14'));
        $year = $this->setupChartAndYear();
        $purchase = $this->purchase();
        app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase, true);
        $year->periods()->where('period_number', 11)->update(['status' => 'closed']);
        $this->putJson(route('tenant.purchases.update', $purchase), [
            'discount' => 100, 'expected_discount' => 0, 'expected_total' => 1000,
            'reason' => 'Discount correction', 'entry_date' => '2026-11-14',
        ])->assertUnprocessable();
        $this->assertEquals(1000, $purchase->fresh()->total);
        $this->assertSame(0, DB::table('purchase_discount_adjustments')->count());
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_legacy_discount_is_not_counted_twice_when_the_summary_is_refreshed(): void
    {
        $this->addDiscountColumns();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14'));
        $year = $this->setupChartAndYear();
        $purchase = $this->purchase();
        $period = $year->periods()->where('period_number', 9)->firstOrFail();
        app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), ['period_id' => $period->id, 'branch_id' => 10]);
        app(\App\Services\Tenant\Accounting\PurchaseCorrectionService::class)->discount(auth()->user(), $purchase, [
            'discount' => 100, 'expected_discount' => 0, 'expected_total' => 1000,
            'reason' => 'Discount correction', 'entry_date' => '2026-11-14',
        ]);
        $this->assertEquals(900, $purchase->fresh()->total);
        $this->assertEquals(1000, app(PurchaseJournalService::class)->legacyTotals(1, '2026-09-01', '2026-09-30', 10)->total_purchases);
        $this->refreshLegacyPurchaseSummary();
        $this->assertEquals(900, app(AccountingReportService::class)->financialStatements(1, ['to_date' => '2026-11-14'])['totalLiabilities']);
    }

    public function test_payment_from_another_purchase_cannot_be_reversed(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14'));
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 500, 'method' => 'cash', 'paid_at' => '2026-10-02']);
        $other = $this->purchase();
        $this->postJson(route('tenant.accounting.payables.payments.reverse', [$other, $payment]), [
            'reason' => 'Wrong purchase', 'reversal_date' => '2026-11-14',
        ])->assertNotFound();
        $this->assertEquals(500, $purchase->fresh()->paid_amount);
        $this->assertSame(1, Payment::count());
    }

    private function openingReceivableFixture(): array
    {
        $year = $this->setupChartAndYear();
        $bank = $this->configureFundingAccount('1121');
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Other Branch']);
        foreach ([10 => 78000, 11 => 99000, 0 => 150000] as $branch => $amount) {
            app(AccountingJournalService::class)->create(auth()->user(), [
                'branch_id' => $branch ?: null, 'entry_type' => 'opening_balance', 'entry_date' => '2026-10-01',
                'description' => 'Opening receivable', 'lines' => [
                    ['account_id' => $this->accountId('1140'), 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $this->accountId('3100'), 'debit' => 0, 'credit' => $amount],
                ],
            ]);
        }
        $data = [
            'receivable_payment' => 1, 'receipt_token' => (string) \Illuminate\Support\Str::uuid(),
            'receivable_account_id' => $this->accountId('1140'), 'receiving_account_id' => $this->accountId('1121'),
            'branch_id' => 10, 'entry_date' => '2026-10-15', 'receipt_amount' => 20000,
            'reference' => 'OB-2026', 'description' => 'Opening debt collection',
        ];

        return [$data, $year, $bank];
    }

    public function test_receivable_helper_shows_branch_opening_due_and_allowed_receiving_accounts(): void
    {
        [$data] = $this->openingReceivableFixture();
        $this->actor('accountant', permissions: ['manage_journal_entries']);
        $this->getJson(route('tenant.accounting.journals.receivable-payment', $data))->assertOk()
            ->assertJsonPath('outstanding', 78000)->assertJsonCount(1, 'receiving_accounts')
            ->assertJsonPath('receiving_accounts.0.id', $data['receiving_account_id']);
        $response = $this->get(route('tenant.accounting.journals.create'))->assertOk()
            ->assertSee('id="receivable-payment-panel"', false)->assertSee('name="receipt_amount"', false)
            ->assertSee('name="receiving_account_id"', false)->assertViewHas('receivableAccountIds', [$this->accountId('1140')]);
        if ($path = getenv('RECEIVABLE_UI_HTML')) {
            file_put_contents($path, $response->getContent());
        }
        $this->assertSame(3, AccountingJournalEntry::count());
    }

    public function test_opening_receivable_payment_posts_canonical_lines_and_updates_remaining_due(): void
    {
        [$data] = $this->openingReceivableFixture();
        $this->actor('accountant', permissions: ['manage_journal_entries']);
        $data['lines'] = [['account_id' => $this->accountId('4110'), 'debit' => 900000, 'credit' => 0]];
        $this->post(route('tenant.accounting.journals.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $entry = AccountingJournalEntry::where('sync_key', 'receivables:receipt:'.$data['receipt_token'])->sole();
        $this->assertSame(10, $entry->branch_id);
        $this->assertSame(2, $entry->lines()->count());
        $this->assertEquals(20000, $entry->lines()->where('account_id', $data['receiving_account_id'])->value('debit'));
        $this->assertEquals(20000, $entry->lines()->where('account_id', $data['receivable_account_id'])->value('credit'));
        $this->getJson(route('tenant.accounting.journals.receivable-payment', $data))->assertOk()->assertJsonPath('outstanding', 58000);
        $data['receipt_token'] = (string) \Illuminate\Support\Str::uuid();
        $data['receipt_amount'] = 58000;
        $this->post(route('tenant.accounting.journals.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->getJson(route('tenant.accounting.journals.receivable-payment', $data))->assertOk()->assertJsonPath('outstanding', 0);
        $this->assertSame(5, AccountingJournalEntry::count());
        $this->assertSame(0, Payment::count());
    }

    public function test_receivable_payment_retry_is_idempotent_and_changed_retry_is_rejected(): void
    {
        [$data] = $this->openingReceivableFixture();
        $this->post(route('tenant.accounting.journals.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('tenant.accounting.journals.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(4, AccountingJournalEntry::count());
        $this->postJson(route('tenant.accounting.journals.store'), array_replace($data, ['receipt_amount' => 30000]))
            ->assertUnprocessable()->assertJsonValidationErrors('receipt_token');
        $this->assertSame(4, AccountingJournalEntry::count());
    }

    public function test_receivable_payment_rejects_overpayment_inactive_receivers_and_closed_dates(): void
    {
        [$data, $year, $bank] = $this->openingReceivableFixture();
        foreach ([78000.01, 0, -1, 0.001] as $amount) {
            $this->postJson(route('tenant.accounting.journals.store'), array_replace($data, ['receipt_amount' => $amount]))
                ->assertUnprocessable()->assertJsonValidationErrors('receipt_amount');
        }
        $bank->update(['is_active' => false]);
        $this->postJson(route('tenant.accounting.journals.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('receiving_account_id');
        $bank->update(['is_active' => true]);
        $year->periods()->where('period_number', 10)->update(['status' => 'closed']);
        $this->postJson(route('tenant.accounting.journals.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('entry_date');
        $this->assertSame(3, AccountingJournalEntry::count());
    }

    public function test_receivable_helper_enforces_permissions_branch_access_and_account_classification(): void
    {
        [$data] = $this->openingReceivableFixture();
        $this->actor('accountant', permissions: ['view_journal_entries']);
        $this->getJson(route('tenant.accounting.journals.receivable-payment', $data))->assertForbidden();
        $this->postJson(route('tenant.accounting.journals.store'), $data)->assertForbidden();
        $this->actor('accountant', permissions: ['manage_journal_entries']);
        $this->getJson(route('tenant.accounting.journals.receivable-payment', array_replace($data, ['branch_id' => 11])))->assertForbidden();
        $this->postJson(route('tenant.accounting.journals.store'), array_replace($data, ['branch_id' => 11]))->assertForbidden();
        $this->getJson(route('tenant.accounting.journals.receivable-payment', array_replace($data, ['receivable_account_id' => $this->accountId('1110')])))
            ->assertUnprocessable()->assertJsonValidationErrors('receivable_account_id');
        $this->postJson(route('tenant.accounting.journals.store'), array_replace($data, ['receiving_account_id' => $this->accountId('1150')]))
            ->assertUnprocessable()->assertJsonValidationErrors('receiving_account_id');
        $this->actor(plan: 'Professional');
        $this->getJson(route('tenant.accounting.journals.receivable-payment', $data))->assertForbidden();
        $this->assertSame(3, AccountingJournalEntry::count());
    }

    public function test_receivable_helper_does_not_collect_sales_invoice_balances_or_repeat_future_receipts(): void
    {
        [$data] = $this->openingReceivableFixture();
        $data['entry_date'] = '2026-10-25';
        $data['receipt_amount'] = 78000;
        $this->post(route('tenant.accounting.journals.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $data['entry_date'] = '2026-10-15';
        $this->getJson(route('tenant.accounting.journals.receivable-payment', $data))->assertOk()->assertJsonPath('outstanding', 0);
        app(AccountingJournalService::class)->create(auth()->user(), [
            'branch_id' => 10, 'entry_date' => '2026-10-10', 'entry_type' => 'manual',
            'description' => 'Invoice balance', 'lines' => [
                ['account_id' => $this->accountId('1140'), 'debit' => 10000, 'credit' => 0],
                ['account_id' => $this->accountId('4110'), 'debit' => 0, 'credit' => 10000],
            ],
        ]);
        $this->getJson(route('tenant.accounting.journals.receivable-payment', $data))->assertOk()->assertJsonPath('outstanding', 0);
        $data['receipt_token'] = (string) \Illuminate\Support\Str::uuid();
        $data['receipt_amount'] = 1000;
        $this->postJson(route('tenant.accounting.journals.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('receipt_amount');
        $this->assertSame(5, AccountingJournalEntry::count());
    }

    public function test_supplier_bills_and_payment_actions_are_private_to_the_assigned_branch(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Private Branch']);
        $mine = $this->purchase(['total' => 100, 'due_amount' => 100]);
        $other = $this->purchase(['branch_id' => 11, 'total' => 500, 'due_amount' => 500]);
        $company = $this->purchase(['branch_id' => null, 'total' => 700, 'due_amount' => 700]);
        $this->actor('accountant', permissions: ['view_supplier_payments', 'manage_supplier_payments']);
        $this->withSession(['branch_id' => 11])->get(route('tenant.accounting.payables.index'))->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary['total_purchases'] === 100.0)
            ->assertViewHas('purchases', fn ($purchases) => $purchases->pluck('id')->all() === [$mine->id])
            ->assertDontSee('Private Branch');
        foreach ([$other, $company] as $purchase) {
            $this->getJson(route('tenant.accounting.payables.voucher', $purchase))->assertForbidden();
            $this->postJson(route('tenant.accounting.payables.pay', $purchase), [])->assertForbidden();
            $this->postJson(route('tenant.accounting.payables.activate', $purchase), [])->assertForbidden();
        }
        $this->getJson(route('tenant.accounting.payables.index', ['branch_id' => 11]))->assertForbidden();
        $this->assertSame(0, Payment::count());
    }

    public function test_stock_purchases_exceeding_sales_stay_assets_and_full_fifo_cost_reduces_profit(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase, true);
        DB::table('sales')->insert(['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'sale_date' => '2026-09-20', 'total' => 200, 'paid_amount' => 200]);
        DB::table('sale_items')->insert(['sale_id' => 1, 'total_cost' => 100]);
        app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), []);
        $report = app(AccountingReportService::class)->financialStatements(1, ['from_date' => '2026-01-01', 'to_date' => '2026-12-31']);
        $this->assertEquals(100, $report['netProfit']);
        $this->assertEquals(100, $report['totalCogs']);
        $this->assertEquals(900, $report['assetRows']->first(fn ($r) => $r->account->code === '1150')->amount);
        $this->assertSame(0, AccountingJournalEntry::where('entry_type', 'opening_balance')->count());
        $this->assertSame(0, DB::table('accounting_journal_lines')->where('account_id', $this->accountId('5115'))->count());
    }

    private function historicalExpenseFixture(): void
    {
        $this->setupChartAndYear();
        $service = app(AccountingJournalService::class);
        $purchase = $this->purchase(['total' => 408000, 'due_amount' => 408000]);
        $receipt = $service->create(auth()->user(), ['entry_type' => 'adjusting', 'entry_date' => '2026-09-15', 'branch_id' => 10,
            'description' => 'Historical receipt', 'lines' => [
                ['account_id' => $this->accountId('5115'), 'debit' => 408000],
                ['account_id' => $this->accountId('2110'), 'credit' => 408000],
            ]]);
        $receipt->forceFill(['entry_type' => 'purchase_receipt', 'sync_key' => 'payables:purchase:'.$purchase->id])->save();
        DB::table('sales')->insert(['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'sale_date' => '2026-09-20', 'total' => 1164000, 'paid_amount' => 1164000]);
        DB::table('sale_items')->insert(['sale_id' => 1, 'total_cost' => 708000]);
        $sale = $service->create(auth()->user(), ['entry_type' => 'adjusting', 'entry_date' => '2026-09-20', 'branch_id' => 10,
            'description' => 'Historical sales', 'lines' => [
                ['account_id' => $this->accountId('1110'), 'debit' => 1164000], ['account_id' => $this->accountId('4110'), 'credit' => 1164000],
                ['account_id' => $this->accountId('5110'), 'debit' => 300000], ['account_id' => $this->accountId('1150'), 'credit' => 300000],
            ]]);
        $sale->forceFill(['entry_type' => 'operational_sync', 'sync_key' => 'sync:sales:period:'.$sale->period_id.':branch:10'])->save();
    }

    public function test_reconciliation_preserves_sources_profit_and_repeated_sync_does_not_duplicate_cost(): void
    {
        $this->historicalExpenseFixture();
        $reconciliation = app(InventoryAccountingReconciliation::class);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $plan = $reconciliation->plan(1);
        $this->assertCount(2, $plan['items']);
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
        $posted = $reconciliation->apply(auth()->user(), $plan['hash'], 'Perpetual inventory cutover');
        $this->assertCount(2, $posted);
        $this->assertSame($before, DB::table('accounting_journal_lines')->whereIn('journal_entry_id', [1, 2])->orderBy('id')->get()->toJson());
        $this->assertFalse($reconciliation->hasExpenseReceipts(1));
        $this->assertEmpty($reconciliation->plan(1)['items']);
        $reports = app(AccountingReportService::class);
        $report = $reports->financialStatements(1, ['from_date' => '2026-01-01', 'to_date' => '2026-12-31']);
        $this->assertEquals(456000, $report['netProfit']);
        $this->assertEquals(708000, $report['totalCogs']);
        $count = AccountingJournalEntry::count();
        app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), []);
        app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), []);
        $this->assertSame($count, AccountingJournalEntry::count());
    }

    public function test_reconciliation_rejects_closed_period_atomically_and_stale_review_hash(): void
    {
        $this->historicalExpenseFixture();
        $reconciliation = app(InventoryAccountingReconciliation::class);
        $old = $reconciliation->plan(1);
        DB::table('sale_items')->where('sale_id', 1)->update(['total_cost' => 709000]);
        try {
            $reconciliation->apply(auth()->user(), $old['hash'], 'Cutover');
            $this->fail('Stale review accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('hash', $e->errors());
        }
        $source = AccountingJournalEntry::first();
        DB::table('accounting_periods')->where('id', $source->period_id)->update(['status' => 'closed']);
        $closed = $reconciliation->plan(1);
        try {
            $reconciliation->apply(auth()->user(), $closed['hash'], 'Cutover');
            $this->fail('Closed period accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('period', $e->errors());
        }
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_report_reads_preserve_journals_and_pending_reconciliation_blocks_explicit_sync(): void
    {
        $this->historicalExpenseFixture();
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        foreach (['tenant.accounting.statements.index', 'tenant.accounting.statements.trial-balance', 'tenant.accounting.ledger.index', 'tenant.accounting.journals.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
        try {
            app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), []);
            $this->fail('Unreconciled historical expense accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('accounting', $e->errors());
        }
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_sync_preserves_original_journal_and_tracks_changed_cost_with_balanced_delta(): void
    {
        $this->setupChartAndYear();
        DB::table('sales')->insert(['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'sale_date' => '2026-09-20', 'total' => 200, 'paid_amount' => 200]);
        DB::table('sale_items')->insert(['sale_id' => 1, 'total_cost' => 100]);
        $journals = app(AccountingJournalService::class);
        $journals->syncBranchOperations(auth()->user(), []);
        $source = AccountingJournalEntry::first();
        $before = $source->lines()->orderBy('id')->get()->toJson();
        DB::table('sale_items')->where('sale_id', 1)->update(['total_cost' => 150]);
        $journals->syncBranchOperations(auth()->user(), []);
        $journals->syncBranchOperations(auth()->user(), []);
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame($before, $source->lines()->orderBy('id')->get()->toJson());
        $adjustment = $this->entry('sync-adjust:'.$source->id.':1');
        $this->assertLine($adjustment, '5110', 50, 0);
        $this->assertLine($adjustment, '1150', 0, 50);
        $this->assertEquals($adjustment->total_debit, $adjustment->total_credit);
    }

    public function test_sync_filters_branch_and_period_and_preserves_closed_history(): void
    {
        $year = $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        DB::table('sales')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'sale_date' => '2026-09-20', 'total' => 200, 'paid_amount' => 200],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 11, 'sale_date' => '2026-09-20', 'total' => 500, 'paid_amount' => 500],
        ]);
        DB::table('sale_items')->insert([['sale_id' => 1, 'total_cost' => 100], ['sale_id' => 2, 'total_cost' => 250]]);
        $period = $year->periods()->where('period_number', 9)->firstOrFail();
        $journals = app(AccountingJournalService::class);
        $journals->syncBranchOperations(auth()->user(), ['period_id' => $period->id, 'branch_id' => 10]);
        $this->assertSame(1, AccountingJournalEntry::count());
        $this->assertLine(AccountingJournalEntry::first()->load('lines.account'), '4110', 0, 200);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $period->forceFill(['status' => 'closed'])->save();
        DB::table('sale_items')->where('sale_id', 1)->update(['total_cost' => 180]);
        $journals->syncBranchOperations(auth()->user(), []);
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
    }

    public function test_empty_source_scopes_are_offset_without_deleting_originals(): void
    {
        $this->setupChartAndYear();
        DB::table('sales')->insert(['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'sale_date' => '2026-09-20', 'total' => 200, 'paid_amount' => 200]);
        DB::table('sale_items')->insert(['sale_id' => 1, 'total_cost' => 100]);
        DB::table('expenses')->insert(['business_id' => 1, 'branch_id' => 10, 'expense_date' => '2026-09-20', 'amount' => 25]);
        $journals = app(AccountingJournalService::class);
        $journals->syncBranchOperations(auth()->user(), []);
        $this->assertSame(2, AccountingJournalEntry::count());
        DB::table('sales')->where('id', 1)->update(['payment_status' => 'returned']);
        DB::table('expenses')->delete();
        $journals->syncBranchOperations(auth()->user(), []);
        $journals->syncBranchOperations(auth()->user(), []);
        $this->assertSame(4, AccountingJournalEntry::count());
        $this->assertSame(2, AccountingJournalEntry::where('entry_type', 'operational_sync')->count());
        $report = app(AccountingReportService::class)->financialStatements(1, ['from_date' => '2026-01-01', 'to_date' => '2026-12-31']);
        $this->assertEquals(0, $report['netProfit']);
        $this->assertEquals(0, $report['totalIncome']);
    }

    public function test_stock_receipt_rejects_expense_override_and_uses_inventory_despite_old_expense_mapping(): void
    {
        $this->setupChartAndYear();
        DB::table('accounting_account_mappings')->insert(['business_id' => 1, 'mapping_key' => 'product_purchases', 'account_id' => $this->accountId('5115')]);
        $purchase = $this->purchase();
        $receipt = app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase, true);
        $this->assertLine($receipt, '1150', 1000, 0);
        try {
            app(PurchaseJournalService::class)->receipt(auth()->user(), $this->purchase(), true, $this->accountId('5115'));
            $this->fail('Expense override was accepted');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_reconciliation_cannot_apply_another_business_plan_or_change_other_tenant_records(): void
    {
        $this->historicalExpenseFixture();
        $reconciliation = app(InventoryAccountingReconciliation::class);
        $plan = $reconciliation->plan(1);
        $other = $this->actor(businessId: 2);
        app(ChartOfAccountsService::class)->initialize(2);
        app(AccountingCalendarService::class)->create($other, ['name' => 'Other FY', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31']);
        $cash = AccountingAccount::where('business_id', 2)->where('code', '1110')->value('id');
        $capital = AccountingAccount::where('business_id', 2)->where('code', '3100')->value('id');
        app(AccountingJournalService::class)->create($other, ['entry_type' => 'manual', 'entry_date' => '2026-09-15', 'branch_id' => 20,
            'description' => 'Other business capital', 'lines' => [
                ['account_id' => $cash, 'debit' => 500], ['account_id' => $capital, 'credit' => 500],
            ]]);
        $beforeEntries = DB::table('accounting_journal_entries')->where('business_id', 2)->orderBy('id')->get()->toJson();
        $beforeLines = DB::table('accounting_journal_lines')->where('business_id', 2)->orderBy('id')->get()->toJson();
        try {
            $reconciliation->apply($other, $plan['hash'], 'Attempt wrong tenant plan');
            $this->fail('Accepted another business plan');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('hash', $e->errors());
        }
        $this->actor();
        $posted = $reconciliation->apply(auth()->user(), $plan['hash'], 'Approved correction for business 1');
        $this->assertCount(2, $posted);
        $this->assertSame($beforeEntries, DB::table('accounting_journal_entries')->where('business_id', 2)->orderBy('id')->get()->toJson());
        $this->assertSame($beforeLines, DB::table('accounting_journal_lines')->where('business_id', 2)->orderBy('id')->get()->toJson());
    }

    public function test_trial_balance_uses_posted_fifo_inventory_and_includes_opening_balance_for_selected_period(): void
    {
        $this->historicalExpenseFixture();
        $journals = app(AccountingJournalService::class);
        $journals->create(auth()->user(), ['entry_type' => 'opening_balance', 'entry_date' => '2026-01-01',
            'description' => 'Opening stock', 'lines' => [
                ['account_id' => $this->accountId('1150'), 'debit' => 550000],
                ['account_id' => $this->accountId('3100'), 'credit' => 550000],
            ]]);
        $reconciliation = app(InventoryAccountingReconciliation::class);
        $reconciliation->apply(auth()->user(), $reconciliation->plan(1)['hash'], 'Approved FIFO reconciliation');
        $source = AccountingJournalEntry::where('sync_key', 'like', 'sync:sales:%')->firstOrFail();
        $reports = app(AccountingReportService::class);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        foreach ([['as_of_date' => '2026-09-30'], ['period_id' => $source->period_id], ['period_id' => $source->period_id, 'from_date' => '2026-09-01']] as $filters) {
            $report = $reports->trialBalance(1, $filters);
            $inventory = $report['rows']->first(fn ($r) => $r->account->code === '1150');
            $this->assertNotNull($inventory);
            $this->assertEquals(250000, $inventory->debit);
            $this->assertEquals(0, $inventory->credit);
            $this->assertTrue($report['isBalanced']);
            $this->assertEquals(708000, $report['rows']->first(fn ($r) => $r->account->code === '5110')->debit);
        }
        $earlier = $reports->trialBalance(1, ['as_of_date' => '2026-01-31']);
        $this->assertEquals(550000, $earlier['rows']->first(fn ($r) => $r->account->code === '1150')->debit);
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
    }

    private function chartBranchBalanceFixture(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        foreach ([[null, 500], [10, 1000], [11, 2000]] as [$branch, $amount]) {
            app(AccountingJournalService::class)->create(auth()->user(), [
                'entry_type' => 'manual', 'entry_date' => '2026-01-01', 'branch_id' => $branch,
                'description' => 'Branch balance fixture', 'lines' => [
                    ['account_id' => $this->accountId('1110'), 'debit' => $amount],
                    ['account_id' => $this->accountId('3100'), 'credit' => $amount],
                ],
            ]);
        }
    }

    public function test_chart_shared_option_shows_shared_ledgers_once_with_matching_group_totals(): void
    {
        $this->chartBranchBalanceFixture();
        $this->configureFundingAccount('1121', null, [10, 11]);
        app(AccountingJournalService::class)->create(auth()->user(), [
            'entry_type' => 'manual', 'entry_date' => '2026-01-01', 'description' => 'Shared bank', 'lines' => [
                ['account_id' => $this->accountId('1121'), 'debit' => 700],
                ['account_id' => $this->accountId('3100'), 'credit' => 700],
            ],
        ]);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $bank = $this->accountId('1121');
        $assets = $this->accountId('1000');
        $cash = $this->accountId('1110');
        $this->get(route('tenant.accounting.accounts.index', ['chart_scope' => 'shared']))->assertOk()
            ->assertSee('value="shared"', false)->assertSee(__('accounting.chart_shared_with'))
            ->assertSee('Main, Second')->assertViewHas('selectedBranchId', null)
            ->assertViewHas('accounts', fn ($accounts) => $accounts->contains('id', $bank) && !$accounts->contains('id', $cash))
            ->assertViewHas('balances', fn ($balances) => $balances[$bank] === 700.0 && $balances[$assets] === 700.0 && !isset($balances[$cash]));
        $this->get(route('tenant.accounting.accounts.index', ['chart_scope' => 'branch:11']))->assertOk()
            ->assertViewHas('selectedBranchId', 11)->assertSessionHas('branch_id', 11);
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
    }

    public function test_chart_shared_option_is_hidden_without_shared_accounts_and_restricted_to_owner(): void
    {
        $this->chartBranchBalanceFixture();
        $this->get(route('tenant.accounting.accounts.index'))->assertOk()->assertDontSee('value="shared"', false);
        $this->get(route('tenant.accounting.accounts.index', ['chart_scope' => 'shared']))->assertOk()->assertSee(__('accounting.chart_no_shared'));
        $this->getJson(route('tenant.accounting.accounts.index', ['chart_scope' => 'branch:20']))->assertForbidden();
        $this->configureFundingAccount('1121', null, [10, 11]);
        $this->actor('accountant', permissions: ['view_chart_of_accounts']);
        $this->getJson(route('tenant.accounting.accounts.index', ['chart_scope' => 'shared']))->assertForbidden();
        $this->get(route('tenant.accounting.accounts.index'))->assertOk()->assertDontSee('value="shared"', false)
            ->assertViewHas('selectedBranchId', 10);
    }

    public function test_chart_switches_branch_balances_and_remembers_selection_without_copying_company_balances(): void
    {
        $this->chartBranchBalanceFixture();
        $accountCount = AccountingAccount::count();
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $cash = $this->accountId('1110');
        $this->get(route('tenant.accounting.accounts.index', ['branch_id' => 10]))->assertOk()
            ->assertSee('id="coa-branch-switch"', false)->assertViewHas('selectedBranchId', 10)
            ->assertViewHas('balances', fn ($balances) => $balances[$cash] === 1000.0)
            ->assertSessionHas('branch_id', 10);
        $this->get(route('tenant.accounting.accounts.index', ['branch_id' => 11]))->assertOk()
            ->assertViewHas('balances', fn ($balances) => $balances[$cash] === 2000.0)
            ->assertSessionHas('branch_name', 'Second');
        $this->get(route('tenant.accounting.accounts.index'))->assertOk()
            ->assertViewHas('selectedBranchId', 11)->assertViewHas('balances', fn ($balances) => $balances[$cash] === 2000.0);
        $this->get(route('tenant.accounting.accounts.index', ['branch_id' => '']))->assertOk()
            ->assertViewHas('selectedBranchId', null)->assertViewHas('balances', fn ($balances) => $balances[$cash] === 3500.0);
        $this->assertSame($accountCount, AccountingAccount::count());
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
    }

    public function test_chart_branch_switch_rejects_other_business_and_unassigned_staff_branches(): void
    {
        $this->chartBranchBalanceFixture();
        $this->getJson(route('tenant.accounting.accounts.index', ['branch_id' => 20]))->assertForbidden();
        $this->actor('accountant', permissions: ['view_chart_of_accounts']);
        $this->getJson(route('tenant.accounting.accounts.index', ['branch_id' => 11]))->assertForbidden();
        $cash = $this->accountId('1110');
        $this->get(route('tenant.accounting.accounts.index', ['branch_id' => '']))->assertOk()
            ->assertViewHas('selectedBranchId', 10)
            ->assertViewHas('balances', fn ($balances) => $balances[$cash] === 1000.0)
            ->assertViewHas('branches', fn ($branches) => $branches->pluck('id')->all() === [10]);
    }

    public function test_shared_account_access_is_per_branch_and_client_cannot_override_funding_details(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert([
            ['id' => 11, 'business_id' => 1, 'name' => 'Second'],
            ['id' => 12, 'business_id' => 1, 'name' => 'Third'],
        ]);
        $this->configureFundingAccount('1121', null, [10, 11]);
        $purchase = $this->purchase(['branch_id' => 11]);
        $this->post(route('tenant.accounting.payables.pay', $purchase), [
            'amount' => 1000, 'paid_at' => '2026-10-02', 'credit_account_id' => $this->accountId('1121'),
            'method' => 'cash', 'funding_scope' => 'branch', 'funding_branch_id' => 12,
        ])->assertRedirect()->assertSessionHas('status');
        $payment = Payment::sole();
        $this->assertSame('bank', $payment->method);
        $this->assertSame('company', $payment->funding_scope);
        $this->assertNull($payment->funding_branch_id);
        $this->assertNull($this->entry('payables:funding:'.$payment->id)->branch_id);
        $blocked = $this->purchase(['branch_id' => 12, 'store_status' => 'draft']);
        $this->post(route('tenant.accounting.payables.pay', $blocked), [
            'amount' => 1000, 'paid_at' => '2026-10-02', 'credit_account_id' => $this->accountId('1121'),
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame('draft', $blocked->fresh()->store_status);
        $this->assertSame(1, Payment::count());
        $this->assertSame(4, AccountingJournalEntry::count());
    }

    public function test_branch_owned_shared_wallet_posts_counterpart_to_owner_and_keeps_one_company_balance(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $registration = $this->configureFundingAccount('1131', 10, [10, 11]);
        $purchase = $this->purchase(['branch_id' => 11]);
        $this->post(route('tenant.accounting.payables.pay', $purchase), [
            'amount' => 1000, 'paid_at' => '2026-10-02', 'credit_account_id' => $this->accountId('1131'),
        ])->assertRedirect()->assertSessionHas('status');
        $payment = Payment::sole();
        $this->assertSame('mobile_money', $payment->method);
        $this->assertSame('other_branch', $payment->funding_scope);
        $this->assertEquals(10, $payment->funding_branch_id);
        $this->assertEquals(10, $this->entry('payables:funding:'.$payment->id)->branch_id);
        $reports = app(AccountingReportService::class);
        $filters = ['from_date' => '2026-01-01', 'to_date' => '2026-10-29'];
        $branch = $reports->financialStatements(1, $filters + ['branch_id' => 11]);
        $this->assertEquals(1000, $branch['totalAssets']);
        $this->assertEquals(1000, $branch['totalLiabilities']);
        $this->assertTrue($branch['isBalanceSheetBalanced']);
        $company = $reports->financialStatements(1, $filters);
        $this->assertEquals(-1000, $company['assetRows']->first(fn ($r) => $r->account->code === '1131')->amount);
        $this->assertNull($company['assetRows']->first(fn ($r) => $r->account->code === '1170'));
        $this->assertEquals(0, $company['totalLiabilities']);
        $registration->update(['owner_branch_id' => 11]);
        $registration->allowedBranches()->sync([11 => ['business_id' => 1]]);
        app(PurchaseJournalService::class)->payment(auth()->user(), $purchase->fresh(), $payment->fresh());
        $this->assertEquals(10, $payment->fresh()->funding_branch_id);
        $this->assertSame(4, AccountingJournalEntry::count());
    }

    public function test_staff_can_pay_from_shared_account_only_when_purchase_branch_is_allowed(): void
    {
        $this->setupChartAndYear();
        $this->configureFundingAccount('1121');
        $purchase = $this->purchase();
        $this->actor('accountant', permissions: ['manage_supplier_payments']);
        $this->postJson(route('tenant.accounting.payables.pay', $purchase), [
            'amount' => 1000, 'paid_at' => '2026-10-02', 'credit_account_id' => $this->accountId('1121'),
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame('company', Payment::sole()->funding_scope);
        $this->assertSame(4, AccountingJournalEntry::count());
    }

    public function test_supplier_payment_requires_selected_account_and_cannot_use_other_tenant_account(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $this->postJson(route('tenant.accounting.payables.pay', $purchase), [
            'amount' => 1000, 'paid_at' => '2026-10-02', 'method' => 'bank',
        ])->assertUnprocessable()->assertJsonValidationErrors('credit_account_id');
        app(ChartOfAccountsService::class)->initialize(2);
        $foreign = AccountingAccount::where('business_id', 2)->where('code', '1121')->value('id');
        $this->post(route('tenant.accounting.payables.pay', $purchase), [
            'amount' => 1000, 'paid_at' => '2026-10-02', 'credit_account_id' => $foreign,
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, AccountingJournalEntry::count());
    }

    public function test_owner_can_select_cash_bank_or_mobile_ledger_without_registering_or_mapping_it(): void
    {
        $this->setupChartAndYear();
        $this->get(route('tenant.accounting.payables.index'))->assertOk()
            ->assertViewHas('fundingAccounts', fn ($accounts) => collect(['1110', '1121', '1131'])
                ->every(fn ($code) => $accounts->contains('code', $code)));

        foreach (['1110' => 'cash', '1121' => 'bank', '1131' => 'mobile_money'] as $code => $method) {
            $purchase = $this->purchase();
            $this->post(route('tenant.accounting.payables.pay', $purchase), [
                'amount' => 1000, 'paid_at' => '2026-10-02', 'credit_account_id' => $this->accountId((string) $code),
                'method' => 'incorrect', 'funding_scope' => 'branch',
            ])->assertRedirect()->assertSessionHas('status');
            $payment = $purchase->payments()->sole();
            $this->assertSame($method, $payment->method);
            $this->assertSame('company', $payment->funding_scope);
            $this->assertEquals($this->accountId((string) $code), $payment->funding_account_id);
            $this->assertLine($this->entry('payables:payment:'.$payment->id), (string) $code, 0, 1000);
            $this->assertEquals(0, $purchase->fresh()->due_amount);
        }
        $this->assertSame(0, \App\Models\CashBankAccount::count());
    }

    public function test_direct_account_selection_respects_unconfigured_branch_ownership_and_staff_access(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $bank = $this->configureFundingAccount('1121', 11, [11]);
        $bank->update(['sharing_configured' => false]);
        $purchase = $this->purchase();
        $data = ['amount' => 1000, 'paid_at' => '2026-10-02', 'credit_account_id' => $this->accountId('1121')];
        $this->post(route('tenant.accounting.payables.pay', $purchase), $data)
            ->assertRedirect()->assertSessionHas('error');
        $this->actor('accountant', permissions: ['manage_supplier_payments']);
        $this->post(route('tenant.accounting.payables.pay', $purchase), array_replace($data, ['credit_account_id' => $this->accountId('1110')]))
            ->assertRedirect()->assertSessionHas('error');
        $bank->update(['branch_id' => 10]);
        $this->post(route('tenant.accounting.payables.pay', $purchase), $data)
            ->assertRedirect()->assertSessionHas('status');
        $this->assertSame('branch', Payment::sole()->funding_scope);
        $this->assertEquals(10, Payment::sole()->funding_branch_id);
        $this->assertLine($this->entry('payables:payment:'.Payment::sole()->id), '1121', 0, 1000);
    }

    public function test_expense_payment_accounts_enforce_channel_branch_sharing_and_tenant_on_backend(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $bank = $this->configureFundingAccount('1121', 11, [11]);
        $service = app(\App\Services\Tenant\Accounting\ExpenseAccountingService::class);
        $valid = fn ($account) => \Illuminate\Support\Facades\Validator::make([
            'accounting_account_id' => $this->accountId('5280'), 'payment_account_id' => $account,
        ], $service->rules(auth()->user(), 10))->passes();
        $this->assertFalse($valid($this->accountId('1121')));
        $this->assertFalse($valid($this->accountId('1150')));
        $this->assertFalse($valid($this->accountId('1100')));
        app(ChartOfAccountsService::class)->initialize(2);
        $this->assertFalse($valid(AccountingAccount::where('business_id', 2)->where('code', '1110')->value('id')));
        $this->assertTrue($valid($this->accountId('1110')));
        AccountingAccount::whereKey($this->accountId('1110'))->update(['is_active' => false]);
        $this->assertFalse($valid($this->accountId('1110')));
        // An explicit sharing grant allows this branch; the role alone does not.
        $bank->allowedBranches()->attach(10, ['business_id' => 1]);
        $this->actor('accountant', permissions: ['create_expenses']);
        $this->assertTrue($valid($this->accountId('1121')));
        $bank->update(['is_active' => false]);
        $this->assertFalse($valid($this->accountId('1121')));
        $this->assertSame(0, AccountingJournalEntry::count());
    }

    public function test_supplier_account_options_show_posted_balances_and_respect_staff_branch_scope(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-10-30'));
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $this->configureFundingAccount('1110', 10, [10]);
        $this->configureFundingAccount('1121', null, [10]);
        foreach ([[10, '1110', 1250, '2026-10-01', 'posted'],
            [11, '1110', 8000, '2026-10-01', 'posted'],
            [null, '1121', 6000, '2026-10-01', 'posted'],
            [10, '1110', 9000, '2026-12-01', 'posted'],
            [10, '1110', 4000, '2026-10-01', 'reversed']] as [$branch, $code, $amount, $date, $status]) {
            $entry = app(AccountingJournalService::class)->create(auth()->user(), [
                'branch_id' => $branch, 'entry_type' => 'manual', 'entry_date' => $date, 'description' => 'Balance fixture',
                'lines' => [
                    ['account_id' => $this->accountId($code), 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $this->accountId('3100'), 'debit' => 0, 'credit' => $amount],
                ],
            ]);
            if ($status !== 'posted') $entry->forceFill(['status' => $status])->save();
        }
        $this->get(route('tenant.accounting.payables.index'))->assertOk()
            ->assertViewHas('fundingAccounts', fn ($accounts) => $accounts->firstWhere('code', '1110')->book_balance === 9250.0
                && $accounts->firstWhere('code', '1121')->book_balance === 6000.0
                && $accounts->firstWhere('code', '1131')->book_balance === 0.0)
            ->assertSee('9,250.00')->assertSee('6,000.00')->assertViewHas('fundingBalanceDate', '2026-10-30');
        $this->actor('accountant', permissions: ['manage_supplier_payments']);
        $this->get(route('tenant.accounting.payables.index'))->assertOk()
            ->assertViewHas('fundingAccounts', fn ($accounts) => $accounts->firstWhere('code', '1110')->book_balance === 1250.0
                && $accounts->firstWhere('code', '1121')->book_balance === 0.0)
            ->assertSee('1,250.00')->assertDontSee('9,250.00')->assertDontSee('6,000.00');
        $this->assertSame(5, AccountingJournalEntry::count());
    }

    public function test_company_funded_purchase_has_branch_liability_and_bank_only_at_company_scope(): void
    {
        $this->setupChartAndYear();
        app(AccountingJournalService::class)->create(auth()->user(), [
            'entry_type' => 'manual', 'entry_date' => '2026-01-01',
            'description' => 'Company bank opening', 'lines' => [
                ['account_id' => $this->accountId('1121'), 'debit' => 1000000],
                ['account_id' => $this->accountId('3100'), 'credit' => 1000000],
            ],
        ]);
        $purchase = $this->purchase(['total' => 90000, 'due_amount' => 90000]);
        $payment = app(PurchaseService::class)->recordPayment($purchase, [
            'amount' => 90000, 'method' => 'bank', 'paid_at' => '2026-10-02',
            'funding_scope' => 'company', 'credit_account_id' => $this->accountId('1121'),
        ]);
        $this->assertSame('company', $payment->fresh()->funding_scope);
        $this->assertEquals($this->accountId('1121'), $payment->fresh()->funding_account_id);
        $allocation = $this->entry('payables:allocation:'.$payment->id);
        $funding = $this->entry('payables:funding:'.$payment->id);
        $this->assertEquals(10, $allocation->branch_id);
        $this->assertNull($funding->branch_id);
        $this->assertLine($allocation, '1121', 90000, 0);
        $this->assertLine($allocation, '1170', 0, 90000);
        $this->assertLine($funding, '1170', 90000, 0);
        $this->assertLine($funding, '1121', 0, 90000);
        $reports = app(AccountingReportService::class);
        $filters = ['from_date' => '2026-01-01', 'to_date' => '2026-10-29'];
        $branch = $reports->financialStatements(1, $filters + ['branch_id' => 10]);
        $this->assertEquals(90000, $branch['totalAssets']);
        $this->assertEquals(90000, $branch['totalLiabilities']);
        $this->assertTrue($branch['isBalanceSheetBalanced']);
        $this->assertNull($branch['assetRows']->first(fn ($r) => $r->account->code === '1121'));
        $this->assertEquals(90000, $branch['liabilityRows']->first(fn ($r) => $r->account->code === '1170')->amount);
        $company = $reports->financialStatements(1, $filters);
        $this->assertEquals(910000, $company['assetRows']->first(fn ($r) => $r->account->code === '1121')->amount);
        $this->assertNull($company['assetRows']->first(fn ($r) => $r->account->code === '1170'));
        $this->assertEquals(0, $company['totalLiabilities']);
        $this->assertEquals(1000000, $company['totalAssets']);
        $this->assertTrue($company['isBalanceSheetBalanced']);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        app(PurchaseJournalService::class)->payment(auth()->user(), $purchase->fresh(), $payment->fresh());
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
        $this->assertSame(5, AccountingJournalEntry::count());
    }

    public function test_historical_payment_can_be_explicitly_classified_without_rewriting_original_journal(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 1000, 'method' => 'bank', 'paid_at' => '2026-10-02']);
        $original = $this->entry('payables:payment:'.$payment->id);
        $snapshot = $original->toJson();
        $this->get(route('tenant.accounting.payables.funding', [$purchase, $payment]))->assertOk()->assertSee($original->entry_number);
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->post(route('tenant.accounting.payables.funding.store', [$purchase, $payment]), ['funding_scope' => 'company'])
            ->assertRedirect(route('tenant.purchases.show', $purchase))->assertSessionHas('success');
        $this->assertSame($snapshot, $this->entry('payables:payment:'.$payment->id)->toJson());
        $this->assertSame(1, Payment::count());
        $this->assertSame('company', $payment->fresh()->funding_scope);
        $this->assertSame(4, AccountingJournalEntry::count());
        $this->post(route('tenant.accounting.payables.funding.store', [$purchase, $payment]), ['funding_scope' => 'company'])->assertRedirect();
        $this->assertSame(4, AccountingJournalEntry::count());
        $this->post(route('tenant.accounting.payables.funding.store', [$purchase, $payment]), ['funding_scope' => 'branch'])->assertSessionHasErrors('funding_scope');
        $this->assertSame('company', $payment->fresh()->funding_scope);
    }

    public function test_finance_form_posts_selected_company_account_and_registered_branch_ownership_is_enforced(): void
    {
        $this->setupChartAndYear();
        $registration = $this->configureFundingAccount('1121');
        $purchase = $this->purchase();
        $this->get(route('tenant.accounting.payables.index'))->assertOk()
            ->assertDontSee('id="modalFundingScope"', false)->assertDontSee('id="modalMethodSelect"', false)->assertSee('name="credit_account_id"', false);
        $this->post(route('tenant.accounting.payables.pay', $purchase), [
            'amount' => 500, 'method' => 'bank', 'paid_at' => '2026-10-02',
            'funding_scope' => 'company', 'credit_account_id' => $this->accountId('1121'),
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame('company', Payment::firstOrFail()->funding_scope);
        $this->assertSame(4, AccountingJournalEntry::count());
        $registration->update(['is_active' => false]);
        $this->post(route('tenant.accounting.payables.pay', $purchase), [
            'amount' => 500, 'method' => 'bank', 'paid_at' => '2026-10-02',
            'funding_scope' => 'company', 'credit_account_id' => $this->accountId('1121'),
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, Payment::count());
        $this->assertEquals(500, $purchase->fresh()->paid_amount);
        $this->assertSame(4, AccountingJournalEntry::count());
    }

    public function test_funding_review_cannot_access_other_business_or_be_confirmed_by_staff(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 1000, 'method' => 'bank', 'paid_at' => '2026-10-02']);
        $this->actor(businessId: 2);
        $this->get(route('tenant.accounting.payables.funding', [$purchase, $payment]))->assertNotFound();
        $this->post(route('tenant.accounting.payables.funding.store', [$purchase, $payment]), ['funding_scope' => 'company'])->assertNotFound();
        $this->actor(role: 'staff', permissions: ['manage_chart_of_accounts']);
        $this->getJson(route('tenant.accounting.payables.funding', [$purchase, $payment]))->assertForbidden();
        $this->postJson(route('tenant.accounting.payables.funding.store', [$purchase, $payment]), ['funding_scope' => 'company'])->assertForbidden();
        $this->assertNull($payment->fresh()->funding_scope);
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_branch_funded_payment_stays_in_branch_and_mismatched_channel_rolls_back(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $payment = app(PurchaseService::class)->recordPayment($purchase, [
            'amount' => 500, 'method' => 'bank', 'paid_at' => '2026-10-02',
            'funding_scope' => 'branch', 'credit_account_id' => $this->accountId('1121'),
        ]);
        $this->assertSame('branch', $payment->fresh()->funding_scope);
        $this->assertSame(2, AccountingJournalEntry::count());
        try {
            app(PurchaseService::class)->recordPayment($purchase, [
                'amount' => 500, 'method' => 'cash', 'paid_at' => '2026-10-02',
                'funding_scope' => 'company', 'credit_account_id' => $this->accountId('1121'),
            ]);
            $this->fail('Mismatched source channel accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('credit_account_id', $exception->errors());
        }
        $this->assertSame(1, Payment::count());
        $this->assertEquals(500, $purchase->fresh()->paid_amount);
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_closed_period_blocks_historical_company_funding_and_preserves_unknown_scope(): void
    {
        $year = $this->setupChartAndYear();
        $purchase = $this->purchase();
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 1000, 'method' => 'bank', 'paid_at' => '2026-10-02']);
        $year->periods()->where('starts_on', '2026-10-01')->update(['status' => 'closed']);
        try {
            app(PurchaseJournalService::class)->payment(auth()->user(), $purchase, $payment, null, $this->accountId('1121'), 'company');
            $this->fail('Closed period accepted allocation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }
        $this->assertNull($payment->fresh()->funding_scope);
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_branch_mapping_cannot_grant_access_to_another_branch_cash_account(): void
    {
        $this->setupChartAndYear();
        (require database_path('migrations/2026_10_30_180000_create_branch_accounting_mappings_table.php'))->up();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $this->configureFundingAccount('1110', 10);
        $mapping = app(\App\Services\Tenant\Accounting\AccountingMappingService::class);
        $values = collect($mapping->resolveMappedAccounts(1))->filter()->map(fn ($account) => $account->id)->all();
        $values['payroll_payable'] = $this->accountId('2150');
        $values['payroll_deductions_payable'] = $this->accountId('2160');
        $this->postJson(route('tenant.accounting.mappings.update'), ['branch_id' => 11, 'mappings' => $values])
            ->assertUnprocessable()->assertJsonValidationErrors('mappings.payment_cash');
        $this->assertSame(0, DB::table('accounting_branch_mappings')->count());
    }

    public function test_purchase_posting_uses_its_branch_mapping_instead_of_the_actors_branch(): void
    {
        $this->setupChartAndYear();
        (require database_path('migrations/2026_10_30_180000_create_branch_accounting_mappings_table.php'))->up();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $inventory = AccountingAccount::findOrFail($this->accountId('1150'))->replicate();
        $inventory->code = '1151';
        $inventory->name = 'Second branch inventory';
        $inventory->save();
        $mapping = app(\App\Services\Tenant\Accounting\AccountingMappingService::class);
        $defaults = $mapping->resolveMappedAccounts(1);
        $values = collect($defaults)->filter()->map(fn ($account) => $account->id)->all();
        $values['payroll_payable'] = $this->accountId('2150');
        $values['payroll_deductions_payable'] = $this->accountId('2160');
        $values['inventory_asset'] = $values['product_purchases'] = $inventory->id;
        $mapping->saveMappings(auth()->user(), ['branch_id' => 11, 'mappings' => $values]);
        $service = app(PurchaseJournalService::class);
        $this->assertLine($service->receipt(auth()->user(), $this->purchase(['branch_id' => 11]), true), '1151', 1000, 0);
        $this->assertLine($service->receipt(auth()->user(), $this->purchase(), true), '1150', 1000, 0);
    }

    public function test_receipt_posts_purchase_and_payable_once_and_drafts_do_not_post(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $service = app(PurchaseJournalService::class);
        $first = $service->receipt(auth()->user(), $purchase, true);
        $again = $service->receipt(auth()->user(), $purchase);
        $this->assertSame($first->id, $again->id);
        $this->assertSame('purchase_receipt', $first->entry_type);
        $this->assertSame('2026-09-15', $first->entry_date->toDateString());
        $this->assertLine($first, '1150', 1000, 0);
        $this->assertLine($first, '2110', 0, 1000);
        $this->assertNull($service->receipt(auth()->user(), $this->purchase(['store_status' => 'draft'])));
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_stale_due_field_cannot_allow_a_payment_larger_than_the_actual_unpaid_balance(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        app(PurchaseService::class)->recordPayment($purchase, ['amount' => 200, 'method' => 'cash', 'paid_at' => '2026-10-02']);
        $purchase->update(['due_amount' => 1000]);
        try {
            app(PurchaseService::class)->recordPayment($purchase, ['amount' => 900, 'method' => 'cash', 'paid_at' => '2026-10-03']);
            $this->fail('Payment exceeded the actual payable balance.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }
        $this->assertSame(1, Payment::count());
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame(200.0, (float) $purchase->fresh()->paid_amount);
    }

    public function test_payments_create_separate_correctly_dated_entries_for_every_channel_without_rebooking_receipt(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase, true);
        foreach (['cash' => '1110', 'bank' => '1121', 'mobile_money' => '1131', 'cheque' => '1121'] as $method => $code) {
            $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 100, 'method' => $method, 'paid_at' => '2026-10-02']);
            $entry = $this->entry('payables:payment:'.$payment->id);
            $this->assertSame('supplier_payment', $entry->entry_type);
            $this->assertSame('2026-10-02', $entry->entry_date->toDateString());
            $this->assertLine($entry, '2110', 100, 0);
            $this->assertLine($entry, $code, 0, 100);
            $this->assertSame($entry->id, app(PurchaseJournalService::class)->payment(auth()->user(), $purchase, $payment)->id);
        }
        $this->assertSame(5, AccountingJournalEntry::count());
        $this->assertSame(600.0, (float) $purchase->fresh()->due_amount);
        $receipt = $this->entry('payables:purchase:'.$purchase->id);
        $this->assertSame(1000.0, (float) $receipt->total_debit);
    }

    public function test_closed_payment_period_rolls_back_payment_and_purchase_balance(): void
    {
        $year = $this->setupChartAndYear();
        $purchase = $this->purchase();
        app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase, true);
        $period = $year->periods()->where('period_number', 10)->firstOrFail();
        app(AccountingCalendarService::class)->transition(auth()->user(), $year->id, $period->id, 'closed', ['reason' => 'Month closed']);
        try {
            app(PurchaseService::class)->recordPayment($purchase, ['amount' => 100, 'method' => 'bank', 'paid_at' => '2026-10-02']);
            $this->fail('Closed payment period accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }
        $this->assertSame(0, Payment::count());
        $this->assertSame(1000.0, (float) $purchase->fresh()->due_amount);
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_finance_draft_activation_and_payment_roll_back_together_when_posting_fails(): void
    {
        $year = $this->setupChartAndYear();
        $this->configureFundingAccount('1121', 10);
        $purchase = $this->purchase(['store_status' => 'draft']);
        $period = $year->periods()->where('period_number', 10)->firstOrFail();
        app(AccountingCalendarService::class)->transition(auth()->user(), $year->id, $period->id, 'closed', ['reason' => 'Closed']);
        $this->post(route('tenant.accounting.payables.pay', $purchase), ['credit_account_id' => $this->accountId('1121'), 'amount' => 100, 'method' => 'cash', 'paid_at' => '2026-10-02'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('draft', $purchase->fresh()->store_status);
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->assertSame(0, Payment::count());
    }

    public function test_successful_finance_activation_and_payment_post_both_entries_and_invalid_amount_cannot_activate_a_draft(): void
    {
        $this->setupChartAndYear();
        $this->configureFundingAccount('1121', 10);
        $purchase = $this->purchase(['store_status' => 'draft']);
        $this->post(route('tenant.accounting.payables.pay', $purchase), ['credit_account_id' => $this->accountId('1121'), 'amount' => 100, 'method' => 'bank', 'paid_at' => '2026-10-02'])
            ->assertRedirect()->assertSessionHas('status')->assertSessionHas('journal_entry_id')->assertSessionHas('journal_entry_number');
        $this->assertSame('active', $purchase->fresh()->store_status);
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame(1, Payment::count());
        $paymentJournal = $this->entry('payables:payment:'.Payment::sole()->id);
        $this->get(route('tenant.accounting.payables.index'))->assertOk()
            ->assertSee(route('tenant.accounting.journals.show', $paymentJournal), false);
        $other = $this->purchase(['store_status' => 'draft']);
        $this->post(route('tenant.accounting.payables.pay', $other), ['credit_account_id' => $this->accountId('1121'), 'amount' => 1001, 'method' => 'cash', 'paid_at' => '2026-10-02'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('draft', $other->fresh()->store_status);
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_monthly_syncs_exclude_source_receipts_and_source_payments(): void
    {
        $year = $this->setupChartAndYear();
        $purchase = $this->purchase();
        app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase, true);
        app(PurchaseService::class)->recordPayment($purchase, ['amount' => 200, 'method' => 'bank', 'paid_at' => '2026-10-02']);
        $totals = app(PurchaseJournalService::class)->legacyTotals(1, '2026-09-01', '2026-09-30', 10);
        $this->assertEquals(0, $totals->total_purchases);
        $period = $year->periods()->where('period_number', 9)->firstOrFail();
        app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), ['period_id' => $period->id, 'branch_id' => 10]);
        $this->refreshLegacyPurchaseSummary();
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame(0, AccountingJournalEntry::where('sync_key', 'like', 'sync:purchases:%')->count());
    }

    private function refreshLegacyPurchaseSummary(): void
    {
        $mapping = app(AccountingMappingService::class);
        $method = new \ReflectionMethod(OpeningBalanceService::class, 'syncEnterprisePurchaseReceipts');
        $method->invoke(app(OpeningBalanceService::class), 1, 1, $mapping->resolveMappedAccounts(1), $mapping);
    }

    public function test_named_supplier_setting_excludes_unattributed_legacy_purchases_without_rewriting_existing_summary(): void
    {
        config(['accounting.purchase_sync_require_named_supplier' => true]);
        $this->setupChartAndYear();
        DB::table('suppliers')->insert([
            ['id' => 1, 'business_id' => 1, 'name' => 'Verified Supplier'],
            ['id' => 2, 'business_id' => 1, 'name' => '   '],
            ['id' => 3, 'business_id' => 2, 'name' => 'Other Business'],
        ]);
        $named = $this->purchase(['supplier_id' => 1]);
        $missing = $this->purchase();
        $blank = $this->purchase(['supplier_id' => 2]);
        $otherBusiness = $this->purchase(['supplier_id' => 3]);

        $this->refreshLegacyPurchaseSummary();
        $summary = AccountingJournalEntry::where('sync_key', 'like', 'sync:purchases:%')->sole();
        $this->assertLine($summary->load('lines.account'), '1150', 1000, 0);
        $this->assertLine($summary, '2110', 0, 1000);
        $this->assertEquals(1000, app(PurchaseJournalService::class)->legacyTotals(1, '2026-09-01', '2026-09-30', 10)->total_purchases);

        $findings = collect(app(PurchaseSyncAudit::class)->report(1)['purchase_findings'])->keyBy('purchase_id');
        $this->assertTrue($findings[$named->id]['eligible_for_legacy_sync']);
        foreach ([$missing, $blank, $otherBusiness] as $excluded) {
            $this->assertFalse($findings[$excluded->id]['eligible_for_legacy_sync']);
            $this->assertContains('Excluded from legacy purchase synchronization: no named supplier.', $findings[$excluded->id]['flags']);
        }

        config(['accounting.purchase_sync_require_named_supplier' => false]);
        try {
            $this->refreshLegacyPurchaseSummary();
            $this->fail('Changing eligibility must not silently rewrite a posted summary.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('purchases', $exception->errors());
        }
        $this->assertSame(1, AccountingJournalEntry::count());
        $this->assertSame(1000.0, (float) $summary->fresh()->total_debit);
    }

    public function test_historical_import_is_excluded_and_unverified_paid_amount_blocks_sync(): void
    {
        $this->setupChartAndYear();
        $import = $this->purchase(['purchase_no' => 'IMP-TEST', 'paid_amount' => 1000, 'due_amount' => 0, 'status' => 'paid']);
        $historical = $this->purchase();

        $this->refreshLegacyPurchaseSummary();
        $summary = AccountingJournalEntry::where('sync_key', 'like', 'sync:purchases:%')->sole();
        $this->assertLine($summary->load('lines.account'), '1150', 1000, 0);
        $this->assertLine($summary, '2110', 0, 1000);
        $this->assertFalse($summary->lines->contains(fn ($line) => $line->account->code === '1110'));
        $this->refreshLegacyPurchaseSummary();
        $this->assertSame(1, AccountingJournalEntry::count());

        $report = app(PurchaseSyncAudit::class)->report(1);
        $this->assertSame('unclassified_import', collect($report['purchase_findings'])->firstWhere('purchase_id', $import->id)['classification']);
        $this->assertSame('unpaid_or_unverified', collect($report['purchase_findings'])->firstWhere('purchase_id', $historical->id)['classification']);
        $historical->forceFill(['paid_amount' => 1000, 'due_amount' => 0, 'status' => 'paid'])->save();
        $report = app(PurchaseSyncAudit::class)->report(1);
        $this->assertNotEmpty(collect($report['purchase_findings'])->firstWhere('purchase_id', $historical->id)['flags']);
        try {
            $this->refreshLegacyPurchaseSummary();
            $this->fail('Unverified historical paid amounts must not be synchronized.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('purchases', $exception->errors());
        }
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_verified_partial_payment_posts_once_to_its_bank_and_preserves_branch_payable(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $first = $this->purchase();
        $second = $this->purchase(['branch_id' => 11, 'paid_amount' => 0]);
        $this->refreshLegacyPurchaseSummary();
        $first->forceFill(['paid_amount' => 250, 'due_amount' => 750, 'status' => 'partial'])->save();
        $payment = Payment::create([
            'business_id' => 1, 'branch_id' => 10, 'payable_type' => Purchase::class,
            'payable_id' => $first->id, 'method' => 'bank', 'amount' => 250,
            'paid_at' => '2026-09-16',
        ]);

        $report = app(PurchaseSyncAudit::class)->report(1);
        $this->assertSame('partially_paid', collect($report['purchase_findings'])->firstWhere('purchase_id', $first->id)['classification']);
        $this->assertNotEmpty($report['payment_findings'][0]['flags']);
        $summaries = AccountingJournalEntry::where('sync_key', 'like', 'sync:purchases:%')->get();
        $this->assertCount(2, $summaries);
        $this->assertEqualsCanonicalizing([10, 11], $summaries->pluck('branch_id')->all());
        foreach ($summaries as $summary) {
            $this->assertLine($summary->load('lines.account'), '2110', 0, 1000);
        }

        $journals = app(PurchaseJournalService::class);
        $journals->payment(auth()->user(), $first, $payment);
        $journals->payment(auth()->user(), $first, $payment);
        $this->assertLine($this->entry('payables:payment:'.$payment->id), '1121', 0, 250);
        $this->assertSame(3, AccountingJournalEntry::count());
        $this->assertSame(1000.0, app(AccountingReportService::class)->generalLedger(1, [
            'account_id' => $this->accountId('2110'), 'branch_id' => 11,
        ])['closingBalance']);
        $this->assertSame(750.0, app(AccountingReportService::class)->generalLedger(1, [
            'account_id' => $this->accountId('2110'), 'branch_id' => 10,
        ])['closingBalance']);

        $first->forceFill(['paid_amount' => 1000, 'due_amount' => 0, 'status' => 'paid'])->save();
        $finalPayment = Payment::create([
            'business_id' => 1, 'branch_id' => 10, 'payable_type' => Purchase::class,
            'payable_id' => $first->id, 'method' => 'mobile_money', 'amount' => 750,
            'paid_at' => '2026-09-17',
        ]);
        $journals->payment(auth()->user(), $first, $finalPayment);
        $this->assertLine($this->entry('payables:payment:'.$finalPayment->id), '1131', 0, 750);
        $this->assertSame('fully_paid', collect(app(PurchaseSyncAudit::class)->report(1)['purchase_findings'])
            ->firstWhere('purchase_id', $first->id)['classification']);
        $this->assertSame(0.0, app(AccountingReportService::class)->generalLedger(1, [
            'account_id' => $this->accountId('2110'), 'branch_id' => 10,
        ])['closingBalance']);
    }

    public function test_incorrect_historical_cash_summary_is_frozen_until_review(): void
    {
        $this->setupChartAndYear();
        $this->purchase(['paid_amount' => 1000, 'due_amount' => 0]);
        $legacy = app(AccountingJournalService::class)->create(auth()->user(), [
            'entry_type' => 'adjusting', 'entry_date' => '2026-09-30', 'branch_id' => 10,
            'description' => 'Old paid purchases',
            'lines' => [
                ['account_id' => $this->accountId('1150'), 'debit' => 1000],
                ['account_id' => $this->accountId('1110'), 'credit' => 1000],
            ],
        ]);
        $legacy->forceFill(['entry_type' => 'operational_sync', 'sync_key' => 'sync:purchases:period:'.$legacy->period_id.':branch:10'])->save();

        $report = app(PurchaseSyncAudit::class)->report(1);
        $this->assertNotEmpty($report['summary_findings'][0]['flags']);
        $this->artisan('accounting:audit-purchase-sync', ['business' => 1])->assertExitCode(0);
        $this->assertSame(1, AccountingJournalEntry::count());
        try {
            $this->refreshLegacyPurchaseSummary();
            $this->fail('Incorrect purchase summaries must remain unchanged until review.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('purchases', $exception->errors());
        }
        $this->assertSame('posted', $legacy->fresh()->status);
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_unknown_supplier_payment_method_is_not_assumed_to_be_cash(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase, true);
        $payment = Payment::create([
            'business_id' => 1, 'branch_id' => 10, 'payable_type' => Purchase::class,
            'payable_id' => $purchase->id, 'method' => 'unknown', 'amount' => 100,
            'paid_at' => '2026-09-16',
        ]);

        try {
            app(PurchaseJournalService::class)->payment(auth()->user(), $purchase, $payment);
            $this->fail('Unknown payment methods must not be mapped to cash.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('method', $exception->errors());
        }
        $this->assertSame(0, AccountingJournalEntry::where('sync_key', 'payables:payment:'.$payment->id)->count());
    }

    public function test_new_payments_for_legacy_receipts_are_excluded_from_legacy_summary_payment_buckets(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $purchase->forceFill(['created_at' => now()->subDays(2)])->save();
        app(AccountingMappingService::class)->resolveMappedAccounts(1);
        $legacy = app(AccountingJournalService::class)->create(auth()->user(), [
            'entry_type' => 'adjusting', 'entry_date' => '2026-09-30', 'branch_id' => 10, 'description' => 'Legacy purchases',
            'lines' => [['account_id' => $this->accountId('1150'), 'debit' => 1000], ['account_id' => $this->accountId('2110'), 'credit' => 1000]],
        ]);
        $legacy->forceFill(['entry_type' => 'operational_sync', 'sync_key' => 'sync:purchases:period:'.$legacy->period_id.':branch:10'])->save();
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 200, 'method' => 'bank', 'paid_at' => '2026-10-02']);
        $this->assertSame(0, AccountingJournalEntry::where('sync_key', 'payables:purchase:'.$purchase->id)->count());
        $this->assertSame(2, AccountingJournalEntry::count());
        $totals = app(PurchaseJournalService::class)->legacyTotals(1, '2026-09-01', '2026-09-30', 10);
        $this->assertEquals(1000, $totals->total_purchases);
        $this->assertEquals(0, $totals->total_paid);
        $this->refreshLegacyPurchaseSummary();
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertLine($this->entry('payables:payment:'.$payment->id), '2110', 200, 0);
        $this->assertLine($this->entry($legacy->sync_key), '2110', 0, 1000);
    }

    public function test_enterprise_draft_can_be_returned_to_its_creator_with_a_dashboard_notification(): void
    {
        (require database_path('migrations/2026_07_16_193939_create_notifications_table.php'))->up();
        DB::table('users')->insert(['id' => 3, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Creator', 'role' => 'store_keeper']);
        $draft = $this->purchase(['store_status' => 'draft', 'created_by' => 3]);
        $this->from(route('tenant.accounting.payables.index'))
            ->post(route('tenant.accounting.payables.return-for-correction', $draft), ['reason' => 'Correct the quantities'])
            ->assertRedirect(route('tenant.accounting.payables.index'))->assertSessionHas('status');

        $notification = User::findOrFail(3)->unreadNotifications()->sole();
        $this->assertSame(0, User::findOrFail(1)->unreadNotifications()->count());
        $this->assertSame('Correct the quantities', $notification->data['reason']);
        $this->assertSame($draft->id, $notification->data['purchase_id']);
        $this->assertSame(route('tenant.purchases.edit', $draft), $notification->data['url']);
        $this->assertSame('returned', $draft->fresh()->correction_review['status']);
        $this->assertSame(1, $draft->fresh()->correction_review['requested_by_id']);
        $this->assertSame('draft', $draft->fresh()->store_status);
        $this->assertDatabaseCount('accounting_journal_entries', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payables_shows_corrected_purchase_status_and_editor(): void
    {
        $purchase = $this->purchase(['store_status' => 'draft']);
        $purchase->forceFill(['correction_review' => [
            'status' => 'corrected', 'requested_by_id' => 1, 'corrected_by_name' => 'Purchase creator',
        ]])->save();
        $this->get(route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id]))
            ->assertOk()->assertSee(__('accounting.purchase_corrected_title'))
            ->assertSee('Purchase creator');
    }

    public function test_correction_request_emails_the_creator_when_an_email_is_available(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('email')->nullable());
        User::whereKey(1)->update(['email' => 'creator@example.com']);
        \Illuminate\Support\Facades\Notification::fake();
        $draft = $this->purchase(['store_status' => 'draft']);
        $this->post(route('tenant.accounting.payables.return-for-correction', $draft), ['reason' => 'Check supplier'])
            ->assertRedirect()->assertSessionHas('status');
        $sent = \Illuminate\Support\Facades\Notification::sent(User::find(1), \App\Notifications\PurchaseCorrectionRequested::class);
        $this->assertCount(2, $sent);
        $this->assertSame('Check supplier', $sent->first()->reason);
        $this->assertSame(['database', 'mail'], $sent->first()->via(User::find(1)));
    }

    public function test_correction_request_requires_a_reason_and_a_draft_with_a_creator(): void
    {
        $draft = $this->purchase(['store_status' => 'draft']);
        $url = route('tenant.accounting.payables.return-for-correction', $draft);
        $this->post($url, ['reason' => '   '])->assertSessionHasErrors('reason');
        $this->post($url, ['reason' => str_repeat('a', 1001)])->assertSessionHasErrors('reason');
        $draft->update(['store_status' => 'active']);
        $this->post($url, ['reason' => 'Check quantities'])->assertStatus(422);
        $draft->update(['store_status' => 'draft', 'created_by' => null]);
        $this->post($url, ['reason' => 'Check quantities'])->assertStatus(422);
    }

    public function test_correction_request_rejects_other_businesses_non_enterprise_and_read_only_users(): void
    {
        $draft = $this->purchase(['store_status' => 'draft']);
        $url = route('tenant.accounting.payables.return-for-correction', $draft);
        $this->actor('business_owner', 'Enterprise', [], 2);
        $this->post($url, ['reason' => 'Check quantities'])->assertNotFound();
        $this->actor('business_owner', 'Professional');
        $this->postJson($url, ['reason' => 'Check quantities'])->assertForbidden();
        $this->actor('accountant', 'Enterprise', ['view_supplier_payments']);
        $this->postJson($url, ['reason' => 'Check quantities'])->assertForbidden();
    }

    public function test_paying_a_purchase_succeeds_even_when_unreviewed_historical_paid_purchases_exist(): void
    {
        $this->setupChartAndYear();
        $historicalPaid = $this->purchase(['paid_amount' => 1000, 'due_amount' => 0, 'status' => 'paid']);
        $historicalPaid->forceFill(['created_at' => now()->subDays(5)])->save();
        $legacy = app(AccountingJournalService::class)->create(auth()->user(), [
            'entry_type' => 'adjusting', 'entry_date' => '2026-09-30', 'branch_id' => 10, 'description' => 'Legacy purchases',
            'lines' => [['account_id' => $this->accountId('1150'), 'debit' => 1000], ['account_id' => $this->accountId('1110'), 'credit' => 1000]],
        ]);
        $legacy->forceFill(['entry_type' => 'operational_sync', 'sync_key' => 'sync:purchases:period:'.$legacy->period_id.':branch:10'])->save();

        $newPurchase = $this->purchase(['purchase_date' => '2026-09-05', 'paid_amount' => 0, 'due_amount' => 1000, 'status' => 'unpaid']);
        app(PurchaseJournalService::class)->receipt(auth()->user(), $newPurchase, true);

        $this->get(route('tenant.accounting.payables.index'))
            ->assertOk()
            ->assertViewHas('purchases', fn ($purchases) => (int) $purchases->first()->id === (int) $newPurchase->id);

        $this->post(route('tenant.accounting.payables.pay', $newPurchase), [
            'amount' => 1000, 'paid_at' => '2026-09-21', 'credit_account_id' => $this->accountId('1110'),
        ])->assertRedirect()->assertSessionHas('status')->assertSessionMissing('error');

        $this->assertEquals(1000, $newPurchase->fresh()->paid_amount);
        $this->assertEquals(0, $newPurchase->fresh()->due_amount);

        $this->delete(route('tenant.accounting.payables.destroy', $newPurchase))
            ->assertRedirect()
            ->assertSessionHas('status')
            ->assertSessionMissing('error');

        $this->assertDatabaseMissing('purchases', ['id' => $newPurchase->id]);
        $this->assertSame(0, AccountingJournalEntry::where('sync_key', 'payables:purchase:'.$newPurchase->id)->count());
    }

    public function test_custom_payment_account_mapping_is_used_and_non_enterprise_keeps_existing_workflow(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $mapping = app(AccountingMappingService::class);
        $mapping->resolveMappedAccounts(1);
        $account = app(ChartOfAccountsService::class)->save(1, ['code' => '1122', 'name' => 'Second bank',
            'parent_id' => $this->accountId('1120'), 'is_group' => false, 'is_active' => true]);
        DB::table('accounting_account_mappings')->insert(['business_id' => 1, 'mapping_key' => 'payment_bank', 'account_id' => $account->id]);
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 100, 'method' => 'bank', 'paid_at' => '2026-10-02']);
        $this->assertLine($this->entry('payables:payment:'.$payment->id), '1122', 0, 100);
        $this->actor(plan: 'Professional');
        app(PurchaseService::class)->recordPayment($purchase, ['amount' => 100, 'method' => 'cash', 'paid_at' => '2026-10-03']);
        $this->assertSame(2, Payment::count());
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_source_journals_cannot_be_reversed_independently_and_posted_purchases_cannot_be_deleted(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $entry = app(PurchaseJournalService::class)->receipt(auth()->user(), $purchase, true);
        $this->postJson(route('tenant.accounting.journals.reverse', $entry), ['reason' => 'Reverse source'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        try {
            app(PurchaseJournalService::class)->assertCanDelete($purchase);
            $this->fail('Posted purchase can be deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('purchase', $exception->errors());
        }
    }

    public function test_other_business_or_staff_without_finance_permission_cannot_post_supplier_payments(): void
    {
        $this->setupChartAndYear();
        $purchase = $this->purchase();
        $this->actor('accountant', permissions: ['view_chart_of_accounts']);
        $this->postJson(route('tenant.accounting.payables.pay', $purchase), ['amount' => 100, 'method' => 'cash', 'paid_at' => '2026-10-02'])->assertForbidden();
        $this->actor(businessId: 2);
        $this->postJson(route('tenant.accounting.payables.pay', $purchase), ['amount' => 100, 'method' => 'cash', 'paid_at' => '2026-10-02'])->assertForbidden();
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, AccountingJournalEntry::count());
    }

    public function test_new_draft_activation_gets_its_own_receipt_even_when_an_older_summary_exists(): void
    {
        $year = $this->setupChartAndYear();
        $draft = $this->purchase(['store_status' => 'draft']);
        $draft->forceFill(['created_at' => now()->subDays(2)])->save();
        $this->purchase();
        $period = $year->periods()->where('period_number', 9)->firstOrFail();
        app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), ['period_id' => $period->id, 'branch_id' => 10]);
        app(PurchaseService::class)->activatePurchase($draft);
        $this->assertSame('purchase_receipt', $this->entry('payables:purchase:'.$draft->id)->entry_type);
        $this->assertSame(1000.0, (float) app(PurchaseJournalService::class)->legacyTotals(1, '2026-09-01', '2026-09-30', 10)->total_purchases);
    }

    public function test_legacy_receipt_in_a_closed_month_can_be_paid_in_a_later_open_month(): void
    {
        $year = $this->setupChartAndYear();
        $purchase = $this->purchase();
        $purchase->forceFill(['created_at' => now()->subDays(2)])->save();
        $period = $year->periods()->where('period_number', 9)->firstOrFail();
        app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), ['period_id' => $period->id, 'branch_id' => 10]);
        app(AccountingCalendarService::class)->transition(auth()->user(), $year->id, $period->id, 'closed', ['reason' => 'Reviewed']);
        $payment = app(PurchaseService::class)->recordPayment($purchase, ['amount' => 200, 'method' => 'bank', 'paid_at' => '2026-10-02']);
        $entry = $this->entry('payables:payment:'.$payment->id);
        $this->assertSame('2026-10-02', $entry->entry_date->toDateString());
        $this->assertLine($entry, '2110', 200, 0);
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame('closed', $period->fresh()->status);
    }

    public function test_enterprise_purchase_creation_posts_only_receipt_and_rolls_back_stock_on_closed_period(): void
    {
        $year = $this->setupChartAndYear();
        Schema::table('purchases', function (Blueprint $table) {
            foreach (['subtotal', 'discount', 'tax'] as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
            $table->date('due_date')->nullable();
            $table->text('note')->nullable();
        });
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('input_unit_id')->nullable();
            $table->json('serial_entries')->nullable();
            foreach (['quantity', 'remaining_qty', 'buy_price', 'subtotal', 'input_quantity', 'input_buy_price', 'conversion_factor'] as $column) {
                $table->decimal($column, 18, 6);
            }
            $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->boolean('track_inventory')->default(true);
            $table->boolean('track_serials')->default(false);
            $table->boolean('is_service')->default(false);
        });
        Schema::create('test_stock_probe', function (Blueprint $table) {
            $table->integer('quantity');
        });
        DB::table('products')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Test product']);
        DB::table('test_stock_probe')->insert(['quantity' => 0]);
        $stockRow = new ProductStock;
        $stock = \Mockery::mock(StockService::class);
        $stock->shouldReceive('getOrCreateStock')->andReturn($stockRow);
        $stock->shouldReceive('assertBatchBalance')->andReturnNull();
        $stock->shouldReceive('addStock')->andReturnUsing(function () use ($stockRow) {
            DB::table('test_stock_probe')->increment('quantity', 2);

            return $stockRow;
        });
        $this->app->instance(StockService::class, $stock);
        $service = $this->app->make(PurchaseService::class);
        $data = ['branch_id' => 10, 'purchase_date' => '2026-09-15', 'store_status' => 'active',
            'paid_amount' => 250, 'items' => [['product_id' => 1, 'quantity' => 2, 'buy_price' => 500]]];
        $purchase = $service->create($data);
        $this->assertSame(1, AccountingJournalEntry::count());
        $this->assertSame(0, Payment::count());
        $this->assertEquals(0, $purchase->paid_amount);
        $this->assertEquals(1000, $purchase->due_amount);
        $this->assertLine($this->entry('payables:purchase:'.$purchase->id), '1150', 1000, 0);
        $this->assertLine($this->entry('payables:purchase:'.$purchase->id), '2110', 0, 1000);
        $period = $year->periods()->where('period_number', 9)->firstOrFail();
        app(AccountingCalendarService::class)->transition(auth()->user(), $year->id, $period->id, 'closed', ['reason' => 'Reviewed']);
        try {
            $service->create($data);
            $this->fail('Receipt posted into a closed month.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }
        $this->assertSame(1, Purchase::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(1, DB::table('purchase_items')->count());
        $this->assertEquals(2, DB::table('test_stock_probe')->value('quantity'));
        $this->assertSame(1, AccountingJournalEntry::count());
    }
}
