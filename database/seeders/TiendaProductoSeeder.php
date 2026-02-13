<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Producto;
use App\Models\ProductoEcommerce;
use App\Models\CategoriaEcommerce;

class TiendaProductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Obtener productos de farmacia (código FARM-)
        $productos = Producto::where('prod_codigo', 'like', 'FARM-%')->get();

        if ($productos->count() === 0) {
            $this->command->info('No hay productos de farmacia. Ejecuta primero ProductosFarmaciaSeeder.');
            return;
        }

        // Obtener categorías del tema tienda
        $categorias = CategoriaEcommerce::where('theme', 'tienda')->get();

        if ($categorias->count() === 0) {
            $this->command->info('No hay categorías de tienda. Ejecuta CategoriaEcommerceSeeder.');
            return;
        }

        // Imágenes disponibles (usar algunas existentes)
        $imagenes = [
            'images/1728512735.png',
            'images/1728512813.png',
            'images/1728574099.png',
            'images/1728574351.png',
            'images/1728575236.png',
        ];

        foreach ($productos as $index => $producto) {
            // Precio base (simulado)
            $precios = [8.50, 12.00, 15.75, 22.50, 9.99, 18.30, 25.00, 32.50, 45.00, 7.25];
            $precioOnline = $precios[$index % count($precios)];

            // Crear producto e-commerce
            $productoEcommerce = ProductoEcommerce::create([
                'producto_id' => $producto->prod_id,
                'activo' => true,
                'destacado' => $index < 3, // Primeros 3 destacados
                'banner_principal' => $index === 0, // Solo el primero en banner
                'orden' => $index + 1,
                'precio_online' => $precioOnline,
                'stock_minimo' => 5,
                'descripcion_corta' => $this->generarDescripcionCorta($producto->prod_nombre),
                'descripcion_larga' => $this->generarDescripcionLarga($producto->prod_nombre),
                'imagenes' => [$imagenes[$index % count($imagenes)]],
                'tags' => $this->generarTags($producto->prod_nombre)
            ]);

            // Asignar categorías aleatorias del tema tienda
            $categoriasAleatorias = $categorias->random(rand(1, min(2, $categorias->count())));
            $productoEcommerce->categorias()->attach($categoriasAleatorias->pluck('id'));

            $this->command->info("Producto tienda agregado: {$producto->prod_codigo} - {$producto->prod_nombre}");
        }

        $this->command->info("Se agregaron {$productos->count()} productos a la tienda (farmacia)");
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

        // Tags basados en palabras clave
        if (str_contains($nombre, 'paracetamol') || str_contains($nombre, 'ibuprofeno')) {
            $tags[] = 'analgésico';
            $tags[] = 'dolor';
            $tags[] = 'fiebre';
        }

        if (str_contains($nombre, 'vitamina')) {
            $tags[] = 'vitamina';
            $tags[] = 'suplemento';
            $tags[] = 'nutrición';
        }

        if (str_contains($nombre, 'jarabe')) {
            $tags[] = 'tos';
            $tags[] = 'garganta';
            $tags[] = 'resfriado';
        }

        if (str_contains($nombre, 'crema') || str_contains($nombre, 'protector solar')) {
            $tags[] = 'piel';
            $tags[] = 'cuidado';
            $tags[] = 'cosmética';
        }

        if (str_contains($nombre, 'pañales')) {
            $tags[] = 'adulto mayor';
            $tags[] = 'cuidado';
            $tags[] = 'incontinencia';
        }

        if (str_contains($nombre, 'termómetro')) {
            $tags[] = 'medición';
            $tags[] = 'temperatura';
            $tags[] = 'equipo médico';
        }

        // Tags generales
        $tagsGenerales = ['salud', 'bienestar', 'farmacia', 'medicamento', 'tratamiento'];
        $tags = array_merge($tags, array_slice($tagsGenerales, 0, 2));

        return array_unique($tags);
    }
}
