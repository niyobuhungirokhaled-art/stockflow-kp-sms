<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('leads:send-follow-ups')->everyMinute()->withoutOverlapping();
        $schedule->command('expenses:recognize-prepaid')->dailyAt('00:15')->withoutOverlapping();
        $schedule->command('stock:audit')->dailyAt('06:00')->withoutOverlapping();
        $schedule->command('subscription:update-status')->daily();
        $schedule->command('purchases:check-due')->dailyAt('08:00');
        $schedule->command('housekeeping:generate-daily')->hourly()->withoutOverlapping();
        $schedule->command('businesses:clean-deleted')->daily();
        $schedule->command('inventory:cleanup-image-imports')->hourly()->withoutOverlapping();
        $schedule->command('bg-remover:expire-subscriptions')->hourly()->withoutOverlapping();
        $schedule->command('bg-remover:cleanup-files')->hourly()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
