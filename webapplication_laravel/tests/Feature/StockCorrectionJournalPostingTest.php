<?php

namespace Tests\Feature;

use App\Models\{AccountingAccount, AccountingJournalEntry, AccountingPeriod, BatchPriceAdjustment, BatchStockAdjustment, Plan, PurchaseItem, StockMovement, Subscription};
use App\Services\StockFlowKP\{BatchPriceService, BatchStockService, StockService};
use App\Services\Tenant\Accounting\{AccountingJournalService, StockCorrectionJournalService};
use App\Services\Tenant\Reports\InventoryValueService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\StockLifecycleTestCase;

class StockCorrectionJournalPostingTest extends StockLifecycleTestCase
{
    public function test_statement_print_omits_clearing_account_row_but_discloses_adjustment_and_keeps_totals(): void
    {
        $this->changeStock(13);
        $data = app(\App\Services\Tenant\Accounting\AccountingReportService::class)->financialStatements(1, [
            'branch_id' => 1, 'from_date' => '2026-01-01', 'to_date' => '2026-11-14',
        ]);
        $html = view('tenant.accounting.statements.pdf', $data + [
            'business' => auth()->user()->business, 'branchName' => 'Main branch', 'autoPrint' => false,
        ])->render();
        $this->assertStringNotContainsString('Inventory Corrections Pending Review', $html);
        $this->assertStringNotContainsString('1190', $html);
        $this->assertStringContainsString('1,300.00', $html);
        $this->assertStringContainsString(__('inventory_reconciliation.statement_note', ['amount' => '-300.00 TZS']), $html);
        $this->assertSame(1000.0, $data['totalAssets']);
        $this->assertTrue($data['isBalanceSheetBalanced']);
        $this->assertSame(-300.0, $this->balance('1190'));
        $this->assertSame(-300.0, (float) $data['assetRows']->first(fn ($row) => $row->account->code === '1190')->amount);
    }

    public function test_inventory_reconciliation_web_preview_is_read_only_and_post_uses_server_amounts(): void
    {
        $this->wire->update(['status' => 'active']);
        PurchaseItem::first()->update(['remaining_qty' => 12]);
        DB::table('product_stocks')->where('product_id', $this->wire->id)->update(['quantity' => 12]);
        $controller = app(\App\Http\Controllers\Tenant\AccountingInventoryReconciliationController::class);
        $service = app(\App\Services\Tenant\Accounting\InventoryBalanceReconciliation::class);
        $request = \Illuminate\Http\Request::create('/', 'GET', ['branch_id' => 1]);
        $request->setUserResolver(fn () => auth()->user());
        $before = AccountingJournalEntry::count();
        $plan = $controller->index($request, $service)->getData()['plan'];
        $this->assertSame($before, AccountingJournalEntry::count());
        $this->assertSame(200.0, $plan['difference']);

        $this->withoutMiddleware();
        $url = route('tenant.accounting.statements.inventory-reconciliation.store');
        $payload = ['branch_id' => 1, 'expected_hash' => $plan['hash'], 'reason' => 'Verified physical stock',
            'inventory_value' => 999999, 'difference' => 999999];
        $this->post($url, $payload)->assertRedirect(route('tenant.accounting.statements.inventory-reconciliation.index', ['branch_id' => 1]));
        $this->assertSame(1200.0, $this->balance('1150'));
        $this->assertSame(-200.0, $this->balance('1190'));
        $this->post($url, $payload)->assertRedirect();
        $this->assertSame($before + 1, AccountingJournalEntry::count());
    }

