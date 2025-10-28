<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoriasFinancierasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Categorías de Ingresos
        $categoriasIngresos = [
            [
                'nombre' => 'Ventas',
                'tipo' => 'ingreso',
                'color' => '#28a745',
                'icono' => 'fas fa-shopping-cart',
                'orden' => 1,
                'subcategorias' => [
                    'Ventas al Contado',
                    'Ventas al Crédito',
                    'Ventas por Delivery'
                ]
            ],
            [
                'nombre' => 'Servicios',
                'tipo' => 'ingreso',
                'color' => '#17a2b8',
                'icono' => 'fas fa-tools',
                'orden' => 2,
                'subcategorias' => [
                    'Servicios Técnicos',
                    'Consultoría',
                    'Mantenimiento'
                ]
            ],
            [
                'nombre' => 'Otros Ingresos',
                'tipo' => 'ingreso',
                'color' => '#6f42c1',
                'icono' => 'fas fa-plus-circle',
                'orden' => 3,
                'subcategorias' => [
                    'Intereses',
                    'Descuentos Obtenidos',
                    'Ingresos Extraordinarios'
                ]
            ]
        ];

        // Categorías de Egresos
        $categoriasEgresos = [
            [
                'nombre' => 'Compras de Mercadería',
                'tipo' => 'egreso',
                'color' => '#dc3545',
                'icono' => 'fas fa-boxes',
                'orden' => 1,
                'subcategorias' => [
                    'Productos para Venta',
                    'Materias Primas',
                    'Insumos'
                ]
            ],
            [
                'nombre' => 'Gastos de Personal',
                'tipo' => 'egreso',
                'color' => '#fd7e14',
                'icono' => 'fas fa-users',
                'orden' => 2,
                'subcategorias' => [
                    'Sueldos y Salarios',
                    'Gratificaciones',
                    'Beneficios Sociales',
                    'Adelantos'
                ]
            ],
            [
                'nombre' => 'Servicios Básicos',
                'tipo' => 'egreso',
                'color' => '#ffc107',
                'icono' => 'fas fa-bolt',
                'orden' => 3,
                'subcategorias' => [
                    'Electricidad',
                    'Agua',
                    'Internet',
                    'Teléfono',
                    'Gas'
                ]
            ],
            [
                'nombre' => 'Transporte y Delivery',
                'tipo' => 'egreso',
                'color' => '#20c997',
                'icono' => 'fas fa-truck',
                'orden' => 4,
                'subcategorias' => [
                    'Combustible',
                    'Mantenimiento Vehículos',
                    'Delivery',
                    'Transporte Público'
                ]
            ],
            [
                'nombre' => 'Gastos Administrativos',
                'tipo' => 'egreso',
                'color' => '#6c757d',
                'icono' => 'fas fa-file-alt',
                'orden' => 5,
                'subcategorias' => [
                    'Útiles de Oficina',
                    'Papelería',
                    'Software',
                    'Licencias'
                ]
            ],
            [
                'nombre' => 'Impuestos y Tributos',
                'tipo' => 'egreso',
                'color' => '#e83e8c',
                'icono' => 'fas fa-percentage',
                'orden' => 6,
                'subcategorias' => [
                    'IGV',
                    'Renta',
                    'Arbitrios',
                    'Licencias Municipales'
                ]
            ],
            [
                'nombre' => 'Alquileres',
                'tipo' => 'egreso',
                'color' => '#795548',
                'icono' => 'fas fa-home',
                'orden' => 7,
                'subcategorias' => [
                    'Alquiler Local',
                    'Alquiler Equipos',
                    'Alquiler Vehículos'
                ]
            ],
            [
                'nombre' => 'Mantenimiento',
                'tipo' => 'egreso',
                'color' => '#607d8b',
                'icono' => 'fas fa-wrench',
                'orden' => 8,
                'subcategorias' => [
                    'Mantenimiento Local',
                    'Mantenimiento Equipos',
                    'Reparaciones'
                ]
            ],
            [
                'nombre' => 'Gastos Financieros',
                'tipo' => 'egreso',
                'color' => '#9c27b0',
                'icono' => 'fas fa-credit-card',
                'orden' => 9,
                'subcategorias' => [
                    'Intereses Bancarios',
                    'Comisiones',
                    'Gastos Bancarios'
                ]
            ],
            [
                'nombre' => 'Otros Gastos',
                'tipo' => 'egreso',
                'color' => '#424242',
                'icono' => 'fas fa-minus-circle',
                'orden' => 10,
                'subcategorias' => [
                    'Gastos Varios',
                    'Imprevistos',
                    'Donaciones'
                ]
            ]
        ];

        // Insertar categorías y subcategorías
        foreach (array_merge($categoriasIngresos, $categoriasEgresos) as $categoria) {
            $subcategorias = $categoria['subcategorias'];
            unset($categoria['subcategorias']);
            
            $categoriaId = DB::table('categorias_financieras')->insertGetId(array_merge($categoria, [
                'created_at' => now(),
                'updated_at' => now()
            ]));

            foreach ($subcategorias as $index => $subcategoria) {
                DB::table('subcategorias_financieras')->insert([
                    'categoria_id' => $categoriaId,
                    'nombre' => $subcategoria,
                    'orden' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }
    }
}
