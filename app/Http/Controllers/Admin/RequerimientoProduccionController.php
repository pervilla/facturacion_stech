<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\OrdenProduccion;
use App\Models\OrdenProduccionDetalle;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\RequerimientoProduccion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class RequerimientoProduccionController extends Controller
{
    public function index(Request $request)
    {
        $base = RequerimientoProduccion::query();
        if (Auth::user()->hasRole('vendedor')) {
            $base->where('usuario_id', Auth::id());
        }

        $stats = [
            'pendientes' => (clone $base)->where('estado', 'PENDIENTE')->count(),
            'aprobados' => (clone $base)->where('estado', 'APROBADO')->count(),
            'consolidados' => (clone $base)->where('estado', 'CONSOLIDADO')->count(),
            'otros' => (clone $base)->whereIn('estado', ['RECHAZADO', 'ANULADO'])->count(),
        ];

        if ($request->ajax()) {
            $query = (clone $base)
                ->with(['producto', 'usuario', 'almacen'])
                ->select('requerimientos_produccion.*');

            if ($request->filled('estado')) {
                $query->where('requerimientos_produccion.estado', $request->input('estado'));
            }

            if ($request->filled('buscar')) {
                $texto = trim($request->input('buscar'));
                $query->where(function ($q) use ($texto) {
                    $q->where('requerimientos_produccion.observaciones', 'like', "%{$texto}%")
                        ->orWhereHas('producto', fn ($qp) => $qp->where('prod_nombre', 'like', "%{$texto}%"));
                    if (ctype_digit($texto)) {
                        $q->orWhere('requerimientos_produccion.id', (int) $texto);
                    }
                });
            }

            return DataTables::of($query)
                ->addColumn('producto_nombre', function ($row) {
                    $nombre = e($row->producto->prod_nombre ?? '—');
                    if ($row->producto && (int) $row->producto->prod_es_preparacion === 1) {
                        $nombre .= ' <span class="badge badge-info">Preparación</span>';
                    }
                    if ($row->origen === 'TIENDA') {
                        $nombre .= ' <span class="badge badge-dark">Tienda</span>';
                    }

                    return $nombre;
                })
                ->addColumn('cantidad_fmt', function ($row) {
                    $cantidad = (float) $row->cantidad;
                    $atendida = (float) ($row->cantidad_atendida ?? 0);
                    $pendiente = max(0, $cantidad - $atendida);
                    $html = number_format($cantidad, 2);

                    if ($atendida > 0 || in_array($row->estado, ['PARCIAL', 'ENTREGADO'], true)) {
                        $html .= '<br><small class="text-muted">Atendido: '.number_format($atendida, 2)
                            .' | Pendiente: '.number_format($pendiente, 2).'</small>';
                    }

                    return $html;
                })
                ->addColumn('usuario_nombre', function ($row) {
                    return e($row->usuario->name ?? '—');
                })
                ->addColumn('almacen_nombre', function ($row) {
                    return e($row->almacen->alm_nombre ?? '—');
                })
                ->editColumn('estado', function ($row) {
                    $badges = [
                        'PENDIENTE' => 'warning',
                        'APROBADO' => 'info',
                        'RECHAZADO' => 'danger',
                        'CONSOLIDADO' => 'success',
                        'PARCIAL' => 'warning',
                        'CERRADO' => 'secondary',
                        'ENTREGADO' => 'primary',
                        'ANULADO' => 'secondary',
                    ];
                    $color = $badges[$row->estado] ?? 'secondary';
                    $estado = e((string) $row->estado);

                    return "<span class='badge badge-$color'>{$estado}</span>";
                })
                ->addColumn('estado_codigo', function ($row) {
                    return $row->estado;
                })
                ->addColumn('fecha_fmt', function ($row) {
                    return $row->created_at ? Carbon::parse($row->created_at)->format('d/m/Y H:i') : '—';
                })
                ->addColumn('acciones', function ($row) {
                    $btn = '';
                    $canManage = Auth::user()->can('produccion.gestionar');

                    if ($canManage && $row->estado === 'PENDIENTE') {
                        $btn .= '<button type="button" class="btn btn-sm btn-success mr-1 btn-aprobar" data-id="'.$row->id.'" title="Aprobar"><i class="fas fa-check"></i></button>';
                        $btn .= '<button type="button" class="btn btn-sm btn-danger mr-1 btn-rechazar" data-id="'.$row->id.'" title="Rechazar"><i class="fas fa-times"></i></button>';
                    }

                    if ($canManage && $row->estado === 'APROBADO') {
                        $btn .= '<button type="button" class="btn btn-sm btn-success mr-1 btn-consolidar-uno" data-id="'.$row->id.'" title="Consolidar y generar orden de producción"><i class="fas fa-industry"></i></button>';
                        $btn .= '<button type="button" class="btn btn-sm btn-outline-secondary mr-1 btn-anular-req" data-id="'.$row->id.'" title="Anular"><i class="fas fa-ban"></i></button>';
                    }

                    if ($canManage && $row->estado === 'PARCIAL') {
                        $btn .= '<button type="button" class="btn btn-sm btn-warning mr-1 btn-reprogramar-parcial" data-id="'.$row->id.'" title="Reprogramar cantidad pendiente"><i class="fas fa-redo"></i></button>';
                    }

                    if ($row->estado === 'CONSOLIDADO' && $row->orden_produccion_id) {
                        $btn .= '<a href="'.route('admin.produccion.show', $row->orden_produccion_id).'" class="btn btn-sm btn-outline-primary" title="Ver orden de producción"><i class="fas fa-industry"></i> Orden #'.$row->orden_produccion_id.'</a>';
                    }

                    return $btn;
                })
                ->rawColumns(['producto_nombre', 'cantidad_fmt', 'estado', 'acciones'])
                ->with('stats', $stats)
                ->make(true);
        }

        $productos = Producto::has('receta')->active()->producibles()->orderBy('prod_nombre')->get();
        $almacenes = Auth::user()->almacenes;

        return view('admin.requerimientos.index', compact('productos', 'almacenes', 'stats'));
    }

    public function create()
    {
        $productos = Producto::has('receta')->active()->producibles()->orderBy('prod_nombre')->get();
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
            'detalles.*.observaciones' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $almacen = Almacene::find($request->almacen_id);
            $empresaId = $almacen->empresa_id ?? null;

            foreach ($request->detalles as $detalle) {
                RequerimientoProduccion::create([
                    'empresa_id' => $empresaId,
                    'producto_id' => $detalle['producto_id'],
                    'cantidad' => $detalle['cantidad'],
                    'almacen_id' => $request->almacen_id,
                    'usuario_id' => Auth::id(),
                    'estado' => 'PENDIENTE',
                    'observaciones' => $detalle['observaciones'] ?? null,
                ]);
            }

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Requerimientos creados exitosamente']);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error: '.$e->getMessage()], 500);
        }
    }

    public function consolidar(Request $request)
    {
        if (! Auth::user()->can('produccion.gestionar')) {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para esta acción'], 403);
        }

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:requerimientos_produccion,id',
        ]);

        DB::beginTransaction();
        try {
            $requerimientos = RequerimientoProduccion::whereIn('id', $request->ids)
                ->whereIn('estado', ['APROBADO', 'PENDIENTE'])
                ->lockForUpdate()
                ->get();

            if ($requerimientos->isEmpty()) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'No hay requerimientos válidos seleccionados',
                ], 400);
            }

            $ordenesCreadas = [];
            $tallerId = Almacene::tallerId();

            foreach ($requerimientos->groupBy(fn ($r) => (int) ($r->almacen_id ?: 0)) as $almacenDestinoId => $items) {
                $almacenDestinoId = $almacenDestinoId ?: $tallerId;
                $almacenDestino = Almacene::find($almacenDestinoId);

                $consolidado = $items->groupBy('producto_id')->map(fn ($grupo) => $grupo->sum('cantidad'));

                $orden = OrdenProduccion::create([
                    'fecha' => now()->toDateString(),
                    'fecha_entrega' => null,
                    'responsable_id' => Auth::id(),
                    'almacen_id' => $tallerId,
                    'almacen_destino_id' => $almacenDestinoId,
                    'estado' => 'PENDIENTE',
                    'observaciones' => 'Consolidado de requerimientos: #'.$items->pluck('id')->implode(', #')
                        .($almacenDestino ? ' | Destino: '.$almacenDestino->alm_nombre : ''),
                ]);

                foreach ($consolidado as $productoId => $cantidadTotal) {
                    $receta = Receta::where('producto_id', $productoId)->where('activa', 1)->first();
                    if (! $receta) {
                        $nombre = Producto::find($productoId)->prod_nombre ?? 'Producto '.$productoId;
                        throw new \RuntimeException("El producto {$nombre} no tiene receta activa.");
                    }

                    OrdenProduccionDetalle::create([
                        'orden_id' => $orden->id,
                        'producto_id' => $productoId,
                        'receta_id' => $receta->id,
                        'cantidad_programada' => $cantidadTotal,
                        'cantidad_producida' => 0,
                    ]);
                }

                RequerimientoProduccion::whereIn('id', $items->pluck('id'))->update([
                    'estado' => 'CONSOLIDADO',
                    'orden_produccion_id' => $orden->id,
                ]);

                $ordenesCreadas[] = $orden->id;
            }

            DB::commit();

            $mensaje = count($ordenesCreadas) === 1
                ? 'Orden de producción #'.$ordenesCreadas[0].' creada exitosamente.'
                : 'Órdenes de producción creadas: #'.implode(', #', $ordenesCreadas).'.';

            return response()->json(['success' => true, 'message' => $mensaje]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error: '.$e->getMessage()], 500);
        }
    }

    public function reprogramarParcial($id)
    {
        if (! Auth::user()->can('produccion.gestionar')) {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para esta acción'], 403);
        }

        try {
            $nuevo = DB::transaction(function () use ($id) {
                $req = RequerimientoProduccion::lockForUpdate()->findOrFail($id);
                if ($req->estado !== 'PARCIAL') {
                    throw new \RuntimeException('Solo se puede reprogramar un requerimiento parcial.');
                }

                $pendiente = round((float) $req->cantidad - (float) $req->cantidad_atendida, 2);
                if ($pendiente <= 0) {
                    throw new \RuntimeException('El requerimiento no tiene cantidad pendiente.');
                }

                $nuevo = RequerimientoProduccion::create([
                    'empresa_id' => $req->empresa_id,
                    'producto_id' => $req->producto_id,
                    'cantidad' => $pendiente,
                    'cantidad_atendida' => 0,
                    'almacen_id' => $req->almacen_id,
                    'usuario_id' => $req->usuario_id,
                    'estado' => 'APROBADO',
                    'origen' => $req->origen,
                    'observaciones' => 'Reposición parcial del requerimiento #'.$req->id,
                ]);

                $req->update(['estado' => 'CERRADO']);

                return $nuevo;
            });

            return response()->json([
                'success' => true,
                'message' => 'Cantidad pendiente reprogramada en el requerimiento #'.$nuevo->id.'.',
                'nuevo_id' => $nuevo->id,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function cambiarEstado(Request $request, $id)
    {
        if (! Auth::user()->can('produccion.gestionar')) {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para esta acción'], 403);
        }

        $requerimiento = RequerimientoProduccion::findOrFail($id);
        $request->validate(['estado' => 'required|in:APROBADO,RECHAZADO,ANULADO']);

        $estadoActual = $requerimiento->estado;

        if (! in_array($estadoActual, ['PENDIENTE', 'APROBADO'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'El requerimiento ya fue procesado y no puede cambiar de estado.',
            ], 422);
        }

        if ($request->estado === 'APROBADO' && $estadoActual !== 'PENDIENTE') {
            return response()->json([
                'success' => false,
                'message' => 'Solo un requerimiento pendiente puede aprobarse.',
            ], 422);
        }

        $requerimiento->update(['estado' => $request->estado]);

        return response()->json(['success' => true, 'message' => 'Estado actualizado a '.$request->estado]);
    }
}
