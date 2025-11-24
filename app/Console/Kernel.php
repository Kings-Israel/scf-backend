<?php

namespace App\Console;
use App\Jobs\CheckPasswordExpiry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        $schedule->job(CheckPasswordExpiry::class)->dailyAt('08:00');

        $schedule->command('app:database-backup')
            ->daily()
            ->at('11:00')
            ->onFailure(function () {
                \Log::error('Database backup failed at ' . now());
            })
            ->onSuccess(function () {
                \Log::info('Database backup completed successfully at ' . now());
            });
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
