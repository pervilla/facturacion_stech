<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\ProductoEcommerce;
use App\Models\CategoriaEcommerce;
use Illuminate\Http\Request;

class TiendaController extends Controller
{
    /**
     * Página principal de la tienda
     */
    public function index()
    {
        // Producto en banner principal
        $productoBanner = ProductoEcommerce::with(['producto', 'categorias'])
                                          ->activos()
                                          ->porTema('tienda')
                                          ->bannerPrincipal()
                                          ->conStock()
                                          ->first();

        // Productos destacados
        $productosDestacados = ProductoEcommerce::with(['producto', 'categorias'])
                                               ->activos()
                                               ->porTema('tienda')
                                               ->destacados()
                                               ->conStock()
                                               ->orderBy('orden')
                                               ->limit(8)
                                               ->get();

        // Productos más recientes
        $productosRecientes = ProductoEcommerce::with(['producto', 'categorias'])
                                             ->activos()
                                             ->porTema('tienda')
                                             ->conStock()
                                             ->orderBy('created_at', 'desc')
                                             ->limit(8)
                                             ->get();

        // Categorías principales
        $categorias = CategoriaEcommerce::activas()
                                       ->porTema('tienda')
                                       ->withCount(['productos' => function ($query) {
                                           $query->where('activo', true);
                                       }])
                                       ->having('productos_count', '>', 0)
                                       ->orderBy('orden')
                                       ->limit(8)
                                       ->get();

        // Estadísticas para mostrar
        $estadisticas = [
            'total_productos' => ProductoEcommerce::activos()->porTema('tienda')->conStock()->count(),
            'categorias_disponibles' => $categorias->count(),
            'productos_destacados' => $productosDestacados->count(),
        ];

        return view('tienda.index', compact(
            'productoBanner',
            'productosDestacados', 
            'productosRecientes',
            'categorias',
            'estadisticas'
        ));
    }

    /**
     * Página de información/acerca de
     */
    public function acercaDe()
    {
        return view('tienda.acerca-de');
    }

    /**
     * Página de contacto
     */
    public function contacto()
    {
        return view('tienda.contacto');
    }

    /**
     * Procesar formulario de contacto
     */
    public function enviarContacto(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'telefono' => 'nullable|string|max:20',
            'asunto' => 'required|string|max:200',
            'mensaje' => 'required|string|max:1000'
        ]);

        // Aquí podrías enviar el email o guardar en base de datos
        // Por ahora solo mostrar mensaje de éxito
        
        return redirect()->back()->with('success', 
            'Gracias por contactarnos. Te responderemos pronto.');
    }

    /**
     * Página de términos y condiciones
     */
    public function terminos()
    {
        return view('tienda.terminos');
    }

    /**
     * Página de política de privacidad
     */
    public function privacidad()
    {
        return view('tienda.privacidad');
    }

    /**
     * Página de preguntas frecuentes
     */
    public function faq()
    {
        $faqs = [
            [
                'pregunta' => '¿Cómo puedo realizar un pedido?',
                'respuesta' => 'Puedes realizar un pedido navegando por nuestros productos, agregándolos al carrito y siguiendo el proceso de checkout. Necesitarás registrarte o iniciar sesión para completar tu compra.'
            ],
            [
                'pregunta' => '¿Qué métodos de pago aceptan?',
                'respuesta' => 'Aceptamos pagos mediante Yape, Plin, transferencias bancarias y depósitos. Deberás enviar el comprobante de pago para que podamos procesar tu pedido.'
            ],
            [
                'pregunta' => '¿Cuánto tiempo tarda la entrega?',
                'respuesta' => 'Las entregas se realizan en un plazo de 24 a 48 horas en Lima Metropolitana. Para provincias, el tiempo puede variar entre 3 a 5 días hábiles.'
            ],
            [
                'pregunta' => '¿Puedo cancelar mi pedido?',
                'respuesta' => 'Puedes cancelar tu pedido mientras esté en estado "Pendiente". Una vez confirmado y en preparación, no es posible cancelarlo.'
            ],
            [
                'pregunta' => '¿Los productos requieren receta médica?',
                'respuesta' => 'Algunos productos pueden requerir receta médica. Esto se indica claramente en la descripción del producto. Para medicamentos con receta, deberás enviar una foto de la receta.'
            ],
            [
                'pregunta' => '¿Cómo puedo rastrear mi pedido?',
                'respuesta' => 'Puedes rastrear tu pedido desde tu cuenta, en la sección "Mis Pedidos". Allí verás el estado actual y el historial de tu pedido.'
            ]
        ];

        return view('tienda.faq', compact('faqs'));
    }

    /**
     * Obtener productos para AJAX
     */
    public function productosAjax(Request $request)
    {
        $query = ProductoEcommerce::with(['producto', 'categorias'])
                                 ->activos()
                                 ->porTema('tienda')
                                 ->conStock();

        // Filtros
        if ($request->filled('categoria')) {
            $query->whereHas('categorias', function ($q) use ($request) {
                $q->where('categoria_ecommerce_id', $request->categoria);
            });
        }

        if ($request->filled('destacados')) {
            $query->destacados();
        }

        if ($request->filled('recientes')) {
            $query->orderBy('created_at', 'desc');
        } else {
            $query->orderBy('orden')->orderBy('created_at', 'desc');
        }

        $productos = $query->limit($request->get('limit', 12))->get();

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
                    'categorias' => $producto->categorias->map(function ($cat) {
                        return [
                            'nombre' => $cat->nombre,
                            'color' => $cat->color
                        ];
                    })
                ];
            })
        ]);
    }

    /**
     * Obtener categorías para AJAX
     */
    public function categoriasAjax()
    {
        $categorias = CategoriaEcommerce::activas()
                                       ->porTema('tienda')
                                       ->withCount(['productos' => function ($query) {
                                           $query->where('activo', true);
                                       }])
                                       ->having('productos_count', '>', 0)
                                       ->orderBy('orden')
                                       ->get();

        return response()->json([
            'categorias' => $categorias->map(function ($categoria) {
                return [
                    'id' => $categoria->id,
                    'nombre' => $categoria->nombre,
                    'slug' => $categoria->slug,
                    'color' => $categoria->color,
                    'imagen' => $categoria->imagen,
                    'productos_count' => $categoria->productos_count
                ];
            })
        ]);
    }

    /**
     * Buscar productos (para autocomplete)
     */
    public function buscarProductos(Request $request)
    {
        $termino = $request->get('q', '');
        
        if (strlen($termino) < 2) {
            return response()->json(['productos' => []]);
        }

        $productos = ProductoEcommerce::with(['producto'])
                                     ->activos()
                                     ->porTema('tienda')
                                     ->conStock()
                                     ->where(function ($query) use ($termino) {
                                         $query->whereHas('producto', function ($q) use ($termino) {
                                             $q->where('prod_nombre', 'like', "%{$termino}%")
                                               ->orWhere('prod_codigo', 'like', "%{$termino}%");
                                         });
                                     })
                                     ->limit(10)
                                     ->get();

        return response()->json([
            'productos' => $productos->map(function ($producto) {
                return [
                    'id' => $producto->id,
                    'slug' => $producto->slug,
                    'codigo' => $producto->codigo,
                    'nombre' => $producto->nombre_completo,
                    'precio' => $producto->precio_final,
                    'imagen' => $producto->imagen_principal
                ];
            })
        ]);
    }
}
