<?php

namespace App\Console\Commands;

use App\Models\BgRemovalSubscription;
use Illuminate\Console\Command;

class ExpireBgRemovalSubscriptions extends Command
{
    protected $signature = 'bg-remover:expire-subscriptions';
    protected $description = 'Mark active AI Background Remover subscriptions as expired once ends_at has passed';

    public function handle(): int
    {
        $expiredCount = BgRemovalSubscription::where('status', 'active')
            ->where('ends_at', '<=', now())
            ->update(['status' => 'expired']);

        $this->info("Expired {$expiredCount} AI Background Remover subscription(s).");

        return self::SUCCESS;
    }
}

