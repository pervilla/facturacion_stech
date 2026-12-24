<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Almacene;
use App\Models\AlmacenUser;
use App\Models\User;
use Carbon\Carbon;
use App\Models\Caja;
use Yajra\DataTables\Datatables;
use Illuminate\Support\Str;

class AlmacenController extends Controller
{
    public function index()
    {
        $empresas = \App\Models\Empresa::all();
        return view('admin.almacen.locales.index', compact('empresas'));
    }
    public function list()
    {
        $categoria = Almacene::with('empresa')->get();
        return DataTables::of($categoria)
            ->addColumn('empresa_nombre', function($row){
                return $row->empresa->empresa ?? 'SIN EMPRESA';
            })
            ->toJson();
    }
    public function store(Request $request)
    {
        Almacene::updateOrCreate(
            [
                'alm_id' => $request->alm_id
            ],
            [
                'empresa_id' => $request->empresa_id,
                'alm_nombre' => Str::upper($request->alm_nombre),
                'alm_direccion' => $request->alm_direccion,
                'alm_encargado' => $request->alm_encargado,
                'alm_telefono' => $request->alm_telefono,
                'alm_principal' => $request->alm_principal,
                'alm_estado' => $request->alm_estado,
                'alm_color' => $request->alm_color,
                'codigo_establecimiento' => $request->codigo_establecimiento,
                'ubigeo' => $request->ubigeo
            ]
        );
    }

    public function listUser()
    {
        $empresas = \App\Models\Empresa::with(['almacenes' => function($q) {
            $q->where('alm_estado', 1)->orderBy('alm_nombre');
        }])->get();
        
        $usuarios = User::orderBy('name')->get();
        
        return view('admin.almacen.users.index', compact('empresas', 'usuarios'));
    }

    public function listUserAlm(Request $request)
    {
        $userId = $request->user_id;
        
        $almacenesAsignados = AlmacenUser::where('id_user', $userId)
            ->pluck('alm_id')
            ->toArray();
        
        $empresas = \App\Models\Empresa::with(['almacenes' => function($q) {
            $q->where('alm_estado', 1);
        }])->get();
        
        return response()->json([
            'almacenes_asignados' => $almacenesAsignados,
            'empresas' => $empresas
        ]);
    }

    public function storeUser(Request $request)
    {
        $existe = AlmacenUser::where('alm_id', $request->alm_id)
            ->where('id_user', $request->user_id)
            ->exists();
        
        if ($existe) {
            AlmacenUser::where('alm_id', $request->alm_id)
                ->where('id_user', $request->user_id)
                ->delete();
            return response()->json(['action' => 'removed', 'message' => 'Acceso removido']);
        } else {
            AlmacenUser::create([
                'alm_id' => $request->alm_id,
                'id_user' => $request->user_id
            ]);
            return response()->json(['action' => 'added', 'message' => 'Acceso concedido']);
        }
    }

    /**
     * Asignar acceso completo a todos los almacenes de una empresa
     */
    public function asignarEmpresaCompleta(Request $request)
    {
        $empresaId = $request->empresa_id;
        $userId = $request->user_id;
        
        $almacenes = Almacene::where('empresa_id', $empresaId)
            ->where('alm_estado', 1)
            ->pluck('alm_id');
        
        foreach ($almacenes as $almId) {
            AlmacenUser::firstOrCreate([
                'alm_id' => $almId,
                'id_user' => $userId
            ]);
        }
        
        return response()->json(['success' => true, 'message' => 'Acceso completo a la empresa asignado']);
    }
}
