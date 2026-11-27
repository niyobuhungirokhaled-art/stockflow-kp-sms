<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanDeletedBusinesses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'businesses:clean-deleted';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Permanently deletes businesses that have been scheduled for deletion and their 7-day grace period has passed.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $businesses = \App\Models\Business::whereNotNull('scheduled_for_deletion_at')
            ->where('scheduled_for_deletion_at', '<=', now())
            ->get();

        if ($businesses->isEmpty()) {
            $this->info('No businesses scheduled for deletion at this time.');
            return;
        }

        foreach ($businesses as $business) {
            $businessId = $business->id;
            
            // Due to constraints, deleting the business directly might fail if there are restricting constraints.
            // But if constraints are cascade, it will delete everything.
            // However, some tables might have restrict constraints. Let's wrap in transaction.
            try {
                \Illuminate\Support\Facades\DB::transaction(function () use ($business) {
                    $business->delete();
                });
                
                $this->info("Successfully deleted business ID: {$businessId}");
                \Illuminate\Support\Facades\Log::info("Permanently deleted business ID: {$businessId}");
            } catch (\Exception $e) {
                $this->error("Failed to delete business ID: {$businessId}. Error: " . $e->getMessage());
                \Illuminate\Support\Facades\Log::error("Failed to delete business ID: {$businessId}", ['error' => $e->getMessage()]);
            }
        }
        
        $this->info('Cleanup completed.');
    }
}
