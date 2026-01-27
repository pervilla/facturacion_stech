<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Traslado;
use App\Models\TrasladoDetalle;
use App\Models\Producto;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use App\Models\Almacene;
use App\Models\EntidadComercial;
use App\Models\Comprobante;
use App\Models\Item;
use App\Models\MovimientoFinanciero;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class TrasladoController extends Controller
{
    protected $accounting;

    public function __construct(\App\Services\AccountingService $accounting)
    {
        $this->accounting = $accounting;
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Traslado::with(['origen', 'destino_almacen', 'usuario'])->select('traslados.*');

            return DataTables::of($query)
                ->addColumn('origen_nombre', function ($traslado) {
                    return $traslado->origen ? $traslado->origen->alm_nombre : '-';
                })
                ->addColumn('destino_nombre', function ($traslado) {
                    return $traslado->destino_almacen ? $traslado->destino_almacen->alm_nombre : '-';
                })
                ->addColumn('usuario_nombre', function ($traslado) {
                    return $traslado->usuario ? $traslado->usuario->name : '-';
                })
                ->addColumn('acciones', function ($traslado) {
                    $btn = '<a href="'.route('admin.traslados.show', $traslado->id).'" class="btn btn-sm btn-info mr-1"><i class="fas fa-eye"></i></a>';
                    return $btn;
                })
                ->rawColumns(['acciones'])
                ->make(true);
        }

        return view('admin.traslados.index');
    }

    public function create()
    {
        $almacenes = Almacene::all();
        $productos = Producto::active()->get();
        return view('admin.traslados.create', compact('almacenes', 'productos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
            'almacen_origen_id' => 'required|exists:almacenes,alm_id',
            'almacen_destino_id' => 'required|exists:almacenes,alm_id|different:almacen_origen_id',
            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|exists:productos,prod_id',
            'detalles.*.unidad_id' => 'required|exists:producto_unidades,prod_unidad_id',
            'detalles.*.cantidad' => 'required|numeric|min:0.0001',
        ]);

        DB::beginTransaction();
        try {
            $traslado = Traslado::create([
                'fecha' => $request->fecha,
                'almacen_origen_id' => $request->almacen_origen_id,
                'almacen_destino_id' => $request->almacen_destino_id,
                'estado' => 'COMPLETADO', // Por ahora lo hacemos directo
                'usuario_id' => Auth::id(),
                'observaciones' => $request->observaciones
            ]);

            foreach ($request->detalles as $detalle) {
                TrasladoDetalle::create([
                    'traslado_id' => $traslado->id,
                    'producto_id' => $detalle['producto_id'],
                    'unidad_id' => $detalle['unidad_id'],
                    'cantidad' => $detalle['cantidad']
                ]);

                // Actualizar Stock
                $this->procesarMovimientoTransf($traslado, $detalle);
            }

            // --- Lógica Inter-Company (Nueva) ---
            $origen = Almacene::find($request->almacen_origen_id);
            $destino = Almacene::find($request->almacen_destino_id);

            if ($origen->empresa_id && $destino->empresa_id && $origen->empresa_id != $destino->empresa_id) {
                // 1. Generar Guía de Remisión
                $guia = $this->generarGuiaRemision($traslado, $origen, $destino);
                
                // 2. Generar Factura vinculada a la guía
                $this->generarComprobanteIntercompany($traslado, $origen, $destino, $guia);
            }
            // ------------------------------------

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Traslado realizado con éxito']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    private function procesarMovimientoTransf($traslado, $detalle)
    {
        $unidad = ProductoUnidad::find($detalle['unidad_id']);
        $factor = $unidad ? $unidad->factor_conversion : 1;
        $cantidadBase = $detalle['cantidad'] * $factor;

        // 1. Salida de Origen
        $stockOrigen = ProductoAlmacen::findOrCreateByCompositeKey($detalle['producto_id'], $traslado->almacen_origen_id);
        $nuevoSaldoOrigen = $stockOrigen->saldo - $cantidadBase;
        ProductoAlmacen::actualizarSaldo($detalle['producto_id'], $traslado->almacen_origen_id, $nuevoSaldoOrigen);

        // 2. Ingreso a Destino
        $stockDestino = ProductoAlmacen::findOrCreateByCompositeKey($detalle['producto_id'], $traslado->almacen_destino_id);
        $nuevoSaldoDestino = $stockDestino->saldo + $cantidadBase;
        ProductoAlmacen::actualizarSaldo($detalle['producto_id'], $traslado->almacen_destino_id, $nuevoSaldoDestino);
    }

    private function generarGuiaRemision($traslado, $origen, $destino)
    {
        $empresaDestino = $destino->empresa;
        $clienteDestino = EntidadComercial::where('ruc', $empresaDestino->ruc)->first();
        if (!$clienteDestino) {
            $clienteDestino = EntidadComercial::create([
                'ruc' => $empresaDestino->ruc,
                'razon_social' => $empresaDestino->empresa,
                'direccion' => $empresaDestino->domicilio_fiscal,
                'es_cliente' => true,
                'estado' => true,
                'tipo_entidad' => 'cliente',
                'tipo_cliente_id' => 2
            ]);
        }

        $guia = Comprobante::create([
            'alm_id' => $origen->alm_id,
            'empresa_id' => $origen->empresa_id,
            'cliente_id' => $clienteDestino->id,
            'tipo_documento_id' => 101, // Guia Salida
            'serie' => 'T001', 
            'numero' => intval(1 + Comprobante::where('tipo_documento_id', 101)->where('empresa_id', $origen->empresa_id)->max('numero')),
            'fecha_de_emision' => $traslado->fecha,
            'fecha_insert' => now(),
            'empleado_insert' => Auth::id(),
            'condicion_venta' => 'TRASLADO',
            'incluye_igv' => 0,
            'comprobante_anticipo' => 0,
            'comprobante_anticipo_usado' => 0,
            'total_a_pagar' => 0,
            'total_igv' => 0,
            'total_gravada' => 0,
            'total_exonerada' => 0,
            'total_inafecta' => 0,
            'total_gratuita' => 0,
            'total_otros_cargos' => 0,
            'total_descuentos' => 0,
            'descuento_global' => 0,
            'eliminado' => 0,
            'observaciones' => 'GUIA DE TRASLADO ENTRE SEDES #' . $traslado->id
        ]);

        foreach ($traslado->detalles as $det) {
            Item::create([
                'comprobante_id' => $guia->id,
                'producto_id' => $det->producto_id,
                'unidad_id' => $det->unidad_id,
                'descripcion' => $det->producto->prod_nombre ?? 'Producto',
                'cantidad' => $det->cantidad,
                'costo' => 0,
                'precio_base' => 0,
                'descuento' => 0,
                'tipo_igv_id' => 1, // Gravado
                'total' => 0,
                'subtotal' => 0,
                'igv' => 0,
                'importe' => 0,
                'eliminado' => 0
            ]);
        }

        return $guia;
    }

    private function generarComprobanteIntercompany($traslado, $origen, $destino, $guia = null)
    {
        // 1. Asegurar que la Empresa Destino exista como Cliente en la BD
        $empresaDestino = $destino->empresa;
        if (!$empresaDestino) return;

        $clienteDestino = EntidadComercial::where('ruc', $empresaDestino->ruc)->first();
        if (!$clienteDestino) {
            $clienteDestino = EntidadComercial::create([
                'ruc' => $empresaDestino->ruc,
                'razon_social' => $empresaDestino->empresa,
                'direccion' => $empresaDestino->domicilio_fiscal,
                'es_cliente' => true,
                'estado' => true,
                'tipo_entidad' => 'cliente',
                'tipo_cliente_id' => 2
            ]);
        }

        // 2. Crear Comprobante (Factura)
        $comprobante = Comprobante::create([
            'alm_id' => $origen->alm_id,
            'empresa_id' => $origen->empresa_id,
            'cliente_id' => $clienteDestino->id,
            'tipo_documento_id' => 1, // Factura
            'serie' => 'F001', 
            'numero' => intval(1 + Comprobante::where('tipo_documento_id', 1)->where('empresa_id', $origen->empresa_id)->max('numero')),
            'fecha_de_emision' => $traslado->fecha,
            'fecha_insert' => now(),
            'empleado_insert' => Auth::id(),
            'total_a_pagar' => 0, 
            'moneda_id' => 1,
            'estado_sunat' => 0,
            'condicion_venta' => 'CREDITO',
            'incluye_igv' => 1,
            'comprobante_anticipo' => 0,
            'comprobante_anticipo_usado' => 0,
            'total_igv' => 0,
            'total_gravada' => 0,
            'total_exonerada' => 0,
            'total_inafecta' => 0,
            'total_gratuita' => 0,
            'total_otros_cargos' => 0,
            'total_descuentos' => 0,
            'descuento_global' => 0,
            'eliminado' => 0,
            'numero_guia_remision' => $guia ? ($guia->serie . '-' . $guia->numero) : null,
            'observaciones' => 'VENTA INTER-COMPANY: Traslado #' . $traslado->id
        ]);

        $total = 0;
        foreach ($traslado->detalles as $det) {
            $unidad = ProductoUnidad::where('prod_id', $det->producto_id)
                ->where('medida_id', $det->unidad_id)
                ->first();
            
            $costo = $unidad ? $unidad->costo : 0;
            $subtotal = $det->cantidad * $costo;
            $total += $subtotal;

            Item::create([
                'comprobante_id' => $comprobante->id,
                'producto_id' => $det->producto_id,
                'unidad_id' => $det->unidad_id,
                'descripcion' => $det->producto->prod_nombre ?? 'Producto',
                'cantidad' => $det->cantidad,
                'costo' => $costo,
                'precio_base' => $costo,
                'descuento' => 0,
                'tipo_igv_id' => 1, // Gravado
                'total' => $subtotal,
                'subtotal' => $subtotal,
                'igv' => 0,
                'importe' => $subtotal,
                'eliminado' => 0
            ]);
        }

        $comprobante->update(['total_a_pagar' => $total, 'total_gravada' => $total]);

        // 3. Generar Movimiento Financiero (Ingreso para Fábrica por cobrar)
        $cat = \App\Models\CategoriaFinanciera::where('tipo', 'ingreso')->first();

        \App\Models\MovimientoFinanciero::create([
            'empresa_id' => $origen->empresa_id,
            'fecha' => $traslado->fecha,
            'tipo' => 'ingreso',
            'categoria_id' => $cat ? $cat->id : null, 
            'concepto' => 'Venta Inter-Company a ' . $empresaDestino->empresa,
            'monto' => $total,
            'cliente_id' => $clienteDestino->id,
            'comprobante_id' => $comprobante->id,
            'estado_pago' => 'pendiente', 
            'usuario_id' => Auth::id()
        ]);

        // 4. Asiento Contable Profesional (Debe/Haber en ambas empresas)
        $this->accounting->registrarTrasladoIntercompany($traslado, $origen, $destino, $total);
    }

    public function show($id)
    {
        $traslado = Traslado::with(['origen', 'destino_almacen', 'usuario', 'detalles.producto', 'detalles.unidad.medida'])->findOrFail($id);
        return view('admin.traslados.show', compact('traslado'));
    }
}
