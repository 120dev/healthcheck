<?php

namespace Gao\Healthcheck;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class HealthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/config/healthcheck.php',
            'healthcheck'
        );
    }

    public function boot(): void
    {
        // Publication de la config :
        //   php artisan vendor:publish --tag=healthcheck-config
        $this->publishes([
            __DIR__ . '/config/healthcheck.php' => config_path('healthcheck.php'),
        ], 'healthcheck-config');

        // Enregistrement de la route — sans throttle, sans auth
        Route::withoutMiddleware('throttle')
            ->get(
                config('healthcheck.path', '/health'),
                [HealthController::class, 'check']
            )
            ->name('healthcheck');
    }
}

