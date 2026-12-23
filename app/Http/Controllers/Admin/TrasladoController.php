<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\Producto;
use App\Models\Traslado;
use App\Services\TrasladoService;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class TrasladoController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Traslado::with(['origen', 'destino_almacen', 'usuario'])->select('traslados.*');

            return DataTables::of($query)
                ->addColumn('origen_nombre', function ($traslado) {
                    return $traslado->origen ? $traslado->origen->alm_nombre : '-';
                })
                ->addColumn('destino_nombre', function ($traslado) {
                    return $traslado->destino_almacen ? $traslado->destino_almacen->alm_nombre : '-';
                })
                ->addColumn('usuario_nombre', function ($traslado) {
                    return $traslado->usuario ? $traslado->usuario->name : '-';
                })
                ->addColumn('acciones', function ($traslado) {
                    $btn = '<a href="'.route('admin.traslados.show', $traslado->id).'" class="btn btn-sm btn-info mr-1"><i class="fas fa-eye"></i></a>';

                    return $btn;
                })
                ->rawColumns(['acciones'])
                ->make(true);
        }

        return view('admin.traslados.index');
    }

    public function create()
    {
        $almacenes = Almacene::all();
        $productos = Producto::active()->get();

        return view('admin.traslados.create', compact('almacenes', 'productos'));
    }

    public function store(Request $request, TrasladoService $trasladoService)
    {
        $request->validate([
            'fecha' => 'required|date',
            'almacen_origen_id' => 'required|exists:almacenes,alm_id',
            'almacen_destino_id' => 'required|exists:almacenes,alm_id|different:almacen_origen_id',
            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|exists:productos,prod_id',
            'detalles.*.unidad_id' => 'required|exists:producto_unidades,prod_unidad_id',
            'detalles.*.cantidad' => 'required|numeric|min:0.0001',
        ]);

        try {
            $traslado = $trasladoService->registrar([
                'fecha' => $request->fecha,
                'almacen_origen_id' => $request->almacen_origen_id,
                'almacen_destino_id' => $request->almacen_destino_id,
                'observaciones' => $request->observaciones,
            ], $request->detalles);

            return response()->json([
                'success' => true,
                'message' => 'Traslado realizado con éxito',
                'traslado_id' => $traslado->id,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: '.$e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        $traslado = Traslado::with(['origen', 'destino_almacen', 'usuario', 'detalles.producto', 'detalles.unidad.medida'])
            ->findOrFail($id);

        return view('admin.traslados.show', compact('traslado'));
    }
}
