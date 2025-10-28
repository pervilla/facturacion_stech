<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Producto;
use App\Models\ProductoEcommerce;
use App\Models\CategoriaEcommerce;

class ProductoEcommerceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Obtener algunos productos existentes
        $productos = Producto::where('prod_stock', '>', 0)
                            ->limit(10)
                            ->get();

        if ($productos->count() === 0) {
            $this->command->info('No hay productos con stock para agregar al e-commerce');
            return;
        }

        // Obtener categorías
        $categorias = CategoriaEcommerce::all();

        foreach ($productos as $index => $producto) {
            // Obtener precio de la primera unidad del producto
            $primeraUnidad = $producto->unidades()->first();
            $precioOnline = $primeraUnidad ? $primeraUnidad->precio : 10.00;

            // Crear producto e-commerce
            $productoEcommerce = ProductoEcommerce::create([
                'producto_id' => $producto->prod_id,
                'activo' => true,
                'destacado' => $index < 3, // Los primeros 3 como destacados
                'banner_principal' => $index === 0, // Solo el primero en banner
                'orden' => $index + 1,
                'precio_online' => $precioOnline,
                'stock_minimo' => 5,
                'descripcion_corta' => $this->generarDescripcionCorta($producto->prod_nombre),
                'descripcion_larga' => $this->generarDescripcionLarga($producto->prod_nombre),
                'imagenes' => [],
                'tags' => $this->generarTags($producto->prod_nombre)
            ]);

            // Asignar categorías aleatorias
            if ($categorias->count() > 0) {
                $categoriasAleatorias = $categorias->random(rand(1, min(3, $categorias->count())));
                $productoEcommerce->categorias()->attach($categoriasAleatorias->pluck('id'));
            }

            $this->command->info("Producto agregado: {$producto->prod_codigo} - {$producto->prod_nombre}");
        }

        $this->command->info("Se agregaron {$productos->count()} productos al e-commerce");
    }

    /**
     * Generar descripción corta
     */
    private function generarDescripcionCorta($nombre)
    {
        $descripciones = [
            'Producto de alta calidad para tu bienestar',
            'Ideal para el cuidado de tu salud',
            'Recomendado por profesionales de la salud',
            'Producto confiable y efectivo',
            'Para tu cuidado personal diario',
            'Calidad garantizada y resultados comprobados',
            'Tu aliado para una vida más saludable',
            'Producto premium para tu bienestar'
        ];

        return $descripciones[array_rand($descripciones)];
    }

    /**
     * Generar descripción larga
     */
    private function generarDescripcionLarga($nombre)
    {
        return "Este producto de alta calidad está diseñado para brindarte los mejores resultados. " .
               "Fabricado con los más altos estándares de calidad y siguiendo todas las normativas sanitarias. " .
               "Ideal para uso diario y recomendado por profesionales de la salud. " .
               "Contamos con stock disponible y entrega rápida. " .
               "Consulta con nuestros especialistas para obtener la mejor recomendación según tus necesidades.";
    }

    /**
     * Generar tags
     */
    private function generarTags($nombre)
    {
        $tags = [];
        $nombre = strtolower($nombre);

        // Tags basados en palabras clave comunes
        if (str_contains($nombre, 'vitamina')) {
            $tags[] = 'vitamina';
            $tags[] = 'suplemento';
            $tags[] = 'nutrición';
        }

        if (str_contains($nombre, 'dolor') || str_contains($nombre, 'analgesico')) {
            $tags[] = 'dolor';
            $tags[] = 'alivio';
            $tags[] = 'analgésico';
        }

        if (str_contains($nombre, 'infantil') || str_contains($nombre, 'niño')) {
            $tags[] = 'infantil';
            $tags[] = 'niños';
            $tags[] = 'pediatrico';
        }

        if (str_contains($nombre, 'jarabe') || str_contains($nombre, 'gotas')) {
            $tags[] = 'líquido';
            $tags[] = 'oral';
        }

        if (str_contains($nombre, 'crema') || str_contains($nombre, 'gel')) {
            $tags[] = 'tópico';
            $tags[] = 'piel';
            $tags[] = 'externo';
        }

        // Tags generales
        $tagsGenerales = ['salud', 'bienestar', 'farmacia', 'medicamento', 'tratamiento'];
        $tags = array_merge($tags, array_slice($tagsGenerales, 0, 2));

        return array_unique($tags);
    }
}
