<?php

namespace App\Console\Commands;

use App\Support\ArchivoPrivado;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MigrarArchivosPrivados extends Command
{
    protected $signature = 'archivos:migrar-privados
                            {--dry-run : Muestra cuántos archivos se moverían sin modificar nada}';

    protected $description = 'Mueve archivos privados legacy de storage/app/public al disco local privado';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $fuentes = [
            [
                'tabla' => 'comprobantes',
                'pk' => 'id',
                'columnas' => [
                    'soporte_compra' => 'compras/',
                    'evidencia_compra' => 'compras/',
                ],
            ],
            [
                'tabla' => 'caja_chica_movimientos',
                'pk' => 'id',
                'columnas' => [
                    'evidencia' => 'caja_chica/evidencias/',
                ],
            ],
            [
                'tabla' => 'pedidos',
                'pk' => 'id',
                'columnas' => [
                    'comprobante_pago' => 'comprobantes/',
                ],
            ],
        ];

        $resumen = [
            'movidos' => 0,
            'ya_privados' => 0,
            'duplicados_eliminados' => 0,
            'no_encontrados' => 0,
            'omitidos' => 0,
        ];

        foreach ($fuentes as $fuente) {
            $tabla = $fuente['tabla'];
            $pk = $fuente['pk'];
            $columnas = $fuente['columnas'];

            $query = DB::table($tabla)->select(array_merge([$pk], array_keys($columnas)));
            $query->where(function ($q) use ($columnas) {
                foreach (array_keys($columnas) as $columna) {
                    $q->orWhere(function ($sub) use ($columna) {
                        $sub->whereNotNull($columna)->where($columna, '<>', '');
                    });
                }
            });

            $query->orderBy($pk)->chunkById(200, function ($filas) use (
                $tabla,
                $pk,
                $columnas,
                $dryRun,
                &$resumen
            ) {
                foreach ($filas as $fila) {
                    foreach ($columnas as $columna => $prefijoRequerido) {
                        $valorOriginal = $fila->{$columna} ?? null;
                        if ($valorOriginal === null || trim((string) $valorOriginal) === '') {
                            continue;
                        }

                        $ruta = ArchivoPrivado::normalizar($valorOriginal);
                        if (! ArchivoPrivado::esRutaSegura($ruta) || ! str_starts_with($ruta, $prefijoRequerido)) {
                            $resumen['omitidos']++;
                            Log::warning('archivos:migrar-privados omitió una ruta no válida', [
                                'tabla' => $tabla,
                                'id' => $fila->{$pk},
                                'columna' => $columna,
                            ]);

                            continue;
                        }

                        $enLocal = Storage::disk('local')->exists($ruta);
                        $enPublic = Storage::disk('public')->exists($ruta);

                        if ($enLocal) {
                            $resumen['ya_privados']++;
                            if ($enPublic && ! $dryRun) {
                                Storage::disk('public')->delete($ruta);
                                $resumen['duplicados_eliminados']++;
                            }
                        } elseif ($enPublic) {
                            $resumen['movidos']++;
                            if (! $dryRun) {
                                $directorio = dirname($ruta);
                                if ($directorio !== '.' && ! Storage::disk('local')->exists($directorio)) {
                                    Storage::disk('local')->makeDirectory($directorio);
                                }

                                $stream = Storage::disk('public')->readStream($ruta);
                                if (! $stream) {
                                    $resumen['movidos']--;
                                    $resumen['omitidos']++;
                                    Log::warning('archivos:migrar-privados no pudo leer el archivo público', [
                                        'tabla' => $tabla,
                                        'id' => $fila->{$pk},
                                        'columna' => $columna,
                                        'ruta' => $ruta,
                                    ]);

                                    continue;
                                }

                                Storage::disk('local')->writeStream($ruta, $stream);
                                if (is_resource($stream)) {
                                    fclose($stream);
                                }

                                if (! Storage::disk('local')->exists($ruta)) {
                                    $resumen['movidos']--;
                                    $resumen['omitidos']++;
                                    Log::warning('archivos:migrar-privados no pudo escribir el archivo privado', [
                                        'tabla' => $tabla,
                                        'id' => $fila->{$pk},
                                        'columna' => $columna,
                                        'ruta' => $ruta,
                                    ]);

                                    continue;
                                }

                                Storage::disk('public')->delete($ruta);
                            }
                        } else {
                            $resumen['no_encontrados']++;

                            continue;
                        }

                        if (! $dryRun && $ruta !== $valorOriginal) {
                            DB::table($tabla)->where($pk, $fila->{$pk})->update([$columna => $ruta]);
                        }
                    }
                }
            }, $pk);
        }

        $this->info($dryRun ? 'Simulación (sin cambios):' : 'Migración completada:');
        $this->table(
            ['Resultado', 'Cantidad'],
            [
                ['Movidos a local', $resumen['movidos']],
                ['Ya estaban en local', $resumen['ya_privados']],
                ['Duplicados eliminados de public', $resumen['duplicados_eliminados']],
                ['No encontrados', $resumen['no_encontrados']],
                ['Omitidos', $resumen['omitidos']],
            ]
        );

        return self::SUCCESS;
    }
}
