<?php

namespace App\Services\Sunat;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Cliente HTTP para los servicios SIRE de SUNAT (RVIE ventas y RCE compras).
 */
class SireService
{
    public function __construct(private SunatTokenService $tokens)
    {
    }

    public function baseUrl(): string
    {
        return rtrim(
            config('services.sunat.sire_base_url') ?: 'https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv',
            '/'
        );
    }

    /**
     * URL de consulta de la propuesta RCE (compras) para un periodo mensual y página.
     */
    public function urlRceBusqueda(string $periodo, string $fecIni, string $fecFin, int $page = 1, int $perPage = 50, $codDocIde = null): string
    {
        $url = $this->baseUrl()."/libros/rce/propuesta/web/propuesta/{$periodo}/busqueda";
        $url .= "?codTipoOpe=2&fecEmisionIni={$fecIni}&fecEmisionFin={$fecFin}&page={$page}&perPage={$perPage}";

        if ($codDocIde && $codDocIde !== '0') {
            $url .= "&codTipoCDP={$codDocIde}";
        }

        return $url;
    }

    public function urlRvieExportar(string $periodo): string
    {
        return $this->baseUrl()."/libros/rvie/propuesta/web/propuesta/{$periodo}/exportapropuesta?codTipoArchivo=0&codTipoOpc=1";
    }

    public function urlConsultaTicket(string $numTicket, string $periodo): string
    {
        return $this->baseUrl().'/libros/rvierce/gestionprocesosmasivos/web/masivo/consultaestadotickets'
            .'?perIni='.urlencode($periodo).'&perFin='.urlencode($periodo)
            .'&page=1&perPage=20&numTicket='.urlencode($numTicket).'&codOrigenEnvio=1&codLibro=140000';
    }

    public function urlArchivoReporte(string $filename, string $periodo, $numTicket): string
    {
        return $this->baseUrl().'/libros/rvierce/gestionprocesosmasivos/web/masivo/archivoreporte'
            .'?nomArchivoReporte='.urlencode($filename).'&codTipoArchivoReporte=00&codLibro=140000'
            .'&perTributario='.urlencode($periodo).'&codProceso=10&numTicket='.urlencode((string) $numTicket);
    }

    /**
     * Petición autenticada a SIRE (RVIE). Lanza excepción si no hay token.
     */
    public function request(string $url, string $method = 'get', array $data = [], ?int $empresaId = null)
    {
        if (! $empresaId && request()->filled('empresa_id')) {
            $empresaId = (int) request('empresa_id');
        }

        $token = $this->tokenOrFail($empresaId);

        $headers = [
            'Authorization' => "Bearer {$token}",
            'Accept' => 'application/json, text/plain, */*',
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'sec-ch-ua' => '"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
            'sec-ch-ua-mobile' => '?0',
            'sec-ch-ua-platform' => '"Windows"',
        ];

        $http = Http::withHeaders($headers)
            ->timeout(60)
            ->withOptions([
                'http_errors' => false,
                'verify' => true,
            ]);

        if ($method === 'get') {
            return $http->get($url);
        }

        return $http->post($url, $data);
    }

    /**
     * Consulta una página de la propuesta RCE y la normaliza a {status, message, data}.
     */
    public function consultarRce(string $url, ?int $empresaId = null): object
    {
        $tokenData = $this->tokens->getToken($empresaId);

        if (! is_array($tokenData) || ! isset($tokenData['access_token'])) {
            Log::warning('SIN ACCESS TOKEN', [
                'token_keys' => is_array($tokenData) ? array_keys($tokenData) : [],
                'empresa_id' => $empresaId,
            ]);

            return (object) [
                'status' => 401,
                'message' => 'No se pudo obtener token de SUNAT.',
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

    private function tokenOrFail(?int $empresaId): string
    {
        $tokenData = $this->tokens->getToken($empresaId);

        if (is_array($tokenData) && isset($tokenData['access_token'])) {
            return $tokenData['access_token'];
        }

        $msg = 'Error obteniendo token';
        if ($tokenData instanceof \Illuminate\Http\JsonResponse) {
            $msg = $tokenData->getData(true)['error'] ?? $msg;
        } elseif (is_array($tokenData) && isset($tokenData['error'])) {
            $msg = $tokenData['error'];
        }

        throw new \Exception($msg);
    }
}
