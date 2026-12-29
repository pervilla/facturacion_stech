<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Protege los endpoints públicos del asistente de voz (p. ej. webhook de WhatsApp).
 * Requiere un token configurado en VOICE_API_TOKEN; si no existe, deniega el acceso.
 */
class VerifyVoiceToken
{
    public function handle(Request $request, Closure $next)
    {
        $expected = (string) config('services.voice.token');

        if ($expected === '') {
            return response()->json([
                'success' => false,
                'message' => 'Asistente de voz no configurado.',
            ], 503);
        }

        $provided = (string) ($request->header('X-Voice-Token') ?: $request->bearerToken());

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado.',
            ], 401);
        }

        return $next($request);
    }
}
