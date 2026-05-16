<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Caja;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class HomeController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        // Obtenemos el almacén configurado por defecto en la empresa
        $configAlmacenId = config('services.empresa.almacen_principal');
        $id = null;

        // 1. Si el usuario tiene acceso al almacén principal de la empresa, lo usamos
        if ($configAlmacenId && $user->tieneAccesoAlmacen($configAlmacenId)) {
            $id = $configAlmacenId;
        } else {
            // 2. Si no, buscamos el almacén principal marcado para el usuario o el primero que tenga asignado
            $almacen = $user->almacenPrincipalMarcado() ?? $user->almacenPrincipal();
            if ($almacen) {
                $id = $almacen->alm_id;
            } elseif ($configAlmacenId) {
                // 3. Fallback al principal de la empresa si no tiene ninguno asignado (comportamiento original)
                $id = $configAlmacenId;
            }
        }

        if ($id) {
            $today = Carbon::now()->toDateString();
            $caja = Caja::where('CAJ_ALMACEN', $id)
                ->whereDate('CAJ_FECHA', $today)
                ->where('CAJ_ESTADO', 1)
                ->first();
            
            if (! $caja) {
                $caja = Caja::create([
                    'CAJ_ALMACEN' => $id,
                    'CAJ_ESTADO' => 1,
                    'CAJ_FECHA' => $today,
                ]);
            }
            
            Session::put([
                'almacen' => $caja->CAJ_ALMACEN,
                'caja' => $caja->CAJ_NRO,
            ]);
        }
        // Si el usuario es administrador, muestra la pantalla avanzada
        if ($user->hasAnyRole(['admin', 'Administrador'])) {
            return view('home');
        }

        // Para cualquier otro rol, muestra la vista con opciones básicas (ventas)
        return view('home-user');
    }
}
