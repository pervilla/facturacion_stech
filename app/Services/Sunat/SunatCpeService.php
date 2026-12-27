<?php

namespace App\Services\Sunat;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cliente HTTP para la Consulta de Comprobantes (CPE) de SUNAT:
 * listado/detalle de un comprobante y su representación HTML.
 */
class SunatCpeService
{
    public function __construct(private SunatTokenService $tokens)
    {
    }

    public function baseUrl(): string
    {
        return rtrim(
            config('services.sunat.base_url') ?: 'https://api-cpe.sunat.gob.pe/v1/contribuyente/consultacpe',
            '/'
        );
    }

    /**
     * GET autenticado a la API CPE. Devuelve el objeto JSON decodificado
     * o un JsonResponse con el error.
     */
    public function getApiResponse(string $url, ?int $empresaId = null)
    {
        $tokenData = $this->tokens->getToken($empresaId);

        if (! is_array($tokenData) || ! isset($tokenData['access_token'])) {
            if ($tokenData instanceof \Illuminate\Http\JsonResponse) {
                return $tokenData;
            }

            return response()->json(['error' => 'No se pudo obtener token.'], 401);
        }

        try {
            $response = $this->cpeGet($url, $tokenData['access_token']);

            $body = $this->decodeBody($response);
            $data = json_decode($body);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('Error al decodificar JSON: '.json_last_error_msg());

                return response()->json(['error' => 'Error al decodificar JSON: '.json_last_error_msg()], 500);
            }

            return $data;
        } catch (\Exception $e) {
            Log::error('Error en la solicitud a SUNAT: '.$e->getMessage());

            return response()->json(['error' => 'Error en la conexión con SUNAT.'], 500);
        }
    }

    /**
     * Devuelve el HTML del comprobante consultado en SUNAT, o false si falla.
     */
    public function getComprobanteHtml($ruc, $tipoDoc, $nroFactura, $tipoData = '2', ?int $empresaId = null)
    {
        $tokenData = $this->tokens->getToken($empresaId);
        if (! is_array($tokenData) || ! isset($tokenData['access_token'])) {
            return false;
        }

        $url = $this->baseUrl()."/comprobantes/{$ruc}-{$tipoDoc}-{$nroFactura}-{$tipoData}";

        try {
            $response = $this->cpeGet($url, $tokenData['access_token']);

            $body = $this->decodeBody($response);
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

    private function cpeGet(string $url, string $token)
    {
        $host = parse_url($url, PHP_URL_HOST) ?: 'api-cpe.sunat.gob.pe';

        return Http::withHeaders([
            'Authorization' => "Bearer {$token}",
            'Content-Type' => 'application/json;charset=utf-8',
            'Accept' => 'application/json, text/plain, */*',
            'Accept-Encoding' => 'gzip, deflate, br, zstd',
            'Accept-Language' => 'es-PE,es;q=0.9,en-US;q=0.8,en;q=0.7,es-419;q=0.6',
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'Host' => $host,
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
    }

    private function decodeBody($response): string
    {
        $body = $response->body();
        $contentEncoding = $response->header('Content-Encoding');
        if ($contentEncoding && strpos($contentEncoding, 'gzip') !== false) {
            $body = gzdecode($body);
        }

        return $body;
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
