<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Models\ClienteEcommerce;
use App\Notifications\PedidoConfirmado;
use App\Notifications\EstadoPedidoCambiado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PedidoEcommerceController extends Controller
{
    /**
     * Mostrar lista de pedidos
     */
    public function index(Request $request)
    {
        $query = Pedido::with(['cliente', 'detalles']);

        // Filtros
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('estado_pago')) {
            $query->where('estado_pago', $request->estado_pago);
        }

        if ($request->filled('metodo_pago')) {
            $query->where('metodo_pago', $request->metodo_pago);
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->fecha_hasta);
        }

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('numero_pedido', 'like', "%{$buscar}%")
                  ->orWhere('cliente_nombre', 'like', "%{$buscar}%")
                  ->orWhere('cliente_email', 'like', "%{$buscar}%");
            });
        }

        $pedidos = $query->orderBy('created_at', 'desc')->paginate(20);

        // Estadísticas con manejo de errores
        try {
            $estadisticas = [
                'total_pedidos' => Pedido::count(),
                'pedidos_pendientes' => Pedido::where('estado', 'pendiente')->count(),
                'pedidos_confirmados' => Pedido::where('estado', 'confirmado')->count(),
                'pedidos_enviados' => Pedido::where('estado', 'enviado')->count(),
                'pedidos_entregados' => Pedido::where('estado', 'entregado')->count(),
                'ventas_mes' => Pedido::whereMonth('created_at', now()->month)
                                     ->whereYear('created_at', now()->year)
                                     ->where('estado_pago', 'pagado')
                                     ->sum('total') ?? 0,
                'ventas_hoy' => Pedido::whereDate('created_at', today())
                                     ->where('estado_pago', 'pagado')
                                     ->sum('total') ?? 0
            ];
        } catch (\Exception $e) {
            // Estadísticas por defecto en caso de error
            $estadisticas = [
                'total_pedidos' => 0,
                'pedidos_pendientes' => 0,
                'pedidos_confirmados' => 0,
                'pedidos_enviados' => 0,
                'pedidos_entregados' => 0,
                'ventas_mes' => 0,
                'ventas_hoy' => 0
            ];

            \Log::error('Error al obtener estadísticas de pedidos: ' . $e->getMessage());
        }

        return view('admin.ecommerce.pedidos.index', compact('pedidos', 'estadisticas'));
    }

    /**
     * Mostrar detalle de un pedido
     */
    public function show($id)
    {
        $pedido = Pedido::with(['cliente', 'detalles.producto'])->findOrFail($id);
        
        return view('admin.ecommerce.pedidos.show', compact('pedido'));
    }

    /**
     * Actualizar estado del pedido
     */
    public function actualizarEstado(Request $request, $id)
    {
        $request->validate([
            'estado' => 'required|in:pendiente,confirmado,preparando,enviado,entregado,cancelado',
            'observaciones_admin' => 'nullable|string|max:500'
        ]);

        $pedido = Pedido::findOrFail($id);
        $estadoAnterior = $pedido->estado;
        
        $pedido->update([
            'estado' => $request->estado,
            'observaciones_admin' => $request->observaciones_admin,
            'fecha_actualizacion' => now()
        ]);

        // Enviar notificación si el estado cambió
        if ($estadoAnterior !== $request->estado && $pedido->cliente) {
            $pedido->cliente->notify(new EstadoPedidoCambiado($pedido, $estadoAnterior));
        }

        return redirect()->back()->with('success', 'Estado del pedido actualizado correctamente');
    }

    /**
     * Actualizar estado del pago
     */
    public function actualizarEstadoPago(Request $request, $id)
    {
        $request->validate([
            'estado_pago' => 'required|in:pendiente,confirmado,rechazado',
            'observaciones_pago' => 'nullable|string|max:500'
        ]);

        $pedido = Pedido::findOrFail($id);
        
        $pedido->update([
            'estado_pago' => $request->estado_pago,
            'observaciones_pago' => $request->observaciones_pago,
            'fecha_pago' => $request->estado_pago === 'confirmado' ? now() : null
        ]);

        // Si se confirma el pago, actualizar estado del pedido automáticamente
        if ($request->estado_pago === 'confirmado' && $pedido->estado === 'pendiente') {
            $pedido->update(['estado' => 'confirmado']);
        }

        return redirect()->back()->with('success', 'Estado del pago actualizado correctamente');
    }

    /**
     * Ver comprobante de pago
     */
    public function verComprobante($id)
    {
        $pedido = Pedido::findOrFail($id);
        
        if (!$pedido->comprobante_pago) {
            abort(404, 'No hay comprobante de pago');
        }

        $path = ltrim(str_replace('/storage/', '', $pedido->comprobante_pago), '/');

        if ($path === '' || str_contains($path, '..')) {
            abort(404, 'Archivo no encontrado');
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path);
            }
        }

        abort(404, 'Archivo no encontrado');
    }

    /**
     * Exportar pedidos a Excel
     */
    public function exportar(Request $request)
    {
        // Implementar exportación a Excel
        return redirect()->back()->with('info', 'Funcionalidad de exportación en desarrollo');
    }

    /**
     * Dashboard de pedidos
     */
    public function dashboard()
    {
        $hoy = today();
        $mesActual = now()->startOfMonth();
        
        $estadisticas = [
            // Pedidos de hoy
            'pedidos_hoy' => Pedido::whereDate('created_at', $hoy)->count(),
            'ventas_hoy' => Pedido::whereDate('created_at', $hoy)->sum('total'),
            
            // Pedidos del mes
            'pedidos_mes' => Pedido::where('created_at', '>=', $mesActual)->count(),
            'ventas_mes' => Pedido::where('created_at', '>=', $mesActual)->sum('total'),
            
            // Estados
            'pendientes' => Pedido::where('estado', 'pendiente')->count(),
            'confirmados' => Pedido::where('estado', 'confirmado')->count(),
            'enviados' => Pedido::where('estado', 'enviado')->count(),
            'entregados' => Pedido::where('estado', 'entregado')->count(),
            
            // Pagos
            'pagos_pendientes' => Pedido::where('estado_pago', 'pendiente')->count(),
            'pagos_confirmados' => Pedido::where('estado_pago', 'confirmado')->count(),
        ];

        // Pedidos recientes
        $pedidosRecientes = Pedido::with('cliente')
                                 ->orderBy('created_at', 'desc')
                                 ->limit(10)
                                 ->get();

        // Ventas por día (últimos 7 días)
        $ventasPorDia = [];
        for ($i = 6; $i >= 0; $i--) {
            $fecha = now()->subDays($i);
            $ventasPorDia[] = [
                'fecha' => $fecha->format('d/m'),
                'ventas' => Pedido::whereDate('created_at', $fecha)->sum('total')
            ];
        }

        // Métodos de pago más usados
        $metodosPago = Pedido::selectRaw('metodo_pago, COUNT(*) as total')
                            ->groupBy('metodo_pago')
                            ->orderBy('total', 'desc')
                            ->get();

        return view('admin.ecommerce.dashboard', compact(
            'estadisticas', 
            'pedidosRecientes', 
            'ventasPorDia', 
            'metodosPago'
        ));
    }

    /**
     * Eliminar pedido (solo si está cancelado)
     */
    public function destroy($id)
    {
        $pedido = Pedido::findOrFail($id);
        
        if ($pedido->estado !== 'cancelado') {
            return redirect()->back()->with('error', 'Solo se pueden eliminar pedidos cancelados');
        }

        // Eliminar comprobante si existe
        if ($pedido->comprobante_pago) {
            $path = ltrim(str_replace('/storage/', '', $pedido->comprobante_pago), '/');
            foreach (['local', 'public'] as $disk) {
                if ($path !== '' && ! str_contains($path, '..') && Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }
        }

        $pedido->delete();

        return redirect()->route('admin.ecommerce.pedidos.index')
                        ->with('success', 'Pedido eliminado correctamente');
    }

    /**
     * Cancelar pedido
     */
    public function cancelar(Request $request, $id)
    {
        $request->validate([
            'motivo_cancelacion' => 'required|string|max:500'
        ]);

        $pedido = Pedido::findOrFail($id);
        
        if (in_array($pedido->estado, ['enviado', 'entregado'])) {
            return redirect()->back()->with('error', 'No se puede cancelar un pedido que ya fue enviado o entregado');
        }

        $pedido->update([
            'estado' => 'cancelado',
            'motivo_cancelacion' => $request->motivo_cancelacion,
            'fecha_cancelacion' => now()
        ]);

        return redirect()->back()->with('success', 'Pedido cancelado correctamente');
    }
}
