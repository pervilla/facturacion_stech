<?php

namespace Database\Seeders;

use App\Models\Pedido;
use App\Models\DetallePedido;
use App\Models\ClienteEcommerce;
use App\Models\ProductoEcommerce;
use App\Models\DireccionCliente;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class PedidoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clientes = ClienteEcommerce::all();
        $productos = ProductoEcommerce::where('activo', true)->get();

        if ($clientes->isEmpty() || $productos->isEmpty()) {
            $this->command->warn('No hay clientes o productos disponibles para crear pedidos');
            return;
        }

        $estados = ['pendiente', 'confirmado', 'preparando', 'enviado', 'entregado'];
        $estadosPago = ['pendiente', 'pagado', 'rechazado'];
        $metodosPago = ['yape', 'plin', 'transferencia', 'deposito'];

        // Crear 20 pedidos de prueba
        for ($i = 1; $i <= 20; $i++) {
            $cliente = $clientes->random();
            $direccion = DireccionCliente::where('cliente_id', $cliente->id)->first();

            if (!$direccion) {
                // Crear una dirección básica si no existe
                $direccion = DireccionCliente::create([
                    'cliente_id' => $cliente->id,
                    'alias' => 'Casa',
                    'direccion' => 'Av. Principal 123',
                    'referencia' => 'Referencia de prueba',
                    'distrito' => 'Lima',
                    'provincia' => 'Lima',
                    'departamento' => 'Lima',
                    'codigo_postal' => '15001',
                    'predeterminada' => true
                ]);
            }

            // Fecha aleatoria en los últimos 30 días
            $fechaCreacion = Carbon::now()->subDays(rand(0, 30));

            $pedido = Pedido::create([
                'numero_pedido' => $this->generarNumeroPedido($fechaCreacion),
                'cliente_id' => $cliente->id,
                'cliente_nombre' => $cliente->nombre_completo,
                'cliente_email' => $cliente->email,
                'cliente_telefono' => $cliente->telefono ?? '999999999',
                'direccion_entrega' => $direccion->direccion_completa,
                'distrito_entrega' => $direccion->distrito,
                'subtotal' => 0, // Se calculará después
                'costo_envio' => rand(0, 1) ? 10 : 0, // 50% gratis
                'total' => 0, // Se calculará después
                'metodo_pago' => $metodosPago[array_rand($metodosPago)],
                'estado' => $estados[array_rand($estados)],
                'estado_pago' => $estadosPago[array_rand($estadosPago)],
                'observaciones' => rand(0, 1) ? 'Observaciones de prueba para el pedido' : null,
                'created_at' => $fechaCreacion,
                'updated_at' => $fechaCreacion
            ]);

            // Agregar 1-4 productos al pedido
            $cantidadProductos = rand(1, 4);
            $subtotal = 0;

            for ($j = 0; $j < $cantidadProductos; $j++) {
                $producto = $productos->random();
                $cantidad = rand(1, 3);
                $precioUnitario = $producto->precio_final;
                $subtotalItem = $cantidad * $precioUnitario;

                DetallePedido::create([
                    'pedido_id' => $pedido->id,
                    'producto_id' => $producto->id,
                    'producto_codigo' => $producto->codigo,
                    'producto_nombre' => $producto->nombre_completo,
                    'producto_descripcion' => $producto->descripcion_corta,
                    'precio_unitario' => $precioUnitario,
                    'cantidad' => $cantidad,
                    'subtotal' => $subtotalItem
                ]);

                $subtotal += $subtotalItem;
            }

            // Actualizar totales del pedido
            $total = $subtotal + $pedido->costo_envio;
            $pedido->update([
                'subtotal' => $subtotal,
                'total' => $total
            ]);

            // Agregar fechas específicas según el estado
            if ($pedido->estado === 'confirmado') {
                $pedido->update(['fecha_confirmacion' => $fechaCreacion->addHours(2)]);
            } elseif ($pedido->estado === 'enviado') {
                $pedido->update([
                    'fecha_confirmacion' => $fechaCreacion->addHours(2),
                    'fecha_envio' => $fechaCreacion->addDays(1)
                ]);
            } elseif ($pedido->estado === 'entregado') {
                $pedido->update([
                    'fecha_confirmacion' => $fechaCreacion->addHours(2),
                    'fecha_envio' => $fechaCreacion->addDays(1),
                    'fecha_entrega' => $fechaCreacion->addDays(3)
                ]);
            }
        }

        $this->command->info('20 pedidos de prueba creados exitosamente.');
    }

    /**
     * Generar número de pedido basado en fecha
     */
    private function generarNumeroPedido($fecha)
    {
        $fechaStr = $fecha->format('Ymd');
        $ultimo = Pedido::where('numero_pedido', 'like', "{$fechaStr}%")->count();
        $siguiente = str_pad($ultimo + 1, 4, '0', STR_PAD_LEFT);
        
        return $fechaStr . $siguiente;
    }
}
