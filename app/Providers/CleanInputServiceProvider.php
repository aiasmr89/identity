<?php

namespace App\Providers;

use App\Services\CleanInputService;
use Illuminate\Support\ServiceProvider;

class CleanInputServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(CleanInputService::class, function ($app) {
            return new CleanInputService();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