    public function test_inventory_reconciliation_web_post_rejects_stale_plan_and_other_business_branch(): void
    {
        $this->wire->update(['status' => 'active']);
        $plan = app(\App\Services\Tenant\Accounting\InventoryBalanceReconciliation::class)->plan(1, 1);
        PurchaseItem::first()->update(['remaining_qty' => 12]);
        $before = AccountingJournalEntry::count();
        $this->withoutMiddleware();
        $url = route('tenant.accounting.statements.inventory-reconciliation.store');
        $payload = ['branch_id' => 1, 'expected_hash' => $plan['hash'], 'reason' => 'Stock check'];
        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('hash');
        DB::table('branches')->insert(['id' => 2, 'business_id' => 2, 'name' => 'Other business', 'status' => 'active']);
        $this->postJson($url, array_replace($payload, ['branch_id' => 2]))->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $this->assertSame($before, AccountingJournalEntry::count());
    }

    public function test_inventory_reconciliation_controller_rejects_non_owner_even_without_route_middleware(): void
    {
        auth()->user()->role = 'manager';
        $this->withoutMiddleware();
        $this->postJson(route('tenant.accounting.statements.inventory-reconciliation.store'), [])->assertForbidden();
        $this->getJson(route('tenant.accounting.statements.inventory-reconciliation.index'))->assertForbidden();
    }

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Schema::table('branches', fn ($table) => $table->string('status')->default('active'));
        $this->travelTo(Carbon::parse('2026-11-14 12:00:00'));
        DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Owner']);
        foreach (['2026_10_27_100000_create_accounting_accounts_table.php',
            '2026_10_27_110000_create_accounting_calendar_tables.php',
            '2026_10_27_120000_create_accounting_journals_tables.php',
            '2026_10_27_140000_create_accounting_account_mappings_table.php',
            '2026_10_18_120000_add_batch_stock_price_adjustments.php',
            '2026_10_18_130000_create_batch_stock_adjustments.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        auth()->user()->business->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => 'Enterprise'])));
        app(StockService::class)->setOpeningStock($this->wire, 10, 100);
    }

    public function test_current_statements_use_inventory_page_value_without_posting_a_journal(): void
    {
        $this->wire->update(['status' => 'active']);
        PurchaseItem::firstOrFail()->update(['remaining_qty' => 7]);
        $count = AccountingJournalEntry::count();
        $reports = app(\App\Services\Tenant\Accounting\AccountingReportService::class);
        $data = $reports->financialStatements(1, ['branch_id' => 1, 'to_date' => '2026-11-14']);
        $inventory = $data['assetRows']->first(fn ($row) => $row->account->code === '1150');
        $this->assertSame(700.0, $inventory->amount);
        $this->assertSame(InventoryValueService::total(InventoryValueService::branchProducts(1, 1),
            InventoryValueService::activeBatchPrice(1, 1)), $inventory->amount);
        $this->assertSame(1000.0, $data['inventoryLedgerValue']);
        $this->assertSame(-300.0, $data['inventoryValuationDifference']);
        $this->assertSame(700.0, $data['totalAssets']);
        $this->assertFalse($data['isBalanceSheetBalanced']);
        $this->assertSame($count, AccountingJournalEntry::count());
        $html = view('tenant.accounting.statements.pdf', $data + [
            'business' => auth()->user()->business, 'branchName' => 'Main', 'autoPrint' => false,
        ])->render();
        $this->assertStringContainsString('700.00', $html);
        $this->assertStringContainsString('No journal has been posted by this report', $html);
        $all = $reports->financialStatements(1, ['to_date' => '2026-11-14']);
        $this->assertSame(700.0, $all['inventoryPageValue']);
        DB::table('branches')->insert(['id' => 2, 'business_id' => 1, 'name' => 'Second', 'status' => 'active']);
        DB::table('product_stocks')->insert(['business_id' => 1, 'branch_id' => 2,
            'product_id' => $this->wire->id, 'quantity' => 2]);
        DB::table('purchase_items')->insert(['business_id' => 1, 'branch_id' => 2,
            'product_id' => $this->wire->id, 'quantity' => 2, 'remaining_qty' => 2,
            'buy_price' => 100, 'subtotal' => 200]);
        $this->assertSame(900.0, InventoryValueService::currentTotal(1));
        $this->assertSame(700.0, InventoryValueService::currentTotal(1, null, [1]));
        $this->assertSame(200.0, InventoryValueService::currentTotal(1, null, [2]));
        $this->assertSame(0.0, InventoryValueService::currentTotal(1, null, []));
        $this->assertSame(0.0, InventoryValueService::currentTotal(999));
        $excluded = $reports->financialStatements(1, ['allowed_branch_ids' => [999], 'to_date' => '2026-11-14']);
        $this->assertSame(0.0, $excluded['inventoryPageValue']);
        $this->travelTo(Carbon::parse('2026-11-15 12:00:00'));
        $historical = $reports->financialStatements(1, ['branch_id' => 1, 'to_date' => '2026-11-14']);
        $this->assertNull($historical['inventoryPageValue']);
        $this->assertSame(1000.0, $historical['assetRows']->first(fn ($row) => $row->account->code === '1150')->amount);
    }

    public function test_opening_balance_inventory_displays_live_stock_and_preserves_posted_opening_amount(): void
    {
        $service = app(\App\Services\Tenant\Accounting\OpeningBalanceService::class);
        $inventory = AccountingAccount::where('code', '1150')->firstOrFail();
        $input = ['branch_id' => 1, 'entry_date' => '2026-11-14', 'balances' => [$inventory->id => 100]];
        $service->saveOpeningBalances(auth()->user(), $input);
        $before = AccountingJournalEntry::count();
        $setup = $service->getSetupData(1, 1);
        $this->assertSame(1000.0, $setup['suggestions']['inventory_value']);
        $this->assertSame(100.0, $setup['existingAmounts'][$inventory->id]['amount']);
        $html = view('tenant.accounting.opening_balances.account_table', $setup + [
            'tableAccounts' => $setup['assetAccounts'], 'groupType' => 'asset', 'hint' => '',
            'canManage' => true, 'currency' => 'TZS',
        ])->render();
        $this->assertMatchesRegularExpression('/id="ob-amount-'.$inventory->id.'"[^>]*value="1,000.00"[^>]*readonly/', $html);
        $this->assertStringContainsString('Saved opening journal amount: 100.00 TZS', $html);
        $input['balances'][$inventory->id] = 999999;
        $service->saveOpeningBalances(auth()->user(), $input, inventoryFromPage: true);
        $service->saveOpeningBalances(auth()->user(), $input, inventoryFromPage: true);
        $this->assertSame($before, AccountingJournalEntry::count());
        $this->assertSame(100.0, $service->getSetupData(1, 1)['existingAmounts'][$inventory->id]['amount']);
        $companyInput = ['entry_date' => '2026-11-14', 'balances' => [$inventory->id => 1000]];
        $this->assertNull($service->saveOpeningBalances(auth()->user(), $companyInput, inventoryFromPage: true));
        $this->assertSame($before, AccountingJournalEntry::count());
        $this->assertSame(1000.0, $service->computeFifoInventoryValue(1));
    }

    private function balance(string $code): float
    {
        return (float) DB::table('accounting_journal_lines')->whereIn('account_id',
            AccountingAccount::where('business_id', 1)->where('code', $code)->select('id'))
            ->selectRaw('COALESCE(SUM(debit - credit), 0) as net')->value('net');
    }

    private function changeStock(float $quantity, string $reason = 'count_correction'): void
    {
        $batch = PurchaseItem::firstOrFail();
        app(BatchStockService::class)->update($batch->id, 1, 1, 1, [
            'new_quantity' => $quantity, 'expected_quantity' => $batch->remaining_qty,
            'expected_stock_price' => $batch->effective_buy_price,
            'stock_reason_type' => $reason, 'stock_reason' => 'Verified count',
        ]);
    }

    public function test_count_changes_post_balanced_clearing_journals_and_repeated_save_is_a_noop(): void
    {
        $this->changeStock(13);
        $this->assertSame(1300.0, $this->balance('1150'));
        $this->assertSame(-300.0, $this->balance('1190'));
        $this->assertSame(0.0, $this->balance('5280'));
        $entry = AccountingJournalEntry::where('entry_type', 'stock_correction')->firstOrFail();
        $this->assertSame((float) $entry->total_debit, (float) $entry->total_credit);
        $this->changeStock(13);
        $this->assertSame(2, AccountingJournalEntry::count());
        $this->changeStock(8);
        $this->assertSame(800.0, $this->balance('1150'));
        $this->assertSame(200.0, $this->balance('1190'));
        $this->assertSame(1000.0, -$this->balance('3100'));
        $statements = app(\App\Services\Tenant\Accounting\AccountingReportService::class)->financialStatements(1, [
            'branch_id' => 1, 'from_date' => '2026-01-01', 'to_date' => '2026-11-14',
        ]);
        $this->assertSame(800.0, $statements['assetRows']->first(fn ($row) => $row->account->code === '1150')->amount);
        $this->assertSame(0.0, $statements['netProfit']);
        $this->assertTrue($statements['isBalanceSheetBalanced']);
    }

    public function test_loss_posts_expense_and_reason_reclassification_preserves_the_source_journal(): void
    {
        $this->changeStock(8);
        $change = BatchStockAdjustment::firstOrFail();
        $source = AccountingJournalEntry::where('sync_key', 'inventory:correction:'.$change->stock_movement_id)->firstOrFail();
        $originalLines = $source->lines->toJson();
        app(BatchStockService::class)->updateReason($change->purchase_item_id, $change->id, 1, 1, 1, [
            'stock_reason_type' => 'theft', 'stock_reason' => 'Confirmed theft', 'expected_reason' => $change->reason,
        ]);
        $this->assertSame(800.0, $this->balance('1150'));
        $this->assertSame(0.0, $this->balance('1190'));
        $this->assertSame(200.0, $this->balance('5280'));
        $this->assertSame($originalLines, $source->fresh()->lines->toJson());
        $this->assertSame(1, AccountingJournalEntry::where('entry_type', 'adjusting')->count());
        $this->changeStock(7, 'damaged');
        $this->assertSame(300.0, $this->balance('5280'));
    }

    public function test_price_correction_posts_only_remaining_value_and_noop_does_not_duplicate(): void
    {
        $batch = PurchaseItem::firstOrFail();
        app(BatchPriceService::class)->update($batch->id, 1, 1, 1, [
            'new_price' => 150, 'expected_price' => 100, 'reason' => 'Correct unit cost',
        ]);
        $this->assertSame(1500.0, $this->balance('1150'));
        $this->assertSame(-500.0, $this->balance('1190'));
        $this->assertSame(1000.0, (float) $batch->fresh()->purchase->total);
        $change = BatchPriceAdjustment::firstOrFail();
        app(StockCorrectionJournalService::class)->price(auth()->user(), $change);
        app(BatchPriceService::class)->update($batch->id, 1, 1, 1, [
            'new_price' => 150, 'expected_price' => 150, 'reason' => 'Same price',
        ]);
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_repricing_after_a_sale_preserves_the_posted_cost_of_sold_units(): void
    {
        app(\App\Services\StockFlowKP\SaleService::class)->create([
            'branch_id' => 1, 'sale_date' => '2026-11-14', 'paid_amount' => 2000,
            'items' => [['product_id' => $this->wire->id, 'quantity' => 2, 'price' => 1000]],
        ]);
        app(BatchPriceService::class)->update(PurchaseItem::first()->id, 1, 1, 1, [
            'new_price' => 150, 'expected_price' => 100, 'reason' => 'Correct unsold unit cost',
        ]);
        $this->assertSame(1200.0, $this->balance('1150'));
        $this->assertSame(200.0, $this->balance('5110'));
        $this->assertSame(-400.0, $this->balance('1190'));
    }

    public function test_custom_account_collision_rolls_back_stock_instead_of_using_an_unrelated_account(): void
    {
        (new AccountingAccount)->forceFill([
            'business_id' => 1, 'code' => '1190', 'name' => 'Custom advance account',
            'type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ])->save();
        try {
            $this->changeStock(8);
            $this->fail('Unrelated account was silently reused');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('accounting', $error->errors());
        }
        $this->assertEquals(10, PurchaseItem::first()->remaining_qty);
        $this->assertSame(1, AccountingJournalEntry::count());
        $this->assertSame(0, BatchStockAdjustment::count());
    }

    public function test_stock_reconciliation_posts_actual_fifo_delta_and_includes_purchase_less_layers(): void
    {
        app(StockService::class)->reconcileStockAndBatches($this->wire, 1, 12, 'Extra stock found');
        $this->assertSame(1200.0, $this->balance('1150'));
        $this->assertSame(-200.0, $this->balance('1190'));
        $this->assertSame(1200.0, InventoryValueService::total(
            InventoryValueService::branchProducts(1, 1), InventoryValueService::activeBatchPrice(1, 1)));
        app(StockService::class)->reconcileStockAndBatches($this->wire, 1, 12, 'Same count');
        $this->assertSame(2, AccountingJournalEntry::count());
        app(StockService::class)->reconcileStockAndBatches($this->wire, 1, 8, 'Count reduced');
        $this->assertSame(800.0, $this->balance('1150'));
    }

    public function test_reconciliation_uses_consumed_layer_cost_instead_of_the_new_average_price(): void
    {
        app(StockService::class)->addStock($this->wire, 5, 200, 'adjustment_add', note: 'Stock count correction');
        $this->assertSame(2000.0, $this->balance('1150'));
        app(StockService::class)->reconcileStockAndBatches($this->wire, 1, 4, 'Physical count');
        $this->assertSame(800.0, $this->balance('1150'));
        $movement = StockMovement::latest('id')->first();
        $entry = AccountingJournalEntry::where('sync_key', 'inventory:correction:'.$movement->id)->firstOrFail();
        $this->assertSame(1200.0, (float) $entry->total_credit);
    }

    public function test_professional_stock_corrections_do_not_post_enterprise_journals(): void
    {
        auth()->user()->business->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => 'Professional'])));
        $this->changeStock(8);
        $this->assertEquals(8, PurchaseItem::first()->remaining_qty);
        $this->assertSame(1, AccountingJournalEntry::count());
        $this->assertFalse(AccountingAccount::where('code', '1190')->exists());
    }

