<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Request;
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
        // Compartir variable de tema con todas las vistas
        \View::composer('*', function ($view) {
            $theme = 'tienda'; // tema por defecto
            if (\Request::is('pasteleria*')) {
                $theme = 'pasteleria';
            }
            $view->with('theme', $theme);
            $view->with('layout', 'layouts.' . $theme);
        });
    }
}
