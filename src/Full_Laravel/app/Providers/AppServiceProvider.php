<?php

namespace App\Providers;

use App\Support\Satellite\PalmDetector;
use App\Support\Satellite\TileSource;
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
        //
    }
}
