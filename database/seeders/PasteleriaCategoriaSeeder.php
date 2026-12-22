<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CategoriaEcommerce;

class PasteleriaCategoriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categorias = config('pasteleria.categorias', []);

        foreach ($categorias as $cat) {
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
}
