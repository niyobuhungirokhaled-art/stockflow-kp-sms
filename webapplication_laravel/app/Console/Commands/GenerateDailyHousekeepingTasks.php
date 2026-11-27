<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Services\Hotel\HousekeepingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateDailyHousekeepingTasks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'housekeeping:generate-daily';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate daily stayover housekeeping tasks for active guest check-ins across enabled businesses';

    /**
     * Execute the console command.
     */
    public function handle(HousekeepingService $housekeepingService): int
    {
        $this->info('Starting daily housekeeping task generation...');

        $businesses = Business::where('enable_housekeeping', true)->get();
        $totalCreated = 0;

        foreach ($businesses as $business) {
            $settings = $business->settings;
            if ($settings && isset($settings->hk_auto_daily_task) && !$settings->hk_auto_daily_task) {
                continue;
            }

            $count = $housekeepingService->generateStayoverTasksForToday($business);
            $totalCreated += $count;
            if ($count > 0) {
                $this->info("Generated {$count} stayover tasks for business ID {$business->id} ({$business->name}).");
            }
        }

        $this->info("Daily housekeeping task generation completed. Total tasks generated: {$totalCreated}.");
        return Command::SUCCESS;
    }
}
