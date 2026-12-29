<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\CajaChica;
use App\Models\CajaChicaMovimiento;
use App\Models\Categorium;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\Igv;
use App\Models\ImportArt;
use App\Models\ImportFact;
use App\Models\ImportFactDet;
use App\Models\Item;
use App\Models\Medida;
use App\Models\OrdenProduccion;
use App\Models\Producto;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use App\Models\TipoDocumento;
use App\Models\Traslado;
use App\Models\TrasladoDetalle;
use App\Services\ProduccionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Datatables;

class CompraController extends Controller
{
    // ===================================================================
    // DASHBOARD
    // ===================================================================

    public function index()
    {
        $almacenes = auth()->user()->almacenes()->where('alm_estado', 1)->get();
        $almActual = Session::get('almacen');

        return view('admin.compras.index', compact('almacenes', 'almActual'));
    }

    public function list(Request $request)
    {
        $range = $request->drCustomRanges;
        if ($range && str_contains($range, ' - ')) {
            $parts     = explode(' - ', $range);
            $startDate = Carbon::createFromFormat('d/m/Y', $parts[0])->startOfDay();
            $endDate   = Carbon::createFromFormat('d/m/Y', $parts[1])->endOfDay();
        } else {
            $startDate = Carbon::now()->startOfMonth();
            $endDate   = Carbon::now()->endOfDay();
        }
        $almId = $request->alm_id ?? Session::get('almacen');

        $query = Comprobante::with(['entidadComercial', 'tipoDocumento', 'almacen'])
            ->whereBetween('fecha_de_emision', [$startDate, $endDate])
            ->whereIn('tipo_documento_id', [102, 103, 104])
            ->where('alm_id', $almId)
            ->where('anulado', 0);

        if ($request->filled('proveedor_id')) {
            $query->where('cliente_id', $request->proveedor_id);
        }

        $this->aplicarFiltroOrigenCompra($query, $request->input('origen'));

        return DataTables::of($query)
            ->addColumn('proveedor', function ($comp) {
                return $comp->entidadComercial->razon_social ?? '—';
            })
            ->addColumn('ruc', function ($comp) {
                return $comp->entidadComercial->ruc ?? '';
            })
            ->addColumn('tipo_documento', function ($comp) {
                return $comp->tipoDocumento->tipo_documento ?? '';
            })
            ->addColumn('origen', function ($comp) {
                return $comp->origenBadge();
            })
            ->addColumn('total_formato', function ($comp) {
                return 'S/ ' . number_format($comp->total_a_pagar, 2);
            })
            ->addColumn('acciones', function ($comp) {
                $pdf  = url('admin/ticket/printpdf/' . $comp->id);
                $edit = route('admin.compras.edit', $comp->id);
                $btns = '<a href="' . $edit . '" class="btn btn-xs btn-warning mr-1" title="Editar"><i class="fas fa-edit"></i></a>'
                    . '<a href="' . $pdf . '" target="_blank" class="btn btn-xs btn-default mr-1" title="PDF"><i class="fas fa-file-pdf"></i></a>';
                if (! $comp->anulado) {
                    $btns .= '<button class="btn btn-xs btn-danger btn-anular" data-id="' . $comp->id . '" title="Anular"><i class="fas fa-trash"></i></button>';
                }
                return $btns;
            })
            ->rawColumns(['origen', 'acciones'])
            ->toJson();
    }

    // ===================================================================
    // STATS
    // ===================================================================

    public function stats(Request $request): JsonResponse
    {
        $range = $request->drCustomRanges;
        if ($range && str_contains($range, ' - ')) {
            $parts     = explode(' - ', $range);
            $startDate = Carbon::createFromFormat('d/m/Y', $parts[0])->startOfDay();
            $endDate   = Carbon::createFromFormat('d/m/Y', $parts[1])->endOfDay();
        } else {
            $startDate = Carbon::now()->startOfMonth();
            $endDate   = Carbon::now()->endOfDay();
        }
        $almId = $request->alm_id ?? Session::get('almacen');

        $baseQuery = Comprobante::whereBetween('fecha_de_emision', [$startDate, $endDate])
            ->whereIn('tipo_documento_id', [102, 103, 104])
            ->where('alm_id', $almId)
            ->where('anulado', 0);

        if ($request->filled('proveedor_id')) {
            $baseQuery->where('cliente_id', $request->proveedor_id);
        }

        $this->aplicarFiltroOrigenCompra($baseQuery, $request->input('origen'));

        $total      = (float) (clone $baseQuery)->sum('total_a_pagar');
        $count      = $baseQuery->count();
        $sunatIds   = ImportFact::whereNotNull('nro_guia')->pluck('nro_guia');
        $trasladoIds = Traslado::pluck('almacen_destino_id');

        $sunat    = 0;
        $traslado = 0;
        $manual   = 0;
        $informal = 0;

        if ($count > 0) {
            $comprobantes = (clone $baseQuery)->get(['id', 'serie', 'numero', 'alm_id', 'fecha_de_emision', 'origen_compra']);
            foreach ($comprobantes as $comp) {
                $origen = strtoupper((string) $comp->origen_compra);
                if ($origen === 'INFORMAL') {
                    $informal++;
                } elseif ($origen === 'SUNAT') {
                    $sunat++;
                } elseif ($origen === 'MANUAL') {
                    $manual++;
                } else {
                    $nroFull = $comp->serie . '-' . $comp->numero;
                    if ($sunatIds->contains($nroFull)) {
                        $sunat++;
                    } elseif ($trasladoIds->contains($comp->alm_id)) {
                        $traslado++;
                    } else {
                        $manual++;
                    }
                }
            }
        }

        return response()->json([
            'total'     => number_format($total, 2),
            'count'     => $count,
            'sunat'     => $sunat,
            'traslado'  => $traslado,
            'manual'    => max(0, $manual),
            'informal'  => $informal,
        ]);
    }

    // ===================================================================
    // COMPRA MANUAL
    // ===================================================================

