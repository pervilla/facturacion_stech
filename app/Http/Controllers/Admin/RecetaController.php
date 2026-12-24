<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Receta;
use App\Models\RecetaDetalle;
use App\Models\RecetaHistorial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class RecetaController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Receta::with(['producto', 'unidad.medida', 'detalles.insumo', 'detalles.unidad.medida'])
                ->select('recetas.*');

            if ($request->filled('tipo')) {
                if ($request->input('tipo') === 'preparacion') {
                    $query->whereHas('producto', fn ($q) => $q->where('prod_es_preparacion', 1));
                } elseif ($request->input('tipo') === 'producto') {
                    $query->whereHas('producto', fn ($q) => $q->where('prod_es_insumo', 0));
                }
            }

            if ($request->filled('estado')) {
                $query->where('activa', $request->input('estado') === 'activa' ? 1 : 0);
            }

            if ($request->filled('buscar')) {
                $texto = trim($request->input('buscar'));
                $query->where(function ($q) use ($texto) {
                    $q->where('recetas.nombre', 'like', "%{$texto}%")
                        ->orWhereHas('producto', fn ($qp) => $qp->where('prod_nombre', 'like', "%{$texto}%"));
                });
            }

            return DataTables::of($query)
                ->addColumn('producto_nombre', function ($receta) {
                    return $receta->producto ? e($receta->producto->prod_nombre) : 'Sin Producto';
                })
                ->addColumn('tipo', function ($receta) {
                    if (! $receta->producto) {
                        return '<span class="badge badge-secondary">—</span>';
                    }
                    if ((int) $receta->producto->prod_es_preparacion === 1) {
                        return '<span class="badge badge-info">Preparación</span>';
                    }

                    return '<span class="badge badge-primary">Producto final</span>';
                })
                ->addColumn('rendimiento', function ($receta) {
                    $unidad = $receta->unidad && $receta->unidad->medida
                        ? $receta->unidad->medida->medida_nombre
                        : '—';

                    return number_format((float) $receta->cantidad_base, 2).' '.e($unidad);
                })
                ->addColumn('costo_lote', function ($receta) {
                    $lote = (float) $receta->costo_estimado * (float) $receta->cantidad_base;

                    return 'S/ '.number_format($lote, 2);
                })
                ->addColumn('costo_unitario', function ($receta) {
                    $costo = (float) $receta->costo_estimado;
                    $decimales = ($costo > 0 && $costo < 0.01) ? 6 : 4;

                    return 'S/ '.number_format($costo, $decimales);
                })
                ->addColumn('estado', function ($receta) {
                    return $receta->activa
                        ? '<span class="badge badge-success">Activa</span>'
                        : '<span class="badge badge-secondary">Inactiva</span>';
                })
                ->addColumn('detalles', function ($receta) {
                    return $receta->detalles->map(function ($detalle) {
                        $unidad = $detalle->unidad;
                        $factor = $unidad ? ((float) $unidad->factor_conversion ?: 1) : 1;
                        $costoBase = $detalle->insumo ? $detalle->insumo->costoBaseEstimado() : 0;

                        return [
                            'insumo' => $detalle->insumo->prod_nombre ?? '—',
                            'preparacion' => (int) ($detalle->insumo->prod_es_preparacion ?? 0) === 1,
                            'cantidad' => (float) $detalle->cantidad,
                            'unidad' => $unidad && $unidad->medida ? $unidad->medida->medida_nombre : '—',
                            'costo_unitario' => round($costoBase * $factor, 6),
                        ];
                    })->all();
                })
                ->addColumn('acciones', function ($receta) {
                    $btn = '<a href="'.route('admin.recetas.edit', $receta->id).'" class="btn btn-sm btn-primary mr-1" title="Editar"><i class="fas fa-edit"></i></a>';
                    $btn .= '<button type="button" class="btn btn-sm btn-outline-secondary mr-1 btn-duplicar" data-id="'.$receta->id.'" title="Duplicar"><i class="fas fa-copy"></i></button>';
                    $btn .= '<button type="button" class="btn btn-sm btn-outline-danger btn-eliminar" data-id="'.$receta->id.'" data-nombre="'.e($receta->nombre).'" title="Eliminar"><i class="fas fa-trash"></i></button>';

                    return $btn;
                })
                ->rawColumns(['tipo', 'estado', 'acciones'])
                ->make(true);
        }

        $stats = [
            'total' => Receta::count(),
            'activas' => Receta::where('activa', 1)->count(),
            'preparaciones' => Receta::whereHas('producto', fn ($q) => $q->where('prod_es_preparacion', 1))->count(),
            'productos' => Receta::whereHas('producto', fn ($q) => $q->where('prod_es_insumo', 0))->count(),
        ];

        return view('admin.recetas.index', compact('stats'));
    }

    public function create()
    {
        // Productos que pueden tener receta (Productos finales)
        // Podríamos filtrar solo los que NO tienen receta aun, o permitir multiples.
        // Por ahora cargamos todos los activos.
        $productos = Producto::active()->producibles()->get();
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

        $error = $this->validarDatosReceta($request);
        if ($error) {
            return $error;
        }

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

        foreach ($receta->detalles as $detalle) {
            if ($detalle->insumo) {
                $detalle->insumo->setAttribute('costo_base_calculado', round($detalle->insumo->costoBaseEstimado(), 6));
            }
        }

        $productos = Producto::active()->producibles()->get();
        $unidadBase = optional($receta->producto)->unidades
            ?->first(fn ($u) => abs((float) $u->factor_conversion - 1) < 0.00001);
        $historial = RecetaHistorial::where('receta_id', $receta->id)
            ->orderByDesc('version')
            ->get();

        return view('admin.recetas.edit', compact('receta', 'productos', 'historial', 'unidadBase'));
    }

    public function update(Request $request, $id)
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

        $activa = (int) $request->input('activa', 1) ? 1 : 0;
        $error = $this->validarDatosReceta($request, (int) $id, $activa);
        if ($error) {
            return $error;
        }

        DB::beginTransaction();
        try {
            $receta = Receta::with('detalles')->findOrFail($id);
            $versionAnterior = (int) ($receta->version ?: 1);

            RecetaHistorial::create([
                'receta_id' => $receta->id,
                'producto_id' => $receta->producto_id,
                'version' => $versionAnterior,
                'usuario_id' => auth()->id(),
                'created_at' => now(),
                'snapshot' => [
                    'nombre' => $receta->nombre,
                    'cantidad_base' => $receta->cantidad_base,
                    'unidad_id' => $receta->unidad_id,
                    'descripcion' => $receta->descripcion,
                    'activa' => $receta->activa,
                    'detalles' => $receta->detalles->map(fn ($d) => [
                        'insumo_id' => $d->insumo_id,
                        'unidad_id' => $d->unidad_id,
                        'cantidad' => $d->cantidad,
                    ])->all(),
                ],
            ]);

            $receta->update([
                'producto_id' => $request->producto_id,
                'nombre' => $request->nombre,
                'cantidad_base' => $request->cantidad_base,
                'unidad_id' => $request->unidad_id,
                'descripcion' => $request->descripcion,
                'activa' => $activa,
                'version' => $versionAnterior + 1,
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

    public function duplicar($id)
    {
        $original = Receta::with('detalles')->findOrFail($id);

        $copia = DB::transaction(function () use ($original) {
            $copia = Receta::create([
                'producto_id' => $original->producto_id,
                'nombre' => $original->nombre.' (copia)',
                'cantidad_base' => $original->cantidad_base,
                'unidad_id' => $original->unidad_id,
                'descripcion' => $original->descripcion,
                'activa' => 0,
            ]);

            foreach ($original->detalles as $detalle) {
                RecetaDetalle::create([
                    'receta_id' => $copia->id,
                    'insumo_id' => $detalle->insumo_id,
                    'unidad_id' => $detalle->unidad_id,
                    'cantidad' => $detalle->cantidad,
                ]);
            }

            return $copia;
        });

        return redirect()
            ->route('admin.recetas.edit', $copia->id)
            ->with('success', 'Receta duplicada como inactiva. Ajusta el producto o ingredientes y actívala cuando esté lista.');
    }

    private function validarDatosReceta(Request $request, ?int $ignorarRecetaId = null, int $activa = 1)
    {
        $productoFinal = Producto::where('prod_id', $request->producto_id)->first();
        $esProducible = $productoFinal && (
            (int) $productoFinal->prod_es_insumo === 0
            || (int) $productoFinal->prod_es_preparacion === 1
        );
        if (! $esProducible) {
            return response()->json([
                'success' => false,
                'message' => 'El producto final debe ser un producto terminado o una preparación (semi-elaborado).',
            ], 422);
        }

        $unidadFinalValida = ProductoUnidad::where('prod_unidad_id', $request->unidad_id)
            ->where('prod_id', $request->producto_id)
            ->exists();
        if (! $unidadFinalValida) {
            return response()->json([
                'success' => false,
                'message' => 'La unidad de rendimiento no corresponde al producto final seleccionado.',
            ], 422);
        }

        if ($activa === 1) {
            $duplicada = Receta::where('producto_id', $request->producto_id)
                ->where('activa', 1)
                ->when($ignorarRecetaId, fn ($q) => $q->where('id', '!=', $ignorarRecetaId))
                ->exists();
            if ($duplicada) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe una receta activa para este producto.',
                ], 422);
            }
        }

        foreach ($request->detalles as $detalle) {
            $insumo = Producto::where('prod_id', $detalle['insumo_id'])->first();
            if (! $insumo || (int) $insumo->prod_es_insumo !== 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Uno de los ingredientes seleccionados no es un insumo o preparación válida.',
                ], 422);
            }

            $unidadValida = ProductoUnidad::where('prod_unidad_id', $detalle['unidad_id'])
                ->where('prod_id', $detalle['insumo_id'])
                ->exists();
            if (! $unidadValida) {
                return response()->json([
                    'success' => false,
                    'message' => 'La unidad de un ingrediente no corresponde a ese insumo.',
                ], 422);
            }
        }

        if ($this->creaCiclo($request->producto_id, collect($request->detalles)->pluck('insumo_id')->all(), $ignorarRecetaId)) {
            return response()->json([
                'success' => false,
                'message' => 'La receta genera una dependencia circular entre preparaciones.',
            ], 422);
        }

        return null;
    }

    private function creaCiclo($productoId, array $insumosDirectos, ?int $ignorarRecetaId): bool
    {
        $grafo = [];
        $recetas = Receta::with('detalles')
            ->where('activa', 1)
            ->when($ignorarRecetaId, fn ($q) => $q->where('id', '!=', $ignorarRecetaId))
            ->get();

        foreach ($recetas as $receta) {
            $grafo[(int) $receta->producto_id] = $receta->detalles
                ->pluck('insumo_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $visitados = [];
        $alcanzaProducto = function ($nodo) use (&$alcanzaProducto, &$visitados, $grafo, $productoId) {
            $nodo = (int) $nodo;
            if ($nodo === (int) $productoId) {
                return true;
            }
            if (isset($visitados[$nodo])) {
                return false;
            }
            $visitados[$nodo] = true;
            foreach ($grafo[$nodo] ?? [] as $hijo) {
                if ($alcanzaProducto($hijo)) {
                    return true;
                }
            }

            return false;
        };

        foreach ($insumosDirectos as $insumoId) {
            if ($alcanzaProducto($insumoId)) {
                return true;
            }
        }

        return false;
    }

    public function destroy($id)
    {
        $receta = Receta::findOrFail($id);

        if (\App\Models\OrdenProduccionDetalle::where('receta_id', $receta->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar: existen órdenes de producción que usan esta receta.',
            ], 422);
        }

        DB::transaction(function () use ($receta) {
            $receta->detalles()->delete();
            $receta->delete();
        });

        return response()->json(['success' => true, 'message' => 'Receta eliminada correctamente']);
    }
}
