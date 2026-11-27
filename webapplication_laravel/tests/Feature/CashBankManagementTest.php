<?php

namespace Tests\Feature;

use App\Http\Middleware\SetBusinessTimezone;
use App\Models\AccountingAccount;
use App\Models\AccountingFiscalYear;
use App\Models\AccountingJournalEntry;
use App\Models\Business;
use App\Models\CashBankAccount;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingCalendarService;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\CashBankService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CashBankManagementTest extends TestCase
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
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id');
            $table->unsignedBigInteger('product_id');
        });
        (require database_path('migrations/2026_04_04_000015_create_payments_table.php'))->up();
        (require database_path('migrations/2026_10_27_140000_create_accounting_account_mappings_table.php'))->up();
        (require database_path('migrations/2026_10_27_160000_create_cash_bank_accounts_table.php'))->up();
        (require database_path('migrations/2026_10_29_130000_add_cash_bank_branch_access.php'))->up();
        (require database_path('migrations/2026_10_27_160100_add_cash_bank_permissions.php'))->up();
        (require database_path('migrations/2026_11_15_230000_create_accounting_cash_initializations_table.php'))->up();
        $this->withoutMiddleware(SetBusinessTimezone::class);

        $this->viewDirectory = sys_get_temp_dir().'/stockflow-accounting-views-'.uniqid();
        mkdir($this->viewDirectory.'/layouts', 0700, true);
        file_put_contents($this->viewDirectory.'/layouts/business.blade.php', "@yield('content')");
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

    public function test_initial_cash_sets_verified_balance_once_and_normal_transactions_continue(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-15 12:00:00'));
        $this->setupChartAndYear();
        $cash = $this->accountId('1110');
        $capital = $this->accountId('3100');
        $this->journal('2026-11-15', [['3100', 200, 0], ['1110', 0, 200]], 10);
        $service = app(\App\Services\Tenant\Accounting\InitialCashBalanceService::class);
        $plan = $service->preview(auth()->user(), 10);
        $this->assertSame(-200.0, $plan['balance']);
        $payload = ['branch_id' => 10, 'actual_balance' => '100.25', 'offset_account_id' => $this->accountId('5250'),
            'expected_hash' => $plan['hash'], 'reason' => 'Confirmed opening cash source'];
        $id = $service->initialize(auth()->user(), $payload);
        $this->assertSame(100.25, $service->preview(auth()->user(), 10)['balance']);
        $this->assertSame($id, $service->initialize(auth()->user(), $payload));
        $this->assertSame(1, DB::table('accounting_cash_initializations')->count());
        $this->assertSame($this->accountId('3190'), (int) DB::table('accounting_cash_initializations')->value('offset_account_id'));
        $this->assertFalse(AccountingJournalEntry::findOrFail($id)->lines()->where('account_id', $this->accountId('5250'))->exists());
        $this->journal('2026-11-15', [['1110', 20, 0], ['3100', 0, 20]], 10);
        $this->assertSame(120.25, $service->preview(auth()->user(), 10)['balance']);
        $this->expectException(ValidationException::class);
        $service->initialize(auth()->user(), array_replace($payload, ['actual_balance' => 500]));
    }

    public function test_initial_cash_blocks_stale_preview_and_unavailable_offset_without_consuming_setup(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-15 12:00:00'));
        $this->setupChartAndYear();
        $service = app(\App\Services\Tenant\Accounting\InitialCashBalanceService::class);
        $plan = $service->preview(auth()->user(), 10);
        foreach ([['expected_hash' => str_repeat('a', 64)], ['actual_balance' => -1]] as $changes) {
            try {
                $service->initialize(auth()->user(), array_replace([
                    'branch_id' => 10, 'actual_balance' => 100, 'offset_account_id' => $this->accountId('3100'),
                    'expected_hash' => $plan['hash'], 'reason' => 'Initial count',
                ], $changes));
                $this->fail('Invalid initial cash setup accepted.');
            } catch (ValidationException $error) {
                $this->assertSame(0, DB::table('accounting_cash_initializations')->count());
            }
        }
        $this->withoutMiddleware();
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $this->get(route('tenant.accounting.cash-bank.initial-balance.index', ['branch_id' => 10]))
            ->assertOk()->assertSee(__('initial_cash.title'))->assertSee('expected_hash', false);
        $this->actor('accountant', 'Enterprise', ['reconcile_cash_bank']);
        $this->getJson(route('tenant.accounting.cash-bank.initial-balance.index'))->assertForbidden();
        $this->postJson(route('tenant.accounting.cash-bank.initial-balance.store'), [])->assertForbidden();
    }

    public function test_initial_cash_zero_difference_still_locks_setup_without_creating_journal(): void
    {
        $this->setupChartAndYear();
        $service = app(\App\Services\Tenant\Accounting\InitialCashBalanceService::class);
        $plan = $service->preview(auth()->user(), 10);
        $before = AccountingJournalEntry::count();
        $this->assertNull($service->initialize(auth()->user(), [
            'branch_id' => 10, 'actual_balance' => 0, 'offset_account_id' => $this->accountId('3100'),
            'expected_hash' => $plan['hash'], 'reason' => 'Cash counted as zero',
        ]));
        $this->assertNotNull($service->preview(auth()->user(), 10)['initialized']);
        $this->assertSame($before, AccountingJournalEntry::count());
    }

    public function test_legacy_initial_cash_expense_offset_is_corrected_without_changing_cash_or_original_lines(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-15 12:00:00'));
        $this->setupChartAndYear();
        $source = app(CashBankService::class)->reconcile(auth()->user(), [
            'account_id' => $this->accountId('1110'), 'branch_id' => 10, 'actual_balance' => 100,
            'offset_account_id' => $this->accountId('5250'), 'reconcile_date' => '2026-11-15',
            'reference' => 'INITIAL-CASH-10-'.$this->accountId('1110'),
        ]);
        $original = $source->lines->map->getAttributes()->all();
        $id = DB::table('accounting_cash_initializations')->insertGetId([
            'business_id' => 1, 'branch_id' => 10, 'account_id' => $this->accountId('1110'),
            'offset_account_id' => $this->accountId('5250'), 'created_by' => 1, 'journal_entry_id' => $source->id,
            'entry_date' => '2026-11-15', 'ledger_balance' => 0, 'actual_balance' => 100,
            'reason' => 'Legacy setup', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $service = app(\App\Services\Tenant\Accounting\InitialCashBalanceService::class);
        $service->correctLegacyOffset(auth()->user(), $id);
        $this->assertSame($original, $source->fresh()->lines->map->getAttributes()->all());
        $this->assertSame(100.0, $service->preview(auth()->user(), 10)['balance']);
        $net = app(AccountingJournalService::class)->effectiveSourceLines($source->fresh());
        $this->assertSame(0, $net[$this->accountId('5250')]);
        $this->assertSame(-10000, $net[$this->accountId('3190')]);
        $this->assertNull($service->correctLegacyOffset(auth()->user(), $id));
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

    private function accountId(string $code): int
    {
        return (int) AccountingAccount::where('business_id', 1)->where('code', $code)->value('id');
    }

    private function journal(string $date, array $lines, ?int $branch = null): AccountingJournalEntry
    {
        return app(AccountingJournalService::class)->create(auth()->user(), ['entry_type' => 'manual', 'entry_date' => $date,
            'branch_id' => $branch, 'description' => 'Test cash movement', 'lines' => array_map(fn ($line) => [
                'account_id' => $this->accountId($line[0]), 'debit' => $line[1], 'credit' => $line[2],
            ], $lines)]);
    }

    private function registration(array $overrides = []): array
    {
        return array_merge(['name' => 'Operating bank', 'type' => 'bank', 'account_id' => $this->accountId('1121'),
            'branch_id' => null, 'institution' => 'Test Bank', 'account_number' => '123456789012', 'is_active' => 1], $overrides);
    }

    public function test_account_management_does_not_allow_transfers_or_reconciliation(): void
    {
        $this->setupChartAndYear();
        $this->actor('accountant', permissions: ['manage_cash_bank']);
        $this->get(route('tenant.accounting.cash-bank.index'))->assertOk()
            ->assertDontSee('id="cbTransferModal"', false)->assertDontSee('id="cbReconcileModal"', false);
        $this->postJson(route('tenant.accounting.cash-bank.transfer'), [])->assertForbidden();
        $this->postJson(route('tenant.accounting.cash-bank.reconcile'), [])->assertForbidden();
        $this->assertSame(0, AccountingJournalEntry::count());
    }

    public function test_transfer_and_reconciliation_permissions_work_independently(): void
    {
        $this->setupChartAndYear();
        $this->actor('accountant', permissions: ['transfer_cash_bank']);
        $this->get(route('tenant.accounting.cash-bank.index'))->assertOk()
            ->assertSee('id="cbTransferModal"', false)->assertDontSee('id="cbReconcileModal"', false);
        $this->post(route('tenant.accounting.cash-bank.transfer'), [
            'from_account_id' => $this->accountId('1110'), 'to_account_id' => $this->accountId('1121'),
            'amount' => 100, 'transfer_date' => '2026-10-02', 'branch_id' => 10,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->postJson(route('tenant.accounting.cash-bank.reconcile'), [])->assertForbidden();
        $this->getJson(route('tenant.accounting.cash-bank.create'))->assertForbidden();
        $this->actor('accountant', permissions: ['reconcile_cash_bank']);
        $this->get(route('tenant.accounting.cash-bank.index'))->assertOk()
            ->assertDontSee('id="cbTransferModal"', false)->assertSee('id="cbReconcileModal"', false);
        $this->postJson(route('tenant.accounting.cash-bank.transfer'), [])->assertForbidden();
        $this->post(route('tenant.accounting.cash-bank.reconcile'), [
            'account_id' => $this->accountId('1121'), 'actual_balance' => 150,
            'offset_account_id' => $this->accountId('3100'), 'reconcile_date' => '2026-10-02', 'branch_id' => 10,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_simple_cash_bank_page_keeps_balances_and_actions_with_details_collapsed(): void
    {
        $this->setupChartAndYear();
        $this->journal('2026-01-01', [['1121', 1000, 0], ['3100', 0, 1000]]);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $response = $this->get(route('tenant.accounting.cash-bank.index'));
        $response->assertOk()->assertSee(__('accounting.cb_simple_accounts'))->assertSee('1,000.00')
            ->assertSee('id="cbTransferModal"', false)->assertSee('id="cbReconcileModal"', false)
            ->assertSee('data-from-id="'.$this->accountId('1121').'"', false)
            ->assertDontSee('id="cb-branch"', false)
            ->assertDontSee('action="'.route('tenant.accounting.cash-bank.branch-cash.store').'"', false);
        $this->assertStringContainsString('<details class="coa-panel cb-disclosure mb-3" id="cb-branch-breakdown">', $response->getContent());
        $this->assertStringContainsString('<details class="coa-panel cb-disclosure" id="cb-recent-activity">', $response->getContent());
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $filtered = $this->get(route('tenant.accounting.cash-bank.index', ['branch_id' => 10]));
        $filtered->assertOk()->assertSee('id="cb-branch"', false);
        $this->assertMatchesRegularExpression('/id="cb-filters-panel"\s+open\s*>/', $filtered->getContent());
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
    }

    public function test_simple_cash_bank_read_only_page_does_not_show_management_controls(): void
    {
        $this->setupChartAndYear();
        $this->actor('accountant', permissions: ['view_cash_bank']);
        $this->get(route('tenant.accounting.cash-bank.index'))->assertOk()
            ->assertDontSee(__('accounting.cb_simple_setup'))
            ->assertDontSee('id="cbTransferModal"', false)
            ->assertDontSee('id="cbReconcileModal"', false)
            ->assertDontSee(route('tenant.accounting.cash-bank.create'), false);
    }

    public function test_simple_mapping_registers_bank_and_allows_selected_branches_without_posting(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $this->journal('2026-01-01', [['1121', 1000, 0], ['3100', 0, 1000]]);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $this->get(route('tenant.accounting.cash-bank.mapping'))->assertOk()
            ->assertSee('name="account_id"', false)->assertSee('name="allowed_branch_ids[]"', false);
        $this->post(route('tenant.accounting.cash-bank.mapping.save'), [
            'account_id' => $this->accountId('1121'), 'owner_branch_id' => '', 'allowed_branch_ids' => [10, 11],
        ])->assertRedirect(route('tenant.accounting.cash-bank.mapping'))->assertSessionHas('success');
        $record = CashBankAccount::sole();
        $this->assertSame('bank', $record->type);
        $this->assertNull($record->owner_branch_id);
        $this->assertSame([10, 11], $record->allowedBranches->pluck('id')->sort()->values()->all());
        $this->assertEquals(1000, app(CashBankService::class)->position(auth()->user())['totalPosition']);
        $this->post(route('tenant.accounting.cash-bank.mapping.save'), [
            'account_id' => $this->accountId('1121'), 'owner_branch_id' => '', 'allowed_branch_ids' => [10],
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, CashBankAccount::count());
        $this->assertSame([10], $record->fresh()->allowedBranches->pluck('id')->all());
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
        $this->post(route('tenant.accounting.cash-bank.mapping.cash'), ['branch_id' => 10])
            ->assertRedirect(route('tenant.accounting.cash-bank.mapping'));
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_simple_mapping_rejects_foreign_accounts_branches_and_cash_accounts(): void
    {
        $this->setupChartAndYear();
        app(ChartOfAccountsService::class)->initialize(2);
        $foreign = AccountingAccount::where('business_id', 2)->where('code', '1121')->value('id');
        foreach ([
            ['account_id' => $foreign, 'allowed_branch_ids' => [10]],
            ['account_id' => $this->accountId('1121'), 'allowed_branch_ids' => [20]],
            ['account_id' => $this->accountId('1110'), 'allowed_branch_ids' => [10]],
            ['account_id' => $this->accountId('1121'), 'allowed_branch_ids' => []],
        ] as $input) {
            $this->postJson(route('tenant.accounting.cash-bank.mapping.save'), $input)->assertUnprocessable();
        }
        $this->assertSame(0, CashBankAccount::count());
        $this->assertSame(0, DB::table('cash_bank_account_branches')->count());
        $this->assertSame(0, AccountingJournalEntry::count());
    }

    public function test_simple_mapping_is_owner_only(): void
    {
        $this->setupChartAndYear();
        $this->actor('accountant', permissions: ['manage_cash_bank']);
        $this->getJson(route('tenant.accounting.cash-bank.mapping'))->assertForbidden();
        $this->postJson(route('tenant.accounting.cash-bank.mapping.save'), [
            'account_id' => $this->accountId('1121'), 'allowed_branch_ids' => [10],
        ])->assertForbidden();
        $this->assertSame(0, CashBankAccount::count());
    }

    public function test_registered_cash_cannot_be_changed_to_bank_to_bypass_branch_access_rules(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $record = app(CashBankService::class)->createBranchCash(auth()->user(), 10);
        $this->putJson(route('tenant.accounting.cash-bank.update', $record), $this->registration([
            'account_id' => $record->account_id, 'name' => $record->name, 'branch_id' => 10,
            'type' => 'bank', 'sharing_configured' => 1, 'owner_branch_id' => 11, 'allowed_branch_ids' => [10, 11],
        ]))->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->assertSame('cash', $record->fresh()->type);
        $this->assertEquals(10, $record->fresh()->owner_branch_id);
        $this->assertSame([10], $record->fresh()->allowedBranches->pluck('id')->all());
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->get(route('tenant.accounting.cash-bank.edit', $record))->assertOk()
            ->assertSee('name="type" value="cash"', false);
    }

    public function test_branch_cash_creation_is_independent_repeatable_and_does_not_move_existing_balances(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $this->journal('2026-01-01', [['1110', 1000, 0], ['3100', 0, 1000]]);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $service = app(CashBankService::class);
        $first = $service->createBranchCash(auth()->user(), 10);
        $second = $service->createBranchCash(auth()->user(), 11);
        $this->assertNotEquals($first->account_id, $second->account_id);
        $this->assertEquals(10, $first->owner_branch_id);
        $this->assertEquals(11, $second->owner_branch_id);
        $this->assertSame($first->id, $service->createBranchCash(auth()->user(), 10)->id);
        $this->assertSame([10], $first->allowedBranches->pluck('id')->all());
        $this->assertSame([11], $second->allowedBranches->pluck('id')->all());
        $position = $service->position(auth()->user());
        $this->assertEquals(1000, $position['totalPosition']);
        $this->assertEquals(0, $position['rows']->first(fn ($r) => $r->account->id === $first->account_id)->balance);
        $this->assertEquals(0, $position['rows']->first(fn ($r) => $r->account->id === $second->account_id)->balance);
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
        $this->post(route('tenant.accounting.cash-bank.branch-cash.store'), ['branch_id' => 10])->assertRedirect()->assertSessionHas('success');
        $this->actor('accountant', permissions: ['manage_cash_bank']);
        $this->postJson(route('tenant.accounting.cash-bank.branch-cash.store'), ['branch_id' => 10])->assertForbidden();
        $this->assertSame(2, CashBankAccount::count());
    }

    public function test_owner_can_select_shared_branches_without_copying_account_balance_or_journals(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $this->journal('2026-01-01', [['1121', 1000, 0], ['3100', 0, 1000]]);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $record = app(CashBankService::class)->save(auth()->user(), $this->registration([
            'sharing_configured' => 1, 'owner_branch_id' => null, 'allowed_branch_ids' => [10, 11],
        ]));
        $this->assertTrue($record->sharing_configured);
        $this->assertSame([10, 11], $record->allowedBranches->pluck('id')->sort()->values()->all());
        $this->assertNull($record->owner_branch_id);
        $position = app(CashBankService::class)->position(auth()->user());
        $this->assertEquals(1000, $position['totalPosition']);
        $this->assertCount(1, $position['rows']->filter(fn ($r) => $r->account->id === $this->accountId('1121')));
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
        $this->get(route('tenant.accounting.cash-bank.edit', $record))->assertOk()
            ->assertSee('name="owner_branch_id"', false)->assertSee('name="allowed_branch_ids[]"', false);
    }

    public function test_sharing_rejects_foreign_branch_and_cash_shared_between_branches_atomically(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        foreach ([
            ['sharing_configured' => 1, 'owner_branch_id' => null, 'allowed_branch_ids' => [10, 20]],
            ['sharing_configured' => 1, 'owner_branch_id' => 20, 'allowed_branch_ids' => [10]],
            ['sharing_configured' => 1, 'owner_branch_id' => null, 'allowed_branch_ids' => []],
            ['sharing_configured' => 1, 'owner_branch_id' => 10, 'allowed_branch_ids' => [10, 11], 'type' => 'cash', 'account_id' => $this->accountId('1110')],
        ] as $input) {
            try {
                app(CashBankService::class)->save(auth()->user(), $this->registration($input));
                $this->fail('Invalid branch sharing accepted.');
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertSame(0, CashBankAccount::count());
        $this->assertSame(0, DB::table('cash_bank_account_branches')->count());
        $this->assertSame(0, AccountingJournalEntry::count());
    }

    public function test_branch_cash_is_independent_and_staff_cannot_change_sharing_permissions(): void
    {
        $this->setupChartAndYear();
        $record = app(CashBankService::class)->save(auth()->user(), $this->registration([
            'account_id' => $this->accountId('1110'), 'type' => 'cash', 'branch_id' => 10,
            'sharing_configured' => 1, 'owner_branch_id' => 10, 'allowed_branch_ids' => [10],
        ]));
        $this->assertEquals(10, $record->owner_branch_id);
        $this->actor('accountant', permissions: ['manage_cash_bank']);
        $this->putJson(route('tenant.accounting.cash-bank.update', $record), $this->registration([
            'account_id' => $this->accountId('1110'), 'type' => 'cash', 'branch_id' => 10,
            'sharing_configured' => 1, 'owner_branch_id' => null, 'allowed_branch_ids' => [10],
        ]))->assertForbidden();
        $this->assertEquals(10, $record->fresh()->owner_branch_id);
        $this->assertSame([10], $record->fresh()->allowedBranches->pluck('id')->all());
    }

    public function test_registration_encrypts_number_preserves_ledger_and_prevents_duplicate_links(): void
    {
        $this->setupChartAndYear();
        $this->journal('2026-01-01', [['1121', 1000, 0], ['3100', 0, 1000]]);
        $before = DB::table('accounting_journal_lines')->get()->toJson();
        $service = app(CashBankService::class);
        $record = $service->save(auth()->user(), $this->registration());
        $this->assertSame('123456789012', $record->account_number);
        $this->assertSame('•••• 9012', $record->maskedNumber());
        $this->assertNotSame('123456789012', DB::table('cash_bank_accounts')->value('account_number'));
        $this->assertArrayNotHasKey('account_number', $record->toArray());
        $this->assertSame($before, DB::table('accounting_journal_lines')->get()->toJson());
        $this->assertEquals(1000, $service->position(auth()->user())['totalPosition']);
        try {
            $service->save(auth()->user(), $this->registration());
            $this->fail('Duplicate GL link accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('account_id', $e->errors());
        }
        $this->assertSame(1, CashBankAccount::count());
    }

    public function test_position_includes_company_openings_and_internal_transfer_does_not_change_total(): void
    {
        $this->setupChartAndYear();
        $this->journal('2026-01-01', [['1110', 1000, 0], ['3100', 0, 1000]]);
        $this->journal('2026-09-10', [['1121', 300, 0], ['1110', 0, 300]], 10);
        $this->journal('2026-10-10', [['1131', 100, 0], ['1110', 0, 100]], 10);
        $service = app(CashBankService::class);
        $before = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $position = $service->position(auth()->user(), ['as_of_date' => '2026-09-30']);
        $this->assertEquals(1000, $position['totalPosition']);
        $this->assertEquals(700, $position['totals']['cash']);
        $this->assertEquals(300, $position['totals']['bank']);
        $this->assertEquals(0, $position['totals']['mobile']);
        $this->assertEquals(1000, $position['branchRows']->whereNull('branch_id')->first()->total);
        $this->assertEquals(0, $position['branchRows']->where('branch_id', 10)->first()->total);
        $this->assertEquals(1000, $service->position(auth()->user(), ['as_of_date' => '2026-10-31'])['totalPosition']);
        $this->assertSame($before, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
        $this->assertSame(0, CashBankAccount::count());
    }

    public function test_tenant_scope_and_staff_branch_permissions_are_enforced(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $this->journal('2026-01-01', [['1110', 1000, 0], ['3100', 0, 1000]]);
        $this->journal('2026-09-01', [['1110', 200, 0], ['4110', 0, 200]], 10);
        $this->journal('2026-09-01', [['1110', 400, 0], ['4110', 0, 400]], 11);
        $service = app(CashBankService::class);
        $staff = $this->actor(role: 'staff', permissions: ['view_cash_bank']);
        $this->assertEquals(200, $service->position($staff, ['as_of_date' => '2026-09-30'])['totalPosition']);
        $this->getJson(route('tenant.accounting.cash-bank.index', ['branch_id' => 11]))->assertForbidden();
        $this->getJson(route('tenant.accounting.cash-bank.index', ['scope' => 'company']))->assertForbidden();
        $this->getJson(route('tenant.accounting.cash-bank.create'))->assertForbidden();
        $this->actor(businessId: 2);
        $this->assertEquals(0, $service->position(auth()->user())['totalPosition']);
        $this->getJson(route('tenant.accounting.cash-bank.index', ['branch_id' => 10]))->assertForbidden();
    }

    public function test_edit_preserves_gl_link_and_inactive_accounts_do_not_hide_balances(): void
    {
        $this->setupChartAndYear();
        $this->journal('2026-09-01', [['1121', 1000, 0], ['3100', 0, 1000]]);
        $service = app(CashBankService::class);
        $record = $service->save(auth()->user(), $this->registration());
        try {
            $service->save(auth()->user(), $this->registration(['account_id' => $this->accountId('1110')]), $record);
            $this->fail('Ledger link changed');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('account_id', $e->errors());
        }
        $service->save(auth()->user(), $this->registration(['is_active' => 0]), $record);
        $this->assertEquals(1000, $service->position(auth()->user())['totalPosition']);
        try {
            app(ChartOfAccountsService::class)->delete(1, $this->accountId('1121'));
            $this->fail('Linked ledger deleted');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
    }

    public function test_invalid_control_accounts_foreign_branch_and_foreign_records_cannot_be_registered(): void
    {
        $this->setupChartAndYear();
        $service = app(CashBankService::class);
        foreach (['1150', '1140', '2110', '1120'] as $code) {
            try {
                $service->save(auth()->user(), $this->registration(['account_id' => $this->accountId($code)]));
                $this->fail('Non-money account registered: '.$code);
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('account_id', $e->errors());
            }
        }
        try {
            $service->save(auth()->user(), $this->registration(['branch_id' => 20]));
            $this->fail('Foreign branch registered');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('branch_id', $e->errors());
        }
        $record = $service->save(auth()->user(), $this->registration());
        $this->actor(businessId: 2);
        $this->getJson(route('tenant.accounting.cash-bank.edit', $record))->assertNotFound();
        $this->putJson(route('tenant.accounting.cash-bank.update', $record), $this->registration())->assertNotFound();
    }

    public function test_company_scope_and_overdraft_are_kept_and_branch_totals_match_position(): void
    {
        $this->setupChartAndYear();
        $this->journal('2026-01-01', [['1121', 1000, 0], ['3100', 0, 1000]]);
        $this->journal('2026-09-01', [['2110', 1300, 0], ['1121', 0, 1300]], 10);
        $service = app(CashBankService::class);
        $position = $service->position(auth()->user(), ['as_of_date' => '2026-09-30']);
        $this->assertEquals(-300, $position['totalPosition']);
        $this->assertEquals(-300, $position['branchRows']->sum('total'));
        $this->assertEquals(1000, $service->position(auth()->user(), ['scope' => 'company'])['totalPosition']);
        $this->assertEquals(-1300, $service->position(auth()->user(), ['branch_id' => 10])['totalPosition']);
        $this->assertEquals(0, $service->position(auth()->user(), ['type' => 'cash'])['totalPosition']);
    }

    public function test_staff_cannot_claim_company_bank_account_or_edit_another_branches_registration(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $this->journal('2026-01-01', [['1121', 1000, 0], ['3100', 0, 1000]]);
        $this->journal('2026-09-01', [['1121', 200, 0], ['4110', 0, 200]], 10);
        $service = app(CashBankService::class);
        $record = $service->save(auth()->user(), $this->registration(['branch_id' => 11]));
        $this->actor(role: 'staff', permissions: ['manage_cash_bank']);
        $this->assertEquals(200, $service->position(auth()->user())['totalPosition']);
        $this->getJson(route('tenant.accounting.cash-bank.edit', $record))->assertForbidden();
        $this->putJson(route('tenant.accounting.cash-bank.update', $record), $this->registration(['branch_id' => 10]))->assertForbidden();
        $this->assertSame(11, (int) $record->fresh()->branch_id);
    }

    public function test_enterprise_gate_and_read_only_views_render_in_both_languages(): void
    {
        $this->setupChartAndYear();
        foreach (['en', 'sw'] as $locale) {
            app()->setLocale($locale);
            $this->get(route('tenant.accounting.cash-bank.index'))->assertOk()->assertSee(__('accounting.cash_bank'));
            $this->get(route('tenant.accounting.cash-bank.create'))->assertOk()->assertSee(__('accounting.cash_bank_gl'));
        }
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->actor(role: 'staff', permissions: ['view_cash_bank']);
        $this->get(route('tenant.accounting.cash-bank.index'))->assertOk();
        $this->postJson(route('tenant.accounting.cash-bank.store'), $this->registration())->assertForbidden();
        $this->actor(plan: 'Professional');
        $this->getJson(route('tenant.accounting.cash-bank.index'))->assertForbidden();
    }

    public function test_inter_account_transfer_and_reconciliation_post_balanced_journals(): void
    {
        $this->setupChartAndYear();
        $this->journal('2026-01-01', [['1110', 1000, 0], ['3100', 0, 1000]]);
        $service = app(CashBankService::class);

        $transfer = $service->transfer(auth()->user(), [
            'from_account_id' => $this->accountId('1110'),
            'to_account_id' => $this->accountId('1121'),
            'amount' => 400,
            'transfer_date' => '2026-02-15',
            'branch_id' => 10,
            'reference' => 'DEP-2026-01',
        ]);
        $this->assertSame('cash_transfer', $transfer->entry_type);
        $this->get(route('tenant.accounting.cash-bank.index', ['as_of_date' => '2026-02-28']))
            ->assertOk()->assertSee(__('accounting.cash_bank_transfer_history'))->assertSee('DEP-2026-01');
        $this->assertSame([$transfer->id], $service->position(auth()->user(), ['as_of_date' => '2026-02-28'])['transfers']->pluck('id')->all());
        $this->assertSame(0, $service->position(auth()->user(), ['as_of_date' => '2026-02-14'])['transfers']->total());
        $this->assertSame(0, $service->position(auth()->user(), ['scope' => 'company'])['transfers']->total());

        $posAfterTransfer = $service->position(auth()->user(), ['as_of_date' => '2026-02-28']);
        $this->assertEquals(1000, $posAfterTransfer['totalPosition']);
        $this->assertEquals(600, $posAfterTransfer['totals']['cash']);
        $this->assertEquals(400, $posAfterTransfer['totals']['bank']);

        // Reconciling bank with 380 actual balance (20 bank charge to 5280)
        $reconcileEntry = $service->reconcile(auth()->user(), [
            'account_id' => $this->accountId('1121'),
            'actual_balance' => 380,
            'reconcile_date' => '2026-02-28',
            'offset_account_id' => $this->accountId('5280'),
            'branch_id' => null,
        ]);
        $this->assertNotNull($reconcileEntry);
        $this->assertSame('adjusting', $reconcileEntry->entry_type);
        $posAfterReconcile = $service->position(auth()->user(), ['as_of_date' => '2026-02-28']);
        $this->assertEquals(980, $posAfterReconcile['totalPosition']);
        $this->assertEquals(380, $posAfterReconcile['totals']['bank']);

        // Reconciling when already equal returns null
        $noOp = $service->reconcile(auth()->user(), [
            'account_id' => $this->accountId('1121'),
            'actual_balance' => 380,
            'reconcile_date' => '2026-02-28',
            'offset_account_id' => $this->accountId('5280'),
            'branch_id' => null,
        ]);
        $this->assertNull($noOp);
    }
}
