<?php

namespace App\Console\Commands;

use App\Models\Purchase;
use App\Notifications\UnpaidPurchaseNotification;
use Illuminate\Console\Command;

class CheckOverduePurchases extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'purchases:check-due';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Checks for unpaid purchases near or past their due dates and notifies business owners';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = now()->toDateString();
        
        // Find purchases with due amounts
        $duePurchases = Purchase::with(['supplier', 'business.owner'])
            ->where('due_amount', '>', 0)
            ->get();

        $count = 0;
        foreach ($duePurchases as $purchase) {
            // Determine due date (explicitly set, or falls back to 30 days from purchase date)
            $dueDate = $purchase->due_date ? $purchase->due_date->toDateString() : $purchase->purchase_date->addDays(30)->toDateString();

            // We only notify if the due date is today or has passed
            if ($today >= $dueDate) {
                $owner = $purchase->business->owner ?? null;
                if ($owner) {
                    $owner->notify(new UnpaidPurchaseNotification($purchase));
                    $count++;
                }
            }
        }

        $this->info("Checked and notified for {$count} due purchases.");
    }
}
