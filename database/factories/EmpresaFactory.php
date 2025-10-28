<?php

namespace Database\Factories;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmpresaFactory extends Factory
{
    protected $model = Empresa::class;

    public function definition()
    {
        return [
            'razon_social' => $this->faker->company,
            'ruc' => $this->faker->numerify('###########'),
            'direccion' => $this->faker->address,
            'telefono' => $this->faker->phoneNumber,
            'email' => $this->faker->companyEmail,
            'estado' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
