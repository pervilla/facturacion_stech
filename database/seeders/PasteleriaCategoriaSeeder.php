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
        $categorias = [
            [
                'nombre' => 'Pasteles de Fiesta',
                'slug' => 'pasteles-fiesta',
                'descripcion' => 'Pasteles decorados para cumpleaños, bodas y celebraciones especiales',
                'color' => '#ffafcc',
                'activo' => true,
                'orden' => 1,
                'theme' => 'pasteleria'
            ],
            [
                'nombre' => 'Cupcakes y Minipasteles',
                'slug' => 'cupcakes-minipasteles',
                'descripcion' => 'Deliciosos cupcakes y pasteles individuales para cualquier ocasión',
                'color' => '#a2d2ff',
                'activo' => true,
                'orden' => 2,
                'theme' => 'pasteleria'
            ],
            [
                'nombre' => 'Galletas Decoradas',
                'slug' => 'galletas-decoradas',
                'descripcion' => 'Galletas artesanales con diseños personalizados y creativos',
                'color' => '#cdb4db',
                'activo' => true,
                'orden' => 3,
                'theme' => 'pasteleria'
            ],
            [
                'nombre' => 'Postres Gourmet',
                'slug' => 'postres-gourmet',
                'descripcion' => 'Postres sofisticados y elegantes para paladares exigentes',
                'color' => '#ffc8dd',
                'activo' => true,
                'orden' => 4,
                'theme' => 'pasteleria'
            ],
            [
                'nombre' => 'Tartas y Pies',
                'slug' => 'tartas-pies',
                'descripcion' => 'Tartas frutales, de crema y pies tradicionales',
                'color' => '#bde0fe',
                'activo' => true,
                'orden' => 5,
                'theme' => 'pasteleria'
            ],
            [
                'nombre' => 'Panadería Artesanal',
                'slug' => 'panaderia-artesanal',
                'descripcion' => 'Panes dulces, bollos y productos de panadería tradicional',
                'color' => '#ffafcc',
                'activo' => true,
                'orden' => 6,
                'theme' => 'pasteleria'
            ],
            [
                'nombre' => 'Chocolates y Bombones',
                'slug' => 'chocolates-bombones',
                'descripcion' => 'Chocolates artesanales, trufas y bombones gourmet',
                'color' => '#8b4513',
                'activo' => true,
                'orden' => 7,
                'theme' => 'pasteleria'
            ],
            [
                'nombre' => 'Postres Sin Gluten',
                'slug' => 'postres-sin-gluten',
                'descripcion' => 'Deliciosas opciones sin gluten para todos',
                'color' => '#98fb98',
                'activo' => true,
                'orden' => 8,
                'theme' => 'pasteleria'
            ]
        ];

        foreach ($categorias as $categoria) {
            CategoriaEcommerce::create($categoria);
        }
    }
}