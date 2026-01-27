<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\RecetaDetalle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class RecetaController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Receta::with('producto')->select('recetas.*');

            return DataTables::of($query)
                ->addColumn('producto_nombre', function ($receta) {
                    $producto = $receta->producto ? $receta->producto->prod_nombre : 'Sin Producto';
                    $unidad = $receta->unidad && $receta->unidad->medida ? ' ('.$receta->unidad->medida->medida_nombre.')' : '';
                    return $producto . $unidad;
                })
                ->addColumn('costo_estimado', function ($receta) {
                    return 'S/ ' . number_format($receta->costo_estimado, 4);
                })
                ->addColumn('acciones', function ($receta) {
                    $btn = '<a href="'.route('admin.recetas.edit', $receta->id).'" class="btn btn-sm btn-primary mr-1"><i class="fas fa-edit"></i></a>';
                    // $btn .= '<button onclick="eliminar('.$receta->id.')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>';
                    return $btn;
                })
                ->rawColumns(['acciones'])
                ->make(true);
        }

        return view('admin.recetas.index');
    }

    public function create()
    {
        // Productos que pueden tener receta (Productos finales)
        // Podríamos filtrar solo los que NO tienen receta aun, o permitir multiples.
        // Por ahora cargamos todos los activos.
        $productos = Producto::active()->get();
        return view('admin.recetas.create', compact('productos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos,prod_id',
            'nombre' => 'required|string',
            'cantidad_base' => 'required|numeric|min:0.01',
            'unidad_id' => 'required|exists:producto_unidades,prod_unidad_id',
            'detalles' => 'required|array|min:1',
            'detalles.*.insumo_id' => 'required|exists:productos,prod_id',
            'detalles.*.unidad_id' => 'required|exists:producto_unidades,prod_unidad_id',
            'detalles.*.cantidad' => 'required|numeric|min:0.0001',
        ]);

        DB::beginTransaction();
        try {
            $receta = Receta::create([
                'producto_id' => $request->producto_id,
                'nombre' => $request->nombre,
                'cantidad_base' => $request->cantidad_base,
                'unidad_id' => $request->unidad_id,
                'descripcion' => $request->descripcion,
                'activa' => 1
            ]);

            foreach ($request->detalles as $detalle) {
                RecetaDetalle::create([
                    'receta_id' => $receta->id,
                    'insumo_id' => $detalle['insumo_id'],
                    'unidad_id' => $detalle['unidad_id'],
                    'cantidad' => $detalle['cantidad']
                ]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Receta creada correctamente']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function edit($id)
    {
        // Cargar receta con detalles, y dentro de detalles el insumo con sus unidades y medidas
        $receta = Receta::with([
            'producto.unidades.medida',       // Cargar unidades del producto final recetado
            'detalles.insumo.unidades.medida', // Cargar unidades del insumo para el select
            'detalles.unidad.medida'             // Cargar unidad seleccionada
        ])->findOrFail($id);
        
        $productos = Producto::active()->get();
        return view('admin.recetas.edit', compact('receta', 'productos'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos,prod_id',
            'nombre' => 'required|string',
            'cantidad_base' => 'required|numeric|min:0.01',
            'unidad_id' => 'required|exists:producto_unidades,prod_unidad_id',
            'detalles' => 'required|array|min:1',
        ]);

        DB::beginTransaction();
        try {
            $receta = Receta::findOrFail($id);
            $receta->update([
                'producto_id' => $request->producto_id,
                'nombre' => $request->nombre,
                'cantidad_base' => $request->cantidad_base,
                'unidad_id' => $request->unidad_id,
                'descripcion' => $request->descripcion
            ]);

            // Sincronizar detalles: Borrar anteriores y crear nuevos (más simple que actualizar uno por uno)
            $receta->detalles()->delete();

            foreach ($request->detalles as $detalle) {
                RecetaDetalle::create([
                    'receta_id' => $receta->id,
                    'insumo_id' => $detalle['insumo_id'],
                    'unidad_id' => $detalle['unidad_id'],
                    'cantidad' => $detalle['cantidad']
                ]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Receta actualizada correctamente']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