    public function test_cross_business_source_is_rejected_without_posting_and_automatic_entries_cannot_be_reversed_manually(): void
    {
        $this->changeStock(8);
        $entry = AccountingJournalEntry::where('entry_type', 'stock_correction')->firstOrFail();
        try {
            app(AccountingJournalService::class)->reverse(auth()->user(), $entry->id, ['reversal_date' => '2026-11-14', 'reason' => 'Manual reversal']);
            $this->fail('Automatic stock source was reversed manually');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('status', $error->errors());
        }
        $movement = StockMovement::latest('id')->first();
        $movement->business_id = 2;
        try {
            app(StockCorrectionJournalService::class)->movement(auth()->user(), $movement);
            $this->fail('Cross-business movement was accepted');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }
        $this->assertSame(2, AccountingJournalEntry::count());
    }

    public function test_excel_style_adjustments_post_fifo_value_changes(): void
    {
        app(StockService::class)->addStock($this->wire, 2, 250, 'adjustment_add', note: 'Stock count correction from product Excel import');
        $this->assertSame(1500.0, $this->balance('1150'));
        app(StockService::class)->reduceStock($this->wire, 11, 'adjustment_reduce', note: 'Stock count correction from product Excel import');
        $this->assertSame(250.0, $this->balance('1150'));
        $this->assertSame(750.0, $this->balance('1190'));
    }

