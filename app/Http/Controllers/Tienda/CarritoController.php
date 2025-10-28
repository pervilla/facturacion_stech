<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\ProductoEcommerce;
use Illuminate\Http\Request;

class CarritoController extends Controller
{
    /**
     * Mostrar carrito de compras
     */
    public function index()
    {
        $carrito = $this->obtenerCarrito();
        $items = collect();
        $total = 0;

        if (!empty($carrito)) {
            foreach ($carrito as $productoId => $item) {
                $producto = ProductoEcommerce::with('producto')->find($productoId);
                if ($producto && $producto->activo && $producto->tiene_stock) {
                    $subtotal = $item['cantidad'] * $producto->precio_final;
                    $items->push([
                        'producto' => $producto,
                        'cantidad' => $item['cantidad'],
                        'precio_unitario' => $producto->precio_final,
                        'subtotal' => $subtotal
                    ]);
                    $total += $subtotal;
                }
            }
        }

        $costoEnvio = $this->calcularCostoEnvio($total);
        $totalFinal = $total + $costoEnvio;

        return view('tienda.carrito.index', compact('items', 'total', 'costoEnvio', 'totalFinal'));
    }

    /**
     * Agregar producto al carrito
     */
    public function agregar(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos_ecommerce,id',
            'cantidad' => 'required|integer|min:1'
        ]);

        $producto = ProductoEcommerce::with('producto')->findOrFail($request->producto_id);

        if (!$producto->activo) {
            return response()->json([
                'success' => false,
                'message' => 'Este producto no está disponible'
            ], 400);
        }

        if (!$producto->tiene_stock) {
            return response()->json([
                'success' => false,
                'message' => 'Este producto no tiene stock disponible'
            ], 400);
        }

        $cantidad = $request->cantidad;
        if ($cantidad > $producto->stock_disponible) {
            return response()->json([
                'success' => false,
                'message' => "Solo hay {$producto->stock_disponible} unidades disponibles"
            ], 400);
        }

        $carrito = $this->obtenerCarrito();

        if (isset($carrito[$producto->id])) {
            $nuevaCantidad = $carrito[$producto->id]['cantidad'] + $cantidad;
            if ($nuevaCantidad > $producto->stock_disponible) {
                return response()->json([
                    'success' => false,
                    'message' => "No puedes agregar más de {$producto->stock_disponible} unidades"
                ], 400);
            }
            $carrito[$producto->id]['cantidad'] = $nuevaCantidad;
        } else {
            $carrito[$producto->id] = [
                'cantidad' => $cantidad,
                'precio' => $producto->precio_final,
                'nombre' => $producto->nombre_completo,
                'codigo' => $producto->codigo,
                'imagen' => $producto->imagen_principal
            ];
        }

        $this->guardarCarrito($carrito);

        $totalItems = $this->contarItemsCarrito();

        return response()->json([
            'success' => true,
            'message' => 'Producto agregado al carrito',
            'total_items' => $totalItems,
            'cantidad_producto' => $carrito[$producto->id]['cantidad']
        ]);
    }

    /**
     * Actualizar cantidad en carrito
     */
    public function actualizar(Request $request, $productoId)
    {
        $request->validate([
            'cantidad' => 'required|integer|min:1'
        ]);

        $producto = ProductoEcommerce::findOrFail($productoId);
        $cantidad = $request->cantidad;

        if ($cantidad > $producto->stock_disponible) {
            return response()->json([
                'success' => false,
                'message' => "Solo hay {$producto->stock_disponible} unidades disponibles"
            ], 400);
        }

        $carrito = $this->obtenerCarrito();

        if (isset($carrito[$productoId])) {
            $carrito[$productoId]['cantidad'] = $cantidad;
            $carrito[$productoId]['precio'] = $producto->precio_final; // Actualizar precio por si cambió
            $this->guardarCarrito($carrito);

            $subtotal = $cantidad * $producto->precio_final;
            $totalItems = $this->contarItemsCarrito();
            $totalCarrito = $this->calcularTotalCarrito();

            return response()->json([
                'success' => true,
                'message' => 'Cantidad actualizada',
                'subtotal' => $subtotal,
                'total_items' => $totalItems,
                'total_carrito' => $totalCarrito
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Producto no encontrado en el carrito'
        ], 404);
    }

    /**
     * Eliminar producto del carrito
     */
    public function eliminar($productoId)
    {
        $carrito = $this->obtenerCarrito();

        if (isset($carrito[$productoId])) {
            $nombreProducto = $carrito[$productoId]['nombre'];
            unset($carrito[$productoId]);
            $this->guardarCarrito($carrito);

            $totalItems = $this->contarItemsCarrito();
            $totalCarrito = $this->calcularTotalCarrito();

            return response()->json([
                'success' => true,
                'message' => "'{$nombreProducto}' eliminado del carrito",
                'total_items' => $totalItems,
                'total_carrito' => $totalCarrito
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Producto no encontrado en el carrito'
        ], 404);
    }

    /**
     * Vaciar carrito
     */
    public function vaciar()
    {
        session()->forget('carrito');

        return response()->json([
            'success' => true,
            'message' => 'Carrito vaciado',
            'total_items' => 0,
            'total_carrito' => 0
        ]);
    }

    /**
     * Obtener información del carrito (AJAX)
     */
    public function info()
    {
        $totalItems = $this->contarItemsCarrito();
        $totalCarrito = $this->calcularTotalCarrito();

        return response()->json([
            'total_items' => $totalItems,
            'total_carrito' => $totalCarrito
        ]);
    }

    /**
     * Métodos auxiliares
     */
    private function obtenerCarrito()
    {
        return session()->get('carrito', []);
    }

    private function guardarCarrito($carrito)
    {
        session()->put('carrito', $carrito);
    }

    private function contarItemsCarrito()
    {
        $carrito = $this->obtenerCarrito();
        return array_sum(array_column($carrito, 'cantidad'));
    }

    private function calcularTotalCarrito()
    {
        $carrito = $this->obtenerCarrito();
        $total = 0;

        foreach ($carrito as $item) {
            $total += $item['cantidad'] * $item['precio'];
        }

        return $total;
    }

    private function calcularCostoEnvio($subtotal)
    {
        // Envío gratis para compras mayores a S/ 50
        return $subtotal >= 50 ? 0 : 10;
    }
}
