<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntidadComercial;
use App\Models\ImportFact;
use App\Models\ImportFactDet;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SireSunatController extends Controller
{
    public function index()
    {
        $empresas = \App\Models\Empresa::where('activo', 1)->get();

        return view('admin.sire.index', compact('empresas'));
    }
    private function getToken(?int $empresaId = null)
    {
        try {
            $cacheKey = 'sunat_token' . ($empresaId ? '_' . $empresaId : '');
            $cachedToken = Cache::get($cacheKey);
            if ($cachedToken) {
                Log::info('TOKEN CACHEADO usado', ['empresa_id' => $empresaId, 'key' => $cacheKey]);
                return $cachedToken;
            }

            if ($empresaId) {
                $empresa = \App\Models\Empresa::find($empresaId);
            } else {
                $empresa = \App\Models\Empresa::first();
            }

            Log::info('SOLICITANDO TOKEN SUNAT', [
                'empresa_id'   => $empresa ? $empresa->id : 'null',
                'empresa'      => $empresa ? $empresa->empresa : 'null',
                'ruc'          => $empresa ? $empresa->ruc : 'null',
                'user_sunat'   => $empresa ? $empresa->user_sunat : 'null',
                'client_id_ok' => $empresa && !empty($empresa->sunat_client_id),
                'secret_ok'    => $empresa && !empty($empresa->sunat_client_secret),
            ]);

            if (!$empresa) {
                return response()->json(['error' => 'No se encontró empresa configurada.'], 500);
            }

            $clientId = $empresa->sunat_client_id;
            $baseUrl = 'https://api-seguridad.sunat.gob.pe/v1/clientessol/{client_id}/oauth2/token/';
            $url = str_replace('{client_id}', $clientId, $baseUrl);

            Log::info('POST TOKEN URL', ['url' => $url]);

            $response = Http::asForm()->post($url, [
                'grant_type' => 'password',
                'scope' => 'https://api-sire.sunat.gob.pe',
                'client_id' => $clientId,
                'client_secret' => $empresa->sunat_client_secret,
                'username' => $empresa->ruc . $empresa->user_sunat,
                'password' => $empresa->pwd_sunat,
            ]);

            Log::info('RESPUESTA TOKEN', [
                'status' => $response->status(),
                'body'   => Str::limit($response->body(), 300),
            ]);

            $tokenData = $response->json();

            if (isset($tokenData['expires_in'])) {
                $cacheDuration = $tokenData['expires_in'] - 600; // 10 minutos menos que la expiración
                Cache::put($cacheKey, $tokenData, $cacheDuration);
            }

            return $tokenData;
        } catch (\Exception $e) {
            Log::error('Error obteniendo token de SUNAT: '.$e->getMessage(), [
                'exception' => get_class($e),
                'trace'     => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'No se pudo obtener el token.'], 500);
        }
    }

    private function getApiResponse($url)
    {
        $tokenData = $this->getToken();
        if ($tokenData instanceof \Illuminate\Http\JsonResponse) {
            return $tokenData;
        }
        Log::info($tokenData);
        if (! isset($tokenData['access_token'])) {
            return response()->json(['error' => 'No se pudo obtener token.'], 401);
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$tokenData['access_token']}",
                'Content-Type' => 'application/json;charset=utf-8',
                'Accept' => 'application/json, text/plain, */*',
                'Accept-Encoding' => 'gzip, deflate, br, zstd',
                'Accept-Language' => 'es-PE,es;q=0.9,en-US;q=0.8,en;q=0.7,es-419;q=0.6',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36',
                'Cache-Control' => 'no-cache',
                'Connection' => 'keep-alive',
                'Host' => 'api-cpe.sunat.gob.pe',
                'Origin' => 'https://e-factura.sunat.gob.pe',
                'Referer' => 'https://e-factura.sunat.gob.pe/',
                'sec-ch-ua' => '"Google Chrome";v="141", "Not?A_Brand";v="8", "Chromium";v="141"',
                'sec-ch-ua-mobile' => '?0',
                'sec-ch-ua-platform' => '"Windows"',
                'Sec-Fetch-Site' => 'same-site',
                'Sec-Fetch-Mode' => 'cors',
                'Sec-Fetch-Dest' => 'empty',
            ])
                ->timeout(30)
                ->withOptions([
                    'http_errors' => false,
                    'allow_redirects' => true,
                    'verify' => true,
                ])
                ->get($url);

            // Obtener el cuerpo de la respuesta
            $body = $response->body();

            // Si la respuesta está comprimida con gzip, descomprimir
            $contentEncoding = $response->header('Content-Encoding');
            if ($contentEncoding && strpos($contentEncoding, 'gzip') !== false) {
                $body = gzdecode($body);
            }

            // Convertir JSON en objeto/array
            $data = json_decode($body);

            // Verificar que la respuesta sea válida
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('Error al decodificar JSON: '.json_last_error_msg());

                return response()->json(['error' => 'Error al decodificar JSON: '.json_last_error_msg()], 500);
            }

            // Devolver el objeto directamente en lugar de envolverlo en response()->json()
            return $data;
        } catch (\Exception $e) {
            Log::error('Error en la solicitud a SUNAT: '.$e->getMessage());

            return response()->json(['error' => 'Error en la conexión con SUNAT.'], 500);
        }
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
                    $importarController = new \App\Http\Controllers\Admin\ImportarController;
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
        $baseUrl = 'https://api-cpe.sunat.gob.pe/v1/contribuyente/consultacpe';
        $rptaValor = $rpta ?: '2';
        $url = $baseUrl."/comprobantes/$ruc-$tipoDoc-$serie-$numero-$rptaValor";
        $apiResponse = $this->getApiResponse($url);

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

    public function getComprobantesPorFecha($codEstado, $codDocIde, $fecEmisionIni, $fecEmisionFin)
    {
        $baseUrl = 'https://api-cpe.sunat.gob.pe/v1/contribuyente/consultacpe';
        $url = $baseUrl."/comprobantes/-{$codDocIde}-2?codEstado=$codEstado&codDocIde=$codDocIde&fecEmisionIni=$fecEmisionIni&fecEmisionFin=$fecEmisionFin";
        $apiResponse = $this->getApiResponse($url);

        // Si es un JsonResponse, significa que hubo un error
        if ($apiResponse instanceof \Illuminate\Http\JsonResponse) {
            return $apiResponse; // Devolver el error directamente
        }

        // Si llegamos aquí, $apiResponse es el objeto decodificado directamente
        if (! isset($apiResponse->comprobantes) || empty($apiResponse->comprobantes)) {
            return response()->json(['status' => 404, 'message' => 'No se encontraron comprobantes.'], 404);
        }

        foreach ($apiResponse->comprobantes as $comprobante) {
            ImportFact::updateOrCreate(
                [
                    'ruc' => $comprobante->datosEmisor->numRuc,
                    'nro_factura' => "$comprobante->numSerie-$comprobante->numCpe",
                ],
                [
                    'desRazonSocialEmis' => substr($comprobante->datosEmisor->desRazonSocialEmis, 0, 50),
                    'fecha' => Carbon::createFromFormat('d/m/Y', $comprobante->fecEmision)->format('Y-m-d'),
                    'indEstadoCpe' => $comprobante->indEstadoCpe,
                    'indProcedencia' => $comprobante->indProcedencia,
                    'codCpe' => $codDocIde,
                ]
            );
        }

        return response()->json(['status' => 200, 'message' => 'Lista de comprobantes almacenada/actualizada correctamente.'], 200);
    }

    public function getComprobantesPorFechaSire($codEstado, $codDocIde, $fecEmisionIni, $fecEmisionFin, ?int $empresaId = null)
    {
        Log::info('INI getComprobantesPorFechaSire', [
            'empresa_id' => $empresaId,
            'codDocIde'  => $codDocIde,
            'ini' => $fecEmisionIni,
            'fin' => $fecEmisionFin,
        ]);

        try {
            $fecEmisionIniDate = Carbon::createFromFormat('Y-m-d', $fecEmisionIni);
            $fecEmisionFinDate = Carbon::createFromFormat('Y-m-d', $fecEmisionFin);
        } catch (\Exception $e) {
            return $this->apiResponse(400, 'Formato de fecha inválido.');
        }

        $yearMonth = $fecEmisionIniDate->format('Ym');

        $url = "https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rce/propuesta/web/propuesta/{$yearMonth}/busqueda";
        $url .= "?codTipoOpe=2&fecEmisionIni={$fecEmisionIniDate->format('Y-m-d')}&fecEmisionFin={$fecEmisionFinDate->format('Y-m-d')}&page=1&perPage=50";

        // Agregar filtro por tipo de documento si se especifica
        if ($codDocIde && $codDocIde !== '0') {
            $url .= "&codTipoCDP={$codDocIde}";
        }

        $apiResponse = $this->getApiResponseSire($url, $empresaId);

        if ($apiResponse->status !== 200) {
            return $this->apiResponse($apiResponse->status, $apiResponse->message, $apiResponse->data);
        }
        $this->procesarRespuestaSireYGuardar($apiResponse, $codDocIde, $empresaId);

        // Obtener los registros recien importados para devolverlos
        $importados = ImportFact::with('empresa')
            ->whereBetween('fecha', [$fecEmisionIni, $fecEmisionFin])
            ->when($empresaId, fn($q) => $q->where('empresa_id', $empresaId))
            ->when($codDocIde && $codDocIde !== '0', fn($q) => $q->where('codCpe', $codDocIde))
            ->orderBy('fecha', 'desc')
            ->take(200)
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

        return $this->apiResponse(200, 'Comprobantes importados con exito.', $importados);
    }

    private function getApiResponseSire($url, ?int $empresaId = null)
    {
        $tokenData = $this->getToken($empresaId);

        if (! isset($tokenData['access_token'])) {
            Log::warning('SIN ACCESS TOKEN', ['token_keys' => array_keys($tokenData ?? [])]);
            return (object) [
                'status' => 404,
                'message' => 'No se pudo obtener token.',
                'data' => (object) [],
            ];
        }

        try {
            Log::info('LLAMANDO API SIRE', ['url' => $url]);

            $response = Http::withToken($tokenData['access_token'])
                ->acceptJson()
                ->timeout(30)
                ->get($url);

            Log::info('RESPUESTA SIRE', [
                'status' => $response->status(),
                'body_preview' => Str::limit($response->body(), 500),
            ]);

            $data = $response->object();

            if (! $data || ! isset($data->paginacion->totalRegistros)) {
                Log::warning('RESPUESTA SIRE INVÁLIDA', ['data' => json_encode($data)]);
                return (object) [
                    'status' => 500,
                    'message' => 'Respuesta inválida del servicio externo.',
                    'data' => (object) [],
                ];
            }

            Log::info('SIRE TOTAL REGISTROS', ['total' => $data->paginacion->totalRegistros]);

            if ($data->paginacion->totalRegistros === 0) {
                return (object) [
                    'status' => 404,
                    'message' => 'No se encontraron comprobantes.',
                    'data' => (object) [],
                ];
            }

            return (object) [
                'status' => 200,
                'message' => 'Datos obtenidos correctamente.',
                'data' => $data,
            ];
        } catch (\Exception $e) {
            Log::error('EXCEPCION API SIRE', ['msg' => $e->getMessage(), 'url' => $url]);
            return (object) [
                'status' => 500,
                'message' => 'Error en la conexión: '.$e->getMessage(),
                'data' => (object) [],
            ];
        }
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
                    $importarController = new \App\Http\Controllers\Admin\ImportarController;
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

    public function getComprobanteHtml($ruc, $tipoDoc, $nroFactura, $tipoData = '2', ?int $empresaId = null)
    {
        $tokenData = $this->getToken($empresaId);
        if ($tokenData instanceof \Illuminate\Http\JsonResponse || ! isset($tokenData['access_token'])) {
            return false;
        }

        $url = "https://api-cpe.sunat.gob.pe/v1/contribuyente/consultacpe/comprobantes/{$ruc}-{$tipoDoc}-{$nroFactura}-{$tipoData}";

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$tokenData['access_token']}",
                'Content-Type' => 'application/json;charset=utf-8',
                'Accept' => 'application/json, text/plain, */*',
                'Accept-Encoding' => 'gzip, deflate, br, zstd',
                'Accept-Language' => 'es-PE,es;q=0.9,en-US;q=0.8,en;q=0.7,es-419;q=0.6',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36',
                'Cache-Control' => 'no-cache',
                'Connection' => 'keep-alive',
                'Host' => 'api-cpe.sunat.gob.pe',
                'Origin' => 'https://e-factura.sunat.gob.pe',
                'Referer' => 'https://e-factura.sunat.gob.pe/',
                'sec-ch-ua' => '"Google Chrome";v="141", "Not?A_Brand";v="8", "Chromium";v="141"',
                'sec-ch-ua-mobile' => '?0',
                'sec-ch-ua-platform' => '"Windows"',
                'Sec-Fetch-Site' => 'same-site',
                'Sec-Fetch-Mode' => 'cors',
                'Sec-Fetch-Dest' => 'empty',
            ])
                ->timeout(30)
                ->withOptions([
                    'http_errors' => false,
                    'allow_redirects' => true,
                    'verify' => true,
                ])
                ->get($url);

            // Obtener el cuerpo de la respuesta
            $body = $response->body();

            // Si la respuesta está comprimida con gzip, descomprimir
            $contentEncoding = $response->header('Content-Encoding');
            if ($contentEncoding && strpos($contentEncoding, 'gzip') !== false) {
                $body = gzdecode($body);
            }

            // Convertir JSON en objeto
            $data = json_decode($body);

            if (! $data || ! isset($data->comprobantes) || empty($data->comprobantes)) {
                return false;
            }

            return $this->generarHtmlComprobante($data->comprobantes[0]);
        } catch (\Exception $e) {
            Log::error('Error obteniendo HTML del comprobante: '.$e->getMessage());

            return false;
        }
    }

    private function generarHtmlComprobante($comprobante)
    {
        $tipoDoc = $comprobante->codCpe === '01' ? 'FACTURA' : 'NOTA DE CRÉDITO';

        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>'.$tipoDoc.' '.$comprobante->numSerie.'-'.$comprobante->numCpe.'</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 20px; }
        .company-info { border: 1px solid #000; padding: 10px; margin-bottom: 20px; }
        .doc-info { border: 1px solid #000; padding: 10px; margin-bottom: 20px; text-align: center; }
        .client-info { margin-bottom: 20px; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .items-table th, .items-table td { border: 1px solid #000; padding: 8px; text-align: left; }
        .items-table th { background-color: #f0f0f0; }
        .totals { text-align: right; }
        .total-amount { font-weight: bold; font-size: 16px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>'.$tipoDoc.' ELECTRÓNICA</h1>
    </div>
    
    <div class="company-info">
        <strong>EMISOR:</strong><br>
        RUC: '.$comprobante->datosEmisor->numRuc.'<br>
        '.$comprobante->datosEmisor->desRazonSocialEmis.'<br>
        '.($comprobante->datosEmisor->desNomComercialEmis ?? '').'<br>
        '.$comprobante->datosEmisor->desDirEmis.'<br>
    </div>
    
    <div class="doc-info">
        <strong>'.$comprobante->numSerie.'-'.str_pad($comprobante->numCpe, 8, '0', STR_PAD_LEFT).'</strong><br>
        Fecha de Emisión: '.$comprobante->fecEmision.'<br>
        Moneda: '.$comprobante->codMoneda.'
    </div>
    
    <div class="client-info">
        <strong>CLIENTE:</strong><br>
        RUC: '.$comprobante->datosReceptor->numDocIdeRecep.'<br>
        '.$comprobante->datosReceptor->desRazonSocialRecep.'<br>
        '.$comprobante->datosReceptor->dirDetCliente.'
    </div>
    
    <table class="items-table">
        <thead>
            <tr>
                <th>Cant.</th>
                <th>Unidad</th>
                <th>Código</th>
                <th>Descripción</th>
                <th>Valor Unit.</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>';

        foreach ($comprobante->informacionItems as $item) {
            $html .= '<tr>
                <td>'.number_format($item->cntItems, 2).'</td>
                <td>'.$item->desUnidadMedida.'</td>
                <td>'.$item->desCodigo.'</td>
                <td>'.$item->desItem.'</td>
                <td>S/ '.number_format($item->mtoValUnitario, 2).'</td>
                <td>S/ '.number_format($item->mtoImpTotal, 2).'</td>
            </tr>';
        }

        $html .= '</tbody>
    </table>
    
    <div class="totals">
        <p><strong>Total Exonerado: S/ '.number_format($comprobante->procedenciaMasiva->mtoTotalValVentaExonerado ?? 0, 2).'</strong></p>
        <p><strong>IGV: S/ '.number_format($comprobante->procedenciaMasiva->mtoSumIGV ?? 0, 2).'</strong></p>
        <p class="total-amount"><strong>TOTAL: S/ '.number_format($comprobante->procedenciaMasiva->mtoImporteTotal ?? 0, 2).'</strong></p>
        <p><em>'.($comprobante->desMtoTotalLetras ?? '').'</em></p>
    </div>
    
</body>
</html>';

        return $html;
    }

    private function makeSireRequest($url, $method = 'get', $data = [], ?int $empresaId = null)
    {
        if (! $empresaId && request()->filled('empresa_id')) {
            $empresaId = (int) request('empresa_id');
        }

        $tokenData = $this->getToken($empresaId);
        if ($tokenData instanceof \Illuminate\Http\JsonResponse) {
            throw new \Exception('Error obteniendo token');
        }
        $token = $tokenData['access_token'];

        $headers = [
            'Authorization' => "Bearer {$token}",
            'Accept' => 'application/json, text/plain, */*',
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            // Headers importantes que pueden faltar
            'sec-ch-ua' => '"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
            'sec-ch-ua-mobile' => '?0',
            'sec-ch-ua-platform' => '"Windows"',
        ];

        // Para SIRE a veces el Host varia, pero Http Client lo maneja.
        // Importante: No forzar Host si no es estrictamente necesario, pero si Host header fijo ayuda.
        // 'Host' => 'api-sire.sunat.gob.pe'

        $http = Http::withHeaders($headers)
            ->timeout(60) // Aumentar timeout por si acaso
            ->withOptions([
                'http_errors' => false,
                'verify' => true,
            ]);

        if ($method == 'get') {
            return $http->get($url);
        } else {
            return $http->post($url, $data);
        }
    }

    // Método actualizado: solicita descarga y retorna ticket
    public function solicitarDescargaPropuesta($periodo)
    {
        $url = "https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvie/propuesta/web/propuesta/{$periodo}/exportapropuesta?codTipoArchivo=0&codTipoOpc=1";
        Log::info("SIRE: Solicitando descarga propuesta. URL: $url");

        try {
            $response = $this->makeSireRequest($url);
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
        // Se requiere el periodo para perIni y perFin
        // Ahora viene como argumento de ruta, asegurando su presencia.
        if (! $periodo) {
            Log::warning('SIRE: consultarTicketDescarga sin periodo. Usando validacion basica.');
        }

        // URL correcta proporcionada por usuario
        // https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/gestionprocesosmasivos/web/masivo/consultaestadotickets
        // ?perIni=202512&perFin=202512&page=1&perPage=20&numTicket=20250300000049&codOrigenEnvio=1&codLibro=140000

        $url = 'https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/gestionprocesosmasivos/web/masivo/consultaestadotickets'.
               "?perIni={$periodo}&perFin={$periodo}&page=1&perPage=20&numTicket={$numTicket}&codOrigenEnvio=1&codLibro=140000";

        Log::info("SIRE: Consultando ticket $numTicket. URL: $url");

        try {
            $response = $this->makeSireRequest($url);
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
    public function descargarArchivo($filename, $periodo, $numTicket = null)
    {
        // URL correcta proporcionada por usuario
        // https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/gestionprocesosmasivos/web/masivo/archivoreporte
        // ?nomArchivoReporte=...&codTipoArchivoReporte=00&codLibro=140000&perTributario=...&codProceso=10&numTicket=...

        if (! $numTicket) {
            // Si no se pasa numTicket, intentar recuperarlo de request o fallar?
            // Asumimos que quien llama a esto (descargarPropuesta) lo tiene.
            Log::warning('SIRE: descargarArchivo sin numTicket explícito.');
        }

        $url = 'https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rvierce/gestionprocesosmasivos/web/masivo/archivoreporte'.
               "?nomArchivoReporte={$filename}&codTipoArchivoReporte=00&codLibro=140000&perTributario={$periodo}&codProceso=10&numTicket={$numTicket}";

        Log::info("SIRE: Descargando archivo $filename. URL: $url");

        try {
            $response = $this->makeSireRequest($url);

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
                        return $this->procesarTxtPropuesta($txtContent, $periodo);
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
        // 1. Consultar estado del ticket para obtener el filename
        // Asegurar que request tenga el periodo para consultarTicketDescarga
        request()->merge(['periodo' => $periodo]);

        $statusResp = $this->consultarTicketDescarga($numTicket, $periodo);
        $statusData = $statusResp->getData();

        if (! $statusData->success) {
            return response()->json($statusData);
        }

        $filename = $statusData->filename ?? null;

        if (! $filename) {
            return response()->json(['success' => false, 'message' => 'El ticket no retorna un nombre de archivo aún (Probablemente en proceso).']);
        }

        // 2. Descargar usando el filename Y el numTicket
        return $this->descargarArchivo($filename, $periodo, $numTicket);
    }

    private function procesarTxtPropuesta($content, $periodo)
    {
        $lines = explode("\n", $content);
        $count = 0;
        $matches = 0;
        $foundIds = [];

        Log::info('SIRE: Procesando TXT con '.count($lines).' lineas.');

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
                    $comprobante = \App\Models\Comprobante::where('serie', $serie)
                        ->where('numero', $numero)
                        ->where('tipo_documento_id', $tipoDocId)
                        ->first();

                    if ($comprobante) {
                        $foundIds[] = $comprobante->id;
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
                            $matches++;
                        }
                    }
                }
            }
            $count++;
        }

        // Identificar documentos del periodo que NO están en la propuesta
        $year = substr($periodo, 0, 4);
        $month = substr($periodo, 4, 2);

        $missingComprobantes = \App\Models\Comprobante::whereYear('fecha_de_emision', $year)
            ->whereMonth('fecha_de_emision', $month)
            ->whereIn('tipo_documento_id', [1, 3])
            ->whereNotIn('id', $foundIds)
            ->where('estado_sunat', '!=', 1)
            ->where('anulado', 0)
            ->where('eliminado', 0)
            ->get();

        $anulados = 0;
        foreach ($missingComprobantes as $missing) {
            // Si pasaron más de 7 días desde la emisión, marcar como rechazado/anulado por plazo
            // SUNAT permite 3 días para facturas y similar para boletas en SIRE
            if ($missing->fecha_de_emision && $missing->fecha_de_emision->diffInDays(now()) > 7) {
                $missing->update([
                    'estado_sunat' => 2, // Anulado/Rechazado
                    'enviado_sunat' => 1,
                    'des_sunat' => 'No encontrado en SIRE (Fuera de plazo)',
                ]);
                $anulados++;
            }
        }

        if ($matches > 0 || $anulados > 0) {
            Log::info("SIRE: Se actualizaron $matches comprobantes y se anularon $anulados por plazo.");
        }

        return response()->json([
            'success' => true,
            'message' => "Proceso completado. Se analizaron {$count} líneas, se validaron {$matches} comprobantes y se marcaron {$anulados} como fuera de plazo.",
        ]);
    }
}
