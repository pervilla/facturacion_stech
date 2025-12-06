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
    private function getToken()
    {
        try {
            $cachedToken = Cache::get('sunat_token');
            if ($cachedToken) {
                return $cachedToken;
            }

            $clientId = config('services.sunat.client_id');
            $baseUrl = config('services.sunat.auth_url');
            $url = str_replace('{client_id}', $clientId, $baseUrl);

            $response = Http::asForm()->post($url, [
                'grant_type' => 'password',
                'scope' => config('services.sunat.scope'),
                'client_id' => $clientId,
                'client_secret' => config('services.sunat.client_secret'),
                'username' => config('services.sunat.username'),
                'password' => config('services.sunat.password'),
            ]);

            $tokenData = $response->json();

            if (isset($tokenData['expires_in'])) {
                $cacheDuration = $tokenData['expires_in'] - 600; // 10 minutos menos que la expiración
                Cache::put('sunat_token', $tokenData, $cacheDuration);
            }

            return $tokenData;
        } catch (\Exception $e) {
            Log::error('Error obteniendo token de SUNAT: '.$e->getMessage());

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
    private function procesarRespuestaYGuardar($data)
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

        Log::info('Iniciando procesamiento de comprobantes', ['cantidad' => count($data->comprobantes)]);

        foreach ($data->comprobantes as $comprobante) {
            $nroFactura = "{$comprobante->numSerie}-{$comprobante->numCpe}";
            Log::info("Procesando comprobante {$nroFactura}");

            // Validamos que el receptor sea nuestra empresa
            if ((string) ($comprobante->datosReceptor->numDocIdeRecep ?? '') !== config('services.sunat.empresa_ruc')) {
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
                Log::warning("Comprobante {$nroFactura} no tiene informacionItems");
            }
        }

        Log::info('Procesamiento de comprobantes completado exitosamente');

        return response()->json(['status' => 200, 'message' => 'Comprobantes importados con éxito.'], 200);
    }

    public function getDetalleComprobante($ruc, $tipoDoc, $serie, $numero, $rpta)
    {
        $url = config('services.sunat.base_url')."/comprobantes/$ruc-$tipoDoc-$serie-$numero-$rpta";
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

        return $this->procesarRespuestaYGuardar($apiResponse);
    }

    public function getComprobantesPorFecha($codEstado, $codDocIde, $fecEmisionIni, $fecEmisionFin)
    {
        $url = config('services.sunat.base_url')."/comprobantes/-{$codDocIde}-2?codEstado=$codEstado&codDocIde=$codDocIde&fecEmisionIni=$fecEmisionIni&fecEmisionFin=$fecEmisionFin";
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

    public function getComprobantesPorFechaSire($codEstado, $codDocIde, $fecEmisionIni, $fecEmisionFin)
    {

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

        $apiResponse = $this->getApiResponseSire($url);

        if ($apiResponse->status !== 200) {
            return $this->apiResponse($apiResponse->status, $apiResponse->message, $apiResponse->data);
        }
        $this->procesarRespuestaSireYGuardar($apiResponse, $codDocIde);

        return $this->apiResponse(200, 'Comprobantes importados con éxito.');
    }

    private function getApiResponseSire($url)
    {
        $tokenData = $this->getToken(); // Asegúrate de tener este método en tu controlador o moverlo a un servicio

        if (! isset($tokenData['access_token'])) {
            return (object) [
                'status' => 404,
                'message' => 'No se pudo obtener token.',
                'data' => (object) [],
            ];
        }

        try {

            $response = Http::withToken($tokenData['access_token'])
                ->acceptJson()
                ->timeout(30)
                ->get($url);
            // dd($response);
            $data = $response->object();

            if (! $data || ! isset($data->paginacion->totalRegistros)) {
                return (object) [
                    'status' => 500,
                    'message' => 'Respuesta inválida del servicio externo.',
                    'data' => (object) [],
                ];
            }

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
            return (object) [
                'status' => 500,
                'message' => 'Error en la conexión: '.$e->getMessage(),
                'data' => (object) [],
            ];
        }
    }

    public function procesarRespuestaSireYGuardar(object $apiResponse, $codDocIde = null): bool
    {
        $data = $apiResponse->data ?? null;

        if (! $data || ! isset($data->registros) || ! is_array($data->registros)) {
            return false;
        }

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
            if ((string) $rucReceptor !== config('services.sunat.empresa_ruc')) {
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
                    'desRazonSocialEmis' => Str::limit(trim($razonSocial), 47),
                    'codCpe' => $codDocIde ?? $comprobante->codTipoCDP ?? null,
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

    public function getComprobanteHtml($ruc, $tipoDoc, $nroFactura, $tipoData = '2')
    {
        $tokenData = $this->getToken();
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
}
