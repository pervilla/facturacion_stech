<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use App\Models\Caja;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
class HomeController extends Controller
{
    public function index()
    {
        if (config('services.empresa.almacen_principal')) {
            $id = config('services.empresa.almacen_principal');
            $today = Carbon::now()->toDateString();
            $caja = DB::table('cajas')
                ->where('CAJ_ALMACEN', $id)
                ->whereDate('CAJ_FECHA', $today)
                ->where('CAJ_ESTADO', 1)
                ->first();
            if (!$caja) {
                $caja = Caja::create([
                    'CAJ_ALMACEN' => $id,
                    'CAJ_ESTADO' => 1,
                    'CAJ_FECHA' => $today
                ]);
            }
            Session::put([
                'almacen' =>  $caja->CAJ_ALMACEN,
                'caja' => $caja->CAJ_NRO
            ]);
        }        
        return view('home');
    }
}
