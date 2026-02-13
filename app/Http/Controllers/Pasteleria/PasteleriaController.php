<?php

namespace App\Http\Controllers\Pasteleria;

use App\Http\Controllers\Controller;
use App\Models\ProductoEcommerce;
use App\Models\CategoriaEcommerce;
use Illuminate\Http\Request;

class PasteleriaController extends Controller
{
    /**
     * Página principal de la pastelería
     */
    public function index()
    {
        // Producto en banner principal
        $productoBanner = ProductoEcommerce::with(['producto', 'categorias'])
                                          ->activos()
                                          ->porTema('pasteleria')
                                          ->bannerPrincipal()
                                          ->conStock()
                                          ->first();

        // Productos destacados
        $productosDestacados = ProductoEcommerce::with(['producto', 'categorias'])
                                               ->activos()
                                               ->porTema('pasteleria')
                                               ->destacados()
                                               ->conStock()
                                               ->orderBy('orden')
                                               ->limit(8)
                                               ->get();

        // Productos más recientes
        $productosRecientes = ProductoEcommerce::with(['producto', 'categorias'])
                                             ->activos()
                                             ->porTema('pasteleria')
                                             ->conStock()
                                             ->orderBy('created_at', 'desc')
                                             ->limit(8)
                                             ->get();

        // Categorías principales
        $categorias = CategoriaEcommerce::activas()
                                       ->porTema('pasteleria')
                                       ->withCount(['productos' => function ($query) {
                                           $query->where('activo', true);
                                       }])
                                       ->having('productos_count', '>', 0)
                                       ->orderBy('orden')
                                       ->limit(8)
                                       ->get();

        // Estadísticas para mostrar
        $estadisticas = [
            'total_productos' => ProductoEcommerce::activos()->porTema('pasteleria')->conStock()->count(),
            'categorias_disponibles' => $categorias->count(),
            'productos_destacados' => $productosDestacados->count(),
        ];

        return view('pasteleria.index', compact(
            'productoBanner',
            'productosDestacados', 
            'productosRecientes',
            'categorias',
            'estadisticas'
        ));
    }

    // Puedes agregar más métodos aquí si necesitas otras páginas específicas de pastelería
}