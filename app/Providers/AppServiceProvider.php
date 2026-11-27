<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Compteurs de relances calculés une seule fois par requête (cloche, menu, tableau de bord)
        $this->app->scoped(\App\Services\Recouvrement::class);
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // MySQL 5.7 : index limités en taille avec utf8mb4
        Schema::defaultStringLength(191);

        Paginator::useBootstrapFive();

        // @ar($montant)  -> 1 250 000,00 Ar
        Blade::directive('ar', fn ($e) => '<?php echo e(\App\Support\Format::ariary(' . $e . ')); ?>');
        // @datefr($date) -> 26/11/2026
        Blade::directive('datefr', fn ($e) => '<?php echo e(\App\Support\Format::date(' . $e . ')); ?>');
    }
}
