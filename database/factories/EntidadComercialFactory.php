<?php

namespace Database\Factories;

use App\Models\EntidadComercial;
use Illuminate\Database\Eloquent\Factories\Factory;

class EntidadComercialFactory extends Factory
{
    protected $model = EntidadComercial::class;

    public function definition()
    {
        return [
            'razon_social' => $this->faker->company,
            'ruc' => $this->faker->numerify('###########'),
            'direccion' => $this->faker->address,
            'telefono' => $this->faker->phoneNumber,
            'email' => $this->faker->companyEmail,
            'es_cliente' => true,
            'es_proveedor' => false,
            'estado' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
