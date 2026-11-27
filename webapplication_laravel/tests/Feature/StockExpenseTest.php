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

class StockExpenseTest extends StockLifecycleTestCase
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
            'expense_type' => 'stock', 'branch_id' => 1, 'product_id' => $this->wire->id,
            'quantity' => 12, 'title' => 'Office supplies', 'expense_date' => '2026-11-13',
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

    public function test_custom_category_choice_is_saved_as_the_name_without_a_new_account(): void
    {
        $accounts = AccountingAccount::count();
        $expense = $this->createExpense(['category' => '__custom__', 'custom_category' => 'Generator fuel']);
        $this->assertSame('Generator fuel', $expense->category);
        $this->assertSame($accounts, AccountingAccount::count());
    }

    public function test_expense_index_loads_payment_account_and_details_distinguish_stock_and_missing_accounts(): void
    {
        $cash = AccountingAccount::where('code', '1110')->firstOrFail();
        $payment = $this->createExpense([
            'expense_type' => 'payment', 'product_id' => null, 'quantity' => null,
            'amount' => 500, 'payment_account_id' => $cash->id,
        ]);
        $stock = $this->createExpense();
        $data = (new ExpenseController)->index(Request::create('/tenant/expenses'))->getData();
        $listedPayment = $data['expenses']->firstWhere('id', $payment->id);
        $this->assertTrue($listedPayment->relationLoaded('paymentAccount'));
        $this->assertSame($cash->id, $listedPayment->paymentAccount->id);
        $html = view('tenant.expenses.details', ['expense' => $listedPayment])->render();
        $this->assertStringContainsString(e($cash->name), $html);
        $this->assertStringContainsString($cash->code, $html);
        $this->assertStringContainsString(__('expense_payment.stock'), view('tenant.expenses.details', ['expense' => $stock])->render());
        $listedPayment->setRelation('paymentAccount', null);
        $this->assertStringContainsString(__('expense_payment.not_recorded'), view('tenant.expenses.details', ['expense' => $listedPayment])->render());
    }

    public function test_account_contribution_groups_filtered_expenses_and_excludes_reversals(): void
    {
        $cash = AccountingAccount::where('code', '1110')->firstOrFail();
        $first = $this->createExpense(['expense_type' => 'payment', 'product_id' => null, 'quantity' => null,
            'amount' => 500, 'payment_account_id' => $cash->id, 'category' => 'Office']);
        $second = $this->createExpense(['expense_type' => 'payment', 'product_id' => null, 'quantity' => null,
            'amount' => 200, 'payment_account_id' => $cash->id, 'category' => 'Office']);
        $this->createExpense(['category' => 'Office']);
        $second->update(['reversed_at' => now()]);
        $data = (new ExpenseController)->index(Request::create('/tenant/expenses', 'GET', [
            'view' => 'account_summary', 'category' => 'Office', 'date_from' => '2026-11-13',
        ]))->getData();
        $payment = $data['accountSummary']->firstWhere('source_type', 'payment');
        $stock = $data['accountSummary']->firstWhere('source_type', 'stock');
        $this->assertSame($cash->id, $payment->paymentAccount->id);
        $this->assertEquals(500, $payment->total_amount);
        $this->assertEquals(1, $payment->expense_count);
        $this->assertEquals(14000, $stock->total_amount);
    }

    public function test_stock_expense_uses_fifo_cost_ignores_submitted_amount_and_never_reduces_cash(): void
    {
        $expense = $this->createExpense(['amount' => 1]);
        $this->assertSame('14000.00', $expense->amount);
        $this->assertNull($expense->payment_account_id);
        $this->assertEquals(8, ProductStock::sole()->quantity);
        $this->assertEquals(8, PurchaseItem::sum('remaining_qty'));
        $movement = StockMovement::findOrFail($expense->stock_movement_id);
        $this->assertSame('internal_use', $movement->type);
        $this->assertCount(2, $movement->allocations);
        $this->assertSame(14000.0, $this->balance('5280'));
        $this->assertSame(-14000.0, $this->balance('1150'));
        $this->assertSame(0.0, $this->balance('1110'));
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(14000.0, $this->balance('5280'));
        $this->assertSame(-14000.0, $this->balance('1150'));
        $this->assertSame(0.0, $this->balance('1110'));
    }

    public function test_edit_and_delete_restore_original_batches_and_accounting(): void
    {
        $expense = $this->createExpense();
        (new ExpenseController)->update(Request::create('/', 'PUT', $this->input(['quantity' => 5])), $expense);
        $expense->refresh();
        $this->assertSame('5000.00', $expense->amount);
        $this->assertEquals([5, 10], PurchaseItem::orderBy('id')->pluck('remaining_qty')->map(fn ($q) => (int) $q)->all());
        $this->assertEquals(15, ProductStock::sole()->quantity);
        $this->assertSame(5000.0, $this->balance('5280'));
        (new ExpenseController)->destroy($expense);
        $this->assertSame(0, Expense::count());
        $this->assertEquals(20, ProductStock::sole()->quantity);
        $this->assertEquals([10, 10], PurchaseItem::orderBy('id')->pluck('remaining_qty')->map(fn ($q) => (int) $q)->all());
        foreach (['5280', '1150', '1110'] as $code) {
            $this->assertSame(0.0, $this->balance($code));
        }
    }

    public function test_note_edit_keeps_original_cost_and_does_not_move_stock_again(): void
    {
        $expense = $this->createExpense();
        $count = StockMovement::count();
        (new ExpenseController)->update(Request::create('/', 'PUT', $this->input(['note' => 'Envelopes used'])), $expense);
        $this->assertSame($count, StockMovement::count());
        $this->assertSame('14000.00', $expense->fresh()->amount);
    }

    public function test_insufficient_stock_and_bad_product_or_quantity_do_not_leave_partial_records(): void
    {
        foreach ([['quantity' => 21], ['quantity' => '0.0001'], ['product_id' => 9999]] as $changes) {
            try {
                $this->createExpense($changes);
                $this->fail('Invalid stock expense accepted.');
            } catch (ValidationException $error) {
                $this->assertNotEmpty($error->errors());
            }
        }
        $this->assertSame(0, Expense::count());
        $this->assertEquals(20, ProductStock::sole()->quantity);
        $this->assertEquals(20, PurchaseItem::sum('remaining_qty'));
    }

    public function test_closed_period_rolls_back_stock_expense_and_batches(): void
    {
        app(AccountingJournalService::class)->resolveOrCreateOpenPeriodForDate(1, '2026-11-13', 1)
            ->forceFill(['status' => 'closed'])->save();
        try {
            $this->createExpense();
            $this->fail('Closed period accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('entry_date', $error->errors());
        }
        $this->assertSame(0, Expense::count());
        $this->assertEquals(20, ProductStock::sole()->quantity);
        $this->assertEquals(20, PurchaseItem::sum('remaining_qty'));
    }

    public function test_regular_payment_expense_still_credits_cash_without_moving_stock(): void
    {
        $expense = $this->createExpense(['expense_type' => 'payment', 'product_id' => null, 'quantity' => null,
            'amount' => 500, 'payment_account_id' => AccountingAccount::where('code', '1110')->value('id')]);
        $this->assertSame('500.00', $expense->amount);
        $this->assertSame(-500.0, $this->balance('1110'));
        $this->assertSame(500.0, $this->balance('5280'));
        $this->assertEquals(20, ProductStock::sole()->quantity);
    }

    public function test_stock_expense_works_without_enterprise_accounting(): void
    {
        $this->plan('Professional');
        $expense = $this->createExpense(['accounting_account_id' => null]);
        $this->assertSame('14000.00', $expense->amount);
        $this->assertEquals(8, ProductStock::sole()->quantity);
        $this->assertSame(0, AccountingJournalEntry::count());
    }
    public function test_cross_tenant_products_and_unassigned_branches_are_rejected(): void
    {
        DB::table('businesses')->insert(['id' => 2, 'name' => 'Other business']);
        $other = $this->wire->replicate();
        $other->business_id = 2;
        $other->sku = 'OTHER';
        $other->save();
        try {
            $this->createExpense(['product_id' => $other->id]);
            $this->fail('Cross tenant product accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('product_id', $error->errors());
        }
        DB::table('branches')->insert(['id' => 2, 'business_id' => 1, 'name' => 'Second']);
        auth()->user()->role = 'cashier';
        auth()->user()->setRelation('permissions', collect([new \App\Models\Permission(['name' => 'create_expenses'])]));
        try {
            $this->createExpense(['branch_id' => 2]);
            $this->fail('Unassigned branch accepted.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }
        $this->assertSame(0, Expense::count());
        $this->assertEquals(20, ProductStock::sole()->quantity);
    }

    public function test_failed_quantity_edit_preserves_existing_expense_and_consumed_batches(): void
    {
        $expense = $this->createExpense();
        $movements = StockMovement::count();
        try {
            (new ExpenseController)->update(Request::create('/', 'PUT', $this->input(['quantity' => 21])), $expense);
            $this->fail('Insufficient stock accepted on edit.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('stock', $error->errors());
        }
        $this->assertSame('14000.00', $expense->fresh()->amount);
        $this->assertEquals(8, ProductStock::sole()->quantity);
        $this->assertEquals(8, PurchaseItem::sum('remaining_qty'));
        $this->assertSame($movements, StockMovement::count());
    }

    public function test_switching_to_payment_restores_stock_and_switching_back_recalculates_cost(): void
    {
        $expense = $this->createExpense();
        (new ExpenseController)->update(Request::create('/', 'PUT', $this->input([
            'expense_type' => 'payment', 'product_id' => null, 'quantity' => null,
            'amount' => 500, 'payment_account_id' => AccountingAccount::where('code', '1110')->value('id'),
        ])), $expense);
        $expense->refresh();
        $this->assertNull($expense->stock_movement_id);
        $this->assertNull($expense->product_id);
        $this->assertEquals(20, ProductStock::sole()->quantity);
        $this->assertSame(-500.0, $this->balance('1110'));
        $this->assertSame(0.0, $this->balance('1150'));
        (new ExpenseController)->update(Request::create('/', 'PUT', $this->input()), $expense);
        $this->assertSame('14000.00', $expense->fresh()->amount);
        $this->assertEquals(8, ProductStock::sole()->quantity);
        $this->assertSame(0.0, $this->balance('1110'));
        $this->assertSame(-14000.0, $this->balance('1150'));
    }

    public function test_bulk_delete_restores_stock_and_reverses_expense_totals(): void
    {
        $first = $this->createExpense(['quantity' => 2]);
        $second = $this->createExpense(['quantity' => 3]);
        (new ExpenseController)->bulkDestroy(Request::create('/', 'DELETE', ['expense_ids' => [$first->id, $second->id]]));
        $this->assertSame(0, Expense::count());
        $this->assertEquals(20, ProductStock::sole()->quantity);
        $this->assertEquals(20, PurchaseItem::sum('remaining_qty'));
        $this->assertSame(0.0, $this->balance('5280'));
        $this->assertSame(0.0, $this->balance('1150'));
    }

    public function test_create_and_edit_forms_render_the_stock_option_and_saved_product(): void
    {
        request()->setLaravelSession(app('session.store'));
        $expense = $this->createExpense();
        $directory = sys_get_temp_dir().'/stock-expense-view-'.uniqid();
        mkdir($directory.'/layouts', 0700, true);
        file_put_contents($directory.'/layouts/business.blade.php', "@yield('content') @stack('scripts')");
        $this->app['view']->getFinder()->prependLocation($directory);
        try {
            $data = ['branches' => \App\Models\Branch::all(), 'expenseAccounting' => false,
                'products' => app(\App\Services\StockFlowKP\StockExpenseService::class)->products(auth()->user()),
                'errors' => new \Illuminate\Support\ViewErrorBag];
            $create = view('tenant.expenses.create', $data)->render();
            $this->assertStringContainsString('name="expense_type"', $create);
            $this->assertStringContainsString('id="expense-product"', $create);
            $this->assertStringContainsString('data-stocks=', $create);
            $edit = view('tenant.expenses.edit', $data + ['expense' => $expense])->render();
            $this->assertMatchesRegularExpression('/value="stock" selected/', $edit);
            $this->assertStringContainsString('value="12.000"', $edit);
            session()->flashInput(['expense_type' => 'stock', 'quantity' => '7']);
            $this->assertStringContainsString('value="7"', view('tenant.expenses.create', $data)->render());
        } finally {
            unlink($directory.'/layouts/business.blade.php');
            rmdir($directory.'/layouts');
            rmdir($directory);
        }
    }
    public function test_internal_use_cannot_make_stock_negative_even_when_negative_sales_are_enabled(): void
    {
        auth()->user()->business->setRelation('settings', new \App\Models\Setting(['allow_negative_stock' => true]));
        try {
            $this->createExpense(['quantity' => 21]);
            $this->fail('Internal use made stock negative.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('stock', $error->errors());
        }
        $this->assertEquals(20, ProductStock::sole()->quantity);
        $this->assertSame(0, Expense::count());
    }

    public function test_noninventory_and_serial_products_and_payment_accounts_are_rejected_for_stock_usage(): void
    {
        foreach ([['track_inventory' => false], ['track_serials' => true]] as $attributes) {
            DB::table('products')->where('id', $this->wire->id)->update($attributes);
            try {
                $this->createExpense();
                $this->fail('Unsupported product accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('product_id', $error->errors());
            }
            DB::table('products')->where('id', $this->wire->id)->update(['track_inventory' => true, 'track_serials' => false]);
        }
        try {
            $this->createExpense(['payment_account_id' => AccountingAccount::where('code', '1110')->value('id')]);
            $this->fail('Stock expense accepted a cash account.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('payment_account_id', $error->errors());
        }
        $this->assertSame(0, Expense::count());
    }

    public function test_mobile_delete_restores_stock_and_mobile_create_cannot_inject_stock_fields(): void
    {
        $controller = new \App\Http\Controllers\Api\ExpenseController;
        $invalid = $controller->store(Request::create('/', 'POST', $this->input(['amount' => 1])));
        $this->assertSame(422, $invalid->getStatusCode());
        $payment = $controller->store(Request::create('/', 'POST', $this->input(['expense_type' => 'payment',
            'amount' => 1, 'stock_movement_id' => 1])));
        $this->assertSame(200, $payment->getStatusCode());
        $this->assertNull(Expense::sole()->product_id);
        $this->assertNull(Expense::sole()->stock_movement_id);
        $expense = $this->createExpense();
        $this->assertSame(200, $controller->destroy($expense)->getStatusCode());
        $this->assertEquals(20, ProductStock::sole()->quantity);
        $this->assertEquals(20, PurchaseItem::sum('remaining_qty'));
    }
    public function test_bad_inventory_mapping_cannot_turn_stock_usage_into_a_cash_payment(): void
    {
        DB::table('accounting_account_mappings')->insert([
            'business_id' => 1, 'mapping_key' => 'inventory_asset',
            'account_id' => AccountingAccount::where('code', '1110')->value('id'),
        ]);
        try {
            $this->createExpense();
            $this->fail('Stock usage credited cash through an invalid inventory mapping.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('accounting_account_id', $error->errors());
        }
        $this->assertSame(0, Expense::count());
        $this->assertEquals(20, ProductStock::sole()->quantity);
        $this->assertSame(0.0, $this->balance('1110'));
    }

    public function test_enterprise_expense_journal_reversal_offsets_ledger_and_restores_stock(): void
    {
        $expense = $this->createExpense();
        $this->assertEquals(8, ProductStock::sole()->quantity);
        $this->assertSame(14000.0, $this->balance('5280'));
        $this->assertSame(-14000.0, $this->balance('1150'));

        (new ExpenseController)->reverseJournal(Request::create('/tenant/expenses/'.$expense->id.'/reverse-journal', 'POST', [
            'reason' => 'Recorded on wrong branch',
            'reversal_date' => '2026-11-13',
        ]), $expense);

        $fresh = $expense->fresh();
        $this->assertNotNull($fresh->reversed_at);
        $this->assertSame('Recorded on wrong branch', $fresh->reversal_reason);
        $this->assertNotNull($fresh->reversal_entry_id);
        $this->assertEquals(20, ProductStock::sole()->quantity);
        $this->assertSame(0.0, $this->balance('5280'));
        $this->assertSame(0.0, $this->balance('1150'));

        $this->expectException(ValidationException::class);
        (new ExpenseController)->reverseJournal(Request::create('/tenant/expenses/'.$expense->id.'/reverse-journal', 'POST', [
            'reason' => 'Duplicate reversal',
            'reversal_date' => '2026-11-13',
        ]), $fresh);
    }
}
