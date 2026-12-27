<?php

namespace App\Services;

use App\Models\Almacene;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\Igv;
use App\Models\ProductoUnidad;
use App\Models\Traslado;
use Carbon\Carbon;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Direction;
use Greenter\Model\Despatch\Driver;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Despatch\Vehicle;
use Greenter\Api as GreenterApi;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Voided\Voided;
use Greenter\See;
use Greenter\Ws\Services\SunatEndpoints;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Greenter\Model\Voided\VoidedDetail;

class SunatIntegration
{
    private const TIMEOUT = 60; // Timeout en segundos

    private $see;

    private $company;

    private const CONNECTION_TIMEOUT = 60; // Timeout para la conexión (segundos)

    private const EXECUTION_TIMEOUT = 60;  // Timeout para la ejecución (segundos)

    private const CONNECTION_RETRIES = 2;  // Intentos de reconexión

    public function __construct(Empresa $empresa)
    {
        $this->initializeSee($empresa);
        $this->initializeCompany($empresa);
    }

    private function initializeSee(Empresa $empresa)
    {
        $produccionPermitida = app()->environment('production')
            && (bool) config('services.sunat.enabled', false)
            && $empresa->service === 'FE_PRODUCCION';

        $endpoint = $produccionPermitida
            ? SunatEndpoints::FE_PRODUCCION
            : SunatEndpoints::FE_BETA;

        $this->see = new See;
        $this->see->setCertificate(Storage::disk('certificado')->get($empresa->certificate));
        $this->see->setService($endpoint);
        $this->see->setClaveSOL($empresa->ruc, $empresa->user_sunat, $empresa->pwd_sunat);

        // Configurar timeout usando métodos disponibles en Greenter 5.1.1
        $this->configureTimeouts();
    }

    private function configureTimeouts()
    {
        // Método alternativo para configurar timeouts en Greenter 5.1.1
        if (method_exists($this->see, 'setConnectionTimeout')) {
            $this->see->setConnectionTimeout(self::TIMEOUT);
        }

        if (method_exists($this->see, 'setExecutionTimeout')) {
            $this->see->setExecutionTimeout(self::TIMEOUT);
        }
    }

    private function initializeCompany(Empresa $empresa)
    {
        $address = (new Address)
            ->setUbigueo($empresa->ubigeo)
            ->setDepartamento($empresa->departamento)
            ->setProvincia($empresa->provincia)
            ->setDistrito($empresa->distrito)
            ->setUrbanizacion($empresa->urbanizacion)
            ->setDireccion($empresa->domicilio_fiscal)
            ->setCodLocal(str_pad($empresa->codlocal, 4, '0', STR_PAD_LEFT));

        $this->company = (new Company)
            ->setRuc(Str::of($empresa->ruc)->trim())
            ->setRazonSocial($empresa->empresa)
            ->setNombreComercial($empresa->nombre_comercial)
            ->setAddress($address);
    }

