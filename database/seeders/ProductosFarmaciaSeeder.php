<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Producto;

class ProductosFarmaciaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $productos = [
            [
                'prod_codigo' => 'FARM-001',
                'prod_nombre' => 'Paracetamol 500mg',
                'prod_stock' => 100,
                'prod_cantidad_minima' => 10,
                'prod_estado' => 1,
                'prod_categoria_id' => 1,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
            [
                'prod_codigo' => 'FARM-002',
                'prod_nombre' => 'Ibuprofeno 400mg',
                'prod_stock' => 80,
                'prod_cantidad_minima' => 10,
                'prod_estado' => 1,
                'prod_categoria_id' => 1,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
            [
                'prod_codigo' => 'FARM-003',
                'prod_nombre' => 'Vitamina C 1000mg',
                'prod_stock' => 50,
                'prod_cantidad_minima' => 5,
                'prod_estado' => 1,
                'prod_categoria_id' => 2,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
            [
                'prod_codigo' => 'FARM-004',
                'prod_nombre' => 'Jarabe para la Tos',
                'prod_stock' => 30,
                'prod_cantidad_minima' => 5,
                'prod_estado' => 1,
                'prod_categoria_id' => 1,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
            [
                'prod_codigo' => 'FARM-005',
                'prod_nombre' => 'Curitas Adhesivas',
                'prod_stock' => 200,
                'prod_cantidad_minima' => 20,
                'prod_estado' => 1,
                'prod_categoria_id' => 5,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
            [
                'prod_codigo' => 'FARM-006',
                'prod_nombre' => 'Termómetro Digital',
                'prod_stock' => 25,
                'prod_cantidad_minima' => 3,
                'prod_estado' => 1,
                'prod_categoria_id' => 7,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
            [
                'prod_codigo' => 'FARM-007',
                'prod_nombre' => 'Crema Hidratante',
                'prod_stock' => 60,
                'prod_cantidad_minima' => 10,
                'prod_estado' => 1,
                'prod_categoria_id' => 3,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
            [
                'prod_codigo' => 'FARM-008',
                'prod_nombre' => 'Protector Solar SPF 50',
                'prod_stock' => 40,
                'prod_cantidad_minima' => 5,
                'prod_estado' => 1,
                'prod_categoria_id' => 6,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
            [
                'prod_codigo' => 'FARM-009',
                'prod_nombre' => 'Pañales para Adultos',
                'prod_stock' => 70,
                'prod_cantidad_minima' => 10,
                'prod_estado' => 1,
                'prod_categoria_id' => 4,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
            [
                'prod_codigo' => 'FARM-010',
                'prod_nombre' => 'Suplemento Proteico',
                'prod_stock' => 35,
                'prod_cantidad_minima' => 5,
                'prod_estado' => 1,
                'prod_categoria_id' => 8,
                'prod_es_insumo' => 0,
                'prod_venta_rapida' => 1,
            ],
        ];

        foreach ($productos as $producto) {
            Producto::create($producto);
            $this->command->info("Producto farmacia creado: {$producto['prod_nombre']}");
        }
    }
}
