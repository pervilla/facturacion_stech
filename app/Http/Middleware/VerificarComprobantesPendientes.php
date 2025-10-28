<?php

namespace App\Http\Middleware;

use App\Models\Comprobante;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class VerificarComprobantesPendientes
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Solo verificar en rutas del admin y si el usuario está autenticado
        if ($request->is('admin/*') && auth()->check()) {
            $comprobantesPendientes = $this->obtenerComprobantesPendientes();
            
            if ($comprobantesPendientes > 0) {
                View::share('comprobantes_pendientes_sunat', $comprobantesPendientes);
            }
        }

        return $next($request);
    }

    /**
     * Obtener el número de comprobantes pendientes de envío a SUNAT
     */
    private function obtenerComprobantesPendientes(): int
    {
        try {
            return Comprobante::whereIn('tipo_documento_id', [1, 3]) // Solo facturas y boletas
                ->where('eliminado', 0)
                ->where('anulado', 0)
                ->where('fecha_de_emision', '>=', now()->subDays(7)) // Solo últimos 7 días
                ->where(function ($query) {
                    $query->where('enviado_sunat', '!=', 1)
                          ->orWhere('estado_sunat', '!=', 1)
                          ->orWhereNull('enviado_sunat')
                          ->orWhereNull('estado_sunat');
                })
                ->count();
        } catch (\Exception $e) {
            // En caso de error, no mostrar notificación
            return 0;
        }
    }
}
