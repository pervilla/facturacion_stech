<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\Comprobante;
use App\Models\Inventario;
use App\Models\InventarioDetalle;
use App\Models\Item;
use App\Models\Producto;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use App\Models\SerNum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class InventarioController extends Controller
{
    /**
     * Mostrar lista de inventarios
     */
    public function index()
    {
        $almacenes = Auth::user()->almacenes;

        return view('admin.inventario.index', compact('almacenes'));
    }

    /**
     * DataTable para lista de inventarios
     */
    public function list(Request $request)
    {
        try {
            // Versión muy simple para debugging
            $inventarios = Inventario::all();

            Log::info('Inventarios encontrados: '.$inventarios->count());

            // Aplicar filtros manualmente
            if ($request->filled('almacen_id')) {
                $inventarios = $inventarios->where('alm_id', $request->almacen_id);
            }

            if ($request->filled('estado')) {
                $inventarios = $inventarios->where('estado', $request->estado);
            }

            return DataTables::of($inventarios)
                ->addColumn('almacen_nombre', function ($inventario) {
                    try {
                        $almacen = Almacene::find($inventario->alm_id);

                        return $almacen ? $almacen->alm_nombre : 'N/A';
                    } catch (\Exception $e) {
                        return 'Error';
                    }
                })
                ->addColumn('usuario_nombre', function ($inventario) {
                    try {
                        $usuario = \App\Models\User::find($inventario->usuario_id);

                        return $usuario ? $usuario->name : 'N/A';
                    } catch (\Exception $e) {
                        return 'Error';
                    }
                })
                ->addColumn('progreso', function ($inventario) {
                    try {
                        $porcentaje = $inventario->porcentaje_avance ?? 0;
                        $clase = $porcentaje == 100 ? 'success' : ($porcentaje > 50 ? 'warning' : 'info');

                        return "<div class='progress' style='height: 20px;'>
                            <div class='progress-bar bg-{$clase}' style='width: {$porcentaje}%'>
                                {$porcentaje}%
                            </div>
                        </div>";
                    } catch (\Exception $e) {
                        return '0%';
                    }
                })
                ->addColumn('estado_badge', function ($inventario) {
                    $badges = [
                        'en_proceso' => 'warning',
                        'finalizado' => 'success',
                        'cancelado' => 'danger',
                    ];
                    $clase = $badges[$inventario->estado] ?? 'secondary';
                    $estado = e(ucfirst(str_replace('_', ' ', (string) $inventario->estado)));

                    return "<span class='badge badge-{$clase}'>{$estado}</span>";
                })
                ->addColumn('acciones', function ($inventario) {
                    try {
                        $id = (int) $inventario->id;
                        $botones = '';

                        if ($inventario->estado == 'en_proceso') {
                            $botones .= "<a href='/admin/inventario/{$id}/contar' class='btn btn-sm btn-primary mr-1' title='Continuar conteo'>
                                <i class='fas fa-clipboard-list'></i>
                            </a>";

                            $botones .= "<button class='btn btn-sm btn-success mr-1' onclick='finalizarInventario({$id})' title='Finalizar'>
                                <i class='fas fa-check'></i>
                            </button>";
                        }

                        $botones .= "<a href='/admin/inventario/{$id}' class='btn btn-sm btn-info mr-1' title='Ver detalles'>
                            <i class='fas fa-eye'></i>
                        </a>";

                        if ($inventario->estado == 'finalizado') {
                            $botones .= "<a href='/admin/inventario/{$id}/reporte' class='btn btn-sm btn-secondary mr-1' title='Imprimir reporte' target='_blank'>
                                <i class='fas fa-print'></i>
                            </a>";

                            $botones .= "<button class='btn btn-sm btn-warning mr-1' onclick='generarMovimiento({$id})' title='Generar movimiento'>
                                <i class='fas fa-exchange-alt'></i>
                            </button>";
                        }

                        return $botones;
                    } catch (\Exception $e) {
                        return 'Error';
                    }
                })
                ->rawColumns(['progreso', 'estado_badge', 'acciones'])
                ->make(true);

        } catch (\Exception $e) {
            Log::error('Error en InventarioController@list: '.$e->getMessage());

            return response()->json([
                'error' => 'Error al cargar inventarios: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mostrar formulario para crear nuevo inventario
     */
    public function create()
    {
        // La creación se maneja desde el modal en index.blade.php
        return redirect()->route('admin.inventario.index');
    }

    /**
     * Crear nuevo inventario
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'alm_id' => 'required|exists:almacenes,alm_id',
            'incluir_productos' => 'required|in:todos,con_stock,sin_stock,categoria',
            'categoria_id' => 'required_if:incluir_productos,categoria|nullable|exists:categoria,cat_id',
        ]);

        try {
            DB::beginTransaction();

            // Crear inventario
            $inventario = Inventario::create([
                'codigo' => Inventario::generarCodigo(),
                'nombre' => $request->nombre,
                'alm_id' => $request->alm_id,
                'usuario_id' => Auth::id(),
                'observaciones' => $request->observaciones,
                'fecha_inicio' => now(),
            ]);

            // Obtener productos según criterio
            $productos = $this->obtenerProductosParaInventario($request);

            // Crear detalles del inventario
            $detalles = [];
            foreach ($productos as $producto) {
                $stockSistema = $this->obtenerStockSistema($producto->prod_id, $request->alm_id);
                $costoUnitario = $this->obtenerCostoUnitario($producto->prod_id);

                $detalles[] = [
                    'inventario_id' => $inventario->id,
                    'prod_id' => $producto->prod_id,
                    'producto_codigo' => $producto->prod_codigo,
                    'producto_nombre' => $producto->prod_nombre,
                    'stock_sistema' => $stockSistema,
                    'costo_unitario' => $costoUnitario,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            InventarioDetalle::insert($detalles);

            // Actualizar total de productos
            $inventario->total_productos = count($detalles);
            $inventario->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Inventario creado exitosamente',
                'inventario_id' => $inventario->id,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al crear inventario: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener productos para el inventario según criterio
     */
    private function obtenerProductosParaInventario(Request $request)
    {
        $query = Producto::where('prod_estado', 1);

        // Siempre filtrar por almacén: solo productos que existen en el almacén seleccionado
        $query->whereHas('productoAlmacen', function ($q) use ($request) {
            $q->where('alm_id', $request->alm_id);
        });

        switch ($request->incluir_productos) {
            case 'con_stock':
                $query->whereHas('productoAlmacen', function ($q) use ($request) {
                    $q->where('alm_id', $request->alm_id)
                        ->where('saldo', '>', 0);
                });
                break;

            case 'sin_stock':
                $query->whereHas('productoAlmacen', function ($q) use ($request) {
                    $q->where('alm_id', $request->alm_id)
                        ->where('saldo', '=', 0);
                });
                break;

            case 'categoria':
                $query->where('prod_categoria_id', $request->categoria_id);
                break;

                // 'todos' ya tiene filtro por almacén arriba
        }

        return $query->get();
    }

    /**
     * Obtener stock del sistema para un producto en un almacén
     */
    private function obtenerStockSistema($prodId, $almId)
    {
        $productoAlmacen = ProductoAlmacen::where('prod_id', $prodId)
            ->where('alm_id', $almId)
            ->first();

        return $productoAlmacen ? $productoAlmacen->saldo : 0;
    }

    /**
     * Obtener costo unitario de un producto
     */
    private function obtenerCostoUnitario($prodId)
    {
        $productoUnidad = ProductoUnidad::where('prod_id', $prodId)
            ->orderBy('factor_conversion')
            ->first();

        return $productoUnidad ? $productoUnidad->costo : 0;
    }

    /**
     * Mostrar detalles del inventario
     */
    public function show($id)
    {
        $inventario = Inventario::with(['almacen', 'usuario', 'detalles.producto'])
            ->findOrFail($id);

        return view('admin.inventario.show', compact('inventario'));
    }

    /**
     * Interfaz de conteo (responsive para móviles)
     */
    public function contar($id)
    {
        $inventario = Inventario::with(['almacen'])
            ->where('estado', 'en_proceso')
            ->findOrFail($id);

        return view('admin.inventario.contar', compact('inventario'));
    }

    /**
     * API para obtener productos del inventario (pendientes y contados)
     */
    public function productosPendientes($id, Request $request)
    {
        $inventario = Inventario::findOrFail($id);

        $query = InventarioDetalle::where('inventario_id', $id)
            ->with('producto');

        // Si hay búsqueda, mostrar tanto pendientes como contados
        if ($request->filled('search')) {
            $search = trim($request->search);
            $searchEscaped = addslashes($search);

            $query->where(function ($q) use ($search) {
                // Búsqueda principal por código o nombre
                $q->where('producto_codigo', 'like', "%{$search}%")
                    ->orWhere('producto_nombre', 'like', "%{$search}%");
            });

            // Ordenar con prioridad para coincidencias exactas y relevantes
            $query->orderByRaw("CASE
                    WHEN producto_codigo = '{$searchEscaped}' THEN 0
                    WHEN UPPER(producto_nombre) = UPPER('{$searchEscaped}') THEN 1
                    WHEN UPPER(producto_nombre) LIKE UPPER('{$searchEscaped}%') THEN 2
                    WHEN producto_codigo LIKE '{$searchEscaped}%' THEN 3
                    WHEN UPPER(producto_nombre) LIKE UPPER('%{$searchEscaped}%') THEN 4
                    WHEN producto_codigo LIKE '%{$searchEscaped}%' THEN 5
                    ELSE 6
                END")
                ->orderByRaw("CASE WHEN estado = 'pendiente' THEN 0 ELSE 1 END")
                ->orderBy('producto_codigo');
        } else {
            // Sin búsqueda, solo mostrar pendientes
            $query->where('estado', 'pendiente')
                ->orderBy('producto_codigo');
        }

        $productos = $query->paginate(20);

        // Sincronizar stock_sistema con producto_almacen para productos pendientes
        // El inventario puede durar días y el stock real sigue cambiando
        $detallesPendientes = $productos->filter(fn($d) => $d->estado === 'pendiente');
        if ($detallesPendientes->isNotEmpty()) {
            $prodIds = $detallesPendientes->pluck('prod_id');
            $stocksActuales = ProductoAlmacen::whereIn('prod_id', $prodIds)
                ->where('alm_id', $inventario->alm_id)
                ->pluck('saldo', 'prod_id');

            foreach ($detallesPendientes as $detalle) {
                $nuevoStock = $stocksActuales[$detalle->prod_id] ?? 0;
                if ($nuevoStock != $detalle->stock_sistema) {
                    $detalle->stock_sistema = $nuevoStock;
                    InventarioDetalle::where('id', $detalle->id)
                        ->update(['stock_sistema' => $nuevoStock]);
                }
            }
        }

        return response()->json($productos);
    }

    /**
     * Obtener stock actual de un producto en el almacén del inventario
     */
    public function stockActual($id, $detalleId)
    {
        try {
            $inventario = Inventario::findOrFail($id);
            $detalle = InventarioDetalle::where('inventario_id', $id)
                ->where('id', $detalleId)
                ->firstOrFail();

            $stockActual = ProductoAlmacen::where('prod_id', $detalle->prod_id)
                ->where('alm_id', $inventario->alm_id)
                ->value('saldo') ?? 0;

            // Solo actualizar el stock_sistema en BD si está pendiente
            // Si ya fue contado, el stock_sistema debe quedar congelado
            if ($detalle->estado === 'pendiente' && $stockActual != $detalle->stock_sistema) {
                $detalle->stock_sistema = $stockActual;
                $detalle->save();
            }

            return response()->json([
                'success' => true,
                'stock_sistema' => (float) $stockActual,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Registrar conteo de un producto
     */
    public function registrarConteo(Request $request, $id)
    {
        $request->validate([
            'detalle_id' => 'required|exists:inventario_detalles,id',
            'stock_fisico' => 'required|numeric|min:0',
            'observaciones' => 'nullable|string|max:500',
        ]);

        try {
            $detalle = InventarioDetalle::where('inventario_id', $id)
                ->where('id', $request->detalle_id)
                ->firstOrFail();

            $detalle->registrarConteo(
                $request->stock_fisico,
                Auth::id(),
                $request->observaciones
            );

            return response()->json([
                'success' => true,
                'message' => 'Conteo registrado exitosamente',
                'detalle' => $detalle->load('producto'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar conteo: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Corregir conteo existente
     */
    public function corregirConteo(Request $request, $id)
    {
        $request->validate([
            'detalle_id' => 'required|exists:inventario_detalles,id',
            'nuevo_stock_fisico' => 'required|numeric|min:0',
            'observaciones' => 'nullable|string|max:500',
        ]);

        try {
            $detalle = InventarioDetalle::where('inventario_id', $id)
                ->where('id', $request->detalle_id)
                ->where('estado', 'contado')
                ->firstOrFail();

            $detalle->corregirConteo(
                $request->nuevo_stock_fisico,
                Auth::id(),
                $request->observaciones
            );

            return response()->json([
                'success' => true,
                'message' => 'Conteo corregido exitosamente',
                'detalle' => $detalle->load('producto'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al corregir conteo: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener estadísticas del inventario
     */
    public function estadisticas($id)
    {
        $inventario = Inventario::findOrFail($id);

        $stats = [
            'total_productos' => $inventario->total_productos,
            'productos_contados' => $inventario->productos_contados,
            'productos_pendientes' => $inventario->total_productos - $inventario->productos_contados,
            'porcentaje_avance' => $inventario->porcentaje_avance,
            'productos_con_diferencias' => $inventario->detallesConDiferencias()->count(),
            'valor_diferencias_positivas' => $inventario->detalles()->where('diferencia', '>', 0)->sum('valor_diferencia'),
            'valor_diferencias_negativas' => $inventario->detalles()->where('diferencia', '<', 0)->sum('valor_diferencia'),
            'valor_diferencia_total' => $inventario->valor_diferencia_total,
        ];

        return response()->json($stats);
    }

    /**
     * Finalizar inventario
     */
    public function finalizar($id)
    {
        try {
            $inventario = Inventario::where('estado', 'en_proceso')
                ->findOrFail($id);

            $inventario->finalizar();

            return response()->json([
                'success' => true,
                'message' => 'Inventario finalizado exitosamente',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al finalizar inventario: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generar reporte PDF del inventario
     */
    public function reporte($id)
    {
        $inventario = Inventario::with(['almacen', 'usuario', 'detalles.producto'])
            ->findOrFail($id);

        return view('admin.inventario.reporte', compact('inventario'));
    }

    /**
     * Generar movimiento de inventario (guía de ingreso/salida)
     */
    public function generarMovimiento(Request $request, $id)
    {
        $request->validate([
            'tipo_movimiento' => 'required|in:ingreso,salida',
            'observaciones' => 'nullable|string|max:500',
        ]);

        try {
            Log::info("Iniciando generación de movimiento para inventario ID: $id");

            // Versión simplificada para debugging
            $inventario = Inventario::findOrFail($id);

            if ($inventario->estado !== 'finalizado') {
                return response()->json([
                    'success' => false,
                    'message' => 'El inventario debe estar finalizado',
                ]);
            }

            // Obtener detalles con diferencias según el tipo de movimiento
            $queryDetalles = \App\Models\InventarioDetalle::where('inventario_id', $id);

            if ($request->tipo_movimiento === 'ingreso') {
                $queryDetalles->where('diferencia', '>', 0);
            } else {
                $queryDetalles->where('diferencia', '<', 0);
            }

            $detalles = $queryDetalles->get();

            Log::info("Inventario encontrado: {$inventario->codigo}, Tipo Movimiento: {$request->tipo_movimiento}, Detalles a procesar: ".$detalles->count());

            if ($detalles->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => "No hay items para generar una guía de {$request->tipo_movimiento} (no hay ".
                                ($request->tipo_movimiento === 'ingreso' ? 'sobrantes' : 'faltantes').')',
                ]);
            }

            DB::beginTransaction();

            // Crear comprobante de movimiento
            $tipoDocumento = $request->tipo_movimiento === 'ingreso' ? 102 : 101; // 101=Salida, 102=Entrada
            $serie = $this->generarSerieMovimiento($tipoDocumento, $inventario->alm_id);
            $numero = $this->generarNumeroMovimiento($tipoDocumento, $inventario->alm_id);

            Log::info("Creando comprobante: Tipo=$tipoDocumento, Serie=$serie, Numero=$numero");

            $comprobante = Comprobante::create([
                'alm_id' => (int) $inventario->alm_id,
                'tipo_documento_id' => (int) $tipoDocumento,
                'serie' => (string) $serie,
                'numero' => (int) $numero,
                'fecha_de_emision' => now(),
                'observaciones' => "Ajuste por inventario: {$inventario->codigo}. ".($request->observaciones ?? ''),
                'total_a_pagar' => 0.00,
                'empleado_insert' => (int) Auth::id(),
                'fecha_insert' => now(),
                'eliminado' => 0,
                'comprobante_anticipo' => 0,
                'comprobante_anticipo_usado' => 0,
                'incluye_igv' => 0,
                'condicion_venta' => 'CONTADO',
                // Campos adicionales requeridos
                'descuento_global' => 0.00,
                'total_exonerada' => 0.00,
                'total_inafecta' => 0.00,
                'total_gravada' => 0.00,
                'total_igv' => 0.00,
                'total_gratuita' => 0.00,
                'total_otros_cargos' => 0.00,
                'total_descuentos' => 0.00,
            ]);

            Log::info("Comprobante creado con ID: {$comprobante->id}");

            // Crear items del movimiento y actualizar stock
            foreach ($detalles as $detalle) {
                Log::info("Procesando detalle ID: {$detalle->id}, Producto: {$detalle->prod_id}, Diferencia: {$detalle->diferencia}");

                if ($detalle->diferencia == 0) {
                    continue;
                }

                // Determinar cantidad a mover (valor absoluto de la diferencia)
                $cantidad = abs($detalle->diferencia);

                // Crear item
                $costoUnitario = (float) ($detalle->costo_unitario ?? 0);
                $total = $cantidad * $costoUnitario;
                $unidad_id = $this->generarUnidadProducto($detalle->prod_id);
                Log::info("Creando item: Producto={$detalle->prod_id}, Cantidad=$cantidad, Costo=$costoUnitario, Unidad=$unidad_id");

                Item::create([
                    'comprobante_id' => (int) $comprobante->id,
                    'producto_id' => (int) $detalle->prod_id,
                    'unidad_id' => $unidad_id, // Unidad base
                    'descripcion' => (string) $detalle->producto_nombre,
                    'cantidad' => (float) $cantidad,
                    'precio_base' => $costoUnitario,
                    'costo' => $costoUnitario,
                    'total' => $total,
                    'eliminado' => 0,
                    'descuento' => 0.00,
                    // Campos adicionales que podrían ser requeridos
                    'importe' => $total,
                    'subtotal' => $total,
                    'igv' => 0.00,
                ]);

                // Actualizar stock en ProductoAlmacen usando updateOrInsert para claves compuestas
                $prodId = (int) $detalle->prod_id;
                $almId = (int) $inventario->alm_id;

                // Verificar si el producto aún existe
                $productoExiste = DB::table('productos')->where('prod_id', $prodId)->exists();

                if ($productoExiste) {
                    // Calcular nuevo saldo basado en el stock físico real
                    // stock_sistema (snapshot) + diferencia = stock_fisico
                    // Ejemplo: stock_sistema=10, diferencia=-2 → nuevo saldo=8
                    $nuevoSaldo = $detalle->stock_sistema + $detalle->diferencia;

                    Log::info("Actualizando Stock: Producto=$prodId, alm_id=$almId, stock_sistema={$detalle->stock_sistema}, diferencia={$detalle->diferencia}, NuevoSaldo=$nuevoSaldo");

                    // Usar updateOrInsert para manejar la clave compuesta
                    DB::table('producto_almacen')->updateOrInsert(
                        [
                            'prod_id' => $prodId,
                            'alm_id' => $almId,
                        ],
                        [
                            'saldo' => $nuevoSaldo,
                            'creation_time' => now(),
                            'modification_time' => now(),
                        ]
                    );
                } else {
                    Log::warning("Saltando actualización de stock para producto eliminado ID: $prodId");
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento generado exitosamente',
                'comprobante_id' => $comprobante->id,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al generar movimiento: '.$e->getMessage());
            Log::error('Stack trace: '.$e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Error al generar movimiento: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generar serie para movimientos
     */
    private function generarSerieMovimiento($tipo, $almacen)
    {
        $serie = SerNum::where('almacen_id', $almacen)
            ->where('tipo_documento_id', $tipo)
            ->value('serie');

        return $serie;
    }

    /**
     * Generar número para movimientos
     */
    private function generarNumeroMovimiento($tipo, $almacen)
    {
        $ultimo = Comprobante::where('tipo_documento_id', $tipo)->where('alm_id', $almacen)
            ->max('numero') ?? 0;

        return $ultimo + 1;
    }

    private function generarUnidadProducto($producto_id)
    {
        $unidad = ProductoUnidad::where('prod_id', $producto_id)->where('factor_conversion', 1)->value('prod_unidad_id');

        if (! $unidad) {
            $unidad = ProductoUnidad::where('prod_id', $producto_id)->orderBy('factor_conversion', 'asc')->value('prod_unidad_id');
        }

        // Fallback final: Si el producto fue eliminado y no tiene unidades, usar cualquier unidad válida del sistema
        if (! $unidad) {
            $unidad = ProductoUnidad::value('prod_unidad_id');
        }

        return $unidad;
    }
}
