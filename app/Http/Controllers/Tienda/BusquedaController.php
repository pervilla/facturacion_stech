<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\ProductoEcommerce;
use App\Models\CategoriaEcommerce;
use Illuminate\Http\Request;

class BusquedaController extends Controller
{
    /**
     * Página de resultados de búsqueda
     */
    public function index(Request $request)
    {
        $termino = $request->get('q', '');
        
        if (strlen($termino) < 2) {
            return redirect()->route('tienda.productos.index')
                           ->with('warning', 'Por favor ingresa al menos 2 caracteres para buscar');
        }

        $query = ProductoEcommerce::with(['producto', 'categorias'])
                                 ->activos()
                                 ->conStock();

        // Búsqueda en múltiples campos
        $query->where(function ($q) use ($termino) {
            $q->whereHas('producto', function ($subQ) use ($termino) {
                $subQ->where('prod_nombre', 'like', "%{$termino}%")
                     ->orWhere('prod_codigo', 'like', "%{$termino}%");
            })
            ->orWhere('descripcion_corta', 'like', "%{$termino}%")
            ->orWhere('descripcion_larga', 'like', "%{$termino}%");
            
            // Búsqueda en tags si existen
            if (is_array($termino)) {
                foreach ($termino as $tag) {
                    $q->orWhereJsonContains('tags', $tag);
                }
            } else {
                // Buscar en tags como string
                $q->orWhere('tags', 'like', "%{$termino}%");
            }
        });

        // Filtros adicionales
        if ($request->filled('categoria')) {
            $query->whereHas('categorias', function ($q) use ($request) {
                $q->where('categorias_ecommerce.slug', $request->categoria);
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

        // Ordenamiento por relevancia
        $query->orderBy('destacado', 'desc')
              ->orderBy('orden', 'asc')
              ->orderBy('created_at', 'desc');

        $productos = $query->paginate(12)->appends($request->query());

        // Categorías para filtros
        $categorias = CategoriaEcommerce::activas()
                                       ->withCount(['productos' => function ($query) {
                                           $query->where('activo', true);
                                       }])
                                       ->having('productos_count', '>', 0)
                                       ->orderBy('nombre')
                                       ->get();

        // Sugerencias de búsqueda si no hay resultados
        $sugerencias = [];
        if ($productos->count() === 0) {
            $sugerencias = $this->obtenerSugerencias($termino);
        }

        return view('tienda.busqueda.index', compact(
            'termino',
            'productos',
            'categorias',
            'sugerencias'
        ));
    }

    /**
     * Búsqueda AJAX para autocomplete
     */
    public function autocomplete(Request $request)
    {
        $termino = $request->get('q', '');
        
        if (strlen($termino) < 2) {
            return response()->json(['productos' => [], 'categorias' => []]);
        }

        // Buscar productos
        $productos = ProductoEcommerce::with(['producto'])
                                     ->activos()
                                     ->conStock()
                                     ->where(function ($query) use ($termino) {
                                         $query->whereHas('producto', function ($q) use ($termino) {
                                             $q->where('prod_nombre', 'like', "%{$termino}%")
                                               ->orWhere('prod_codigo', 'like', "%{$termino}%");
                                         });
                                     })
                                     ->limit(5)
                                     ->get();

        // Buscar categorías
        $categorias = CategoriaEcommerce::activas()
                                       ->where('nombre', 'like', "%{$termino}%")
                                       ->limit(3)
                                       ->get();

        return response()->json([
            'productos' => $productos->map(function ($producto) {
                return [
                    'id' => $producto->id,
                    'slug' => $producto->slug,
                    'codigo' => $producto->codigo,
                    'nombre' => $producto->nombre_completo,
                    'precio' => $producto->precio_final,
                    'imagen' => $producto->imagen_principal,
                    'url' => route('tienda.productos.show', $producto->slug)
                ];
            }),
            'categorias' => $categorias->map(function ($categoria) {
                return [
                    'id' => $categoria->id,
                    'nombre' => $categoria->nombre,
                    'slug' => $categoria->slug,
                    'color' => $categoria->color,
                    'url' => route('tienda.categorias.show', $categoria->slug)
                ];
            })
        ]);
    }

    /**
     * Búsqueda rápida AJAX para el header
     */
    public function busquedaRapida(Request $request)
    {
        $termino = $request->get('q', '');

        if (strlen($termino) < 2) {
            return response()->json([
                'productos' => [],
                'total' => 0
            ]);
        }

        $productos = ProductoEcommerce::with(['producto'])
                                     ->activos()
                                     ->conStock()
                                     ->where(function ($query) use ($termino) {
                                         $query->whereHas('producto', function ($q) use ($termino) {
                                             $q->where('prod_nombre', 'like', "%{$termino}%")
                                               ->orWhere('prod_codigo', 'like', "%{$termino}%");
                                         });
                                     })
                                     ->limit(6)
                                     ->get();

        $total = ProductoEcommerce::activos()
                                 ->conStock()
                                 ->where(function ($query) use ($termino) {
                                     $query->whereHas('producto', function ($q) use ($termino) {
                                         $q->where('prod_nombre', 'like', "%{$termino}%")
                                           ->orWhere('prod_codigo', 'like', "%{$termino}%");
                                     });
                                 })
                                 ->count();

        return response()->json([
            'productos' => $productos->map(function ($producto) {
                return [
                    'id' => $producto->id,
                    'nombre' => $producto->nombre_completo,
                    'codigo' => $producto->codigo,
                    'imagen' => $producto->imagen_principal,
                    'precio' => $producto->precio_final,
                    'url' => route('tienda.productos.show', $producto->slug)
                ];
            }),
            'total' => $total,
            'query' => $termino,
            'url_completa' => route('tienda.busqueda.index', ['q' => $termino])
        ]);
    }

    /**
     * Obtener sugerencias de búsqueda
     */
    private function obtenerSugerencias($termino)
    {
        $sugerencias = [];

        // Buscar productos similares
        $productosSimilares = ProductoEcommerce::with(['producto'])
                                              ->activos()
                                              ->conStock()
                                              ->where(function ($query) use ($termino) {
                                                  $palabras = explode(' ', $termino);
                                                  foreach ($palabras as $palabra) {
                                                      if (strlen($palabra) >= 3) {
                                                          $query->orWhereHas('producto', function ($q) use ($palabra) {
                                                              $q->where('prod_nombre', 'like', "%{$palabra}%");
                                                          });
                                                      }
                                                  }
                                              })
                                              ->limit(5)
                                              ->get();

        foreach ($productosSimilares as $producto) {
            $sugerencias[] = [
                'tipo' => 'producto',
                'texto' => $producto->nombre_completo,
                'url' => route('tienda.productos.show', $producto->slug)
            ];
        }

        // Buscar categorías similares
        $categoriasSimilares = CategoriaEcommerce::activas()
                                                ->where('nombre', 'like', "%{$termino}%")
                                                ->limit(3)
                                                ->get();

        foreach ($categoriasSimilares as $categoria) {
            $sugerencias[] = [
                'tipo' => 'categoria',
                'texto' => $categoria->nombre,
                'url' => route('tienda.categorias.show', $categoria->slug)
            ];
        }

        return $sugerencias;
    }
}
