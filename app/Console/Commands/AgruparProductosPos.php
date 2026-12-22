<?php

namespace App\Console\Commands;

use App\Models\Producto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AgruparProductosPos extends Command
{
    protected $signature = 'productos:agrupar {--apply : Guarda los cambios en la base de datos}';

    protected $description = 'Agrupa productos existentes en modelos (Nivel 2) y variantes/presentaciones (Nivel 3) para el POS';

    private array $patrones = [
        '/\s*(?:Ø|ø|O\.)\s*\d+(?:[.,]\d+)?\s*[xX]\s*\d+(?:[.,]\d+)?\s*(?:cm|mm)?\s*$/iu',
        '/\s*\d+(?:[.,]\d+)?\s*[xX]\s*\d+(?:[.,]\d+)?\s*(?:cm|mm)?\s*$/iu',
        '/\s*(?:Ø|ø|O\.)\s*\d+(?:[.,]\d+)?\s*(?:cm|mm|m)?\s*$/iu',
        '/\s*\b\d+(?:[.,]\d+)?\s*(?:cm|mm|gr|g|kg|ml|lt|l|oz|und|unid|unidades|porciones?)\b\s*$/iu',
        '/\s*\((?:porci[oó]n(?:es)?|\d+\s*porciones?|1\/4\s*kilo|1\/2\s*kilo|1\s*kilo|entero|mediano|grande|familiar|personal|individual)\)\s*$/iu',
        '/\s*\b(?:porci[oó]n(?:es)?|1\/4\s*kilo|1\/2\s*kilo|1\s*kilo|entero|mediano|grande|familiar|personal|individual)\b\s*$/iu',
        '/\s*(?:x|por)\s*\d+\s*(?:porciones?|unidades?)?\s*$/iu',
    ];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $productos = Producto::with('categoria')
            ->whereNull('prod_padre_id')
            ->where('prod_es_insumo', 0)
            ->whereDoesntHave('variantes')
            ->orderBy('prod_nombre')
            ->get();

        $grupos = [];

        foreach ($productos as $producto) {
            [$base, $presentacion] = $this->separarPresentacion($producto->prod_nombre);

            if ($presentacion === '') {
                $presentacion = $this->presentacionDesdeCategoria($producto->categoria->cat_nombre ?? '');
            }

            if ($presentacion === '' || trim($base) === '') {
                continue;
            }

            $clave = $this->normalizarBase($base);

            $grupos[$clave][] = [
                'producto' => $producto,
                'base' => trim($base),
                'presentacion' => trim($presentacion),
            ];
        }

        $grupos = array_filter($grupos, function ($items) {
            return count($items) >= 2;
        });

        foreach ($grupos as &$items) {
            usort($items, function ($a, $b) {
                $ordenA = $this->ordenPresentacion($a['presentacion']);
                $ordenB = $this->ordenPresentacion($b['presentacion']);
                if ($ordenA !== $ordenB) {
                    return $ordenA <=> $ordenB;
                }

                return strcasecmp($a['presentacion'], $b['presentacion']);
            });
        }
        unset($items);

        if (empty($grupos)) {
            $this->info('No se encontraron grupos de al menos 2 presentaciones para agrupar.');

            return self::SUCCESS;
        }

        $this->info(($apply ? 'Aplicando' : 'Simulación (dry-run; usa --apply para guardar)').': '.count($grupos).' modelos detectados.');

        DB::beginTransaction();

        try {
            foreach ($grupos as $items) {
                $categorias = array_count_values(array_map(function ($item) {
                    return $item['producto']->prod_categoria_id;
                }, $items));
                arsort($categorias);
                $categoriaId = (int) array_key_first($categorias);

                $bases = [];
                foreach ($items as $item) {
                    $nombreBase = trim($item['base']);
                    $bases[$nombreBase] = ($bases[$nombreBase] ?? 0) + 1;
                }
                uasort($bases, function ($a, $b) {
                    if ($a !== $b) {
                        return $b <=> $a;
                    }

                    return mb_strlen($b) <=> mb_strlen($a);
                });
                $base = array_key_first($bases);

                $this->line('');
                $this->info("Modelo: {$base} (categoría {$categoriaId})");

                $filas = [];
                foreach ($items as $item) {
                    $filas[] = [
                        $item['producto']->prod_id,
                        $item['producto']->prod_nombre,
                        $item['presentacion'],
                        $base.' '.$item['presentacion'],
                    ];
                }
                $this->table(['ID', 'Variante actual', 'Presentación', 'Nombre final'], $filas);

                if (!$apply) {
                    continue;
                }

                $modelo = Producto::create([
                    'prod_codigo' => 'MODELO-'.strtoupper(Str::random(6)),
                    'prod_nombre' => $base,
                    'prod_categoria_id' => $categoriaId,
                    'prod_stock' => 0,
                    'prod_cantidad_minima' => 0,
                    'prod_estado' => 1,
                    'prod_es_insumo' => 0,
                    'prod_venta_rapida' => 1,
                    'prod_orden' => 0,
                ]);

                foreach ($items as $index => $item) {
                    $item['producto']->update([
                        'prod_nombre' => $base.' '.$item['presentacion'],
                        'prod_padre_id' => $modelo->prod_id,
                        'prod_presentacion' => $item['presentacion'],
                        'prod_orden' => $index + 1,
                    ]);
                }
            }

            if ($apply) {
                DB::commit();
                $this->info('');
                $this->info('Agrupación aplicada correctamente.');
            } else {
                DB::rollBack();
                $this->info('');
                $this->warn('No se modificó la base de datos. Ejecuta nuevamente con --apply para aplicar.');
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function separarPresentacion(string $nombre): array
    {
        $base = trim($nombre);
        $partes = [];

        $cambio = true;
        while ($cambio) {
            $cambio = false;
            foreach ($this->patrones as $patron) {
                if (preg_match($patron, $base, $match)) {
                    $texto = trim($match[0]);
                    $nuevaBase = trim(preg_replace($patron, '', $base, 1));
                    if ($nuevaBase !== '' && $texto !== '') {
                        array_unshift($partes, $texto);
                        $base = $nuevaBase;
                        $cambio = true;
                        break;
                    }
                }
            }
        }

        $presentacion = implode(' ', $partes);
        $presentacion = preg_replace('/\s*[xX]\s*/u', 'x', $presentacion);
        $presentacion = preg_replace('/\s+/', ' ', trim($presentacion));

        return [$base, $presentacion];
    }

    private function ordenPresentacion(string $presentacion): float
    {
        $texto = Str::ascii(mb_strtoupper($presentacion));

        if (preg_match('/(\d+)\s*\/\s*(\d+)/', $texto, $match) && (int) $match[2] !== 0) {
            $valor = ((float) $match[1]) / ((float) $match[2]);
            if (strpos($texto, 'KILO') !== false) {
                $valor *= 1000;
            }

            return $valor;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)/', $texto, $match)) {
            $valor = (float) str_replace(',', '.', $match[1]);
            if (strpos($texto, 'KILO') !== false) {
                $valor *= 1000;
            }

            return $valor;
        }

        return 9999;
    }

    private function normalizarBase(string $base): string
    {
        $texto = Str::ascii(mb_strtoupper($base));
        $texto = preg_replace('/\b(DE|DEL|LA|EL|LOS|LAS)\b/u', ' ', $texto);

        return trim(preg_replace('/\s+/', ' ', $texto));
    }

    private function presentacionDesdeCategoria(string $categoria): string
    {
        $categoria = trim($categoria);
        if ($categoria === '') {
            return '';
        }

        if (preg_match('/(\d+(?:[.,]\d+)?\s*[xX]\s*\d+(?:[.,]\d+)?)/u', $categoria, $match)) {
            return $match[1];
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)/u', $categoria, $match)) {
            return $match[1];
        }

        if (preg_match('/\b(porci[oó]n(?:es)?|1\/4\s*kilo|1\/2\s*kilo|1\s*kilo|entero|mediano|grande|familiar|personal|individual)\b/iu', $categoria, $match)) {
            return $match[1];
        }

        return '';
    }
}
