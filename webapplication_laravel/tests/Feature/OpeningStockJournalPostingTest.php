<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingPeriod;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\Subscription;
use App\Services\StockFlowKP\SaleService;
use App\Services\StockFlowKP\StockService;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Accounting\OpeningBalanceService;
use App\Services\Tenant\Accounting\OpeningStockJournalService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\Support\StockLifecycleTestCase;

class OpeningStockJournalPostingTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('branches', fn (Blueprint $table) => $table->string('status')->default('active'));
        $this->travelTo(Carbon::parse('2026-10-28 12:00:00'));
        DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Owner']);
        foreach (['2026_10_27_100000_create_accounting_accounts_table.php',
            '2026_10_27_110000_create_accounting_calendar_tables.php',
            '2026_10_27_120000_create_accounting_journals_tables.php',
            '2026_10_27_140000_create_accounting_account_mappings_table.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->decimal('stock_buy_price', 18, 6)->nullable();
        });
        $this->plan('Enterprise');
    }

    private function plan(string $name): void
    {
        auth()->user()->business->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => $name])));
    }

    private function balance(string $code): float
    {
        $id = AccountingAccount::where('business_id', 1)->where('code', $code)->value('id');

        return (float) DB::table('accounting_journal_lines')->where('account_id', $id)
            ->selectRaw('COALESCE(SUM(debit - credit), 0) as net')->value('net');
    }

    public function test_opening_stock_posts_once_and_inventory_remains_correct_after_sales_and_sync(): void
    {
        app(StockService::class)->setOpeningStock($this->wire, 30, 500);
        $purchase = Purchase::firstOrFail();
        $entry = AccountingJournalEntry::where('sync_key', 'inventory:opening:'.$purchase->id)->firstOrFail();
        $this->assertSame('opening_stock', $entry->entry_type);
        $this->assertSame(1, (int) $entry->branch_id);
        $this->assertSame(15000.0, $this->balance('1150'));
        $this->assertSame(-15000.0, $this->balance('3100'));
        $this->assertSame(0.0, $this->balance('1110'));
        app(SaleService::class)->create(['branch_id' => 1, 'sale_date' => '2026-10-28', 'paid_amount' => 4000,
            'items' => [['product_id' => $this->wire->id, 'quantity' => 4, 'price' => 1000]]]);
        app(OpeningStockJournalService::class)->post(auth()->user(), $purchase);
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(13000.0, $this->balance('1150'));
        $this->assertSame(2000.0, $this->balance('5110'));
        $this->assertSame(3, AccountingJournalEntry::count());
        $this->assertEquals(26, DB::table('product_stocks')->where('product_id', $this->wire->id)->value('quantity'));
        $suggestions = app(OpeningBalanceService::class)->computeOperationalSuggestions(1, 1);
        $this->assertSame(13000.0, $suggestions['inventory_value']);
        $this->assertSame(0.0, $suggestions['by_code']['1150']);
    }

    public function test_backfill_uses_original_stock_value_even_after_some_stock_was_sold(): void
    {
        $this->plan('Professional');
        app(StockService::class)->setOpeningStock($this->wire, 30, 500);
        app(SaleService::class)->create(['branch_id' => 1, 'paid_amount' => 4000,
            'items' => [['product_id' => $this->wire->id, 'quantity' => 4, 'price' => 1000]]]);
        $this->plan('Enterprise');
        app(OpeningBalanceService::class)->syncOperations(auth()->user());
        $this->assertSame(-2000.0, $this->balance('1150'));
        $purchase = Purchase::firstOrFail();
        $entry = app(OpeningStockJournalService::class)->post(auth()->user(), $purchase);
        $this->assertSame(15000.0, (float) $entry->total_debit);
        $this->assertSame(13000.0, $this->balance('1150'));
        $this->assertSame($entry->id, app(OpeningStockJournalService::class)->post(auth()->user(), $purchase)->id);
    }

    public function test_non_enterprise_stock_workflow_does_not_initialize_accounting(): void
    {
        $this->plan('Professional');
        app(StockService::class)->setOpeningStock($this->wire, 30, 500);
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->assertSame(0, AccountingAccount::count());
        $this->assertSame(0, AccountingPeriod::count());
        $this->assertEquals(30, DB::table('product_stocks')->where('product_id', $this->wire->id)->value('quantity'));
    }

    public function test_closed_period_rolls_back_opening_stock_and_batch_together(): void
    {
        app(AccountingJournalService::class)->resolveOrCreateOpenPeriodForDate(1, '2026-10-28', 1);
        AccountingPeriod::where('starts_on', '2026-10-01')->update(['status' => 'closed']);
        try {
            app(StockService::class)->setOpeningStock($this->wire, 30, 500);
            $this->fail('Closed period accepted opening stock.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('entry_date', $error->errors());
        }
        $this->assertSame(0, Purchase::count());
        $this->assertSame(0, DB::table('purchase_items')->count());
        $this->assertSame(0, DB::table('product_stocks')->count());
        $this->assertSame(0, DB::table('stock_movements')->count());
        $this->assertSame(0, AccountingJournalEntry::count());
    }

    public function test_backfill_refuses_stock_already_covered_by_manual_inventory_opening_balance(): void
    {
        $this->plan('Professional');
        app(StockService::class)->setOpeningStock($this->wire, 30, 500);
        $purchase = Purchase::firstOrFail();
        $this->plan('Enterprise');
        app(ChartOfAccountsService::class)->initialize(1);
        $inventoryId = AccountingAccount::where('code', '1150')->value('id');
        app(OpeningBalanceService::class)->saveOpeningBalances(auth()->user(), [
            'entry_date' => '2026-10-28', 'balances' => [$inventoryId => 15000],
        ]);
        try {
            app(OpeningStockJournalService::class)->post(auth()->user(), $purchase);
            $this->fail('Stock already included in a manual balance was counted twice.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('accounting', $error->errors());
        }
        $this->assertSame(15000.0, $this->balance('1150'));
        $this->assertSame(1, AccountingJournalEntry::count());
    }
}
