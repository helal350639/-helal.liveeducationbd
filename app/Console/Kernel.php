<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\SampleTask::class,
        \App\Console\Commands\MonitorCircularSources::class,
    ];

    protected function schedule(Schedule $schedule)
    {
        $schedule->command('sample:run')->everyMinute();
        $schedule->command('email:send-scheduled')->everyMinute()->withoutOverlapping();
        $schedule->command('circulars:monitor')->everyFifteenMinutes()->withoutOverlapping();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
