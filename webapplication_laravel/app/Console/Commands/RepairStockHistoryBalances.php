<?php

namespace App\Console\Commands;

use App\Services\StockFlowKP\StockHistoryBalanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RepairStockHistoryBalances extends Command
{
    protected $signature = 'stock:repair-history-balances {product} {--business=} {--branch=} {--apply : Save snapshot corrections after backing up original records}';

    protected $description = 'Preview or repair historical stock snapshots when movements, stock and batches agree';

    public function handle(StockHistoryBalanceService $service): int
    {
        if (!(int) $this->argument('product') || !(int) $this->option('business') || !(int) $this->option('branch')) {
            $this->error('Product, --business and --branch are required.');
            return self::FAILURE;
        }
        $scope = ['business_id' => (int) $this->option('business'), 'branch_id' => (int) $this->option('branch'), 'product_id' => (int) $this->argument('product')];
        try {
            DB::transaction(function () use ($service, $scope) {
                // Follow StockService lock order and keep the repair atomic.
                $product = DB::table('products')->where('id', $scope['product_id'])->where('business_id', $scope['business_id'])->lockForUpdate()->first();
                if (!$product) {
                    throw new \RuntimeException('Product not found in the selected business.');
                }
                $stocks = DB::table('product_stocks')->where($scope)->lockForUpdate()->get();
                $batches = DB::table('purchase_items')->where($scope)->lockForUpdate()->get();
                $movements = DB::table('stock_movements')->where($scope)->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
                if ($stocks->count() !== 1 || $batches->isEmpty()) {
                    throw new \RuntimeException('Expected one stock row and existing purchase batches.');
                }
                $changes = $service->plan($movements->all(), (float) $stocks->first()->quantity, (float) $batches->sum('remaining_qty'));
                $this->table(['ID', 'Before', 'After'], $changes);
                if (!$this->option('apply') || !$changes) {
                    $this->info(count($changes).' corrections planned; no records changed.');
                    return;
                }
                $path = 'stock-history-repairs/'.now()->format('Ymd_His_u').'-'.bin2hex(random_bytes(4)).'.json';
                if (!Storage::disk('local')->put($path, json_encode(['scope' => $scope, 'stocks' => $stocks, 'batches' => $batches, 'movements' => $movements, 'changes' => $changes], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))) {
                    throw new \RuntimeException('Could not back up original records.');
                }
                foreach ($changes as $change) {
                    DB::table('stock_movements')->where($scope)->where('id', $change['id'])->update([
                        'before_quantity' => $change['before_quantity'], 'after_quantity' => $change['after_quantity'],
                    ]);
                }
                $this->info(count($changes).' snapshots corrected. Backup: '.$path);
            });
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
        return self::SUCCESS;
    }
}