    public function test_closed_period_rolls_back_batch_stock_price_and_adjustment_history(): void
    {
        AccountingPeriod::where('business_id', 1)->update(['status' => 'closed']);
        foreach (['quantity', 'price'] as $operation) {
            try {
                if ($operation === 'quantity') {
                    $this->changeStock(8);
                } else {
                    app(BatchPriceService::class)->update(PurchaseItem::first()->id, 1, 1, 1, [
                        'new_price' => 150, 'expected_price' => 100, 'reason' => 'Price fix',
                    ]);
                }
                $this->fail('Closed period accepted correction');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('entry_date', $error->errors());
            }
        }
        $this->assertSame(1, AccountingJournalEntry::count());
        $this->assertSame(0, BatchStockAdjustment::count());
        $this->assertSame(0, BatchPriceAdjustment::count());
        $this->assertSame(1, StockMovement::count());
        $this->assertEquals(10, PurchaseItem::first()->remaining_qty);
        $this->assertNull(PurchaseItem::first()->stock_buy_price);
    }

    public function test_explicit_alignment_includes_not_correct_stock_and_preserves_flags_and_original_journals(): void
    {
        $this->wire->update(['status' => 'active']);
        DB::table('product_stocks')->where('product_id', $this->wire->id)->update(['is_stock_correct' => false]);
        // Simulate a historical unposted quantity/price edit.
        PurchaseItem::first()->update(['remaining_qty' => 12]);
        DB::table('product_stocks')->where('product_id', $this->wire->id)->update(['quantity' => 12]);
        $service = app(\App\Services\Tenant\Accounting\InventoryBalanceReconciliation::class);
        $plan = $service->plan(1, 1);
        $this->assertSame(1, $plan['not_correct_products']);
        $this->assertSame(0, $plan['correct_products']);
        $this->assertSame(1200.0, $plan['not_correct_value']);
        $this->assertSame(200.0, $plan['difference']);
        $before = DB::table('product_stocks')->get()->toJson();
        $original = AccountingJournalEntry::first();
        $lines = $original->lines->toJson();
        $entry = $service->apply(auth()->user(), 1, $plan['hash'], 'Include all current stock, pending review');
        $this->assertSame(200.0, (float) $entry->total_debit);
        $this->assertSame(1200.0, $this->balance('1150'));
        $this->assertSame(-200.0, $this->balance('1190'));
        $this->assertSame($before, DB::table('product_stocks')->get()->toJson());
        $this->assertSame($lines, $original->fresh()->lines->toJson());
        $this->assertSame($entry->id, $service->apply(auth()->user(), 1, $plan['hash'], 'Retry')->id);
        $this->assertSame(2, AccountingJournalEntry::count());
        $fresh = $service->plan(1, 1);
        $this->assertSame(0.0, $fresh['difference']);
        $this->assertNull($service->apply(auth()->user(), 1, $fresh['hash'], 'Already aligned'));
    }

