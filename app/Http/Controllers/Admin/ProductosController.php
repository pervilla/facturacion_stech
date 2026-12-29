<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\Categorium;
use App\Models\Medida;
use App\Models\Producto;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\Datatables;

class ProductosController extends Controller
{
    public function index()
    {
        $data['categorias'] = Categorium::where('cat_estado', 1)
            ->orderBy('cat_orden')
            ->orderBy('cat_nombre')
            ->get();
        $data['medidas'] = Medida::active()->get();
        $data['almacenes'] = Almacene::orderBy('alm_nombre')->get();
        $data['padres'] = Producto::whereNull('prod_padre_id')
            ->where('prod_estado', 1)
            ->where('prod_es_insumo', 0)
            ->orderBy('prod_nombre')
            ->get(['prod_id', 'prod_nombre', 'prod_categoria_id']);

        $data['padres_json'] = $data['padres']->map(function ($padre) {
            return [
                'id' => $padre->prod_id,
                'nombre' => $padre->prod_nombre,
                'categoria' => $padre->prod_categoria_id,
            ];
        })->values();

        return view('admin.almacen.productos.index', $data);
    }

    public function list(Request $request)
    {
        $query = Producto::with([
            'categoria',
            'padre',
            'unidades.medida',
            'productoAlmacen.almacene',
        ])
            ->select([
                'productos.prod_id',
                'productos.prod_nombre',
                'productos.prod_codigo',
                'productos.prod_estado',
                'productos.prod_categoria_id',
                'productos.prod_padre_id',
                'productos.prod_presentacion',
                'productos.prod_orden',
                'productos.prod_es_insumo',
                'productos.prod_es_preparacion',
                'productos.prod_maneja_stock',
                'productos.prod_rendimiento',
                'productos.prod_venta_rapida',
                'productos.prod_cantidad_minima',
            ]);

        $tipo = $request->input('tipo');
        if ($tipo === 'insumo') {
            $query->where('productos.prod_es_insumo', 1)
                ->where('productos.prod_es_preparacion', 0);
        } elseif ($tipo === 'preparacion') {
            $query->where('productos.prod_es_preparacion', 1);
        } elseif ($tipo === 'producto') {
            $query->where('productos.prod_es_insumo', 0);
        }

        // Aplicar filtros
        $filter = $request->input('filter');

        if ($filter) {
            switch ($filter) {
                case 'zero_price':
                    // Productos con precio = 0
                    $query->whereHas('unidades', function ($q) {
                        $q->where('precio', '=', 0);
                    });
                    break;

                case 'price_below_cost':
                    // Productos con precio < costo
                    $query->whereHas('unidades', function ($q) {
                        $q->whereRaw('precio < costo');
                    });
                    break;

                case 'no_stock':
                    // Productos sin stock
                    $query->whereDoesntHave('productoAlmacen', function ($q) {
                        $q->where('saldo', '>', 0);
                    });
                    break;

                case 'low_stock':
                    // Productos con stock bajo (menor al mínimo)
                    $query->whereHas('productoAlmacen', function ($q) {
                        $q->whereRaw('saldo < productos.prod_cantidad_minima');
                    });
                    break;

                case 'inactive':
                    // Productos inactivos
                    $query->where('prod_estado', 0);
                    break;

                case 'no_units':
                    // Productos sin unidades de medida
                    $query->doesntHave('unidades');
                    break;
            }
        }

        return DataTables::of($query)
            ->addColumn('categoria', function ($producto) {
                $nombre = e(optional($producto->categoria)->cat_nombre ?? 'Sin categoría');
                if ($producto->padre) {
                    return $nombre.'<br><small class="text-muted">Modelo: '.e($producto->padre->prod_nombre).'</small>';
                }

                return $nombre;
            })
            ->addColumn('producto_display', function ($producto) {
                $nombre = e($producto->prod_nombre);
                if ($producto->prod_presentacion) {
                    $nombre .= ' <span class="badge badge-info">'.e($producto->prod_presentacion).'</span>';
                }

                return $nombre;
            })
            ->addColumn('unidades_formateadas', function ($producto) {
                if ($producto->prod_es_insumo) {
                    $rendimiento = (float) ($producto->prod_rendimiento ?? 1);
                    $rendTxt = ($rendimiento > 0 && $rendimiento != 1)
                        ? ' <small class="text-info">(rend. '.number_format($rendimiento * 100, 0).'%)</small>'
                        : '';

                    return $producto->unidades->map(function ($unidad) use ($rendTxt) {
                        $medidaNombre = optional($unidad->medida)->medida_nombre ?? 'Sin medida';
                        $unidadCorto = e(substr($medidaNombre, 0, 4));

                        return "{$unidadCorto} - costo S/. ".number_format((float) $unidad->costo, 4).$rendTxt;
                    })->implode('<br>');
                }

                return $producto->unidades->map(function ($unidad) {
                    $medidaNombre = optional($unidad->medida)->medida_nombre ?? 'Sin medida';
                    $unidadCorto = e(substr($medidaNombre, 0, 4));
                    $margen = '';
                    if ($unidad->costo > 0) {
                        $margenPct = (($unidad->precio - $unidad->costo) / $unidad->costo) * 100;
                        $color = $margenPct < 0 ? 'text-danger' : ($margenPct < 20 ? 'text-warning' : 'text-success');
                        $margen = " <small class='$color'>(".number_format($margenPct, 0).'%)</small>';
                    }

                    return "{$unidadCorto} - S/.{$unidad->precio}{$margen}";
                })->implode('<br>');
            })
            ->addColumn('tipo', function ($producto) {
                if ((int) $producto->prod_es_preparacion === 1) {
                    return '<span class="badge badge-info">Preparación</span>';
                }

                return $producto->prod_es_insumo
                    ? '<span class="badge badge-warning">Insumo</span>'
                    : '<span class="badge badge-primary">Producto</span>';
            })
            ->addColumn('stock_formateado', function ($producto) {
                $stockHtml = $producto->productoAlmacen->map(function ($item) {
                     $almNombre = e(optional($item->almacene)->alm_nombre ?? 'Sin almacén');
                     return "{$almNombre}: {$item->saldo}";
                })->implode('<br>');

                $stockTotal = $producto->productoAlmacen->sum('saldo');

                // Agregar alerta si stock bajo
                if ($stockTotal < $producto->prod_cantidad_minima && $stockTotal > 0) {
                    $stockHtml .= '<br><small class="badge badge-warning">Stock Bajo</small>';
                } elseif ($stockTotal == 0) {
                    $stockHtml .= '<br><small class="badge badge-danger">Sin Stock</small>';
                }

                return $stockHtml;
            })
            ->addColumn('estado_formateado', function ($producto) {
                return $producto->prod_estado ?
                    '<span class="badge bg-success">Activo</span>' :
                    '<span class="badge bg-danger">Inactivo</span>';
            })
            ->addColumn('action', function ($producto) {
                return '<div class="btn-group btn-group-sm">
                <button class="btn btn-sm btn-primary btn-edit" data-id="'.$producto->prod_id.'">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-sm btn-danger btn-delete" data-id="'.$producto->prod_id.'">
                    <i class="fas fa-trash"></i>
                </button></div>';
            })
            ->setRowId(function ($producto) {
                return 'row_' . $producto->prod_id;
            })
            ->rawColumns(['categoria', 'producto_display', 'unidades_formateadas', 'tipo', 'stock_formateado', 'estado_formateado', 'action'])
            ->toJson();
    }

