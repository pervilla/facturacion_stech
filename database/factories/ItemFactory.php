<?php

namespace Database\Factories;

use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

class ItemFactory extends Factory
{
    protected $model = Item::class;

    public function definition()
    {
        $cantidad = $this->faker->numberBetween(1, 10);
        $precio = $this->faker->randomFloat(2, 10, 100);
        $total = $cantidad * $precio;

        return [
            'comprobante_id' => null, // Se asignará en el test
            'producto_unidad_id' => 1,
            'descripcion' => $this->faker->words(3, true),
            'cantidad' => $cantidad,
            'precio' => $precio,
            'descuento' => 0.00,
            'total' => $total,
            'igv' => round($total * 0.18, 2),
            'tipo_igv_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
