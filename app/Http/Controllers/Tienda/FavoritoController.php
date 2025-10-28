<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\ProductoEcommerce;
use App\Models\FavoritoCliente;
use Illuminate\Http\Request;

class FavoritoController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:cliente');
    }

    /**
     * Toggle favorito (agregar/quitar)
     */
    public function toggle(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos_ecommerce,id'
        ]);

        $cliente = auth('cliente')->user();
        $productoId = $request->producto_id;

        // Verificar que el producto esté activo
        $producto = ProductoEcommerce::where('id', $productoId)
                                   ->where('activo', true)
                                   ->first();

        if (!$producto) {
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado o no disponible'
            ], 404);
        }

        // Verificar si ya está en favoritos
        $favorito = FavoritoCliente::where('cliente_id', $cliente->id)
                                  ->where('producto_id', $productoId)
                                  ->first();

        if ($favorito) {
            // Quitar de favoritos
            $favorito->delete();

            return response()->json([
                'success' => true,
                'action' => 'removed',
                'message' => 'Producto removido de favoritos',
                'is_favorite' => false
            ]);
        } else {
            // Agregar a favoritos
            FavoritoCliente::create([
                'cliente_id' => $cliente->id,
                'producto_id' => $productoId
            ]);

            return response()->json([
                'success' => true,
                'action' => 'added',
                'message' => 'Producto agregado a favoritos',
                'is_favorite' => true
            ]);
        }
    }

    /**
     * Verificar si un producto está en favoritos
     */
    public function verificar(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos_ecommerce,id'
        ]);

        $cliente = auth('cliente')->user();
        $productoId = $request->producto_id;

        $esFavorito = FavoritoCliente::where('cliente_id', $cliente->id)
                                   ->where('producto_id', $productoId)
                                   ->exists();

        return response()->json([
            'is_favorite' => $esFavorito
        ]);
    }

    /**
     * Obtener todos los favoritos del cliente
     */
    public function index()
    {
        $cliente = auth('cliente')->user();

        $favoritos = FavoritoCliente::where('cliente_id', $cliente->id)
                                   ->with(['producto.producto', 'producto.categorias'])
                                   ->whereHas('producto', function ($query) {
                                       $query->where('activo', true);
                                   })
                                   ->orderBy('created_at', 'desc')
                                   ->paginate(12);

        return response()->json([
            'favoritos' => $favoritos->items(),
            'pagination' => [
                'current_page' => $favoritos->currentPage(),
                'last_page' => $favoritos->lastPage(),
                'per_page' => $favoritos->perPage(),
                'total' => $favoritos->total()
            ]
        ]);
    }

    /**
     * Eliminar múltiples favoritos
     */
    public function eliminarMultiples(Request $request)
    {
        $request->validate([
            'productos' => 'required|array',
            'productos.*' => 'exists:productos_ecommerce,id'
        ]);

        $cliente = auth('cliente')->user();

        $eliminados = FavoritoCliente::where('cliente_id', $cliente->id)
                                   ->whereIn('producto_id', $request->productos)
                                   ->delete();

        return response()->json([
            'success' => true,
            'message' => "Se eliminaron {$eliminados} productos de favoritos",
            'eliminados' => $eliminados
        ]);
    }

    /**
     * Limpiar todos los favoritos
     */
    public function limpiar()
    {
        $cliente = auth('cliente')->user();

        $eliminados = FavoritoCliente::where('cliente_id', $cliente->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Todos los favoritos han sido eliminados',
            'eliminados' => $eliminados
        ]);
    }
}
