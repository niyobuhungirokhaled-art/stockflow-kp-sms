<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class UpdateSubscriptionStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscription:update-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update subscription status for trials and active plans that have expired';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting subscription status update...');

        // 1. Handle Expired Trials
        $expiredTrials = \App\Models\Subscription::where('status', 'trial')
            ->where('trial_ends_at', '<', now())
            ->update(['status' => 'expired']);

        $this->info("Updated {$expiredTrials} expired trials.");

        // 2. Handle Expired Active Subscriptions
        $expiredActive = \App\Models\Subscription::where('status', 'active')
            ->where('end_date', '<', now())
            ->update(['status' => 'expired']);

        $this->info("Updated {$expiredActive} expired active subscriptions.");

        $this->info('Subscription status update completed successfully.');
    }
}
