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
        $total = round($cantidad * $precio, 2);
        $subtotal = round($total / 1.18, 2);

        return [
            'comprobante_id' => null, // Se asigna en el test
            'producto_id' => 1,
            'unidad_id' => 1,
            'descripcion' => $this->faker->words(3, true),
            'cantidad' => $cantidad,
            'costo' => $precio,
            'precio_base' => $precio,
            'importe' => $total,
            'subtotal' => $subtotal,
            'igv' => round($total - $subtotal, 2),
            'total' => $total,
            'descuento' => 0.00,
            'tipo_igv_id' => 1,
            'eliminado' => 0,
        ];
    }
}
