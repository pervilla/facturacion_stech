<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\Comprobante;
use App\Models\OrdenProduccion;
use App\Models\OrdenProduccionDetalle;
use App\Models\Producto;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use App\Models\Receta;
use App\Models\RequerimientoProduccion;
use App\Services\ProduccionService;
use App\Services\TrasladoService;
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
            $query = OrdenProduccion::with(['responsable', 'almacen', 'almacenDestino', 'traslado', 'detalles.producto', 'detalles.receta'])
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
                    $html = e($orden->almacen->alm_nombre ?? '-');

                    if ($orden->almacen_destino_id) {
                        $html .= ' <i class="fas fa-arrow-right text-muted mx-1"></i> '.e($orden->almacenDestino->alm_nombre ?? '-');
                        if ($orden->traslado_id) {
                            $html .= ' <span class="badge badge-success">Enviado</span>';
                        } elseif ($orden->estado === 'FINALIZADO') {
                            $html .= ' <span class="badge badge-warning">Pendiente envio</span>';
                        }
                    }

                    return $html;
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
                ->rawColumns(['almacen_nombre', 'productos_resumen', 'estado', 'acciones'])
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
        $almacenDefault = Almacene::tallerId();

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
                : Almacene::tallerId();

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
            'almacenDestino',
            'traslado',
        ])->findOrFail($id);

        $almacenes = Almacene::orderBy('alm_nombre')->get();
        $almacenDefault = $orden->almacen_destino_id
            ? ($orden->almacen_id ?: Almacene::tallerId())
            : ($request->filled('almacen_id')
                ? (int) $request->almacen_id
                : ($orden->almacen_id ?: session('almacen') ?: Almacene::orderBy('alm_id')->value('alm_id')));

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

    public function anular(Request $request, $id)
    {
        $orden = OrdenProduccion::with(['detalles.producto', 'detalles.receta'])->findOrFail($id);
        $motivo = trim((string) $request->input('motivo', ''));

        if (in_array($orden->estado, ['PENDIENTE', 'EN_PROCESO'], true)) {
            $orden->update([
                'estado' => 'ANULADO',
                'motivo_anulacion' => $motivo ?: null,
                'anulado_por' => Auth::id(),
                'anulado_at' => now(),
            ]);

            return response()->json(['success' => true, 'message' => 'Orden anulada.']);
        }

        if ($orden->estado === 'ANULADO') {
            return response()->json(['success' => false, 'message' => 'La orden ya está anulada.'], 422);
        }

        if ($orden->estado !== 'FINALIZADO') {
            return response()->json(['success' => false, 'message' => 'No se puede anular la orden en su estado actual.'], 422);
        }

        if ($orden->traslado_id) {
            return response()->json([
                'success' => false,
                'message' => 'La orden ya fue enviada a tienda. Debe registrar una devolución en lugar de anularla.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $movimientos = DB::table('produccion_movimientos')
                ->where('orden_id', $orden->id)
                ->orderByDesc('id')
                ->get();

            foreach ($movimientos as $mov) {
                $prodId = (int) $mov->producto_id;
                $almId = (int) ($mov->almacen_id ?: $orden->almacen_id);
                $cantidad = (float) $mov->cantidad;

                if ($cantidad <= 0) {
                    continue;
                }

                $producto = Producto::find($prodId);
                if (! $producto) {
                    continue;
                }

                if ($mov->tipo === 'produccion') {
                    ProductoAlmacen::decrementarSaldo($prodId, $almId, $cantidad);
                } elseif ($mov->tipo === 'consumo' && (int) $producto->prod_maneja_stock === 1) {
                    ProductoAlmacen::incrementarSaldo($prodId, $almId, $cantidad);
                }
            }

            $orden->update([
                'estado' => 'ANULADO',
                'motivo_anulacion' => $motivo ?: 'Anulación de orden finalizada',
                'anulado_por' => Auth::id(),
                'anulado_at' => now(),
            ]);

            RequerimientoProduccion::where('orden_produccion_id', $orden->id)
                ->update([
                    'estado' => 'APROBADO',
                    'cantidad_atendida' => 0,
                    'orden_produccion_id' => null,
                ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Orden anulada. Se revirtieron insumos, preparaciones y stock del producto terminado.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error: '.$e->getMessage()], 500);
        }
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

            $almacenId = $orden->almacen_destino_id
                ? (int) ($orden->almacen_id ?: Almacene::tallerId())
                : ($request->filled('almacen_id')
                    ? (int) $request->almacen_id
                    : ($orden->almacen_id ?: null));

            $cantidades = array_filter(
                $request->input('cantidades_producidas', []),
                fn ($valor) => $valor !== null && $valor !== ''
            );

            $servicio = new ProduccionService();
            $resultado = $servicio->producirOrden($orden, $almacenId, $cantidades);

            $orden->almacen_id = $almacenId ?: $orden->almacen_id;
            $orden->estado = 'FINALIZADO';
            $orden->save();

            if ($orden->almacen_destino_id && (int) $orden->almacen_destino_id === (int) $almacenId) {
                $this->atenderRequerimientosOrden($orden);
            }

            DB::commit();

            $idsOrden = $orden->detalles->pluck('producto_id')->map(fn ($id) => (int) $id)->all();
            $extras = collect($resultado['producidos'])
                ->reject(fn ($p) => in_array((int) $p['producto_id'], $idsOrden, true))
                ->groupBy('producto_id')
                ->map(fn ($grupo) => number_format((float) $grupo->sum('cantidad'), 2).' '.$grupo->first()['nombre'])
                ->implode(', ');

            $mensaje = 'Producci�n registrada y stock actualizado.';
            if ($extras !== '') {
                $mensaje .= ' Se produjo adem�s: '.$extras.'.';
            }
            if ($orden->almacen_destino_id && (int) $orden->almacen_destino_id !== (int) $almacenId) {
                $mensaje .= ' El producto terminado queda en el almac�n de producci�n; usa "Enviar a tienda" para transferirlo.';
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

    public function enviarTienda($id, TrasladoService $trasladoService)
    {
        $orden = OrdenProduccion::with([
            'detalles.producto.unidades',
            'detalles.receta.unidad.medida',
            'almacen',
            'almacenDestino',
        ])->findOrFail($id);

        if ($orden->estado !== 'FINALIZADO') {
            return response()->json(['success' => false, 'message' => 'Solo se puede enviar una orden finalizada.'], 422);
        }
        if ($orden->traslado_id) {
            return response()->json(['success' => false, 'message' => 'La orden ya fue enviada a la tienda.'], 422);
        }
        if (! $orden->almacen_destino_id) {
            return response()->json(['success' => false, 'message' => 'La orden no tiene tienda destino.'], 422);
        }
        if ((int) $orden->almacen_destino_id === (int) $orden->almacen_id) {
            return response()->json(['success' => false, 'message' => 'El destino es el mismo almacén de producción; no requiere traslado.'], 422);
        }

        $origen = Almacene::find($orden->almacen_id);
        $destino = Almacene::find($orden->almacen_destino_id);
        if (! $origen || ! $destino) {
            return response()->json(['success' => false, 'message' => 'El almacén de origen o destino no existe.'], 422);
        }

        $detalles = [];
        foreach ($orden->detalles as $detalle) {
            $cantidadProducida = (float) $detalle->cantidad_producida;
            if ($cantidadProducida <= 0) {
                continue;
            }

            $producto = $detalle->producto;
            if (! $producto) {
                continue;
            }

            $unidadBase = $producto->unidades->first(function ($u) {
                return abs((float) $u->factor_conversion - 1) < 0.00001;
            }) ?? $producto->unidades->sortBy('factor_conversion')->first();

            if (! $unidadBase) {
                return response()->json([
                    'success' => false,
                    'message' => 'El producto '.$producto->prod_nombre.' no tiene unidades configuradas.',
                ], 422);
            }

            $factorReceta = 1;
            $receta = $detalle->receta ?: Receta::where('producto_id', $producto->prod_id)->where('activa', 1)->first();
            if ($receta && $receta->unidad_id) {
                $unidadReceta = ProductoUnidad::find($receta->unidad_id);
                $factorReceta = $unidadReceta ? ((float) $unidadReceta->factor_conversion ?: 1) : 1;
            }

            $cantidadBase = (float) round($cantidadProducida * $factorReceta, 4);
            if ($cantidadBase <= 0) {
                continue;
            }

            $factorBase = (float) $unidadBase->factor_conversion ?: 1;
            $detalles[] = [
                'producto_id' => $producto->prod_id,
                'unidad_id' => $unidadBase->prod_unidad_id,
                'cantidad' => round($cantidadBase / $factorBase, 4),
            ];
        }

        if (empty($detalles)) {
            return response()->json(['success' => false, 'message' => 'La orden no tiene productos producidos para enviar.'], 422);
        }

        DB::beginTransaction();
        try {
            $traslado = $trasladoService->registrar([
                'fecha' => now()->toDateString(),
                'almacen_origen_id' => $origen->alm_id,
                'almacen_destino_id' => $destino->alm_id,
                'usuario_id' => Auth::id(),
                'observaciones' => 'Entrega orden de producción #'.$orden->id.' a '.$destino->alm_nombre,
                'generar_guia' => true,
                'enviar_guia_sunat' => true,
            ], $detalles);

            $orden->update(['traslado_id' => $traslado->id]);
            $this->atenderRequerimientosOrden($orden);

            DB::commit();

            try {
                $usuarios = RequerimientoProduccion::where('orden_produccion_id', $orden->id)
                    ->pluck('usuario_id')->filter()->unique();
                foreach (\App\Models\User::whereIn('id', $usuarios)->get() as $destinatario) {
                    $destinatario->notify(new \App\Notifications\NotificacionInterna(
                        'Producto enviado a tienda',
                        'La orden de producción #'.$orden->id.' fue enviada a '.$destino->alm_nombre.'.',
                        route('admin.pedidos-produccion.historial')
                    ));
                }
            } catch (\Throwable $e) {
                \Log::warning('No se pudo notificar envío a tienda: '.$e->getMessage());
            }

            $guia = Comprobante::where('observaciones', 'GUIA DE TRASLADO ENTRE SEDES #'.$traslado->id)
                ->orderByDesc('id')
                ->first();
            $mensaje = 'Producto enviado a tienda. Traslado #'.$traslado->id;
            if ($guia) {
                $mensaje .= ' y guía '.$guia->serie.'-'.$guia->numero;
            }
            $mensaje .= ' generados.';
            if ($origen->empresa_id && $destino->empresa_id
                && (int) $origen->empresa_id !== (int) $destino->empresa_id) {
                $mensaje .= ' Se generó también la factura de venta intercompany.';
            }

            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'traslado_id' => $traslado->id,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Error: '.$e->getMessage()], 500);
        }
    }

    private function atenderRequerimientosOrden(OrdenProduccion $orden): void
    {
        $detalles = $orden->detalles ?: $orden->detalles()->get();

        foreach ($detalles as $detalle) {
            $restante = max(0.0, (float) $detalle->cantidad_producida);
            if ($restante <= 0) {
                continue;
            }

            $requerimientos = RequerimientoProduccion::where('orden_produccion_id', $orden->id)
                ->where('producto_id', $detalle->producto_id)
                ->where('estado', '!=', 'ANULADO')
                ->orderBy('id')
                ->get();

            foreach ($requerimientos as $requerimiento) {
                if ($restante <= 0) {
                    break;
                }

                $cantidad = (float) $requerimiento->cantidad;
                $atendida = (float) ($requerimiento->cantidad_atendida ?? 0);
                $pendiente = max(0.0, $cantidad - $atendida);
                if ($pendiente <= 0.0001) {
                    if ($requerimiento->estado !== 'ENTREGADO') {
                        $requerimiento->update(['estado' => 'ENTREGADO']);
                    }
                    continue;
                }

                $atender = min($pendiente, $restante);
                $nuevaAtendida = min($cantidad, $atendida + $atender);
                $estado = ($nuevaAtendida + 0.0001 >= $cantidad)
                    ? 'ENTREGADO'
                    : ($nuevaAtendida > 0 ? 'PARCIAL' : $requerimiento->estado);

                $requerimiento->update([
                    'cantidad_atendida' => $nuevaAtendida,
                    'estado' => $estado,
                ]);

                $restante -= $atender;
            }
        }
    }
}
