<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CategoriaEcommerce;

class CategoriaEcommerceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categorias = [
            [
                'nombre' => 'Medicamentos',
                'slug' => 'medicamentos',
                'descripcion' => 'Medicamentos de venta libre y con receta',
                'color' => '#007bff',
                'activo' => true,
                'orden' => 1,
                'theme' => 'tienda'
            ],
            [
                'nombre' => 'Vitaminas y Suplementos',
                'slug' => 'vitaminas-suplementos',
                'descripcion' => 'Vitaminas, minerales y suplementos nutricionales',
                'color' => '#28a745',
                'activo' => true,
                'orden' => 2,
                'theme' => 'tienda'
            ],
            [
                'nombre' => 'Cuidado Personal',
                'slug' => 'cuidado-personal',
                'descripcion' => 'Productos para el cuidado e higiene personal',
                'color' => '#ffc107',
                'activo' => true,
                'orden' => 3,
                'theme' => 'tienda'
            ],
            [
                'nombre' => 'Bebé y Mamá',
                'slug' => 'bebe-mama',
                'descripcion' => 'Productos para bebés y cuidado maternal',
                'color' => '#e83e8c',
                'activo' => true,
                'orden' => 4,
                'theme' => 'tienda'
            ],
            [
                'nombre' => 'Primeros Auxilios',
                'slug' => 'primeros-auxilios',
                'descripcion' => 'Productos para primeros auxilios y emergencias',
                'color' => '#dc3545',
                'activo' => true,
                'orden' => 5,
                'theme' => 'tienda'
            ],
            [
                'nombre' => 'Belleza y Cosmética',
                'slug' => 'belleza-cosmetica',
                'descripcion' => 'Productos de belleza y cosmética',
                'color' => '#6f42c1',
                'activo' => true,
                'orden' => 6,
                'theme' => 'tienda'
            ],
            [
                'nombre' => 'Equipos Médicos',
                'slug' => 'equipos-medicos',
                'descripcion' => 'Equipos y dispositivos médicos',
                'color' => '#6c757d',
                'activo' => true,
                'orden' => 7,
                'theme' => 'tienda'
            ],
            [
                'nombre' => 'Nutrición Deportiva',
                'slug' => 'nutricion-deportiva',
                'descripcion' => 'Suplementos y productos para deportistas',
                'color' => '#fd7e14',
                'activo' => true,
                'orden' => 8,
                'theme' => 'tienda'
            ]
        ];

        foreach ($categorias as $categoria) {
            CategoriaEcommerce::create($categoria);
        }
    }
}
