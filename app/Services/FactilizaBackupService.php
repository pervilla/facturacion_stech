<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\ImportFact;
use App\Models\ImportFactDet;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FactilizaBackupService
{
    private $config;

    public function __construct(Empresa $empresa = null)
    {
        if ($empresa) {
            $apiUrl = $empresa->factiliza_api_url;
            if (! $apiUrl || str_contains($apiUrl, '/xml')) {
                $apiUrl = 'https://api.factiliza.com/v1/sunat/json';
            }
            $this->config = [
                'api_url' => $apiUrl,
                'bearer_token' => $empresa->factiliza_bearer_token ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiI1NTgiLCJodHRwOi8vc2NoZW1hcy5taWNyb3NvZnQuY29tL3dzLzIwMDgvMDYvaWRlbnRpdHkvY2xhaW1zL3JvbGUiOiJjb25zdWx0b3IifQ.K8PwFsfNIpIl2ve0KJ2F08JZYLdGaBEx6_PvMRCm_Mw',
                'ruc' => $empresa->ruc,
                'usuario' => $empresa->factiliza_usuario ?: $empresa->user_sunat ?: '44282162',
                'password' => $empresa->factiliza_password ?: $empresa->pwd_sunat ?: 'Deimer04',
                'empresa_ruc' => $empresa->ruc,
            ];
        } else {
             // Fallback para no romper código antiguo que lo llame sin parámetros
             $this->config = [
                'api_url' => config('services.factiliza.api_url') ?? 'https://api.factiliza.com/v1/sunat/json',
                'bearer_token' => config('services.factiliza.bearer_token') ?? 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiI1NTgiLCJodHRwOi8vc2NoZW1hcy5taWNyb3NvZnQuY29tL3dzLzIwMDgvMDYvaWRlbnRpdHkvY2xhaW1zL3JvbGUiOiJjb25zdWx0b3IifQ.K8PwFsfNIpIl2ve0KJ2F08JZYLdGaBEx6_PvMRCm_Mw',
                'ruc' => config('services.sunat.empresa_ruc') ?? config('services.factiliza.ruc') ?? '20613974866',
                'usuario' => config('services.factiliza.usuario') ?? '44282162',
                'password' => config('services.factiliza.password') ?? 'Deimer04',
                'empresa_ruc' => config('services.sunat.empresa_ruc') ?? '20613974866',
            ];
        }
    }

    /**
     * Obtiene el detalle de un comprobante desde Factiliza Y LO GUARDA en BD
     *
     * @param  string  $rucProveedor  RUC del proveedor emisor
     * @param  string  $tipoDoc  Tipo de documento (01=Factura, 07=Nota de Crédito)
     * @param  string  $serie  Serie del comprobante
     * @param  string  $numero  Número correlativo del comprobante
     * @return array Respuesta procesada
     */
    public function getDetalleComprobante($rucProveedor, $tipoDoc, $serie, $numero)
    {
        $requestBody = [
            'ruc' => $this->config['ruc'],
            'usuario' => $this->config['usuario'],
            'password' => $this->config['password'],
            'proveedor' => $rucProveedor,
            'tipo_doc' => $tipoDoc,
            'serie' => $serie,
            'correlativo' => $numero,
        ];

        Log::info('FACTILIZA REQUEST', [
            'url'      => $this->config['api_url'],
            'body'     => array_merge($requestBody, ['password' => '***']),
            'token_preview' => substr($this->config['bearer_token'], 0, 20) . '...',
        ]);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$this->config['bearer_token'],
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
                ->timeout(30)
                ->post($this->config['api_url'], $requestBody);

            $statusCode = $response->status();
            $data = $response->json();

            Log::info('FACTILIZA RESPONSE', [
                'status'   => $statusCode,
                'body'     => $data,
            ]);

            if ($statusCode !== 200) {
                $errorMsg = "Error HTTP desde Factiliza: {$statusCode}";
                Log::error($errorMsg.' - '.($data['message'] ?? ''));

                return [
                    'status' => $statusCode,
                    'message' => $errorMsg.' - '.($data['message'] ?? 'Sin mensaje de error'),
                ];
            }

            if (! isset($data['success']) || $data['success'] !== true) {
                $errorMsg = $data['message'] ?? 'No se encontró el comprobante en Factiliza.';
                Log::warning("Factiliza: {$errorMsg}");

                return [
                    'status' => 404,
                    'message' => $errorMsg,
                ];
            }

            // Transformar la respuesta de Factiliza al formato esperado
            $transformedData = $this->transformarRespuestaFactiliza($data['data']);

            // Procesar y guardar el comprobante
            return $this->procesarRespuestaYGuardar($transformedData);

        } catch (\Exception $e) {
            $errorMsg = 'Error en Factiliza API: '.$e->getMessage();
            Log::error($errorMsg);

            return [
                'status' => 500,
                'message' => 'Error en la conexión con Factiliza: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Obtiene los datos del comprobante desde Factiliza SIN guardar en BD
     * Solo para visualización
     */
    public function getComprobanteSoloVista($rucProveedor, $tipoDoc, $serie, $numero)
    {
        $requestBody = [
            'ruc' => $this->config['ruc'],
            'usuario' => $this->config['usuario'],
            'password' => $this->config['password'],
            'proveedor' => $rucProveedor,
            'tipo_doc' => $tipoDoc,
            'serie' => $serie,
            'correlativo' => $numero,
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$this->config['bearer_token'],
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
                ->timeout(30)
                ->post($this->config['api_url'], $requestBody);

            $statusCode = $response->status();
            $data = $response->json();

            if ($statusCode !== 200 || ! isset($data['success']) || $data['success'] !== true) {
                return null;
            }

            // Retornar los datos directamente sin guardar
            return $data['data'];

        } catch (\Exception $e) {
            Log::error('Error al obtener comprobante desde Factiliza (solo vista): '.$e->getMessage());

            return null;
        }
    }

    /**
     * Transforma la respuesta de Factiliza al formato compatible con SUNAT
     */
    private function transformarRespuestaFactiliza($data)
    {
        $comprobante = (object) $data;

        return (object) [
            'numRuc' => $comprobante->numeroRuc ?? '',
            'desRazonSocialEmis' => $comprobante->razonSocial ?? '',
            'numSerie' => $comprobante->serieComprobante ?? '',
            'numCpe' => $comprobante->numeroComprobante ?? '',
            'fecEmision' => $comprobante->fechaEmision ?? '',
            'mtoImporteTotal' => $comprobante->montoTotalGeneral ?? 0,
            'mtoTotalValVenta' => $comprobante->totalValorVenta ?? 0,
            'mtoSumIGV' => $comprobante->totalIGV ?? 0,
            'codMoneda' => $comprobante->codigoMoneda ?? 'PEN',
            'numDocIdeRecep' => $comprobante->numeroDocumentoCliente ?? '',
            'desRazonSocialRecep' => $comprobante->nombreCliente ?? '',
            'informacionItems' => $this->transformarItems($comprobante->detalleComprobanteBean ?? []),
        ];
    }

    /**
     * Transforma los items de Factiliza al formato SUNAT
     */
    private function transformarItems($items)
    {
        return array_map(function ($item) {
            // Convertir a array si es objeto (recursivamente para objetos anidados)
            $itemArray = json_decode(json_encode($item), true);

            // Log para depuración
            if (empty($itemArray['descripcion'])) {
                Log::warning('Item sin descripción en transformarItems', [
                    'item_original' => $item,
                    'item_array' => $itemArray,
                ]);
            }

            return (object) [
                'numItem' => $itemArray['identificador'] ?? 0,
                'codProducto' => $itemArray['codigoItem'] ?? '',
                'desItem' => $itemArray['descripcion'] ?? '',
                'cantidad' => $itemArray['cantidad'] ?? 0,
                'mtoValorUnitario' => $itemArray['valorVtaUnitario'] ?? 0,
                'mtoValorVenta' => ($itemArray['cantidad'] ?? 0) * ($itemArray['valorVtaUnitario'] ?? 0),
                'codUnidadMedida' => $itemArray['codigoUnidadMedida'] ?? 'NIU',
            ];
        }, $items);
    }

    /**
     * Procesa la respuesta transformada y guarda en la base de datos
     */
    private function procesarRespuestaYGuardar($comprobante)
    {
        if (! isset($comprobante->informacionItems) || empty($comprobante->informacionItems)) {
            Log::warning('FACTILIZA: sin informacionItems en respuesta', ['keys' => array_keys((array) $comprobante)]);
            return ['status' => 400, 'message' => 'No se encontraron items en la respuesta de Factiliza.'];
        }

        if ((string) $comprobante->numDocIdeRecep !== $this->config['empresa_ruc']) {
            Log::warning('FACTILIZA: RUC receptor no coincide', [
                'receptor' => $comprobante->numDocIdeRecep ?? 'null',
                'empresa_ruc' => $this->config['empresa_ruc'],
            ]);
            return ['status' => 403, 'message' => 'El RUC no corresponde a la empresa.'];
        }

        $cliente = EntidadComercial::where('ruc', $comprobante->numRuc)->first();
        if (! $cliente) {
            Log::warning('FACTILIZA: proveedor no encontrado', ['ruc_proveedor' => $comprobante->numRuc]);
            return ['status' => 404, 'message' => 'Proveedor no encontrado en BD (RUC: '.($comprobante->numRuc ?? '?').')'];
        }

        // Calcular la fecha de vencimiento (30 días después de la emisión)
        $fechaEmision = Carbon::createFromFormat('d/m/Y', $comprobante->fecEmision);
        $fechaVencimiento = $fechaEmision->copy()->addDays(30);

        // Preparar datos de la factura
        $factura = [
            'RUC' => $comprobante->numRuc,
            'NRO_FACTURA' => $comprobante->numSerie.'-'.$comprobante->numCpe,
            'FECHA' => $fechaEmision->format('Y-m-d'),
            'FECHA_VEN' => $fechaVencimiento->format('Y-m-d'),
            'TOTAL' => $comprobante->mtoImporteTotal,
            'TOTAL_GRAVADA' => $comprobante->mtoTotalValVenta,
            'TOTAL_IGV' => $comprobante->mtoSumIGV,
            // NO incluir ESTADO aquí para no sobrescribir el estado existente
            'PROV_ID' => $cliente->id,
            'desRazonSocialEmis' => substr($comprobante->desRazonSocialEmis ?? '', 0, 50),
            'MONEDA' => $comprobante->codMoneda,
        ];

        // Verificar si el comprobante ya existe
        $comprobanteExistente = ImportFact::where('ruc', $factura['RUC'])
            ->where('nro_factura', $factura['NRO_FACTURA'])
            ->first();

        $esActualizacion = false;
        $esNuevo = false;

        if ($comprobanteExistente) {
            // Si existe, actualizar datos básicos SIN tocar el estado
            Log::info("Comprobante {$factura['NRO_FACTURA']} ya existe (ID: {$comprobanteExistente->id}), actualizando datos...");

            // Solo eliminar items si no tiene items o si está en estado 0
            $tieneItems = ImportFactDet::where('idfact', $comprobanteExistente->id)->exists();

            if (! $tieneItems || $comprobanteExistente->estado == 0) {
                ImportFactDet::where('idfact', $comprobanteExistente->id)->delete();
                $idImport = $comprobanteExistente->id;
                $esActualizacion = true;

                // Actualizar la factura existente SIN cambiar el estado
                $comprobanteExistente->update($factura);
            } else {
                // Si ya tiene items y no está en estado 0, no hacer nada
                Log::warning("Comprobante {$factura['NRO_FACTURA']} ya tiene items (Estado: {$comprobanteExistente->estado}). No se reimporta.");

                return [
                    'status' => 200,
                    'message' => 'El comprobante ya fue importado anteriormente.',
                ];
            }
        } else {
            // Crear la factura en la base de datos
            $nuevaFactura = ImportFact::create($factura);
            $idImport = $nuevaFactura->id;
            $esNuevo = true;
        }

        // Procesar items
        if (! empty($comprobante->informacionItems)) {
            // Obtener el siguiente ID disponible para esta factura
            $maxId = ImportFactDet::where('idfact', $idImport)->max('id') ?? 0;
            $nextId = $maxId + 1;

            foreach ($comprobante->informacionItems as $item) {
                $totalBruto = round($item->mtoValorUnitario * $item->cantidad, 4);
                $totalNeto = round($item->mtoValorUnitario * $item->cantidad * 1.18, 4);
                $igv = $totalNeto - $totalBruto;

                // Log para depuración
                $descripcion = trim($item->desItem ?? '');
                if (empty($descripcion)) {
                    Log::warning('Descripción vacía para item', [
                        'cod_prod' => $item->codProducto ?? '',
                        'item_completo' => $item,
                    ]);
                }

                ImportFactDet::create([
                    'id' => $nextId++,  // Generar ID secuencial
                    'idfact' => $idImport,
                    'cod_prod' => $item->codProducto ?? '',
                    'des_prod' => substr($descripcion, 0, 99),
                    'cantidad_ini' => floatval($item->cantidad ?? 0),  // Mantener decimales
                    'cantidad' => floatval($item->cantidad ?? 0),      // Mantener decimales
                    'precio' => floatval($item->mtoValUnitario ?? 0),
                    'total' => $totalBruto,
                    'total_sist' => $totalNeto,
                    'total_igv' => $igv,
                    'igv' => 1,
                ]);
            }

            // Auto-corregir códigos problemáticos y actualizar relaciones
            $importarController = new \App\Http\Controllers\Admin\ImportarController;
            $importarController->autoCorregirCodigos($idImport);

            $importarController->actualizar_relaciones_import_fact($cliente->id);

            // Establecer estado=1 cuando se importan items por primera vez
            // Esto aplica tanto para comprobantes nuevos como para existentes en estado=0
            if ($esNuevo || $esActualizacion) {
                ImportFact::where('id', $idImport)->update(['estado' => 1]);
            }
        }

        $mensaje = $esActualizacion
            ? 'Comprobante actualizado exitosamente desde Factiliza (servicio de respaldo).'
            : 'Comprobante importado con éxito desde Factiliza (servicio de respaldo).';

        return ['status' => 200, 'message' => $mensaje];
    }
}
