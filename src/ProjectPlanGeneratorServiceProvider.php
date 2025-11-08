<?php

namespace SMMahfujurRahman\ProjectPlanGenerator;

use Illuminate\Support\ServiceProvider;

class ProjectPlanGeneratorServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Merge configuration
        $this->mergeConfigFrom(
            __DIR__.'/../config/projectplanner.php',
            'projectplanner'
        );

        // Register PdfService
        $this->app->singleton(\SMMahfujurRahman\ProjectPlanGenerator\Services\PdfService::class, function ($app) {
            return new \SMMahfujurRahman\ProjectPlanGenerator\Services\PdfService();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Check if package is enabled
        if (!config('projectplanner.enabled', true)) {
            return;
        }

        // Load routes only if enabled
        if (config('projectplanner.route.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'projectplanner');

        // Publishing configuration
        if ($this->app->runningInConsole()) {
            // Register commands
            $this->commands([
                \SMMahfujurRahman\ProjectPlanGenerator\Console\PublishCommand::class,
            ]);

            // Publish config (this goes to Laravel project)
            $this->publishes([
                __DIR__.'/../config/projectplanner.php' => config_path('projectplanner.php'),
            ], 'projectplanner-config');

            // Publish assets to public directory
            $this->publishes([
                __DIR__.'/../resources/assets' => public_path('vendor/projectplanner'),
            ], 'projectplanner-assets');

            // Publish everything
            $this->publishes([
                __DIR__.'/../config/projectplanner.php' => config_path('projectplanner.php'),
                __DIR__.'/../resources/assets' => public_path('vendor/projectplanner'),
            ], 'projectplanner');
        }
    }
}
