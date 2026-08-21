<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Libraries\SimpleHtmlDom;
use App\Models\Categorium;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\ImportArt;
use App\Models\ImportFact;
use App\Models\ImportFactDet;
use App\Models\Item;
use App\Models\Medida;
use App\Models\ProductoUnidad;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;
use Yajra\DataTables\Datatables;

class ImportarController extends Controller
{
    // En el método index del controlador
    public function index(): View|RedirectResponse
    {
        if (! Session::has('almacen')) {
            Session::put('redireccion', 'importar');

            return redirect()->route('admin.caja.ingreso.index')
                ->withSuccess('Se asignaron los permisos correctamente');
        }

        $empresa = Cache::remember('empresa_data', 3600, function () {
            return Empresa::first();
        });

        $categorias = Cache::remember('categorias_list', 3600, function () {
            return Categorium::select(['cat_id', 'cat_nombre'])->get();
        });

        $medidas = Cache::remember('medidas_list', 3600, function () {
            return Medida::select(['medida_id', 'medida_nombre', 'medida_codigo_unidad'])->active()->get();
        });

        return view('admin.importar.index', compact('empresa', 'categorias', 'medidas'));
    }

    public function list(Request $request)
    {
        $startDate = Carbon::createFromFormat('d/m/Y', $request->startDate)->format('Y-m-d');
        $endDate = Carbon::createFromFormat('d/m/Y', $request->endDate)->format('Y-m-d');

        // Log::info('Fechas:', ['startDate' => $startDate, 'endDate' => $endDate]);
        // Log::info('RUC:', ['ruc' => $request->ruc]);

        $lista = ImportFact::whereBetween('fecha', [$startDate, $endDate])
            ->when($request->has('ruc') && ! is_null($request->ruc), function ($query) use ($request) {
                return $query->where('ruc', $request->ruc);
            })
            ->withCount('detalles')
            ->get()
            ->map(function ($item) {
                $item->tiene_detalles = $item->detalles_count > 0;

                return $item;
            });

        // Log::info('Resultados:', ['lista' => $lista]);

        return DataTables::of($lista)->toJson();
    }

    public function listaComprasSunat(Request $request): JsonResponse
    {
        $request->validate([
            'codEstado' => 'required|string',
            'codDocIde' => 'required|string',
            'fecEmisionIni' => 'required|date_format:d/m/Y',
            'fecEmisionFin' => 'required|date_format:d/m/Y',
        ]);

        $codEstado = $request->input('codEstado');
        $codDocIde = $request->input('codDocIde');
        $fecEmisionIni = Carbon::createFromFormat('d/m/Y', $request->fecEmisionIni)->format('Y-m-d');
        $fecEmisionFin = Carbon::createFromFormat('d/m/Y', $request->fecEmisionFin)->format('Y-m-d');
        // Crear instancia del controlador SIRE SUNAT
        $sireSunatController = new SireSunatController;

        // Llamar al método para obtener comprobantes
        return $sireSunatController->getComprobantesPorFechaSire(
            $codEstado,
            $codDocIde,
            $fecEmisionIni,
            $fecEmisionFin
        );
    }

