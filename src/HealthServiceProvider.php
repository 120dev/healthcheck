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

        // La route est enregistrée dans le groupe "api" (préfixe + middleware)
        // pour s'intégrer exactement comme les routes de routes/api.php.
        Route::middleware('api')
            ->prefix('api')
            ->withoutMiddleware('throttle')
            ->get(
                config('healthcheck.path', '/health'),
                [HealthController::class, 'check']
            )
            ->name('healthcheck');
    }
}

