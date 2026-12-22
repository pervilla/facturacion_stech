<?php

namespace App\Console\Commands;

use App\Models\Producto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizarProductosPos extends Command
{
    protected $signature = 'productos:normalizar {--apply : Guarda los cambios en la base de datos}';

    protected $description = 'Normaliza nombres de productos (presentaciones Ø, dimensiones, kilos, espacios y errores comunes) para facilitar la agrupación del POS';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $productos = Producto::orderBy('prod_id')->get(['prod_id', 'prod_nombre']);

        $cambios = [];
        foreach ($productos as $producto) {
            $nuevo = $this->normalizarNombre($producto->prod_nombre);
            if ($nuevo !== $producto->prod_nombre) {
                $cambios[] = [
                    'id' => $producto->prod_id,
                    'antes' => $producto->prod_nombre,
                    'despues' => $nuevo,
                ];
            }
        }

        if (empty($cambios)) {
            $this->info('No hay nombres que normalizar.');

            return self::SUCCESS;
        }

        $this->info(($apply ? 'Aplicando' : 'Simulación (dry-run; usa --apply para guardar)').': '.count($cambios).' productos a normalizar.');

        $this->table(
            ['ID', 'Antes', 'Después'],
            array_map(fn ($c) => [$c['id'], $c['antes'], $c['despues']], $cambios)
        );

        if (!$apply) {
            $this->warn('No se modificó la base de datos. Ejecuta nuevamente con --apply para aplicar.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($cambios) {
            foreach ($cambios as $cambio) {
                DB::table('productos')
                    ->where('prod_id', $cambio['id'])
                    ->update([
                        'prod_nombre' => $cambio['despues'],
                        'updated_at' => now(),
                    ]);
            }
        });

        $this->info('Nombres normalizados correctamente.');

        return self::SUCCESS;
    }

    private function normalizarNombre(string $nombre): string
    {
        $texto = trim(preg_replace('/\s+/', ' ', $nombre));

        // D22 / D 22 -> Ø 22
        $texto = preg_replace('/\bD\s*(\d+(?:[.,]\d+)?)\b/iu', 'Ø $1', $texto);

        // Ø18 -> Ø 18 (y asegura Ø mayúscula)
        $texto = preg_replace('/(?:Ø|ø)\s*(\d+(?:[.,]\d+)?)/u', 'Ø $1', $texto);

        // Ø 32X24 / 32X24 -> 32x24 (presentación rectangular sin Ø)
        $texto = preg_replace('/(?:Ø\s*)?(\d+(?:[.,]\d+)?)\s*[xX]\s*(\d+(?:[.,]\d+)?)/u', '$1x$2', $texto);

        // 1/2KILO, 1 KILO, 1/4 kilo -> 1/2 Kilo, 1 Kilo, 1/4 Kilo
        $texto = preg_replace('/\b(\d+(?:\s*\/\s*\d+)?)\s*kilos?\b/iu', '$1 Kilo', $texto);

        // 1 / 2 -> 1/2
        $texto = preg_replace('/(\d)\s*\/\s*(\d)/u', '$1/$2', $texto);

        // Error común de escritura
        $texto = preg_replace('/\bCHEESCAKE\b/iu', 'CHEESECAKE', $texto);

        return trim(preg_replace('/\s+/', ' ', $texto));
    }
}