    public function store(Request $request)
    {
        $request->validate([
            'prod_id' => 'nullable|integer',
            'descripcion' => 'required|string',
            'categoria' => 'required|integer',
            'stock' => 'required|integer',
            'minimo' => 'required|integer',
            'estado' => 'required|integer',
            'unidades' => 'nullable|array',
            'es_insumo' => 'nullable|string', // Cambiado a string para manejar "on"
            'es_preparacion' => 'nullable|string',
            'maneja_stock' => 'nullable|string',
            'rendimiento' => 'nullable|numeric|min:0.0001|max:1000',
            'venta_rapida' => 'nullable|string', // Cambiado a string para manejar "on"
            'prod_padre_id' => 'nullable|integer|exists:productos,prod_id',
            'presentacion' => 'nullable|string|max:100',
            'orden' => 'nullable|integer',
        ]);

        $prodId = $request->prod_id ? (int) $request->prod_id : null;
        $padreId = $request->filled('prod_padre_id') ? (int) $request->prod_padre_id : null;

        if ($padreId) {
            if ($prodId && $padreId === $prodId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Un producto no puede ser variante de sí mismo',
                ], 422);
            }

            $padre = Producto::find($padreId);
            if (!$padre || $padre->prod_padre_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'El producto padre debe ser un producto modelo (sin padre)',
                ], 422);
            }

            if ($prodId && Producto::where('prod_padre_id', $prodId)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este producto ya tiene variantes; no puede convertirse en variante',
                ], 422);
            }
        }

        // Generate a product code if not provided (for new products)
        $codigo = $request->prod_codigo ?: 'PROD-'.strtoupper(Str::random(6));

        // Procesar checkboxes - "on" se convierte a 1, ausencia a 0
        $esPreparacion = $request->filled('es_preparacion') ? 1 : 0;
        $esInsumo = ($request->filled('es_insumo') || $esPreparacion) ? 1 : 0;
        $manejaStock = $esPreparacion
            ? ((string) $request->input('maneja_stock', '1') === '1' ? 1 : 0)
            : 1;
        $ventaRapida = $request->filled('venta_rapida') ? 1 : 0;

        // Guardar o actualizar el producto
        $producto = Producto::updateOrCreate(
            ['prod_id' => $request->prod_id],
            [
                'prod_nombre' => $request->descripcion,
                'prod_codigo' => $codigo,
                'prod_categoria_id' => $request->categoria,
                'prod_padre_id' => $padreId,
                'prod_presentacion' => $request->presentacion ?: null,
                'prod_orden' => (int) ($request->orden ?? 0),
                'prod_stock' => $request->stock,
                'prod_cantidad_minima' => $request->minimo,
                'prod_estado' => $request->estado,
                'prod_es_insumo' => $esInsumo,
                'prod_es_preparacion' => $esPreparacion,
                'prod_maneja_stock' => $manejaStock,
                'prod_rendimiento' => $request->filled('rendimiento') ? (float) $request->rendimiento : 1,
                'prod_venta_rapida' => $ventaRapida,
            ]
        );

        // Rest of the method remains the same...
        $unidadesExistentes = ProductoUnidad::where('prod_id', $producto->prod_id)
            ->pluck('prod_unidad_id')
            ->toArray();

        if ($request->unidades) {
            foreach ($request->unidades as $unidad) {
                ProductoUnidad::updateOrCreate(
                    [
                        'prod_unidad_id' => $unidad['prod_unidad_id'] ?? null,
                    ],
                    [
                        'prod_id' => $producto->prod_id,
                        'medida_id' => $unidad['medida_id'],
                        'precio' => $unidad['precio'],
                        'factor_conversion' => $unidad['factor_conversion'],
                        'costo' => $unidad['costo'],
                    ]
                );

                if (isset($unidad['prod_unidad_id'])) {
                    $unidadesExistentes = array_diff($unidadesExistentes, [$unidad['prod_unidad_id']]);
                }
            }
        }

        ProductoUnidad::whereIn('prod_unidad_id', $unidadesExistentes)->delete();

        $producto->load('unidades.medida');

        return response()->json([
            'success' => true,
            'product' => $producto,
            'unidades' => $producto->unidades,
        ]);
    }

    public function storeInsumoRapido(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:200',
            'categoria_id' => 'required|integer|exists:categoria,cat_id',
            'medida_base_id' => 'required|integer|exists:medida,medida_id',
            'medida_compra_id' => 'nullable|integer|exists:medida,medida_id',
            'factor' => 'nullable|numeric|min:0.0001',
            'costo_presentacion' => 'nullable|numeric|min:0',
            'stock_inicial' => 'nullable|numeric|min:0',
            'almacen_id' => 'nullable|integer|exists:almacenes,alm_id',
            'tipo' => 'nullable|in:insumo,preparacion',
            'maneja_stock' => 'nullable|in:0,1',
            'rendimiento' => 'nullable|numeric|min:0.0001|max:1000',
        ]);

        $esPreparacion = $request->input('tipo') === 'preparacion';

        if (! $esPreparacion && (! $request->filled('medida_compra_id') || ! $request->filled('factor') || ! $request->filled('costo_presentacion'))) {
            return response()->json([
                'success' => false,
                'message' => 'Para un insumo debe indicar la presentación de compra, el contenido y el costo.',
            ], 422);
        }

        $tienePresentacion = $request->filled('medida_compra_id') && $request->filled('factor');

        if ($tienePresentacion && (int) $request->medida_compra_id === (int) $request->medida_base_id) {
            return response()->json([
                'success' => false,
                'message' => 'La presentación de compra debe ser una unidad distinta a la unidad base.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $esPreparacionInt = $esPreparacion ? 1 : 0;
            $manejaStock = $esPreparacion
                ? ((string) $request->input('maneja_stock', '1') === '1' ? 1 : 0)
                : 1;
            $factor = $tienePresentacion ? (float) $request->factor : 1;
            $costoPresentacion = $tienePresentacion ? (float) $request->costo_presentacion : 0;
            $rendimiento = $request->filled('rendimiento') ? ((float) $request->rendimiento ?: 1) : 1;
            $costoBase = $tienePresentacion ? ($costoPresentacion / ($factor * $rendimiento)) : 0;

            $producto = Producto::create([
                'prod_nombre' => trim($request->nombre),
                'prod_codigo' => 'INS-'.strtoupper(Str::random(6)),
                'prod_categoria_id' => $request->categoria_id,
                'prod_stock' => 0,
                'prod_cantidad_minima' => 0,
                'prod_estado' => 1,
                'prod_es_insumo' => 1,
                'prod_es_preparacion' => $esPreparacionInt,
                'prod_maneja_stock' => $manejaStock,
                'prod_rendimiento' => $rendimiento,
                'prod_venta_rapida' => 0,
                'prod_padre_id' => null,
                'prod_presentacion' => null,
                'prod_orden' => 0,
            ]);

            ProductoUnidad::create([
                'prod_id' => $producto->prod_id,
                'medida_id' => $request->medida_base_id,
                'precio' => 0,
                'costo' => $costoBase,
                'factor_conversion' => 1,
            ]);

            if ($tienePresentacion) {
                ProductoUnidad::create([
                    'prod_id' => $producto->prod_id,
                    'medida_id' => $request->medida_compra_id,
                    'precio' => 0,
                    'costo' => $costoPresentacion,
                    'factor_conversion' => $factor,
                ]);
            }

            if ($request->filled('almacen_id') && (float) $request->stock_inicial > 0) {
                ProductoAlmacen::actualizarSaldo(
                    $producto->prod_id,
                    $request->almacen_id,
                    (float) $request->stock_inicial
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $esPreparacion ? 'Preparación creada correctamente' : 'Insumo creado correctamente',
                'tipo' => $esPreparacion ? 'preparacion' : 'insumo',
                'producto' => $producto,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Agrega una nueva presentación (unidad de compra) a un producto existente
     * desde la pantalla de Compra Rápida, sin salir del formulario de compra.
     */
    public function storeUnidadRapida(Request $request)
    {
        $data = $request->validate([
            'prod_id' => 'required|integer|exists:productos,prod_id',
            'medida_id' => 'required|integer|exists:medida,medida_id',
            'factor_conversion' => 'required|numeric|min:0.0001|max:1000000',
            'costo' => 'nullable|numeric|min:0',
            'precio' => 'nullable|numeric|min:0',
        ], [
            'factor_conversion.required' => 'Indica el contenido de la presentación (ej: 19 si son 19 kg).',
            'factor_conversion.min' => 'El contenido debe ser mayor a 0.',
        ]);

        $producto = Producto::findOrFail($data['prod_id']);
        $factor = (float) $data['factor_conversion'];

        $existente = ProductoUnidad::where('prod_id', $producto->prod_id)
            ->where('medida_id', $data['medida_id'])
            ->where('factor_conversion', $factor)
            ->first();

        if ($existente) {
            $existente->load('medida');

            return response()->json([
                'success' => true,
                'existente' => true,
                'message' => 'Esa presentación ya existía y fue seleccionada.',
                'unidad' => $this->formatearUnidadRapida($existente),
            ]);
        }

        $unidad = ProductoUnidad::create([
            'prod_id' => $producto->prod_id,
            'medida_id' => $data['medida_id'],
            'precio' => (float) ($data['precio'] ?? 0),
            'costo' => (float) ($data['costo'] ?? 0),
            'factor_conversion' => $factor,
        ]);
        $unidad->load('medida');

        return response()->json([
            'success' => true,
            'message' => 'Presentación agregada correctamente.',
            'unidad' => $this->formatearUnidadRapida($unidad),
        ]);
    }

    private function formatearUnidadRapida(ProductoUnidad $unidad): array
    {
        return [
            'prod_unidad_id' => (int) $unidad->prod_unidad_id,
            'medida_id' => (int) $unidad->medida_id,
            'nombre' => $unidad->medida->medida_nombre ?? 'UND',
            'costo' => (float) ($unidad->costo ?? 0),
            'factor' => (float) ($unidad->factor_conversion ?? 1),
        ];
    }

    public function obtenerUnidades(Request $request)
    {
        // Validar que se reciba el ID del producto
        $request->validate([
            'prod_id' => 'required|integer|exists:productos,prod_id',
        ]);

        // Obtener las unidades de medida asociadas al producto
        $unidades = ProductoUnidad::where('prod_id', $request->prod_id)
            ->join('medida', 'producto_unidades.medida_id', '=', 'medida.medida_id')
            ->select(
                'producto_unidades.medida_id',
                'medida.medida_nombre',
                'producto_unidades.precio',
                'producto_unidades.factor_conversion',
                'producto_unidades.costo'
            )
            ->get();

        return response()->json($unidades);
    }

    public function buscador(Request $request)
    {
        // Obtener el término de búsqueda
        $searchTerm = $request->input('busqueda');
        $searchTerm = strtoupper($searchTerm);
        $searchTerm = str_replace(
            ['Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ'],
            ['A', 'E', 'I', 'O', 'U', 'Ñ'],
            $searchTerm
        );

        // Limpiar caracteres no alfanuméricos pero conservar "Ñ" y "ñ"
        $searchTerm = preg_replace('/[^A-Za-z0-9 ñÑ]/', '', $searchTerm);

        // Query para buscar productos (solo vendibles: con unidades de medida)
        $query = Producto::with(['unidades.medida', 'productoAlmacen.almacene'])
            ->whereHas('unidades'); // Cargar relaciones

        // Filter by prod_es_insumo if present
        if ($request->has('prod_es_insumo')) {
            $query->where('prod_es_insumo', $request->input('prod_es_insumo'));
        }

        if ($request->filled('prod_estado')) {
            $query->where('prod_estado', $request->input('prod_estado'));
        }

        $query->orderBy('prod_nombre');

        if ($searchTerm) {
            // Dividir la frase de búsqueda en palabras clave
            $keywords = explode(' ', $searchTerm);

            // Aplicar búsqueda para cada palabra clave
            $query->where(function ($query) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $query->where('prod_nombre', 'like', "%$keyword%");
                }
            });
        } else {
            // Si no hay término de búsqueda, limitar a 10 registros
            $query->limit(10);
        }

        return DataTables::of($query)
            ->addColumn('costo_base_calculado', function ($producto) {
                return round($producto->costoBaseEstimado(), 6);
            })
            ->addColumn('unidad', function ($producto) {
                // Mostrar las unidades de medida y costos
                $unidades = $producto->unidades->map(function ($unidad) {
                    return "S/.{$unidad->precio}";
                });

                return $unidades->implode('|');
            })
            ->addColumn('stock', function ($producto) {
                // Mostrar el stock por almacén
                $stock = $producto->productoAlmacen->map(function ($almacen) {
                    $nombre = optional($almacen->almacene)->alm_nombre ?? 'Sin almacén';
                    $nombreCorto = e(substr($nombre, 0, 3));

                    return "{$nombreCorto}: {$almacen->saldo}";
                });

                return $stock->implode('<br>');
            })
            ->addColumn('action', function ($producto) {
                $id = (int) $producto->prod_id;

                return "<button class='btn btn-primary btn-select' data-id='{$id}'><i class='fas fa-check'></i> Seleccionar</button>";
            })
            ->rawColumns(['stock', 'action']) // Permitir HTML en las columnas
            ->toJson(); // Para ver queries en dev   ->make(true);
    }

    /**
     * Obtener los datos de un producto para edición
     */
    public function getProducto(Request $request)
    {
        $request->validate([
            'prod_id' => 'required|integer|exists:productos,prod_id',
        ]);

        $producto = Producto::with(['unidades.medida', 'categoria', 'padre'])
            ->find($request->prod_id);

        if ($producto) {
            $producto->setAttribute('costo_base_calculado', round($producto->costoBaseEstimado(), 6));
        }

        return response()->json([
            'success' => true,
            'product' => $producto,
        ]);
    }

    /**
     * Buscar productos para el modal de unión (sin DataTables)
     */
    public function searchForMerge(Request $request)
    {
        $searchTerm = $request->input('q', '');

        if (strlen($searchTerm) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Ingrese al menos 2 caracteres',
            ]);
        }

        $searchTerm = strtoupper($searchTerm);
        $searchTerm = str_replace(
            ['Á', 'É', 'Í', 'Ó', 'Ú'],
            ['A', 'E', 'I', 'O', 'U'],
            $searchTerm
        );

        $keywords = explode(' ', $searchTerm);

        $productos = Producto::with(['unidades.medida', 'productoAlmacen.almacene'])
            ->where(function ($query) use ($keywords) {
                foreach ($keywords as $keyword) {
                    $query->where('prod_nombre', 'like', "%$keyword%");
                }
            })
            ->limit(20)
            ->get()
            ->map(function ($producto) {
                return [
                    'prod_id' => $producto->prod_id,
                    'prod_codigo' => $producto->prod_codigo,
                    'prod_nombre' => $producto->prod_nombre,
                    'unidades' => $producto->unidades->map(function ($unidad) {
                        return [
                            'medida_nombre' => $unidad->medida->medida_nombre ?? 'Sin medida',
                            'precio' => $unidad->precio,
                        ];
                    }),
                    'stock' => $producto->productoAlmacen->map(function ($almacen) {
                        return [
                            'almacen' => $almacen->almacene->alm_nombre ?? 'Sin almacén',
                            'saldo' => $almacen->saldo,
                        ];
                    }),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $productos,
        ]);
    }

    /**
     * Obtener preview de la unión de productos
     */
    public function getProductMergePreview(Request $request)
    {
        $request->validate([
            'main_product_id' => 'required|integer|exists:productos,prod_id',
            'secondary_product_ids' => 'required|array|min:1',
            'secondary_product_ids.*' => 'required|integer|exists:productos,prod_id',
        ]);

        $mainProductId = $request->main_product_id;
        $secondaryProductIds = $request->secondary_product_ids;

        // Validar que no se intente unir un producto consigo mismo
        if (in_array($mainProductId, $secondaryProductIds)) {
            return response()->json([
                'success' => false,
                'message' => 'El producto principal no puede estar en la lista de productos secundarios',
            ], 400);
        }

        // Obtener productos
        $mainProduct = Producto::with(['unidades.medida', 'productoAlmacen.almacene'])
            ->find($mainProductId);

        $secondaryProducts = Producto::with(['unidades.medida', 'productoAlmacen.almacene'])
            ->whereIn('prod_id', $secondaryProductIds)
            ->get();

        // Preview de unidades consolidadas
        $unidadesPreview = $this->previewConsolidatedUnits($mainProduct, $secondaryProducts);

        // Preview de stock consolidado
        $stockPreview = $this->previewConsolidatedStock($mainProduct, $secondaryProducts);

        return response()->json([
            'success' => true,
            'main_product' => [
                'id' => $mainProduct->prod_id,
                'nombre' => $mainProduct->prod_nombre,
                'codigo' => $mainProduct->prod_codigo,
            ],
            'secondary_products' => $secondaryProducts->map(function ($p) {
                return [
                    'id' => $p->prod_id,
                    'nombre' => $p->prod_nombre,
                    'codigo' => $p->prod_codigo,
                ];
            }),
            'unidades_preview' => $unidadesPreview,
            'stock_preview' => $stockPreview,
        ]);
    }

    /**
     * Preview de unidades consolidadas
     */
    private function previewConsolidatedUnits($mainProduct, $secondaryProducts)
    {
        $unidadesMap = [];

        // Agregar unidades del producto principal
        foreach ($mainProduct->unidades as $unidad) {
            $key = $unidad->medida_id.'_'.$unidad->factor_conversion;
            $unidadesMap[$key] = [
                'medida_id' => $unidad->medida_id,
                'medida_nombre' => $unidad->medida->medida_nombre ?? 'Sin medida',
                'factor_conversion' => $unidad->factor_conversion,
                'precio' => $unidad->precio,
                'costo' => $unidad->costo,
                'origen' => 'Principal',
                'count' => 1,
            ];
        }

        // Agregar unidades de productos secundarios
        foreach ($secondaryProducts as $product) {
            foreach ($product->unidades as $unidad) {
                $key = $unidad->medida_id.'_'.$unidad->factor_conversion;

                if (isset($unidadesMap[$key])) {
                    // Ya existe, calcular promedio ponderado
                    $count = $unidadesMap[$key]['count'] + 1;
                    $unidadesMap[$key]['precio'] = (($unidadesMap[$key]['precio'] * $unidadesMap[$key]['count']) + $unidad->precio) / $count;
                    $unidadesMap[$key]['costo'] = (($unidadesMap[$key]['costo'] * $unidadesMap[$key]['count']) + $unidad->costo) / $count;
                    $unidadesMap[$key]['count'] = $count;
                    $unidadesMap[$key]['origen'] = 'Consolidado';
                } else {
                    // Nueva unidad
                    $unidadesMap[$key] = [
                        'medida_id' => $unidad->medida_id,
                        'medida_nombre' => $unidad->medida->medida_nombre ?? 'Sin medida',
                        'factor_conversion' => $unidad->factor_conversion,
                        'precio' => $unidad->precio,
                        'costo' => $unidad->costo,
                        'origen' => 'Secundario',
                        'count' => 1,
                    ];
                }
            }
        }

        return array_values($unidadesMap);
    }

    /**
     * Preview de stock consolidado
     */
    private function previewConsolidatedStock($mainProduct, $secondaryProducts)
    {
        $stockMap = [];

        // Agregar stock del producto principal
        foreach ($mainProduct->productoAlmacen as $almacen) {
            $stockMap[$almacen->alm_id] = [
                'alm_id' => $almacen->alm_id,
                'almacen_nombre' => $almacen->almacene->alm_nombre ?? 'Sin almacén',
                'saldo' => $almacen->saldo ?? 0,
            ];
        }

        // Sumar stock de productos secundarios
        foreach ($secondaryProducts as $product) {
            foreach ($product->productoAlmacen as $almacen) {
                if (isset($stockMap[$almacen->alm_id])) {
                    $stockMap[$almacen->alm_id]['saldo'] += ($almacen->saldo ?? 0);
                } else {
                    $stockMap[$almacen->alm_id] = [
                        'alm_id' => $almacen->alm_id,
                        'almacen_nombre' => $almacen->almacene->alm_nombre ?? 'Sin almacén',
                        'saldo' => $almacen->saldo ?? 0,
                    ];
                }
            }
        }

        return array_values($stockMap);
    }

    /**
     * Unir productos
     */
    public function mergeProducts(Request $request)
    {
        $request->validate([
            'main_product_id' => 'required|integer|exists:productos,prod_id',
            'secondary_product_ids' => 'required|array|min:1',
            'secondary_product_ids.*' => 'required|integer|exists:productos,prod_id',
        ]);

        $mainProductId = $request->main_product_id;
        $secondaryProductIds = $request->secondary_product_ids;

        // Validar que no se intente unir un producto consigo mismo
        if (in_array($mainProductId, $secondaryProductIds)) {
            return response()->json([
                'success' => false,
                'message' => 'El producto principal no puede estar en la lista de productos secundarios',
            ], 400);
        }

        DB::beginTransaction();

        try {
            // 1. Consolidar unidades
            $this->consolidateUnits($mainProductId, $secondaryProductIds);

            // 2. Consolidar stock
            $this->consolidateStock($mainProductId, $secondaryProductIds);

            // 3. Actualizar referencias en otras tablas
            $this->updateReferences($mainProductId, $secondaryProductIds);

            // 4. Eliminar productos secundarios
            Producto::whereIn('prod_id', $secondaryProductIds)->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Productos unidos exitosamente',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al unir productos: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Consolidar unidades de medida
     */
    private function consolidateUnits($mainProductId, $secondaryProductIds)
    {
        $mainProduct = Producto::with('unidades')->find($mainProductId);
        $secondaryProducts = Producto::with('unidades')->whereIn('prod_id', $secondaryProductIds)->get();

        $unidadesMap = [];

        // Mapear unidades existentes del producto principal
        foreach ($mainProduct->unidades as $unidad) {
            $key = $unidad->medida_id.'_'.$unidad->factor_conversion;
            $unidadesMap[$key] = [
                'prod_unidad_id' => $unidad->prod_unidad_id,
                'medida_id' => $unidad->medida_id,
                'factor_conversion' => $unidad->factor_conversion,
                'precio' => $unidad->precio,
                'costo' => $unidad->costo,
                'count' => 1,
            ];
        }

        // Procesar unidades de productos secundarios
        foreach ($secondaryProducts as $product) {
            foreach ($product->unidades as $unidad) {
                $key = $unidad->medida_id.'_'.$unidad->factor_conversion;

                if (isset($unidadesMap[$key])) {
                    // Ya existe, calcular promedio ponderado
                    $count = $unidadesMap[$key]['count'] + 1;
                    $nuevoPrecio = (($unidadesMap[$key]['precio'] * $unidadesMap[$key]['count']) + $unidad->precio) / $count;
                    $nuevoCosto = (($unidadesMap[$key]['costo'] * $unidadesMap[$key]['count']) + $unidad->costo) / $count;

                    // Actualizar la unidad existente
                    ProductoUnidad::where('prod_unidad_id', $unidadesMap[$key]['prod_unidad_id'])
                        ->update([
                            'precio' => $nuevoPrecio,
                            'costo' => $nuevoCosto,
                        ]);

                    $unidadesMap[$key]['precio'] = $nuevoPrecio;
                    $unidadesMap[$key]['costo'] = $nuevoCosto;
                    $unidadesMap[$key]['count'] = $count;
                } else {
                    // Nueva unidad, crearla para el producto principal
                    $nuevaUnidad = ProductoUnidad::create([
                        'prod_id' => $mainProductId,
                        'medida_id' => $unidad->medida_id,
                        'factor_conversion' => $unidad->factor_conversion,
                        'precio' => $unidad->precio,
                        'costo' => $unidad->costo,
                    ]);

                    $unidadesMap[$key] = [
                        'prod_unidad_id' => $nuevaUnidad->prod_unidad_id,
                        'medida_id' => $unidad->medida_id,
                        'factor_conversion' => $unidad->factor_conversion,
                        'precio' => $unidad->precio,
                        'costo' => $unidad->costo,
                        'count' => 1,
                    ];
                }
            }
        }
    }

    /**
     * Consolidar stock por almacén
     */
    private function consolidateStock($mainProductId, $secondaryProductIds)
    {
        $mainProduct = Producto::with('productoAlmacen')->find($mainProductId);
        $secondaryProducts = Producto::with('productoAlmacen')->whereIn('prod_id', $secondaryProductIds)->get();

        $stockMap = [];

        // Mapear stock del producto principal
        foreach ($mainProduct->productoAlmacen as $almacen) {
            $stockMap[$almacen->alm_id] = $almacen->saldo ?? 0;
        }

        // Sumar stock de productos secundarios
        foreach ($secondaryProducts as $product) {
            foreach ($product->productoAlmacen as $almacen) {
                if (isset($stockMap[$almacen->alm_id])) {
                    $stockMap[$almacen->alm_id] += ($almacen->saldo ?? 0);
                } else {
                    $stockMap[$almacen->alm_id] = $almacen->saldo ?? 0;
                }
            }
        }

        // Actualizar stock en la base de datos
        foreach ($stockMap as $almId => $saldo) {
            DB::table('producto_almacen')->updateOrInsert(
                [
                    'prod_id' => $mainProductId,
                    'alm_id' => $almId,
                ],
                [
                    'saldo' => $saldo,
                    'modification_time' => now(),
                ]
            );
        }
    }

    /**
     * Actualizar referencias en tablas relacionadas
     */
    private function updateReferences($mainProductId, $secondaryProductIds)
    {
        // Actualizar import_art
        DB::table('import_art')
            ->whereIn('prod_id', $secondaryProductIds)
            ->update(['prod_id' => $mainProductId]);

        // Actualizar import_fact_det
        DB::table('import_fact_det')
            ->whereIn('prod_id', $secondaryProductIds)
            ->update(['prod_id' => $mainProductId]);

        // Aquí puedes agregar más tablas según sea necesario
        // Por ejemplo, si tienes tablas de ventas, compras, etc.
    }

    /**
     * Guardar nueva categoría
     */
    public function storeCategoria(Request $request)
    {
        $request->validate([
            'cat_nombre' => 'required|string|max:255|unique:categoria,cat_nombre',
        ], [
            'cat_nombre.required' => 'El nombre de la categoría es requerido',
            'cat_nombre.unique' => 'Ya existe una categoría con ese nombre',
        ]);

        try {
            $categoria = Categorium::create([
                'cat_nombre' => $request->cat_nombre,
                'cat_estado' => 1, // Activo por defecto
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Categoría creada exitosamente',
                'categoria' => $categoria,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear la categoría: '.$e->getMessage(),
            ], 500);
        }
    }

    public function listaPreciosPdf(Request $request)
    {
        // Obtener los productos con sus relaciones
        $productos = Producto::with([
            'categoria',
            'unidades.medida',
            'productoAlmacen.almacene',
        ])
            ->where('prod_estado', true) // Solo productos activos
            ->orderBy('prod_nombre')
            ->get();

        // Verificar si se solicita formato Excel
        $format = $request->input('format', 'pdf');
        if ($format === 'excel') {
            $filename = 'lista_precios_' . now()->format('d-m-Y') . '.csv';

            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];

            $callback = function () use ($productos) {
                $file = fopen('php://output', 'w');
                
                // Escribir BOM de UTF-8 para soporte de caracteres en español (tildes, Ñ)
                fwrite($file, "\xEF\xBB\xBF");
                
                // Indicar a Excel que el delimitador es punto y coma
                fwrite($file, "sep=;\n");

                // Cabeceras de columnas
                fputcsv($file, ['Código', 'Artículo', 'Categoría', 'Unidad', 'Precio'], ';');

                foreach ($productos as $producto) {
                    $unidad = $producto->unidades->first();
                    $unidadNombre = $unidad && $unidad->medida ? substr($unidad->medida->medida_nombre, 0, 3) : 'UND';
                    $precio = $unidad ? number_format($unidad->precio, 2, '.', '') : '0.00';
                    $categoriaNombre = $producto->categoria ? $producto->categoria->cat_nombre : 'Sin categoría';

                    fputcsv($file, [
                        $producto->prod_codigo,
                        $producto->prod_nombre,
                        $categoriaNombre,
                        $unidadNombre,
                        $precio
                    ], ';');
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        // Procesar los datos para el PDF
        $data = [
            'productos' => $productos,
            'local' => 'BOTICA DRMEDINA', // Puedes cambiar esto según necesites
            'fecha' => now()->format('d-m-Y h:i a'),
        ];

        // Cargar la vista
        $html = view('admin.reportes.listaPrecios', $data)->render();

        // Configurar DomPDF
        $options = new Options;
        $options->set('isPhpEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultPaperSize', 'letter');
        $options->set('defaultPaperOrientation', 'portrait');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->render();

        // Devolver el PDF
        return $dompdf->stream('lista_precios_'.now()->format('d-m-Y').'.pdf');
    }
}
