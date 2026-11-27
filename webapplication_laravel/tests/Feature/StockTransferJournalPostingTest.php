<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingPeriod;
use App\Models\Plan;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Subscription;
use App\Services\StockFlowKP\StockService;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\AccountingReportService;
use App\Services\Tenant\Accounting\StockTransferJournalService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\Support\StockLifecycleTestCase;

class StockTransferJournalPostingTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-30 12:00:00'));
        DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Owner']);
        DB::table('branches')->insert(['id' => 2, 'business_id' => 1, 'name' => 'Receiving']);
        foreach (['2026_10_27_100000_create_accounting_accounts_table.php',
            '2026_10_27_110000_create_accounting_calendar_tables.php',
            '2026_10_27_120000_create_accounting_journals_tables.php',
            '2026_10_27_140000_create_accounting_account_mappings_table.php',
            '2026_10_30_180000_create_branch_accounting_mappings_table.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Schema::table('purchase_items', fn (Blueprint $table) => $table->decimal('stock_buy_price', 18, 6)->nullable());
        auth()->user()->business->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => 'Enterprise'])));
    }

    private function send(float $quantity = 10, float $cost = 500): StockTransfer
    {
        $stock = app(StockService::class);
        $stock->setOpeningStock($this->wire, $quantity, $cost);
        return DB::transaction(function () use ($stock, $quantity) {
            $result = $stock->reduceStock($this->wire, $quantity, type: 'transfer_out', branchId: 1);
            $transfer = StockTransfer::create([
                'business_id' => 1, 'transfer_number' => 'TRF-TEST', 'from_branch_id' => 1, 'to_branch_id' => 2,
                'status' => 'in_transit', 'total_items' => 1, 'total_sent_quantity' => $quantity,
                'total_received_quantity' => 0, 'total_cost' => $result['total_cost'],
                'created_by' => 1, 'dispatched_at' => now(),
            ]);
            StockTransferItem::create([
                'stock_transfer_id' => $transfer->id, 'product_id' => $this->wire->id,
                'quantity_sent' => $quantity, 'unit_cost' => $result['unit_cost'], 'total_cost' => $result['total_cost'],
            ]);
            app(StockTransferJournalService::class)->dispatch(auth()->user(), $transfer);
            return $transfer;
        });
    }

    private function receive(StockTransfer $transfer, float $quantity, float $cost = 500, bool $cancel = false): void
    {
        app(StockService::class)->addStock($this->wire, $quantity, $cost,
            type: $cancel ? 'transfer_cancel' : 'transfer_in', referenceType: StockTransfer::class,
            referenceId: $transfer->id, branchId: $cancel ? 1 : 2);
    }

    private function balance(string $code, ?int $branchId = null): float
    {
        return (float) DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.account_id')
            ->where('e.status', 'posted')->where('a.code', $code)
            ->when($branchId, fn ($q) => $q->where('e.branch_id', $branchId))
            ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) as net')->value('net');
    }

    public function test_dispatch_partial_receipt_and_return_preserve_business_value_and_branch_balances(): void
    {
        $transfer = $this->send();
        $this->assertSame(0.0, $this->balance('1150', 1));
        $this->assertSame(5000.0, $this->balance('1155', 1));
        $this->receive($transfer, 4);
        $this->assertSame(2000.0, $this->balance('1150', 2));
        $this->assertSame(3000.0, $this->balance('1155', 1));
        $this->assertSame(2000.0, $this->balance('1170', 1));
        $this->assertSame(-2000.0, $this->balance('1170', 2));
        $this->receive($transfer, 6, cancel: true);
        $this->assertSame(3000.0, $this->balance('1150', 1));
        $this->assertSame(0.0, $this->balance('1155'));
        $this->assertSame(0.0, $this->balance('1170'));
        $this->assertSame(0.0, $this->balance('1121'));
        $report = app(AccountingReportService::class)->financialStatements(1, ['branch_id' => 2, 'to_date' => '2026-10-30']);
        $this->assertSame(2000.0, $report['totalAssets']);
        $this->assertSame(2000.0, $report['totalLiabilities']);
        $this->assertSame(0.0, $report['netProfit']);
        $this->assertTrue($report['isBalanceSheetBalanced']);
        $count = AccountingJournalEntry::count();
        $service = app(StockTransferJournalService::class);
        $service->dispatch(auth()->user(), $transfer);
        StockMovement::where('reference_id', $transfer->id)->whereIn('type', ['transfer_in', 'transfer_cancel'])
            ->get()->each(fn ($movement) => $service->movement(auth()->user(), $movement));
        $this->assertSame($count, AccountingJournalEntry::count());
    }

    public function test_receipt_uses_receiving_branch_inventory_mapping(): void
    {
        $transfer = $this->send();
        $account = new AccountingAccount;
        $account->forceFill([
            'business_id' => 1, 'code' => '1151', 'name' => 'Receiving Inventory',
            'type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ])->save();
        DB::table('accounting_branch_mappings')->insert([
            'business_id' => 1, 'branch_id' => 2, 'mapping_key' => 'inventory_asset', 'account_id' => $account->id,
        ]);
        $this->receive($transfer, 10);
        $this->assertSame(5000.0, $this->balance('1151', 2));
        $this->assertSame(0.0, $this->balance('1150', 2));
        $this->assertSame(0.0, $this->balance('1155'));
    }

    public function test_closed_period_receipt_rolls_back_physical_stock_and_journals_together(): void
    {
        $transfer = $this->send();
        AccountingPeriod::query()->update(['status' => 'closed']);
        $count = StockMovement::count();
        try {
            $this->receive($transfer, 10);
            $this->fail('Receipt into a closed accounting period was accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('entry_date', $error->errors());
        }
        $this->assertSame($count, StockMovement::count());
        $this->assertSame(0.0, $this->balance('1150', 2));
        $this->assertSame(5000.0, $this->balance('1155'));
    }

    public function test_non_enterprise_transfers_do_not_post_accounting(): void
    {
        auth()->user()->business->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => 'Professional'])));
        $transfer = $this->send();
        $this->receive($transfer, 10);
        $this->assertSame(0, AccountingJournalEntry::count());
    }

    public function test_fractional_cost_receipts_leave_no_transit_residue(): void
    {
        $transfer = $this->send(3, 0.333333);
        $this->receive($transfer, 1, 0.333333);
        $this->receive($transfer, 1, 0.333333);
        $this->receive($transfer, 1, 0.333333);
        $this->assertSame(1.0, $this->balance('1150', 2));
        $this->assertSame(0.0, $this->balance('1155'));
        $this->assertSame(0.0, $this->balance('1170'));
    }

    public function test_api_partial_receipt_retry_does_not_duplicate_stock_or_journals(): void
    {
        $transfer = $this->send();
        $item = $transfer->items()->firstOrFail();
        $controller = app(\App\Http\Controllers\Api\StockTransferApiController::class);
        $receive = fn ($quantity) => $controller->receive(new \Illuminate\Http\Request([
            'items' => [$item->id => $quantity],
        ]), $transfer->id);
        $this->assertSame(200, $receive(4)->getStatusCode());
        $this->assertSame('in_transit', $transfer->fresh()->status);
        $count = AccountingJournalEntry::count();
        $this->assertSame(200, $receive(4)->getStatusCode());
        $this->assertSame($count, AccountingJournalEntry::count());
        $this->assertSame(2000.0, $this->balance('1150', 2));
        $this->assertSame(200, $receive(10)->getStatusCode());
        $this->assertSame('completed', $transfer->fresh()->status);
        $this->assertEquals(10, DB::table('product_stocks')->where('branch_id', 2)->value('quantity'));
        $this->assertSame(5000.0, $this->balance('1150', 2));
        $this->assertSame(0.0, $this->balance('1155'));
        $this->assertSame(422, $receive(10)->getStatusCode());
    }
}
