<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ExpenseController;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Expense;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\StockFlowKP\StockExpenseService;
use App\Services\StockFlowKP\StockService;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Accounting\ExpenseAccountingService;
use App\Services\Tenant\Accounting\PrepaidExpenseService;
use App\Support\PayrollMoney;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\StockLifecycleTestCase;

class PrepaidExpenseTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-13 12:00:00'));
        DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Owner']);
        foreach (['2026_10_27_100000_create_accounting_accounts_table.php',
            '2026_10_27_110000_create_accounting_calendar_tables.php',
            '2026_10_27_120000_create_accounting_journals_tables.php',
            '2026_10_27_140000_create_accounting_account_mappings_table.php',
            '2026_10_28_160000_add_accounting_fields_to_expenses_table.php',
            '2026_11_13_100000_add_stock_usage_to_expenses_table.php',
            '2026_11_18_085500_add_reversal_fields_to_expenses_table.php',
            '2026_11_24_110000_add_prepaid_expenses.php',
            '2026_11_24_120000_add_deferred_expense_payments.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        $this->plan('Professional');
        app(StockService::class)->setOpeningStock($this->wire, 10, 1000);
        app(StockService::class)->addStock($this->wire, 10, 2000);
        $this->plan('Enterprise');
        app(ChartOfAccountsService::class)->initialize(1);
    }

    private function plan(string $name): void
    {
        auth()->user()->business->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => $name])));
    }

    private function input(array $changes = []): array
    {
        return array_replace([
            'expense_type' => 'payment', 'branch_id' => 1, 'is_prepaid' => 1,
            'title' => 'Internet subscription', 'category' => 'Internet',
            'expense_date' => '2026-11-13', 'amount' => '600000.00',
            'service_starts_on' => '2027-01-01', 'service_ends_on' => '2027-06-30',
            'accounting_account_id' => AccountingAccount::where('code', '5280')->value('id'),
            'payment_account_id' => AccountingAccount::where('code', '1110')->value('id'),
        ], $changes);
    }

    private function createExpense(array $changes = []): Expense
    {
        (new ExpenseController)->store(Request::create('/', 'POST', $this->input($changes)));

        return Expense::latest('id')->firstOrFail();
    }

    private function balance(string $code): float
    {
        return (float) DB::table('accounting_journal_lines')
            ->where('account_id', AccountingAccount::where('code', $code)->value('id'))
            ->selectRaw('COALESCE(SUM(debit - credit), 0) as net')->value('net');
    }

    public function test_payment_is_an_asset_and_six_full_months_share_the_cost_equally(): void
    {
        (require database_path('migrations/2026_11_24_110000_add_prepaid_expenses.php'))->up();
        $expense = $this->createExpense();
        $this->assertTrue($expense->is_prepaid);
        $this->assertCount(6, $expense->prepaidAllocations);
        $this->assertSame(['100000.00'], $expense->prepaidAllocations->pluck('amount')->unique()->values()->all());
        $this->assertEquals(600000, $this->balance('1160'));
        $this->assertEquals(-600000, $this->balance('1110'));
        $this->assertEquals(0, $this->balance('5280'));
        $this->assertEquals(0, Expense::reportingCosts()->sum('amount'));
        $html = view('tenant.expenses.prepaid_schedule', compact('expense'))->render();
        $this->assertStringContainsString('600,000.00', $html);
        $this->assertStringContainsString('100,000.00', $html);
    }

    public function test_monthly_recognition_is_idempotent_and_operations_sync_never_debits_expense_twice(): void
    {
        $expense = $this->createExpense();
        $service = app(PrepaidExpenseService::class);
        $this->travelTo(Carbon::parse('2027-01-31 12:00:00'));
        $service->recognize(auth()->user(), $expense->id);
        $service->recognize(auth()->user(), $expense->id);
        $this->assertSame(1, $expense->prepaidAllocations()->whereNotNull('journal_entry_id')->count());
        $this->assertEquals(100000, $this->balance('5280'));
        $this->assertEquals(500000, $this->balance('1160'));
        $this->assertEquals(-600000, $this->balance('1110'));
        $this->assertEquals(100000, Expense::reportingCosts()->whereBetween('expense_date', ['2027-01-01', '2027-01-31'])->sum('amount'));
        $rows = Expense::reportingCosts()->with('branch')->get();
        $this->assertSame('Main', $rows->first()->branch->name);
        app(ExpenseAccountingService::class)->refresh(auth()->user(), $expense);
        $this->assertEquals(100000, $this->balance('5280'));
        $this->assertEquals(500000, $this->balance('1160'));
        $this->travelTo(Carbon::parse('2027-06-30 12:00:00'));
        $service->recognize(auth()->user(), $expense->id);
        $this->assertEquals(600000, $this->balance('5280'));
        $this->assertEquals(0, $this->balance('1160'));
        $this->assertEquals(-600000, $this->balance('1110'));
    }

    public function test_partial_month_schedule_preserves_cents_and_leap_day(): void
    {
        $service = app(PrepaidExpenseService::class);
        $rows = $service->schedule('100.01', '2028-01-16', '2028-03-15');
        $this->assertCount(3, $rows);
        $this->assertSame('2028-02-29', $rows[1]['recognition_date']);
        $this->assertSame('2028-03-15', $rows[2]['recognition_date']);
        $this->assertGreaterThan((float) $rows[0]['amount'], (float) $rows[1]['amount']);
        $this->assertSame('100.01', PayrollMoney::sum(array_column($rows, 'amount')));
        $this->assertSame('0.01', $service->schedule('0.01', '2028-02-29', '2028-02-29')[0]['amount']);
        $rows = $service->schedule('999999999.99', '2027-01-01', '2036-12-31');
        $this->assertSame('999999999.99', PayrollMoney::sum(array_column($rows, 'amount')));
    }

    public function test_non_enterprise_cannot_submit_prepaid_and_invalid_periods_are_rejected(): void
    {
        foreach ([['service_ends_on' => '2026-12-31'], ['service_starts_on' => '2026-11-12'],
            ['service_ends_on' => '2037-01-01'], ['expense_type' => 'stock', 'product_id' => $this->wire->id, 'quantity' => 1]] as $invalid) {
            try {
                $this->createExpense($invalid);
                $this->fail('Invalid prepaid expense accepted');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertSame(0, Expense::count());
        $this->plan('Professional');
        try {
            app(StockExpenseService::class)->save(auth()->user(), $this->input());
            $this->fail('Professional plan accepted a prepaid expense');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_prepaid_is_immutable_and_reversal_restores_cash_asset_and_recognized_cost(): void
    {
        $expense = $this->createExpense();
        foreach (['edit', 'delete'] as $action) {
            try {
                if ($action === 'edit') {
                    app(StockExpenseService::class)->save(auth()->user(), $this->input(), $expense);
                } else {
                    app(StockExpenseService::class)->delete(auth()->user(), $expense);
                }
                $this->fail('Prepaid expense was modified');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('expense', $exception->errors());
            }
        }
        $this->travelTo(Carbon::parse('2027-01-31 12:00:00'));
        app(PrepaidExpenseService::class)->recognize(auth()->user(), $expense->id);
        $access = \Mockery::mock(AccountingAccess::class)->makePartial();
        $access->shouldReceive('canReverseJournals')->andReturnTrue();
        app()->instance(AccountingAccess::class, $access);
        $reversed = app(ExpenseAccountingService::class)->reverse(auth()->user(), $expense, [
            'reason' => 'Cancelled and refunded', 'reversal_date' => '2027-01-31',
        ]);
        $this->assertNotNull($reversed->reversed_at);
        $this->assertEquals(0, $this->balance('1160'));
        $this->assertEquals(0, $this->balance('5280'));
        $this->assertEquals(0, $this->balance('1110'));
        $entries = AccountingJournalEntry::count();
        $this->travelTo(Carbon::parse('2027-06-30 12:00:00'));
        app(PrepaidExpenseService::class)->recognize(auth()->user(), $expense->id);
        $this->assertSame($entries, AccountingJournalEntry::count());
    }

    public function test_closed_period_blocks_recognition_without_losing_pending_allocation(): void
    {
        $expense = $this->createExpense();
        $period = app(AccountingJournalService::class)->resolveOrCreateOpenPeriodForDate(1, '2027-01-31', 1);
        $period->forceFill(['status' => 'closed'])->save();
        $this->travelTo(Carbon::parse('2027-01-31 12:00:00'));
        try {
            app(PrepaidExpenseService::class)->recognize(auth()->user(), $expense->id);
            $this->fail('Posted to closed period');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }
        $this->assertSame(0, $expense->prepaidAllocations()->whereNotNull('journal_entry_id')->count());
        $period->forceFill(['status' => 'open'])->save();
        app(PrepaidExpenseService::class)->recognize(auth()->user(), $expense->id);
        $this->assertEquals(100000, $this->balance('5280'));
    }

    public function test_other_business_cannot_recognize_and_preview_uses_the_saved_allocator(): void
    {
        $expense = $this->createExpense();
        $request = Request::create('/', 'GET', $this->input());
        $request->setUserResolver(fn () => auth()->user());
        $preview = (new ExpenseController)->prepaidPreview($request)->getData(true);
        $this->assertSame('100000.00', $preview[0]['amount']);
        $actor = clone auth()->user();
        $actor->business_id = 2;
        $this->expectException(ModelNotFoundException::class);
        app(PrepaidExpenseService::class)->recognize($actor, $expense->id);
    }

    public function test_scheduled_command_posts_due_costs_once_and_mobile_cannot_delete_prepaid(): void
    {
        $expense = $this->createExpense();
        Schema::table('users', fn ($table) => $table->string('role')->default('business_owner'));
        $access = \Mockery::mock(AccountingAccess::class)->makePartial();
        $access->shouldReceive('availableTo')->andReturnTrue();
        app()->instance(AccountingAccess::class, $access);
        $this->travelTo(Carbon::parse('2027-01-31 12:00:00'));
        $this->artisan('expenses:recognize-prepaid')->assertSuccessful();
        $this->artisan('expenses:recognize-prepaid')->assertSuccessful();
        $this->assertEquals(100000, $this->balance('5280'));
        $response = (new \App\Http\Controllers\Api\ExpenseController)->destroy($expense);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertNotNull($expense->fresh());
    }

    public function test_prepaid_form_is_enterprise_only(): void
    {
        view()->share('errors', new ViewErrorBag);
        $html = view('tenant.expenses.prepaid_fields', ['expenseAccounting' => true])->render();
        $this->assertStringContainsString('name="is_prepaid"', $html);
        $this->assertStringContainsString('name="service_starts_on"', $html);
        $this->assertStringNotContainsString('name="is_prepaid"', view('tenant.expenses.prepaid_fields', ['expenseAccounting' => false])->render());
    }
}
