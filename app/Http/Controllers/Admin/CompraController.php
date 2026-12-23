<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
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
use App\Models\Producto;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use App\Models\TipoDocumento;
use App\Models\Traslado;
use App\Models\TrasladoDetalle;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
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

        $total      = (float) (clone $baseQuery)->sum('total_a_pagar');
        $count      = $baseQuery->count();
        $sunatIds   = ImportFact::whereNotNull('nro_guia')->pluck('nro_guia');
        $trasladoIds = Traslado::pluck('almacen_destino_id');

        $sunat    = 0;
        $traslado = 0;
        $manual   = 0;

        if ($count > 0) {
            $comprobantes = (clone $baseQuery)->get(['id', 'serie', 'numero', 'alm_id', 'fecha_de_emision']);
            foreach ($comprobantes as $comp) {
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

        return response()->json([
            'total'     => number_format($total, 2),
            'count'     => $count,
            'sunat'     => $sunat,
            'traslado'  => $traslado,
            'manual'    => max(0, $manual),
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

            $comprobante = new Comprobante;
            $comprobante->fill([
                'alm_id'             => $almId,
                'empresa_id'         => $almacen->empresa_id,
                'cliente_id'         => $proveedorId,
                'tipo_documento_id'  => $tipoDocId,
                'serie'              => 'GR01',
                'numero'             => $nroDoc,
                'fecha_de_emision'   => Carbon::parse($request->fecha),
                'fecha_de_vencimiento' => Carbon::parse($request->fecha)->addDays(30),
                'moneda_id'          => 1,
                'total_gravada'      => $totales['gravada'],
                'total_igv'          => $totales['igv'],
                'total_a_pagar'      => $totales['total'],
                'observaciones'      => 'Compra manual - ' . ($request->nro_comprobante ?: 'Sin comprobante'),
                'empleado_insert'    => auth()->user()->id,
                'fecha_insert'       => now(),
                'condicion_venta'    => 'CONTADO',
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

                $factorConversion  = $unidadVendida ? $unidadVendida->factor_conversion : 1;
                $cantidadUnidades  = $itemData['cantidad'] * $factorConversion;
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
                    $itemData['cantidad']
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
                    'prod_id'    => $p->prod_id,
                    'nombre'     => $p->prod_nombre,
                    'codigo'     => $p->prod_codigo,
                    'stock'      => (float) $saldo,
                    'unidades'   => $p->unidades->map(function ($u) {
                        return [
                            'prod_unidad_id' => $u->prod_unidad_id,
                            'nombre'         => $u->medida->medida_nombre ?? 'UND',
                            'costo'          => (float) ($u->costo ?? 0),
                            'factor'         => (float) ($u->factor_conversion ?? 1),
                        ];
                    })->values(),
                ];
            });

        return response()->json($productos);
    }

    public function show($id)
    {
        $comprobante = Comprobante::with(['items.producto', 'items.unidad.medida', 'entidadComercial', 'almacen.empresa'])
            ->findOrFail($id);

        return view('admin.compras.show', compact('comprobante'));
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

            if (! $this->almacenPermitido((int) $almId)) {
                return response()->json(['success' => false, 'message' => 'No tiene acceso al almacen de este comprobante.'], 403);
            }

            $request->validate([
                'proveedor_id'       => 'nullable|integer',
                'proveedor_nombre'   => 'nullable|string|max:255',
                'fecha'              => 'required|date',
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

            // 1. Revertir stock de items originales
            foreach ($comprobante->items as $oldItem) {
                $unidad = ProductoUnidad::where('prod_id', $oldItem->producto_id)
                    ->where('prod_unidad_id', $oldItem->unidad_id)
                    ->first();
                $factor = $unidad ? $unidad->factor_conversion : 1;
                $cantidadBase = $oldItem->cantidad * $factor;
                ProductoAlmacen::decrementarSaldo($oldItem->producto_id, $almId, $cantidadBase);
            }

            // 2. Eliminar items viejos
            Item::where('comprobante_id', $comprobante->id)->delete();

            // 3. Recalcular totales
            $totales = $this->calcularTotales($request->items);

            // 4. Actualizar comprobante
            $comprobante->update([
                'cliente_id'         => $proveedorId ?: $comprobante->cliente_id,
                'empresa_id'         => $comprobante->empresa_id ?: Almacene::where('alm_id', $almId)->value('empresa_id'),
                'fecha_de_emision'   => Carbon::parse($request->fecha),
                'fecha_de_vencimiento' => Carbon::parse($request->fecha)->addDays(30),
                'total_gravada'      => $totales['gravada'],
                'total_igv'          => $totales['igv'],
                'total_a_pagar'      => $totales['total'],
                'observaciones'      => 'Compra manual - ' . ($request->nro_comprobante ?: 'Sin comprobante'),
            ]);

            // 5. Crear nuevos items y aplicar stock
            $igvRate = $this->igvRate();

            foreach ($request->items as $itemData) {
                $unidadVendida = ProductoUnidad::where('prod_id', $itemData['producto_id'])
                    ->where('prod_unidad_id', $itemData['unidad_id'])
                    ->first();

                $factorConversion = $unidadVendida ? $unidadVendida->factor_conversion : 1;
                $cantidadUnidades = $itemData['cantidad'] * $factorConversion;
                $precioBase       = round($itemData['precio'] / (1 + $igvRate), 4);
                $subtotal         = round($precioBase * $itemData['cantidad'], 2);
                $igvItem          = round($subtotal * $igvRate, 2);
                $totalItem        = round($subtotal + $igvItem, 2);

                $item = new Item;
                $item->fill([
                    'comprobante_id' => $comprobante->id,
                    'producto_id'    => $itemData['producto_id'],
                    'unidad_id'      => $itemData['unidad_id'],
                    'cantidad'       => $itemData['cantidad'],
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
                $this->actualizarCostosProducto(
                    $itemData['producto_id'], $almId, $itemData['unidad_id'], $precioBase, $itemData['cantidad']
                );

                ProductoAlmacen::incrementarSaldo($itemData['producto_id'], $almId, $cantidadUnidades);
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

            // Revertir stock
            foreach ($comprobante->items as $item) {
                $unidad = ProductoUnidad::where('prod_id', $item->producto_id)
                    ->where('prod_unidad_id', $item->unidad_id)
                    ->first();
                $factor = $unidad ? $unidad->factor_conversion : 1;
                $cantidadBase = $item->cantidad * $factor;
                ProductoAlmacen::decrementarSaldo($item->producto_id, $almId, $cantidadBase);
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
    // SUNAT
    // ===================================================================

    public function sunatImportar()
    {
        $empresas = Empresa::where('activo', 1)->get();
        return view('admin.compras.sunat.importar', compact('empresas'));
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

        $sire = new SireSunatController;
        $html = $sire->getComprobanteHtml($ruc, $tipoDoc, $nroFactura, $tipoData, $empresaId);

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
                $importarCtrl = new \App\Http\Controllers\Admin\ImportarController;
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
            'codEstado'     => 'required|string',
            'codDocIde'     => 'required|string',
            'fecEmisionIni' => 'required|date_format:d/m/Y',
            'fecEmisionFin' => 'required|date_format:d/m/Y',
        ]);

        $empresa = null;
        if ($request->filled('empresa_id')) {
            $empresa = Empresa::find($request->empresa_id);
        }
        if (! $empresa || ! $empresa->sunat_client_id) {
            $empresa = Empresa::whereNotNull('sunat_client_id')
                ->where('sunat_client_id', '!=', '')
                ->orderBy('id')->first();
        }

        if (! $empresa) {
            return response()->json([
                'status' => 400,
                'message' => 'Ninguna empresa tiene credenciales SUNAT configuradas (sunat_client_id + sunat_client_secret). Configurelos en Empresa y Sedes.',
            ], 400);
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
                return response()->json([
                    'status' => $data['status'] ?? 500,
                    'message' => "Error SUNAT ({$empresa->empresa}): {$message}",
                ], $data['status'] ?? 500);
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
                'observaciones'      => 'Guía desde SUNAT - Fact. ' . $factura->nro_factura,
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

                $factorConversion = $unidadVendida ? $unidadVendida->factor_conversion : 1;
                $cantidadUnidades = $detalle->cantidad * $factorConversion;

                $item = new Item;
                $item->fill([
                    'comprobante_id' => $comprobante->id,
                    'producto_id'    => $detalle->prod_id,
                    'unidad_id'      => $detalle->prod_unidad_id,
                    'cantidad'       => $detalle->cantidad,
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
                    $detalle->cantidad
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

    private function calcularTotales(array $items): array
    {
        $total = 0;
        foreach ($items as $it) {
            $total += ($it['precio'] ?? 0) * ($it['cantidad'] ?? 0);
        }
        $igvRate = $this->igvRate();
        $gravada = round($total / (1 + $igvRate), 2);
        $igv     = round($total - $gravada, 2);
        return ['gravada' => $gravada, 'igv' => $igv, 'total' => round($total, 2)];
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

    private function actualizarCostosProducto($prodId, $almId, $prodUnidadId, $costoNuevo, $cantidadNueva)
    {
        try {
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

            $costoEnUnidadBase     = $costoNuevo / $unidadIngreso->factor_conversion;
            $cantidadEnUnidadBase  = $cantidadNueva * $unidadIngreso->factor_conversion;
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
}