    public function sendInvoice(Comprobante $comprobante, $items)
    {
        try {
            // Validar datos mínimos antes de proceder
            if (empty($comprobante->serie) || empty($comprobante->numero)) {
                throw new \Exception('Serie o número de comprobante inválido');
            }

            if ($items->isEmpty()) {
                throw new \Exception('El comprobante no tiene items');
            }

            $invoice = $this->createInvoice($comprobante, $items);

            return $this->sendToSunat($invoice, $comprobante);
        } catch (\Exception $e) {
            Log::error('Error en SunatIntegration::sendInvoice', [
                'comprobante_id' => $comprobante->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Actualizar estado del comprobante
            $comprobante->update([
                'cod_sunat' => 500,
                'enviado_sunat' => 0,
                'estado_sunat' => 3, // Error
                'des_sunat' => Str::limit($e->getMessage(), 47),
            ]);

            return [
                'success' => false,
                'message' => 'Error al procesar el comprobante: '.$e->getMessage(),
                'code' => 500,
                'hash' => '',
            ];
        }
    }

    public function sendDespatch(Comprobante $guia, Traslado $traslado): array
    {
        $oldSee = $this->see;

        try {
            $guia->loadMissing(['items.unidad.medida', 'items.producto', 'almacen']);
            $empresa = Empresa::find($guia->empresa_id);
            $origen = Almacene::with('empresa')->find($traslado->almacen_origen_id);
            $destino = Almacene::with('empresa')->find($traslado->almacen_destino_id);
            $empresaDestino = $destino?->empresa;

            if (! $empresa || ! $origen || ! $destino || ! $empresaDestino) {
                throw new RuntimeException('Falta empresa o almacenes para generar la guía electrónica.');
            }
            if (! $empresa->transporte_placa || ! $empresa->transporte_chofer_doc || ! $empresa->transporte_chofer_nombres) {
                throw new RuntimeException('Configure placa y datos del chofer en la empresa para enviar la guía electrónica.');
            }
            if ($guia->items->isEmpty()) {
                throw new RuntimeException('La guía no tiene productos.');
            }

            $empresaOrigen = $origen->empresa ?: $empresa;
            $esIntercompany = $empresaOrigen->id !== $empresaDestino->id;
            $fecha = Carbon::parse($traslado->fecha);

            $client = (new Client)
                ->setTipoDoc('6')
                ->setNumDoc(trim((string) $empresaDestino->ruc))
                ->setRznSocial(trim((string) $empresaDestino->empresa));

            $partida = new Direction(
                $origen->ubigeo ?: $empresaOrigen->ubigeo ?: '150101',
                $origen->alm_direccion ?: $empresaOrigen->domicilio_fiscal ?: 'SIN DIRECCION'
            );
            $llegada = new Direction(
                $destino->ubigeo ?: $empresaDestino->ubigeo ?: '150101',
                $destino->alm_direccion ?: $empresaDestino->domicilio_fiscal ?: 'SIN DIRECCION'
            );
            if (! empty($origen->codigo_establecimiento)) {
                $partida->setCodLocal($origen->codigo_establecimiento)->setRuc((string) $empresaOrigen->ruc);
            }
            if (! empty($destino->codigo_establecimiento)) {
                $llegada->setCodLocal($destino->codigo_establecimiento)->setRuc((string) $empresaDestino->ruc);
            }

            $shipment = (new Shipment)
                ->setCodTraslado($esIntercompany ? '01' : '04')
                ->setDesTraslado($esIntercompany ? 'VENTA' : 'TRASLADO ENTRE ESTABLECIMIENTOS')
                ->setModTraslado('02')
                ->setFecTraslado($fecha)
                ->setPesoTotal(1)
                ->setUndPesoTotal('KGM')
                ->setNumBultos(1)
                ->setPartida($partida)
                ->setLlegada($llegada)
                ->setIndTransbordo(false)
                ->setVehiculo((new Vehicle)->setPlaca($empresa->transporte_placa))
                ->setChoferes([
                    (new Driver)
                        ->setTipo('Principal')
                        ->setTipoDoc($empresa->transporte_chofer_tipo_doc ?: '1')
                        ->setNroDoc($empresa->transporte_chofer_doc)
                        ->setNombres($empresa->transporte_chofer_nombres)
                        ->setApellidos($empresa->transporte_chofer_apellidos ?: '')
                        ->setLicencia($empresa->transporte_chofer_licencia ?: ''),
                ]);

            $details = [];
            foreach ($guia->items as $item) {
                $unidadCode = $item->unidad->medida->medida_codigo_unidad ?? 'NIU';
                $details[] = (new DespatchDetail)
                    ->setCodigo((string) $item->producto_id)
                    ->setDescripcion($item->descripcion ?: 'Producto')
                    ->setUnidad($unidadCode)
                    ->setCantidad((float) $item->cantidad);
            }

            $despatch = (new Despatch)
                ->setVersion('2022')
                ->setTipoDoc('09')
                ->setSerie($guia->serie)
                ->setCorrelativo(str_pad($guia->numero, 8, '0', STR_PAD_LEFT))
                ->setFechaEmision(Carbon::parse($guia->fecha_de_emision))
                ->setObservacion($guia->observaciones)
                ->setCompany($this->company)
                ->setDestinatario($client)
                ->setEnvio($shipment)
                ->setDetails($details);

            [$greClientId, $greClientSecret] = $empresa->credencialesGre();
            if (! $greClientId || ! $greClientSecret) {
                throw new RuntimeException('Configure client_id y client_secret de SUNAT API (GRE) en la empresa.');
            }

            $produccion = app()->environment('production')
                && (bool) config('services.sunat.enabled', false)
                && $empresa->service === 'FE_PRODUCCION';
            $endpoints = $produccion
                ? ['auth' => 'https://api-seguridad.sunat.gob.pe/v1', 'cpe' => 'https://api-cpe.sunat.gob.pe/v1']
                : ['auth' => 'https://api-seguridad.sunat.gob.pe/v1', 'cpe' => 'https://api-cpe.sunat.gob.pe/v1'];

            $api = new GreenterApi($endpoints);
            $api->setApiCredentials($greClientId, $greClientSecret);
            $api->setClaveSOL($empresa->ruc, $empresa->user_sunat, $empresa->pwd_sunat);
            $api->setCertificate(Storage::disk('certificado')->get($empresa->certificate));

            $result = $api->send($despatch);

            if ($api->getLastXml()) {
                Storage::disk('facturas')->put($despatch->getName().'.xml', $api->getLastXml());
            }

            if (! $result->isSuccess()) {
                $error = $result->getError();
                $errorCode = is_numeric($error->getCode()) ? (int) $error->getCode() : 500;
                $errorMessage = $error->getMessage();
                Log::warning('SUNAT guía rechazada en envío', [
                    'guia_id' => $guia->id,
                    'code' => $errorCode,
                    'message' => $errorMessage,
                ]);
                $guia->update([
                    'cod_sunat' => $errorCode,
                    'enviado_sunat' => 1,
                    'estado_sunat' => $this->determineState($errorCode),
                    'des_sunat' => Str::limit($errorMessage, 47),
                ]);

                return [
                    'success' => false,
                    'message' => $errorMessage,
                    'code' => $errorCode,
                    'hash' => '',
                ];
            }

            $ticket = $result->getTicket();
            if (! $ticket) {
                throw new RuntimeException('SUNAT no devolvió ticket para la guía.');
            }

            $guia->update([
                'ticket' => $ticket,
                'enviado_sunat' => 1,
                'estado_sunat' => 0,
                'des_sunat' => 'En proceso en SUNAT',
            ]);

            $status = null;
            for ($i = 0; $i < 6; $i++) {
                sleep(2);
                $status = $api->getStatus($ticket);
                $statusCode = (string) ($status->getCode() ?? '');
                $statusError = $status->getError();
                if ($statusCode === '98' || (! $status->isSuccess() && $statusError && stripos((string) $statusError->getMessage(), 'proceso') !== false)) {
                    continue;
                }
                break;
            }

            if (! $status || (! $status->isSuccess() && (string) ($status->getCode() ?? '') === '98')) {
                return [
                    'success' => true,
                    'pending' => true,
                    'message' => 'Guía enviada. Ticket '.$ticket.' en proceso en SUNAT.',
                    'code' => 0,
                    'ticket' => $ticket,
                    'hash' => '',
                ];
            }

            if (! $status->isSuccess()) {
                $error = $status->getError();
                $errorCode = is_numeric($error?->getCode()) ? (int) $error->getCode() : 500;
                $errorMessage = $error?->getMessage() ?: 'Error procesando guía en SUNAT';
                Log::warning('SUNAT guía rechazada', [
                    'guia_id' => $guia->id,
                    'code' => $errorCode,
                    'message' => $errorMessage,
                ]);
                $guia->update([
                    'cod_sunat' => $errorCode,
                    'estado_sunat' => $this->determineState($errorCode),
                    'des_sunat' => Str::limit($errorMessage, 47),
                ]);

                return [
                    'success' => false,
                    'message' => $errorMessage,
                    'code' => $errorCode,
                    'hash' => '',
                ];
            }

            $cdrResponse = $status->getCdrResponse();
            $code = (int) ($cdrResponse?->getCode() ?? 0);
            $state = $this->determineState($code);
            if ($status->getCdrZip()) {
                Storage::disk('facturas')->put('R-'.$despatch->getName().'.zip', $status->getCdrZip());
            }
            $guia->update([
                'cod_sunat' => $code,
                'enviado_sunat' => 1,
                'estado_sunat' => $state,
                'des_sunat' => Str::limit((string) ($cdrResponse?->getDescription() ?? 'Aceptada'), 47),
                'ticket' => $ticket,
            ]);

            return [
                'success' => true,
                'message' => (string) ($cdrResponse?->getDescription() ?? 'Guía aceptada por SUNAT'),
                'code' => $code,
                'state' => $state,
                'ticket' => $ticket,
                'hash' => '',
            ];
        } catch (\Throwable $e) {
            Log::error('Error enviando guía electrónica', [
                'guia_id' => $guia->id,
                'error' => $e->getMessage(),
            ]);

            $guia->update([
                'cod_sunat' => 500,
                'enviado_sunat' => 0,
                'estado_sunat' => 3,
                'des_sunat' => Str::limit($e->getMessage(), 47),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'code' => 500,
                'hash' => '',
            ];
        } finally {
            $this->see = $oldSee;
        }
    }

    private function createInvoice(Comprobante $comprobante, $items)
    {
        // Obtener entidad comercial con validación
        $entidadComercial = $comprobante->entidadComercial;
        if (! $entidadComercial) {
            throw new RuntimeException('El comprobante no tiene una entidad comercial asociada');
        }

        // Manejo seguro del tipo de cliente (versión mejorada)
        $tipoClienteCodigo = '1'; // Valor por defecto para RUC
        $rucCliente = '00000000';
        $razonSocial = 'CLIENTE_GENERICO';

        if ($entidadComercial->tipoCliente) {
            $tipoClienteCodigo = $entidadComercial->tipoCliente->codigo;
        }

        // Validación adicional para RUC (11 dígitos)
        if ($tipoClienteCodigo == '6' && strlen(trim($entidadComercial->ruc)) != 11) {
            throw new RuntimeException('El RUC debe tener 11 dígitos');
        }

        $client = (new Client)
            ->setTipoDoc($tipoClienteCodigo)
            ->setNumDoc(trim($entidadComercial->ruc ?? $rucCliente))
            ->setRznSocial(trim($entidadComercial->razon_social ?? $razonSocial));
        // Asegurar que los items tienen la relación de unidad de medida cargada
        if (method_exists($items, 'loadMissing')) {
            $items->loadMissing(['productoUnidad.medida']);
        }

        $invoice = (new Invoice)
            ->setUblVersion('2.1')
            ->setTipoOperacion('0101')
            ->setTipoDoc($comprobante->tipo_documento_id == 1 ? '01' : '03') // 01=Factura, 03=Boleta
            ->setSerie($comprobante->serie)
            ->setCorrelativo(str_pad($comprobante->numero, 8, '0', STR_PAD_LEFT))
            ->setFechaEmision($comprobante->fecha_de_emision)
            ->setFormaPago(new FormaPagoContado)
            ->setTipoMoneda('PEN')
            ->setCompany($this->company)
            ->setClient($client)
            ->setMtoIGV($comprobante->total_igv)
            ->setTotalImpuestos($comprobante->total_igv)
            // ->setValorVenta($comprobante->total_gravada) // Moved to dynamic calculation
            ->setSubTotal($comprobante->total_a_pagar)
            ->setMtoImpVenta($comprobante->total_a_pagar)
            ->setObservacion(substr($comprobante->observaciones ?? '', 0, 250)); // Limitar observaciones

        $igvRate = $this->getIgvRate($comprobante);

        // Calculate totals based on item analysis
        $totalGravada = 0;
        $totalExonerada = 0;
        $totalImpuestos = 0; // Calculado de los items

        $detailItems = $this->createDetailItems($items, $igvRate, $totalGravada, $totalExonerada, $totalImpuestos);

        // Asignar totales calculados dinámicamente
        if ($totalGravada > 0) {
            $invoice->setMtoOperGravadas($totalGravada);
        }
        if ($totalExonerada > 0) {
            $invoice->setMtoOperExoneradas($totalExonerada);
        }

        // Corregir cabeceras de impuestos para que coincidan con la sumatoria de detalles
        $invoice->setMtoIGV($totalImpuestos)
            ->setTotalImpuestos($totalImpuestos)
            ->setValorVenta($totalGravada + $totalExonerada); // Valor Venta = Suma de bases imponibles

        // dd($client,$invoice ,$detailItems);
        $invoice->setDetails($detailItems);

        $legend = $this->createLegend($comprobante->total_a_pagar);
        $invoice->setLegends([$legend]);

        return $invoice;
    }

    private function createDetailItems($items, $igvRate, &$totalGravada, &$totalExonerada, &$totalImpuestos)
    {
        $detailItems = [];

        foreach ($items as $item) {
            // Obtener la unidad de medida del item
            $unidadMedida = $this->getUnidadMedida($item);

            // Determinar tipo de afectación por item
            // Si tiene IGV > 0, es Gravado (10). Si IGV es 0, es Exonerado (20)
            if ($item->igv > 0) {
                $itemTipAfeIgv = '10';
                $totalGravada += floatval($item->subtotal);
            } else {
                $itemTipAfeIgv = '20';
                $totalExonerada += floatval($item->subtotal);
            }

            // Acumular el impuesto real del item
            $totalImpuestos += floatval($item->igv);

            $cantidad = floatval($item->cantidad);
            $mtoValorUnitario = $cantidad > 0
                ? floatval($item->subtotal) / $cantidad
                : floatval($item->precio_base);
            $mtoPrecioUnitario = $cantidad > 0
                ? (floatval($item->subtotal) + floatval($item->igv)) / $cantidad
                : floatval($item->importe);

            $sale = (new SaleDetail)
                ->setCodProducto($item->producto_id ?? $item->id)
                ->setUnidad($unidadMedida) // Usar el c�digo de unidad correcto
                ->setDescripcion($this->sanitizeDescription($item->descripcion))
                ->setCantidad($cantidad)
                ->setMtoValorUnitario($mtoValorUnitario)
                ->setMtoValorVenta(floatval($item->subtotal))
                ->setMtoBaseIgv(floatval($item->subtotal))
                ->setPorcentajeIgv(floatval($igvRate * 100))
                ->setIgv(floatval($item->igv))
                ->setTipAfeIgv($itemTipAfeIgv) // Usar el calculado por item
                ->setTotalImpuestos(floatval($item->igv))
                ->setMtoPrecioUnitario($mtoPrecioUnitario);

            $detailItems[] = $sale;
        }

        return $detailItems;
    }

    private function getUnidadMedida($item)
    {
        // Si el item ya tiene medida_codigo_unidad, usarla
        if (! empty($item->medida_codigo_unidad)) {
            return $item->medida_codigo_unidad;
        }

        // Si no, buscar la unidad en la relación
        if ($item->relationLoaded('productoUnidad') && $item->productoUnidad) {
            return $item->productoUnidad->medida->medida_codigo_unidad ?? 'NIU';
        }

        // Si no hay relación cargada, hacer consulta directa
        $unidad = ProductoUnidad::with('medida')
            ->where('prod_id', $item->producto_id)
            ->where('medida_id', $item->unidad_id)
            ->first();

        return $unidad->medida->medida_codigo_unidad ?? 'NIU'; // Default a "Unidad" si no se encuentra
    }

    private function sanitizeDescription($description)
    {
        // Limpiar y asegurar la descripción para SUNAT
        $clean = trim($description ?? 'Producto sin descripción');
        $clean = str_replace(["\r", "\n"], ' ', $clean);
        $clean = mb_substr($clean, 0, 250); // Limitar a 250 caracteres

        return $clean;
    }

    private function createLegend($total)
    {
        $formatter = new \NumberFormatter('es', \NumberFormatter::SPELLOUT);
        $text = mb_strtoupper($formatter->format($total).' SOLES');

        return (new Legend)
            ->setCode('1000')
            ->setValue($text);
    }

    private function sendToSunat($invoice, Comprobante $comprobante)
    {
        try {
            $result = $this->see->send($invoice);
            $this->saveXml($invoice);

            if (! $result->isSuccess()) {
                return $this->handleSendError($result, $comprobante);
            }

            $cdrResponse = $result->getCdrResponse();
            $this->saveCdr($invoice, $result);

            return $this->processResponse($cdrResponse, $comprobante);
        } catch (\SoapFault $e) {
            // Manejo específico para errores SOAP
            return $this->handleSoapError($e, $comprobante);
        } catch (RuntimeException $e) {
            // Manejo específico para errores de servicio
            return $this->handleServiceError($e, $comprobante);
        } catch (\Exception $e) {
            // Manejo genérico de otros errores
            return $this->handleGenericError($e, $comprobante);
        }
    }

    private function handleSendError($result, Comprobante $comprobante)
    {
        $error = $result->getError();
        $errorCode = is_numeric($error->getCode()) ? (int) $error->getCode() : 500;
        $errorMessage = $error->getMessage();

        // 1033: El comprobante fue aceptado anteriormente.
        // OJO: 1032 puede significar "ya informado y en estado anulado o rechazado",
        // por eso solo se considera aceptado si el mensaje lo indica.
        $errorLower = strtolower($errorMessage);
        $esAceptado = $errorCode == 1033
            || str_contains($errorLower, 'ha sido aceptada')
            || str_contains($errorLower, 'fue aceptado')
            || (str_contains($errorLower, 'ya esta informado') && str_contains($errorLower, 'aceptad'));

        if ($esAceptado) {

            $comprobante->update([
                'cod_sunat' => 0, // Reset to 0 (Success)
                'enviado_sunat' => 1,
                'estado_sunat' => 1, // Aceptado
                'des_sunat' => Str::limit($errorMessage, 47),
            ]);

            return [
                'success' => true,
                'message' => $errorMessage,
                'code' => 0,
                'hash' => $this->extractHash(),
            ];
        }

        $comprobante->update([
            'cod_sunat' => $errorCode,
            'enviado_sunat' => 1,
            'estado_sunat' => $this->determineState($errorCode),
            'des_sunat' => Str::limit($errorMessage, 47),
        ]);

        return [
            'success' => false,
            'message' => $errorMessage,
            'code' => $errorCode,
            'hash' => '',
        ];
    }

    private function handleServiceError(RuntimeException $e, Comprobante $comprobante)
    {
        $errorCode = is_numeric($e->getCode()) ? (int) $e->getCode() : 500;
        $errorMessage = 'Error SUNAT: '.$e->getMessage();
        Log::error('Error en servicio SUNAT', [
            'comprobante' => $comprobante->id,
            'error' => $errorMessage,
            'code' => $errorCode,
            'trace' => $e->getTraceAsString(),
        ]);

        $comprobante->update([
            'cod_sunat' => $errorCode,
            'enviado_sunat' => 0,
            'estado_sunat' => 3,
            'des_sunat' => Str::limit($errorMessage, 47),
        ]);

        return [
            'success' => false,
            'message' => $errorMessage,
            'code' => $errorCode,
            'hash' => '',
        ];
    }

    private function handleGenericError(\Exception $e, Comprobante $comprobante)
    {
        // Determinar el código de error apropiado
        $errorCode = $this->determineErrorCode($e);

        // Mensaje de error seguro para mostrar al usuario
        $errorMessage = 'Ocurrió un error al procesar el comprobante';

        // Mensaje completo para logging
        $logMessage = 'Error genérico en SunatIntegration: '.$e->getMessage();

        Log::error($logMessage, [
            'comprobante_id' => $comprobante->id,
            'error_code' => $errorCode,
            'exception' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);

        // Actualizar estado del comprobante
        $comprobante->update([
            'cod_sunat' => $errorCode,
            'enviado_sunat' => 0,
            'estado_sunat' => 3, // Error
            'des_sunat' => Str::limit($errorMessage, 47),
        ]);

        return [
            'success' => false,
            'message' => $errorMessage,
            'code' => $errorCode,
            'hash' => '',
            'internal_error' => config('app.debug') ? $e->getMessage() : null, // Solo en desarrollo
        ];
    }

    private function determineErrorCode(\Exception $e): int
    {
        // Mapeo de excepciones comunes a códigos de error
        $errorMap = [
            'SoapFault' => 503,
            'RuntimeException' => 500,
            'InvalidArgumentException' => 400,
        ];

        $exceptionClass = get_class($e);

        return $errorMap[$exceptionClass] ?? 500;
    }

    private function handleSoapError(\SoapFault $e, Comprobante $comprobante)
    {
        Log::error('Error SOAP con SUNAT', [
            'comprobante' => $comprobante->id,
            'error' => $e->getMessage(),
            'code' => $e->faultcode,
        ]);

        $comprobante->update([
            'cod_sunat' => 503,
            'enviado_sunat' => 0,
            'estado_sunat' => 3, // Error
            'des_sunat' => 'Error de conexión con SUNAT',
        ]);

        return [
            'success' => false,
            'message' => 'Error de conexión con SUNAT: '.$e->getMessage(),
            'code' => 503,
            'hash' => '',
        ];
    }

    private function saveXml($invoice)
    {
        Storage::disk('facturas')->put($invoice->getName().'.xml', $this->see->getFactory()->getLastXml());
    }

    private function saveCdr($invoice, $result)
    {
        Storage::disk('facturas')->put('R-'.$invoice->getName().'.zip', $result->getCdrZip());
    }

    private function processResponse($cdrResponse, Comprobante $comprobante)
    {
        $code = (int) $cdrResponse->getCode();
        $state = $this->determineState($code);
        $hash = $this->extractHash();

        // Nuevos campos disponibles en Greenter 5.1.1
        $notes = $cdrResponse->getNotes() ?? '';
        $reference = $cdrResponse->getReference() ?? '';

        $comprobante->update([
            'cod_sunat' => $code,
            'enviado_sunat' => 1,
            'estado_sunat' => $state,
            'des_sunat' => $hash,
            'ticket' => $cdrResponse->getId(),
            'notas' => $notes, // Nuevo campo para notas del CDR
            'numero_guia_remision' => $reference, // Puede usarse para referencia
        ]);

        return [
            'success' => true,
            'message' => $cdrResponse->getDescription(),
            'code' => $code,
            'state' => $state,
            'hash' => $hash,
            'notes' => $notes, // Nuevo en respuesta
            'reference' => $reference, // Nuevo en respuesta
        ];
    }

    private function determineState($code)
    {
        return match (true) {
            $code === 0 => 1,  // Aceptado
            $code >= 2000 && $code <= 3999 => 0,  // Rechazado
            $code === 500 => 3,  // Error de conexión
            default => 2,  // Observado
        };
    }

    private function extractHash()
    {
        try {
            $xmlContent = $this->see->getFactory()->getLastXml();

            if (! $xmlContent) {
                throw new \Exception('No se encontró XML generado');
            }

            // Nueva forma más robusta con Greenter 5.1.1
            $dom = new \DOMDocument;
            $dom->loadXML($xmlContent);

            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');

            $digestValue = $xpath->query('//ds:DigestValue');

            if ($digestValue->length === 0) {
                throw new \Exception('No se encontró DigestValue en el XML');
            }

            return $digestValue->item(0)->nodeValue;
        } catch (\Exception $e) {
            Log::error('Error extrayendo hash', ['error' => $e->getMessage()]);

            return '';
        }
    }

    public function checkTicketStatus($ticket)
    {
        $status = $this->see->getStatus($ticket);
        if (! $status->isSuccess()) {
            return [
                'success' => false,
                'message' => 'Error al consultar ticket: '.$status->getError()->getMessage(),
                'code' => $status->getError()->getCode(),
            ];
        }

        $cdrResponse = $status->getCdrResponse();

        return [
            'success' => true,
            'code' => $cdrResponse->getCode(),
            'message' => $cdrResponse->getDescription(),
        ];
    }

    public function resendXml(Comprobante $comprobante)
    {
        try {
            Log::info('Reconstruyendo y reenviando comprobante', ['comprobante_id' => $comprobante->id]);

            // Cargar items del comprobante
            $items = $comprobante->items;

            if (! $items || $items->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'El comprobante no tiene items para reenviar',
                ];
            }

            // Reconstruir el invoice desde la base de datos
            $invoice = $this->createInvoice($comprobante, $items);

            // Enviar a SUNAT
            $result = $this->see->send($invoice);

            // Guardar nuevo XML
            $this->saveXml($invoice);

            if (! $result->isSuccess()) {
                return [
                    'success' => false,
                    'message' => $result->getError()->getMessage(),
                    'code' => $result->getError()->getCode(),
                ];
            }

            // Guardar CDR
            $this->saveCdr($invoice, $result);

            // Procesar respuesta
            return $this->processResponse($result->getCdrResponse(), $comprobante);

        } catch (\Exception $e) {
            Log::error('Error al reenviar comprobante', [
                'comprobante_id' => $comprobante->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return [
                'success' => false,
                'message' => 'Error al reenviar: '.$e->getMessage(),
            ];
        }
    }

    public function checkStatus(Comprobante $comprobante)
    {
        try {
            if (empty($comprobante->ticket)) {
                return [
                    'success' => false,
                    'message' => 'No existe ticket para consultar',
                ];
            }

            $status = $this->see->getStatus($comprobante->ticket);

            if (! $status->isSuccess()) {
                return [
                    'success' => false,
                    'message' => 'Error al consultar ticket: '.$status->getError()->getMessage(),
                    'code' => $status->getError()->getCode(),
                ];
            }

            $cdrResponse = $status->getCdrResponse();

            // Actualizar estado del comprobante
            $comprobante->update([
                'cod_sunat' => $cdrResponse->getCode(),
                'estado_sunat' => $this->determineState($cdrResponse->getCode()),
                'des_sunat' => Str::limit($cdrResponse->getDescription(), 47),
            ]);

            return [
                'success' => true,
                'code' => $cdrResponse->getCode(),
                'message' => $cdrResponse->getDescription(),
            ];
        } catch (\Exception $e) {
            Log::error('Error en SunatIntegration::checkStatus', [
                'comprobante_id' => $comprobante->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Error al verificar estado: '.$e->getMessage(),
            ];
        }
    }

    public function procesarAnulacion($tipoComprobante, $comprobanteData, Comprobante $comprobante)
    {
        // Asegurarse de que la empresa esté inicializada
        if (! $this->company) {
            throw new Exception('La información de la empresa no ha sido inicializada.');
        }

        if ($tipoComprobante === 'boleta') {
            // Crear Resumen Diario
            $resumen = new Summary;
            $detalleResumen = new SummaryDetail;

            $detalleResumen->setTipoDoc('03') // Tipo boleta
                ->setSerieNro($comprobanteData['serie'].'-'.$comprobanteData['numero'])
                ->setEstado('3') // Anulación
                ->setClienteTipo($comprobanteData['cliente_tipo'])
                ->setClienteNro($comprobanteData['cliente_nro'])
                ->setTotal($comprobanteData['total'])
                ->setMtoOperGravadas($comprobanteData['gravadas'])
                ->setMtoOperInafectas($comprobanteData['inafectas'])
                ->setMtoOperExoneradas($comprobanteData['exoneradas'])
                ->setMtoIGV($comprobanteData['igv']);

            $resumen->setFecGeneracion(new \DateTime($comprobanteData['fecha_emision'])) // Fecha del comprobante
                ->setFecResumen(new \DateTime('now')) // Fecha de envío
                ->setCorrelativo($comprobanteData['nroDocRes']) // Puedes autogenerar esto desde tu BD
                ->setCompany($this->company) // Utilizamos la empresa inicializada
                ->setDetails([$detalleResumen]);

            $result = $this->see->send($resumen);
            $this->saveXml($resumen);
        } elseif ($tipoComprobante === 'factura') {
            // Crear Comunicación de Baja
            $comunicacionBaja = new Voided;
            $detalleBaja = new VoidedDetail;

            $detalleBaja->setTipoDoc('01') // Factura
                ->setSerie($comprobanteData['serie'])
                ->setCorrelativo($comprobanteData['numero'])
                ->setDesMotivoBaja($comprobanteData['motivo']);

            $comunicacionBaja->setCorrelativo($comprobanteData['nroDocRes']) // Genera este valor dinámicamente
                ->setFecGeneracion(new \DateTime($comprobanteData['fecha_emision'])) // Fecha del comprobante
                ->setFecComunicacion(new \DateTime('now')) // Fecha de envío
                ->setCompany($this->company) // Utilizamos la empresa inicializada
                ->setDetails([$detalleBaja]);

            $result = $this->see->send($comunicacionBaja);
            $this->saveXml($comunicacionBaja);
        } else {
            throw new Exception('Tipo de comprobante no soportado');
        }

        // Procesar resultado
        if ($result->isSuccess()) {
            // Actualizar estado del comprobante en la base de datos
            $comprobante->update([
                'estado_sunat' => 2, // Estado anulado
                'ticket' => $result->getTicket(),
                'com_adjunto_id' => $comprobanteData['nroDocRes'],
            ]);

            return [
                'success' => true,
                'message' => 'Ticket generado: '.$result->getTicket(),
            ];
        } else {
            return [
                'success' => false,
                'message' => $result->getError()->getMessage(),
            ];
        }
    }

    private function getIgvRate(Comprobante $comprobante)
    {
        // 1. Prioridad: Calcular tasa real del comprobante (más seguro para históricos y diferentes tasas)
        if ($comprobante->total_gravada > 0 && $comprobante->total_igv > 0) {
            return round($comprobante->total_igv / $comprobante->total_gravada, 2);
        }

        // 2. Si es una anulación o caso especial donde no hay gravada pero hay IGV (raro), o gravada > 0 y IGV = 0 (Exonerado)
        if ($comprobante->total_igv == 0) {
            return 0.00;
        }

        // 3. Fallback: BD o Default 0.18 (Solo si falla el cálculo lógico)
        $igv = Igv::where('activo', 'activo')->value('valor');

        return floatval($igv ?? 0.18);
    }

    /**
     * Enviar Resumen Diario de Boletas (RC)
     * Agrupa boletas rechazas/pendientes de una fecha y las envía en lote.
     */
    public function sendDailySummary($fecha)
    {
        try {
            // 1. Obtener boletas del día
            $boletas = Comprobante::whereDate('fecha_de_emision', $fecha)
                ->where('tipo_documento_id', 3) // Boletas
                ->where('anulado', 0)
                ->where(function ($query) {
                    $query->where('estado_sunat', '!=', 1)
                        ->orWhere('cod_sunat', '!=', 0);
                })
                ->with('items') // NECESARIO para tip_afe_igv
                ->get();

            if ($boletas->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'No hay boletas pendientes para el resumen.',
                ];
            }

            // 2. Correlativo RC
            $correlativo = 1 + (int) Comprobante::where('tipo_documento_id', 3)->max('com_adjunto_id');

            // 3. Crear Summary
            $summary = new Summary;
            $summary->setFecGeneracion(new \DateTime()); // Fecha de envío (HOY)
            $summary->setFecResumen(new \DateTime($fecha)); // Fecha de los documentos
            $summary->setCorrelativo($correlativo);
            $summary->setCompany($this->company);

            $details = [];

            foreach ($boletas as $boleta) {

                // 🔎 Detectar tipo de afectación (desde el ítem)
                $tipAfeIgv = $boleta->items->first()->tip_afe_igv ?? '10';

                // 🔢 Normalizar montos
                $gravada = round((float) ($boleta->total_gravada ?? 0), 2);
                $exon = round((float) ($boleta->total_exonerada ?? 0), 2);
                $inafecta = round((float) ($boleta->total_inafecta ?? 0), 2);

                // Calcular IGV SOLO si corresponde
                $igv = ($tipAfeIgv === '10')
                    ? round($gravada * 0.18, 2)
                    : 0;

                $total = round($gravada + $exon + $inafecta + $igv, 2);

                // 🛑 Validaciones SUNAT (anti-rechazo)
                if ($tipAfeIgv === '10' && $gravada > 0 && $igv <= 0) {
                    throw new \Exception(
                        "Boleta {$boleta->serie}-{$boleta->numero}: Gravada sin IGV válido"
                    );
                }

                // 4. Crear detalle
                $det = (new SummaryDetail)
                    ->setTipoDoc('03')
                    ->setSerieNro($boleta->serie.'-'.$boleta->numero)
                    ->setEstado('1') // Adicionar
                    ->setClienteTipo($boleta->entidadComercial->tipoCliente->codigo ?? '1')
                    ->setClienteNro($boleta->entidadComercial->ruc ?? '00000000')
                    ->setTotal($total);

                // 5. Aplicar afectación correctamente
                if ($tipAfeIgv === '10') {
                    // ✅ Gravada
                    $det->setMtoOperGravadas($gravada)
                        ->setMtoIGV($igv);
                } elseif ($tipAfeIgv === '20') {
                    // ✅ Exonerada
                    $det->setMtoOperExoneradas($exon);
                } elseif ($tipAfeIgv === '30') {
                    // ✅ Inafecta
                    $det->setMtoOperInafectas($inafecta);
                }

                $details[] = $det;
            }

            $summary->setDetails($details);

            // 6. Enviar a SUNAT
            $result = $this->see->send($summary);

            // Guardar XML
            Storage::disk('facturas')->put(
                $summary->getName().'.xml',
                $this->see->getFactory()->getLastXml()
            );

            if (! $result->isSuccess()) {
                return [
                    'success' => false,
                    'code' => $result->getError()->getCode(),
                    'message' => $result->getError()->getMessage(),
                ];
            }

            $ticket = $result->getTicket();

            // 7. Actualizar boletas
            foreach ($boletas as $boleta) {
                Comprobante::withoutEvents(function () use ($boleta, $ticket, $correlativo, $fecha) {
                    $boleta->update([
                        'ticket' => $ticket,
                        'com_adjunto_id' => $correlativo,
                        'enviado_sunat' => 1,
                        'estado_sunat' => 0,
                        'des_sunat' => 'Enviado en RC-'.date('Ymd', strtotime($fecha)).
                            '-'.$correlativo.'. Ticket: '.$ticket,
                    ]);
                });
            }

            return [
                'success' => true,
                'message' => 'Resumen diario enviado correctamente',
                'ticket' => $ticket,
                'boletas' => count($boletas),
            ];

        } catch (\Exception $e) {
            Log::error('Error Resumen Diario: '.$e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
