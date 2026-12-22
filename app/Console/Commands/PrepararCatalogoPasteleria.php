<?php

namespace App\Console\Commands;

use App\Models\CategoriaEcommerce;
use App\Models\Producto;
use App\Models\ProductoEcommerce;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PrepararCatalogoPasteleria extends Command
{
    protected $signature = 'pasteleria:preparar {--apply : Guarda los cambios en la base de datos}';

    protected $description = 'Prepara las categorías públicas y el catálogo de la pastelería (Bomberry) a partir del POS';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $categorias = config('pasteleria.categorias', []);

        if (empty($categorias)) {
            $this->error('No hay categorías configuradas en config/pasteleria.php');

            return self::FAILURE;
        }

        $slugByPosId = [];
        foreach ($categorias as $cat) {
            $slugByPosId[$cat['pos_id']] = $cat['slug'];
        }

        $this->info($apply ? 'Aplicando cambios en la base de datos...' : 'Simulación (dry-run). Usa --apply para guardar.');

        DB::beginTransaction();

        try {
            $slugsActivos = [];

            // 1. Crear / actualizar categorías públicas del tema pasteleria
            foreach ($categorias as $cat) {
                $slugsActivos[] = $cat['slug'];
                $existe = CategoriaEcommerce::where('slug', $cat['slug'])->exists();

                $this->line(($existe ? '[actualizar]' : '[crear]')." categoría {$cat['nombre']} ({$cat['slug']})");

                if ($apply) {
                    CategoriaEcommerce::updateOrCreate(
                        ['slug' => $cat['slug']],
                        [
                            'nombre' => $cat['nombre'],
                            'descripcion' => $cat['descripcion'] ?? null,
                            'color' => $cat['color'] ?? '#763932',
                            'orden' => $cat['orden'] ?? 0,
                            'activo' => true,
                            'theme' => 'pasteleria',
                        ]
                    );
                }
            }

            // 2. Desactivar categorías antiguas de pasteleria que ya no están en la lista
            $antiguas = CategoriaEcommerce::where('theme', 'pasteleria')
                ->whereNotIn('slug', $slugsActivos)
                ->get();

            foreach ($antiguas as $cat) {
                $this->line('[desactivar] categoría antigua '.$cat->nombre.' ('.$cat->slug.')');
                if ($apply) {
                    $cat->activo = false;
                    $cat->save();
                }
            }

            // 3. Reasignar pivote y corregir slugs de los productos e-commerce de pastelería
            $catEcommerce = $apply
                ? CategoriaEcommerce::whereIn('slug', $slugsActivos)->get()->keyBy('slug')
                : collect();

            $productos = Producto::whereIn('prod_categoria_id', array_keys($slugByPosId))
                ->where('prod_es_insumo', 0)
                ->where('prod_estado', 1)
                ->get();

            $ecoms = ProductoEcommerce::with('producto')
                ->whereIn('producto_id', $productos->pluck('prod_id'))
                ->get();

            $this->line('Productos e-commerce de pastelería encontrados: '.$ecoms->count());

            foreach ($ecoms as $pe) {
                $producto = $pe->producto;
                if (!$producto) {
                    continue;
                }

                $posCatId = $producto->prod_categoria_id;
                if (!$posCatId && $producto->padre) {
                    $posCatId = $producto->padre->prod_categoria_id;
                }

                $slug = $slugByPosId[$posCatId] ?? null;
                if (!$slug) {
                    continue;
                }

                if ($apply) {
                    if (isset($catEcommerce[$slug])) {
                        $pe->categorias()->sync([$catEcommerce[$slug]->id]);
                    }

                    $pe->generarSlug();
                    $pe->save();
                }
            }

            if ($apply) {
                DB::commit();
            } else {
                DB::rollBack();
            }

            $this->info('Catálogo de pastelería preparado correctamente.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
