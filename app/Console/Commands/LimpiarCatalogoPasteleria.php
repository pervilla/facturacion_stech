<?php

namespace App\Console\Commands;

use App\Models\CategoriaEcommerce;
use App\Models\Producto;
use App\Models\ProductoEcommerce;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LimpiarCatalogoPasteleria extends Command
{
    protected $signature = 'pasteleria:limpiar {--apply : Guarda los cambios en la base de datos}';

    protected $description = 'Elimina categorías y productos e-commerce que no usa la vista del home de pastelería';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $categoriasConfig = config('pasteleria.categorias', []);
        $posIds = array_column($categoriasConfig, 'pos_id');
        $slugsHome = array_column($categoriasConfig, 'slug');

        $slugByPos = [];
        foreach ($categoriasConfig as $cat) {
            $slugByPos[$cat['pos_id']] = $cat['slug'];
        }

        $this->info($apply ? 'Aplicando limpieza...' : 'Simulación (dry-run). Usa --apply para guardar.');

        // 1. Sabores que muestra el home (mismo criterio que PasteleriaController)
        $sabores = Producto::with(['variantes' => function ($q) {
            $q->where('prod_estado', 1);
        }])
            ->where('prod_estado', 1)
            ->where('prod_es_insumo', 0)
            ->whereNull('prod_padre_id')
            ->whereIn('prod_categoria_id', $posIds)
            ->get();

        $ecoms = ProductoEcommerce::all()->keyBy('producto_id');

        // 2. Productos e-commerce que el home realmente usa para obtener imágenes
        $usados = [];
        foreach ($sabores as $sabor) {
            $directo = $ecoms[$sabor->prod_id] ?? null;
            if ($directo && $this->tieneImagen($directo)) {
                $usados[$directo->id] = true;

                continue;
            }

            foreach ($sabor->variantes as $variante) {
                $pe = $ecoms[$variante->prod_id] ?? null;
                if ($pe && $this->tieneImagen($pe)) {
                    $usados[$pe->id] = true;
                    break;
                }
            }
        }

        // 3. Categorías e-commerce que sí son las del home
        $categoriasHome = CategoriaEcommerce::where('theme', 'pasteleria')
            ->whereIn('slug', $slugsHome)
            ->get();

        $categoriasHomeIds = $categoriasHome->pluck('id')->all();
        $categoriasHomePorSlug = $categoriasHome->keyBy('slug');
        $categoriasAEliminar = CategoriaEcommerce::whereNotIn('id', $categoriasHomeIds)->get();

        $ecomsAEliminar = ProductoEcommerce::whereNotIn('id', array_keys($usados))->get();

        $this->line('Sabores del home: '.$sabores->count());
        $this->line('Productos e-commerce usados por el home: '.count($usados));
        $this->line('Productos e-commerce a eliminar: '.$ecomsAEliminar->count());
        $this->line('Categorías e-commerce del home: '.$categoriasHome->count());
        $this->line('Categorías e-commerce a eliminar: '.$categoriasAEliminar->count());
        $this->newLine();

        foreach ($categoriasAEliminar as $cat) {
            $this->line('[eliminar categoría] '.$cat->theme.' · '.$cat->nombre.' ('.$cat->slug.')');
        }

        DB::beginTransaction();

        try {
            if ($apply) {
                $ecomIdsEliminar = $ecomsAEliminar->pluck('id')->all();
                $catIdsEliminar = $categoriasAEliminar->pluck('id')->all();

                // Backup de lo que se va a eliminar
                $backup = [
                    'fecha' => now()->toDateTimeString(),
                    'categorias_ecommerce' => $categoriasAEliminar->toArray(),
                    'productos_ecommerce' => $ecomsAEliminar->toArray(),
                    'producto_categoria_ecommerce' => DB::table('producto_categoria_ecommerce')
                        ->whereIn('producto_ecommerce_id', $ecomIdsEliminar)
                        ->orWhereIn('categoria_ecommerce_id', $catIdsEliminar)
                        ->get()
                        ->toArray(),
                ];
                $dirBackup = storage_path('app/backups');
                if (!is_dir($dirBackup)) {
                    @mkdir($dirBackup, 0775, true);
                }
                $rutaBackup = $dirBackup.'/pasteleria_ecommerce_backup_'.now()->format('Ymd_His').'.json';
                file_put_contents($rutaBackup, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $this->line('Backup guardado en: '.$rutaBackup);

                // Eliminar productos e-commerce no usados (y sus pivotes)
                if (!empty($ecomIdsEliminar)) {
                    DB::table('producto_categoria_ecommerce')->whereIn('producto_ecommerce_id', $ecomIdsEliminar)->delete();
                    ProductoEcommerce::whereIn('id', $ecomIdsEliminar)->delete();
                }

                // Eliminar categorías no usadas (y sus pivotes)
                if (!empty($catIdsEliminar)) {
                    DB::table('producto_categoria_ecommerce')->whereIn('categoria_ecommerce_id', $catIdsEliminar)->delete();
                    CategoriaEcommerce::whereIn('id', $catIdsEliminar)->delete();
                }

                // Sincronizar los productos e-commerce que quedan con su categoría del home
                $ecomsRestantes = ProductoEcommerce::with('producto')->whereIn('id', array_keys($usados))->get();
                foreach ($ecomsRestantes as $pe) {
                    $producto = $pe->producto;
                    if (!$producto) {
                        continue;
                    }

                    $posCatId = $producto->prod_categoria_id;
                    if (!$posCatId && $producto->padre) {
                        $posCatId = $producto->padre->prod_categoria_id;
                    }

                    $slug = $slugByPos[$posCatId] ?? null;
                    if ($slug && isset($categoriasHomePorSlug[$slug])) {
                        $pe->categorias()->sync([$categoriasHomePorSlug[$slug]->id]);
                    }
                }

                DB::commit();
            } else {
                DB::rollBack();
            }

            $this->info('Limpieza del catálogo de pastelería completada.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    private function tieneImagen(ProductoEcommerce $pe): bool
    {
        $imagenes = $pe->imagenes;

        if (!is_array($imagenes) || empty($imagenes)) {
            return false;
        }

        $primera = $imagenes[0] ?? null;

        return is_string($primera) && trim($primera) !== '';
    }
}
