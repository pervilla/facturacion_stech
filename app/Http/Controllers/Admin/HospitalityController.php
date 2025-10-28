<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TipoServicio;
use App\Models\UnidadServicio;
use App\Models\OrdenServicio;
use App\Models\OrdenDetalle;
use App\Models\Producto;
use App\Models\EntidadComercial;
use App\Models\GrupoCliente;
use App\Models\TipoCliente;
use App\Services\HospitalityFacturacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HospitalityController extends Controller
{
    public function index()
    {
        $tiposServicio = TipoServicio::activos()->with('unidadesServicio')->get();
        return view('admin.hospitality.index', compact('tiposServicio'));
    }

    public function unidades($tipoId = null)
    {
        $query = UnidadServicio::with(['tipoServicio', 'ordenActiva']);
        
        if ($tipoId) {
            $query->where('tipo_servicio_id', $tipoId);
        }
        
        $unidades = $query->get();
        $tipos = TipoServicio::activos()->get();
        $tipo_clientes = TipoCliente::all();
        $grupos_clientes = GrupoCliente::where('activo', true)->get();
        return view('admin.hospitality.unidades', compact('unidades', 'tipos','tipo_clientes','grupos_clientes'));
    }

    public function abrirOrden(Request $request, $unidadId)
    {
        $request->validate([
            'cliente_id' => 'nullable|exists:entidades_comerciales,id'
        ]);

        $unidad = UnidadServicio::findOrFail($unidadId);
        
        if (!$unidad->estaDisponible()) {
            return response()->json(['error' => 'La unidad no está disponible'], 400);
        }

        DB::transaction(function () use ($unidad, $request) {
            $orden = OrdenServicio::create([
                'numero_orden' => OrdenServicio::generarNumeroOrden(),
                'unidad_servicio_id' => $unidad->id,
                'cliente_id' => $request->cliente_id,
                'fecha_apertura' => now(),
                'usuario_apertura' => auth()->id()
            ]);

            $unidad->update(['estado' => 'ocupado']);
        });

        return response()->json(['success' => 'Orden abierta correctamente']);
    }

    public function verOrden($ordenId)
    {
        $orden = OrdenServicio::with(['unidadServicio', 'cliente', 'detalles.producto', 'detalles.unidad'])->findOrFail($ordenId);
        $productos = Producto::active()->with(['unidades.medida'])->get();
        $tipo_clientes = TipoCliente::all();
        $grupos_clientes = GrupoCliente::where('activo', true)->get();
        return view('admin.hospitality.orden', compact('orden', 'productos','tipo_clientes','grupos_clientes'));
    }

    public function agregarItem(Request $request, $ordenId)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos,prod_id',
            'unidad_id' => 'required',
            'cantidad' => 'required|integer|min:1',
            'observaciones' => 'nullable|string'
        ]);

        $orden = OrdenServicio::findOrFail($ordenId);
        
        if ($orden->estado !== 'abierta') {
            return response()->json(['error' => 'No se puede modificar una orden cerrada'], 400);
        }

        $unidad = \App\Models\ProductoUnidad::where('prod_id', $request->producto_id)
            ->where('medida_id', $request->unidad_id)
            ->first();

        if (!$unidad) {
            return response()->json(['error' => 'Unidad no encontrada'], 400);
        }

        OrdenDetalle::create([
            'orden_servicio_id' => $orden->id,
            'producto_id' => $request->producto_id,
            'unidad_id' => $request->unidad_id,
            'cantidad' => $request->cantidad,
            'precio_unitario' => $unidad->precio,
            'costo' => $unidad->costo,
            'observaciones' => $request->observaciones
        ]);

        return response()->json(['success' => 'Item agregado correctamente']);
    }

    public function cerrarOrden($ordenId)
    {
        $orden = OrdenServicio::findOrFail($ordenId);
        
        if ($orden->estado !== 'abierta') {
            return response()->json(['error' => 'La orden ya está cerrada'], 400);
        }

        DB::transaction(function () use ($orden) {
            $orden->update([
                'estado' => 'cerrada',
                'fecha_cierre' => now(),
                'usuario_cierre' => auth()->id()
            ]);

            $orden->unidadServicio->update(['estado' => 'disponible']);
        });

        return response()->json(['success' => 'Orden cerrada correctamente']);
    }

    public function facturarOrden(Request $request, $ordenId)
    {
        $request->validate([
            'tipo_documento' => 'required|in:1,3', // 1=Factura, 3=Boleta
            'cliente_id' => 'required_if:tipo_documento,1|exists:entidades_comerciales,id'
        ]);

        $orden = OrdenServicio::with('detalles.producto')->findOrFail($ordenId);
        
        if ($orden->estado === 'facturada') {
            return response()->json(['error' => 'La orden ya fue facturada'], 400);
        }

        try {
            $facturacionService = new HospitalityFacturacionService();
            $comprobante = $facturacionService->convertirOrdenAComprobante(
                $orden, 
                $request->tipo_documento, 
                $request->cliente_id
            );

            return response()->json([
                'success' => 'Orden facturada correctamente',
                'comprobante_id' => $comprobante->id
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al facturar: ' . $e->getMessage()], 500);
        }
    }
}