    public function test_alignment_rejects_stale_source_costs_even_if_rounded_inventory_total_does_not_change(): void
    {
        $this->wire->update(['status' => 'active']);
        $service = app(\App\Services\Tenant\Accounting\InventoryBalanceReconciliation::class);
        $plan = $service->plan(1, 1);
        DB::table('purchase_items')->update(['buy_price' => 100.000001]);
        try {
            $service->apply(auth()->user(), 1, $plan['hash'], 'Stale preview');
            $this->fail('Stale source hash was accepted');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('hash', $error->errors());
        }
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_alignment_rejects_other_business_branches_and_closed_periods(): void
    {
        $this->wire->update(['status' => 'active']);
        DB::table('branches')->insert(['id' => 2, 'business_id' => 2, 'name' => 'Other company']);
        $service = app(\App\Services\Tenant\Accounting\InventoryBalanceReconciliation::class);
        try {
            $service->plan(1, 2);
            $this->fail('Cross-business branch was accepted');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            $this->assertSame(404, $error->getStatusCode());
        }
        AccountingPeriod::where('business_id', 1)->update(['status' => 'closed']);
        $plan = $service->plan(1, 1);
        try {
            $service->apply(auth()->user(), 1, $plan['hash'], 'Closed period');
            $this->fail('Closed period was accepted');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('period', $error->errors());
        }
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_correct_and_not_correct_labels_never_change_stock_fifo_or_the_ledger(): void
    {
        $this->wire->update(['status' => 'active']);
        $stockBefore = DB::table('product_stocks')->first();
        $batchesBefore = DB::table('purchase_items')->get()->toJson();
        $journalsBefore = DB::table('accounting_journal_lines')->get()->toJson();
        $controller = app(\App\Http\Controllers\Tenant\InventoryController::class);
        $alignment = app(\App\Services\Tenant\Accounting\InventoryBalanceReconciliation::class);
        foreach ([true, false, true] as $correct) {
            $controller->updateStockStatus(\Illuminate\Http\Request::create('/', 'POST', [
                'branch_id' => 1, 'is_stock_correct' => $correct,
            ]), $this->wire);
            $stock = DB::table('product_stocks')->first();
            $this->assertSame($stockBefore->quantity, $stock->quantity);
            $this->assertSame($stockBefore->average_cost, $stock->average_cost);
            $this->assertSame($correct, (bool) $stock->is_stock_correct);
            $plan = $alignment->plan(1, 1);
            $this->assertSame(1000.0, $plan['inventory_value']);
            $this->assertSame(1000.0, $plan['ledger_value']);
            $this->assertSame(0.0, $plan['difference']);
            $this->assertSame($correct ? 1 : 0, $plan['correct_products']);
            $this->assertSame($correct ? 0 : 1, $plan['not_correct_products']);
        }
        $this->assertSame($batchesBefore, DB::table('purchase_items')->get()->toJson());
        $this->assertSame($journalsBefore, DB::table('accounting_journal_lines')->get()->toJson());
        $this->assertSame(1, AccountingJournalEntry::count());
        $this->assertSame(1, StockMovement::count());
    }

    public function test_purchase_less_stock_is_included_in_inventory_and_statements_and_can_be_repriced(): void
    {
        $this->wire->update(['status' => 'active']);
        $purchaseCount = DB::table('purchases')->count();
        app(StockService::class)->addStock($this->wire, 2, 250, 'adjustment_add', note: 'Stock count correction');
        $batch = PurchaseItem::whereNull('purchase_id')->firstOrFail();
        $this->assertSame(1500.0, $this->balance('1150'));
        $this->assertSame(1500.0, app(\App\Services\Tenant\Accounting\OpeningBalanceService::class)->computeFifoInventoryValue(1, 1));
        app(BatchPriceService::class)->update($batch->id, 1, 1, 1, [
            'new_price' => 300, 'expected_price' => 250, 'reason' => 'Verified cost of stock without purchase reference',
        ]);
        $fifo = InventoryValueService::total(InventoryValueService::branchProducts(1, 1), InventoryValueService::activeBatchPrice(1, 1));
        $statements = app(\App\Services\Tenant\Accounting\AccountingReportService::class)->financialStatements(1, [
            'branch_id' => 1, 'from_date' => '2026-01-01', 'to_date' => '2026-11-14',
        ]);
        $inventory = $statements['assetRows']->first(fn ($row) => $row->account->code === '1150')->amount;
        $this->assertSame(1600.0, $fifo);
        $this->assertSame($fifo, $inventory);
        $this->assertTrue($statements['isBalanceSheetBalanced']);
        $this->assertSame($purchaseCount, DB::table('purchases')->count());
        $this->assertNull($batch->fresh()->purchase_id);
    }
}