    public function importaDetalleComprobante(Request $request): JsonResponse
    {
        $request->validate([
            'ruc' => 'required|integer',
            'nro' => 'required|string',
            'cod' => 'required|string',
        ]);

        $ruc = $request->input('ruc');
        $nro = $request->input('nro');
        $cod = $request->input('cod');
        $rpta = 2;
        $doc = explode('-', $nro);
        $serie = $doc[0];
        $numero = $doc[1];

        // PASO 1: Intentar primero con SUNAT
        $sireSunatController = new SireSunatController;
        $resultado = $sireSunatController->getDetalleComprobante(
            $ruc,
            $cod,
            $serie,
            $numero,
            $rpta
        );

        // Verificar si SUNAT respondió exitosamente
        // Si $resultado es un JsonResponse, extraer el status code y el contenido
        if ($resultado instanceof \Illuminate\Http\JsonResponse) {
            $statusCode = $resultado->getStatusCode();
            $resultadoArray = json_decode($resultado->getContent(), true);

            if ($statusCode == 200 && isset($resultadoArray['status']) && $resultadoArray['status'] == 200) {
                return response()->json($resultadoArray, 200);
            }
        }

        // PASO 2: Si SUNAT falló, intentar con Factiliza (respaldo)
        \Log::warning("SUNAT falló para comprobante {$nro}. Intentando con Factiliza (respaldo)...");

        try {
            $factilizaService = new \App\Services\FactilizaBackupService;
            $resultadoFactiliza = $factilizaService->getDetalleComprobante($ruc, $cod, $serie, $numero);

            if (isset($resultadoFactiliza['status']) && $resultadoFactiliza['status'] == 200) {
                \Log::info("Comprobante {$nro} importado exitosamente desde Factiliza (respaldo)");

                return response()->json($resultadoFactiliza, 200);
            }

            // Si Factiliza también falló, devolver el error
            \Log::error("Factiliza también falló para comprobante {$nro}");

            return response()->json([
                'status' => 500,
                'message' => 'No se pudo importar el comprobante. SUNAT y Factiliza fallaron. Error: '.($resultadoFactiliza['message'] ?? 'Error desconocido'),
            ], 500);

        } catch (\Exception $e) {
            \Log::error("Error al intentar con Factiliza para {$nro}: ".$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'No se pudo importar el comprobante. SUNAT falló y hubo un error al intentar con Factiliza: '.$e->getMessage(),
            ], 500);
        }
    }

    public function listarDetalleDocumentosbkp(Request $request)
    {
        $request->validate([
            'id' => 'required|int',
        ]);

        $id = $request->input('id');
        $factura = ImportFact::with('detalles')->findOrFail($id);

        $lista = $factura->detalles()->with([
            'producto.unidades.medida',
            'productoUnidad.medida',
            'importArt',
        ])
            ->get()
            ->map(function ($detalle) {
                $detalle->setAttribute('factor_import_art', $detalle->importArt ? $detalle->importArt->factor : 1);
                $detalle->setAttribute('unidad_proveedor', $detalle->productoUnidad->medida->medida_codigo_unidad ?? '');

                return $detalle;
            });

        return DataTables::of($lista)
            ->addColumn('producto_nombre', function ($detalle) {
                return $detalle->producto ? $detalle->producto->prod_nombre : 'Sin producto';
            })
            ->addColumn('producto_costo', function ($detalle) {
                return $detalle->productoUnidad ? number_format($detalle->productoUnidad->costo, 2) : '0.00';
            })
            ->toJson();
    }

    public function listarDetalleDocumentos(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:import_fact,id',
        ]);

        try {
            $detalles = ImportFactDet::with([
                'producto:prod_id,prod_nombre,prod_codigo',
                'producto.unidades.medida:medida_id,medida_codigo_unidad,medida_nombre', // Añadir icono
                'productoUnidad.medida:medida_id,medida_codigo_unidad,medida_nombre',
                'importArt',
            ])
                ->where('idfact', $request->id)
                ->get()
                ->map(function ($detalle) {
                    // Manejo seguro de relaciones nulas
                    $unidadProveedor = optional(optional($detalle->productoUnidad)->medida)->medida_codigo_unidad ?? '';
                    $productoNombre = optional($detalle->producto)->prod_nombre ?? 'Sin producto';
                    $productoCosto = optional($detalle->productoUnidad)->costo ?? 0;
                    $factorConversion = optional($detalle->importArt)->factor ?? 1;

                    return [
                        'id' => $detalle->id,
                        'cod_prod' => $detalle->cod_prod,
                        'des_prod' => $detalle->des_prod,
                        'producto_nombre' => $productoNombre,
                        'prod_id' => $detalle->prod_id,
                        'unidad_proveedor' => $unidadProveedor,
                        'cantidad' => $detalle->cantidad,
                        'precio' => $detalle->precio,
                        'total_sist' => $detalle->total_sist,
                        'producto_costo' => $productoCosto,
                        'factor_import_art' => $factorConversion,
                        'producto_unidad' => $detalle->productoUnidad,
                        'producto' => $detalle->producto ? [
                            'prod_id' => $detalle->producto->prod_id,
                            'prod_nombre' => $detalle->producto->prod_nombre,
                            'unidades' => $detalle->producto->unidades->map(function ($unidad) {
                                return [
                                    'prod_unidad_id' => $unidad->prod_unidad_id,
                                    'medida_id' => $unidad->medida_id,
                                    'factor_conversion' => $unidad->factor_conversion,
                                    'medida' => [
                                        'medida_id' => $unidad->medida->medida_id,
                                        'medida_codigo_unidad' => $unidad->medida->medida_codigo_unidad,
                                        'medida_nombre' => $unidad->medida->medida_nombre,
                                        'icono' => $unidad->medida->icono,
                                    ],
                                ];
                            }),
                        ] : null,
                    ];
                });

            return response()->json(['data' => $detalles]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al cargar detalles: '.$e->getMessage(),
            ], 500);
        }
    }

    public function crear_guia_ingreso(Request $request)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'idfact' => 'required|integer',
                'alm_id' => 'required|integer',
                'empleado_insert' => 'required|integer',
            ]);

            // Obtener factura y detalles
            $factura = ImportFact::findOrFail($request->idfact);
            $detalles = ImportFactDet::where('idfact', $request->idfact)->get();

            if ($detalles->isEmpty()) {
                throw new \Exception('La factura no tiene detalles');
            }
            $nroDoc = 1 + Comprobante::where('tipo_documento_id', $request->tipo_documento_id)
                ->where('alm_id', $request->alm_id) // Obtener almacen de la sesión.
                ->max('numero');
            // Crear comprobante
            $comprobante = new Comprobante;
            $comprobante->fill([
                'alm_id' => $request->alm_id,
                'cliente_id' => $factura->prov_id,
                'tipo_documento_id' => $request->tipo_documento_id,
                'serie' => 'GR01',
                'numero' => $nroDoc,
                'fecha_de_emision' => now(),
                'moneda_id' => 1,
                'total_gravada' => $factura->total_gravada ?? 0,
                'total_igv' => $factura->total_igv ?? 0,
                'total_a_pagar' => $factura->total ?? 0,
                'observaciones' => 'Guía generada automáticamente desde importación Fact. '.$factura->nro_factura,
                'empleado_insert' => $request->empleado_insert,
                'fecha_insert' => now(),
                'condicion_venta' => 'CONTADO',
                'incluye_igv' => 1,
                'comprobante_anticipo' => 0,
                'comprobante_anticipo_usado' => 0,
            ]);
            $comprobante->save();

            // Procesar detalles
            foreach ($detalles as $detalle) {
                $unidadVendida = ProductoUnidad::where('prod_id', $detalle->prod_id)
                    ->where('medida_id', $detalle->prod_unidad_id)
                    ->first();

                $factorConversion = $unidadVendida ? $unidadVendida->factor_conversion : 1;
                $cantidad_unidades = $detalle->cantidad * $factorConversion;

                // Crear item en el comprobante
                $item = new Item;
                $item->fill([
                    'comprobante_id' => $comprobante->id,
                    'producto_id' => $detalle->prod_id,
                    'unidad_id' => $detalle->prod_unidad_id,
                    'cantidad' => $detalle->cantidad,
                    'precio_base' => $detalle->precio,
                    'importe' => $detalle->precio,
                    'costo' => $detalle->precio,
                    'subtotal' => $detalle->total,
                    'igv' => $detalle->igv,
                    'total' => $detalle->total + $detalle->igv,
                    'descripcion' => $detalle->des_prod,
                    'descuento' => 0.00,
                ]);
                $item->save();
                DB::table('producto_almacen')->updateOrInsert(
                    [
                        'prod_id' => $detalle->prod_id,
                        'alm_id' => $request->alm_id,
                    ],
                    [
                        'saldo' => DB::raw("COALESCE(saldo, 0) + $cantidad_unidades"),
                        'creation_time' => now(),
                        'modification_time' => now(),
                    ]
                );

                // Actualizar costos de todas las unidades con promedio ponderado
                $this->actualizarCostosProducto(
                    $detalle->prod_id,
                    $request->alm_id,
                    $detalle->prod_unidad_id,
                    $detalle->precio,
                    $detalle->cantidad
                );
            }
            $factura->nro_guia = 'GR01-'.$nroDoc;
            $factura->estado = 2;  // Estado 2 = Ingresada con guía
            $factura->save();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Guía de ingreso creada correctamente',
                'comprobante_id' => $comprobante->id,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al crear guía: '.$e->getMessage(),
            ], 500);
        }
    }

    public function promediar_costos(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer',
            'idfact' => 'required|integer',
        ]);

        DB::beginTransaction();
        try {
            $detalles = ImportFactDet::where('idfact', $request->idfact)
                ->whereIn('id', $request->ids)
                ->get();

            if ($detalles->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron registros para promediar.',
                ], 404);
            }

            $totalSistSum = $detalles->sum('total_sist');
            $cantidadSum = $detalles->sum('cantidad');
            $precioPromedio = $cantidadSum > 0 ? $totalSistSum / $cantidadSum : 0;

            // Actualización masiva más eficiente
            ImportFactDet::where('idfact', $request->idfact)
                ->whereIn('id', $request->ids)
                ->update([
                    'precio' => $precioPromedio,
                    'total_sist' => DB::raw("ROUND($precioPromedio * cantidad, 2)"),
                ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'precio_promedio' => round($precioPromedio, 2),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error: '.$e->getMessage(),
            ], 500);
        }
    }

    public function update_producto(Request $request)
    {
        try {
            // Validar los datos del request
            $validated = $request->validate([
                'prov_id' => 'required|string',
                'cod_prod' => 'required|string',
                'prod_id' => 'required|integer',
                'prod_unidad_id' => 'required|integer',
                'factor' => 'required|numeric',
            ]);

            // Insertar o actualizar en ImportArt
            $importArt = ImportArt::updateOrCreate(
                [
                    'prov_id' => $validated['prov_id'],
                    'cod_prod' => $validated['cod_prod'],
                ],
                [
                    'prod_id' => $validated['prod_id'],
                    'prod_unidad_id' => $validated['prod_unidad_id'],
                    'factor' => $validated['factor'],
                    'estado' => 1,
                ]
            );

            // Actualizar SOLO este código de producto específico (no todos los del proveedor)
            $actualizadas = $this->actualizar_relacion_codigo_especifico($validated['prov_id'], $validated['cod_prod']);

            return response()->json([
                'success' => true,
                'message' => 'Relación actualizada correctamente',
                'import_art' => $importArt,
                'registros_actualizados' => $actualizadas,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar: '.$e->getMessage(),
            ], 500);
        }
    }

    public function actualizar_relaciones_import_fact(?string $prov_id = null)
    {
        // Optimización: UPDATE con JOIN en una sola query
        // Solo actualizar facturas con estado=1 (con detalle)
        $sql = '
        UPDATE import_fact_det AS det
        INNER JOIN import_fact AS fact ON det.idfact = fact.id
        INNER JOIN import_art AS art ON det.cod_prod = art.cod_prod AND fact.prov_id = art.prov_id
        SET 
            det.prod_id = art.prod_id,
            det.prod_unidad_id = art.prod_unidad_id,
            det.precio = (det.total_sist / NULLIF(det.cantidad_ini, 0)) / NULLIF(art.factor, 0),
            det.cantidad = det.cantidad_ini * art.factor
        WHERE fact.estado IN (0, 1)
    ';

        // Si se especifica proveedor, solo actualizar ese proveedor
        if ($prov_id !== null) {
            $sql .= ' AND fact.prov_id = ?';
            $actualizadas = DB::update($sql, [$prov_id]);
        } else {
            $actualizadas = DB::update($sql);
        }

        return $actualizadas;
    }

    /**
     * Actualiza la relación de un código de producto específico
     * Solo actualiza los registros que NO tienen prod_id asignado
     */
    public function actualizar_relacion_codigo_especifico(string $prov_id, string $cod_prod)
    {
        $sql = '
        UPDATE import_fact_det AS det
        INNER JOIN import_fact AS fact ON det.idfact = fact.id
        INNER JOIN import_art AS art ON det.cod_prod = art.cod_prod AND fact.prov_id = art.prov_id
        SET 
            det.prod_id = art.prod_id,
            det.prod_unidad_id = art.prod_unidad_id,
            det.precio = (det.total_sist / NULLIF(det.cantidad_ini, 0)) / NULLIF(art.factor, 0),
            det.cantidad = det.cantidad_ini * art.factor
        WHERE fact.estado = 1
        -- AND det.prod_id IS NULL
        AND fact.prov_id = ?
        AND det.cod_prod = ?
    ';

        $actualizadas = DB::update($sql, [$prov_id, $cod_prod]);

        return $actualizadas;
    }

    // METODOS LTERNATIVOS
    public function procesarFactura(Request $request)
    {
        if (! $request->hasFile('factura_html') || ! $request->file('factura_html')->isValid()) {
            return response()->json(['status' => 400, 'message' => 'Error al subir el archivo.']);
        }

        // Instanciar la librería personalizada
        $htmlParser = new SimpleHtmlDom;

        // Leer el archivo HTML
        $htmlContent = file_get_contents($request->file('factura_html')->getRealPath());

        // Parsear el HTML usando str_get_html()
        $html = $htmlParser->strGetHtml($htmlContent);

        if (! $html) {
            return response()->json(['status' => 400, 'message' => 'Error al procesar el HTML.']);
        }

        // Extraer información de la factura
        $dataFacturaCompleta = $this->extraerDatosFactura($html);
        $detallesProductos = $this->extraerDetallesProductos($html);

        if (empty($dataFacturaCompleta['numero'])) {
            return response()->json(['status' => 400, 'message' => 'Error: No se encontró el número de factura en el HTML.']);
        }

        $dataFacturaCompleta['numero'] = preg_replace('/-0+/', '-', $dataFacturaCompleta['numero']);

        // Obtener la Entidad Comercial (antes Proveedor)
        $entidad_comercial_id = EntidadComercial::where('ruc', $dataFacturaCompleta['ruc_emisor'] ?? null)->value('id');

        $empresa = Empresa::first(); // Asumiendo que se valida contra la empresa principal si no viene almacén
        if ((string) $dataFacturaCompleta['ruc_cliente'] == $empresa->ruc) {
            // continue;
            if (empty($entidad_comercial_id)) {
                $entidadComercial = EntidadComercial::create([
                    'ruc' => $dataFacturaCompleta['ruc_emisor'] ?? null,
                    'razon_social' => $dataFacturaCompleta['razon_social_emisor'] ?? '',
                    'telefono' => null,
                    'direccion' => substr(trim($dataFacturaCompleta['direccion_emisor']), 0, 200),
                    'estado' => 1, // Estado activo por defecto
                    'es_proveedor' => 1,
                    'tipo_entidad ' => 'proveedor',
                    'tipo_cliente_id ' => 2,
                    'empleado_id_responsable ' => auth()->user()->name,

                ]);
                $entidad_comercial_id = $entidadComercial->id;
            }
            $factura = ImportFact::updateOrCreate(
                [
                    'ruc' => $dataFacturaCompleta['ruc_emisor'] ?? null,
                    'nro_factura' => $dataFacturaCompleta['numero'] ?? '',
                ],
                [
                    'fecha' => $dataFacturaCompleta['fecha_emision'] ?? '',
                    'total' => array_sum(array_map(function ($item) {
                        return $item['precio_unitario'] * $item['cantidad'];
                    }, $detallesProductos)),
                    'estado' => 0,
                    'prov_id' => $entidad_comercial_id,
                ]
            );
            if ($factura->wasRecentlyCreated) {
                $factura->update([
                    'desRazonSocialEmis' => $dataFacturaCompleta['razon_social_emisor'] ?? '',
                ]);
            }
            $i = 0;
            $productos = array_map(function ($item) use ($factura, &$i) {
                $totalBruto = round($item['valor_unitario'] * $item['cantidad'], 4);
                $totalNeto = round($item['precio_unitario'] * $item['cantidad'], 4);
                $igv = $totalNeto - $totalBruto;
                $codigoProd = ! empty($item['codigo']) && $item['codigo'] !== '-' ? $item['codigo'] : substr(md5(trim($item['descripcion'])), 0, 30);

                return [
                    'id' => ++$i,
                    'idfact' => $factura->id,
                    'cod_prod' => $codigoProd,
                    'des_prod' => substr(trim($item['descripcion']), 0, 99),
                    'cantidad_ini' => (int) $item['cantidad'],
                    'cantidad' => (int) $item['cantidad'],
                    'precio' => floatval($item['precio_unitario']),
                    'total' => $item['valor_unitario'] == 0 ? 0 : $totalBruto,
                    'total_sist' => $totalNeto,
                    'total_igv' => $igv,
                    'igv' => 1,
                ];
            }, $detallesProductos);

            ImportFactDet::insert($productos);
        }
        $this->actualizar_relaciones_import_fact();

        return response()->json(['status' => 200, 'message' => 'Factura importada con éxito.']);
    }

    private function normalizeText($text)
    {
        $text = trim($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = mb_strtoupper($text, 'UTF-8');
        $text = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú', 'Ü'], ['A', 'E', 'I', 'O', 'U', 'U'], $text);
        $text = preg_replace('/\s+/', '-', $text);

        return preg_replace('/[^A-Z0-9-]/', '', $text);
    }

    private function extraerDatosFactura($html)
    {
        $datos = [];
        $filas = $html->find('table.comprobante tr');

        foreach ($filas as $fila) {
            $tablaInterna = $fila->find('table', 0);
            if ($tablaInterna) {
                // Verificar si la tabla interna pertenece a los datos de la factura o del emisor
                $esDatosFactura = strpos($fila->plaintext, 'TIPO DE COMPROBANTE') !== false;
                $esDatosEmisor = strpos($fila->plaintext, 'DATOS DEL EMISOR') !== false;
                $esDatosCliente = strpos($fila->plaintext, 'DATOS DEL CLIENTE') !== false;

                if ($esDatosFactura) {
                    // Extraer datos de la factura
                    foreach ($tablaInterna->find('tr') as $subfila) {
                        $celdas = $subfila->find('td');
                        if (count($celdas) >= 5) {
                            // Extraer datos con clave-valor en una misma fila
                            $clave1 = $this->normalizeText(trim(str_replace(':', '', $celdas[0]->plaintext)));
                            $valor1 = trim(str_replace(':', '', $celdas[1]->plaintext));
                            $clave2 = $this->normalizeText(trim(str_replace(':', '', $celdas[3]->plaintext)));
                            $valor2 = trim(str_replace(':', '', $celdas[4]->plaintext));

                            if ($clave1 === 'TIPO-DE-COMPROBANTE') {
                                $datos['tipo_comprobante'] = $valor1;
                            }
                            if ($clave1 === 'FECHA-DE-EMISION') {
                                $datos['fecha_emision'] = $valor1;
                            }
                            if ($clave2 === 'NUMERO') {
                                $datos['numero'] = $valor2;
                            }
                            if ($clave2 === 'MONEDA') {
                                $datos['moneda'] = $valor2;
                            }
                        }
                    }
                }

                if ($esDatosEmisor) {
                    // Extraer datos del emisor
                    foreach ($tablaInterna->find('tr') as $subfila) {
                        $celdas = $subfila->find('td');
                        if (count($celdas) >= 2) {
                            $clave = $this->normalizeText(trim(str_replace(':', '', $celdas[0]->plaintext)));
                            $valor = trim(str_replace(':', '', $celdas[1]->plaintext));

                            if ($clave === 'RUC') {
                                $datos['ruc_emisor'] = $valor;
                            }
                            if ($clave === 'DOMICILIO-FISCAL') {
                                $datos['direccion_emisor'] = $valor;
                            }
                            if ($clave === 'RAZON-SOCIAL') {
                                if (! isset($datos['razon_social_emisor'])) {
                                    $datos['razon_social_emisor'] = $valor;
                                } else {
                                    $datos['razon_social_cliente'][] = $valor;
                                }
                            }
                        }
                    }
                }
                if ($esDatosCliente) {
                    // Extraer datos del emisor
                    foreach ($tablaInterna->find('tr') as $subfila) {
                        $celdas = $subfila->find('td');
                        if (count($celdas) >= 2) {
                            $clave = $this->normalizeText(trim(str_replace(':', '', $celdas[0]->plaintext)));
                            $valor = trim(str_replace(':', '', $celdas[1]->plaintext));
                            if ($clave === 'RAZON-SOCIAL') {
                                $datos['razon_social_cliente'] = $valor;
                            }
                            if ($clave === 'NUMERO-DE-DOCUMENTO') {
                                $datos['ruc_cliente'] = $valor;
                            }
                        }
                    }
                }
            }
        }

        return $datos;
    }

    private function extraerDetallesProductos($html)
    {
        $productos = [];
        $tablaProductos = $html->find('table.form-table', 1);
        if (! $tablaProductos) {
            return $productos;
        }

        foreach ($tablaProductos->find('tr') as $i => $fila) {
            if ($i === 0) {
                continue;
            }

            $celdas = $fila->find('td');
            if (count($celdas) >= 8) {
                $productos[] = [
                    'cantidad' => trim($celdas[0]->plaintext),
                    'unidad' => trim($celdas[1]->plaintext),
                    'codigo' => trim($celdas[2]->plaintext),
                    'descripcion' => trim($celdas[3]->plaintext),
                    'valor_unitario' => trim($celdas[4]->plaintext),
                    'precio_unitario' => trim($celdas[5]->plaintext),
                    'valor_venta' => trim($celdas[6]->plaintext),
                    'icbper' => trim($celdas[7]->plaintext),
                ];
            }
        }

        return $productos;
    }

    public function cambiar_monto(Request $request)
    {
        try {
            $validated = $request->validate([
                'idfact' => 'required|integer|exists:import_fact,id',
                'total' => 'required|numeric|min:0.01',
            ]);
            $factura = ImportFact::findOrFail($validated['idfact']);
            $montoAnterior = $factura->total;
            $factura->total = $validated['total'];
            $factura->save();

            return response()->json([
                'success' => true,
                'message' => 'Monto actualizado correctamente',
                'data' => [
                    'nuevo_monto' => $factura->total,
                    'factura_id' => $factura->id,
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Factura no encontrada',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el monto: '.$e->getMessage(),
            ], 500);
        }
    }

    public function actualizaProd(Request $request)
    {
        try {
            // Validar los datos de entrada
            $validated = $request->validate([
                'id' => 'required|integer|exists:import_fact_det,id',
                'idfact' => 'required|integer|exists:import_fact,id',
                'cantidad' => 'required|numeric|min:0.01',
                'total' => 'required|numeric|min:0.01',
            ]);

            // Calcular el precio unitario
            $precio = $validated['total'] / $validated['cantidad'];

            // Actualizar el registro
            $affected = DB::table('import_fact_det')
                ->where('id', $validated['id'])
                ->where('idfact', $validated['idfact'])
                ->update([
                    'precio' => $precio,
                    'total_sist' => $validated['total'],
                ]);
            if ($affected === 0) {
                throw new \Exception('No se encontró el registro para actualizar');
            }

            return response()->json([
                'success' => true,
                'message' => 'Producto actualizado correctamente',
                'data' => [
                    'precio' => $precio,
                    'total_sist' => $validated['total'],
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar: '.$e->getMessage(),
            ], 500);
        }
    }

    public function eliminaProd(Request $request)
    {
        try {
            // Validar los datos de entrada (solo necesitamos el ID)
            $validated = $request->validate([
                'id' => 'required|integer|exists:import_fact_det,id',
                'idfact' => 'required|integer|exists:import_fact,id',
            ]);

            // Eliminar el registro
            $deleted = DB::table('import_fact_det')
                ->where('id', $validated['id'])
                ->where('idfact', $validated['idfact'])
                ->delete();

            if ($deleted === 0) {
                throw new \Exception('No se encontró el registro para eliminar');
            }

            return response()->json([
                'success' => true,
                'message' => 'Producto eliminado correctamente',
                'data' => [
                    'id' => $validated['id'],
                    'idfact' => $validated['idfact'],
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: '.$e->getMessage(),
            ], 500);
        }
    }

    // En tu controlador (ImportController o similar)
    public function actualizarUnidad(Request $request)
    {
        DB::beginTransaction();
        try {
            $validated = $request->validate([
                'id' => 'required|integer',
                'idfact' => 'required|integer',
                'prod_unidad_id' => 'required|integer',
                'factor_conversion' => 'required|numeric|min:0.01',
            ]);

            // 1. Obtener el detalle de factura
            $detalle = ImportFactDet::with(['factura', 'productoUnidad.medida'])
                ->where('id', $validated['id'])
                ->where('idfact', $validated['idfact'])
                ->firstOrFail();

            // 2. Obtener la nueva unidad del cliente
            $nuevaUnidad = ProductoUnidad::with('medida')
                ->where('prod_unidad_id', $validated['prod_unidad_id'])
                ->where('prod_id', $detalle->prod_id)
                ->firstOrFail();

            // 3. Calcular nuevos valores (proveedor → cliente)
            $nuevaCantidad = $detalle->cantidad_ini * $validated['factor_conversion'];
            $nuevoPrecio = $detalle->precio / $validated['factor_conversion'];
            $nuevoTotal = $nuevaCantidad * $nuevoPrecio;

            // 4. Actualizar ImportFactDet
            $detalle->update([
                'prod_unidad_id' => $nuevaUnidad->prod_unidad_id,
                'cantidad' => $nuevaCantidad,
                'precio' => $nuevoPrecio,
                'total_sist' => $nuevoTotal,
            ]);

            // 5. Actualizar o crear registro en ImportArt
            ImportArt::updateOrCreate(
                [
                    'prov_id' => $detalle->factura->prov_id,
                    'cod_prod' => $detalle->cod_prod,
                ],
                [
                    'prod_id' => $detalle->prod_id,
                    'prod_unidad_id' => $nuevaUnidad->prod_unidad_id,
                    'factor' => $validated['factor_conversion'],
                    'estado' => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'cantidad' => $nuevaCantidad,
                    'precio' => $nuevoPrecio,
                    'total_sist' => $nuevoTotal,
                    'unidad' => $nuevaUnidad->medida->medida_codigo_unidad,
                    'factor_conversion' => $validated['factor_conversion'],
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar unidad: '.$e->getMessage(),
            ], 500);
        }
    }

    public function asociarProducto(Request $request)
    {
        $request->validate([
            'detalle_id' => 'required|integer|exists:import_fact_det,id',
            'product_id' => 'required|integer|exists:productos,prod_id',
        ]);

        DB::beginTransaction();
        try {
            $detalle = ImportFactDet::findOrFail($request->detalle_id);
            $factura = $detalle->factura;

            // Obtener la unidad con mayor factor de conversión por defecto
            $unidad = ProductoUnidad::where('prod_id', $request->product_id)
                ->orderByDesc('factor_conversion')
                ->firstOrFail();

            // Actualizar el detalle
            $detalle->update([
                'prod_id' => $request->product_id,
                'prod_unidad_id' => $unidad->prod_unidad_id,
            ]);

            // Crear o actualizar la relación en ImportArt
            ImportArt::updateOrCreate(
                [
                    'prov_id' => $factura->prov_id,
                    'cod_prod' => $detalle->cod_prod,
                ],
                [
                    'prod_id' => $request->product_id,
                    'prod_unidad_id' => $unidad->prod_unidad_id,
                    'factor' => 1, // Factor inicial
                    'estado' => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Producto asociado correctamente',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al asociar producto: '.$e->getMessage(),
            ], 500);
        }
    }

    public function regenerarCodigos(Request $request)
    {
        $request->validate([
            'idfact' => 'required|integer|exists:import_fact_det,idfact',
        ]);

        try {
            $items = ImportFactDet::where('idfact', $request->idfact)->get();

            foreach ($items as $item) {
                $item->update([
                    'cod_prod' => substr(md5($item->des_prod), 0, 30),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Códigos regenerados correctamente',
                'count' => $items->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al regenerar códigos: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Genera códigos únicos para una colección de items
     * Usa MD5 de la descripción + timestamp para garantizar unicidad
     */
    private function generarCodigosUnicos($items)
    {
        $codigosUsados = [];

        foreach ($items as $index => $item) {
            $intentos = 0;
            $codigoGenerado = null;

            // Generar código único
            do {
                if ($intentos === 0) {
                    // Primer intento: MD5 de la descripción
                    $codigoGenerado = substr(md5($item->des_prod), 0, 30);
                } else {
                    // Intentos subsecuentes: agregar índice o timestamp
                    $codigoGenerado = substr(md5($item->des_prod.$index.$intentos.microtime()), 0, 30);
                }
                $intentos++;
            } while (in_array($codigoGenerado, $codigosUsados) && $intentos < 10);

            $codigosUsados[] = $codigoGenerado;

            $item->update([
                'cod_prod' => $codigoGenerado,
            ]);
        }
    }

    /**
     * Valida y corrige automáticamente códigos problemáticos después de importar
     * Se llama automáticamente cuando se detectan códigos inválidos o duplicados
     */
    public function autoCorregirCodigos($idfact)
    {
        try {
            $items = ImportFactDet::where('idfact', $idfact)->get();

            if ($items->isEmpty()) {
                return ['corregidos' => false];
            }

            // Detectar códigos problemáticos
            $codigosInvalidos = $items->filter(function ($item) {
                $codigo = $item->cod_prod;

                // Código inválido si es null, vacío, guión, o solo símbolos
                return ! $codigo || $codigo === 'null' || $codigo === '' || $codigo === '-'
                    || (! is_numeric($codigo) && preg_match('/^[^a-zA-Z0-9]+$/', $codigo))
                    || (is_numeric($codigo) && floatval($codigo) <= 0);
            });

            // Detectar duplicados
            $codigosCont = [];
            foreach ($items as $item) {
                $codigo = $item->cod_prod;
                if ($codigo && $codigo !== 'null' && $codigo !== '') {
                    $codigosCont[$codigo] = ($codigosCont[$codigo] ?? 0) + 1;
                }
            }
            $hayDuplicados = collect($codigosCont)->filter(fn ($count) => $count > 1)->isNotEmpty();

            // Si hay problemas, regenerar todos los códigos
            if ($codigosInvalidos->isNotEmpty() || $hayDuplicados) {
                // \Log::info("Auto-corrigiendo códigos para factura {$idfact}: ".
                //           "{$codigosInvalidos->count()} inválidos, ".
                //           ($hayDuplicados ? 'duplicados detectados' : 'sin duplicados'));

                $this->generarCodigosUnicos($items);

                return [
                    'corregidos' => true,
                    'invalidos' => $codigosInvalidos->count(),
                    'duplicados' => $hayDuplicados,
                ];
            }

            return ['corregidos' => false];

        } catch (\Exception $e) {
            \Log::error('Error al auto-corregir códigos: '.$e->getMessage());

            return ['corregidos' => false, 'error' => $e->getMessage()];
        }
    }

    public function eliminaItems(Request $request)
    {
        try {
            // Validar los datos de entrada (solo necesitamos el ID)
            $validated = $request->validate([
                'idfact' => 'required|integer|exists:import_fact,id',
            ]);

            // Verificar que no tenga guía (estado != 2)
            $factura = \App\Models\ImportFact::find($validated['idfact']);

            if ($factura->estado == 2 || $factura->nro_guia !== null) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar items de una factura ya ingresada (con guía)',
                ], 422);
            }

            // Eliminar el registro
            $deleted = DB::table('import_fact_det')
                ->where('idfact', $validated['idfact'])
                ->delete();

            if ($deleted === 0) {
                throw new \Exception('No se encontraron items para eliminar');
            }

            // Volver a estado 0 (sin detalle) para permitir re-descarga
            DB::table('import_fact')
                ->where('id', $validated['idfact'])
                ->update(['estado' => 0]);

            return response()->json([
                'success' => true,
                'message' => 'Items eliminados correctamente. Puede volver a descargar el detalle.',
                'data' => [
                    'idfact' => $validated['idfact'],
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: '.$e->getMessage(),
            ], 500);
        }
    }

    public function aplicar_bonificacion(Request $request)
    {
        try {
            $validated = $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|distinct',
                'idfact' => 'required|integer',
                'idb' => 'required|integer',
                'idund' => 'required|integer',
            ]);

            // 1. Verificar existencia del producto de bonificación y su unidad
            $productoUnidad = ProductoUnidad::where('prod_id', $validated['idb'])
                ->where('medida_id', $validated['idund'])
                ->first();

            if (! $productoUnidad) {
                $productoNombre = optional($productoUnidad->producto)->nombre ?? 'ID '.$validated['idb'];
                $medidaNombre = optional($productoUnidad->medida)->nombre ?? 'ID '.$validated['idund'];
                throw new \Exception("El producto {$productoNombre} no tiene configurada la unidad {$medidaNombre}");
            }

            $costoBonificacion = $productoUnidad->costo;

            // 2. Obtener todos los items involucrados
            $items = ImportFactDet::where('idfact', $validated['idfact'])
                ->whereIn('id', array_merge($validated['ids'], [$validated['idb']]))
                ->get();

            // 3. Validar items
            if ($items->count() !== count($validated['ids']) + 1) {
                $faltantes = array_diff(
                    array_merge($validated['ids'], [$validated['idb']]),
                    $items->pluck('id')->toArray()
                );
                throw new \Exception('IDs no encontrados: '.implode(', ', $faltantes));
            }

            $itemBonificacion = $items->firstWhere('id', $validated['idb']);
            $itemsADescontar = $items->where('id', '!=', $validated['idb']);

            // 4. Validar montos
            $totalADescontar = $itemsADescontar->sum('total');
            if ($totalADescontar <= 0) {
                throw new \Exception('No hay monto total disponible para aplicar el descuento');
            }

            $valorBonificacion = $costoBonificacion * $itemBonificacion->cantidad;

            // 5. Transacción para asegurar integridad
            DB::beginTransaction();

            try {
                // Actualizar item de bonificación
                $itemBonificacion->update([
                    'precio' => $costoBonificacion,
                    'total_sist' => $valorBonificacion,
                ]);

                // Aplicar descuentos proporcionales
                foreach ($itemsADescontar as $item) {
                    $porcentaje = $item->total / $totalADescontar;
                    $descuento = $valorBonificacion * $porcentaje;
                    $nuevoTotal = $item->total - $descuento;

                    if ($nuevoTotal < 0) {
                        throw new \Exception("Descuento genera total negativo para producto ID: {$item->id}");
                    }

                    $item->update([
                        'total' => $nuevoTotal,
                        'precio' => $nuevoTotal / $item->cantidad,
                        'total_sist' => $nuevoTotal,
                    ]);
                }

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Bonificación aplicada correctamente',
                    'data' => [
                        'items_actualizados' => $items->count(),
                        'valor_bonificacion' => $valorBonificacion,
                        'descuento_total' => $valorBonificacion,
                        'distribucion_proporcional' => true,
                    ],
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al aplicar bonificación: '.$e->getMessage(),
            ], 500);
        }
    }

    public function aplicar_adicionales(Request $request)
    {
        try {
            $validated = $request->validate([
                'adicional' => 'required|numeric',
                'idfact' => 'required|integer|exists:import_fact,id',
                'ids' => 'sometimes|array',
                'ids.*' => 'integer|exists:import_fact_det,id,idfact,'.$request->idfact,
            ]);

            // Base query para obtener items
            $query = ImportFactDet::where('idfact', $validated['idfact'])
                ->where('total', '>', 0);

            // Filtrar por IDs específicos si se proporcionaron
            if (! empty($validated['ids'])) {
                $query->whereIn('id', $validated['ids']);
            }

            $items = $query->get();

            if ($items->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => empty($validated['ids'])
                        ? 'La factura no contiene productos válidos'
                        : 'Los productos seleccionados no son válidos para aplicar el adicional',
                ], 400);
            }

            $totalSeleccionado = $items->sum('total');
            $montoAdicional = $validated['adicional'];
            $totalAplicado = 0;
            $p = 0;
            foreach ($items as $index => $item) {
                // Calcular el porcentaje de participación
                $porcentaje = $item->total / $totalSeleccionado;
                $p = $p + $porcentaje;
                // Calcular aumento (ajustar el último item por posibles redondeos)
                $aumento = ($index === $items->count() - 1)
                    ? $montoAdicional - $totalAplicado
                    : round($montoAdicional * $porcentaje, 2);

                $nuevoTotal = $item->total + $aumento;
                $totalAplicado += $aumento;

                // Formatear el texto del adicional con signo apropiado
                $signo = $aumento >= 0 ? '+' : '';
                $textoAdicional = 'Adicional: '.$signo.number_format($aumento, 2);

                $item->update([
                    'total' => $nuevoTotal,
                    'total_sist' => $nuevoTotal,
                    'precio' => $nuevoTotal / $item->cantidad,
                    'observacion' => isset($item->observacion)
                        ? $item->observacion.' | '.$textoAdicional
                        : $textoAdicional,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Adicional aplicado correctamente',
                'data' => [
                    'items_actualizados' => $items->count(),
                    'monto_adicional_total' => $montoAdicional,
                    'monto_realmente_aplicado' => $totalAplicado,
                    'tipo_distribucion' => empty($validated['ids'])
                        ? 'toda_la_factura'
                        : 'productos_seleccionados',
                    'total_antes' => $totalSeleccionado,
                    'total_despues' => $totalSeleccionado + $montoAdicional,
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al aplicar adicional: '.$e->getMessage(),
            ], 500);
        }
    }

    public function visorComprobante(Request $request)
    {
        $ruc = $request->get('ruc');
        $tipoDoc = $request->get('tipoDoc');
        $nroFactura = $request->get('nroFactura');
        $tipoData = $request->get('tipoData', '2');

        if (! $ruc || ! $tipoDoc || ! $nroFactura) {
            return response('Parámetros faltantes', 400);
        }

        $tipoDoc = $tipoDoc == '07' ? 'F7' : $tipoDoc;

        // PASO 1: Intentar obtener HTML desde SUNAT
        $sireSunatController = new SireSunatController;
        $html = $sireSunatController->getComprobanteHtml($ruc, $tipoDoc, $nroFactura, $tipoData);

        if ($html) {
            // Agregar estilos para impresión
            $printStyles = '
            <style>
                @media print {
                    body { font-size: 12px; }
                    .no-print { display: none !important; }
                    table { page-break-inside: avoid; }
                }
                .print-btn {
                    position: fixed;
                    top: 10px;
                    right: 10px;
                    z-index: 1000;
                    padding: 10px 20px;
                    background: #007bff;
                    color: white;
                    border: none;
                    border-radius: 5px;
                    cursor: pointer;
                }
            </style>
            <button class="print-btn no-print" onclick="window.print()">Imprimir</button>
            ';

            $html = str_replace('</head>', $printStyles.'</head>', $html);

            return response($html)->header('Content-Type', 'text/html');
        }

        // PASO 2: Si SUNAT falló, intentar con Factiliza
        \Log::warning("SUNAT no devolvió HTML para {$nroFactura}. Intentando con Factiliza...");

        try {
            // Separar serie y número
            $parts = explode('-', $nroFactura);
            if (count($parts) < 2) {
                return response('Formato de factura inválido', 400);
            }

            $serie = $parts[0];
            $numero = $parts[1];

            // Obtener datos desde Factiliza (SOLO VISTA, sin guardar)
            $factilizaService = new \App\Services\FactilizaBackupService;
            $datosFactiliza = $factilizaService->getComprobanteSoloVista($ruc, $tipoDoc, $serie, $numero);

            if ($datosFactiliza) {
                // Generar HTML con los datos de Factiliza
                $htmlFactiliza = $this->generarHtmlDesdeFactiliza($datosFactiliza);

                \Log::info("HTML generado desde Factiliza para {$nroFactura}");

                return response($htmlFactiliza)->header('Content-Type', 'text/html');
            }

        } catch (\Exception $e) {
            \Log::error('Error al obtener HTML desde Factiliza: '.$e->getMessage());
        }

        return response('Comprobante no encontrado en SUNAT ni en Factiliza', 404);
    }

    /**
     * Genera HTML para visualizar comprobante desde datos de Factiliza
     */
    public function generarHtmlDesdeFactiliza($data)
    {
        // Extraer datos del comprobante
        $rucEmisor = $data['numeroRuc'] ?? 'N/A';
        $razonSocial = $data['razonSocial'] ?? 'N/A';
        $direccion = ($data['nombreCalle'] ?? '').', '.($data['nombreDistrito'] ?? '').', '.($data['nombreProvincia'] ?? '');

        $tipoDoc = $data['tipoComprobante'] ?? '01';
        $tipoDocNombre = $tipoDoc == '01' ? 'FACTURA ELECTRÓNICA' : ($tipoDoc == '03' ? 'BOLETA ELECTRÓNICA' : 'COMPROBANTE');
        $serie = $data['serieComprobante'] ?? '';
        $numero = $data['numeroComprobante'] ?? '';
        $fechaEmision = $data['fechaEmision'] ?? 'N/A';
        $fechaVencimiento = $data['fechaVencimiento'] ?? '-';

        $moneda = $data['codigoMoneda'] ?? 'PEN';
        $simboloMoneda = $data['simboloMoneda'] ?? 'S/';

        $tipoDocCliente = $data['tipoDocumentoCliente'] ?? '6';
        $numDocCliente = $data['numeroDocumentoCliente'] ?? '';
        $nombreCliente = $data['nombreCliente'] ?? '';

        $subtotal = number_format($data['totalValorVenta'] ?? 0, 2);
        $igv = number_format($data['totalIGV'] ?? 0, 2);
        $total = number_format($data['montoTotalGeneral'] ?? 0, 2);
        $totalTexto = $data['montoTotalTexto'] ?? '';

        $items = $data['detalleComprobanteBean'] ?? [];

        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Comprobante - Factiliza</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
                .container { max-width: 800px; margin: 0 auto; }
                .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
                .header h2 { margin: 5px 0; }
                .badge { 
                    background: #28a745; 
                    color: white; 
                    padding: 5px 10px; 
                    border-radius: 3px; 
                    font-size: 0.9em;
                    display: inline-block;
                    margin-top: 10px;
                }
                .info-section { margin: 15px 0; }
                .info-row { display: flex; margin: 5px 0; }
                .info-label { font-weight: bold; width: 150px; }
                .info-value { flex: 1; }
                .box { border: 1px solid #ddd; padding: 10px; margin: 10px 0; }
                table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 11px; }
                th { background-color: #f2f2f2; font-weight: bold; }
                .text-right { text-align: right; }
                .text-center { text-align: center; }
                .totals { margin-top: 20px; }
                .totals-row { display: flex; justify-content: flex-end; margin: 5px 0; }
                .totals-label { font-weight: bold; width: 150px; text-align: right; padding-right: 10px; }
                .totals-value { width: 120px; text-align: right; }
                .total-final { font-size: 1.2em; border-top: 2px solid #333; padding-top: 5px; margin-top: 5px; }
                .print-btn {
                    position: fixed;
                    top: 10px;
                    right: 10px;
                    z-index: 1000;
                    padding: 10px 20px;
                    background: #28a745;
                    color: white;
                    border: none;
                    border-radius: 5px;
                    cursor: pointer;
                }
                @media print {
                    .no-print { display: none !important; }
                    body { font-size: 10px; }
                }
            </style>
        </head>
        <body>
            <button class="print-btn no-print" onclick="window.print()">Imprimir</button>
            
            <div class="container">
                <div class="header">
                    <h2>'.$tipoDocNombre.'</h2>
                    <h3>'.$serie.'-'.$numero.'</h3>
                    <span class="badge no-print">Fuente: Factiliza</span>
                </div>
                
                <div class="box">
                    <h3 style="margin-top: 0;">EMISOR</h3>
                    <div class="info-row">
                        <div class="info-label">RUC:</div>
                        <div class="info-value">'.$rucEmisor.'</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Razón Social:</div>
                        <div class="info-value">'.$razonSocial.'</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Dirección:</div>
                        <div class="info-value">'.$direccion.'</div>
                    </div>
                </div>
                
                <div class="box">
                    <h3 style="margin-top: 0;">CLIENTE</h3>
                    <div class="info-row">
                        <div class="info-label">Documento:</div>
                        <div class="info-value">'.($tipoDocCliente == '6' ? 'RUC' : 'DNI').': '.$numDocCliente.'</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Nombre:</div>
                        <div class="info-value">'.$nombreCliente.'</div>
                    </div>
                </div>
                
                <div class="box">
                    <h3 style="margin-top: 0;">DATOS DEL COMPROBANTE</h3>
                    <div class="info-row">
                        <div class="info-label">Fecha Emisión:</div>
                        <div class="info-value">'.$fechaEmision.'</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Fecha Vencimiento:</div>
                        <div class="info-value">'.$fechaVencimiento.'</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Moneda:</div>
                        <div class="info-value">'.$moneda.'</div>
                    </div>
                </div>
                
                <h3>DETALLE DE ITEMS</h3>
                <table>
                    <thead>
                        <tr>
                            <th class="text-center" width="5%">#</th>
                            <th width="10%">Código</th>
                            <th width="45%">Descripción</th>
                            <th class="text-center" width="10%">Cantidad</th>
                            <th class="text-right" width="15%">P. Unit.</th>
                            <th class="text-right" width="15%">Total</th>
                        </tr>
                    </thead>
                    <tbody>';

        // Agregar items
        foreach ($items as $index => $item) {
            $cantidad = $item['cantidad'] ?? '0';
            $precioUnit = number_format($item['valorVtaUnitario'] ?? 0, 2);
            $totalItem = number_format(($item['cantidad'] ?? 0) * ($item['valorVtaUnitario'] ?? 0), 2);

            $html .= '
                        <tr>
                            <td class="text-center">'.($index + 1).'</td>
                            <td>'.($item['codigoItem'] ?? '-').'</td>
                            <td>'.($item['descripcion'] ?? '').'</td>
                            <td class="text-center">'.$cantidad.'</td>
                            <td class="text-right">'.$simboloMoneda.' '.$precioUnit.'</td>
                            <td class="text-right">'.$simboloMoneda.' '.$totalItem.'</td>
                        </tr>';
        }

        $html .= '
                    </tbody>
                </table>
                
                <div class="totals">
                    <div class="totals-row">
                        <div class="totals-label">SUBTOTAL:</div>
                        <div class="totals-value">'.$simboloMoneda.' '.$subtotal.'</div>
                    </div>
                    <div class="totals-row">
                        <div class="totals-label">IGV (18%):</div>
                        <div class="totals-value">'.$simboloMoneda.' '.$igv.'</div>
                    </div>
                    <div class="totals-row total-final">
                        <div class="totals-label">TOTAL:</div>
                        <div class="totals-value">'.$simboloMoneda.' '.$total.'</div>
                    </div>
                    <div class="totals-row">
                        <div class="totals-label"></div>
                        <div class="totals-value" style="font-size: 0.9em; font-style: italic;">'.$totalTexto.'</div>
                    </div>
                </div>
                
                <div class="box no-print" style="background: #fff3cd; border-color: #ffc107; margin-top: 20px;">
                    <p style="margin: 0;"><strong>Nota:</strong> Este comprobante fue obtenido desde el servicio de respaldo (Factiliza) 
                    porque no se pudo acceder a SUNAT en este momento. Los datos NO han sido guardados en la base de datos.</p>
                </div>
            </div>
        </body>
        </html>';

        return $html;
    }

    /**
     * Actualiza el costo de todas las unidades de un producto usando promedio ponderado
     *
     * @param  int  $prodId  ID del producto
     * @param  int  $almId  ID del almacén
     * @param  int  $prodUnidadId  ID de la unidad en la que viene el costo
     * @param  float  $costoNuevo  Costo unitario del ingreso
     * @param  float  $cantidadNueva  Cantidad que está ingresando
     * @return void
     */
    private function actualizarCostosProducto($prodId, $almId, $prodUnidadId, $costoNuevo, $cantidadNueva)
    {
        try {
            // 1. Obtener stock actual en unidades base (factor 1)
            $stockActual = DB::table('producto_almacen')
                ->where('prod_id', $prodId)
                ->where('alm_id', $almId)
                ->value('saldo') ?? 0;

            // 2. Obtener todas las unidades del producto
            $unidades = ProductoUnidad::where('prod_id', $prodId)->get();

            if ($unidades->isEmpty()) {
                \Log::warning("Producto {$prodId} no tiene unidades configuradas");

                return;
            }

            // 3. Encontrar la unidad en la que viene el costo (unidad de ingreso)
            $unidadIngreso = $unidades->firstWhere('prod_unidad_id', $prodUnidadId);
            if (! $unidadIngreso) {
                \Log::warning("Unidad {$prodUnidadId} no encontrada para producto {$prodId}");

                return;
            }

            // 4. Encontrar la unidad base (factor de conversión = 1)
            $unidadBase = $unidades->where('factor_conversion', 1)->first();
            if (! $unidadBase) {
                // Si no hay unidad con factor 1, usar la de menor factor
                $unidadBase = $unidades->sortBy('factor_conversion')->first();
            }

            // 5. Calcular el costo en unidad base
            // Si viene en CAJA (factor 100) a S/. 100, el costo base (UND, factor 1) es S/. 1
            $costoEnUnidadBase = $costoNuevo / $unidadIngreso->factor_conversion;

            // 6. Calcular cantidad en unidad base
            $cantidadEnUnidadBase = $cantidadNueva * $unidadIngreso->factor_conversion;

            // 7. Si hay stock, aplicar promedio ponderado
            $costoFinal = $costoEnUnidadBase;
            if ($stockActual > 0) {
                $costoAnterior = $unidadBase->costo ?? 0;

                // Fórmula: (Stock Anterior × Costo Anterior + Cantidad Nueva × Costo Nuevo) / (Stock Total)
                $costoFinal = (($stockActual * $costoAnterior) + ($cantidadEnUnidadBase * $costoEnUnidadBase))
                             / ($stockActual + $cantidadEnUnidadBase);

                \Log::info("Promedio ponderado aplicado para producto {$prodId}: ".
                          "Stock: {$stockActual} × S/. {$costoAnterior} + ".
                          "Ingreso: {$cantidadEnUnidadBase} × S/. {$costoEnUnidadBase} = ".
                          "Nuevo costo: S/. {$costoFinal}");
            }

            // 8. Actualizar TODAS las unidades proporcionalmente
            foreach ($unidades as $unidad) {
                // El costo de cada unidad es proporcional a su factor de conversión
                // Si UND (factor 1) cuesta S/. 1, entonces CAJA (factor 100) cuesta S/. 100
                $costoParaEstaUnidad = $costoFinal * $unidad->factor_conversion;

                $unidad->update(['costo' => $costoParaEstaUnidad]);

                \Log::debug("Actualizado costo para unidad {$unidad->prod_unidad_id} ".
                           "(factor {$unidad->factor_conversion}): S/. {$costoParaEstaUnidad}");
            }

        } catch (\Exception $e) {
            \Log::error("Error al actualizar costos del producto {$prodId}: ".$e->getMessage());
            // No lanzamos la excepción para no interrumpir el proceso de ingreso
        }
    }
}
