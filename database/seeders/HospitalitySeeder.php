<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TipoServicio;
use App\Models\UnidadServicio;

class HospitalitySeeder extends Seeder
{
    public function run()
    {
        // Crear tipos de servicio
        $restaurante = TipoServicio::create([
            'nombre' => 'Restaurante',
            'descripcion' => 'Servicio de restaurante con mesas'
        ]);

        $hotel = TipoServicio::create([
            'nombre' => 'Hotel',
            'descripcion' => 'Servicio de hospedaje con habitaciones'
        ]);

        // Crear mesas para restaurante
        for ($i = 1; $i <= 10; $i++) {
            UnidadServicio::create([
                'codigo' => 'MESA-' . str_pad($i, 2, '0', STR_PAD_LEFT),
                'nombre' => 'Mesa ' . $i,
                'tipo_servicio_id' => $restaurante->id,
                'capacidad' => rand(2, 8),
                'precio_base' => 0
            ]);
        }

        // Crear habitaciones para hotel
        for ($i = 101; $i <= 120; $i++) {
            UnidadServicio::create([
                'codigo' => 'HAB-' . $i,
                'nombre' => 'Habitación ' . $i,
                'tipo_servicio_id' => $hotel->id,
                'capacidad' => rand(1, 4),
                'precio_base' => rand(80, 200)
            ]);
        }
    }
}