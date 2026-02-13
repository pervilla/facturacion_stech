<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Producto;
use App\Models\ProductoEcommerce;
use App\Models\CategoriaEcommerce;

class PasteleriaProductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Obtener productos de pastelería (nombres que contengan palabras clave)
        $productos = Producto::where(function($query) {
            $query->where('prod_nombre', 'like', '%choco%')
                  ->orWhere('prod_nombre', 'like', '%pastel%')
                  ->orWhere('prod_nombre', 'like', '%keke%')
                  ->orWhere('prod_nombre', 'like', '%moka%')
                  ->orWhere('prod_nombre', 'like', '%selva%')
                  ->orWhere('prod_nombre', 'like', '%tres leches%')
                  ->orWhere('prod_nombre', 'like', '%chocomenta%');
        })->get();

        if ($productos->count() === 0) {
            $this->command->info('No hay productos de pastelería.');
            return;
        }

        // Obtener categorías del tema pasteleria
        $categorias = CategoriaEcommerce::where('theme', 'pasteleria')->get();

        if ($categorias->count() === 0) {
            $this->command->info('No hay categorías de pastelería. Ejecuta PasteleriaCategoriaSeeder.');
            return;
        }

        // Imágenes disponibles (usar algunas existentes)
        $imagenes = [
            'images/1728575554.png',
            'images/1728576492.png',
            'images/1769464060.png',
            'images/1728512735.png',
            'images/1728512813.png',
        ];

        foreach ($productos as $index => $producto) {
            // Verificar si ya existe producto ecommerce para este producto
            $productoEcommerce = ProductoEcommerce::where('producto_id', $producto->prod_id)->first();

            if (!$productoEcommerce) {
                // Precio base (simulado)
                $precios = [45.00, 55.00, 65.00, 75.00, 85.00, 95.00, 120.00, 150.00];
                $precioOnline = $precios[$index % count($precios)];

                // Crear producto e-commerce
                $productoEcommerce = ProductoEcommerce::create([
                    'producto_id' => $producto->prod_id,
                    'activo' => true,
                    'destacado' => $index < 3, // Primeros 3 destacados
                    'banner_principal' => $index === 0, // Solo el primero en banner
                    'orden' => $index + 1,
                    'precio_online' => $precioOnline,
                    'stock_minimo' => 2,
                    'descripcion_corta' => $this->generarDescripcionCorta($producto->prod_nombre),
                    'descripcion_larga' => $this->generarDescripcionLarga($producto->prod_nombre),
                    'imagenes' => [$imagenes[$index % count($imagenes)]],
                    'tags' => $this->generarTags($producto->prod_nombre)
                ]);
                $this->command->info("Producto pastelería creado: {$producto->prod_codigo} - {$producto->prod_nombre}");
            } else {
                $this->command->info("Producto pastelería ya existe: {$producto->prod_codigo} - {$producto->prod_nombre}");
            }

            // Asignar categorías de pastelería (eliminar categorías anteriores si las hay)
            $productoEcommerce->categorias()->sync($categorias->random(rand(1, min(2, $categorias->count())))->pluck('id'));
        }

        $this->command->info("Procesados {$productos->count()} productos de pastelería");
    }

    /**
     * Generar descripción corta
     */
    private function generarDescripcionCorta($nombre)
    {
        $descripciones = [
            'Delicioso pastel artesanal para tus celebraciones',
            'Postre gourmet elaborado con los mejores ingredientes',
            'Ideal para cumpleaños, bodas y ocasiones especiales',
            'Producto fresco y de alta calidad',
            'Elaborado con chocolate premium y ingredientes naturales',
            'Decorado artesanalmente por nuestros expertos reposteros',
            'Perfecto para endulzar tus momentos especiales',
            'Postre tradicional con un toque moderno'
        ];

        return $descripciones[array_rand($descripciones)];
    }

    /**
     * Generar descripción larga
     */
    private function generarDescripcionLarga($nombre)
    {
        return "Este exquisito postre está elaborado con los más finos ingredientes y siguiendo recetas tradicionales. " .
               "Nuestros reposteros expertos le dan un toque especial de creatividad y calidad. " .
               "Ideal para cualquier celebración, desde cumpleaños hasta eventos corporativos. " .
               "Todos nuestros productos son preparados diariamente para garantizar frescura y sabor. " .
               "Puedes personalizar tu pedido con diseños y mensajes especiales.";
    }

    /**
     * Generar tags
     */
    private function generarTags($nombre)
    {
        $tags = [];
        $nombre = strtolower($nombre);

        // Tags basados en palabras clave
        if (str_contains($nombre, 'choco')) {
            $tags[] = 'chocolate';
            $tags[] = 'chocoberry';
            $tags[] = 'chocolate premium';
        }

        if (str_contains($nombre, 'keke') || str_contains($nombre, 'vainilla')) {
            $tags[] = 'keke';
            $tags[] = 'vainilla';
            $tags[] = 'torta';
        }

        if (str_contains($nombre, 'moka')) {
            $tags[] = 'café';
            $tags[] = 'moka';
            $tags[] = 'cremoso';
        }

        if (str_contains($nombre, 'selva')) {
            $tags[] = 'selva negra';
            $tags[] = 'fresa';
            $tags[] = 'crema';
        }

        if (str_contains($nombre, 'tres leches')) {
            $tags[] = 'tres leches';
            $tags[] = 'húmedo';
            $tags[] = 'clásico';
        }

        // Tags generales
        $tagsGenerales = ['pastelería', 'postre', 'dulce', 'celebración', 'repostería'];
        $tags = array_merge($tags, array_slice($tagsGenerales, 0, 3));

        return array_unique($tags);
    }
}
