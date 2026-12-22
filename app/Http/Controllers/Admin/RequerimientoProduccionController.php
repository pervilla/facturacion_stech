<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RequerimientoProduccion;
use Illuminate\Http\Request;

use App\Models\Producto;
use App\Models\Almacene;
use App\Models\OrdenProduccion;
use App\Models\OrdenProduccionDetalle;
use App\Models\Receta;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class RequerimientoProduccionController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = RequerimientoProduccion::with(['producto', 'usuario', 'almacen'])
                ->select('requerimientos_produccion.*');

            // Si es vendedor, solo ve sus requerimientos
            if (Auth::user()->hasRole('vendedor')) {
                $query->where('usuario_id', Auth::id());
            }

            return DataTables::of($query)
                ->addColumn('producto_nombre', function ($row) {
                    return $row->producto ? $row->producto->prod_nombre : '-';
                })
                ->addColumn('usuario_nombre', function ($row) {
                    return $row->usuario ? $row->usuario->name : '-';
                })
                ->addColumn('almacen_nombre', function ($row) {
                    return $row->almacen ? $row->almacen->alm_nombre : '-';
                })
                ->editColumn('estado', function ($row) {
                    $badges = [
                        'PENDIENTE' => 'warning',
                        'APROBADO' => 'info',
                        'RECHAZADO' => 'danger',
                        'CONSOLIDADO' => 'success',
                        'ANULADO' => 'secondary'
                    ];
                    $color = $badges[$row->estado] ?? 'secondary';
                    return "<span class='badge badge-$color'>{$row->estado}</span>";
                })
                ->addColumn('acciones', function ($row) {
                    $btn = '';
                    if ($row->estado == 'PENDIENTE') {
                        if (Auth::user()->can('produccion.gestionar')) {
                            $btn .= '<button type="button" class="btn btn-sm btn-success mr-1 btn-aprobar" data-id="'.$row->id.'" title="Aprobar"><i class="fas fa-check"></i></button>';
                            $btn .= '<button type="button" class="btn btn-sm btn-danger mr-1 btn-rechazar" data-id="'.$row->id.'" title="Rechazar"><i class="fas fa-times"></i></button>';
                        }
                    }
                    return $btn;
                })
                ->rawColumns(['estado', 'acciones'])
                ->make(true);
        }

        $productos = Producto::has('receta')->active()->get();
        $almacenes = Auth::user()->almacenes;

        return view('admin.requerimientos.index', compact('productos', 'almacenes'));
    }

    public function create()
    {
        $productos = Producto::has('receta')->active()->get();
        $almacenes = Auth::user()->almacenes;
        return view('admin.requerimientos.create', compact('productos', 'almacenes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'almacen_id' => 'required|exists:almacenes,alm_id',
            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|exists:productos,prod_id',
            'detalles.*.cantidad' => 'required|numeric|min:0.01',
        ]);

        DB::beginTransaction();
        try {
            foreach ($request->detalles as $detalle) {
                RequerimientoProduccion::create([
                    'producto_id' => $detalle['producto_id'],
                    'cantidad' => $detalle['cantidad'],
                    'almacen_id' => $request->almacen_id,
                    'usuario_id' => Auth::id(),
                    'estado' => 'PENDIENTE',
                    'observaciones' => $detalle['observaciones'] ?? null
                ]);
            }
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Requerimientos creados exitosamente']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function consolidar(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:requerimientos_produccion,id'
        ]);

        $requerimientos = RequerimientoProduccion::whereIn('id', $request->ids)
            ->whereIn('estado', ['APROBADO', 'PENDIENTE'])
            ->get();

        if ($requerimientos->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No hay requerimientos válidos seleccionados'], 400);
        }

        DB::beginTransaction();
        try {
            // Agrupar por producto
            $consolidado = $requerimientos->groupBy('producto_id')->map(function ($items) {
                return $items->sum('cantidad');
            });

            // Crear la Orden de Producción
            $orden = OrdenProduccion::create([
                'fecha' => now(),
                'responsable_id' => Auth::id(),
                'estado' => 'PENDIENTE',
                'observaciones' => 'Consolidado de requerimientos IDs: ' . implode(', ', $request->ids)
            ]);

            foreach ($consolidado as $productoId => $cantidadTotal) {
                $receta = Receta::where('producto_id', $productoId)->where('activa', 1)->first();
                
                OrdenProduccionDetalle::create([
                    'orden_id' => $orden->id,
                    'producto_id' => $productoId,
                    'receta_id' => $receta ? $receta->id : null,
                    'cantidad_programada' => $cantidadTotal,
                    'cantidad_producida' => 0
                ]);
            }

            // Actualizar requerimientos (Aprobar si estaban pendientes y marcar como consolidado)
            RequerimientoProduccion::whereIn('id', $request->ids)->update([
                'estado' => 'CONSOLIDADO',
                'orden_produccion_id' => $orden->id
            ]);

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Orden de producción #' . $orden->id . ' creada exitosamente']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function cambiarEstado(Request $request, $id)
    {
        if (!Auth::user()->can('produccion.gestionar')) {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para esta acción'], 403);
        }

        $requerimiento = RequerimientoProduccion::findOrFail($id);
        $request->validate(['estado' => 'required|in:APROBADO,RECHAZADO,ANULADO']);

        $requerimiento->update(['estado' => $request->estado]);

        return response()->json(['success' => true, 'message' => 'Estado actualizado a ' . $request->estado]);
    }
}
