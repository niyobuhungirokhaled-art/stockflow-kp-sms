<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ExpenseController;
use App\Models\{AccountingAccount, AccountingJournalEntry, Expense, Plan, ProductStock, PurchaseItem, StockMovement, Subscription};
use App\Services\StockFlowKP\StockService;
use App\Services\Tenant\Accounting\{AccountingJournalService, ChartOfAccountsService, OpeningBalanceService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\StockLifecycleTestCase;

class DeferredExpenseTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-13 12:00:00'));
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
            'expense_type' => 'payment', 'branch_id' => 1, 'title' => 'Office supplies',
            'expense_date' => '2026-11-13', 'amount' => '1000.00', 'pay_later' => 1,
            'due_date' => '2026-11-20', 'payee' => 'Supplier',
            'accounting_account_id' => AccountingAccount::where('code', '5280')->value('id'),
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

    private function pay(Expense $expense, string $amount, ?string $token = null): \App\Models\ExpensePayment
    {
        return app(\App\Services\Tenant\Accounting\DeferredExpenseService::class)->pay(auth()->user(), $expense, [
            'amount' => $amount, 'payment_date' => '2026-11-13',
            'payment_account_id' => AccountingAccount::where('code', '1110')->value('id'),
            'payment_token' => $token ?? (string) \Illuminate\Support\Str::uuid(),
        ]);
    }

    public function test_expense_accrues_without_cash_and_installments_settle_only_the_debt(): void
    {
        $cash = $this->balance('1110');
        $expense = $this->createExpense();
        $this->assertTrue($expense->pay_later);
        $this->assertSame('pending', $expense->payment_status);
        $this->assertSame('1000.00', $expense->balance);
        $this->assertEquals(1000, $this->balance('5280'));
        $this->assertEquals(-1000, $this->balance('2110'));
        $this->assertEquals($cash, $this->balance('1110'));
        $token = (string) \Illuminate\Support\Str::uuid();
        $first = $this->pay($expense, '400.00', $token);
        $this->assertSame($first->id, $this->pay($expense, '400.00', $token)->id);
        $expense->refresh();
        $this->assertSame('partially_paid', $expense->payment_status);
        $this->assertSame('600.00', $expense->balance);
        $this->assertEquals(-600, $this->balance('2110'));
        $this->assertEquals($cash - 400, $this->balance('1110'));
        $this->pay($expense, '600.00');
        $expense->refresh();
        $this->assertSame('paid', $expense->payment_status);
        $this->assertSame('0.00', $expense->balance);
        $this->assertCount(2, $expense->payments);
        $this->assertEquals(0, $this->balance('2110'));
        $this->assertEquals(1000, $this->balance('5280'));
        $this->assertEquals(1000, Expense::reportingCosts()->sum('amount'));
        // Rebuilding operation summaries must not book the cost or cash twice.
        app(\App\Services\Tenant\Accounting\ExpenseAccountingService::class)->refresh(auth()->user(), $expense);
        $this->assertEquals($cash - 1000, $this->balance('1110'));
        $this->assertEquals(0, $this->balance('2110'));
    }

    public function test_overpayments_are_rejected_without_extra_payments(): void
    {
        $expense = $this->createExpense();
        $this->pay($expense, '400.00');
        try {
            $this->pay($expense, '600.01');
            $this->fail('Overpayment accepted');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }
        $this->assertSame('400.00', $expense->fresh()->paid_amount);
        $this->assertCount(1, $expense->payments);
    }

    public function test_only_enterprise_can_create_or_pay_deferred_expenses(): void
    {
        $expense = $this->createExpense();
        $this->plan('Professional');
        try {
            $this->createExpense();
            $this->fail('Professional created deferred expense');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('pay_later', $exception->errors());
        }
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->pay($expense, '100.00');
    }

    public function test_paid_expenses_cannot_be_edited_deleted_or_reversed(): void
    {
        $expense = $this->createExpense();
        $this->pay($expense, '100.00');
        foreach (['edit', 'delete', 'reverse'] as $action) {
            try {
                if ($action === 'edit') {
                    app(\App\Services\StockFlowKP\StockExpenseService::class)->save(auth()->user(), $this->input(), $expense);
                } elseif ($action === 'delete') {
                    app(\App\Services\StockFlowKP\StockExpenseService::class)->delete(auth()->user(), $expense);
                } else {
                    app(\App\Services\Tenant\Accounting\ExpenseAccountingService::class)->reverse(auth()->user(), $expense, ['reason' => 'Error']);
                }
                $this->fail('Modified paid expense: '.$action);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('expense', $exception->errors());
            }
        }
    }

    public function test_due_reminders_and_status_filters_use_outstanding_balances(): void
    {
        $expense = $this->createExpense();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-21 12:00:00'));
        $this->assertTrue($expense->is_overdue);
        $data = (new ExpenseController)->index(Request::create('/', 'GET', ['payment_status' => 'overdue']))->getData();
        $this->assertEquals(1000, $data['reminders']['balance']);
        $this->assertEquals(1, $data['reminders']['overdue']);
        $this->assertCount(1, $data['expenses']);
        $this->pay($expense, '1000.00');
        $this->assertFalse($expense->fresh()->is_overdue);
        $data = (new ExpenseController)->index(Request::create('/', 'GET', ['payment_status' => 'overdue']))->getData();
        $this->assertCount(0, $data['expenses']);
    }

    public function test_payment_form_and_history_render_and_enterprise_controls_are_hidden_for_other_plans(): void
    {
        $expense = $this->createExpense();
        $this->pay($expense, '100.00');
        $data = (new ExpenseController)->index(Request::create('/'))->getData();
        $html = view('tenant.expenses.deferred_payment', $data + ['expense' => $expense->fresh(), 'canEditExpense' => true])->render();
        $this->assertStringContainsString('payment_token', $html);
        $this->assertStringContainsString('max="900.00"', $html);
        $history = view('tenant.expenses.details', ['expense' => $expense->fresh()])->render();
        $this->assertStringContainsString(__('deferred_expense.history'), $history);
        $this->assertStringContainsString('100.00', $history);
        $this->assertStringContainsString('expense-pay-later', view('tenant.expenses.deferred_fields', ['expenseAccounting' => true])->render());
        $this->assertStringNotContainsString('expense-pay-later', view('tenant.expenses.deferred_fields', ['expenseAccounting' => false])->render());
    }

    public function test_payment_cannot_cross_business_or_branch_boundaries(): void
    {
        $expense = $this->createExpense();
        $expense->forceFill(['business_id' => 2])->save();
        try {
            $this->pay($expense, '100.00');
            $this->fail('Cross-business payment accepted');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $exception) {
            $this->assertCount(0, $expense->payments);
        }
        $expense->forceFill(['business_id' => 1, 'branch_id' => 2])->save();
        auth()->user()->role = 'seller';
        auth()->user()->setRelation('permissions', collect([new \App\Models\Permission(['name' => 'edit_expenses'])]));
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->pay($expense, '100.00');
    }

    public function test_unpaid_reversal_clears_debt_and_reminders_without_touching_cash(): void
    {
        $cash = $this->balance('1110');
        $expense = $this->createExpense();
        app(\App\Services\Tenant\Accounting\ExpenseAccountingService::class)->reverse(auth()->user(), $expense, ['reason' => 'Duplicate bill']);
        $this->assertEquals(0, $this->balance('2110'));
        $this->assertEquals(0, $this->balance('5280'));
        $this->assertEquals($cash, $this->balance('1110'));
        $data = (new ExpenseController)->index(Request::create('/'))->getData();
        $this->assertEquals(0, $data['reminders']['balance']);
    }
}
