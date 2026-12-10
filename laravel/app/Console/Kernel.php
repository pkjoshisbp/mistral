<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\ResyncFaqsToQdrant::class,
        \App\Console\Commands\PaypalCaptureOrder::class,
        \App\Console\Commands\ResendUnopenedEmails::class,
        \App\Console\Commands\SendScheduledEmailCampaigns::class,
        \App\Console\Commands\SyncWhatsappTemplates::class,
        \App\Console\Commands\RunWidgetWebSocketServer::class,
        \App\Console\Commands\CheckVastAiConnectivity::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('email:resend-unopened')->hourly();
        $schedule->command('email:send-scheduled')->everyMinute();
        $schedule->command('whatsapp:sync-templates')->dailyAt('02:00')->withoutOverlapping();
        $schedule->command('credits:scan-expiry --days=7')->dailyAt('01:30')->withoutOverlapping();
        $schedule->command('credits:scan-thresholds')->dailyAt('08:30')->withoutOverlapping();
        $schedule->command('ai-quality:scan --hours=24')->dailyAt('07:30')->withoutOverlapping();
        $schedule->command('ai-qwen:observe --limit=10')->everyFiveMinutes()->withoutOverlapping(10)->runInBackground();
        $schedule->command('vastai:check-connectivity')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('debug-logs:prune --days=15')->dailyAt('03:00')->withoutOverlapping();
        $schedule->command('shopify:offline-tokens refresh')->dailyAt('04:15')->withoutOverlapping();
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
