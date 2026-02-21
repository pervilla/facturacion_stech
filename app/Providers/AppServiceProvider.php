<?php

namespace App\Providers;

use App\Models\Almacene;
use App\Services\EntidadService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register()
    {
        $this->app->bind(EntidadService::class, function ($app) {
            return new EntidadService;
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
            $view->with('layout', 'layouts.'.$theme);
        });

        // Compartir almacenes con el navbar de AdminLTE
        \View::composer(['vendor.adminlte.partials.navbar.navbar', 'adminlte::partials.navbar.navbar'], function ($view) {

            if (Auth::check()) {
                $almacenes_navbar = Almacene::join('almacen_user', 'almacen_user.alm_id', '=', 'almacenes.alm_id')
                    ->where('almacen_user.id_user', '=', Auth::user()->id)
                    ->where('almacenes.alm_estado', 1)
                    ->select('almacenes.*')
                    ->get();

                $idAlmacenActual = session('almacen');

                // Si no hay almacén en sesión pero tiene acceso a alguno, seleccionamos el primero
                if (! $idAlmacenActual && $almacenes_navbar->count() > 0) {
                    $primerAlmacen = $almacenes_navbar->first();
                    session(['almacen' => $primerAlmacen->alm_id]);
                    $idAlmacenActual = $primerAlmacen->alm_id;
                }

                $almacen_actual = $almacenes_navbar->firstWhere('alm_id', $idAlmacenActual);

                $view->with('almacenes_navbar', $almacenes_navbar);
                $view->with('almacen_actual', $almacen_actual);
            }
        });

    }
}
