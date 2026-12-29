<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Utilidades para archivos privados almacenados en los discos local/public.
 *
 * Los archivos nuevos se guardan en el disco "local"; el disco "public" se
 * mantiene como respaldo de lectura para archivos legacy hasta migrarlos.
 */
class ArchivoPrivado
{
    public const DISCOS = ['local', 'public'];

    /**
     * Normaliza una ruta relativa almacenada en base de datos.
     * Ej: "/storage/comprobantes/a.jpg" => "comprobantes/a.jpg".
     */
    public static function normalizar(?string $ruta): string
    {
        $ruta = str_replace('\\', '/', trim((string) $ruta));
        $ruta = ltrim($ruta, '/');

        while (str_starts_with($ruta, 'storage/')) {
            $ruta = substr($ruta, strlen('storage/'));
        }

        return ltrim($ruta, '/');
    }

    public static function esRutaSegura(string $ruta): bool
    {
        return $ruta !== '' && ! str_contains($ruta, '..') && ! str_contains($ruta, "\0");
    }

    public static function existe(string $ruta): bool
    {
        $ruta = self::normalizar($ruta);
        if (! self::esRutaSegura($ruta)) {
            return false;
        }

        foreach (self::DISCOS as $disco) {
            if (Storage::disk($disco)->exists($ruta)) {
                return true;
            }
        }

        return false;
    }

    public static function respuesta(string $ruta, ?string $nombreDescarga = null): StreamedResponse
    {
        $ruta = self::normalizar($ruta);
        if (! self::esRutaSegura($ruta)) {
            abort(404);
        }

        foreach (self::DISCOS as $disco) {
            if (Storage::disk($disco)->exists($ruta)) {
                return $nombreDescarga !== null
                    ? Storage::disk($disco)->download($ruta, $nombreDescarga)
                    : Storage::disk($disco)->response($ruta);
            }
        }

        abort(404);
    }
}
