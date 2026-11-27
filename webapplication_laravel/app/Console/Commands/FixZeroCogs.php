<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SaleItem;
use App\Models\PurchaseItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class FixZeroCogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fix-zero-cogs {--dry-run : Only show what would be fixed}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Identify and fix sale items with 0 total cost using product buy price and purchase history';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');

        $saleItems = SaleItem::where('total_cost', 0)
            ->where('subtotal', '>', 0)
            ->with(['sale', 'product'])
            ->get();

        if ($saleItems->isEmpty()) {
            $this->info('No sale items with 0 COGS found.');
            return;
        }

        $this->info("Found {$saleItems->count()} sale items with 0 COGS.");

        $fixedCount = 0;
        $totalCorrection = 0;

        foreach ($saleItems as $item) {
            $productId = $item->product_id;
            $businessId = $item->sale->business_id;

            // Try to find last purchase price
            $cost = PurchaseItem::where('product_id', $productId)
                ->where('business_id', $businessId)
                ->orderBy('created_at', 'desc')
                ->value('buy_price');

            // Fallback to product buy_price
            if ($cost === null || $cost == 0) {
                $cost = (float) $item->product->buy_price;
            }

            if ($cost > 0) {
                $totalCost = $cost * $item->quantity;
                $profit = $item->subtotal - $totalCost;

                if ($dryRun) {
                    $this->line("Would fix Item ID: {$item->id} | Product: {$item->product->name} | New Cost: {$totalCost} | New Profit: {$profit}");
                } else {
                    $item->update([
                        'cost_price' => $cost,
                        'total_cost' => $totalCost,
                        'profit_amount' => $profit,
                    ]);
                }

                $fixedCount++;
                $totalCorrection += $totalCost;
            } else {
                $this->warn("Could not find cost for Item ID: {$item->id} | Product: {$item->product->name}");
            }
        }

        if ($dryRun) {
            $this->info("Dry run completed. Would fix {$fixedCount} items.");
        } else {
            $this->info("Completed. Fixed {$fixedCount} items with total COGS correction of {$totalCorrection}.");
        }
    }
}
