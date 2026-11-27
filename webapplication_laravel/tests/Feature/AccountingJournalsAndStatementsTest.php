<?php

namespace Tests\Feature;

use App\Http\Middleware\SetBusinessTimezone;
use App\Models\AccountingAccount;
use App\Models\AccountingFiscalYear;
use App\Models\AccountingJournalEntry;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingCalendarService;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\AccountingReportService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Hr\PayrollAccountingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountingJournalsAndStatementsTest extends TestCase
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
        (require database_path('migrations/2026_10_28_180000_create_accounting_loans_tables.php'))->up();
        (require database_path('migrations/2026_11_14_180000_add_fixed_interest_amount_to_accounting_loans.php'))->up();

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

    public function test_ledger_cash_transfer_can_be_deleted_by_reversal_with_a_reason(): void
    {
        $this->setupChartAndYear();
        $actor = $this->actor(permissions: ['view_general_ledger', 'reverse_journal_entries']);
        $journals = app(AccountingJournalService::class);
        $entry = $journals->postCashBankEntry($actor, [
            'entry_date' => '2026-11-15', 'entry_type' => 'cash_transfer', 'branch_id' => 10,
            'description' => 'Transfer correction',
            'lines' => [
                ['account_id' => $this->accountId('1110'), 'debit' => 100, 'credit' => 0],
                ['account_id' => $this->accountId('3100'), 'debit' => 0, 'credit' => 100],
            ],
        ]);

        $this->assertTrue($journals->canDeleteLedgerTransaction($actor, $entry));
        $this->get(route('tenant.accounting.ledger.index', ['account_id' => $this->accountId('1110')]))
            ->assertOk()->assertSee('delete-ledger-');
        $this->delete(route('tenant.accounting.ledger.transactions.destroy', $entry), [
            'reason' => 'Transfer entered twice',
        ])->assertRedirect();

        $this->assertSame('reversed', $entry->fresh()->status);
        $this->assertSame('Transfer entered twice', $entry->fresh()->reversal_reason);
        $this->assertFalse($journals->canDeleteLedgerTransaction($actor, $entry->fresh()));
        $this->assertCount(0, app(AccountingReportService::class)->generalLedger(1, [
            'account_id' => $this->accountId('1110'),
        ])['rows']);
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_payroll_accrual_and_payment_are_posted_to_general_ledger_idempotently(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-15 12:00:00'));
        $this->setupChartAndYear();
        (require database_path('migrations/2026_10_27_140000_create_accounting_account_mappings_table.php'))->up();
        foreach ([
            'payroll_payable' => '2150',
            'payroll_deductions_payable' => '2160',
        ] as $mapping => $code) {
            DB::table('accounting_account_mappings')->insert([
                'business_id' => 1,
                'mapping_key' => $mapping,
                'account_id' => $this->accountId($code),
                'updated_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $actor = auth()->user();
        $run = (new PayrollRun)->forceFill([
            'id' => 55,
            'business_id' => 1,
            'branch_id' => 10,
            'expense_account_id' => $this->accountId('5220'),
            'run_number' => 'PR-202610-0055',
            'total_gross' => '1500.00',
            'total_net' => '1400.00',
            'total_deductions' => '100.00',
        ]);
        $run->setRelation('period', (new PayrollPeriod)->forceFill([
            'end_date' => '2026-10-31',
        ]));

        $accounting = app(PayrollAccountingService::class);
        $accountIds = $accounting->postAccrual($actor, $run);
        $run->forceFill($accountIds);
        $accounting->postAccrual($actor, $run);

        try {
            $accounting->postPayment($actor, $run, (new PayrollPayment)->forceFill([
                'id' => 70, 'amount' => '500.00', 'payment_date' => '2026-10-14', 'payment_method' => 'bank_transfer',
            ]));
            $this->fail('Payments must not precede payroll recognition.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('payment_date', $exception->errors());
            $this->assertSame(1, AccountingJournalEntry::count());
        }

        $payment = (new PayrollPayment)->forceFill([
            'id' => 71,
            'amount' => '500.00',
            'payment_date' => '2026-10-31',
            'payment_method' => 'bank_transfer',
            'reference' => 'PAY-71',
        ]);
        $accounting->postPayment($actor, $run, $payment);
        $accounting->postPayment($actor, $run, $payment);

        $this->assertSame(2, AccountingJournalEntry::where('business_id', 1)->count());
        $accrual = AccountingJournalEntry::where('sync_key', 'payroll:accrual:55')->with('lines')->firstOrFail();
        $this->assertSame('2026-10-15', $accrual->entry_date->toDateString());
        $this->assertSame('payroll_accrual', $accrual->entry_type);
        $this->assertSame(1500.0, (float) $accrual->total_debit);
        $this->assertSame(1500.0, (float) $accrual->total_credit);
        $this->assertSame(3, $accrual->lines->count());
        $this->assertSame(1, AccountingJournalEntry::where('sync_key', 'payroll:payment:71')->count());

        $ledger = app(AccountingReportService::class)->generalLedger(1, [
            'account_id' => $this->accountId('5220'),
        ]);
        $this->assertSame(1500.0, $ledger['periodDebit']);
        $this->assertCount(1, $ledger['rows']);
        $this->travelBack();
    }

    public function test_payroll_date_correction_clears_paid_payable_and_preserves_audit_history(): void
    {
        $this->setupChartAndYear();
        (require database_path('migrations/2026_11_10_110000_create_employee_salaries_table.php'))->up();
        (require database_path('migrations/2026_11_10_110300_create_payroll_run_management_tables.php'))->up();
        $payrollPeriod = PayrollPeriod::create([
            'business_id' => 1, 'year' => 2026, 'month' => 11,
            'start_date' => '2026-11-01', 'end_date' => '2026-11-30', 'status' => 'open',
        ]);
        $run = PayrollRun::create([
            'business_id' => 1, 'payroll_period_id' => $payrollPeriod->id,
            'run_number' => 'PR-TEST', 'status' => PayrollRun::PAID, 'created_by' => 1,
        ]);
        $journals = app(AccountingJournalService::class);
        $original = $journals->postAutomaticSource(auth()->user(), [
            'sync_key' => 'payroll:accrual:'.$run->id, 'branch_id' => 10,
            'entry_date' => '2026-11-30', 'reference' => 'PR-TEST', 'description' => 'Payroll accrual',
            'lines' => [
                ['account_id' => $this->accountId('5220'), 'debit' => 850000, 'credit' => 0],
                ['account_id' => $this->accountId('2150'), 'debit' => 0, 'credit' => 849493.33],
                ['account_id' => $this->accountId('2160'), 'debit' => 0, 'credit' => 506.67],
            ],
        ]);
        $journals->postAutomaticSource(auth()->user(), [
            'sync_key' => 'payroll:payment:1', 'branch_id' => 10,
            'entry_date' => '2026-11-12', 'reference' => 'PAY-1', 'description' => 'Salary paid',
            'lines' => [
                ['account_id' => $this->accountId('2150'), 'debit' => 849493.33, 'credit' => 0],
                ['account_id' => $this->accountId('1121'), 'debit' => 0, 'credit' => 849493.33],
            ],
        ]);
        $service = app(PayrollAccountingService::class);
        $corrected = $service->correctAccrualDate(auth()->user(), $run, '2026-11-12');
        $this->assertSame('reversed', $original->fresh()->status);
        $this->assertSame('2026-11-30', $original->fresh()->entry_date->toDateString());
        $this->assertSame('2026-11-12', $corrected->entry_date->toDateString());
        $this->assertSame(4, AccountingJournalEntry::count());
        $service->correctAccrualDate(auth()->user(), $run, '2026-11-12');
        $this->assertSame(4, AccountingJournalEntry::count());
        $this->assertSame(1, DB::table('payroll_approvals')->where('action', 'accrual_date_corrected')->count());
        foreach (['2026-11-12', '2026-11-30'] as $date) {
            $ledger = app(AccountingReportService::class)->generalLedger(1, ['account_id' => $this->accountId('2150'), 'to_date' => $date]);
            $this->assertEquals(0, $ledger['closingBalance']);
        }
        $november = \App\Models\AccountingPeriod::whereMonth('starts_on', 11)->firstOrFail();
        $november->forceFill(['status' => 'closed'])->save();
        try {
            $service->correctAccrualDate(auth()->user(), $run, '2026-11-11');
            $this->fail('Closed periods must reject corrections.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertSame(4, AccountingJournalEntry::count());
        }
    }

    public function test_staff_sync_and_opening_writes_require_an_assigned_branch_even_in_service_calls(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Private']);
        DB::table('expenses')->insert(['business_id' => 1, 'branch_id' => 11, 'expense_date' => '2026-10-02', 'amount' => 25]);
        $this->actor(role: 'accountant', permissions: ['sync_accounting_operations', 'manage_opening_balances']);
        foreach ([[], ['branch_id' => ''], ['branch_id' => 11], ['branch_id' => 20]] as $scope) {
            $this->postJson(route('tenant.accounting.journals.sync-operations'), $scope)->assertForbidden();
            $this->postJson(route('tenant.accounting.opening-balances.store'), $scope + [
                'entry_date' => '2026-10-02', 'balances' => [$this->accountId('1110') => 100],
            ])->assertForbidden();
        }
        foreach ([null, 11, 20] as $branch) {
            try {
                app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), ['branch_id' => $branch]);
                $this->fail('Direct sync must reject company/unassigned scope.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
            try {
                app(\App\Services\Tenant\Accounting\OpeningBalanceService::class)->saveOpeningBalances(auth()->user(), [
                    'branch_id' => $branch, 'entry_date' => '2026-10-02', 'balances' => [$this->accountId('1110') => 100],
                ]);
                $this->fail('Direct opening write must reject company/unassigned scope.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->postJson(route('tenant.accounting.journals.sync-operations'), ['branch_id' => 10])->assertRedirect();
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->post(route('tenant.accounting.opening-balances.store'), [
            'branch_id' => 10, 'entry_date' => '2026-10-02', 'balances' => [$this->accountId('1110') => 100],
        ])->assertRedirect();
        $this->assertEquals(10, AccountingJournalEntry::sole()->branch_id);
    }

    public function test_opening_corrections_and_clearing_preserve_posted_sources_and_do_not_prefill_live_inventory(): void
    {
        $year = $this->setupChartAndYear();
        $service = app(\App\Services\Tenant\Accounting\OpeningBalanceService::class);
        $data = ['branch_id' => 10, 'entry_date' => '2026-10-02', 'balances' => [$this->accountId('1110') => 100]];
        $entry = $service->saveOpeningBalances(auth()->user(), $data);
        $snapshot = $entry->fresh()->toArray();
        $lines = $entry->lines()->get()->toArray();
        $data['balances'][$this->accountId('1110')] = 150;
        $service->saveOpeningBalances(auth()->user(), $data);
        $service->saveOpeningBalances(auth()->user(), $data);
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame($snapshot, $entry->fresh()->toArray());
        $this->assertSame($lines, $entry->lines()->get()->toArray());
        $this->assertSame(150.0, $service->getSetupData(1, 10)['existingAmounts'][$this->accountId('1110')]['amount']);
        $data['balances'] = [$this->accountId('1110') => 0];
        $service->saveOpeningBalances(auth()->user(), $data);
        $this->assertSame(3, AccountingJournalEntry::count());
        $this->assertSame(0.0, $service->getSetupData(1, 10)['existingAmounts'][$this->accountId('1110')]['amount']);
        $this->assertSame($snapshot, $entry->fresh()->toArray());
        $this->assertSame(0, array_sum(app(AccountingJournalService::class)->effectiveSourceLines($entry)));
        $this->assertArrayNotHasKey($this->accountId('1150'), $service->getSetupData(1, 10)['existingAmounts']);
        $period = $year->periods()->where('period_number', 10)->firstOrFail();
        $period->forceFill(['status' => 'closed'])->save();
        try {
            $service->saveOpeningBalances(auth()->user(), $data);
            $this->fail('Closed periods cannot be corrected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('entry_date', $exception->errors());
        }
        $this->assertSame(3, AccountingJournalEntry::count());
    }

    public function test_branch_mappings_are_isolated_and_shared_accounts_can_be_selected(): void
    {
        $this->setupChartAndYear();
        (require database_path('migrations/2026_10_27_140000_create_accounting_account_mappings_table.php'))->up();
        (require database_path('migrations/2026_10_30_180000_create_branch_accounting_mappings_table.php'))->up();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $service = app(\App\Services\Tenant\Accounting\AccountingMappingService::class);
        $default = $service->resolveMappedAccounts(1);
        $mapping = collect($default)->filter()->map(fn ($account) => $account->id)->all();
        $mapping['payroll_payable'] = $this->accountId('2150');
        $mapping['payroll_deductions_payable'] = $this->accountId('2160');
        $mapping['payment_cash'] = $this->accountId('1121');
        $this->post(route('tenant.accounting.mappings.update'), ['branch_id' => 10, 'mappings' => $mapping])
            ->assertRedirect(route('tenant.accounting.mappings.index', ['branch_id' => 10]));
        $this->assertSame($this->accountId('1121'), $service->resolveMappedAccounts(1, 10)['payment_cash']->id);
        $this->assertSame($default['payment_cash']->id, $service->resolveMappedAccounts(1, 11)['payment_cash']->id);
        $this->assertSame($default['payment_cash']->id, $service->resolveMappedAccounts(1)['payment_cash']->id);
        $this->post(route('tenant.accounting.mappings.update'), ['branch_id' => 11, 'mappings' => $mapping])->assertRedirect();
        $this->assertSame($service->resolveMappedAccounts(1, 10)['payment_bank']->id, $service->resolveMappedAccounts(1, 11)['payment_bank']->id);
        $this->get(route('tenant.accounting.mappings.index', ['branch_id' => 11]))
            ->assertOk()->assertViewHas('branchId', 11)->assertSee('id="mapping-branch"', false);
        $this->postJson(route('tenant.accounting.mappings.update'), ['branch_id' => 20, 'mappings' => $mapping])->assertForbidden();
        $this->actor(role: 'accountant', permissions: ['view_account_mappings', 'manage_account_mappings']);
        $this->postJson(route('tenant.accounting.mappings.update'), ['branch_id' => 11, 'mappings' => $mapping])->assertForbidden();
        $this->post(route('tenant.accounting.mappings.update'), ['mappings' => $mapping])->assertRedirect();
        $this->get(route('tenant.accounting.mappings.index'))->assertOk()->assertViewHas('branchId', 10)->assertDontSee('id="mapping-branch"', false);
        $this->assertSame($default['payment_cash']->id, $service->resolveMappedAccounts(1)['payment_cash']->id);
    }

    private function scheduledLoan(array $terms = []): \App\Models\AccountingLoan
    {
        $this->setupChartAndYear();
        app(\App\Services\Tenant\Accounting\LiabilityService::class)->record(auth()->user(), array_replace([
            'lender' => 'Loan Bank', 'amount' => 1200, 'entry_date' => '2026-01-01',
            'branch_id' => 10, 'liability_account_id' => $this->accountId('2210'),
            'receiving_account_id' => $this->accountId('1121'),
            'interest_rate' => 12, 'rate_period' => 'year', 'interest_method' => 'flat',
            'term_length' => 12, 'term_unit' => 'months', 'frequency' => 'monthly',
            'penalty_type' => 'percent', 'penalty_value' => 10, 'grace_days' => 5,
            'interest_account_id' => $this->accountId('5260'), 'penalty_account_id' => $this->accountId('5280'),
        ], $terms));

        return \App\Models\AccountingLoan::sole();
    }

    public function test_invalid_loan_terms_roll_back_the_funding_journal(): void
    {
        $this->setupChartAndYear();
        $data = [
            'lender' => 'Loan Bank', 'amount' => 1200, 'entry_date' => '2026-01-01',
            'branch_id' => 10, 'liability_account_id' => $this->accountId('2210'),
            'receiving_account_id' => $this->accountId('1121'),
        ];
        foreach ([
            ['term_length' => 31, 'term_unit' => 'years'],
            ['term_length' => 1, 'first_due_on' => '2026-03-01'],
            ['interest_account_id' => $this->accountId('4110')],
            ['penalty_type' => 'percent', 'penalty_value' => 101],
            ['interest_method' => 'unsupported'],
        ] as $invalid) {
            $this->postJson(route('tenant.accounting.liabilities.store'), array_replace($data, $invalid))->assertUnprocessable();
        }
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->assertSame(0, \App\Models\AccountingLoan::count());
    }

    public function test_loan_terms_schedule_and_grace_penalty_do_not_post_future_expenses(): void
    {
        $loan = $this->scheduledLoan();
        $this->assertSame(12, $loan->installments()->count());
        $this->assertSame('2027-01-01', $loan->matures_on->toDateString());
        $service = app(\App\Services\Tenant\Accounting\LoanService::class);
        $before = $service->statement($loan, '2026-02-06');
        $this->assertEquals(0, $before['penaltyRemaining']);
        $after = $service->statement($loan, '2026-02-07');
        $this->assertEquals(11.20, $after['penaltyRemaining']);
        $this->assertEquals(123.20, $after['overdueAmount']);
        $report = app(AccountingReportService::class)->financialStatements(1, ['to_date' => '2026-02-07']);
        $this->assertEquals(1200, $report['totalLiabilities']);
        $this->assertEquals(0, $report['totalOperatingExpenses']);
        $this->get(route('tenant.accounting.liabilities.show', $loan))->assertOk()->assertSee('Loan Bank');
        $this->get(route('tenant.accounting.liabilities.index'))->assertOk()->assertSee('Loan Bank');
    }

    public function test_loan_amendment_reverses_original_and_records_corrected_loan(): void
    {
        $loan = $this->scheduledLoan();
        $this->get(route('tenant.accounting.liabilities.edit', $loan))->assertOk()->assertSee(__('accounting.loan_amend'));

        $response = $this->patch(route('tenant.accounting.liabilities.update', $loan), [
            'lender' => 'Corrected Bank', 'amount' => 1500, 'entry_date' => '2026-01-01',
            'branch_id' => 10, 'liability_account_id' => $this->accountId('2210'),
            'receiving_account_id' => $this->accountId('1121'),
            'term_length' => 12, 'term_unit' => 'months', 'frequency' => 'monthly',
            'interest_rate' => 12, 'rate_period' => 'year', 'interest_method' => 'flat',
            'penalty_type' => 'none', 'interest_account_id' => $this->accountId('5260'),
            'penalty_account_id' => $this->accountId('5280'),
            'correction_reason' => 'Wrong principal recorded',
        ]);
        $response->assertRedirect();

        $replacement = \App\Models\AccountingLoan::where('lender', 'Corrected Bank')->firstOrFail();
        $this->assertSame('reversed', $loan->fundingEntry->fresh()->status);
        $this->assertSame('posted', $replacement->fundingEntry->status);
        $this->assertEquals(1500, $replacement->principal);
        $this->assertSame(12, $replacement->installments()->count());
        $this->assertSame(3, AccountingJournalEntry::count());
        $this->get(route('tenant.accounting.liabilities.index'))->assertOk()->assertSee('Corrected Bank')->assertDontSee('Loan Bank');
    }

    public function test_loan_cancellation_preserves_reversal_and_blocks_payments(): void
    {
        $loan = $this->scheduledLoan();
        $this->delete(route('tenant.accounting.liabilities.destroy', $loan), ['reason' => 'Duplicate loan'])
            ->assertRedirect(route('tenant.accounting.liabilities.index'));

        $this->assertSame('reversed', $loan->fundingEntry->fresh()->status);
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->assertSame(1, \App\Models\AccountingLoan::count());
        $this->get(route('tenant.accounting.liabilities.index'))->assertOk()->assertDontSee('Loan Bank');
        $this->get(route('tenant.accounting.liabilities.show', $loan))->assertOk()->assertSee('Duplicate loan');
    }

    public function test_loan_with_payments_cannot_be_amended_or_cancelled(): void
    {
        $loan = $this->scheduledLoan();
        app(\App\Services\Tenant\Accounting\LoanService::class)->pay(auth()->user(), $loan, [
            'amount' => 100, 'paid_on' => '2026-02-07', 'payment_account_id' => $this->accountId('1121'),
            'request_token' => (string) \Illuminate\Support\Str::uuid(),
        ]);

        $this->get(route('tenant.accounting.liabilities.edit', $loan))->assertStatus(422);
        $this->deleteJson(route('tenant.accounting.liabilities.destroy', $loan), ['reason' => 'Mistake'])->assertUnprocessable();
        $this->assertSame('posted', $loan->fundingEntry->fresh()->status);
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_repayment_splits_principal_interest_and_penalty_and_retries_only_once(): void
    {
        $loan = $this->scheduledLoan();
        $service = app(\App\Services\Tenant\Accounting\LoanService::class);
        $data = ['amount' => 123.20, 'paid_on' => '2026-02-07', 'payment_account_id' => $this->accountId('1121'),
            'request_token' => (string) \Illuminate\Support\Str::uuid()];
        $payment = $service->pay(auth()->user(), $loan, $data);
        $this->assertEquals(100, $payment->principal);
        $this->assertEquals(12, $payment->interest);
        $this->assertEquals(11.20, $payment->penalty);
        $retry = $service->pay(auth()->user(), $loan, $data);
        $this->assertSame($payment->id, $retry->id);
        $this->assertSame(2, AccountingJournalEntry::count());
        $report = app(AccountingReportService::class)->financialStatements(1, ['to_date' => '2026-02-07']);
        $this->assertEquals(1100, $report['totalLiabilities']);
        $this->assertEquals(23.20, $report['totalOperatingExpenses']);
        $this->assertTrue($report['isBalanceSheetBalanced']);
        $loan->unsetRelations();
        $statement = $service->statement($loan, '2026-02-07');
        $this->assertSame(0, $statement['rows']->first()->remaining);
        $historical = $service->statement($loan, '2026-02-06');
        $this->assertEquals(1200, $historical['principalRemaining']);
        $this->postJson(route('tenant.accounting.liabilities.pay', $loan), array_replace($data, [
            'amount' => 1000000, 'request_token' => (string) \Illuminate\Support\Str::uuid(),
        ]))->assertUnprocessable();
        $this->postJson(route('tenant.accounting.liabilities.pay', $loan), array_replace($data, [
            'paid_on' => '2026-02-05', 'request_token' => (string) \Illuminate\Support\Str::uuid(),
        ]))->assertUnprocessable();
        $this->postJson(route('tenant.accounting.journals.reverse', $loan->funding_entry_id), ['reason' => 'Test'])->assertUnprocessable();
    }

    public function test_partial_payments_before_grace_reduce_the_penalty_base(): void
    {
        $loan = $this->scheduledLoan();
        $service = app(\App\Services\Tenant\Accounting\LoanService::class);
        $service->pay(auth()->user(), $loan, ['amount' => 62, 'paid_on' => '2026-02-05',
            'payment_account_id' => $this->accountId('1121'), 'request_token' => (string) \Illuminate\Support\Str::uuid()]);
        $loan->unsetRelations();
        $statement = $service->statement($loan, '2026-02-07');
        $this->assertEquals(5, $statement['penaltyRemaining']);
        $this->assertEquals(55, $statement['overdueAmount']);
        $this->assertEquals(0, $statement['rows']->first()->interest);
    }

    public function test_loan_payments_reject_other_businesses_and_closed_periods(): void
    {
        $loan = $this->scheduledLoan(['penalty_type' => 'fixed', 'penalty_value' => 25]);
        $service = app(\App\Services\Tenant\Accounting\LoanService::class);
        $this->assertEquals(25, $service->statement($loan, '2026-02-07')['penaltyRemaining']);
        $data = ['amount' => 100, 'paid_on' => '2026-02-07', 'payment_account_id' => $this->accountId('1121'),
            'request_token' => (string) \Illuminate\Support\Str::uuid()];
        \App\Models\AccountingPeriod::where('business_id', 1)->where('period_number', 2)->update(['status' => 'closed']);
        $this->postJson(route('tenant.accounting.liabilities.pay', $loan), $data)->assertUnprocessable();
        $this->assertSame(0, \App\Models\AccountingLoanPayment::count());
        $this->actor(businessId: 2);
        $this->getJson(route('tenant.accounting.liabilities.show', $loan))->assertNotFound();
        $this->postJson(route('tenant.accounting.liabilities.pay', $loan), $data)->assertNotFound();
        $this->actor(role: 'seller', permissions: ['view_journal_entries']);
        $this->postJson(route('tenant.accounting.liabilities.pay', $loan), $data)->assertForbidden();
    }

    public function test_bank_loan_increases_assets_and_liabilities_without_income(): void
    {
        $this->setupChartAndYear();
        $this->get(route('tenant.accounting.liabilities.index'))->assertOk()->assertDontSee('recordLiabilityModal')->assertSee(route('tenant.accounting.liabilities.create'));
        $this->get(route('tenant.accounting.liabilities.create'))->assertOk()->assertSee('name="lender"', false)->assertSee('name="interest_rate"', false);
        $this->post(route('tenant.accounting.liabilities.store'), [
            'lender' => 'Example Bank', 'amount' => 1000000, 'entry_date' => '2026-10-28',
            'branch_id' => 10, 'liability_account_id' => $this->accountId('2210'),
            'receiving_account_id' => $this->accountId('1121'), 'reference' => 'LOAN-001',
        ])->assertSessionHasNoErrors()->assertRedirect(route('tenant.accounting.liabilities.index'));
        $entry = AccountingJournalEntry::sole();
        $this->assertSame('LOAN-001', $entry->reference);
        $this->assertStringContainsString('Example Bank', $entry->description);
        $this->assertEquals(1000000, $entry->lines()->where('account_id', $this->accountId('2210'))->value('credit'));
        $this->assertEquals(1000000, $entry->lines()->where('account_id', $this->accountId('1121'))->value('debit'));
        $report = app(AccountingReportService::class)->financialStatements(1, ['to_date' => '2026-10-28']);
        $this->assertEquals(1000000, $report['totalAssets']);
        $this->assertEquals(1000000, $report['totalLiabilities']);
        $this->assertEquals(0, $report['totalIncome']);
        $this->assertTrue($report['isBalanceSheetBalanced']);
        $position = app(\App\Services\Tenant\Accounting\LiabilityService::class)->position(auth()->user(), ['as_of_date' => '2026-10-28']);
        $this->assertEquals(1000000, $position['balances']->sum('balance'));
        $this->get(route('tenant.accounting.liabilities.index'))->assertOk()->assertSee('Example Bank')->assertSee('1,000,000.00');
        $position = app(\App\Services\Tenant\Accounting\LiabilityService::class)->position(auth()->user(), ['as_of_date' => '2026-10-27']);
        $this->assertTrue($position['balances']->isEmpty());
        $this->assertSame(0, $position['entries']->total());
    }

    public function test_loans_reject_invalid_accounts_and_closed_periods_without_posting(): void
    {
        $year = $this->setupChartAndYear();
        app(ChartOfAccountsService::class)->initialize(2);
        $data = [
            'lender' => 'Example Bank', 'amount' => 500, 'entry_date' => '2026-10-28',
            'branch_id' => 10, 'liability_account_id' => $this->accountId('2210'),
            'receiving_account_id' => $this->accountId('1121'),
        ];
        $foreign = AccountingAccount::where('business_id', 2)->where('code', '2210')->value('id');
        foreach ([$foreign, $this->accountId('2200'), $this->accountId('4110')] as $invalid) {
            $this->postJson(route('tenant.accounting.liabilities.store'), array_replace($data, ['liability_account_id' => $invalid]))
                ->assertUnprocessable()->assertJsonValidationErrors('liability_account_id');
        }
        $this->postJson(route('tenant.accounting.liabilities.store'), array_replace($data, ['receiving_account_id' => $this->accountId('5210')]))
            ->assertUnprocessable()->assertJsonValidationErrors('receiving_account_id');
        $this->postJson(route('tenant.accounting.liabilities.store'), array_replace($data, ['branch_id' => 20]))
            ->assertForbidden();
        AccountingAccount::whereKey($this->accountId('2210'))->update(['is_active' => false]);
        $this->postJson(route('tenant.accounting.liabilities.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('liability_account_id');
        AccountingAccount::whereKey($this->accountId('2210'))->update(['is_active' => true]);
        $year->periods()->where('period_number', 10)->update(['status' => 'closed']);
        $this->postJson(route('tenant.accounting.liabilities.store'), $data)->assertUnprocessable();
        $this->assertSame(0, AccountingJournalEntry::count());
    }

    public function test_liability_access_requires_enterprise_and_dedicated_permissions(): void
    {
        $this->setupChartAndYear();
        $this->actor(role: 'seller', permissions: ['view_journal_entries']);
        $this->getJson(route('tenant.accounting.liabilities.index'))->assertForbidden();
        $this->actor(role: 'seller', permissions: ['view_liabilities']);
        $this->getJson(route('tenant.accounting.liabilities.create'))->assertForbidden();
        $this->get(route('tenant.accounting.liabilities.index'))->assertOk()->assertDontSee('name="lender"', false);
        $this->postJson(route('tenant.accounting.liabilities.store'), [])->assertForbidden();
        $this->actor(role: 'seller');
        $this->getJson(route('tenant.accounting.liabilities.index'))->assertForbidden();
        $this->actor(plan: 'Professional');
        $this->getJson(route('tenant.accounting.liabilities.index'))->assertForbidden();
        $this->postJson(route('tenant.accounting.liabilities.store'), [])->assertForbidden();
    }

    private function branchPrivacyFixture(): array
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert([
            ['id' => 11, 'business_id' => 1, 'name' => 'Private Second Branch'],
            ['id' => 12, 'business_id' => 1, 'name' => 'Private Third Branch'],
        ]);
        $entries = [];
        foreach ([10 => 100, 11 => 200, 0 => 400] as $branch => $amount) {
            $entries[$branch] = app(AccountingJournalService::class)->create(auth()->user(), [
                'branch_id' => $branch ?: null, 'entry_date' => '2026-10-15', 'entry_type' => 'manual',
                'description' => $branch === 10 ? 'VISIBLE-BRANCH-ENTRY' : 'PRIVATE-ENTRY-'.$branch,
                'lines' => [
                    ['account_id' => $this->accountId('1110'), 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $this->accountId('3100'), 'debit' => 0, 'credit' => $amount],
                ],
            ]);
        }

        return $entries;
    }

    private function branchReader(string $role = 'accountant'): User
    {
        return $this->actor(role: $role, permissions: [
            'view_chart_of_accounts', 'view_general_ledger', 'view_financial_statements',
            'view_journal_entries', 'reverse_journal_entries', 'manage_journal_entries',
            'view_account_mappings', 'view_opening_balances',
        ]);
    }

    public function test_one_branch_staff_only_see_their_financial_balances_and_journals(): void
    {
        $this->branchPrivacyFixture();
        $this->branchReader();
        $this->withSession(['branch_id' => 11]);
        $this->get(route('tenant.accounting.journals.index'))->assertOk()
            ->assertViewHas('entries', fn ($entries) => $entries->total() === 1)
            ->assertSee('VISIBLE-BRANCH-ENTRY')->assertDontSee('PRIVATE-ENTRY')
            ->assertDontSee('Private Second Branch')->assertDontSee('Private Third Branch')
            ->assertDontSee('<option value="">'.__('accounting.all_branches').'</option>', false);
        $this->get(route('tenant.accounting.ledger.index', ['account_id' => $this->accountId('1110')]))
            ->assertOk()->assertViewHas('closingBalance', 100.0)->assertViewHas('branchId', 10)
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 1);
        $this->get(route('tenant.accounting.ledger.index', [
            'account_id' => $this->accountId('1110'), 'from_date' => '2026-10-16',
        ]))->assertOk()->assertViewHas('openingBalance', 100.0);
        $this->get(route('tenant.accounting.statements.trial-balance'))->assertOk()
            ->assertViewHas('totalDebit', 100.0)->assertViewHas('branchId', 10);
        $this->get(route('tenant.accounting.statements.index'))->assertOk()
            ->assertViewHas('totalAssets', 100.0)->assertViewHas('branchId', 10);
        $this->get(route('tenant.accounting.mappings.index'))->assertOk()
            ->assertViewHas('balances', fn ($balances) => $balances[$this->accountId('1110')] === 100.0);
        $this->get(route('tenant.accounting.opening-balances.index'))->assertOk()
            ->assertViewHas('selectedBranchId', 10)->assertDontSee('Private Second Branch');
        $this->get(route('tenant.accounting.accounts.index'))->assertOk()
            ->assertViewHas('selectedBranchId', 10)
            ->assertViewHas('balances', fn ($balances) => $balances[$this->accountId('1110')] === 100.0);
    }

    public function test_staff_cannot_bypass_branch_scope_with_filters_record_urls_or_exports(): void
    {
        $entries = $this->branchPrivacyFixture();
        $this->branchReader();
        foreach (['journals.index', 'journals.export-excel', 'journals.export-pdf', 'journals.export-zip', 'ledger.index',
            'statements.index', 'statements.pdf', 'statements.trial-balance', 'statements.trial-balance.pdf',
            'opening-balances.index', 'mappings.index', 'accounts.index'] as $name) {
            foreach ([11, 20, 0, 'all', [10, 11]] as $branch) {
                $this->getJson(route('tenant.accounting.'.$name, ['branch_id' => $branch]))->assertForbidden();
            }
        }
        foreach ([11, 0] as $branch) {
            $this->getJson(route('tenant.accounting.journals.show', $entries[$branch]))->assertForbidden();
            $this->getJson(route('tenant.accounting.journals.receipt', $entries[$branch]))->assertForbidden();
            $this->getJson(route('tenant.accounting.journals.receipt', [$entries[$branch], 'download' => 1]))->assertForbidden();
            $this->postJson(route('tenant.accounting.journals.reverse', $entries[$branch]), ['reason' => 'Forbidden'])
                ->assertForbidden();
        }
        DB::table('purchases')->insert([
            'business_id' => 1, 'branch_id' => 11, 'purchase_no' => 'PUR-PRIVATE',
            'purchase_date' => '2026-10-15', 'total' => 999, 'store_status' => 'active',
        ]);
        $entries[10]->update(['reference' => 'PUR-PRIVATE']);
        $this->get(route('tenant.accounting.journals.show', $entries[10]))->assertOk()->assertViewHas('sourcePurchase', null);
        $this->get(route('tenant.accounting.statements.trial-balance.pdf', ['print' => 1, 'branch_id' => '']))
            ->assertOk()->assertViewHas('branchId', 10)->assertViewHas('totalDebit', 100.0);
        $this->get(route('tenant.accounting.statements.pdf', ['print' => 1]))
            ->assertOk()->assertViewHas('branchId', 10)->assertViewHas('totalAssets', 100.0);
        $response = $this->get(route('tenant.accounting.journals.export-excel', ['branch_id' => '']));
        $response->assertOk();
        \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder(new \PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder());
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame(2, $sheet->getHighestRow());
        $this->assertSame('VISIBLE-BRANCH-ENTRY', $sheet->getCell('G2')->getValue());
        $this->assertSame(3, AccountingJournalEntry::count());
    }

    public function test_staff_cannot_post_journals_for_an_unassigned_or_company_branch(): void
    {
        $this->branchPrivacyFixture();
        $this->branchReader();
        $data = [
            'entry_date' => '2026-10-15', 'entry_type' => 'manual', 'description' => 'Staff branch entry',
            'lines' => [
                ['account_id' => $this->accountId('1110'), 'debit' => 10, 'credit' => 0],
                ['account_id' => $this->accountId('3100'), 'debit' => 0, 'credit' => 10],
            ],
        ];
        $this->postJson(route('tenant.accounting.journals.store'), $data + ['branch_id' => 11])->assertForbidden();
        $this->post(route('tenant.accounting.journals.store'), $data + ['branch_id' => null])
            ->assertSessionHasNoErrors()->assertRedirect();
        $created = AccountingJournalEntry::where('description', 'Staff branch entry')->sole();
        $this->assertSame(10, $created->branch_id);
        $this->assertSame(4, AccountingJournalEntry::count());
    }

    public function test_managers_and_accountants_can_switch_only_between_their_assigned_financial_branches(): void
    {
        $this->branchPrivacyFixture();
        Schema::create('branch_user', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
        DB::table('branch_user')->insert(['branch_id' => 11, 'user_id' => 1]);
        foreach (['manager', 'accountant'] as $role) {
            $this->branchReader($role)->unsetRelation('managedBranches');
            $this->get(route('tenant.accounting.statements.trial-balance', ['branch_id' => 11]))
                ->assertOk()->assertViewHas('totalDebit', 200.0)
                ->assertViewHas('branches', fn ($branches) => $branches->pluck('id')->sort()->values()->all() === [10, 11]);
            $this->get(route('tenant.accounting.statements.trial-balance', ['branch_id' => 10]))
                ->assertOk()->assertViewHas('totalDebit', 100.0);
            $this->getJson(route('tenant.accounting.statements.trial-balance', ['branch_id' => 12]))->assertForbidden();
        }
        $this->actor();
        $this->get(route('tenant.accounting.statements.trial-balance', ['branch_id' => '']))
            ->assertOk()->assertViewHas('totalDebit', 700.0);
    }

    public function test_expense_view_permission_does_not_allow_creating_editing_or_deleting(): void
    {
        $this->setupChartAndYear();
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('title')->nullable();
            $table->string('category')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        $expense = \App\Models\Expense::create([
            'business_id' => 1, 'branch_id' => 10, 'title' => 'Rent', 'category' => 'Rent',
            'amount' => 100, 'expense_date' => '2026-10-01', 'created_by' => 1,
        ]);
        $this->actor(role: 'accountant', permissions: ['view_expenses']);
        $this->get(route('tenant.expenses.index'))->assertOk()->assertSee('Rent')
            ->assertDontSee('id="selectAllExpenses"', false)
            ->assertDontSee(route('tenant.expenses.create'))->assertDontSee(route('tenant.expenses.edit', $expense));
        $this->getJson(route('tenant.expenses.create'))->assertForbidden();
        $this->postJson(route('tenant.expenses.store'), [])->assertForbidden();
        $this->getJson(route('tenant.expenses.edit', $expense))->assertForbidden();
        $this->putJson(route('tenant.expenses.update', $expense), [])->assertForbidden();
        $this->deleteJson(route('tenant.expenses.destroy', $expense))->assertForbidden();
        $this->deleteJson(route('tenant.expenses.bulk-delete'), ['expense_ids' => [$expense->id]])->assertForbidden();
        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'amount' => 100]);
        $this->actor(role: 'accountant', permissions: ['create_expenses']);
        $this->get(route('tenant.expenses.create'))->assertOk();
        $this->postJson(route('tenant.expenses.store'), [])->assertUnprocessable();
        $this->deleteJson(route('tenant.expenses.destroy', $expense))->assertForbidden();
    }

    public function test_staff_can_record_a_loan_with_only_liability_permission(): void
    {
        $this->setupChartAndYear();
        $this->actor(role: 'accountant', permissions: ['manage_liabilities']);
        $this->get(route('tenant.accounting.liabilities.create'))->assertOk();
        $this->post(route('tenant.accounting.liabilities.store'), [
            'lender' => 'Example Bank', 'amount' => 1000000, 'entry_date' => '2026-10-28',
            'branch_id' => 10, 'liability_account_id' => $this->accountId('2210'),
            'receiving_account_id' => $this->accountId('1121'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('tenant.accounting.liabilities.index'));
        $this->assertSame(1, AccountingJournalEntry::count());
        $this->getJson(route('tenant.accounting.journals.index'))->assertForbidden();
        $this->postJson(route('tenant.accounting.journals.store'), [])->assertForbidden();
    }

    public function test_opening_balances_mappings_and_reports_have_independent_staff_access(): void
    {
        $this->setupChartAndYear();
        foreach ([
            'view_opening_balances' => 'opening-balances.index',
            'view_account_mappings' => 'mappings.index',
            'view_general_ledger' => 'ledger.index',
            'view_financial_statements' => 'statements.index',
        ] as $permission => $route) {
            $this->actor(role: 'accountant', permissions: [$permission]);
            $this->get(route('tenant.accounting.'.$route))->assertOk();
            $this->postJson(route('tenant.accounting.opening-balances.store'), [])->assertForbidden();
            $this->postJson(route('tenant.accounting.mappings.update'), [])->assertForbidden();
            $this->getJson(route('tenant.accounting.journals.index'))->assertForbidden();
        }
        $this->actor(role: 'accountant', permissions: ['manage_opening_balances']);
        $this->post(route('tenant.accounting.opening-balances.store'), [
            'entry_date' => '2026-10-01', 'branch_id' => 10,
            'balances' => [$this->accountId('1110') => 1000],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    private function journalZipContents($response, int $expectedPdfs): array
    {
        $response->assertOk()->assertDownload('journal-entries-'.now()->format('Y-m-d').'.zip')
            ->assertHeader('Content-Type', 'application/zip');
        $this->assertTrue($response->baseResponse->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->baseResponse->headers->hasCacheControlDirective('no-store'));
        $this->assertFalse($response->baseResponse->headers->hasCacheControlDirective('public'));
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $this->assertSame($expectedPdfs + 1, $zip->numFiles);
        $this->assertStringContainsString((string) $expectedPdfs, $zip->getFromName('README.txt'));
        $pdfNames = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === 'README.txt') continue;
            $this->assertMatchesRegularExpression('/^journals\/[A-Za-z0-9_-]+\.pdf$/', $name);
            $this->assertStringStartsWith('%PDF-', $zip->getFromIndex($i));
            $pdfNames[] = $name;
        }
        $zip->close();
        ob_start();
        try {
            $response->baseResponse->sendContent();
        } finally {
            ob_end_clean();
        }
        $this->assertFileDoesNotExist($path);

        return $pdfNames;
    }

    public function test_journal_zip_respects_branch_filters_and_generates_safe_pdf_filenames(): void
    {
        $entries = $this->branchPrivacyFixture();
        $entries[10]->update(['entry_number' => '../UNSAFE/NAME']);
        $this->journalZipContents($this->get(route('tenant.accounting.journals.export-zip')), 3);
        $this->actor(role: 'accountant', permissions: ['view_journal_entries']);
        $names = $this->journalZipContents($this->get(route('tenant.accounting.journals.export-zip', ['page' => 2])), 1);
        $this->assertStringEndsWith('-'.$entries[10]->id.'.pdf', $names[0]);
        $this->getJson(route('tenant.accounting.journals.export-zip', ['branch_id' => 11]))->assertForbidden();
        $this->journalZipContents($this->get(route('tenant.accounting.journals.export-zip', ['q' => 'NO-MATCH'])), 0);
        $this->get(route('tenant.accounting.journals.index'))->assertOk()->assertSee(route('tenant.accounting.journals.export-zip'), false);
        $this->actor();
        $names = $this->journalZipContents($this->get(route('tenant.accounting.journals.export-zip', [
            'branch_id' => 11, 'q' => 'PRIVATE-ENTRY-11', 'status' => 'posted', 'entry_type' => 'manual',
            'period_id' => $entries[11]->period_id,
        ])), 1);
        $this->assertStringEndsWith('-'.$entries[11]->id.'.pdf', $names[0]);
        $this->assertSame(3, AccountingJournalEntry::count());
    }

    public function test_journal_zip_requires_read_permission_and_enterprise_access(): void
    {
        $this->setupChartAndYear();
        $this->actor(role: 'accountant');
        $this->getJson(route('tenant.accounting.journals.export-zip'))->assertForbidden();
        $this->actor(plan: 'Professional');
        $this->getJson(route('tenant.accounting.journals.export-zip'))->assertForbidden();
    }

    public function test_journal_exports_include_all_filtered_entries_and_preserve_excel_text(): void
    {
        $year = $this->setupChartAndYear();
        $period = $year->periods()->first();
        for ($i = 1; $i <= 17; $i++) {
            AccountingJournalEntry::forceCreate([
                'business_id' => 1, 'branch_id' => 10, 'period_id' => $period->id, 'fiscal_year_id' => $year->id,
                'entry_number' => 'JE-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'entry_date' => '2026-01-15', 'entry_type' => 'manual', 'status' => 'posted',
                'description' => $i === 17 ? '=1+1' : 'Journal '.$i,
                'reference' => $i === 17 ? '000123' : '',
                'total_debit' => 125.50, 'total_credit' => 125.50, 'created_by' => 1,
            ]);
        }
        $otherActor = $this->actor(businessId: 2);
        $otherYear = app(AccountingCalendarService::class)->create($otherActor, [
            'name' => 'Other FY', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        AccountingJournalEntry::forceCreate([
            'business_id' => 2, 'branch_id' => 20, 'entry_number' => 'PRIVATE-OTHER-BUSINESS',
            'fiscal_year_id' => $otherYear->id, 'period_id' => $otherYear->periods()->first()->id,
            'entry_date' => '2026-01-15', 'entry_type' => 'manual', 'status' => 'posted',
            'description' => 'Private journal', 'total_debit' => 999, 'total_credit' => 999, 'created_by' => 2,
        ]);
        $this->actor(role: 'seller', permissions: ['view_journal_entries']);
        $response = $this->get(route('tenant.accounting.journals.export-excel', ['page' => 2]));
        $response->assertOk()->assertDownload('journal-entries-'.now()->format('Y-m-d').'.xlsx');
        \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder(new \PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder());
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->baseResponse->getFile()->getPathname());
        $sheet = $book->getActiveSheet();
        $this->assertSame(18, $sheet->getHighestRow());
        $this->assertSame('JE-0017', $sheet->getCell('B2')->getValue());
        $this->assertSame('000123', $sheet->getCell('F2')->getValue());
        $this->assertSame('=1+1', $sheet->getCell('G2')->getValue());
        $this->assertSame('s', $sheet->getCell('G2')->getDataType());
        $this->assertSame('n', $sheet->getCell('I2')->getDataType());
        $this->assertSame(125.5, (float) $sheet->getCell('I2')->getValue());
        $this->journalZipContents($this->get(route('tenant.accounting.journals.export-zip', ['page' => 2])), 17);
        $response = $this->get(route('tenant.accounting.journals.export-excel', [
            'q' => 'JE-0003', 'status' => 'posted', 'entry_type' => 'manual',
            'branch_id' => 10, 'period_id' => $period->id,
        ]));
        $response->assertOk();
        \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder(new \PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder());
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame(2, $sheet->getHighestRow());
        $this->assertSame('JE-0003', $sheet->getCell('B2')->getValue());
        $this->get(route('tenant.accounting.journals.export-excel', ['branch_id' => 20]))->assertRedirect();
        $response = $this->get(route('tenant.accounting.journals.export-pdf', ['q' => 'JE-0003']));
        $response->assertOk()->assertDownload('journal-entries-'.now()->format('Y-m-d').'.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->get(route('tenant.accounting.journals.export-pdf', ['q' => 'no matches']))->assertOk();
        $this->actor(plan: 'Professional');
        $this->getJson(route('tenant.accounting.journals.export-pdf'))->assertForbidden();
        $this->getJson(route('tenant.accounting.journals.export-excel'))->assertForbidden();
    }

    public function test_expense_account_codes_post_and_adjust_without_duplicates(): void
    {
        $this->setupChartAndYear();
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('title')->nullable();
            $table->string('category')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_10_28_160000_add_accounting_fields_to_expenses_table.php'))->up();
        $this->get(route('tenant.expenses.create'))->assertOk()->assertSee('name="accounting_account_id"', false);
        $data = [
            'title' => 'Rent', 'amount' => 1250, 'expense_date' => '2026-10-15',
            'accounting_account_id' => $this->accountId('5210'),
            'payment_account_id' => $this->accountId('1121'),
        ];
        $this->withSession(['branch_id' => 10])->post(route('tenant.expenses.store'), $data)
            ->assertSessionHasNoErrors()->assertRedirect(route('tenant.expenses.index'));
        $expense = \App\Models\Expense::sole();
        $this->get(route('tenant.expenses.edit', $expense))->assertOk()->assertSee('5210');
        $this->assertEquals($this->accountId('5210'), $expense->accounting_account_id);
        $reports = app(AccountingReportService::class);
        $filters = ['from_date' => '2026-10-01', 'to_date' => '2026-10-31'];
        $report = $reports->financialStatements(1, $filters);
        $this->assertEquals(1250, $report['operatingExpenseRows']->firstWhere('account.id', $this->accountId('5210'))->amount);
        app(AccountingJournalService::class)->syncBranchOperations(auth()->user(), []);
        $this->assertEquals(1250, $reports->financialStatements(1, $filters)['totalOperatingExpenses']);
        $data['amount'] = 700;
        $data['branch_id'] = 10;
        $data['accounting_account_id'] = $this->accountId('5280');
        $this->put(route('tenant.expenses.update', $expense), $data)->assertSessionHasNoErrors()->assertRedirect();
        $report = $reports->financialStatements(1, $filters);
        $this->assertEquals(700, $report['totalOperatingExpenses']);
        $this->assertNull($report['operatingExpenseRows']->firstWhere('account.id', $this->accountId('5210')));
        $this->delete(route('tenant.expenses.destroy', $expense))->assertRedirect();
        $this->assertEquals(0, $reports->financialStatements(1, $filters)['totalOperatingExpenses']);
    }

    public function test_expense_accounts_must_be_active_posting_accounts_of_the_same_business(): void
    {
        $this->setupChartAndYear();
        $service = app(\App\Services\Tenant\Accounting\ExpenseAccountingService::class);
        app(ChartOfAccountsService::class)->initialize(2);
        $foreign = AccountingAccount::where('business_id', 2)->where('code', '5210')->value('id');
        foreach ([$foreign, $this->accountId('5200'), $this->accountId('1110')] as $invalid) {
            $validator = \Illuminate\Support\Facades\Validator::make([
                'accounting_account_id' => $invalid, 'payment_account_id' => $this->accountId('1110'),
            ], $service->rules(auth()->user()));
            $this->assertTrue($validator->fails());
        }
        $this->actor(plan: 'Professional');
        $this->assertFalse($service->formData(auth()->user())['expenseAccounting']);
    }

    public function test_statements_hide_zero_balance_accounts_by_default_and_can_show_them_without_changing_totals(): void
    {
        $this->actor();
        app(ChartOfAccountsService::class)->initialize(1);
        $reports = app(AccountingReportService::class);
        $all = $reports->financialStatements(1, ['to_date' => '2026-10-28', 'include_zero_balances' => '1']);
        $payable = $all['liabilityRows']->first(fn ($row) => $row->account->code === '2110');
        $this->assertNotNull($payable);
        $this->assertSame(0.0, $payable->amount);
        $this->assertTrue($all['includeZeroBalances']);
        $compact = $reports->financialStatements(1, ['to_date' => '2026-10-28']);
        foreach (['incomeRows', 'cogsRows', 'operatingExpenseRows', 'assetRows', 'liabilityRows', 'equityRows'] as $key) {
            $this->assertTrue($compact[$key]->isEmpty());
        }
        $this->assertFalse($compact['includeZeroBalances']);
        foreach (['totalAssets', 'totalLiabilities', 'totalEquity', 'totalIncome', 'netProfit'] as $key) {
            $this->assertSame($compact[$key], $all[$key]);
        }
        $this->get(route('tenant.accounting.statements.index'))
            ->assertOk()->assertDontSee('Accounts Payable')->assertDontSee('2110');
        $this->get(route('tenant.accounting.statements.pdf', ['print' => '0']))
            ->assertOk()->assertDontSee('Accounts Payable')->assertDontSee('2110');
        $this->get(route('tenant.accounting.statements.index', ['include_zero_balances' => '1']))
            ->assertOk()->assertSee('Accounts Payable')->assertSee('statement-liability')->assertSee('2110');
        AccountingAccount::where('business_id', 1)->where('code', '2110')->update(['is_active' => false]);
        $this->assertNull($reports->financialStatements(1, ['include_zero_balances' => '1'])['liabilityRows']->first(fn ($row) => $row->account->code === '2110'));
    }

    public function test_double_entry_journal_posts_reverses_and_updates_ledger_trial_balance_and_balance_sheet(): void
    {
        $this->setupChartAndYear();

        $response = $this->post(route('tenant.accounting.journals.store'), [
            'entry_date' => '2026-10-15',
            'entry_type' => 'opening_balance',
            'branch_id' => 10,
            'reference' => 'CAP-001',
            'description' => 'Owner capital injection',
            'lines' => [
                ['account_id' => $this->accountId('1121'), 'description' => 'Bank deposit', 'debit' => 5000000, 'credit' => 0],
                ['account_id' => $this->accountId('3100'), 'description' => 'Owner capital', 'debit' => 0, 'credit' => 5000000],
            ],
        ]);

        $entry = AccountingJournalEntry::sole();
        $response->assertRedirect(route('tenant.accounting.journals.show', $entry));
        $this->assertSame('JE-0001', $entry->entry_number);
        $this->assertEquals(5000000.0, (float) $entry->total_debit);
        $this->assertEquals(5000000.0, (float) $entry->total_credit);

        $this->get(route('tenant.accounting.ledger.index', ['account_id' => $this->accountId('1121')]))
            ->assertOk()
            ->assertSee('5,000,000.00');

        $this->get(route('tenant.accounting.statements.trial-balance', ['as_of_date' => '2026-10-31']))
            ->assertOk()
            ->assertSee('5,000,000.00')
            ->assertSee(__('accounting.in_balance'));

        $this->get(route('tenant.accounting.statements.index', ['from_date' => '2026-01-01', 'to_date' => '2026-10-31']))
            ->assertOk()
            ->assertSee('5,000,000.00');

        // Reverse entry
        $this->post(route('tenant.accounting.journals.reverse', $entry), [
            'reversal_date' => '2026-10-20',
            'reason' => 'Correcting initial capital voucher',
        ])->assertRedirect();

        $this->assertSame('reversed', $entry->fresh()->status);
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_bank_statement_only_shows_registered_bank_accounts_and_preserves_balances(): void
    {
        $this->setupChartAndYear();
        (require database_path('migrations/2026_10_27_160000_create_cash_bank_accounts_table.php'))->up();
        DB::table('cash_bank_accounts')->insert([
            ['business_id' => 1, 'account_id' => $this->accountId('1121'), 'name' => 'Main Bank', 'type' => 'bank', 'created_by' => 1, 'updated_by' => 1],
            ['business_id' => 1, 'account_id' => $this->accountId('1110'), 'name' => 'Cash', 'type' => 'cash', 'created_by' => 1, 'updated_by' => 1],
            ['business_id' => 2, 'account_id' => $this->accountId('3100'), 'name' => 'Other Bank', 'type' => 'bank', 'created_by' => 2, 'updated_by' => 2],
        ]);
        foreach (['2026-09-30' => 1000, '2026-10-15' => 500] as $date => $amount) {
            app(AccountingJournalService::class)->create(auth()->user(), [
                'entry_date' => $date, 'entry_type' => 'opening_balance', 'branch_id' => 10,
                'description' => 'Bank funding',
                'lines' => [
                    ['account_id' => $this->accountId('1121'), 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $this->accountId('3100'), 'debit' => 0, 'credit' => $amount],
                ],
            ]);
        }
        $url = route('tenant.accounting.ledger.bank-statement', ['from_date' => '2026-10-01', 'to_date' => '2026-10-31']);
        $this->get($url)->assertOk()->assertSee(__('accounting.bank_statement'))
            ->assertViewHas('accounts', fn ($accounts) => $accounts->pluck('id')->all() === [$this->accountId('1121')])
            ->assertViewHas('openingBalance', 1000.0)
            ->assertViewHas('closingBalance', 1500.0);
        $this->get($url.'&account_id='.$this->accountId('3100'))
            ->assertOk()->assertViewHas('selectedAccount', null)->assertViewHas('rows', fn ($rows) => $rows->isEmpty());
        $this->get($url.'&export=1')->assertOk()->assertDownload();
        $this->actor('accountant', 'Enterprise', ['view_reports']);
        $this->getJson($url)->assertForbidden();
        $this->actor('business_owner', 'Professional');
        $this->getJson($url)->assertForbidden();
    }

    public function test_unbalanced_or_group_account_or_closed_period_entries_are_rejected(): void
    {
        $year = $this->setupChartAndYear();

        // Unbalanced
        $this->postJson(route('tenant.accounting.journals.store'), [
            'entry_date' => '2026-10-15',
            'entry_type' => 'manual',
            'description' => 'Unbalanced test',
            'lines' => [
                ['account_id' => $this->accountId('1110'), 'debit' => 1000, 'credit' => 0],
                ['account_id' => $this->accountId('3100'), 'debit' => 0, 'credit' => 900],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('lines');

        // Group account
        $this->postJson(route('tenant.accounting.journals.store'), [
            'entry_date' => '2026-10-15',
            'entry_type' => 'manual',
            'description' => 'Group account test',
            'lines' => [
                ['account_id' => $this->accountId('1000'), 'debit' => 1000, 'credit' => 0],
                ['account_id' => $this->accountId('3100'), 'debit' => 0, 'credit' => 1000],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('lines.0.account_id');

        // Close October 2026 period and attempt posting
        $october = $year->periods()->where('period_number', 10)->firstOrFail();
        app(AccountingCalendarService::class)->transition(auth()->user(), $year->id, $october->id, 'closed', ['reason' => 'Month end']);

        $this->postJson(route('tenant.accounting.journals.store'), [
            'entry_date' => '2026-10-15',
            'entry_type' => 'manual',
            'description' => 'Closed period test',
            'lines' => [
                ['account_id' => $this->accountId('1110'), 'debit' => 1000, 'credit' => 0],
                ['account_id' => $this->accountId('3100'), 'debit' => 0, 'credit' => 1000],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('entry_date');
    }

    public function test_opt_in_branch_operations_sync_is_idempotent_and_non_intrusive(): void
    {
        $year = $this->setupChartAndYear();
        $october = $year->periods()->where('period_number', 10)->firstOrFail();

        DB::table('sales')->insert([
            'id' => 1, 'business_id' => 1, 'branch_id' => 10, 'sale_date' => '2026-10-10',
            'sale_status' => 'completed', 'payment_status' => 'paid',
            'total' => 250000, 'paid_amount' => 200000, 'due_amount' => 50000,
        ]);
        DB::table('sale_items')->insert(['id' => 1, 'sale_id' => 1, 'total_cost' => 150000]);
        DB::table('purchases')->insert([
            'id' => 1, 'business_id' => 1, 'branch_id' => 10, 'purchase_date' => '2026-10-05',
            'store_status' => 'active', 'total' => 400000, 'paid_amount' => 400000, 'due_amount' => 0,
        ]);
        DB::table('expenses')->insert([
            'id' => 1, 'business_id' => 1, 'branch_id' => 10, 'expense_date' => '2026-10-12', 'amount' => 30000,
        ]);

        $this->post(route('tenant.accounting.journals.sync-operations'), [
            'period_id' => $october->id,
            'branch_id' => 10,
        ])->assertRedirect(route('tenant.accounting.journals.index'));

        $this->assertSame(3, AccountingJournalEntry::count());

        // Re-running sync for the same period & branch replaces/updates without duplicating
        $this->post(route('tenant.accounting.journals.sync-operations'), [
            'period_id' => $october->id,
            'branch_id' => 10,
        ])->assertRedirect(route('tenant.accounting.journals.index'));

        $this->assertSame(3, AccountingJournalEntry::count());

        // Non-Enterprise plans cannot access journals, ledger, or statements
        $this->actor(plan: 'Professional');
        $this->getJson(route('tenant.accounting.journals.index'))->assertForbidden();
        $this->getJson(route('tenant.accounting.ledger.index'))->assertForbidden();
        $this->getJson(route('tenant.accounting.statements.index'))->assertForbidden();
        $this->getJson(route('tenant.accounting.statements.trial-balance'))->assertForbidden();
    }

    public function test_opening_balances_defaults_to_first_branch_and_loads_its_saved_amounts(): void
    {
        $this->setupChartAndYear();
        DB::table('branches')->insert(['id' => 11, 'business_id' => 1, 'name' => 'Second']);
        $cashId = $this->accountId('1110');
        $service = app(\App\Services\Tenant\Accounting\OpeningBalanceService::class);
        foreach ([10 => 1234, 11 => 5678] as $branchId => $amount) {
            $service->saveOpeningBalances(auth()->user(), [
                'branch_id' => $branchId, 'entry_date' => '2026-01-01',
                'balances' => [$cashId => $amount],
            ]);
        }

        $this->get(route('tenant.accounting.opening-balances.index'))->assertOk()
            ->assertViewHas('selectedBranchId', 10)
            ->assertViewHas('existingAmounts', fn ($amounts) => $amounts[$cashId]['amount'] === 1234.0);
        $this->get(route('tenant.accounting.opening-balances.index', ['branch_id' => 11]))->assertOk()
            ->assertViewHas('selectedBranchId', 11)
            ->assertViewHas('existingAmounts', fn ($amounts) => $amounts[$cashId]['amount'] === 5678.0);
        $this->get(route('tenant.accounting.opening-balances.index', ['scope' => 'company']))->assertOk()
            ->assertViewHas('selectedBranchId', null)->assertViewHas('existingEntry', null);
        $this->getJson(route('tenant.accounting.opening-balances.index', ['branch_id' => 20]))
            ->assertForbidden();
    }

    public function test_opening_balances_wizard_auto_creates_year_and_balances_to_owner_capital(): void
    {
        $this->actor();
        app(ChartOfAccountsService::class)->initialize(1);

        $cashId = $this->accountId('1110');
        $invId = $this->accountId('1150');
        $apId = $this->accountId('2110');
        $capitalId = $this->accountId('3100');

        // Post opening balances on a fresh business with no fiscal years yet
        $this->post(route('tenant.accounting.opening-balances.store'), [
            'entry_date' => '2026-01-01',
            'balances' => [
                $cashId => 1000000, // 1,000,000 Asset (Dr)
                $invId => 2500000,  // 2,500,000 Asset (Dr)
                $apId => 500000,    // 500,000 Liability (Cr)
            ],
        ])->assertRedirect(route('tenant.accounting.opening-balances.index', ['scope' => 'company']));

        $entry = AccountingJournalEntry::where('entry_type', 'opening_balance')->firstOrFail();
        $this->assertEquals(3500000.0, (float) $entry->total_debit);
        $this->assertEquals(3500000.0, (float) $entry->total_credit);

        // Verify Owner Capital (3100) was automatically credited with 3,000,000 (3.5M Assets - 0.5M Liabilities)
        $capitalLine = $entry->lines()->where('account_id', $capitalId)->firstOrFail();
        $this->assertEquals(3000000.0, (float) $capitalLine->credit);

        $tb = app(AccountingReportService::class)->trialBalance(1, ['as_of' => '2026-12-31']);
        $this->assertTrue($tb['isBalanced']);
        $this->assertSame(3500000.0, $tb['totalDebit']);
        $this->assertSame(3500000.0, $tb['totalCredit']);
    }
}
