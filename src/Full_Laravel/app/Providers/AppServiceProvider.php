<?php

namespace App\Providers;

use App\Support\Satellite\PalmDetector;
use App\Support\Satellite\TileSource;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TileSource::class, fn () => TileSource::fromConfig());
        $this->app->bind(PalmDetector::class, fn () => PalmDetector::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // `php artisan serve` on Windows drops TEMP, so PHP has nowhere to put uploads (the claim proof).
        if (PHP_OS_FAMILY === 'Windows' && $this->app->runningInConsole()) {
            ServeCommand::$passthroughVariables = [...ServeCommand::$passthroughVariables, 'TEMP', 'TMP'];
        }
    }
}
