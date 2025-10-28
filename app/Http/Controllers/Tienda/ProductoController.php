<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\ProductoEcommerce;
use App\Models\CategoriaEcommerce;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    /**
     * Mostrar lista de productos
     */
    public function index(Request $request)
    {
        $query = ProductoEcommerce::with(['producto', 'categorias'])
                                 ->activos()
                                 ->conStock();

        // Filtros
        if ($request->filled('categoria')) {
            $query->whereHas('categorias', function ($q) use ($request) {
                $q->where('categorias_ecommerce.slug', $request->categoria);
            });
        }

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->whereHas('producto', function ($subQ) use ($buscar) {
                    $subQ->where('prod_nombre', 'like', "%{$buscar}%")
                         ->orWhere('prod_codigo', 'like', "%{$buscar}%");
                })
                ->orWhere('descripcion_corta', 'like', "%{$buscar}%")
                ->orWhere('descripcion_larga', 'like', "%{$buscar}%");
            });
        }

        if ($request->filled('precio_min')) {
            $query->where(function ($q) use ($request) {
                $q->where('precio_online', '>=', $request->precio_min)
                  ->orWhereHas('producto.unidades', function ($subQ) use ($request) {
                      $subQ->where('precio', '>=', $request->precio_min);
                  });
            });
        }

        if ($request->filled('precio_max')) {
            $query->where(function ($q) use ($request) {
                $q->where('precio_online', '<=', $request->precio_max)
                  ->orWhereHas('producto.unidades', function ($subQ) use ($request) {
                      $subQ->where('precio', '<=', $request->precio_max);
                  });
            });
        }

        if ($request->filled('destacados')) {
            $query->destacados();
        }

        // Ordenamiento
        $ordenamiento = $request->get('orden', 'relevancia');
        switch ($ordenamiento) {
            case 'precio_asc':
                $query->join('productos', 'productos_ecommerce.producto_id', '=', 'productos.prod_id')
                      ->orderBy('productos.prod_precio_venta_1', 'asc');
                break;
            case 'precio_desc':
                $query->join('productos', 'productos_ecommerce.producto_id', '=', 'productos.prod_id')
                      ->orderBy('productos.prod_precio_venta_1', 'desc');
                break;
            case 'nombre':
                $query->join('productos', 'productos_ecommerce.producto_id', '=', 'productos.prod_id')
                      ->orderBy('productos.prod_nombre', 'asc');
                break;
            case 'recientes':
                $query->orderBy('productos_ecommerce.created_at', 'desc');
                break;
            default: // relevancia
                $query->orderBy('productos_ecommerce.destacado', 'desc')
                      ->orderBy('productos_ecommerce.orden', 'asc')
                      ->orderBy('productos_ecommerce.created_at', 'desc');
                break;
        }

        $productos = $query->select('productos_ecommerce.*')
                          ->paginate(12)
                          ->appends($request->query());

        // Categorías para filtros
        $categorias = CategoriaEcommerce::activas()
                                       ->withCount(['productos' => function ($query) {
                                           $query->where('activo', true);
                                       }])
                                       ->having('productos_count', '>', 0)
                                       ->orderBy('nombre')
                                       ->get();

        // Rangos de precio
        $productosConPrecio = ProductoEcommerce::activos()
                                              ->conStock()
                                              ->with('producto.unidades')
                                              ->get();

        $precios = $productosConPrecio->map(function ($producto) {
            return $producto->precio_final;
        })->filter(function ($precio) {
            return $precio > 0;
        });

        $precioMin = $precios->min() ?? 0;
        $precioMax = $precios->max() ?? 100;

        return view('tienda.productos.index', compact(
            'productos', 
            'categorias', 
            'precioMin', 
            'precioMax'
        ));
    }

    /**
     * Mostrar detalle de un producto
     */
    public function show($slug)
    {
        $producto = ProductoEcommerce::with(['producto', 'categorias'])
                                   ->where('slug', $slug)
                                   ->activos()
                                   ->firstOrFail();

        // Productos relacionados (misma categoría)
        $productosRelacionados = ProductoEcommerce::with(['producto', 'categorias'])
                                                 ->activos()
                                                 ->conStock()
                                                 ->where('id', '!=', $producto->id)
                                                 ->whereHas('categorias', function ($query) use ($producto) {
                                                     $query->whereIn('categorias_ecommerce.id', 
                                                         $producto->categorias->pluck('id'));
                                                 })
                                                 ->limit(4)
                                                 ->get();

        // Si no hay productos relacionados por categoría, mostrar productos destacados
        if ($productosRelacionados->count() < 4) {
            $productosAdicionales = ProductoEcommerce::with(['producto', 'categorias'])
                                                    ->activos()
                                                    ->conStock()
                                                    ->destacados()
                                                    ->where('id', '!=', $producto->id)
                                                    ->whereNotIn('id', $productosRelacionados->pluck('id'))
                                                    ->limit(4 - $productosRelacionados->count())
                                                    ->get();
            
            $productosRelacionados = $productosRelacionados->merge($productosAdicionales);
        }

        // Verificar si está en favoritos (si el usuario está autenticado)
        $esFavorito = false;
        if (auth('cliente')->check()) {
            $esFavorito = $producto->esFavoritoDe(auth('cliente')->id());
        }

        // Cantidad en carrito (si el usuario está autenticado)
        $cantidadEnCarrito = 0;
        if (auth('cliente')->check()) {
            $cantidadEnCarrito = $producto->cantidadEnCarritoDe(auth('cliente')->id());
        }

        return view('tienda.productos.show', compact(
            'producto', 
            'productosRelacionados', 
            'esFavorito', 
            'cantidadEnCarrito'
        ));
    }

    /**
     * Buscar productos (para AJAX)
     */
    public function buscar(Request $request)
    {
        $termino = $request->get('q', '');
        
        if (strlen($termino) < 2) {
            return response()->json(['productos' => []]);
        }

        $productos = ProductoEcommerce::with(['producto', 'categorias'])
                                     ->activos()
                                     ->conStock()
                                     ->where(function ($query) use ($termino) {
                                         $query->whereHas('producto', function ($q) use ($termino) {
                                             $q->where('prod_nombre', 'like', "%{$termino}%")
                                               ->orWhere('prod_codigo', 'like', "%{$termino}%");
                                         })
                                         ->orWhere('descripcion_corta', 'like', "%{$termino}%")
                                         ->orWhere('tags', 'like', "%{$termino}%");
                                     })
                                     ->orderBy('destacado', 'desc')
                                     ->orderBy('orden')
                                     ->limit(20)
                                     ->get();

        return response()->json([
            'productos' => $productos->map(function ($producto) {
                return [
                    'id' => $producto->id,
                    'slug' => $producto->slug,
                    'codigo' => $producto->codigo,
                    'nombre' => $producto->nombre_completo,
                    'descripcion_corta' => $producto->descripcion_corta,
                    'precio' => $producto->precio_final,
                    'imagen' => $producto->imagen_principal,
                    'stock' => $producto->stock_disponible,
                    'tiene_stock' => $producto->tiene_stock,
                    'destacado' => $producto->destacado,
                    'url' => route('tienda.productos.show', $producto->slug),
                    'categorias' => $producto->categorias->map(function ($cat) {
                        return [
                            'nombre' => $cat->nombre,
                            'color' => $cat->color,
                            'slug' => $cat->slug
                        ];
                    })
                ];
            })
        ]);
    }

    /**
     * Obtener productos por categoría (AJAX)
     */
    public function porCategoria(Request $request, $categoriaSlug)
    {
        $categoria = CategoriaEcommerce::where('slug', $categoriaSlug)
                                      ->activas()
                                      ->firstOrFail();

        $productos = ProductoEcommerce::with(['producto', 'categorias'])
                                     ->activos()
                                     ->conStock()
                                     ->whereHas('categorias', function ($query) use ($categoria) {
                                         $query->where('categorias_ecommerce.id', $categoria->id);
                                     })
                                     ->orderBy('destacado', 'desc')
                                     ->orderBy('orden')
                                     ->limit($request->get('limit', 12))
                                     ->get();

        return response()->json([
            'categoria' => [
                'id' => $categoria->id,
                'nombre' => $categoria->nombre,
                'descripcion' => $categoria->descripcion,
                'color' => $categoria->color
            ],
            'productos' => $productos->map(function ($producto) {
                return [
                    'id' => $producto->id,
                    'slug' => $producto->slug,
                    'codigo' => $producto->codigo,
                    'nombre' => $producto->nombre_completo,
                    'descripcion_corta' => $producto->descripcion_corta,
                    'precio' => $producto->precio_final,
                    'imagen' => $producto->imagen_principal,
                    'stock' => $producto->stock_disponible,
                    'tiene_stock' => $producto->tiene_stock,
                    'destacado' => $producto->destacado,
                    'url' => route('tienda.productos.show', $producto->slug)
                ];
            })
        ]);
    }

    /**
     * Obtener información rápida de un producto (para modales)
     */
    public function infoRapida($id)
    {
        $producto = ProductoEcommerce::with(['producto', 'categorias'])
                                   ->activos()
                                   ->findOrFail($id);

        return response()->json([
            'id' => $producto->id,
            'slug' => $producto->slug,
            'codigo' => $producto->codigo,
            'nombre' => $producto->nombre_completo,
            'descripcion_corta' => $producto->descripcion_corta,
            'descripcion_larga' => $producto->descripcion_larga,
            'precio' => $producto->precio_final,
            'precio_original' => $producto->precio_base,
            'imagenes' => $producto->imagenes ?: [$producto->imagen_principal],
            'stock' => $producto->stock_disponible,
            'tiene_stock' => $producto->tiene_stock,
            'destacado' => $producto->destacado,
            'tags' => $producto->tags,
            'url' => route('tienda.productos.show', $producto->slug),
            'categorias' => $producto->categorias->map(function ($cat) {
                return [
                    'nombre' => $cat->nombre,
                    'color' => $cat->color,
                    'slug' => $cat->slug
                ];
            })
        ]);
    }

    /**
     * Vista rápida del producto (AJAX)
     */
    public function vistaRapida(Request $request)
    {
        $productoId = $request->get('id');

        $producto = ProductoEcommerce::with(['producto', 'categorias'])
                                   ->where('id', $productoId)
                                   ->activos()
                                   ->first();

        if (!$producto) {
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado'
            ]);
        }

        $html = view('tienda.partials.vista-rapida', compact('producto'))->render();

        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }
}
