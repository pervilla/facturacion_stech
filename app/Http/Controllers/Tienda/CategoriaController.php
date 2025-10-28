<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\CategoriaEcommerce;
use App\Models\ProductoEcommerce;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    /**
     * Mostrar productos de una categoría
     */
    public function show($slug, Request $request)
    {
        $categoria = CategoriaEcommerce::where('slug', $slug)
                                      ->activas()
                                      ->firstOrFail();

        $query = ProductoEcommerce::with(['producto', 'categorias'])
                                 ->activos()
                                 ->conStock()
                                 ->whereHas('categorias', function ($q) use ($categoria) {
                                     $q->where('categorias_ecommerce.id', $categoria->id);
                                 });

        // Filtros adicionales
        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->whereHas('producto', function ($subQ) use ($buscar) {
                    $subQ->where('prod_nombre', 'like', "%{$buscar}%")
                         ->orWhere('prod_codigo', 'like', "%{$buscar}%");
                })
                ->orWhere('descripcion_corta', 'like', "%{$buscar}%");
            });
        }

        if ($request->filled('precio_min')) {
            $query->whereHas('producto', function ($q) use ($request) {
                $q->where('prod_precio_venta_1', '>=', $request->precio_min);
            });
        }

        if ($request->filled('precio_max')) {
            $query->whereHas('producto', function ($q) use ($request) {
                $q->where('prod_precio_venta_1', '<=', $request->precio_max);
            });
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
                      ->orderBy('productos_ecommerce.orden', 'asc');
                break;
        }

        $productos = $query->select('productos_ecommerce.*')
                          ->paginate(12)
                          ->appends($request->query());

        // Otras categorías relacionadas
        $categoriasRelacionadas = CategoriaEcommerce::activas()
                                                   ->where('id', '!=', $categoria->id)
                                                   ->withCount(['productos' => function ($query) {
                                                       $query->where('activo', true);
                                                   }])
                                                   ->having('productos_count', '>', 0)
                                                   ->orderBy('orden')
                                                   ->limit(6)
                                                   ->get();

        // Rangos de precio para esta categoría
        $productosConPrecio = ProductoEcommerce::activos()
                                              ->conStock()
                                              ->whereHas('categorias', function ($q) use ($categoria) {
                                                  $q->where('categorias_ecommerce.id', $categoria->id);
                                              })
                                              ->with('producto.unidades')
                                              ->get();

        $precios = $productosConPrecio->map(function ($producto) {
            return $producto->precio_final;
        })->filter(function ($precio) {
            return $precio > 0;
        });

        $precioMin = $precios->min() ?? 0;
        $precioMax = $precios->max() ?? 100;

        return view('tienda.categorias.show', compact(
            'categoria',
            'productos',
            'categoriasRelacionadas',
            'precioMin',
            'precioMax'
        ));
    }
}
