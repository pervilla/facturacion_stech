<?php

namespace App\Services\Sunat;

use App\Models\Empresa;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Obtiene y cachea tokens OAuth2 de SUNAT por empresa/RUC.
 */
class SunatTokenService
{
    /**
     * Devuelve el token (array) de la empresa indicada, o un JsonResponse con el error.
     *
     * @return array<string, mixed>|\Illuminate\Http\JsonResponse
     */
    public function getToken(?int $empresaId = null)
    {
        try {
            $cacheKey = $this->cacheKey($empresaId);
            $cachedToken = Cache::get($cacheKey);
            if ($cachedToken) {
                Log::info('TOKEN CACHEADO usado', ['empresa_id' => $empresaId, 'key' => $cacheKey]);

                return $cachedToken;
            }

            $empresa = $empresaId ? Empresa::find($empresaId) : Empresa::first();

            Log::info('SOLICITANDO TOKEN SUNAT', [
                'empresa_id'   => $empresa ? $empresa->id : 'null',
                'empresa'      => $empresa ? $empresa->empresa : 'null',
                'ruc'          => $empresa ? $empresa->ruc : 'null',
                'user_sunat'   => $empresa ? $empresa->user_sunat : 'null',
                'client_id_ok' => $empresa && ! empty($empresa->sunat_client_id),
                'secret_ok'    => $empresa && ! empty($empresa->sunat_client_secret),
            ]);

            if (! $empresa) {
                return response()->json(['error' => 'No se encontró empresa configurada.'], 500);
            }

            if (empty($empresa->sunat_client_id) || empty($empresa->sunat_client_secret)) {
                return response()->json(['error' => "La empresa {$empresa->empresa} no tiene credenciales SUNAT API configuradas."], 422);
            }

            $clientId = $empresa->sunat_client_id;
            $baseUrl = config('services.sunat.auth_url') ?: 'https://api-seguridad.sunat.gob.pe/v1/clientessol/{client_id}/oauth2/token/';
            $url = str_replace('{client_id}', $clientId, $baseUrl);

            Log::info('POST TOKEN URL', ['url' => $url]);

            $response = Http::asForm()->timeout(30)->post($url, [
                'grant_type' => 'password',
                'scope' => config('services.sunat.scope') ?: 'https://api-sire.sunat.gob.pe',
                'client_id' => $clientId,
                'client_secret' => $empresa->sunat_client_secret,
                'username' => $empresa->ruc.$empresa->user_sunat,
                'password' => $empresa->pwd_sunat,
            ]);

            $tokenData = $response->json();

            // No registrar el access_token en el log (solo estado y metadatos).
            Log::info('RESPUESTA TOKEN', [
                'status'     => $response->status(),
                'token_ok'   => is_array($tokenData) && isset($tokenData['access_token']),
                'expires_in' => is_array($tokenData) ? ($tokenData['expires_in'] ?? null) : null,
                'error'      => is_array($tokenData) ? ($tokenData['error'] ?? null) : null,
                'error_desc' => is_array($tokenData) ? ($tokenData['error_description'] ?? null) : null,
            ]);

            if (is_array($tokenData) && isset($tokenData['expires_in'])) {
                // 10 minutos menos que la expiración (mínimo 60 segundos).
                $cacheDuration = max(60, (int) $tokenData['expires_in'] - 600);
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

    public function forget(?int $empresaId = null): void
    {
        Cache::forget($this->cacheKey($empresaId));
    }

    private function cacheKey(?int $empresaId): string
    {
        return 'sunat_token'.($empresaId ? '_'.$empresaId : '');
    }
}
