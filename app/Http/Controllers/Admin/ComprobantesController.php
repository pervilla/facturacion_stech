<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\Item;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use App\Models\SerNum;
use App\Services\SunatIntegration;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Yajra\DataTables\Datatables;
use App\Jobs\ReenviarComprobanteSunat;

class ComprobantesController extends Controller
{
    private function puedeGestionarComprobante(Comprobante $comprobante): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->almacenes()->where('almacenes.alm_id', $comprobante->alm_id)->exists();
    }

    public function index()
    {
        $user = auth()->user();
        // Si es admin, ve todos los almacenes. Si no, solo los suyos.
        if ($user->hasRole('admin')) {
            $data['almacenes'] = Almacene::where('alm_estado', 1)->get();
        } else {
            $data['almacenes'] = $user->almacenes()->where('alm_estado', 1)->get();
        }

        return view('admin.comprobante.index', $data);
    }

    public function list(Request $request)
    {
        $user = auth()->user();
        $query = Comprobante::with(['entidadComercial', 'tipoDocumento', 'almacen'])
            ->whereBetween('fecha_de_emision', [
                Carbon::createFromFormat('d/m/Y', explode(' - ', $request->drCustomRanges)[0])->startOfDay(),
                Carbon::createFromFormat('d/m/Y', explode(' - ', $request->drCustomRanges)[1])->endOfDay(),
            ])
            ->whereIn('tipo_documento_id', [1, 3, 100]);

        // Si no es admin, filtramos solo los comprobantes de sus almacenes permitidos
        if (! $user->hasRole('admin')) {
            $almacenesIds = $user->almacenes()->pluck('almacenes.alm_id')->toArray();
            $query->whereIn('alm_id', $almacenesIds);
        }

        // Filtro por número de comprobante
        if ($request->filled('busqueda')) {
            $query->where('numero', $request->busqueda);
        }

        // Filtro por tipo de venta (facturas/boletas)
        if ($request->filled('ventas') && $request->ventas != 0) {
            $query->whereIn('tipo_documento_id', [1, 3]);
        }

        // Filtro por almacén
        if ($request->filled('almacen') && $request->almacen != 0) {
            $query->where('alm_id', $request->almacen);
        }

        // Ordenar por ID descendente
        $query->orderBy('id', 'desc');

        // dd($query->toRawSql());
        return DataTables::of($query)
            ->addColumn('razon_social', function ($comp) {
                return $comp->entidadComercial->razon_social;
            })
            ->addColumn('ruc', function ($comp) {
                return $comp->entidadComercial->ruc;
            })
            ->addColumn('tipo_documento', function ($comp) {
                return $comp->tipoDocumento->tipo_documento;
            })
            ->addColumn('alm_nombre', function ($comp) {
                return $comp->almacen->alm_nombre ?? '';
            })
            ->addColumn('enviado_sunat', function ($comp) {
                return $comp->enviado_sunat ?? 0;
            })
            ->addColumn('estado_sunat', function ($comp) {
                return $comp->estado_sunat ?? 0;
            })
            ->addColumn('estado_sire', function ($comp) {
                return $comp->estado_sire ?? 0;
            })
            ->addColumn('tipo_documento_id', function ($comp) {
                return $comp->tipo_documento_id;
            })
            ->toJson();
    }

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            // Validación básica de entrada
            $request->validate([
                'comprobante_id' => 'required|integer',
                'tipo_documento_id' => 'required|integer|in:1,3,100', // 1=Factura, 3=Boleta, 100=Ticket
                'fecha_emision' => 'required|date',
                'id_cliente' => 'required|integer',
                'serie' => 'required|string',
                'condicion_venta' => 'nullable|in:CONTADO,CREDITO',
                'dias_credito' => 'nullable|integer|min:0|max:365',
                'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha_emision',
            ]);

            $condicionVenta = strtoupper(trim((string) $request->input('condicion_venta', 'CONTADO'))) === 'CREDITO' ? 'CREDITO' : 'CONTADO';
            $fechaEmision = Carbon::parse($request->fecha_emision);

            if ($condicionVenta === 'CREDITO') {
                if ($request->filled('fecha_vencimiento')) {
                    $fechaVencimiento = Carbon::parse($request->fecha_vencimiento);
                } else {
                    $diasCredito = $request->filled('dias_credito') ? (int) $request->dias_credito : 30;
                    $fechaVencimiento = $fechaEmision->copy()->addDays($diasCredito);
                }
            } else {
                $fechaVencimiento = $fechaEmision->copy();
            }

            // Cargar el comprobante con todas las relaciones necesarias
            $comprobante = Comprobante::with([
                'entidadComercial.tipoCliente',
                'items.productoUnidad.medida',
                'tipoDocumento',
                'almacen',
            ])->findOrFail($request->comprobante_id);

            if (! $this->puedeGestionarComprobante($comprobante)) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'No tiene acceso al comprobante solicitado.',
                ], 403);
            }

            // Verificar que tenga items
            if ($comprobante->items->isEmpty()) {
                throw new \RuntimeException('No hay items en el comprobante');
            }

            // Calcular totales
            $total = $comprobante->items->sum('total');
            $igvRate = Session::get('igv', 0.18); // Valor por defecto 18% si no está en sesión
            $igv = $igvRate > 0 ? round($total * ($igvRate / (1 + $igvRate)), 2) : 0;
            $subtotal = $total - $igv;
            $total_exonerada = $igvRate > 0 ? 0.00 : $total;
            $total_inafecta = $total_exonerada;
            $incluye_igv = $igvRate > 0 ? 1 : 0;

            // Obtener número de comprobante
            $nroDoc = $request->filled('reenvio')
                ? $request->numero
                : (1 + Comprobante::where('tipo_documento_id', $request->tipo_documento_id)
                    ->where('alm_id', Session::get('almacen'))
                    ->max('numero'));

            // Actualizar comprobante con empresa_id del almacen
            $comprobante->update([
                'empresa_id' => $comprobante->almacen->empresa_id,
                'serie' => $request->serie,
                'numero' => intval($nroDoc),
                'cliente_id' => intval($request->id_cliente),
                'tipo_documento_id' => intval($request->tipo_documento_id),
                'fecha_de_emision' => $fechaEmision,
                'fecha_de_vencimiento' => $fechaVencimiento,
                'total_exonerada' => $total_exonerada,
                'total_inafecta' => $total_inafecta,
                'total_gravada' => $subtotal,
                'total_igv' => $igv,
                'total_gratuita' => 0.00,
                'total_otros_cargos' => 0.00,
                'total_descuentos' => 0.00,
                'porcentaje_de_detraccion' => 0,
                'total_detraccion' => 0.00,
                'descuento_global' => 0.00,
                'total_a_pagar' => $total,
                'incluye_igv' => $incluye_igv,
                'observaciones' => Str::upper($request->observaciones ?? ''),
                'condicion_venta' => $condicionVenta,
                'tipo_pago_id' => 1,
                'numero_tarjeta' => null,
                'tipo_nota_id' => 0,
                'com_adjunto_id' => 0,
                'ace_sunat' => 0,
                'cod_sunat' => 0,
                'enviado_sunat' => 0,
                'estado_sunat' => 0,
                'enviado_cliente' => 0,
                'enviado_equipo' => 0,
                'anulado' => 0,
                'eliminado' => 0,
                'empleado_insert' => auth()->user()->id,
                'fecha_insert' => date('Y-m-d H:i:s'),
                'comprobante_anticipo' => 0,
                'comprobante_anticipo_usado' => 0,
            ]);
            $comprobante = $comprobante->fresh(['entidadComercial.tipoCliente', 'items.productoUnidad.medida', 'tipoDocumento']);
            // Enviar a SUNAT solo para facturas y boletas - AHORA EN SEGUNDO PLANO
            $result = ['success' => true, 'message' => 'Ticket generado'];
            $empresa = Empresa::find($comprobante->empresa_id);
            if (! $empresa) {
                throw new \RuntimeException('No se encontró la empresa del comprobante');
            }
            if (in_array($request->tipo_documento_id, [1, 3])) {
                // Verificar entidad comercial antes de encolar
                if (! $comprobante->entidadComercial) {
                    throw new \RuntimeException('El comprobante no tiene una entidad comercial asociada');
                }

                if ($comprobante->items->isEmpty()) {
                    throw new \RuntimeException('El comprobante no tiene items');
                }

                // Marcar como pendiente de envío
                $comprobante->update([
                    'enviado_sunat' => 0,
                    'estado_sunat' => 0,
                ]);

                // Encolar para envío en segundo plano
                \App\Jobs\ReenviarComprobanteSunat::dispatch($comprobante->id, $empresa->id)
                    ->delay(now()->addSeconds(5)); // Envío inmediato con pequeño delay

                Log::info('Comprobante encolado para envío a SUNAT', [
                    'comprobante_id' => $comprobante->id,
                    'serie' => $comprobante->serie,
                    'numero' => $comprobante->numero,
                ]);

                $result = [
                    'success' => true,
                    'message' => 'Comprobante creado. Envío a SUNAT en proceso...',
                    'pending_sunat' => true,
                ];
            }

            // Actualizar stock
            $this->actualizarStock($comprobante->items, Session::get('almacen'), 'venta');

            // Preparar datos para respuesta
            $datos = $this->prepararDatosRespuesta($comprobante, $comprobante->items, $empresa ?? null, $result['hash'] ?? '');

            DB::commit();
            Session::forget('comprobante_id');

            // Las ventas se consultan directamente en Finanzas (sin copiar movimientos).
            return response()->json(['result' => $result, 'datos' => $datos]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la venta: '.$e->getMessage(),
            ], 500);
        }
    }

    // Métodos auxiliares para store
    private function actualizarStock($items, $almacenId, $tipoOperacion)
    {
        foreach ($items as $item) {
            $unidadVendida = ProductoUnidad::where('prod_id', $item->producto_id)
                ->where('medida_id', $item->unidad_id)
                ->first();

            $factorConversion = $unidadVendida ? $unidadVendida->factor_conversion : 1;
            $cantidadBase = $item->cantidad * $factorConversion;

            // Obtener saldo actual
            $saldoActual = DB::table('producto_almacen')
                ->where('prod_id', $item->producto_id)
                ->where('alm_id', $almacenId)
                ->value('saldo') ?? 0;

            // Calcular nuevo saldo
            $nuevoSaldo = $tipoOperacion === 'venta'
                ? $saldoActual - $cantidadBase
                : $saldoActual + $cantidadBase;

            // Actualizar usando el método seguro
            ProductoAlmacen::actualizarSaldo($item->producto_id, $almacenId, $nuevoSaldo);
        }
    }

    private function prepararDatosRespuesta($comprobante, $items, $empresa, $hash)
    {
        $local = Almacene::find($comprobante->alm_id);

        return [
            'local' => [
                'direccion' => $local->alm_direccion ?? '',
                'telefono' => $local->alm_telefono ?? '',
            ],
            'empresa' => $empresa ? [
                'empresa' => $empresa->empresa,
                'ruc' => $empresa->ruc,
                'domicilio_fiscal' => $empresa->domicilio_fiscal,
                'telefono_movil' => $empresa->telefono_movil,
                'departamento' => $empresa->departamento,
                'provincia' => $empresa->provincia,
                'distrito' => $empresa->distrito,
            ] : [],
            'comprobante' => [
                'tipo' => $comprobante->tipo_documento_id,
                'serie' => $comprobante->serie,
                'numero' => $comprobante->numero,
                'fecha_de_emision' => Carbon::parse($comprobante->fecha_de_emision)->timestamp,
                'total_gravada' => $comprobante->total_gravada,
                'total_igv' => $comprobante->total_igv,
                'total_a_pagar' => $comprobante->total_a_pagar,
                'empleado_insert' => auth()->user()->name,
                'observaciones' => $comprobante->observaciones,
                'condicion_venta' => $comprobante->condicion_venta,
                'hash' => $hash,
            ],
            'cliente' => $comprobante->cliente ? [
                'ruc' => $comprobante->cliente->ruc,
                'razon_social' => $comprobante->cliente->razon_social,
                'domicilio1' => $comprobante->cliente->domicilio1,
                'tipo' => optional($comprobante->cliente->tipoCliente)->codigo ?? '6',
            ] : [],
            'detalle' => $items->map(function ($item) {
                $unidadVendida = ProductoUnidad::where('prod_id', $item->producto_id)
                    ->where('medida_id', $item->unidad_id)
                    ->first();

                $factorConversion = $unidadVendida ? $unidadVendida->factor_conversion : 1;

                return [
                    'prod_id' => $item->producto_id,
                    'prod_ds' => $item->descripcion,
                    'prod_ct' => $item->cantidad,
                    'prod_im' => $item->importe,
                    'prod_to' => $item->total,
                    'factor_conversion' => $factorConversion,
                    'cantidad_base' => $item->cantidad * $factorConversion,
                ];
            })->toArray(),
        ];
    }

    public function store_io(Request $request)
    {
        DB::beginTransaction();
        try {
            // Validación de entrada
            $request->validate([
                'comprobante_id' => 'required|integer',
                'tipo_documento_id' => 'required|integer|in:101,102,103,104', // 101=Salida, 102=Entrada
                'fecha_emision' => 'required|date',
                'id_cliente' => 'required|integer',
                'elemento_adicional_id' => 'required|integer|exists:almacenes,alm_id', // Almacén destino/origen
            ]);

            $comprobanteExistente = Comprobante::find($request->comprobante_id);
            if ($comprobanteExistente && ! $this->puedeGestionarComprobante($comprobanteExistente)) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'No tiene acceso al comprobante solicitado.',
                ], 403);
            }

            // Generar serie automáticamente para guías
            $serie = $request->tipo_documento_id == 104 ? 'GI01' : 'GS01';

            // Calcular totales
            $items = Item::where('comprobante_id', $request->comprobante_id)->get();
            if ($items->isEmpty()) {
                throw new \Exception('No hay items en la guía');
            }

            $total = $items->sum('total');
            $igvRate = Session::get('igv', 0.18);
            $igv = $igvRate > 0 ? round(($total - ($total / (1 + $igvRate))), 2) : 0;
            $subtotal = $total - $igv;
            $total_exonerada = $igvRate > 0 ? 0.00 : $total;
            $total_inafecta = $total_exonerada;
            $incluye_igv = $igvRate > 0 ? 1 : 0;

            // Obtener número de documento
            $nroDoc = 1 + Comprobante::where('tipo_documento_id', $request->tipo_documento_id)
                ->where('alm_id', session('almacen'))
                ->max('numero');

            // Crear/Actualizar comprobante
            $comprobanteData = [
                'id' => $request->comprobante_id,
                'serie' => $serie,
                'numero' => intval($nroDoc),
                'cliente_id' => intval($request->id_cliente),
                'tipo_documento_id' => intval($request->tipo_documento_id),
                'fecha_de_emision' => Carbon::parse($request->fecha_emision)->timestamp,
                'fecha_de_vencimiento' => Carbon::parse($request->fecha_emision)->timestamp,
                'elemento_adicional_id' => intval($request->elemento_adicional_id),
                'total_exonerada' => $total_exonerada,
                'total_inafecta' => $total_inafecta,
                'total_gravada' => $subtotal,
                'total_igv' => $igv,
                'total_a_pagar' => $total,
                'empresa_id' => optional(Almacene::find(session('almacen')))->empresa_id,
                'incluye_igv' => $incluye_igv,
                'observaciones' => Str::upper($request->observaciones ?? ''),
                'condicion_venta' => 'CONTADO',
                'tipo_pago_id' => 1,
                'numero_tarjeta' => null,
                'tipo_nota_id' => 0,
                'com_adjunto_id' => 0,
                'ace_sunat' => 0,
                'cod_sunat' => 0,
                'enviado_sunat' => 0,
                'estado_sunat' => 0,
                'enviado_cliente' => 0,
                'enviado_equipo' => 0,
                'anulado' => 0,
                'eliminado' => 0,
                'empleado_insert' => auth()->user()->id,
                'fecha_insert' => date('Y-m-d H:i:s'),
                'comprobante_anticipo' => 0,
                'comprobante_anticipo_usado' => 0,
            ];

            $comprobante = Comprobante::updateOrCreate(
                ['id' => $request->comprobante_id],
                $comprobanteData
            );

            // Actualizar stock en almacén origen/destino
            $almacenOrigen = session('almacen');
            $almacenDestino = $request->elemento_adicional_id;

            // Si es salida (101), restar del almacén origen
            if ($request->tipo_documento_id == 101) {
                $this->actualizarStock($items, $almacenOrigen, 'venta');

                // Si el destino es diferente al origen, crear comprobante en destino
                if ($almacenDestino != $almacenOrigen) {
                    $this->crearComprobanteDestino($comprobante, $items, $almacenDestino);
                    $this->actualizarStock($items, $almacenDestino, 'entrada');
                }
            }
            // Si es entrada (102), sumar al almacén origen
            else {
                $this->actualizarStock($items, $almacenOrigen, 'entrada');
            }

            // Preparar datos para respuesta
            $datos = $this->prepararDatosRespuestaGuia($comprobante, $items);

            DB::commit();
            Session::forget('comprobante_id');
            $result = ['success' => true, 'message' => 'Guía procesada correctamente'];

            return response()->json(['result' => $result, 'datos' => $datos]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la guía: '.$e->getMessage(),
            ], 500);
        }
    }

    // Métodos auxiliares para store_io
    private function crearComprobanteDestino($comprobanteOriginal, $items, $almacenDestinoId)
    {
        $serie = SerNum::where('almacen_id', $almacenDestinoId)
            ->where('tipo_documento_id', 101)
            ->value('serie');

        $numero = Comprobante::where('tipo_documento_id', 101)
            ->where('alm_id', $almacenDestinoId)
            ->max('numero') + 1;

        $nuevoComprobante = $comprobanteOriginal->replicate();
        $nuevoComprobante->alm_id = $almacenDestinoId;
        $nuevoComprobante->serie = $serie;
        $nuevoComprobante->numero = $numero;
        $nuevoComprobante->save();

        // Copiar items al nuevo comprobante
        foreach ($items as $item) {
            $nuevoItem = $item->replicate();
            $nuevoItem->comprobante_id = $nuevoComprobante->id;
            $nuevoItem->save();
        }

        return $nuevoComprobante;
    }

    private function prepararDatosRespuestaGuia($comprobante, $items)
    {
        $local = Almacene::find(session('almacen'));
        $almacenDestino = Almacene::find($comprobante->elemento_adicional_id);

        $datos = [
            'comprobante' => [
                'tipo' => $comprobante->tipo_documento_id,
                'serie' => $comprobante->serie,
                'numero' => $comprobante->numero,
                'fecha_de_emision' => $comprobante->fecha_de_emision,
                'total_gravada' => $comprobante->total_gravada,
                'total_igv' => $comprobante->total_igv,
                'total_a_pagar' => $comprobante->total_a_pagar,
                'empleado_insert' => auth()->user()->name,
                'observaciones' => $comprobante->observaciones,
                'condicion_venta' => $comprobante->condicion_venta,
                'almacen_destino' => $almacenDestino ? $almacenDestino->alm_nombre : '',
                'hash' => '',
            ],
            'local' => [
                'direccion' => $local->alm_direccion ?? '',
                'telefono' => $local->alm_telefono ?? '',
            ],
            'detalle' => $items->map(function ($item) {
                $unidadVendida = ProductoUnidad::where('prod_id', $item->producto_id)
                    ->where('medida_id', $item->unidad_id)
                    ->first();

                $factorConversion = $unidadVendida ? $unidadVendida->factor_conversion : 1;

                return [
                    'prod_id' => $item->producto_id,
                    'prod_ds' => $item->descripcion,
                    'prod_ct' => $item->cantidad,
                    'prod_im' => $item->importe,
                    'prod_to' => $item->total,
                    'factor_conversion' => $factorConversion,
                    'cantidad_base' => $item->cantidad * $factorConversion,
                ];
            })->toArray(),
        ];

        return $datos;
    }

    public function ventas_chartjs(Request $request)
    {
        // 1. Validación de entrada con valor por defecto
        $validated = $request->validate([
            'fecha' => 'nullable|date_format:m-Y', // Acepta null o formato m-Y
        ]);

        // 2. Determinar año y mes (usar fecha actual si no se proporciona)
        $date = empty($validated['fecha']) ? now() : Carbon::createFromFormat('m-Y', $validated['fecha']);

        // 3. Obtener datos (resto del método igual)
        $year = $date->year;
        $month = $date->month;
        $daysInMonth = $date->daysInMonth;

        $user = auth()->user();
        $comprobantes = Comprobante::query()
            ->with('tipoDocumento');

        // Si no es admin, filtramos las estadísticas por sus almacenes permitidos
        if (! $user->hasRole('admin')) {
            $almacenesIds = $user->almacenes()->pluck('almacenes.alm_id')->toArray();
            $comprobantes->whereIn('alm_id', $almacenesIds);
        }

        $comprobantes->whereIn('tipo_documento_id', [1, 3, 100])
            ->whereYear('fecha_de_emision', $year)
            ->whereMonth('fecha_de_emision', $month)
            ->selectRaw('
            tipo_documentos.abr,
            DAY(fecha_de_emision) as day,
            SUM(total_a_pagar) as quantity
        ')
            ->join('tipo_documentos', 'comprobantes.tipo_documento_id', '=', 'tipo_documentos.id')
            ->groupBy('abr', 'day')
            ->orderBy('abr')
            ->orderBy('day')
            ->get();

        $data = [
            'labels' => range(1, $daysInMonth),
            'data' => [
                'B' => array_fill(0, $daysInMonth, 0),
                'F' => array_fill(0, $daysInMonth, 0),
                'T' => array_fill(0, $daysInMonth, 0),
            ],
            'total' => [
                'B' => 0,
                'F' => 0,
                'T' => 0,
            ],
        ];

        $comprobantes->each(function ($comprobante) use (&$data) {
            $dayIndex = $comprobante->day - 1;
            $data['data'][$comprobante->abr][$dayIndex] += $comprobante->quantity;
            $data['total'][$comprobante->abr] += $comprobante->quantity;
        });

        return response()->json($data);
    }

    public function resendXml(Request $request)
    {
        $comprobante = Comprobante::findOrFail($request->comprobante_id);
        if (! $this->puedeGestionarComprobante($comprobante)) {
            abort(403, 'No tiene acceso al comprobante solicitado.');
        }
        $empresa = Empresa::find($comprobante->empresa_id) ?? Empresa::first();
        $sunatIntegration = new SunatIntegration($empresa);
        $resendResult = $sunatIntegration->resendXml($comprobante);

        return $resendResult;
    }

    public function checkStatus(Request $request)
    {
        $comprobante = Comprobante::findOrFail($request->comprobante_id);
        if (! $this->puedeGestionarComprobante($comprobante)) {
            abort(403, 'No tiene acceso al comprobante solicitado.');
        }
        $empresa = Empresa::find($comprobante->empresa_id) ?? Empresa::first();
        $sunatIntegration = new SunatIntegration($empresa);

        return response()->json($sunatIntegration->checkStatus($comprobante));
    }

    public function anularComprobante(Request $request)
    {
        $comprobante = Comprobante::findOrFail($request->comprobante_id);
        if (! $this->puedeGestionarComprobante($comprobante)) {
            abort(403, 'No tiene acceso al comprobante solicitado.');
        }
        $empresa = Empresa::find($comprobante->empresa_id) ?? Empresa::first();
        $sunatIntegration = new SunatIntegration($empresa);

        $cliente = $comprobante->cliente;  // Relación con el cliente.
        $tipoCliente = $cliente->tipoCliente;  // Relación con el tipo de cliente.
        $nroDocRes = 1 + Comprobante::where('tipo_documento_id', $comprobante->tipo_documento_id)
            ->max('com_adjunto_id');
        // Ahora simplemente usas el método de anulación
        $comprobanteData = [
            'serie' => $comprobante->serie,
            'numero' => str_pad($comprobante->numero, 8, '0', STR_PAD_LEFT),
            'cliente_tipo' => $tipoCliente->codigo, // Tipo de documento del cliente (DNI)
            'cliente_nro' => trim($cliente->ruc),
            'total' => $comprobante->total_a_pagar,
            'gravadas' => $comprobante->total_gravada,
            'inafectas' => $comprobante->total_gravada,
            'exoneradas' => $comprobante->total_gravada,
            'igv' => $comprobante->total_igv,
            'fecha_emision' => $comprobante->fecha_de_emision,
            'motivo' => 'Error en cálculos', // Solo para facturas
            'nroDocRes' => $nroDocRes, // Max numero
        ];

        $tipoComprobante = $comprobante->tipo_documento_id == 1 ? 'factura' : 'boleta';
        $resultado = $sunatIntegration->procesarAnulacion($tipoComprobante, $comprobanteData, $comprobante);

        return response()->json($resultado);
    }

    /**
     * Determinar si un error es temporal y puede ser reintentado
     */
    private function isTemporaryError(string $errorMessage): bool
    {
        $temporaryErrors = [
            'timeout',
            'connection',
            'network',
            'unavailable',
            'service temporarily unavailable',
            'server error',
            'internal server error',
            'bad gateway',
            'service unavailable',
            'gateway timeout',
            'temporarily unavailable',
            'connection refused',
            'connection timed out',
            'no route to host',
            'network unreachable',
            'could not connect',
            'failed to connect',
            'connection reset',
            'read timeout',
            'write timeout',
        ];

        $errorLower = strtolower($errorMessage);

        foreach ($temporaryErrors as $temporaryError) {
            if (strpos($errorLower, $temporaryError) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Procesar comprobantes pendientes de envío a SUNAT vía AJAX
     */
    public function procesarPendientes(Request $request)
    {
        try {
            $limite = 20; // Límite de comprobantes a procesar por vez

            // Buscar comprobantes pendientes (excluir anulados: estado_sunat = 2)
            $comprobantes = Comprobante::whereIn('tipo_documento_id', [1, 3])
                ->where('eliminado', 0)
                ->where('anulado', 0)
                ->where('fecha_de_emision', '>=', now()->subDays(7))
                ->where(function ($query) {
                    $query->where('enviado_sunat', '!=', 1)
                        ->orWhere(function ($q) {
                            $q->where('estado_sunat', '!=', 1)
                                ->where('estado_sunat', '!=', 2); // Excluir anulados
                        })
                        ->orWhereNull('enviado_sunat')
                        ->orWhereNull('estado_sunat');
                })
                ->where('estado_sunat', '!=', 2) // Asegurar que no estén anulados
                ->with(['entidadComercial', 'items'])
                ->limit($limite)
                ->get();

            if ($comprobantes->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No hay comprobantes pendientes de envío',
                ]);
            }

            $procesados = 0;
            $errores = 0;

            foreach ($comprobantes as $comprobante) {
                try {
                    // Validaciones básicas
                    if (! $comprobante->entidadComercial || $comprobante->items->isEmpty() || ! $comprobante->empresa_id) {
                        $errores++;

                        continue;
                    }

                    // Encolar el job para reenvío
                    \App\Jobs\ReenviarComprobanteSunat::dispatch($comprobante->id, $comprobante->empresa_id)
                        ->delay(now()->addSeconds(rand(1, 30)));

                    $procesados++;

                    Log::info('Comprobante encolado manualmente para reenvío', [
                        'comprobante_id' => $comprobante->id,
                        'serie' => $comprobante->serie,
                        'numero' => $comprobante->numero,
                    ]);

                } catch (\Exception $e) {
                    $errores++;
                    Log::error('Error al encolar comprobante manualmente', [
                        'comprobante_id' => $comprobante->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $mensaje = "Se encolaron {$procesados} comprobantes para reenvío.";
            if ($errores > 0) {
                $mensaje .= " {$errores} comprobantes tuvieron errores.";
            }

            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'procesados' => $procesados,
                'errores' => $errores,
            ]);

        } catch (\Exception $e) {
            Log::error('Error al procesar comprobantes pendientes manualmente', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error interno al procesar comprobantes pendientes',
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de jobs y comprobantes
     */
    public function estadisticasJobs(Request $request)
    {
        try {
            // Contar comprobantes por estado
            $pendientes = Comprobante::whereIn('tipo_documento_id', [1, 3])
                ->where('eliminado', 0)
                ->where('anulado', 0)
                ->where('fecha_de_emision', '>=', now()->subDays(1))
                ->where('enviado_sunat', 0)
                ->count();

            $procesando = DB::table('jobs')
                ->where('queue', 'sunat')
                ->count();

            $fallidos = DB::table('failed_jobs')
                ->where('queue', 'sunat')
                ->where('failed_at', '>=', now()->subDays(1))
                ->count();

            $exitosos = Comprobante::whereIn('tipo_documento_id', [1, 3])
                ->where('eliminado', 0)
                ->where('anulado', 0)
                ->where('fecha_de_emision', '>=', now()->subDays(1))
                ->where('enviado_sunat', 1)
                ->where('estado_sunat', 1)
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'pendientes' => $pendientes,
                    'procesando' => $procesando,
                    'fallidos' => $fallidos,
                    'exitosos' => $exitosos,
                    'total' => $pendientes + $procesando + $fallidos + $exitosos,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener estadísticas de jobs', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas',
            ], 500);
        }
    }

    /**
     * Monitor de comprobantes fallidos
     */
    public function monitor(Request $request)
    {
        $dias = $request->input('dias', 7);
        
        $fallidos = Comprobante::query()
            ->whereIn('tipo_documento_id', [1, 3]) // Facturas y Boletas
            ->where('eliminado', 0)
            ->where('anulado', 0)
            ->where('fecha_de_emision', '>=', Carbon::now()->subDays($dias))
            ->where(function ($query) {
                // Comprobantes con error o que no tienen estado exitoso
                $query->where('estado_sunat', '!=', 1)
                      ->orWhereNull('estado_sunat');
            })
            // Excluir los que aún no se han enviado (enviado_sunat=0) si tienen menos de 10 minutos
            // para no mostrar los que están en proceso normal, pero mostrar los atascados
            ->where(function($q) {
                $q->where('enviado_sunat', 1) // Ya se intentó enviar y falló/rechazó
                  ->orWhere('fecha_insert', '<=', Carbon::now()->subMinutes(10)); // O está pendiente por mucho tiempo
            })
            ->with(['entidadComercial', 'tipoDocumento'])
            ->orderBy('fecha_insert', 'desc')
            ->paginate(50);
            
        return view('admin.comprobantes.monitor', compact('fallidos', 'dias'));
    }

    /**
     * Reintentar envío de comprobante fallido
     */
    public function retryFailed(Request $request)
    {
        try {
            $comprobanteId = $request->input('id');
            
            if (!$comprobanteId) {
                return response()->json(['success' => false, 'message' => 'ID de comprobante requerido']);
            }
            
            $comprobante = Comprobante::find($comprobanteId);
            
            if (!$comprobante) {
                return response()->json(['success' => false, 'message' => 'Comprobante no encontrado']);
            }
            
            // Verificar si ya fue aceptado
            if ($comprobante->estado_sunat == 1) {
                return response()->json(['success' => false, 'message' => 'El comprobante ya fue aceptado por SUNAT']);
            }

            // Encolar job
            ReenviarComprobanteSunat::dispatch($comprobante->id, $comprobante->empresa_id);
            
            return response()->json([
                'success' => true, 
                'message' => 'Comprobante encolado para reenvío. El proceso se ejecutará en segundo plano.'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error al reintentar comprobante desde monitor', [
                'error' => $e->getMessage(), 
                'request' => $request->all()
            ]);
            
            return response()->json([
                'success' => false, 
                'message' => 'Error al procesar solicitud: ' . $e->getMessage()
            ]);
        }
    }

    public function generarResumenDiario(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date_format:Y-m-d',
        ]);

        try {
            $fecha = $request->input('fecha');
            
            // Instanciar el servicio SUNAT con la empresa requerida
            $empresa = $request->filled('empresa_id')
                ? Empresa::find($request->input('empresa_id'))
                : Empresa::first();
            if (!$empresa) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró configuración de empresa.'
                ]);
            }

            $sunat = new SunatIntegration($empresa); 
            $resultado = $sunat->sendDailySummary($fecha);

            if ($resultado['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $resultado['message'],
                    'ticket' => $resultado['ticket'] ?? null
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $resultado['message']
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Error en generarResumenDiario Controller: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error interno: ' . $e->getMessage()
            ], 500);
        }
    }
}
