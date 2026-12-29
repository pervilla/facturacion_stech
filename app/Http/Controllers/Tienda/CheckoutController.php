<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\ProductoEcommerce;
use App\Models\DireccionCliente;
use App\Models\Pedido;
use App\Models\DetallePedido;
use App\Notifications\PedidoConfirmado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CheckoutController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:cliente');
    }

    /**
     * Mostrar página de checkout
     */
    public function index()
    {
        $cliente = auth('cliente')->user();

        // Obtener items del carrito
        $carrito = session()->get('carrito', []);

        if (empty($carrito)) {
            return redirect()->route('tienda.carrito.index')
                           ->with('warning', 'Tu carrito está vacío');
        }

        $items = collect();
        $subtotal = 0;

        foreach ($carrito as $productoId => $item) {
            $producto = ProductoEcommerce::with('producto')->find($productoId);
            if ($producto && $producto->activo && $producto->tiene_stock) {
                $itemSubtotal = $item['cantidad'] * $producto->precio_final;
                $items->push([
                    'producto' => $producto,
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $producto->precio_final,
                    'subtotal' => $itemSubtotal
                ]);
                $subtotal += $itemSubtotal;
            }
        }

        if ($items->isEmpty()) {
            return redirect()->route('tienda.carrito.index')
                           ->with('warning', 'No hay productos válidos en tu carrito');
        }

        // Calcular costos
        $costoEnvio = $this->calcularCostoEnvio($subtotal);
        $total = $subtotal + $costoEnvio;

        // Obtener direcciones del cliente
        $direcciones = DireccionCliente::where('cliente_id', $cliente->id)
                                      ->orderBy('predeterminada', 'desc')
                                      ->orderBy('created_at', 'desc')
                                      ->get();

        return view('tienda.checkout.index', compact(
            'items',
            'subtotal',
            'costoEnvio',
            'total',
            'direcciones',
            'cliente'
        ));
    }

    /**
     * Procesar el pedido
     */
    public function procesar(Request $request)
    {
        $request->validate([
            'direccion_id' => 'required|exists:direcciones_clientes,id',
            'metodo_pago' => 'required|in:yape,plin,transferencia,deposito',
            'observaciones' => 'nullable|string|max:500',
            'comprobante_pago' => 'required|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        $cliente = auth('cliente')->user();

        // Verificar que la dirección pertenece al cliente
        $direccion = DireccionCliente::where('id', $request->direccion_id)
                                    ->where('cliente_id', $cliente->id)
                                    ->firstOrFail();

        // Obtener items del carrito
        $carrito = session()->get('carrito', []);

        if (empty($carrito)) {
            return redirect()->route('tienda.carrito.index')
                           ->with('error', 'Tu carrito está vacío');
        }

        DB::beginTransaction();
        $comprobantePath = null;

        try {
            // Calcular totales
            $subtotal = 0;
            $itemsValidos = [];

            foreach ($carrito as $productoId => $item) {
                $producto = ProductoEcommerce::with('producto')->find($productoId);

                if (!$producto || !$producto->activo || !$producto->tiene_stock) {
                    throw new \Exception("El producto {$item['nombre']} ya no está disponible");
                }

                if ($item['cantidad'] > $producto->stock_disponible) {
                    throw new \Exception("No hay suficiente stock para {$producto->nombre_completo}");
                }

                $itemSubtotal = $item['cantidad'] * $producto->precio_final;
                $subtotal += $itemSubtotal;

                $itemsValidos[] = [
                    'producto' => $producto,
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $producto->precio_final,
                    'subtotal' => $itemSubtotal
                ];
            }

            $costoEnvio = $this->calcularCostoEnvio($subtotal);
            $total = $subtotal + $costoEnvio;

            // Subir comprobante de pago (disco privado; se sirve con autorización)
            if ($request->hasFile('comprobante_pago')) {
                $archivo = $request->file('comprobante_pago');
                $nombreArchivo = time() . '_' . $cliente->id . '_' . bin2hex(random_bytes(8)) . '.' . $archivo->extension();
                $comprobantePath = $archivo->storeAs('comprobantes', $nombreArchivo, 'local');
            }

            // Crear el pedido
            $pedido = Pedido::create([
                'numero_pedido' => $this->generarNumeroPedido(),
                'cliente_id' => $cliente->id,
                'cliente_nombre' => $cliente->nombre_completo,
                'cliente_email' => $cliente->email,
                'cliente_telefono' => $cliente->telefono,
                'direccion_entrega' => $direccion->direccion_completa,
                'distrito_entrega' => $direccion->distrito ?? 'Lima',
                'subtotal' => $subtotal,
                'costo_envio' => $costoEnvio,
                'total' => $total,
                'metodo_pago' => $request->metodo_pago,
                'estado' => 'pendiente',
                'estado_pago' => 'pendiente',
                'observaciones' => $request->observaciones,
                'comprobante_pago' => $comprobantePath,
            ]);

            // Crear detalles del pedido
            foreach ($itemsValidos as $item) {
                DetallePedido::create([
                    'pedido_id' => $pedido->id,
                    'producto_id' => $item['producto']->id,
                    'producto_codigo' => $item['producto']->codigo,
                    'producto_nombre' => $item['producto']->nombre_completo,
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $item['subtotal']
                ]);
            }

            // Enviar notificación de pedido confirmado
            $cliente->notify(new PedidoConfirmado($pedido));

            // Limpiar carrito
            session()->forget('carrito');

            DB::commit();

            return redirect()->route('tienda.checkout.confirmacion', $pedido->id)
                           ->with('success', '¡Pedido realizado exitosamente!');

        } catch (\Exception $e) {
            DB::rollback();

            if ($comprobantePath) {
                Storage::disk('local')->delete($comprobantePath);
            }

            return redirect()->back()
                           ->with('error', 'Error al procesar el pedido: ' . $e->getMessage())
                           ->withInput();
        }
    }

    /**
     * Página de confirmación
     */
    public function confirmacion($pedidoId)
    {
        $cliente = auth('cliente')->user();

        $pedido = Pedido::where('id', $pedidoId)
                       ->where('cliente_id', $cliente->id)
                       ->with('detalles')
                       ->firstOrFail();

        return view('tienda.checkout.confirmacion', compact('pedido'));
    }

    /**
     * Calcular costo de envío
     */
    private function calcularCostoEnvio($subtotal)
    {
        // Envío gratis para compras mayores a S/ 50
        return $subtotal >= 50 ? 0 : 10;
    }

    /**
     * Generar número de pedido único
     */
    private function generarNumeroPedido()
    {
        $fecha = date('Ymd');
        $ultimo = Pedido::whereDate('created_at', today())
                       ->count() + 1;

        return $fecha . str_pad($ultimo, 4, '0', STR_PAD_LEFT);
    }
}
