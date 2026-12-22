<?php

namespace App\Console\Commands;

use App\Models\Producto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AsignarFamiliasProductos extends Command
{
    protected $signature = 'productos:familias {--apply : Guarda los cambios en la base de datos}';

    protected $description = 'Crea las categorías familia (Nivel 1 del POS) y reasigna productos y modelos según su tipo';

    private array $familias = [
        'Tortas' => ['orden' => 1, 'mostrar_pos' => 1],
        'Kekes' => ['orden' => 2, 'mostrar_pos' => 1],
        'Postres y Cheesecakes' => ['orden' => 3, 'mostrar_pos' => 1],
        'Bocaditos' => ['orden' => 4, 'mostrar_pos' => 1],
        'Panadería y Pastelería' => ['orden' => 5, 'mostrar_pos' => 1],
        'Porciones y Extras' => ['orden' => 6, 'mostrar_pos' => 1],
        'Farmacia' => ['orden' => 7, 'mostrar_pos' => 1],
        'Insumos' => ['orden' => 8, 'mostrar_pos' => 0],
    ];

    private array $palabrasFarmacia = [
        'PARACETAMOL', 'IBUPROFENO', 'JARABE', 'VITAMINA', 'CREMA HIDRATANTE',
        'PANALES', 'PAÑALES', 'CURITAS', 'TERMOMETRO', 'SUPLEMENTO',
        'PROTECTOR SOLAR', 'MEDICAMENTO', 'ANTIBIOTICO', 'GASA', 'ALCOHOL',
    ];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $productos = Producto::with(['padre', 'categoria'])
            ->orderBy('prod_id')
            ->get();

        $asignaciones = [];
        $porFamilia = [];

        foreach ($productos as $producto) {
            $familia = $this->clasificar($producto);
            $asignaciones[$producto->prod_id] = $familia;

            if ($producto->prod_padre_id === null) {
                $porFamilia[$familia][] = $producto->prod_nombre;
            }
        }

        $this->info(($apply ? 'Aplicando' : 'Simulación (dry-run; usa --apply para guardar)').': '.count($asignaciones).' productos a reasignar.');
        $this->line('');

        foreach (array_keys($this->familias) as $familia) {
            $nombres = $porFamilia[$familia] ?? [];
            sort($nombres);
            $this->info($familia.' ('.count($nombres).' modelos/productos):');
            foreach (array_chunk($nombres, 3) as $fila) {
                $this->line('  - '.implode(' | ', $fila));
            }
            $this->line('');
        }

        if (!$apply) {
            $this->warn('No se modificó la base de datos. Ejecuta nuevamente con --apply para aplicar.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($asignaciones) {
            $idsFamilias = [];

            foreach ($this->familias as $nombre => $config) {
                $categoria = DB::table('categoria')
                    ->where('cat_nombre', $nombre)
                    ->where('cat_funcion', 0)
                    ->first();

                if ($categoria) {
                    $id = (int) $categoria->cat_id;
                    DB::table('categoria')->where('cat_id', $id)->update([
                        'cat_nombre' => $nombre,
                        'cat_estado' => 1,
                        'cat_mostrar_pos' => $config['mostrar_pos'],
                        'cat_orden' => $config['orden'],
                    ]);
                } else {
                    $id = (int) DB::table('categoria')->insertGetId([
                        'cat_nombre' => $nombre,
                        'cat_estado' => 1,
                        'cat_funcion' => 0,
                        'cat_mostrar_pos' => $config['mostrar_pos'],
                        'cat_orden' => $config['orden'],
                    ]);
                }

                $idsFamilias[$nombre] = $id;
            }

            foreach ($asignaciones as $prodId => $familia) {
                DB::table('productos')
                    ->where('prod_id', $prodId)
                    ->update([
                        'prod_categoria_id' => $idsFamilias[$familia],
                        'updated_at' => now(),
                    ]);
            }

            // Ocultar categorías antiguas que ya quedaron sin productos
            $idsNuevos = array_values($idsFamilias);
            $viejas = DB::table('categoria')
                ->whereNotIn('cat_id', $idsNuevos)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('productos')
                        ->whereColumn('productos.prod_categoria_id', 'categoria.cat_id');
                })
                ->pluck('cat_id');

            if ($viejas->isNotEmpty()) {
                DB::table('categoria')
                    ->whereIn('cat_id', $viejas->all())
                    ->update([
                        'cat_estado' => 0,
                        'cat_mostrar_pos' => 0,
                    ]);
            }
        });

        $this->info('Familias creadas y productos reasignados correctamente.');

        return self::SUCCESS;
    }

    private function clasificar(Producto $producto): string
    {
        $referencia = $producto->padre ?: $producto;
        $nombreOriginal = $referencia->prod_nombre;
        $nombre = Str::ascii(mb_strtoupper($nombreOriginal));
        $categoriaVieja = (int) $referencia->prod_categoria_id;

        if ((int) $producto->prod_es_insumo === 1) {
            return 'Insumos';
        }

        foreach ($this->palabrasFarmacia as $palabra) {
            if (strpos($nombre, Str::ascii(mb_strtoupper($palabra))) !== false) {
                return 'Farmacia';
            }
        }

        // Si ya está en una categoría familia, conservarla (ejecución idempotente)
        $categoria = $referencia->categoria;
        if ($categoria && isset($this->familias[$categoria->cat_nombre])) {
            return $categoria->cat_nombre;
        }

        if (strpos($nombre, 'TURRON') !== false) {
            return 'Panadería y Pastelería';
        }

        if (in_array($nombre, ['PETIPAN', 'BISCOCHO'], true)) {
            return 'Panadería y Pastelería';
        }

        if (strpos($nombre, 'TORTA DECORADA') !== false) {
            return 'Tortas';
        }

        if (in_array($categoriaVieja, [1, 2, 3, 4, 5], true)) {
            return 'Tortas';
        }

        if ($categoriaVieja === 6) {
            return 'Kekes';
        }

        if (in_array($categoriaVieja, [7, 8], true)) {
            return 'Postres y Cheesecakes';
        }

        if ($categoriaVieja === 9) {
            return 'Panadería y Pastelería';
        }

        if ($categoriaVieja === 10) {
            return 'Bocaditos';
        }

        if ($categoriaVieja === 11) {
            return 'Porciones y Extras';
        }

        return 'Porciones y Extras';
    }
}
