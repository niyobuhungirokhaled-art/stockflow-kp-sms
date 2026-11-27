<?php

namespace App\Console\Commands;

use App\Models\{Product, ProductStock, PurchaseItem};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB, Storage};

class RepairBatchBalance extends Command
{
    protected $signature = 'stock:repair-batch-balance {product} {--business=} {--branch=} {--batch=} {--count=} {--expected-remaining=} {--reason=} {--apply : Back up records and correct the selected batch remainder}';
    protected $description = 'Preview a verified legacy excess-batch correction without changing physical stock or invoices';

    public function handle(): int
    {
        try {
            foreach (['product' => $this->argument('product'), 'business' => $this->option('business'), 'branch' => $this->option('branch'), 'batch' => $this->option('batch')] as $key => $value) {
                if (!ctype_digit((string) $value) || (int) $value < 1) throw new \RuntimeException($key.' must be a positive ID.');
            }
            foreach (['count', 'expected-remaining'] as $key) {
                $value = $this->option($key);
                if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0
                    || abs((float) $value - round((float) $value, 3)) > 0.0000001) {
                    throw new \RuntimeException('--'.$key.' must be a non-negative quantity with up to 3 decimals.');
                }
            }
            $reason = trim((string) $this->option('reason'));
            if (strlen($reason) < 8) throw new \RuntimeException('Provide --reason describing the verified physical count and correction.');
            $scope = ['business_id' => (int) $this->option('business'), 'branch_id' => (int) $this->option('branch'), 'product_id' => (int) $this->argument('product')];
            $message = DB::transaction(function () use ($scope, $reason) {
                $product = Product::where('business_id', $scope['business_id'])->whereKey($scope['product_id'])->lockForUpdate()->firstOrFail();
                if ($product->track_serials || !$product->tracksInventory()) throw new \RuntimeException('This repair requires a non-serialized inventory product.');
                $stocks = ProductStock::where($scope)->lockForUpdate()->get();
                if ($stocks->count() !== 1) throw new \RuntimeException('Expected exactly one branch stock row.');
                $stock = $stocks->first();
                $batches = PurchaseItem::where($scope)->inInventory()->orderBy('id')->lockForUpdate()->get();
                $selected = $batches->firstWhere('id', (int) $this->option('batch'));
                if (!$selected) throw new \RuntimeException('Selected active batch does not belong to this product and branch.');
                $movements = DB::table('stock_movements')->where($scope)->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
                $count = (float) $this->option('count');
                if (abs((float) $stock->quantity - $count) > 0.0005 || !$movements->last()
                    || abs((float) $movements->last()->after_quantity - $count) > 0.0005) {
                    throw new \RuntimeException('Verified count, current stock and latest history must agree. Records may have changed; audit again.');
                }
                if ($count > 0) $product->validateQuantity($count, 'count');
                if ($batches->contains(fn ($batch) => (float) $batch->remaining_qty < 0)) throw new \RuntimeException('Negative batch remainders require separate review.');
                $total = (float) $batches->sum('remaining_qty');
                $excess = round($total - $count, 3);
                if (abs($excess) < 0.0005) return 'Batches already agree with the verified stock. No records changed.';
                $before = (float) $selected->remaining_qty;
                if (abs($before - (float) $this->option('expected-remaining')) > 0.0005) throw new \RuntimeException('Selected batch remainder changed. Audit again before retrying.');
                if ($excess < 0 || $excess > $before + 0.0005) throw new \RuntimeException('The selected batch cannot account for the entire excess. No changes made.');
                $after = round($before - $excess, 3);
                $this->table(['Product', 'Batch', 'Verified stock', 'Batch total', 'Old remainder', 'New remainder'], [[$product->name, $selected->id, $count, $total, $before, $after]]);
                if (!$this->option('apply')) return 'Preview only. Stock, invoices and batches unchanged. Add --apply to save this correction.';
                $path = 'stock-batch-repairs/'.now()->format('Ymd_His_u').'-'.bin2hex(random_bytes(4)).'.json';
                $backup = ['scope' => $scope, 'reason' => $reason, 'recorded_at' => now()->toIso8601String(),
                    'verified_count' => $count, 'stocks' => $stocks->toArray(), 'batches' => $batches->toArray(), 'movements' => $movements->toArray(),
                    'correction' => ['batch_id' => $selected->id, 'old_remaining' => $before, 'new_remaining' => $after]];
                if (!Storage::disk('local')->put($path, json_encode($backup, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))) throw new \RuntimeException('Backup failed. No records changed.');
                $selected->remaining_qty = $after;
                $selected->save();
                // This fixes a legacy batch balance, not a physical stock loss or an invoice edit.
                app(\App\Services\StockFlowKP\StockService::class)->assertBatchBalance($stock);
                return 'Batch remainder corrected. Physical stock, invoices and movement history unchanged. Backup: '.Storage::disk('local')->path($path);
            });
            $this->info($message);
            return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
}
