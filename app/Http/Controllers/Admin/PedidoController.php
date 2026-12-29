<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PedidoController extends Controller
{
    /**
     * Display a listing of the resource.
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

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('numero_pedido', 'like', "%{$buscar}%")
                  ->orWhere('cliente_nombre', 'like', "%{$buscar}%")
                  ->orWhere('cliente_email', 'like', "%{$buscar}%")
                  ->orWhere('cliente_telefono', 'like', "%{$buscar}%");
            });
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->fecha_hasta);
        }

        $pedidos = $query->orderBy('created_at', 'desc')->paginate(20);

        // Estadísticas
        $estadisticas = [
            'total' => Pedido::count(),
            'pendientes' => Pedido::where('estado', 'pendiente')->count(),
            'confirmados' => Pedido::where('estado', 'confirmado')->count(),
            'entregados' => Pedido::where('estado', 'entregado')->count(),
            'pagos_pendientes' => Pedido::where('estado_pago', 'pendiente')->count(),
            'total_ventas' => Pedido::where('estado', 'entregado')->sum('total'),
        ];

        return view('admin.ecommerce.pedidos.index', compact('pedidos', 'estadisticas'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Pedido $pedido)
    {
        $pedido->load(['cliente', 'detalles.producto']);
        
        return view('admin.ecommerce.pedidos.show', compact('pedido'));
    }

    /**
     * Confirmar pedido
     */
    public function confirmar(Request $request, Pedido $pedido)
    {
        if ($pedido->estado !== 'pendiente') {
            return redirect()->back()->with('error', 'Solo se pueden confirmar pedidos pendientes');
        }

        $pedido->confirmar();

        // Aquí podrías enviar notificación al cliente
        // Mail::to($pedido->cliente_email)->send(new PedidoConfirmado($pedido));

        return redirect()->back()->with('success', 'Pedido confirmado exitosamente');
    }

    /**
     * Marcar como enviado
     */
    public function enviar(Request $request, Pedido $pedido)
    {
        $request->validate([
            'observaciones' => 'nullable|string|max:500'
        ]);

        if (!in_array($pedido->estado, ['confirmado', 'preparando'])) {
            return redirect()->back()->with('error', 'Solo se pueden enviar pedidos confirmados o en preparación');
        }

        $pedido->marcarComoEnviado();
        
        if ($request->filled('observaciones')) {
            $pedido->update(['observaciones_admin' => $request->observaciones]);
        }

        return redirect()->back()->with('success', 'Pedido marcado como enviado');
    }

    /**
     * Marcar como entregado
     */
    public function entregar(Request $request, Pedido $pedido)
    {
        $request->validate([
            'observaciones' => 'nullable|string|max:500'
        ]);

        if ($pedido->estado !== 'enviado') {
            return redirect()->back()->with('error', 'Solo se pueden entregar pedidos enviados');
        }

        $pedido->marcarComoEntregado();
        
        if ($request->filled('observaciones')) {
            $pedido->update(['observaciones_admin' => $request->observaciones]);
        }

        return redirect()->back()->with('success', 'Pedido marcado como entregado');
    }

    /**
     * Cancelar pedido
     */
    public function cancelar(Request $request, Pedido $pedido)
    {
        $request->validate([
            'motivo' => 'required|string|max:500'
        ]);

        if (in_array($pedido->estado, ['entregado', 'cancelado'])) {
            return redirect()->back()->with('error', 'No se puede cancelar este pedido');
        }

        $pedido->cancelar($request->motivo);

        return redirect()->back()->with('success', 'Pedido cancelado exitosamente');
    }

    /**
     * Aprobar pago
     */
    public function aprobarPago(Request $request, Pedido $pedido)
    {
        $request->validate([
            'observaciones' => 'nullable|string|max:500'
        ]);

        if ($pedido->estado_pago !== 'pendiente') {
            return redirect()->back()->with('error', 'Solo se pueden aprobar pagos pendientes');
        }

        $pedido->marcarPagoComoPagado();
        
        if ($request->filled('observaciones')) {
            $pedido->update(['observaciones_pago' => $request->observaciones]);
        }

        // Si el pedido está pendiente, confirmarlo automáticamente
        if ($pedido->estado === 'pendiente') {
            $pedido->confirmar();
        }

        return redirect()->back()->with('success', 'Pago aprobado exitosamente');
    }

    /**
     * Rechazar pago
     */
    public function rechazarPago(Request $request, Pedido $pedido)
    {
        $request->validate([
            'motivo' => 'required|string|max:500'
        ]);

        if ($pedido->estado_pago !== 'pendiente') {
            return redirect()->back()->with('error', 'Solo se pueden rechazar pagos pendientes');
        }

        $pedido->marcarPagoComoRechazado($request->motivo);

        return redirect()->back()->with('success', 'Pago rechazado');
    }

    /**
     * Descargar comprobante de pago
     */
    public function descargarComprobante(Pedido $pedido)
    {
        if (!$pedido->comprobante_pago) {
            return redirect()->back()->with('error', 'Este pedido no tiene comprobante de pago');
        }

        $ruta = \App\Support\ArchivoPrivado::normalizar($pedido->comprobante_pago);

        if (! \App\Support\ArchivoPrivado::esRutaSegura($ruta)) {
            return redirect()->back()->with('error', 'El archivo del comprobante no existe');
        }

        foreach (\App\Support\ArchivoPrivado::DISCOS as $disk) {
            if (Storage::disk($disk)->exists($ruta)) {
                $extension = pathinfo($ruta, PATHINFO_EXTENSION) ?: 'jpg';

                return Storage::disk($disk)->download($ruta, "comprobante_pedido_{$pedido->numero_pedido}.{$extension}");
            }
        }

        return redirect()->back()->with('error', 'El archivo del comprobante no existe');
    }

    /**
     * Actualizar estado del pedido
     */
    public function actualizarEstado(Request $request, Pedido $pedido)
    {
        $request->validate([
            'estado' => 'required|in:pendiente,confirmado,preparando,enviado,entregado,cancelado',
            'observaciones' => 'nullable|string|max:500'
        ]);

        $estadoAnterior = $pedido->estado;
        $pedido->estado = $request->estado;
        
        // Actualizar fechas según el estado
        switch ($request->estado) {
            case 'confirmado':
                if (!$pedido->fecha_confirmacion) {
                    $pedido->fecha_confirmacion = now();
                }
                break;
            case 'enviado':
                if (!$pedido->fecha_envio) {
                    $pedido->fecha_envio = now();
                }
                break;
            case 'entregado':
                if (!$pedido->fecha_entrega) {
                    $pedido->fecha_entrega = now();
                }
                break;
        }

        if ($request->filled('observaciones')) {
            $pedido->observaciones_admin = $request->observaciones;
        }

        $pedido->save();

        return response()->json([
            'success' => true,
            'message' => "Estado actualizado de '{$estadoAnterior}' a '{$request->estado}'"
        ]);
    }

    /**
     * Generar reporte de pedidos
     */
    public function reporte(Request $request)
    {
        $request->validate([
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date|after_or_equal:fecha_desde',
            'formato' => 'required|in:pdf,excel'
        ]);

        $pedidos = Pedido::with(['cliente', 'detalles'])
                         ->whereBetween('created_at', [
                             $request->fecha_desde . ' 00:00:00',
                             $request->fecha_hasta . ' 23:59:59'
                         ])
                         ->orderBy('created_at', 'desc')
                         ->get();

        if ($request->formato === 'pdf') {
            // Implementar generación de PDF
            return $this->generarReportePDF($pedidos, $request->fecha_desde, $request->fecha_hasta);
        } else {
            // Implementar generación de Excel
            return $this->generarReporteExcel($pedidos, $request->fecha_desde, $request->fecha_hasta);
        }
    }

    /**
     * Generar reporte PDF (placeholder)
     */
    private function generarReportePDF($pedidos, $fechaDesde, $fechaHasta)
    {
        // Aquí implementarías la generación del PDF
        // Por ejemplo usando DomPDF o similar
        return response()->json(['message' => 'Funcionalidad de PDF pendiente de implementar']);
    }

    /**
     * Generar reporte Excel (placeholder)
     */
    private function generarReporteExcel($pedidos, $fechaDesde, $fechaHasta)
    {
        // Aquí implementarías la generación del Excel
        // Por ejemplo usando Laravel Excel
        return response()->json(['message' => 'Funcionalidad de Excel pendiente de implementar']);
    }
}
