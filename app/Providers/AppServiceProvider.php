<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\EntidadService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register()
    {
        $this->app->bind(EntidadService::class, function ($app) {
            return new EntidadService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