    public function create()
    {
        $almacenes = auth()->user()->almacenes()->where('alm_estado', 1)->get();
        $igvVal    = Igv::where('activo', 'activo')->value('valor') ?? 0.18;

        return view('admin.compras.crear', compact('almacenes', 'igvVal'));
    }

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'alm_id'             => 'required|integer',
                'proveedor_id'       => 'nullable|integer',
                'proveedor_nombre'   => 'nullable|string|max:255',
                'nro_comprobante'    => 'nullable|string|max:50',
                'fecha'              => 'required|date',
                'condicion_venta'    => 'nullable|in:CONTADO,CREDITO',
                'dias_credito'       => 'nullable|integer|min:0|max:365',
                'fecha_vencimiento'  => 'nullable|date|after_or_equal:fecha',
                'items'              => 'required|array|min:1',
                'items.*.producto_id' => 'required|integer',
                'items.*.unidad_id'  => 'required|integer',
                'items.*.cantidad'   => 'required|numeric|min:0.001',
                'items.*.precio'     => 'required|numeric|min:0',
            ]);

            $almacen = auth()->user()->almacenes()->where('alm_estado', 1)->findOrFail($request->alm_id);
            $almId   = $almacen->alm_id;

            $proveedorId = $request->proveedor_id;

            if (! $proveedorId && $request->proveedor_nombre) {
                $entidad = EntidadComercial::firstOrCreate(
                    ['razon_social' => $request->proveedor_nombre],
                    [
                        'es_proveedor'  => true,
                        'es_cliente'    => false,
                        'tipo_entidad' => 'proveedor',
                        'estado'        => 1,
                    ]
                );
                $proveedorId = $entidad->id;
            }

            $tipoDocId = 103;
            $nroDoc    = $this->siguienteNumero($tipoDocId, $almId);

            $totales = $this->calcularTotales($request->items);
            $fechaEmision = Carbon::parse($request->fecha);
            [$condicionVenta, $fechaVencimiento] = $this->resolverCondicionYVencimiento($request, $fechaEmision);

            $comprobante = new Comprobante;
            $comprobante->fill([
                'alm_id'             => $almId,
                'empresa_id'         => $almacen->empresa_id,
                'cliente_id'         => $proveedorId,
                'tipo_documento_id'  => $tipoDocId,
                'serie'              => 'GR01',
                'numero'             => $nroDoc,
                'fecha_de_emision'   => $fechaEmision,
                'fecha_de_vencimiento' => $fechaVencimiento,
                'moneda_id'          => 1,
                'total_gravada'      => $totales['gravada'],
                'total_igv'          => $totales['igv'],
                'total_a_pagar'      => $totales['total'],
                'observaciones'      => Str::limit('Compra manual - ' . ($request->nro_comprobante ?: 'Sin comprobante'), 100),
                'origen_compra'      => 'MANUAL',
                'empleado_insert'    => auth()->user()->id,
                'fecha_insert'       => now(),
                'condicion_venta'    => $condicionVenta,
                'incluye_igv'        => 1,
                'comprobante_anticipo'       => 0,
                'comprobante_anticipo_usado' => 0,
            ]);
            $comprobante->save();

            $igvRate = $this->igvRate();

            foreach ($request->items as $itemData) {
                $unidadVendida = ProductoUnidad::where('prod_id', $itemData['producto_id'])
                    ->where('prod_unidad_id', $itemData['unidad_id'])
                    ->first();
                $producto = Producto::find($itemData['producto_id']);
                $rendimiento = $producto ? ((float) $producto->prod_rendimiento ?: 1) : 1;

                $factorConversion  = $unidadVendida ? $unidadVendida->factor_conversion : 1;
                $cantidadUnidades  = $itemData['cantidad'] * $factorConversion * $rendimiento;
                $precioBase        = round($itemData['precio'] / (1 + $igvRate), 4);
                $subtotal          = round($precioBase * $itemData['cantidad'], 2);
                $igvItem           = round($subtotal * $igvRate, 2);
                $totalItem         = round($subtotal + $igvItem, 2);

                $item = new Item;
                $item->fill([
                    'comprobante_id' => $comprobante->id,
                    'producto_id'    => $itemData['producto_id'],
                    'unidad_id'      => $itemData['unidad_id'],
                    'cantidad'       => $itemData['cantidad'],
                    'rendimiento'    => $rendimiento,
                    'precio_base'    => $precioBase,
                    'importe'        => $precioBase,
                    'costo'          => $precioBase,
                    'subtotal'       => $subtotal,
                    'igv'            => $igvItem,
                    'total'          => $totalItem,
                    'descripcion'    => '',
                    'descuento'      => 0.00,
                ]);
                $item->save();

                // Costo promedio ponderado: calcular ANTES de incrementar el stock
                // (el saldo aun no incluye la cantidad nueva, evita doble conteo)
                $this->actualizarCostosProducto(
                    $itemData['producto_id'],
                    $almId,
                    $itemData['unidad_id'],
                    $precioBase,
                    $itemData['cantidad'],
                    $rendimiento
                );

                ProductoAlmacen::incrementarSaldo(
                    $itemData['producto_id'],
                    $almId,
                    $cantidadUnidades
                );
            }

            DB::commit();

            return response()->json([
                'success'         => true,
                'message'         => 'Compra registrada correctamente',
                'comprobante_id'  => $comprobante->id,
                'nro_guia'        => 'GR01-' . $nroDoc,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Datos invalidos',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->fail($e, 'CompraController@store');
        }
    }

    // ===================================================================
    // DETALLE
    // ===================================================================

    public function buscarProductos(Request $request)
    {
        $search  = trim($request->q ?? '');
        if (strlen($search) < 2) {
            return response()->json([]);
        }

        $almId   = $request->alm_id ?? Session::get('almacen');
        $productos = Producto::where('prod_estado', 1)
            ->where(function ($q) use ($search) {
                $q->where('prod_nombre', 'like', "%{$search}%")
                  ->orWhere('prod_codigo', 'like', "%{$search}%");
            })
            ->with(['unidades.medida'])
            ->take(50)
            ->get()
            ->map(function ($p) use ($almId) {
                $saldo = DB::table('producto_almacen')
                    ->where('prod_id', $p->prod_id)
                    ->where('alm_id', $almId)
                    ->value('saldo') ?? 0;
                return [
                    'prod_id'      => $p->prod_id,
                    'nombre'       => $p->prod_nombre,
                    'codigo'       => $p->prod_codigo,
                    'stock'        => (float) $saldo,
                    'rendimiento'  => (float) ($p->prod_rendimiento ?? 1),
                    'es_insumo'    => (int) ($p->prod_es_insumo ?? 0),
                    'unidades'     => $p->unidades->map(function ($u) {
                        return [
                            'prod_unidad_id' => $u->prod_unidad_id,
                            'medida_id'      => (int) $u->medida_id,
                            'nombre'         => $u->medida->medida_nombre ?? 'UND',
                            'costo'          => (float) ($u->costo ?? 0),
                            'factor'         => (float) ($u->factor_conversion ?? 1),
                        ];
                    })->values(),
                ];
            });

        return response()->json($productos);
    }

    public function verArchivo($id, string $tipo)
    {
        if (! in_array($tipo, ['soporte', 'evidencia'], true)) {
            abort(404);
        }

        $comprobante = Comprobante::findOrFail($id);

        if (! $this->almacenPermitido((int) $comprobante->alm_id)) {
            abort(403, 'No tiene acceso al almacén de este comprobante.');
        }

        $path = $tipo === 'soporte' ? $comprobante->soporte_compra : $comprobante->evidencia_compra;

        if (! $path || str_contains($path, '..') || ! str_starts_with($path, 'compras/')) {
            abort(404);
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path);
            }
        }

        abort(404);
    }

    public function show($id)
    {
        $comprobante = Comprobante::with(['items.producto', 'items.unidad.medida', 'entidadComercial', 'almacen.empresa'])
            ->findOrFail($id);

        if (! $this->almacenPermitido((int) $comprobante->alm_id)) {
            abort(403, 'No tiene acceso al almacén de este comprobante.');
        }

        $esInformal = $comprobante->origen_compra === 'INFORMAL';
        $cajaMovimiento = CajaChicaMovimiento::where('comprobante_id', $comprobante->id)
            ->where('tipo', 'EGRESO')
            ->first();
        $cajaUsada = $cajaMovimiento ? CajaChica::find($cajaMovimiento->caja_chica_id) : null;
        $cajasChica = collect();

        if ($esInformal && ! $comprobante->anulado && ! $comprobante->eliminado && ! $cajaMovimiento) {
            $cajasChica = CajaChica::where('estado', 'ABIERTA')
                ->where(function ($q) use ($comprobante) {
                    $q->whereNull('empresa_id')->orWhere('empresa_id', $comprobante->empresa_id);
                })
                ->orderByDesc('id')
                ->get();
        }

        return view('admin.compras.show', compact('comprobante', 'esInformal', 'cajaMovimiento', 'cajaUsada', 'cajasChica'));
    }

    /**
     * Asocia una compra rápida (informal) ya registrada a una caja chica abierta,
     * registrando el egreso y descontando el saldo sin necesidad de anular la compra.
     */
    public function descontarCajaChica(Request $request, $id)
    {
        $request->validate([
            'caja_chica_id' => 'required|integer|exists:caja_chica,id',
        ], [
            'caja_chica_id.required' => 'Seleccione una caja chica.',
        ]);

        DB::beginTransaction();
        try {
            $comprobante = Comprobante::with('entidadComercial')->findOrFail($id);

            if ($comprobante->origen_compra !== 'INFORMAL') {
                throw ValidationException::withMessages(['caja_chica_id' => 'Solo se puede descontar de caja chica en compras rápidas (informales).']);
            }
            if ($comprobante->anulado || $comprobante->eliminado) {
                throw ValidationException::withMessages(['caja_chica_id' => 'La compra está anulada; no se puede descontar de caja chica.']);
            }
            if (! $this->almacenPermitido((int) $comprobante->alm_id)) {
                throw ValidationException::withMessages(['caja_chica_id' => 'No tiene acceso al almacén de esta compra.']);
            }

            $existente = CajaChicaMovimiento::where('comprobante_id', $comprobante->id)
                ->where('tipo', 'EGRESO')
                ->lockForUpdate()
                ->first();
            if ($existente) {
                throw ValidationException::withMessages(['caja_chica_id' => 'Esta compra ya fue descontada de caja chica.']);
            }

            $caja = CajaChica::lockForUpdate()->find($request->caja_chica_id);
            if (! $caja || strtoupper((string) $caja->estado) !== 'ABIERTA') {
                throw ValidationException::withMessages(['caja_chica_id' => 'La caja chica seleccionada no está abierta.']);
            }
            if ($caja->empresa_id !== null && (int) $caja->empresa_id !== (int) $comprobante->empresa_id) {
                throw ValidationException::withMessages(['caja_chica_id' => 'La caja chica no pertenece a la empresa de la compra.']);
            }

            $monto = (float) $comprobante->total_a_pagar;
            if ($monto <= 0) {
                throw ValidationException::withMessages(['caja_chica_id' => 'La compra no tiene un monto válido para descontar.']);
            }
            if (((float) $caja->saldo + 0.0001) < $monto) {
                throw ValidationException::withMessages([
                    'caja_chica_id' => 'Saldo insuficiente en la caja chica (disponible: S/ '.number_format((float) $caja->saldo, 2).').',
                ]);
            }

            $proveedor = $comprobante->entidadComercial->razon_social ?? 'Proveedor de mercado';
            CajaChicaMovimiento::create([
                'caja_chica_id'  => $caja->id,
                'tipo'           => 'EGRESO',
                'monto'          => $monto,
                'concepto'       => Str::limit('Compra rapida #'.$comprobante->id.' - '.$proveedor, 255),
                'usuario_id'     => auth()->user()->id,
                'comprobante_id' => $comprobante->id,
            ]);

            $caja->saldo = (float) $caja->saldo - $monto;
            $caja->save();

            DB::commit();

            $msg = 'Se descontó S/ '.number_format($monto, 2).' de la caja chica '.$caja->nombre.'.';

            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => $msg, 'saldo' => (float) $caja->saldo]);
            }

            return redirect()->route('admin.compras.show', $comprobante->id)->with('success', $msg);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('CompraController@descontarCajaChica: '.$e->getMessage());

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'No se pudo descontar de caja chica.'], 500);
            }

            return redirect()->route('admin.compras.show', $id)->with('error', 'No se pudo descontar de caja chica.');
        }
    }

    public function edit($id)
    {
        $comprobante = Comprobante::with(['items.producto.unidades.medida', 'items.unidad.medida', 'entidadComercial', 'almacen'])
            ->findOrFail($id);

        $almacenes = auth()->user()->almacenes()->where('alm_estado', 1)->get();
        $igvVal    = Igv::where('activo', 'activo')->value('valor') ?? 0.18;

        return view('admin.compras.edit', compact('comprobante', 'almacenes', 'igvVal'));
    }

    public function update(Request $request, $id): JsonResponse
    {
        DB::beginTransaction();
        try {
            $comprobante = Comprobante::with('items')->findOrFail($id);
            $almId       = $comprobante->alm_id;
            $esInformal  = $comprobante->origen_compra === 'INFORMAL';

            if (! $this->almacenPermitido((int) $almId)) {
                return response()->json(['success' => false, 'message' => 'No tiene acceso al almacen de este comprobante.'], 403);
            }

            $request->validate([
                'proveedor_id'       => 'nullable|integer',
                'proveedor_nombre'   => 'nullable|string|max:255',
                'fecha'              => 'required|date',
                'condicion_venta'    => 'nullable|in:CONTADO,CREDITO',
                'dias_credito'       => 'nullable|integer|min:0|max:365',
                'fecha_vencimiento'  => 'nullable|date|after_or_equal:fecha',
                'items'              => 'required|array|min:1',
                'items.*.producto_id' => 'required|integer',
                'items.*.unidad_id'  => 'required|integer',
                'items.*.cantidad'   => 'required|numeric|min:0.001',
                'items.*.precio'     => 'required|numeric|min:0',
            ]);

            $proveedorId = $request->proveedor_id;
            if (! $proveedorId && $request->proveedor_nombre) {
                $entidad = EntidadComercial::firstOrCreate(
                    ['razon_social' => $request->proveedor_nombre],
                    ['es_proveedor' => true, 'es_cliente' => false, 'tipo_entidad' => 'proveedor', 'estado' => 1]
                );
                $proveedorId = $entidad->id;
            }

            // 1. Calcular totales y validar lineas antes de modificar datos
            $totales = $this->calcularTotales($request->items, ! $esInformal);
            $igvRate = $this->igvRate();
            $lineas  = [];

            foreach ($request->items as $itemData) {
                $unidadVendida = ProductoUnidad::where('prod_id', $itemData['producto_id'])
                    ->where('prod_unidad_id', $itemData['unidad_id'])
                    ->first();
                if (! $unidadVendida) {
                    throw ValidationException::withMessages(['items' => 'Unidad no valida para el producto seleccionado.']);
                }

                $producto = Producto::find($itemData['producto_id']);
                if (! $producto) {
                    throw ValidationException::withMessages(['items' => 'Producto no encontrado.']);
                }

                $rendimiento = (float) $producto->prod_rendimiento ?: 1;
                $factorConversion = (float) $unidadVendida->factor_conversion ?: 1;
                $cantidad = (float) $itemData['cantidad'];
                $modoPrecio = $itemData['modo'] ?? 'unit';

                if ($modoPrecio === 'total' && isset($itemData['total']) && $itemData['total'] !== '') {
                    $totalLinea = round((float) $itemData['total'], 2);
                    if ($esInformal) {
                        $precioBase = $cantidad > 0 ? ($totalLinea / $cantidad) : 0;
                        $subtotal = $totalLinea;
                        $igvItem = 0;
                        $totalItem = $totalLinea;
                    } else {
                        $precioBase = $cantidad > 0 ? round(($totalLinea / (1 + $igvRate)) / $cantidad, 4) : 0;
                        $subtotal = round($precioBase * $cantidad, 2);
                        $igvItem = round($totalLinea - $subtotal, 2);
                        $totalItem = $totalLinea;
                    }
                } else {
                    $precioBase = $esInformal
                        ? round($itemData['precio'], 4)
                        : round($itemData['precio'] / (1 + $igvRate), 4);
                    $subtotal  = round($precioBase * $cantidad, 2);
                    $igvItem   = $esInformal ? 0 : round($subtotal * $igvRate, 2);
                    $totalItem = round($subtotal + $igvItem, 2);
                }

                $lineas[] = [
                    'producto_id'   => $producto->prod_id,
                    'unidad_id'     => $unidadVendida->prod_unidad_id,
                    'cantidad'      => $cantidad,
                    'rendimiento'   => $rendimiento,
                    'modo_precio'   => $modoPrecio === 'total' ? 'total' : 'unit',
                    'total_pagado'  => $totalItem,
                    'precio_base'   => $precioBase,
                    'subtotal'      => $subtotal,
                    'igv'           => $igvItem,
                    'total'         => $totalItem,
                    'cantidad_base' => $cantidad * $factorConversion * $rendimiento,
                ];
            }

            // 2. Ajustar caja chica si la compra fue pagada desde una caja
            $movCaja = CajaChicaMovimiento::where('comprobante_id', $comprobante->id)
                ->where('tipo', 'EGRESO')
                ->first();
            if ($movCaja) {
                $caja = CajaChica::lockForUpdate()->find($movCaja->caja_chica_id);
                if ($caja) {
                    $diferencia = round($totales['total'] - (float) $movCaja->monto, 2);
                    if ($diferencia > 0.001 && ((float) $caja->saldo + 0.0001) < $diferencia) {
                        throw ValidationException::withMessages(['items' => 'Saldo insuficiente en la caja chica para cubrir el nuevo total.']);
                    }
                    if (abs($diferencia) >= 0.001) {
                        $caja->saldo = (float) $caja->saldo - $diferencia;
                        $caja->save();
                        $movCaja->monto = $totales['total'];
                        $movCaja->save();
                    }
                }
            }

            // 3. Revertir stock de items originales
            foreach ($comprobante->items as $oldItem) {
                $unidad = ProductoUnidad::where('prod_id', $oldItem->producto_id)
                    ->where('prod_unidad_id', $oldItem->unidad_id)
                    ->first();
                $factor = $unidad ? $unidad->factor_conversion : 1;
                $producto = Producto::find($oldItem->producto_id);
                $rendimiento = (float) ($oldItem->rendimiento ?? 0) ?: ($producto ? ((float) $producto->prod_rendimiento ?: 1) : 1);
                $cantidadBase = $oldItem->cantidad * $factor * $rendimiento;
                ProductoAlmacen::decrementarSaldo($oldItem->producto_id, $almId, $cantidadBase);
            }

            // 4. Eliminar items viejos
            Item::where('comprobante_id', $comprobante->id)->delete();

            // 5. Actualizar comprobante
            $fechaEmision = Carbon::parse($request->fecha);
            [$condicionVenta, $fechaVencimiento] = $this->resolverCondicionYVencimiento($request, $fechaEmision);

            $comprobante->update([
                'cliente_id'         => $proveedorId ?: $comprobante->cliente_id,
                'empresa_id'         => $comprobante->empresa_id ?: Almacene::where('alm_id', $almId)->value('empresa_id'),
                'fecha_de_emision'   => $fechaEmision,
                'fecha_de_vencimiento' => $fechaVencimiento,
                'condicion_venta'    => $condicionVenta,
                'total_gravada'      => $totales['gravada'],
                'total_igv'          => $totales['igv'],
                'total_a_pagar'      => $totales['total'],
                'observaciones'      => $esInformal
                    ? ($comprobante->observaciones ?: 'Compra informal')
                    : Str::limit('Compra manual - ' . ($request->nro_comprobante ?: 'Sin comprobante'), 100),
            ]);

            // 6. Crear nuevos items y aplicar stock
            foreach ($lineas as $linea) {
                $item = new Item;
                $item->fill([
                    'comprobante_id' => $comprobante->id,
                    'producto_id'    => $linea['producto_id'],
                    'unidad_id'      => $linea['unidad_id'],
                    'cantidad'       => $linea['cantidad'],
                    'rendimiento'    => $linea['rendimiento'],
                    'modo_precio'    => $linea['modo_precio'],
                    'total_pagado'   => $linea['total_pagado'],
                    'precio_base'    => $linea['precio_base'],
                    'importe'        => $linea['precio_base'],
                    'costo'          => $linea['precio_base'],
                    'subtotal'       => $linea['subtotal'],
                    'igv'            => $linea['igv'],
                    'total'          => $linea['total'],
                    'descripcion'    => '',
                    'descuento'      => 0.00,
                ]);
                $item->save();

                // Costo promedio ponderado: calcular ANTES de incrementar el stock
                $this->actualizarCostosProducto(
                    $linea['producto_id'], $almId, $linea['unidad_id'], $linea['precio_base'], $linea['cantidad'], $linea['rendimiento']
                );

                ProductoAlmacen::incrementarSaldo($linea['producto_id'], $almId, $linea['cantidad_base']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Compra actualizada correctamente',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Datos invalidos',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->fail($e, 'CompraController@update');
        }
    }

    public function destroy($id): JsonResponse
    {
        DB::beginTransaction();
        try {
            $comprobante = Comprobante::with('items')->findOrFail($id);

            if ($comprobante->anulado) {
                return response()->json(['success' => false, 'message' => 'El comprobante ya esta anulado.'], 400);
            }

            if (! $this->almacenPermitido((int) $comprobante->alm_id)) {
                return response()->json(['success' => false, 'message' => 'No tiene acceso al almacen de este comprobante.'], 403);
            }

            $almId = $comprobante->alm_id;

            // Revertir stock (considerando rendimiento de insumos)
            foreach ($comprobante->items as $item) {
                $unidad = ProductoUnidad::where('prod_id', $item->producto_id)
                    ->where('prod_unidad_id', $item->unidad_id)
                    ->first();
                $factor = $unidad ? $unidad->factor_conversion : 1;
                $producto = Producto::find($item->producto_id);
                $rendimiento = (float) ($item->rendimiento ?? 0) ?: ($producto ? ((float) $producto->prod_rendimiento ?: 1) : 1);
                $cantidadBase = $item->cantidad * $factor * $rendimiento;
                ProductoAlmacen::decrementarSaldo($item->producto_id, $almId, $cantidadBase);
            }

            // Revertir dinero descontado de caja chica
            $movimientosCaja = CajaChicaMovimiento::where('comprobante_id', $comprobante->id)
                ->where('tipo', 'EGRESO')
                ->get();
            foreach ($movimientosCaja as $movimiento) {
                $caja = CajaChica::lockForUpdate()->find($movimiento->caja_chica_id);
                if (! $caja) {
                    continue;
                }
                $caja->saldo = $caja->saldo + $movimiento->monto;
                $caja->save();
                CajaChicaMovimiento::create([
                    'caja_chica_id'  => $caja->id,
                    'tipo'           => 'INGRESO',
                    'monto'          => $movimiento->monto,
                    'concepto'       => Str::limit('Anulación de compra #' . $comprobante->id . ' - ' . $comprobante->observaciones, 255),
                    'usuario_id'     => auth()->user()->id,
                    'comprobante_id' => $comprobante->id,
                ]);
            }

            $comprobante->update(['anulado' => 1, 'eliminado' => 1]);

            // Si es una guia de ingreso desde SUNAT, resetear la relacion en import_fact
            $nroFull = $comprobante->serie . '-' . $comprobante->numero;
            ImportFact::where('nro_guia', $nroFull)->update(['nro_guia' => null, 'estado' => 1]);

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Compra anulada. Stock revertido. Guia SUNAT liberada.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->fail($e, 'CompraController@destroy');
        }
    }

    // ===================================================================
    // COMPRA RAPIDA (INFORMAL / MERCADO)
    // ===================================================================

    public function compraRapidaCreate(Request $request)
    {
        $almacenes = auth()->user()->almacenes()->where('alm_estado', 1)->get();
        $empresaIds = $almacenes->pluck('empresa_id')->filter()->unique()->values();

        $empresas = Empresa::whereIn('id', $empresaIds)->where('activo', 1)->get();
        if ($empresas->isEmpty()) {
            $empresas = Empresa::where('activo', 1)->get();
        }

        $cajas = CajaChica::with('responsable')
            ->where(function ($q) use ($empresas) {
                $q->whereIn('empresa_id', $empresas->pluck('id'))
                    ->orWhereNull('empresa_id');
            })
            ->where('estado', 'ABIERTA')
            ->orderByDesc('id')
            ->get();

        $categorias = Categorium::where('cat_estado', 1)->get();
        $medidas    = Medida::where('medida_activo', 1)->get();

        $prefillItems    = [];
        $prefillNotas    = null;
        $prefillOrdenId  = null;
        $prefillAlmacenId = null;
        $prefillEmpresaId = null;

        if ($request->filled('orden_id')) {
            $orden = OrdenProduccion::with(['detalles.producto', 'detalles.receta'])->find($request->input('orden_id'));
            if ($orden) {
                $almacenOrden = (int) ($orden->almacen_id ?: Almacene::tallerId());
                $permitidos = $almacenes->pluck('alm_id')->map(fn ($id) => (int) $id)->all();

                if (in_array($almacenOrden, $permitidos, true)) {
                    $prefillOrdenId = (int) $orden->id;
                    $prefillAlmacenId = $almacenOrden;
                    $prefillEmpresaId = Almacene::find($almacenOrden)?->empresa_id;
                    $prefillNotas = 'Reposicion para orden de produccion #'.$orden->id;
                    $prefillItems = $this->construirPrefillFaltantes($orden, $almacenOrden);
                }
            }
        }

        return view('admin.compras.rapida', compact(
            'almacenes',
            'empresas',
            'cajas',
            'categorias',
            'medidas',
            'prefillItems',
            'prefillNotas',
            'prefillOrdenId',
            'prefillAlmacenId',
            'prefillEmpresaId'
        ));
    }

    public function compraRapidaStore(Request $request)
    {
        $request->validate([
            'empresa_id'                     => 'required|integer|exists:empresas,id',
            'alm_id'                         => 'required|integer',
            'compra_orden_id'                => 'nullable|integer|exists:orden_produccion,id',
            'caja_chica_id'                  => 'nullable|integer|exists:caja_chica,id',
            'fecha'                          => 'required|date',
            'proveedor_nombre'               => 'nullable|string|max:255',
            'proveedor_doc'                  => 'nullable|string|max:20',
            'lugar_compra'                   => 'nullable|string|max:255',
            'notas'                          => 'nullable|string|max:500',
            'soporte_compra'                 => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
            'evidencia_compra'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'items'                          => 'required|array|min:1',
            'items.*.producto_id'            => 'required|integer|exists:productos,prod_id',
            'items.*.unidad_id'              => 'required|integer',
            'items.*.cantidad'               => 'required|numeric|min:0.0001',
            'items.*.precio'                 => 'required|numeric|min:0',
            'items.*.modo'                   => 'nullable|in:unit,total',
            'items.*.total'                  => 'nullable|numeric|min:0',
            'items.*.descripcion'            => 'nullable|string|max:255',
        ]);

        $almacen = auth()->user()->almacenes()->where('alm_estado', 1)->find($request->alm_id);
        if (! $almacen) {
            throw ValidationException::withMessages(['alm_id' => 'No tiene acceso al almacen seleccionado.']);
        }
        if ((int) $almacen->empresa_id !== (int) $request->empresa_id) {
            throw ValidationException::withMessages(['alm_id' => 'El almacen no pertenece a la empresa seleccionada.']);
        }

        $totales   = $this->calcularTotales($request->items, false);

        $lineas = [];
        foreach ($request->items as $itemData) {
            $producto = Producto::find($itemData['producto_id']);
            if (! $producto) {
                throw ValidationException::withMessages(['items' => 'Producto no encontrado.']);
            }

            $unidad = ProductoUnidad::where('prod_id', $producto->prod_id)
                ->where('prod_unidad_id', $itemData['unidad_id'])
                ->first();
            if (! $unidad) {
                throw ValidationException::withMessages(['items' => 'Unidad no valida para el producto ' . $producto->prod_nombre . '.']);
            }

            $rendimiento      = (float) $producto->prod_rendimiento ?: 1;
            $factorConversion = (float) $unidad->factor_conversion ?: 1;
            $cantidad         = (float) $itemData['cantidad'];
            $modoPrecio       = $itemData['modo'] ?? 'unit';

            if ($modoPrecio === 'total' && isset($itemData['total']) && $itemData['total'] !== '') {
                $subtotal   = round((float) $itemData['total'], 2);
                $precioBase = $cantidad > 0 ? ($subtotal / $cantidad) : 0.0;
            } else {
                $precioBase = round((float) $itemData['precio'], 4);
                $subtotal   = round($precioBase * $cantidad, 2);
            }

            $lineas[] = [
                'producto_id'     => $producto->prod_id,
                'unidad_id'       => $unidad->prod_unidad_id,
                'cantidad'        => $cantidad,
                'rendimiento'     => $rendimiento,
                'modo_precio'     => $modoPrecio === 'total' ? 'total' : 'unit',
                'total_pagado'    => $subtotal,
                'precio_base'     => $precioBase,
                'subtotal'        => $subtotal,
                'cantidad_base'   => $cantidad * $factorConversion * $rendimiento,
                'descripcion'     => Str::limit($itemData['descripcion'] ?? $producto->prod_nombre, 255),
            ];
        }

        $soportePath   = null;
        $evidenciaPath = null;

        try {
            DB::beginTransaction();

            $caja = null;
            if ($request->filled('caja_chica_id')) {
                $caja = CajaChica::lockForUpdate()->find($request->caja_chica_id);
                if (! $caja || strtoupper((string) $caja->estado) !== 'ABIERTA') {
                    throw ValidationException::withMessages(['caja_chica_id' => 'La caja chica seleccionada no esta abierta.']);
                }
                if ($caja->empresa_id !== null && (int) $caja->empresa_id !== (int) $request->empresa_id) {
                    throw ValidationException::withMessages(['caja_chica_id' => 'La caja chica no pertenece a la empresa seleccionada.']);
                }
                if (((float) $caja->saldo + 0.0001) < $totales['total']) {
                    throw ValidationException::withMessages(['caja_chica_id' => 'Saldo insuficiente en la caja chica (disponible: S/ ' . number_format((float) $caja->saldo, 2) . ').']);
                }
            }

            if ($request->hasFile('soporte_compra')) {
                $soportePath = $request->file('soporte_compra')->store('compras/soportes', 'local');
            }
            if ($request->hasFile('evidencia_compra')) {
                $evidenciaPath = $request->file('evidencia_compra')->store('compras/evidencias', 'local');
            }

            $nombreProveedor = trim((string) ($request->proveedor_nombre ?: 'Proveedor de mercado'));
            $entidad = EntidadComercial::firstOrCreate(
                ['razon_social' => $nombreProveedor],
                [
                    'ruc'          => $request->proveedor_doc ?: null,
                    'es_proveedor' => true,
                    'es_cliente'   => false,
                    'tipo_entidad' => 'proveedor',
                    'estado'       => 1,
                ]
            );

            $nroDoc = $this->siguienteNumero(103, $almacen->alm_id);
            $fecha  = Carbon::parse($request->fecha);
            $lugar  = trim((string) $request->lugar_compra);
            $notas  = trim(implode("\n", array_filter([
                $lugar !== '' ? 'Lugar: ' . $lugar : null,
                $request->notas,
            ])));

            $comprobante = new Comprobante;
            $comprobante->fill([
                'alm_id'                     => $almacen->alm_id,
                'empresa_id'                 => $almacen->empresa_id,
                'cliente_id'                 => $entidad->id,
                'tipo_documento_id'          => 103,
                'serie'                      => 'GR01',
                'numero'                     => $nroDoc,
                'fecha_de_emision'           => $fecha,
                'fecha_de_vencimiento'       => $fecha->copy()->addDays(30),
                'moneda_id'                  => 1,
                'total_gravada'              => $totales['gravada'],
                'total_igv'                  => 0,
                'total_a_pagar'              => $totales['total'],
                'observaciones'              => Str::limit('Compra informal - ' . ($lugar !== '' ? $lugar : $nombreProveedor), 100),
                'notas'                      => $notas ?: null,
                'origen_compra'              => 'INFORMAL',
                'soporte_compra'             => $soportePath,
                'evidencia_compra'           => $evidenciaPath,
                'empleado_insert'            => auth()->user()->id,
                'fecha_insert'               => now(),
                'condicion_venta'            => 'CONTADO',
                'incluye_igv'                => 0,
                'comprobante_anticipo'       => 0,
                'comprobante_anticipo_usado' => 0,
            ]);
            $comprobante->save();

            foreach ($lineas as $linea) {
                $item = new Item;
                $item->fill([
                    'comprobante_id' => $comprobante->id,
                    'producto_id'    => $linea['producto_id'],
                    'unidad_id'      => $linea['unidad_id'],
                    'cantidad'       => $linea['cantidad'],
                    'rendimiento'    => $linea['rendimiento'],
                    'modo_precio'    => $linea['modo_precio'],
                    'total_pagado'   => $linea['total_pagado'],
                    'precio_base'    => $linea['precio_base'],
                    'importe'        => $linea['precio_base'],
                    'costo'          => $linea['precio_base'],
                    'subtotal'       => $linea['subtotal'],
                    'igv'            => 0,
                    'total'          => $linea['subtotal'],
                    'descripcion'    => $linea['descripcion'],
                    'descuento'      => 0.00,
                ]);
                $item->save();

                $this->actualizarCostosProducto(
                    $linea['producto_id'],
                    $almacen->alm_id,
                    $linea['unidad_id'],
                    $linea['precio_base'],
                    $linea['cantidad'],
                    $linea['rendimiento']
                );

                ProductoAlmacen::incrementarSaldo($linea['producto_id'], $almacen->alm_id, $linea['cantidad_base']);
            }

            if ($caja) {
                CajaChicaMovimiento::create([
                    'caja_chica_id'  => $caja->id,
                    'tipo'           => 'EGRESO',
                    'monto'          => $totales['total'],
                    'concepto'       => Str::limit('Compra rapida #' . $comprobante->id . ' - ' . ($lugar !== '' ? $lugar : $nombreProveedor), 255),
                    'evidencia'      => $evidenciaPath ?: $soportePath,
                    'usuario_id'     => auth()->user()->id,
                    'comprobante_id' => $comprobante->id,
                ]);
                $caja->saldo = (float) $caja->saldo - $totales['total'];
                $caja->save();
            }

            DB::commit();

            if ($request->filled('compra_orden_id')) {
                return redirect()->route('admin.produccion.show', (int) $request->compra_orden_id)
                    ->with('success', 'Compra rapida registrada correctamente. Ya puedes continuar con la produccion.');
            }

            return redirect()->route('admin.compras.show', $comprobante->id)
                ->with('success', 'Compra rapida registrada correctamente.');
        } catch (ValidationException $e) {
            DB::rollBack();
            if ($soportePath) {
                Storage::disk('local')->delete($soportePath);
            }
            if ($evidenciaPath) {
                Storage::disk('local')->delete($evidenciaPath);
            }
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($soportePath) {
                Storage::disk('local')->delete($soportePath);
            }
            if ($evidenciaPath) {
                Storage::disk('local')->delete($evidenciaPath);
            }
            \Log::error('CompraController@compraRapidaStore: ' . $e->getMessage());
            return back()->withInput()->with('error', 'No se pudo registrar la compra: ' . (config('app.debug') ? $e->getMessage() : 'contacte al administrador.'));
        }
    }

    // ===================================================================
    // SUNAT
    // ===================================================================

    public function sunatImportar()
    {
        $empresas = Empresa::where('activo', 1)->orderBy('id')->get();
        $empresaDefaultId = optional($empresas->first(function ($emp) {
            return ! empty($emp->sunat_client_id) && ! empty($emp->sunat_client_secret);
        }))->id;

        return view('admin.compras.sunat.importar', compact('empresas', 'empresaDefaultId'));
    }

    public function sunatProcesar()
    {
        $categorias = Categorium::where('cat_estado', 1)->get();
        $medidas    = Medida::where('medida_activo', 1)->get();
        return view('admin.compras.sunat.procesar', compact('categorias', 'medidas'));
    }

    public function sunatVisorComprobante(Request $request)
    {
        $ruc        = $request->get('ruc');
        $tipoDoc    = $request->get('tipoDoc');
        $nroFactura = $request->get('nroFactura');
        $tipoData   = $request->get('tipoData', '2');

        if (! $ruc || ! $tipoDoc || ! $nroFactura) {
            return response('Parametros faltantes', 400);
        }

        $tipoDoc = $tipoDoc == '07' ? 'F7' : $tipoDoc;

        // Buscar el empresa_id del comprobante en import_fact
        $importFact = ImportFact::where('ruc', $ruc)->where('nro_factura', $nroFactura)->first();
        $empresaId  = $importFact ? $importFact->empresa_id : null;

        $cpe = app(\App\Services\Sunat\SunatCpeService::class);
        $html = $cpe->getComprobanteHtml($ruc, $tipoDoc, $nroFactura, $tipoData, $empresaId);

        if ($html) {
            $printStyles = '<style>@media print{body{font-size:12px}.no-print{display:none!important}table{page-break-inside:avoid}}.print-btn{position:fixed;top:10px;right:10px;z-index:1000;padding:10px 20px;background:#007bff;color:#fff;border:none;border-radius:5px;cursor:pointer}</style><button class="print-btn no-print" onclick="window.print()">Imprimir</button>';
            $html = str_replace('</head>', $printStyles.'</head>', $html);
            return response($html)->header('Content-Type', 'text/html');
        }

        $parts  = explode('-', $nroFactura);
        $serie  = $parts[0] ?? '';
        $numero = $parts[1] ?? $nroFactura;

        try {
            $factilizaEmpresa = $empresaId ? Empresa::find($empresaId) : null;
            $factiliza = new \App\Services\FactilizaBackupService($factilizaEmpresa);
            $datos = $factiliza->getComprobanteSoloVista($ruc, $tipoDoc, $serie, $numero);
            if ($datos) {
                $importarCtrl = new \App\Services\ImportFactService;
                $htmlFactiliza = $importarCtrl->generarHtmlDesdeFactiliza($datos);
                return response($htmlFactiliza)->header('Content-Type', 'text/html');
            }
        } catch (\Exception $e) {
            \Log::error('Error visor Factiliza: ' . $e->getMessage());
        }

        return response('Comprobante no encontrado', 404);
    }

    public function sunatImportados(Request $request): JsonResponse
    {
        $query = ImportFact::with('empresa')->orderBy('fecha', 'desc');

        if ($request->filled('empresa_id')) {
            $query->where('empresa_id', $request->empresa_id);
        }

        if ($request->filled('codDocIde') && $request->codDocIde !== '0') {
            $query->where('codCpe', $request->codDocIde);
        }

        if ($request->filled('fecha_ini')) {
            $query->whereDate('fecha', '>=', $request->fecha_ini);
        }

        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha', '<=', $request->fecha_fin);
        }

        if ($request->filled('buscar')) {
            $texto = trim($request->buscar);
            $query->where(function ($q) use ($texto) {
                $q->where('ruc', 'like', "%{$texto}%")
                    ->orWhere('desRazonSocialEmis', 'like', "%{$texto}%")
                    ->orWhere('nro_factura', 'like', "%{$texto}%");
            });
        }

        $data = $query->take(200)->get()->map(function ($item) {
            return [
                'id'                 => $item->id,
                'ruc'                => $item->ruc,
                'desRazonSocialEmis' => $item->desRazonSocialEmis,
                'codCpe'             => $item->codCpe,
                'serie'              => explode('-', $item->nro_factura)[0] ?? '',
                'numero'             => explode('-', $item->nro_factura)[1] ?? '',
                'fecha'              => $item->fecha,
                'total'              => $item->total ?? $item->tot_fact,
                'estado'             => $item->estado,
                'empresa'            => $item->empresa->empresa ?? '',
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function sunatLista(Request $request): JsonResponse
    {
        $request->validate([
            'empresa_id'    => 'required|integer|exists:empresas,id',
            'codEstado'     => 'required|string',
            'codDocIde'     => 'required|string',
            'fecEmisionIni' => 'required|date_format:d/m/Y',
            'fecEmisionFin' => 'required|date_format:d/m/Y',
        ], [
            'empresa_id.required' => 'Seleccione una empresa.',
            'empresa_id.exists'   => 'La empresa seleccionada no existe.',
        ]);

        $empresa = Empresa::find($request->empresa_id);

        if (! $empresa || empty($empresa->sunat_client_id) || empty($empresa->sunat_client_secret)) {
            $nombre = $empresa->empresa ?? 'Seleccionada';
            return response()->json([
                'status' => 422,
                'message' => "La empresa {$nombre} no tiene credenciales SUNAT API configuradas (sunat_client_id + sunat_client_secret). Configúrelas en Empresa antes de consultar SUNAT.",
            ], 422);
        }

        $sire = new SireSunatController;
        $resultado = $sire->getComprobantesPorFechaSire(
            $request->codEstado,
            $request->codDocIde,
            Carbon::createFromFormat('d/m/Y', $request->fecEmisionIni)->format('Y-m-d'),
            Carbon::createFromFormat('d/m/Y', $request->fecEmisionFin)->format('Y-m-d'),
            $empresa->id
        );

        if ($resultado instanceof JsonResponse) {
            $data = $resultado->getData(true);
            if (($data['status'] ?? 200) != 200) {
                $message = $data['message'] ?? 'Error desconocido';
                $status = $data['status'] ?? 500;
                // Si la API devolvió "sin resultados", mantener el mensaje tal cual.
                return response()->json([
                    'status' => $status,
                    'message' => $status == 404 ? $message : "Error SUNAT ({$empresa->empresa}): {$message}",
                ], $status);
            }
        }

        return $resultado;
    }

    public function sunatDetalle($idfact, Request $request): JsonResponse
    {
        $factura = ImportFact::findOrFail($idfact);

        // Si ya tiene detalle, devolverlo sin necesidad de ruc/nro/cod
        if ($factura->estado >= 1) {
            $detalles = ImportFactDet::with(['producto.unidades.medida', 'productoUnidad.medida'])
                ->where('idfact', $idfact)
                ->get()
                ->map(function ($d) {
                    $d->sugerencia = null;
                    $d->porcentaje = 0;
                    if (! $d->prod_id) {
                        $sug = $this->autoMatchProducto($d->des_prod);
                        if ($sug) {
                            $d->sugerencia = $sug;
                            $d->porcentaje = $sug['porcentaje'];
                        }
                    }
                    return $d;
                });

            return response()->json([
                'success'  => true,
                'factura'  => $factura,
                'detalles' => $detalles,
                'message'  => 'Detalle cargado',
            ]);
        }

        // Para descargar desde SUNAT: si no vienen, derivar de la factura
        $ruc   = ($request->ruc && $request->ruc !== '-') ? $request->ruc : $factura->ruc;
        $nro   = ($request->nro && $request->nro !== '-') ? $request->nro : $factura->nro_factura;
        $cod   = ($request->cod && $request->cod !== '-') ? $request->cod : $factura->codCpe;

        if (! $ruc || ! $nro || ! $cod) {
            return response()->json([
                'success' => false,
                'message' => 'Faltan datos (ruc/nro/cod) para descargar el detalle',
            ], 400);
        }

        $parts = explode('-', $nro);
        $serie = $parts[0] ?? '';
        $numero = $parts[1] ?? $nro;

        $sunatEnabled = env('SUNAT_API_ENABLED', true);
        $factilizaEnabled = env('FACTILIZA_BACKUP_ENABLED', true);
        $empresaId = $request->empresa_id ?: $factura->empresa_id;

        $success = false;
        $lastError = '';

        if ($sunatEnabled) {
            try {
                $rpta = '';
                $sire = new SireSunatController;
                $resultado = $sire->getDetalleComprobante($ruc, $cod, $serie, $numero, $rpta, $empresaId);

                if ($resultado instanceof JsonResponse) {
                    $data = $resultado->getData(true);
                    $success = in_array($data['status'] ?? 0, [200, 'success']);
                }

                // Verificar si realmente se guardaron items
                if ($success) {
                    $factura->refresh();
                    $success = $factura->estado >= 1;
                }
            } catch (\Exception $e) {
                \Log::warning("SUNAT detalle fallo: " . $e->getMessage());
            }
        }

        if (! $success && $factilizaEnabled) {
            try {
                $factilizaEmpresa = $empresaId ? \App\Models\Empresa::find($empresaId) : \App\Models\Empresa::whereNotNull('factiliza_api_url')->first();
                $factiliza = new \App\Services\FactilizaBackupService($factilizaEmpresa);
                $resultadoFactiliza = $factiliza->getDetalleComprobante($ruc, $cod, $serie, $numero);
                $success = is_array($resultadoFactiliza) && ($resultadoFactiliza['status'] ?? 500) == 200;
                if (! $success && is_array($resultadoFactiliza)) {
                    $lastError = $resultadoFactiliza['message'] ?? '';
                }
            } catch (\Exception $e) {
                $lastError = $e->getMessage();
                \Log::warning("Factiliza backup fallo: " . $e->getMessage());
            }
        }

        if ($success) {
            $factura->refresh();
            $detalles = ImportFactDet::with(['producto.unidades.medida', 'productoUnidad.medida'])
                ->where('idfact', $idfact)
                ->get()
                ->map(function ($d) {
                    if (! $d->prod_id) {
                        $sug = $this->autoMatchProducto($d->des_prod);
                        if ($sug) {
                            $d->sugerencia = $sug;
                            $d->porcentaje = $sug['porcentaje'];
                        }
                    }
                    return $d;
                });

            return response()->json([
                'success'  => true,
                'factura'  => $factura,
                'detalles' => $detalles,
                'message'  => 'Detalle descargado correctamente',
            ]);
        }

        $parts = [];
        if (! $sunatEnabled) $parts[] = 'SUNAT deshabilitada';
        if (! $factilizaEnabled) $parts[] = 'Factiliza deshabilitado';
        if ($lastError) $parts[] = $lastError;
        if (empty($parts)) $parts[] = 'Ningun servicio disponible';

        return response()->json([
            'success' => false,
            'message' => 'No se pudo obtener el detalle — ' . implode(' | ', $parts),
        ], 500);
    }

    public function sunatVincular(Request $request): JsonResponse
    {
        $request->validate([
            'idfact'         => 'required|integer|exists:import_fact,id',
            'cod_prod'       => 'required|string',
            'prod_id'        => 'required|integer|exists:productos,prod_id',
            'prod_unidad_id' => 'required|integer|exists:producto_unidades,prod_unidad_id',
            'factor'         => 'nullable|numeric|min:0.001',
        ]);

        $factura = ImportFact::findOrFail($request->idfact);
        $factor  = $request->factor ?: 1;

        ImportArt::updateOrCreate(
            [
                'prov_id'  => $factura->prov_id,
                'cod_prod' => $request->cod_prod,
            ],
            [
                'prod_id'        => $request->prod_id,
                'prod_unidad_id' => $request->prod_unidad_id,
                'factor'         => $factor,
                'estado'         => 1,
            ]
        );

        DB::statement("
            UPDATE import_fact_det AS det
            INNER JOIN import_fact AS fact ON det.idfact = fact.id
            INNER JOIN import_art AS art ON det.cod_prod = art.cod_prod AND fact.prov_id = art.prov_id
            SET det.prod_id = art.prod_id,
                det.prod_unidad_id = art.prod_unidad_id,
                det.precio = (det.total_sist / NULLIF(det.cantidad_ini, 0)) / NULLIF(art.factor, 0),
                det.cantidad = det.cantidad_ini * art.factor
            WHERE fact.id = ?
            AND det.cod_prod = ?
        ", [$request->idfact, $request->cod_prod]);

        return response()->json([
            'success' => true,
            'message' => 'Producto vinculado correctamente',
        ]);
    }

    public function sunatCrearGuia(Request $request): JsonResponse
    {
        $request->validate([
            'idfact' => 'required|integer|exists:import_fact,id',
            'alm_id' => 'required|integer',
        ]);

        DB::beginTransaction();
        try {
            $factura  = ImportFact::findOrFail($request->idfact);
            $detalles = ImportFactDet::where('idfact', $request->idfact)->get();

            if ($detalles->isEmpty()) {
                throw new \Exception('La factura no tiene detalles');
            }

            $sinVincular = $detalles->whereNull('prod_id');
            if ($sinVincular->isNotEmpty()) {
                $nombres = $sinVincular->pluck('des_prod')->take(5)->implode(', ');
                throw new \Exception("Hay {$sinVincular->count()} productos sin vincular: {$nombres}");
            }

            $almacen = auth()->user()->almacenes()->where('alm_estado', 1)->findOrFail($request->alm_id);

            $tipoDocId = 103;
            $nroDoc    = $this->siguienteNumero($tipoDocId, $almacen->alm_id);

            $totalFactura = $factura->total ?? ($factura->tot_fact + ($factura->tot_flet ?? 0));
            $igvRate      = $this->igvRate();
            $totalGravada = round($totalFactura / (1 + $igvRate), 2);
            $totalIgv     = round($totalFactura - $totalGravada, 2);

            $comprobante = new Comprobante;
            $comprobante->fill([
                'alm_id'             => $almacen->alm_id,
                'empresa_id'         => $almacen->empresa_id,
                'cliente_id'         => $factura->prov_id,
                'tipo_documento_id'  => $tipoDocId,
                'serie'              => 'GR01',
                'numero'             => $nroDoc,
                'fecha_de_emision'   => $factura->fecha ? Carbon::parse($factura->fecha) : now(),
                'fecha_de_vencimiento' => $factura->fecha ? Carbon::parse($factura->fecha)->addDays(30) : now(),
                'moneda_id'          => 1,
                'total_gravada'      => $totalGravada,
                'total_igv'          => $totalIgv,
                'total_a_pagar'      => $totalFactura,
                'observaciones'      => Str::limit('Guía desde SUNAT - Fact. ' . $factura->nro_factura, 100),
                'origen_compra'      => 'SUNAT',
                'empleado_insert'    => auth()->user()->id,
                'fecha_insert'       => now(),
                'condicion_venta'    => 'CONTADO',
                'incluye_igv'        => 1,
                'comprobante_anticipo'       => 0,
                'comprobante_anticipo_usado' => 0,
            ]);
            $comprobante->save();

            foreach ($detalles as $detalle) {
                $unidadVendida = ProductoUnidad::where('prod_id', $detalle->prod_id)
                    ->where('prod_unidad_id', $detalle->prod_unidad_id)
                    ->first();
                $producto = Producto::find($detalle->prod_id);
                $rendimiento = $producto ? ((float) $producto->prod_rendimiento ?: 1) : 1;

                $factorConversion = $unidadVendida ? $unidadVendida->factor_conversion : 1;
                $cantidadUnidades = $detalle->cantidad * $factorConversion * $rendimiento;

                $item = new Item;
                $item->fill([
                    'comprobante_id' => $comprobante->id,
                    'producto_id'    => $detalle->prod_id,
                    'unidad_id'      => $detalle->prod_unidad_id,
                    'cantidad'       => $detalle->cantidad,
                    'rendimiento'    => $rendimiento,
                    'precio_base'    => $detalle->precio,
                    'importe'        => $detalle->precio,
                    'costo'          => $detalle->precio,
                    'subtotal'       => $detalle->total,
                    'igv'            => $detalle->total_igv ?? 0,
                    'total'          => $detalle->total_sist,
                    'descripcion'    => $detalle->des_prod,
                    'descuento'      => 0.00,
                ]);
                $item->save();

                // Guia de ingreso: costo = precio de compra. Calcular promedio
                // ANTES de incrementar el stock (evita doble conteo)
                $this->actualizarCostosProducto(
                    $detalle->prod_id,
                    $almacen->alm_id,
                    $detalle->prod_unidad_id,
                    $detalle->precio,
                    $detalle->cantidad,
                    $rendimiento
                );

                ProductoAlmacen::incrementarSaldo(
                    $detalle->prod_id,
                    $almacen->alm_id,
                    $cantidadUnidades
                );
            }

            $factura->nro_guia = 'GR01-' . $nroDoc;
            $factura->estado   = 2;
            $factura->save();

            DB::commit();

            return response()->json([
                'success'        => true,
                'message'        => 'Guía de ingreso creada correctamente',
                'comprobante_id' => $comprobante->id,
                'nro_guia'       => 'GR01-' . $nroDoc,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->fail($e, 'CompraController@sunatCrearGuia');
        }
    }

    public function sunatEliminarItem(Request $request): JsonResponse
    {
        $request->validate([
            'id'     => 'required|integer|exists:import_fact_det,id',
            'idfact' => 'required|integer|exists:import_fact,id',
        ]);

        $factura = $this->facturaEditable($request->idfact);
        if ($factura instanceof JsonResponse) {
            return $factura;
        }

        DB::table('import_fact_det')
            ->where('id', $request->id)
            ->where('idfact', $request->idfact)
            ->delete();

        return response()->json(['success' => true, 'message' => 'Item eliminado.']);
    }

    public function sunatEliminarItems(Request $request): JsonResponse
    {
        $request->validate(['idfact' => 'required|integer|exists:import_fact,id']);

        $factura = $this->facturaEditable($request->idfact);
        if ($factura instanceof JsonResponse) {
            return $factura;
        }

        DB::table('import_fact_det')->where('idfact', $request->idfact)->delete();
        $factura->update(['estado' => 0]);

        return response()->json(['success' => true, 'message' => 'Todos los items eliminados. Puede volver a descargar el detalle.']);
    }

    public function sunatActualizarUnidad(Request $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'id'               => 'required|integer',
                'idfact'           => 'required|integer',
                'prod_unidad_id'   => 'required|integer',
                'factor_conversion' => 'required|numeric|min:0.01',
            ]);

            $factura = $this->facturaEditable($request->idfact);
            if ($factura instanceof JsonResponse) {
                DB::rollBack();
                return $factura;
            }

            $detalle = ImportFactDet::with('factura')
                ->where('id', $request->id)
                ->where('idfact', $request->idfact)
                ->firstOrFail();

            $nuevaUnidad = ProductoUnidad::with('medida')
                ->where('prod_unidad_id', $request->prod_unidad_id)
                ->where('prod_id', $detalle->prod_id)
                ->firstOrFail();

            $factor        = $request->factor_conversion;
            $nuevaCantidad = $detalle->cantidad_ini * $factor;
            $nuevoPrecio   = $detalle->precio / $factor;
            $nuevoTotal    = round($nuevaCantidad * $nuevoPrecio, 2);

            $detalle->update([
                'prod_unidad_id' => $nuevaUnidad->prod_unidad_id,
                'cantidad'       => $nuevaCantidad,
                'precio'         => $nuevoPrecio,
                'total_sist'     => $nuevoTotal,
            ]);

            ImportArt::updateOrCreate(
                ['prov_id' => $detalle->factura->prov_id, 'cod_prod' => $detalle->cod_prod],
                ['prod_id' => $detalle->prod_id, 'prod_unidad_id' => $nuevaUnidad->prod_unidad_id, 'factor' => $factor, 'estado' => 1]
            );

            DB::commit();

            return response()->json([
                'success'   => true,
                'cantidad'  => $nuevaCantidad,
                'precio'    => $nuevoPrecio,
                'total_sist'=> $nuevoTotal,
                'unidad'    => $nuevaUnidad->medida->medida_nombre ?? '',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->fail($e, 'CompraController@sunatActualizarUnidad');
        }
    }

    public function sunatPromediarCostos(Request $request): JsonResponse
    {
        $request->validate([
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer',
            'idfact' => 'required|integer',
        ]);

        $factura = $this->facturaEditable($request->idfact);
        if ($factura instanceof JsonResponse) {
            return $factura;
        }

        $detalles = ImportFactDet::where('idfact', $request->idfact)
            ->whereIn('id', $request->ids)
            ->get();

        if ($detalles->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No se encontraron items.'], 404);
        }

        $totalSistSum   = $detalles->sum('total_sist');
        $cantidadSum    = $detalles->sum('cantidad');
        $precioPromedio = $cantidadSum > 0 ? $totalSistSum / $cantidadSum : 0;

        ImportFactDet::where('idfact', $request->idfact)
            ->whereIn('id', $request->ids)
            ->update([
                'precio'     => $precioPromedio,
                'total_sist' => DB::raw('ROUND(' . (float) $precioPromedio . ' * cantidad, 2)'),
            ]);

        return response()->json([
            'success'         => true,
            'precio_promedio' => round($precioPromedio, 2),
        ]);
    }

    public function sunatAplicarAdicionales(Request $request): JsonResponse
    {
        $request->validate([
            'adicional' => 'required|numeric',
            'idfact'    => 'required|integer|exists:import_fact,id',
        ]);

        $factura = $this->facturaEditable($request->idfact);
        if ($factura instanceof JsonResponse) {
            return $factura;
        }

        $items = ImportFactDet::where('idfact', $request->idfact)
            ->where('total', '>', 0)
            ->get();

        if ($items->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'La factura no tiene items validos para distribuir',
            ], 400);
        }

        $totalSeleccionado = $items->sum('total');
        $montoAdicional    = $request->adicional;
        $totalAplicado     = 0;

        foreach ($items as $index => $item) {
            $porcentaje = $item->total / $totalSeleccionado;
            $aumento    = ($index === $items->count() - 1)
                ? $montoAdicional - $totalAplicado
                : round($montoAdicional * $porcentaje, 2);

            $nuevoTotal = $item->total + $aumento;
            $totalAplicado += $aumento;

            $item->update([
                'total'      => $nuevoTotal,
                'total_sist' => $nuevoTotal,
                'precio'     => $item->cantidad > 0 ? round($nuevoTotal / $item->cantidad, 4) : $item->precio,
            ]);
        }

        return response()->json([
            'success'              => true,
            'message'              => 'Adicional distribuido correctamente',
            'items_actualizados'   => $items->count(),
            'monto_aplicado'       => $totalAplicado,
        ]);
    }

    public function sunatAplicarBonificacion(Request $request): JsonResponse
    {
        $request->validate([
            'porcentaje' => 'required|numeric|min:0|max:100',
            'idfact'     => 'required|integer|exists:import_fact,id',
        ]);

        $factura = $this->facturaEditable($request->idfact);
        if ($factura instanceof JsonResponse) {
            return $factura;
        }

        if ((float) $request->porcentaje == 0) {
            return response()->json([
                'success' => true,
                'message' => 'Sin cambios (0%)',
            ]);
        }

        $items     = ImportFactDet::where('idfact', $request->idfact)->get();
        $factor    = 1 - ($request->porcentaje / 100);
        $totalAntes = $items->sum('total');

        foreach ($items as $item) {
            $nuevoTotal = round($item->total * $factor, 2);
            $item->update([
                'total'      => $nuevoTotal,
                'total_sist' => $nuevoTotal,
                'precio'     => $item->cantidad > 0 ? round($nuevoTotal / $item->cantidad, 4) : $item->precio,
            ]);
        }

        $totalDespues = ImportFactDet::where('idfact', $request->idfact)->sum('total');

        return response()->json([
            'success'        => true,
            'message'        => "Bonificacion del {$request->porcentaje}% aplicada",
            'total_antes'    => $totalAntes,
            'total_despues'  => $totalDespues,
        ]);
    }

    public function sunatCambiarMonto(Request $request): JsonResponse
    {
        $request->validate([
            'idfact' => 'required|integer|exists:import_fact,id',
            'total'  => 'required|numeric|min:0.01',
        ]);

        $factura = $this->facturaEditable($request->idfact);
        if ($factura instanceof JsonResponse) {
            return $factura;
        }

        $factura->update(['total' => $request->total]);

        return response()->json(['success' => true, 'message' => 'Monto actualizado.', 'nuevo_monto' => $factura->total]);
    }

    public function sunatRegenerarCodigos(Request $request): JsonResponse
    {
        $request->validate(['idfact' => 'required|integer|exists:import_fact,id']);

        $factura = $this->facturaEditable($request->idfact);
        if ($factura instanceof JsonResponse) {
            return $factura;
        }

        $items = ImportFactDet::where('idfact', $request->idfact)->get();
        $codigosUsados = [];

        foreach ($items as $index => $item) {
            $intentos = 0;
            do {
                $codigo = $intentos === 0
                    ? substr(md5($item->des_prod), 0, 30)
                    : substr(md5($item->des_prod . $index . $intentos . microtime()), 0, 30);
                $intentos++;
            } while (in_array($codigo, $codigosUsados) && $intentos < 10);

            $codigosUsados[] = $codigo;
            $item->update(['cod_prod' => $codigo]);
        }

        return response()->json(['success' => true, 'message' => 'Codigos regenerados.', 'total' => $items->count()]);
    }

    public function sunatBonificacionProducto(Request $request): JsonResponse
    {
        $request->validate([
            'idfact'    => 'required|integer|exists:import_fact,id',
            'ids'       => 'required|array|min:1',
            'ids.*'     => 'integer',
            'id_bonus'  => 'required|integer',
            'unidad_id' => 'required|integer',
        ]);

        $facturaCheck = $this->facturaEditable($request->idfact);
        if ($facturaCheck instanceof JsonResponse) {
            return $facturaCheck;
        }

        DB::beginTransaction();
        try {
            $productoUnidad = ProductoUnidad::where('prod_unidad_id', $request->unidad_id)
                ->whereHas('producto', fn($q) => $q->where('prod_id', function($sub) use ($request) {
                    $sub->select('prod_id')->from('import_fact_det')->where('id', $request->id_bonus)->where('idfact', $request->idfact)->limit(1);
                }))
                ->first();

            if (! $productoUnidad) {
                return response()->json(['success' => false, 'message' => 'Unidad del producto bonus no encontrada.'], 400);
            }

            $costoBonus  = $productoUnidad->costo ?? 0;
            $itemBonus   = ImportFactDet::where('id', $request->id_bonus)->where('idfact', $request->idfact)->firstOrFail();
            $items       = ImportFactDet::where('idfact', $request->idfact)->whereIn('id', $request->ids)->get();

            $totalADescontar = $items->sum('total');
            if ($totalADescontar <= 0) {
                return response()->json(['success' => false, 'message' => 'No hay monto disponible para descontar.'], 400);
            }

            $valorBonus = $costoBonus * $itemBonus->cantidad;

            $itemBonus->update([
                'precio'     => $costoBonus,
                'total_sist' => $valorBonus,
            ]);

            foreach ($items as $item) {
                $porcentaje  = $item->total / $totalADescontar;
                $descuento   = $valorBonus * $porcentaje;
                $nuevoTotal  = max(0, $item->total - $descuento);
                $item->update([
                    'total'      => $nuevoTotal,
                    'total_sist' => $nuevoTotal,
                    'precio'     => $item->cantidad > 0 ? round($nuevoTotal / $item->cantidad, 4) : $item->precio,
                ]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Bonificacion por producto aplicada.', 'valor_bonus' => round($valorBonus, 2)]);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->fail($e, 'CompraController@sunatBonificacionProducto');
        }
    }

    // ===================================================================
    // TRASLADO
    // ===================================================================

    public function trasladoCreate()
    {
        $almacenes = auth()->user()->almacenes()->where('alm_estado', 1)->get();
        return view('admin.compras.traslado.crear', compact('almacenes'));
    }

    public function trasladoStore(Request $request): JsonResponse
    {
        $request->validate([
            'almacen_origen_id'  => 'required|integer|different:almacen_destino_id',
            'almacen_destino_id' => 'required|integer',
            'fecha'              => 'required|date',
            'observaciones'      => 'nullable|string',
            'items'              => 'required|array|min:1',
            'items.*.producto_id' => 'required|integer',
            'items.*.unidad_id'  => 'required|integer',
            'items.*.cantidad'   => 'required|numeric|min:0.001',
            'items.*.costo'      => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $origen  = Almacene::findOrFail($request->almacen_origen_id);
            $destino = Almacene::findOrFail($request->almacen_destino_id);
            $esInterEmpresa = $origen->empresa_id && $destino->empresa_id && $origen->empresa_id != $destino->empresa_id;

            $traslado = new Traslado;
            $traslado->fill([
                'fecha'               => Carbon::parse($request->fecha),
                'almacen_origen_id'   => $origen->alm_id,
                'almacen_destino_id'  => $destino->alm_id,
                'estado'              => 'COMPLETADO',
                'usuario_id'          => auth()->user()->id,
                'observaciones'       => $request->observaciones,
            ]);
            $traslado->save();

            $itemsParaDocs = [];

            foreach ($request->items as $itemData) {
                $unidad = ProductoUnidad::where('prod_id', $itemData['producto_id'])
                    ->where('prod_unidad_id', $itemData['unidad_id'])
                    ->first();
                $factor = $unidad ? $unidad->factor_conversion : 1;
                $cantidadBase = $itemData['cantidad'] * $factor;

                $detalle = new TrasladoDetalle;
                $detalle->fill([
                    'traslado_id' => $traslado->id,
                    'producto_id' => $itemData['producto_id'],
                    'unidad_id'   => $itemData['unidad_id'],
                    'cantidad'    => $itemData['cantidad'],
                ]);
                $detalle->save();

                $saldoOrigen = DB::table('producto_almacen')
                    ->where('prod_id', $itemData['producto_id'])
                    ->where('alm_id', $origen->alm_id)
                    ->value('saldo') ?? 0;

                if ($saldoOrigen < $cantidadBase) {
                    throw new \Exception("Stock insuficiente en origen para producto ID {$itemData['producto_id']}: disponible {$saldoOrigen}, solicitado {$cantidadBase}");
                }

                ProductoAlmacen::decrementarSaldo($itemData['producto_id'], $origen->alm_id, $cantidadBase);
                ProductoAlmacen::incrementarSaldo($itemData['producto_id'], $destino->alm_id, $cantidadBase);

                $itemsParaDocs[] = [
                    'producto_id' => $itemData['producto_id'],
                    'unidad_id'   => $itemData['unidad_id'],
                    'cantidad'    => $itemData['cantidad'],
                    'costo'       => $itemData['costo'],
                ];
            }

            DB::commit();

            return response()->json([
                'success'          => true,
                'message'          => 'Traslado ejecutado correctamente',
                'traslado_id'      => $traslado->id,
                'es_inter_empresa' => $esInterEmpresa,
                'items'            => $itemsParaDocs,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function trasladoGenerarDocs($id, Request $request): JsonResponse
    {
        $traslado = Traslado::with(['origen', 'destino', 'detalles.producto', 'detalles.unidad'])
            ->findOrFail($id);

        $origen  = $traslado->origen;
        $destino = $traslado->destino;

        if (! $origen->empresa_id || ! $destino->empresa_id || $origen->empresa_id == $destino->empresa_id) {
            return response()->json([
                'success' => false,
                'message' => 'No es un traslado entre empresas distintas',
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Crear EntidadComercial para la empresa destino como cliente
            $empresaDestino = Empresa::find($destino->empresa_id);
            $entidadDestino = EntidadComercial::firstOrCreate(
                ['ruc' => $empresaDestino->ruc],
                [
                    'razon_social' => $empresaDestino->empresa,
                    'es_cliente'   => true,
                    'es_proveedor' => false,
                    'tipo_entidad' => 'cliente',
                    'estado'       => 1,
                ]
            );

            $tipoGuiaId  = 101; // Guía de Remisión
            $nroGuia     = 1 + Comprobante::where('tipo_documento_id', $tipoGuiaId)
                ->where('alm_id', $origen->alm_id)
                ->max('numero');

            $guia = new Comprobante;
            $guia->fill([
                'alm_id'             => $origen->alm_id,
                'empresa_id'         => $origen->empresa_id,
                'cliente_id'         => $entidadDestino->id,
                'tipo_documento_id'  => $tipoGuiaId,
                'serie'              => 'T001',
                'numero'             => $nroGuia,
                'fecha_de_emision'   => now(),
                'moneda_id'          => 1,
                'total_a_pagar'      => 0,
                'observaciones'      => 'Guía de remisión - Traslado #' . $traslado->id,
                'empleado_insert'    => auth()->user()->id,
                'fecha_insert'       => now(),
                'condicion_venta'    => 'CONTADO',
                'incluye_igv'        => 1,
                'comprobante_anticipo'       => 0,
                'comprobante_anticipo_usado' => 0,
            ]);
            $guia->save();

            $tipoFacturaId = 1;
            $nroFactura    = 1 + Comprobante::where('tipo_documento_id', $tipoFacturaId)
                ->where('alm_id', $origen->alm_id)
                ->max('numero');

            $totalFactura = 0;
            $itemsFactura = [];
            $igvRate      = Igv::where('activo', 'activo')->value('valor') ?? 0.18;

            foreach ($traslado->detalles as $detalle) {
                $costoUnitario = ProductoUnidad::where('prod_id', $detalle->producto_id)
                    ->where('prod_unidad_id', $detalle->unidad_id)
                    ->value('costo') ?? 0;

                $subtotal  = round($costoUnitario * $detalle->cantidad, 2);
                $igvItem   = round($subtotal * $igvRate, 2);
                $totalItem = round($subtotal + $igvItem, 2);
                $totalFactura += $totalItem;

                $itemsFactura[] = [
                    'producto_id' => $detalle->producto_id,
                    'unidad_id'   => $detalle->unidad_id,
                    'cantidad'    => $detalle->cantidad,
                    'precio_base' => $costoUnitario,
                    'costo'       => $costoUnitario,
                    'subtotal'    => $subtotal,
                    'igv'         => $igvItem,
                    'total'       => $totalItem,
                ];
            }

            $totalGravada = round($totalFactura / (1 + $igvRate), 2);
            $totalIgv     = round($totalFactura - $totalGravada, 2);

            $factura = new Comprobante;
            $factura->fill([
                'alm_id'             => $origen->alm_id,
                'empresa_id'         => $origen->empresa_id,
                'cliente_id'         => $entidadDestino->id,
                'tipo_documento_id'  => $tipoFacturaId,
                'serie'              => 'F001',
                'numero'             => $nroFactura,
                'fecha_de_emision'   => now(),
                'moneda_id'          => 1,
                'total_gravada'      => $totalGravada,
                'total_igv'          => $totalIgv,
                'total_a_pagar'      => $totalFactura,
                'observaciones'      => 'Factura inter-empresa - Traslado #' . $traslado->id,
                'empleado_insert'    => auth()->user()->id,
                'fecha_insert'       => now(),
                'condicion_venta'    => 'CONTADO',
                'incluye_igv'        => 1,
                'comprobante_anticipo'       => 0,
                'comprobante_anticipo_usado' => 0,
            ]);
            $factura->save();

            foreach ($itemsFactura as $itemData) {
                $item = new Item;
                $item->fill([
                    'comprobante_id' => $factura->id,
                    'producto_id'    => $itemData['producto_id'],
                    'unidad_id'      => $itemData['unidad_id'],
                    'cantidad'       => $itemData['cantidad'],
                    'precio_base'    => $itemData['precio_base'],
                    'importe'        => $itemData['precio_base'],
                    'costo'          => $itemData['costo'],
                    'subtotal'       => $itemData['subtotal'],
                    'igv'            => $itemData['igv'],
                    'total'          => $itemData['total'],
                    'descripcion'    => '',
                    'descuento'      => 0.00,
                ]);
                $item->save();
            }

            $traslado->update(['estado' => 'COMPLETADO']);
            DB::commit();

            return response()->json([
                'success'       => true,
                'message'       => 'Documentos generados correctamente',
                'guia_remision' => 'T001-' . $nroGuia,
                'factura'       => 'F001-' . $nroFactura,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ===================================================================
    // HELPERS
    // ===================================================================

    private ?float $igvRateCache = null;
    private ?array $productosMatchCache = null;

    /**
     * Normaliza condición de pago (CONTADO/CREDITO) y calcula el vencimiento.
     * Para crédito: usa fecha_vencimiento o suma dias_credito (default 30).
     * Para contado: conserva el criterio anterior (+30 días) sin afectar Finanzas.
     */
    private function resolverCondicionYVencimiento(Request $request, Carbon $fechaEmision): array
    {
        $condicion = strtoupper(trim((string) $request->input('condicion_venta', 'CONTADO'))) === 'CREDITO' ? 'CREDITO' : 'CONTADO';

        if ($condicion === 'CREDITO') {
            if ($request->filled('fecha_vencimiento')) {
                $vencimiento = Carbon::parse($request->fecha_vencimiento);
            } else {
                $dias = $request->filled('dias_credito') ? (int) $request->dias_credito : 30;
                $vencimiento = $fechaEmision->copy()->addDays($dias);
            }
        } else {
            $vencimiento = $fechaEmision->copy()->addDays(30);
        }

        return [$condicion, $vencimiento];
    }

    private function igvRate(): float
    {
        if ($this->igvRateCache === null) {
            $this->igvRateCache = (float) (Igv::where('activo', 'activo')->value('valor') ?? 0.18);
        }
        return $this->igvRateCache;
    }

    private function siguienteNumero(int $tipoDocId, int $almId): int
    {
        $ultimo = Comprobante::where('tipo_documento_id', $tipoDocId)
            ->where('alm_id', $almId)
            ->orderByDesc('numero')
            ->lockForUpdate()
            ->value('numero');

        return (int) $ultimo + 1;
    }

    private function almacenesUsuarioIds(): array
    {
        return auth()->user()->almacenes()
            ->where('alm_estado', 1)
            ->pluck('almacenes.alm_id')
            ->all();
    }

    private function almacenPermitido(int $almId): bool
    {
        $user = auth()->user();
        if ($user && $user->hasRole('admin')) {
            return true;
        }

        return in_array($almId, $this->almacenesUsuarioIds());
    }

    /**
     * Devuelve la factura si es editable, o un JsonResponse de error
     * si no existe o ya tiene guia de ingreso generada.
     */
    private function facturaEditable(int $idfact)
    {
        $factura = ImportFact::find($idfact);
        if (! $factura) {
            return response()->json(['success' => false, 'message' => 'Factura no encontrada.'], 404);
        }
        if ($factura->estado == 2 || $factura->nro_guia) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede modificar: la factura ya tiene guia de ingreso generada.',
            ], 422);
        }
        return $factura;
    }

    private function fail(\Throwable $e, string $context): JsonResponse
    {
        \Log::error("{$context}: {$e->getMessage()}");
        return response()->json([
            'success' => false,
            'message' => 'Error interno' . (config('app.debug') ? ': ' . $e->getMessage() : ' contacte al administrador'),
        ], 500);
    }

    private function calcularTotales(array $items, bool $conIgv = true): array
    {
        $total = 0;
        foreach ($items as $it) {
            $total += ($it['precio'] ?? 0) * ($it['cantidad'] ?? 0);
        }
        $total = round($total, 2);
        if (! $conIgv) {
            return ['gravada' => $total, 'igv' => 0.0, 'total' => $total];
        }
        $igvRate = $this->igvRate();
        $gravada = round($total / (1 + $igvRate), 2);
        $igv     = round($total - $gravada, 2);
        return ['gravada' => $gravada, 'igv' => $igv, 'total' => $total];
    }

    private function aplicarFiltroOrigenCompra($query, ?string $origen): void
    {
        $origen = strtoupper(trim((string) $origen));
        if ($origen === 'INFORMAL') {
            $query->where('origen_compra', 'INFORMAL');
        } elseif ($origen === 'FORMAL') {
            $query->where(function ($q) {
                $q->whereNull('origen_compra')
                    ->orWhere('origen_compra', '!=', 'INFORMAL');
            });
        }
    }

    private function autoMatchProducto(string $nombreProveedor, int $umbral = 60): ?array
    {
        $nombreProveedor = mb_strtolower(trim($nombreProveedor));
        if (strlen($nombreProveedor) < 3) {
            return null;
        }

        $productos = Producto::where('prod_estado', 1)
            ->pluck('prod_nombre', 'prod_id');

        $mejorPuntaje   = 0;
        $mejorProducto  = null;

        foreach ($productos as $id => $nombre) {
            $porcentaje = $this->similitud($nombreProveedor, mb_strtolower(trim($nombre)));
            if ($porcentaje > $mejorPuntaje) {
                $mejorPuntaje  = $porcentaje;
                $mejorProducto = ['prod_id' => $id, 'nombre' => $nombre, 'porcentaje' => $porcentaje];
            }
        }

        if ($mejorPuntaje >= $umbral && $mejorProducto) {
            $unidades = ProductoUnidad::where('prod_id', $mejorProducto['prod_id'])
                ->with('medida')
                ->get()
                ->map(function ($u) {
                    return [
                        'prod_unidad_id' => $u->prod_unidad_id,
                        'nombre'         => $u->medida->medida_nombre ?? 'UND',
                        'costo'          => (float) ($u->costo ?? 0),
                        'factor'         => (float) ($u->factor_conversion ?? 1),
                    ];
                })
                ->values()
                ->toArray();

            $mejorProducto['unidades'] = $unidades;

            return $mejorProducto;
        }

        return null;
    }

    private function similitud(string $a, string $b): float
    {
        $a = preg_replace('/[^a-z0-9áéíóúüñ ]/', '', $a);
        $b = preg_replace('/[^a-z0-9áéíóúüñ ]/', '', $b);

        if (empty($a) || empty($b)) {
            return 0;
        }

        $distancia = levenshtein($a, $b);
        $maxLen    = max(strlen($a), strlen($b));

        if ($maxLen == 0) {
            return 100;
        }

        return round((1 - $distancia / $maxLen) * 100, 1);
    }

    private function actualizarCostosProducto($prodId, $almId, $prodUnidadId, $costoNuevo, $cantidadNueva, $rendimiento = 1)
    {
        try {
            $rendimiento = ((float) $rendimiento) > 0 ? (float) $rendimiento : 1;
            $stockActual = DB::table('producto_almacen')
                ->where('prod_id', $prodId)
                ->where('alm_id', $almId)
                ->value('saldo') ?? 0;

            $unidades = ProductoUnidad::where('prod_id', $prodId)->get();
            if ($unidades->isEmpty()) {
                return;
            }

            $unidadIngreso = $unidades->firstWhere('prod_unidad_id', $prodUnidadId);
            if (! $unidadIngreso) {
                return;
            }

            $unidadBase = $unidades->where('factor_conversion', 1)->first()
                ?? $unidades->sortBy('factor_conversion')->first();

            $factorTotal = (float) $unidadIngreso->factor_conversion * $rendimiento;
            $costoEnUnidadBase     = $costoNuevo / $factorTotal;
            $cantidadEnUnidadBase  = $cantidadNueva * $factorTotal;
            $costoFinal            = $costoEnUnidadBase;

            if ($stockActual > 0) {
                $costoAnterior = $unidadBase->costo ?? 0;
                $costoFinal    = (($stockActual * $costoAnterior) + ($cantidadEnUnidadBase * $costoEnUnidadBase))
                               / ($stockActual + $cantidadEnUnidadBase);
            }

            foreach ($unidades as $unidad) {
                $unidad->update(['costo' => $costoFinal * $unidad->factor_conversion]);
            }
        } catch (\Exception $e) {
            \Log::error("Error actualizar costos producto {$prodId}: " . $e->getMessage());
        }
    }

    private function construirPrefillFaltantes(OrdenProduccion $orden, int $almacenId): array
    {
        try {
            $preview = (new ProduccionService())->previsualizarOrden($orden, $almacenId);
        } catch (\Throwable $e) {
            return [];
        }

        $items = [];

        foreach (($preview['insumos'] ?? []) as $insumo) {
            $faltante = (float) ($insumo['faltante'] ?? 0);
            if ($faltante <= 0) {
                continue;
            }

            $producto = Producto::with(['unidades.medida'])->find($insumo['producto_id'] ?? 0);
            if (! $producto) {
                continue;
            }

            $unidadBase = $producto->unidades->first(function ($u) {
                return abs((float) $u->factor_conversion - 1) < 0.00001;
            }) ?? $producto->unidades->sortBy('factor_conversion')->first();

            if (! $unidadBase) {
                continue;
            }

            $factorBase = (float) $unidadBase->factor_conversion ?: 1;
            $rendimiento = (float) ($producto->prod_rendimiento ?? 1) ?: 1;
            $cantidad = ceil(($faltante / ($factorBase * $rendimiento)) * 10000 - 0.000000001) / 10000;
            if ($cantidad <= 0) {
                $cantidad = 0.0001;
            }

            $unidades = $producto->unidades->map(function ($u) {
                return [
                    'prod_unidad_id' => (int) $u->prod_unidad_id,
                    'medida_id' => (int) $u->medida_id,
                    'nombre' => optional($u->medida)->medida_nombre ?? 'UND',
                    'costo' => (float) ($u->costo ?? 0),
                    'factor' => (float) ($u->factor_conversion ?? 1),
                ];
            })->values()->all();

            $precio = (float) ($unidadBase->costo ?? 0);

            $items[] = [
                'producto_id' => (int) $producto->prod_id,
                'nombre' => $producto->prod_nombre,
                'codigo' => $producto->prod_codigo,
                'rendimiento' => $rendimiento,
                'unidad_id' => (int) $unidadBase->prod_unidad_id,
                'unidades' => $unidades,
                'cantidad' => $cantidad,
                'precio' => $precio,
                'totalPagado' => round($cantidad * $precio, 2),
                'modo' => 'unit',
                'descripcion' => $producto->prod_nombre,
            ];
        }

        return $items;
    }
}
