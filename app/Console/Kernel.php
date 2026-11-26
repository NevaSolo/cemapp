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
        // Les pénalités sont aussi appliquées à l'ouverture du tableau de bord ;
        // la tâche planifiée garantit le calcul même si personne n'ouvre l'application.
        $schedule->command('credits:penalites')->dailyAt('00:30');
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
