<?php

namespace Calema\ScheduleEngine;

use Illuminate\Support\ServiceProvider;
use Calema\ScheduleEngine\Services\ScheduleService;

class ScheduleEngineServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/schedule-engine.php',
            'schedule-engine'
        );

        // Register ScheduleService as singleton
        $this->app->singleton(ScheduleService::class, function ($app) {
            return new ScheduleService();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Load routes
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'schedule-engine');

        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        // Publish config
        $this->publishes([
            __DIR__.'/../config/schedule-engine.php' => config_path('schedule-engine.php'),
        ], 'schedule-engine-config');

        // Publish views
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/schedule-engine'),
        ], 'schedule-engine-views');

        // Publish migrations
        $this->publishes([
            __DIR__.'/Database/Migrations' => database_path('migrations'),
        ], 'schedule-engine-migrations');
    }
}
