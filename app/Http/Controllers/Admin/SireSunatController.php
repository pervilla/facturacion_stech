<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntidadComercial;
use App\Services\Sunat\SireService;
use App\Services\Sunat\SunatCpeService;
use App\Services\Sunat\SunatTokenService;
use App\Models\ImportFact;
use App\Models\ImportFactDet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SireSunatController extends Controller
{
    private SunatTokenService $tokens;
    private SunatCpeService $cpe;
    private SireService $sire;

    public function __construct(?SunatTokenService $tokens = null, ?SunatCpeService $cpe = null, ?SireService $sire = null)
    {
        $this->tokens = $tokens ?? app(SunatTokenService::class);
        $this->cpe = $cpe ?? app(SunatCpeService::class);
        $this->sire = $sire ?? app(SireService::class);
    }

    public function index(Request $request)
    {
        $empresas = \App\Models\Empresa::where('activo', 1)->orderBy('id')->get();

        $empresaDefault = $empresas->first(function ($emp) {
            return ! empty($emp->sunat_client_id) && ! empty($emp->sunat_client_secret);
        }) ?? $empresas->first();

        $empresaSeleccionada = (int) $request->query('empresa_id', optional($empresaDefault)->id);
        $periodo = (string) $request->query('periodo', now()->format('Ym'));
        if (! preg_match('/^\d{6}$/', $periodo)) {
            $periodo = now()->format('Ym');
        }

        return view('admin.sire.index', compact('empresas', 'empresaSeleccionada', 'periodo'));
    }

    /**
     * Devuelve la empresa indicada en el request o null si no se envió.
     */
    private function empresaSolicitada(): ?\App\Models\Empresa
    {
        $empresaId = request()->input('empresa_id');
        if (! $empresaId) {
            return null;
        }

        return \App\Models\Empresa::find($empresaId);
    }

    /**
     * Valida que la empresa exista y tenga credenciales SUNAT API configuradas.
     */
    private function validarEmpresaSire(?int $empresaId): array
    {
        if (! $empresaId) {
            return [null, response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Seleccione una empresa.',
            ], 422)];
        }

        $empresa = \App\Models\Empresa::find($empresaId);
        if (! $empresa) {
            return [null, response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'La empresa seleccionada no existe.',
            ], 422)];
        }

        if (empty($empresa->sunat_client_id) || empty($empresa->sunat_client_secret)) {
            return [null, response()->json([
                'success' => false,
                'status' => 422,
                'message' => "La empresa {$empresa->empresa} no tiene credenciales SUNAT API configuradas (sunat_client_id / sunat_client_secret).",
            ], 422)];
        }

        return [$empresa, null];
    }

    /**
     * Lista los comprobantes de venta de la empresa para un periodo (para la consola web).
     */
    public function listado(Request $request, $periodo)
    {
        if (! preg_match('/^\d{6}$/', (string) $periodo)) {
            return response()->json(['success' => false, 'message' => 'Periodo inválido. Use formato YYYYMM.'], 422);
        }

        [$empresa, $error] = $this->validarEmpresaSire((int) $request->input('empresa_id'));
        if ($error) {
            return $error;
        }

        $year = substr($periodo, 0, 4);
        $month = substr($periodo, 4, 2);

        $base = \App\Models\Comprobante::where('empresa_id', $empresa->id)
            ->whereYear('fecha_de_emision', $year)
            ->whereMonth('fecha_de_emision', $month)
            ->whereIn('tipo_documento_id', [1, 3])
            ->where('anulado', 0)
            ->where('eliminado', 0);

        $resumen = [
            'total' => (clone $base)->count(),
            'en_sire' => (clone $base)->where('estado_sire', 1)->count(),
            'aceptados_sunat' => (clone $base)->where('estado_sunat', 1)->count(),
        ];

        $data = (clone $base)
            ->with('entidadComercial')
            ->orderBy('fecha_de_emision')
            ->orderBy('id')
            ->take(500)
            ->get()
            ->map(function ($c) {
                return [
                    'id' => $c->id,
                    'tipo' => $c->tipo_documento_id == 1 ? 'Factura' : ($c->tipo_documento_id == 3 ? 'Boleta' : 'Otro'),
                    'serie' => $c->serie,
                    'numero' => $c->numero,
                    'fecha' => optional($c->fecha_de_emision)->format('Y-m-d'),
                    'cliente' => $c->entidadComercial->razon_social ?? '',
                    'total' => (float) $c->total_a_pagar,
                    'estado_sire' => (int) ($c->estado_sire ?? 0),
                    'estado_sunat' => (int) ($c->estado_sunat ?? 0),
                    'enviado_sunat' => (int) ($c->enviado_sunat ?? 0),
                ];
            });

        return response()->json([
            'success' => true,
            'resumen' => $resumen,
            'data' => $data,
        ]);
    }
    /**
     * Procesa la respuesta de la API SUNAT y guarda los comprobantes en la base de datos
     *
     * @param  \stdClass  $data  Objeto con la respuesta de la API SUNAT
     * @return \Illuminate\Http\JsonResponse Respuesta JSON con el resultado del procesamiento
     */
    private function procesarRespuestaYGuardar($data, ?int $empresaId = null, bool $validarReceptor = true)
    {
        // Verificamos que sea un objeto con la propiedad comprobantes
        if (! is_object($data) || ! property_exists($data, 'comprobantes')) {
            Log::warning('Formato de respuesta inválido', ['data' => $data]);

            return response()->json(['status' => 400, 'message' => 'Formato de respuesta inválido.'], 400);
        }

        if (empty($data->comprobantes)) {
            Log::warning('No se encontraron comprobantes en la respuesta');

            return response()->json(['status' => 400, 'message' => 'No se encontraron comprobantes.'], 400);
        }

        // Obtener la empresa correcta para validar RUC receptor
        $empresa = null;
        if ($validarReceptor) {
            if ($empresaId) {
                $empresa = \App\Models\Empresa::find($empresaId);
            } else {
                $empresa = \App\Models\Empresa::first();
            }
            if (! $empresa) {
                return response()->json(['status' => 500, 'message' => 'Empresa no encontrada.'], 500);
            }
        }

        Log::info('Iniciando procesamiento de comprobantes', [
            'cantidad' => count($data->comprobantes),
            'validarReceptor' => $validarReceptor,
            'keys_primer_comprobante' => array_keys((array) ($data->comprobantes[0] ?? [])),
        ]);

        foreach ($data->comprobantes as $comprobante) {
            $nroFactura = "{$comprobante->numSerie}-{$comprobante->numCpe}";
            Log::info("Procesando comprobante {$nroFactura}");

            // Validamos que el receptor sea nuestra empresa
            if ($validarReceptor && (string) ($comprobante->datosReceptor->numDocIdeRecep ?? '') !== $empresa->ruc) {
                Log::warning("Comprobante {$nroFactura} no es para nuestra empresa, saltando...");

                continue;
            }

            // Buscamos o creamos la entidad comercial
            $entidad_comercial_id = EntidadComercial::where('ruc', $comprobante->datosEmisor->numRuc ?? null)->value('id');

            if (empty($entidad_comercial_id)) {
                $entidadComercial = EntidadComercial::create([
                    'ruc' => $comprobante->datosEmisor->numRuc ?? null,
                    'razon_social' => $comprobante->datosEmisor->desRazonSocialEmis ?? '',
                    'telefono' => null,
                    'direccion' => substr(trim($comprobante->datosEmisor->desDirEmis ?? ''), 0, 200),
                    'estado' => 1,
                    'es_proveedor' => 1,
                    'tipo_entidad' => 'proveedor',
                    'tipo_cliente_id' => 2,
                    'empleado_id_responsable' => auth()->user()->name,
                ]);
                $entidad_comercial_id = $entidadComercial->id;
                Log::info("Proveedor creado con ID: {$entidad_comercial_id}");
            }

            // Creamos o actualizamos la factura
            $factura = ImportFact::updateOrCreate(
                [
                    'ruc' => $comprobante->datosEmisor->numRuc,
                    'nro_factura' => $nroFactura,
                ],
                [
                    'fecha' => Carbon::createFromFormat('d/m/Y', $comprobante->fecEmision)->format('Y-m-d'),
                    'total' => $comprobante->procedenciaMasiva?->mtoImporteTotal ?? $comprobante->procedenciaIndivual?->mtoImporteTotal,
                    'prov_id' => $entidad_comercial_id,
                    'empresa_id' => $empresaId ?: null,
                    'desRazonSocialEmis' => substr($comprobante->datosEmisor->desRazonSocialEmis ?? '', 0, 50),
                    'codCpe' => $comprobante->codCpe ?? null,
                ]
            );

            // Procesamos los items si existen
            if (! empty($comprobante->informacionItems)) {
                // Solo insertar items si no existen ya
                $tieneItems = ImportFactDet::where('idfact', $factura->id)->exists();

                if (! $tieneItems) {
                    $i = 0;
                    $productos = array_map(function ($item) use ($factura, &$i) {
                        // Copiar valores tal cual vienen de SUNAT, sin recalcular
                        $subtotal = $item->mtoValUnitario * $item->cntItems;

                        return [
                            'id' => ++$i,
                            'idfact' => $factura->id,
                            'cod_prod' => $item->desCodigo ?: substr(md5($item->desItem), 0, 30),
                            'des_prod' => substr($item->desItem, 0, 99),
                            'cantidad_ini' => $item->cntItems,
                            'precio' => $item->mtoValUnitario,
                            'total' => $subtotal,  // Subtotal sin IGV
                            'total_sist' => $item->mtoImpTotal,  // Total con IGV (tal cual viene de SUNAT)
                            'total_igv' => $item->mtoImpTotal - $subtotal,  // IGV = Total - Subtotal
                            'igv' => 1,
                        ];
                    }, $comprobante->informacionItems);

                    ImportFactDet::insert($productos);

                    // Auto-corregir códigos problemáticos inmediatamente después de importar
                    $importarController = new \App\Services\ImportFactService;
                    $importarController->autoCorregirCodigos($factura->id);

                    // Actualizar relaciones automáticas con productos existentes
                    $importarController->actualizar_relaciones_import_fact($factura->prov_id);

                    // Actualizar estado=1 cuando insertamos items por primera vez
                    // Esto se ejecuta tanto para facturas nuevas como para facturas que ya existían en estado=0
                    Log::info("Actualizando estado a 1 para factura {$nroFactura}");
                    $factura->update(['estado' => 1]);  // Estado 1 = Con detalle descargado

                    // Verificar que se actualizó
                    $factura->refresh();
                    Log::info("Factura {$nroFactura} - Estado después de actualizar: {$factura->estado}");
                } else {
                    Log::info("Factura {$nroFactura} ya tiene items, no se insertan nuevamente");
                }
            } else {
                Log::warning("Comprobante {$nroFactura} no tiene informacionItems (API CPE no devolvió items)");
            }
        }

        Log::info('Procesamiento de comprobantes completado exitosamente');

        return response()->json(['status' => 200, 'message' => 'Comprobantes importados con éxito.'], 200);
    }

    public function getDetalleComprobante($ruc, $tipoDoc, $serie, $numero, $rpta, ?int $empresaId = null)
    {
        $rptaValor = $rpta ?: '2';
        $url = $this->cpe->baseUrl()."/comprobantes/$ruc-$tipoDoc-$serie-$numero-$rptaValor";
        $apiResponse = $this->cpe->getApiResponse($url, $empresaId);

        // Si es un JsonResponse, significa que hubo un error
        if ($apiResponse instanceof \Illuminate\Http\JsonResponse) {
            return $apiResponse; // Devolver el error directamente
        }

        // Si llegamos aquí, $apiResponse es el objeto decodificado directamente
        if (! isset($apiResponse->comprobantes) || empty($apiResponse->comprobantes)) {
            return response()->json(['status' => 404, 'message' => 'No se encontraron comprobantes.'], 404);
        }

        Log::debug('Datos recibidos en getDetalleComprobante', ['apiResponse' => $apiResponse]);

        return $this->procesarRespuestaYGuardar($apiResponse, $empresaId, false);
    }

    /**
     * Divide un rango de fechas en segmentos por mes (YYYYMM), porque la API RCE
     * de SIRE trabaja con la propuesta de un solo periodo mensual por consulta.
     *
     * @return array<int, array{periodo: string, ini: string, fin: string}>
     */
    public function rangosPorMes(Carbon $ini, Carbon $fin): array
    {
        $rangos = [];
        $cursor = $ini->copy()->startOfMonth();
        $limite = $fin->copy()->startOfMonth();

        while ($cursor->lte($limite)) {
            $mesIni = $cursor->copy()->startOfMonth();
            $mesFin = $cursor->copy()->endOfMonth();

            $desde = $ini->gt($mesIni) ? $ini->copy() : $mesIni;
            $hasta = $fin->lt($mesFin) ? $fin->copy() : $mesFin;

            $rangos[] = [
                'periodo' => $cursor->format('Ym'),
                'ini' => $desde->format('Y-m-d'),
                'fin' => $hasta->format('Y-m-d'),
            ];

            $cursor->addMonthNoOverflow();
        }

        return $rangos;
    }

    public function getComprobantesPorFechaSire($codEstado, $codDocIde, $fecEmisionIni, $fecEmisionFin, ?int $empresaId = null)
    {
        Log::info('INI getComprobantesPorFechaSire', [
            'empresa_id' => $empresaId,
            'codDocIde'  => $codDocIde,
            'ini' => $fecEmisionIni,
            'fin' => $fecEmisionFin,
        ]);

        // La empresa es obligatoria: evita importar comprobantes con credenciales/RUC de otra empresa.
        [$empresa, $error] = $this->validarEmpresaSire($empresaId);
        if ($error) {
            $msg = $error->getData(true)['message'] ?? 'Empresa inválida.';

            return $this->apiResponse(422, $msg);
        }
        $empresaId = $empresa->id;

        try {
            $fecEmisionIniDate = Carbon::createFromFormat('Y-m-d', $fecEmisionIni);
            $fecEmisionFinDate = Carbon::createFromFormat('Y-m-d', $fecEmisionFin);
        } catch (\Exception $e) {
            return $this->apiResponse(400, 'Formato de fecha inválido.');
        }

        if ($fecEmisionIniDate->gt($fecEmisionFinDate)) {
            return $this->apiResponse(422, 'La fecha inicial no puede ser mayor que la fecha final.');
        }

        // Token de la empresa seleccionada (se cachea por empresa en getToken).
        $tokenData = $this->tokens->getToken($empresaId);
        if (! is_array($tokenData) || ! isset($tokenData['access_token'])) {
            $msg = is_array($tokenData)
                ? ($tokenData['error'] ?? 'No se pudo obtener token de SUNAT.')
                : ($tokenData instanceof \Illuminate\Http\JsonResponse
                    ? ($tokenData->getData(true)['error'] ?? 'No se pudo obtener token de SUNAT.')
                    : 'No se pudo obtener token de SUNAT.');

            return $this->apiResponse(401, "No se pudo obtener token de SUNAT para {$empresa->empresa}: {$msg}");
        }

        $totalEncontrado = 0;
        $huboError = false;
        $mensajeError = '';
        $statusError = 500;

        foreach ($this->rangosPorMes($fecEmisionIniDate, $fecEmisionFinDate) as $rango) {
            $page = 1;
            $recogidosMes = 0;
            $totalMes = 0;

            do {
                $url = $this->sire->urlRceBusqueda($rango['periodo'], $rango['ini'], $rango['fin'], $page, 50, $codDocIde);
                $apiResponse = $this->sire->consultarRce($url, $empresaId);

                if ($apiResponse->status === 404) {
                    // Mes/página sin comprobantes: no es un error, se continúa con el siguiente mes.
                    break;
                }

                if ($apiResponse->status !== 200) {
                    $huboError = true;
                    $statusError = $apiResponse->status;
                    $mensajeError = $apiResponse->message;
                    break 2;
                }

                $this->procesarRespuestaSireYGuardar($apiResponse, $codDocIde, $empresaId);

                $registros = $apiResponse->data->registros ?? [];
                $registrosCount = is_array($registros) ? count($registros) : 0;
                $totalMes = (int) ($apiResponse->data->paginacion->totalRegistros ?? 0);
                $recogidosMes += $registrosCount;
                $totalEncontrado += $registrosCount;
                $page++;
            } while ($registrosCount > 0 && $recogidosMes < $totalMes && $page <= 60);
        }

        if ($huboError) {
            return $this->apiResponse($statusError, $mensajeError);
        }

        // Obtener los registros locales (Ya importados) para devolverlos a la vista
        $importados = ImportFact::with('empresa')
            ->whereBetween('fecha', [$fecEmisionIni, $fecEmisionFin])
            ->where('empresa_id', $empresaId)
            ->when($codDocIde && $codDocIde !== '0', fn($q) => $q->where('codCpe', $codDocIde))
            ->orderBy('fecha', 'desc')
            ->take(500)
            ->get()
            ->map(function ($item) {
                return [
                    'id'                   => $item->id,
                    'ruc'                  => $item->ruc,
                    'desRazonSocialEmis'   => $item->desRazonSocialEmis,
                    'codCpe'               => $item->codCpe,
                    'serie'                => explode('-', $item->nro_factura)[0] ?? '',
                    'numero'               => explode('-', $item->nro_factura)[1] ?? '',
                    'fecha'                => $item->fecha,
                    'total'                => $item->total ?? $item->tot_fact,
                    'estado'               => $item->estado,
                    'empresa'              => $item->empresa->empresa ?? '',
                ];
            });

        if ($totalEncontrado === 0) {
            return $this->apiResponse(404, 'No se encontraron comprobantes en SUNAT para los filtros seleccionados.', $importados);
        }

        return $this->apiResponse(200, "Comprobantes importados con éxito ({$totalEncontrado} encontrados en SUNAT).", $importados);
    }

    public function procesarRespuestaSireYGuardar(object $apiResponse, $codDocIde = null, ?int $empresaId = null): bool
    {
        $data = $apiResponse->data ?? null;

        if (! $data || ! isset($data->registros) || ! is_array($data->registros)) {
            return false;
        }

        // Obtener la empresa correcta
            if ($empresaId) {
                $empresa = \App\Models\Empresa::find($empresaId);
            } else {
                $empresa = \App\Models\Empresa::whereNotNull('sunat_client_id')->where('sunat_client_id', '!=', '')->first()
                    ?? \App\Models\Empresa::first();
            }
        if (! $empresa) return false;

        foreach ($data->registros as $comprobante) {
            if (
                ! isset(
                    $comprobante->numDocIdentidadProveedor,
                    $comprobante->numSerieCDP,
                    $comprobante->numCDP,
                    $comprobante->montos
                )
            ) {
                continue;
            }

            // Validar que el receptor sea nuestra empresa
            $rucReceptor = $comprobante->numRuc ?? null;
            if ((string) $rucReceptor !== $empresa->ruc) {
                continue;
            }

            // Obtener datos del emisor
            $rucEmisor = $comprobante->numDocIdentidadProveedor ?? null;
            $razonSocial = $comprobante->nomRazonSocialProveedor ?? '';
            $direccion = $comprobante->direccionEmisor ?? ''; // O ajusta si hay otro campo disponible
            $fechaEmision = $comprobante->fecEmision ?? null;

            // Buscar o crear proveedor
            $entidad_comercial_id = EntidadComercial::where('ruc', $rucEmisor)->value('id');
            if (empty($entidad_comercial_id)) {
                $entidadComercial = EntidadComercial::create([
                    'ruc' => $rucEmisor,
                    'razon_social' => $razonSocial,
                    'telefono' => null,
                    'direccion' => Str::limit(trim($direccion), 200),
                    'estado' => 1,
                    'es_proveedor' => 1,
                    'tipo_entidad' => 'proveedor',
                    'tipo_cliente_id' => 2,
                    'empleado_id_responsable' => auth()->user()->id,
                ]);
                $entidad_comercial_id = $entidadComercial->id;
            }

            // Crear o actualizar factura
            $nroFactura = "{$comprobante->numSerieCDP}-{$comprobante->numCDP}";
            $total = $comprobante->montos->mtoTotalCp ?? 0;

            $factura = ImportFact::updateOrCreate(
                [
                    'ruc' => $rucEmisor,
                    'nro_factura' => $nroFactura,
                ],
                [
                    'fecha' => $fechaEmision,
                    'total' => $total,
                    'prov_id' => $entidad_comercial_id,
                    'empresa_id' => $empresa->id,
                    'desRazonSocialEmis' => Str::limit(trim($razonSocial), 47),
                    'codCpe' => ($codDocIde && $codDocIde !== '0')
                        ? $codDocIde
                        : ($comprobante->codTipoCDP ?? null),
                    // NO incluir 'estado' aquí para no sobrescribir el estado existente
                ]
            );

            // Solo establecer estado=0 si es un registro NUEVO (recién listado, sin detalles)
            // Si ya existe, mantener su estado actual (0, 1 o 2)
            if ($factura->wasRecentlyCreated) {
                $factura->update(['estado' => 0]);  // Estado 0 = Listado sin detalle
            }

            // Insertar detalles si existen (aunque en SIRE listing normalmente no vienen)
            if (isset($comprobante->informacionItems) && is_array($comprobante->informacionItems)) {
                // Solo insertar items si no existen ya
                $tieneItems = ImportFactDet::where('idfact', $factura->id)->exists();

                if (! $tieneItems) {
                    $i = 0;
                    $productos = array_map(function ($item) use (&$i, $factura) {
                        // Copiar valores tal cual vienen de SUNAT, sin recalcular
                        $cantidad = (float) ($item->cntItems ?? 0);
                        $precio = (float) ($item->mtoValUnitario ?? 0);
                        $subtotal = $cantidad * $precio;

                        return [
                            'id' => ++$i,
                            'idfact' => $factura->id,
                            'cod_prod' => $item->desCodigo ?? substr(md5($item->desItem ?? ''), 0, 30),
                            'des_prod' => Str::limit($item->desItem ?? '', 99),
                            'cantidad_ini' => $cantidad,
                            'precio' => $precio,
                            'total' => $subtotal,  // Subtotal sin IGV
                            'total_sist' => (float) ($item->mtoImpTotal ?? 0),  // Total con IGV (tal cual viene de SUNAT)
                            'total_igv' => (float) ($item->mtoImpTotal ?? 0) - $subtotal,  // IGV = Total - Subtotal
                            'igv' => 1,
                        ];
                    }, $comprobante->informacionItems);

                    ImportFactDet::insert($productos);

                    // Auto-corregir códigos problemáticos inmediatamente después de importar
                    $importarController = new \App\Services\ImportFactService;
                    $importarController->autoCorregirCodigos($factura->id);

                    // Actualizar relaciones automáticas con productos existentes
                    $importarController->actualizar_relaciones_import_fact($factura->prov_id);

                    // Si insertamos items, actualizar a estado=1
                    if ($factura->wasRecentlyCreated) {
                        $factura->update(['estado' => 1]);
                    }
                }
            }
        }

        return true;
    }

    public function apiResponse($status, $message, $data = [])
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * Resuelve y valida la empresa enviada en el request (empresa_id).
     *
     * @return array{0: ?\App\Models\Empresa, 1: ?\Illuminate\Http\JsonResponse}
     */
    private function empresaValidaDesdeRequest(): array
    {
        $empresa = $this->empresaSolicitada();

        return $this->validarEmpresaSire($empresa ? $empresa->id : null);
    }

    // Método actualizado: solicita descarga y retorna ticket
    public function solicitarDescargaPropuesta($periodo)
    {
        if (! preg_match('/^\d{6}$/', (string) $periodo)) {
            return response()->json(['success' => false, 'message' => 'Periodo inválido. Use formato YYYYMM.'], 422);
        }

        [$empresa, $error] = $this->empresaValidaDesdeRequest();
        if ($error) {
            return $error;
        }

        $url = $this->sire->urlRvieExportar($periodo);
        Log::info("SIRE: Solicitando descarga propuesta. URL: $url", ['empresa_id' => $empresa->id]);

        try {
            $response = $this->sire->request($url, 'get', [], $empresa->id);
            Log::info('SIRE: Respuesta solicitud: '.$response->body());

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'data' => $response->json(),
                    'message' => 'Solicitud enviada correctamente. Ticket generado.',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Error al solicitar reporte: '.$response->body(),
            ], $response->status());

        } catch (\Exception $e) {
            Log::error('Error en solicitarDescargaPropuesta: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Error de conexión: '.$e->getMessage()], 500);
        }
    }

    // Método actualizado: consulta estado y si está terminado retorna el nombre del archivo
    public function consultarTicketDescarga($numTicket, $periodo)
    {
        if (! preg_match('/^\d{6}$/', (string) $periodo)) {
            return response()->json(['success' => false, 'message' => 'Periodo inválido. Use formato YYYYMM.'], 422);
        }

        [$empresa, $error] = $this->empresaValidaDesdeRequest();
        if ($error) {
            return $error;
        }

        $url = $this->sire->urlConsultaTicket($numTicket, $periodo);

        Log::info("SIRE: Consultando ticket $numTicket. URL: $url", ['empresa_id' => $empresa->id]);

        try {
            $response = $this->sire->request($url, 'get', [], $empresa->id);
            Log::info('SIRE: Respuesta ticket '.$numTicket.': '.$response->body());

            if ($response->successful()) {
                $data = $response->json();

                // Analizar registros para buscar nombre de archivo en nueva estructura
                // "registros": [ { ..., "archivoReporte": [ { "nomArchivoReporte": "..." } ] } ]
                $filename = null;

                if (isset($data['registros']) && ! empty($data['registros'])) {
                    $registro = $data['registros'][0];
                    // Validar estado? codEstadoProceso: "06" (Terminado)

                    if (isset($registro['archivoReporte']) && ! empty($registro['archivoReporte'])) {
                        $archivoRep = $registro['archivoReporte'][0];
                        if (isset($archivoRep['nomArchivoReporte'])) {
                            $filename = $archivoRep['nomArchivoReporte'];
                        }
                    }
                }

                return response()->json([
                    'success' => true,
                    'data' => $data,
                    'filename' => $filename,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Error al consultar ticket: '.$response->body(),
            ], $response->status());

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error de conexión: '.$e->getMessage()], 500);
        }
    }

    // NUEVO Método: Descarga archivo usando el endpoint correcto
    public function descargarArchivo($filename, $periodo, $numTicket = null, ?int $empresaId = null)
    {
        if (! preg_match('/^\d{6}$/', (string) $periodo)) {
            return response()->json(['success' => false, 'message' => 'Periodo inválido. Use formato YYYYMM.'], 422);
        }

        if ($empresaId) {
            [$empresa, $error] = $this->validarEmpresaSire($empresaId);
        } else {
            [$empresa, $error] = $this->empresaValidaDesdeRequest();
        }
        if ($error) {
            return $error;
        }

        if (! $numTicket) {
            Log::warning('SIRE: descargarArchivo sin numTicket explícito.');
        }

        $url = $this->sire->urlArchivoReporte($filename, $periodo, $numTicket);

        Log::info("SIRE: Descargando archivo $filename. URL: $url", ['empresa_id' => $empresa->id]);

        try {
            $response = $this->sire->request($url, 'get', [], $empresa->id);

            if ($response->successful()) {
                $fileContent = $response->body();
                // Validar si es realmente un zip
                if (str_starts_with($fileContent, '{') && str_contains($fileContent, 'error')) {
                    Log::error("SIRE: Error en contenido de archivo: $fileContent");

                    return response()->json(['success' => false, 'message' => 'Error descargando archivo (contenido JSON inválido).']);
                }

                // Guardar y procesar
                $tempZipPath = storage_path('app/temp_sire_'.$periodo.'_'.uniqid().'.zip');
                file_put_contents($tempZipPath, $fileContent);

                Log::info("SIRE: Archivo guardado temporalmente en $tempZipPath");

                $zip = new \ZipArchive;
                if ($zip->open($tempZipPath) === true) {
                    $txtContent = '';
                    $foundTxt = false;

                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $name = $zip->getNameIndex($i);
                        Log::info("SIRE: Archivo en ZIP: $name");
                        if (str_ends_with(strtolower($name), '.txt')) {
                            $txtContent = $zip->getFromIndex($i);
                            $foundTxt = true;
                            break;
                        }
                    }
                    $zip->close();
                    unlink($tempZipPath);

                    if ($foundTxt) {
                        return $this->procesarTxtPropuesta($txtContent, $periodo, $empresa->id);
                    }

                    return response()->json(['success' => false, 'message' => 'No se encontró archivo TXT dentro del ZIP.']);
                }

                return response()->json(['success' => false, 'message' => 'No se pudo abrir el archivo ZIP.']);
            }

            return response()->json(['success' => false, 'message' => 'Error al descargar archivo: '.$response->body()]);

        } catch (\Exception $e) {
            Log::error('SIRE: Error descargarArchivo: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Excepción al descargar archivo: '.$e->getMessage()]);
        }
    }

    public function descargarPropuesta($numTicket, $periodo)
    {
        // 1. Validar empresa y consultar estado del ticket para obtener el filename
        [$empresa, $error] = $this->empresaValidaDesdeRequest();
        if ($error) {
            return $error;
        }

        $statusResp = $this->consultarTicketDescarga($numTicket, $periodo);
        $statusData = $statusResp->getData();

        if (! ($statusData->success ?? false)) {
            return $statusResp;
        }

        $filename = $statusData->filename ?? null;

        if (! $filename) {
            return response()->json(['success' => false, 'message' => 'El ticket no retorna un nombre de archivo aún (Probablemente en proceso).']);
        }

        // 2. Descargar usando el filename Y el numTicket
        return $this->descargarArchivo($filename, $periodo, $numTicket, $empresa->id);
    }

    private function procesarTxtPropuesta($content, $periodo, ?int $empresaId = null)
    {
        if (! $empresaId) {
            $empresaRequest = $this->empresaSolicitada();
            $empresaId = $empresaRequest ? $empresaRequest->id : null;
        }

        if (! $empresaId) {
            return response()->json(['success' => false, 'message' => 'Seleccione una empresa.'], 422);
        }

        $empresa = \App\Models\Empresa::find($empresaId);
        if (! $empresa) {
            return response()->json(['success' => false, 'message' => 'La empresa seleccionada no existe.'], 422);
        }

        $lines = explode("\n", $content);
        $count = 0;
        $encontrados = 0;
        $actualizados = 0;
        $foundIds = [];

        Log::info('SIRE: Procesando TXT con '.count($lines).' lineas.', ['empresa_id' => $empresaId, 'periodo' => $periodo]);

        foreach ($lines as $line) {
            $parts = explode('|', $line);
            if (count($parts) < 8) {
                continue;
            }

            $serie = null;
            $numero = null;
            $tipoDoc = null;

            foreach ($parts as $index => $part) {
                $campo = trim($part);
                if (preg_match('/^[FB][A-Z0-9]{3}$/', $campo)) {
                    $serie = $campo;
                    if (isset($parts[$index + 1]) && is_numeric(trim($parts[$index + 1]))) {
                        $numero = (int) trim($parts[$index + 1]);
                        if (isset($parts[$index - 1])) {
                            $tipoDoc = trim($parts[$index - 1]);
                        }
                    }
                    break;
                }
            }

            if ($serie && $numero) {
                $tipoDocId = match ($tipoDoc) {
                    '01' => 1,
                    '03' => 3,
                    '07' => 4,
                    '08' => 5,
                    default => null
                };

                if ($tipoDocId) {
                    // IMPORTANTE: la búsqueda se limita a la empresa duplicada/sincronizada.
                    $comprobante = \App\Models\Comprobante::where('empresa_id', $empresaId)
                        ->where('serie', $serie)
                        ->where('numero', $numero)
                        ->where('tipo_documento_id', $tipoDocId)
                        ->first();

                    if ($comprobante) {
                        $foundIds[] = $comprobante->id;
                        $encontrados++;
                        $updated = false;

                        if ($comprobante->estado_sire != 1) {
                            $comprobante->estado_sire = 1;
                            $updated = true;
                        }

                        // Si está en SIRE, está aceptado en SUNAT
                        if ($comprobante->estado_sunat != 1) {
                            $comprobante->estado_sunat = 1;
                            $comprobante->enviado_sunat = 1;
                            $comprobante->cod_sunat = 0;
                            $comprobante->des_sunat = 'Sincronizado via SIRE';
                            $updated = true;
                        }

                        if ($updated) {
                            $comprobante->save();
                            $actualizados++;
                        }
                    }
                }
            }
            $count++;
        }

        // Documentos del periodo de ESTA empresa que no figuran en la propuesta.
        // Solo es informativo: no se marcan como rechazados/anulados automáticamente.
        $year = substr($periodo, 0, 4);
        $month = substr($periodo, 4, 2);

        $missingQuery = \App\Models\Comprobante::where('empresa_id', $empresaId)
            ->whereYear('fecha_de_emision', $year)
            ->whereMonth('fecha_de_emision', $month)
            ->whereIn('tipo_documento_id', [1, 3])
            ->where('anulado', 0)
            ->where('eliminado', 0)
            ->where('estado_sunat', '!=', 1);

        if (! empty($foundIds)) {
            $missingQuery->whereNotIn('id', $foundIds);
        }

        $noEncontrados = $missingQuery->count();

        Log::info("SIRE: Empresa {$empresa->id} ({$empresa->ruc}) periodo {$periodo}: {$count} lineas, {$encontrados} encontrados, {$actualizados} actualizados, {$noEncontrados} no encontrados.");

        return response()->json([
            'success' => true,
            'message' => "Proceso completado. Se analizaron {$count} líneas, se encontraron {$encontrados} comprobantes en SIRE ({$actualizados} actualizados) y {$noEncontrados} comprobantes del periodo no figuran en la propuesta.",
            'resumen' => [
                'periodo' => $periodo,
                'empresa_id' => $empresaId,
                'lineas' => $count,
                'encontrados' => $encontrados,
                'actualizados' => $actualizados,
                'no_encontrados' => $noEncontrados,
            ],
        ]);
    }
}
