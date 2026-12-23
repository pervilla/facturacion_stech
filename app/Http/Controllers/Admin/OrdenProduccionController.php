<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\OrdenProduccion;
use App\Models\OrdenProduccionDetalle;
use App\Models\Producto;
use App\Models\Receta;
use App\Services\ProduccionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class OrdenProduccionController extends Controller
{
    public function index(Request $request)
    {
        $stats = [
            'pendientes' => OrdenProduccion::where('estado', 'PENDIENTE')->count(),
            'en_proceso' => OrdenProduccion::where('estado', 'EN_PROCESO')->count(),
            'finalizadas' => OrdenProduccion::where('estado', 'FINALIZADO')->count(),
            'anuladas' => OrdenProduccion::where('estado', 'ANULADO')->count(),
        ];

        if ($request->ajax()) {
            $query = OrdenProduccion::with(['responsable', 'almacen', 'detalles.producto', 'detalles.receta'])
                ->select('orden_produccion.*');

            if ($request->filled('estado')) {
                $query->where('estado', $request->input('estado'));
            }

            if ($request->filled('buscar')) {
                $texto = trim($request->input('buscar'));
                $query->where(function ($q) use ($texto) {
                    $q->where('orden_produccion.observaciones', 'like', "%{$texto}%")
                        ->orWhereHas('detalles.producto', fn ($qp) => $qp->where('prod_nombre', 'like', "%{$texto}%"));
                    if (ctype_digit($texto)) {
                        $q->orWhere('orden_produccion.id', (int) $texto);
                    }
                });
            }

            return DataTables::of($query)
                ->addColumn('fecha_fmt', function ($orden) {
                    return $orden->fecha ? Carbon::parse($orden->fecha)->format('d/m/Y') : '—';
                })
                ->addColumn('entrega_fmt', function ($orden) {
                    return $orden->fecha_entrega ? Carbon::parse($orden->fecha_entrega)->format('d/m/Y') : '—';
                })
                ->addColumn('almacen_nombre', function ($orden) {
                    return e($orden->almacen->alm_nombre ?? '—');
                })
                ->addColumn('productos_resumen', function ($orden) {
                    return $orden->detalles->map(function ($detalle) {
                        $nombre = $detalle->producto->prod_nombre ?? '—';

                        return '<div class="small">'.e($nombre).' <span class="text-muted">× '.
                            number_format((float) $detalle->cantidad_programada, 2).'</span></div>';
                    })->implode('');
                })
                ->editColumn('estado', function ($orden) {
                    $badges = [
                        'PENDIENTE' => 'warning',
                        'EN_PROCESO' => 'info',
                        'FINALIZADO' => 'success',
                        'ANULADO' => 'secondary',
                    ];
                    $color = $badges[$orden->estado] ?? 'secondary';
                    $label = str_replace('_', ' ', $orden->estado);

                    return '<span class="badge badge-'.$color.'">'.e($label).'</span>';
                })
                ->addColumn('responsable_nombre', function ($orden) {
                    return e($orden->responsable->name ?? '—');
                })
                ->addColumn('costo_total', function ($orden) {
                    $total = 0;
                    foreach ($orden->detalles as $detalle) {
                        if ($orden->estado === 'FINALIZADO') {
                            $total += (float) $detalle->cantidad_producida * (float) $detalle->costo_unitario;
                        } else {
                            $total += (float) $detalle->cantidad_programada * (float) ($detalle->receta->costo_estimado ?? 0);
                        }
                    }

                    return 'S/ '.number_format($total, 2);
                })
                ->addColumn('acciones', function ($orden) {
                    $btn = '<a href="'.route('admin.produccion.show', $orden->id).'" class="btn btn-sm btn-info mr-1" title="Ver / procesar"><i class="fas fa-eye"></i></a>';
                    if (in_array($orden->estado, ['PENDIENTE', 'EN_PROCESO'], true)) {
                        $btn .= '<button type="button" class="btn btn-sm btn-outline-danger btn-anular" data-id="'.$orden->id.'" title="Anular"><i class="fas fa-ban"></i></button>';
                    }

                    return $btn;
                })
                ->rawColumns(['productos_resumen', 'estado', 'acciones'])
                ->with('stats', $stats)
                ->make(true);
        }

        return view('admin.produccion.index', compact('stats'));
    }

    public function create()
    {
        $productos = Producto::has('receta')
            ->active()
            ->producibles()
            ->with(['receta.unidad.medida', 'receta.detalles.insumo', 'receta.detalles.unidad', 'unidades.medida'])
            ->orderBy('prod_nombre')
            ->get()
            ->map(function ($producto) {
                $receta = $producto->receta;
                $unidad = $receta && $receta->unidad && $receta->unidad->medida
                    ? $receta->unidad->medida->medida_nombre
                    : 'UNIDAD';

                return [
                    'prod_id' => $producto->prod_id,
                    'prod_nombre' => $producto->prod_nombre,
                    'prod_es_preparacion' => (int) $producto->prod_es_preparacion,
                    'rendimiento' => $receta ? (float) $receta->cantidad_base : 1,
                    'unidad' => $unidad,
                    'costo' => $receta ? (float) $receta->costo_estimado : 0,
                    'receta_nombre' => $receta->nombre ?? '',
                ];
            });

        $almacenes = Almacene::orderBy('alm_nombre')->get();
        $almacenDefault = session('almacen') ?: Almacene::orderBy('alm_id')->value('alm_id');

        return view('admin.produccion.create', compact('productos', 'almacenes', 'almacenDefault'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
            'fecha_entrega' => 'nullable|date|after_or_equal:fecha',
            'almacen_id' => 'nullable|exists:almacenes,alm_id',
            'observaciones' => 'nullable|string',
            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|exists:productos,prod_id',
            'detalles.*.cantidad' => 'required|numeric|min:0.01',
        ]);

        DB::beginTransaction();
        try {
            $almacenId = $request->filled('almacen_id')
                ? (int) $request->almacen_id
                : (session('almacen') ?: Almacene::orderBy('alm_id')->value('alm_id'));

            $orden = OrdenProduccion::create([
                'fecha' => $request->fecha,
                'fecha_entrega' => $request->fecha_entrega,
                'responsable_id' => Auth::id(),
                'almacen_id' => $almacenId,
                'estado' => 'PENDIENTE',
                'observaciones' => $request->observaciones,
            ]);

            foreach ($request->detalles as $detalle) {
                $receta = Receta::where('producto_id', $detalle['producto_id'])->where('activa', 1)->first();
                if (! $receta) {
                    throw new \RuntimeException('El producto seleccionado no tiene receta activa.');
                }

                OrdenProduccionDetalle::create([
                    'orden_id' => $orden->id,
                    'producto_id' => $detalle['producto_id'],
                    'receta_id' => $receta->id,
                    'cantidad_programada' => $detalle['cantidad'],
                    'cantidad_producida' => 0,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Orden de producción creada',
                'orden_id' => $orden->id,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error: '.$e->getMessage()], 500);
        }
    }

    public function show(Request $request, $id)
    {
        $orden = OrdenProduccion::with([
            'detalles.producto',
            'detalles.receta.unidad.medida',
            'responsable',
            'almacen',
        ])->findOrFail($id);

        $almacenes = Almacene::orderBy('alm_nombre')->get();
        $almacenDefault = $request->filled('almacen_id')
            ? (int) $request->almacen_id
            : ($orden->almacen_id ?: session('almacen') ?: Almacene::orderBy('alm_id')->value('alm_id'));

        $preview = null;
        $previewError = null;
        if (in_array($orden->estado, ['PENDIENTE', 'EN_PROCESO'], true)) {
            try {
                $preview = (new ProduccionService())->previsualizarOrden($orden, $almacenDefault);
            } catch (\Throwable $e) {
                $previewError = $e->getMessage();
            }
        }

        $movimientos = collect();
        if ($orden->estado === 'FINALIZADO') {
            $movimientos = DB::table('produccion_movimientos as m')
                ->leftJoin('productos as p', 'p.prod_id', '=', 'm.producto_id')
                ->where('m.orden_id', $orden->id)
                ->orderBy('m.id')
                ->get(['m.*', 'p.prod_nombre']);
        }

        return view('admin.produccion.show', compact(
            'orden',
            'almacenes',
            'almacenDefault',
            'preview',
            'previewError',
            'movimientos'
        ));
    }

    public function iniciar($id)
    {
        $orden = OrdenProduccion::findOrFail($id);

        if ($orden->estado !== 'PENDIENTE') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se puede iniciar una orden pendiente.',
            ], 422);
        }

        $orden->update(['estado' => 'EN_PROCESO']);

        return response()->json(['success' => true, 'message' => 'Orden marcada como en proceso.']);
    }

    public function anular($id)
    {
        $orden = OrdenProduccion::findOrFail($id);

        if (! in_array($orden->estado, ['PENDIENTE', 'EN_PROCESO'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Solo se puede anular una orden pendiente o en proceso.',
            ], 422);
        }

        $orden->update(['estado' => 'ANULADO']);

        return response()->json(['success' => true, 'message' => 'Orden anulada.']);
    }

    public function producir(Request $request)
    {
        $request->validate([
            'orden_id' => 'required|integer|exists:orden_produccion,id',
            'almacen_id' => 'nullable|integer|exists:almacenes,alm_id',
            'cantidades_producidas' => 'nullable|array',
            'cantidades_producidas.*' => 'nullable|numeric|min:0.0001',
        ]);

        DB::beginTransaction();
        try {
            $orden = OrdenProduccion::with(['detalles.producto', 'detalles.receta'])
                ->lockForUpdate()
                ->findOrFail($request->orden_id);

            if ($orden->estado === 'FINALIZADO') {
                throw new \RuntimeException('La orden ya fue finalizada.');
            }
            if ($orden->estado === 'ANULADO') {
                throw new \RuntimeException('La orden está anulada.');
            }

            $almacenId = $request->filled('almacen_id')
                ? (int) $request->almacen_id
                : ($orden->almacen_id ?: null);

            $cantidades = array_filter(
                $request->input('cantidades_producidas', []),
                fn ($valor) => $valor !== null && $valor !== ''
            );

            $servicio = new ProduccionService();
            $resultado = $servicio->producirOrden($orden, $almacenId, $cantidades);

            $orden->almacen_id = $almacenId ?: $orden->almacen_id;
            $orden->estado = 'FINALIZADO';
            $orden->save();

            DB::commit();

            $idsOrden = $orden->detalles->pluck('producto_id')->map(fn ($id) => (int) $id)->all();
            $extras = collect($resultado['producidos'])
                ->reject(fn ($p) => in_array((int) $p['producto_id'], $idsOrden, true))
                ->map(fn ($p) => number_format($p['cantidad'], 2).' '.$p['nombre'])
                ->unique()
                ->implode(', ');

            $mensaje = 'Producción registrada y stock actualizado.';
            if ($extras !== '') {
                $mensaje .= ' Se produjo además: '.$extras.'.';
            }

            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'resultado' => $resultado,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error: '.$e->getMessage()], 500);
        }
    }
}
