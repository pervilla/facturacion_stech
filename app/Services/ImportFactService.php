<?php

namespace App\Services;

use App\Models\ImportFactDet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Lógica de apoyo para comprobantes de compra importados (import_fact / import_fact_det).
 *
 * Extraída del antiguo ImportarController (módulo retirado): relación de códigos de
 * producto, auto-corrección de códigos y render HTML de un comprobante desde Factiliza.
 */
class ImportFactService
{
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
}
