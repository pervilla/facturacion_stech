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
            'empresa' => $this->faker->company,
            'nombre_comercial' => $this->faker->company,
            'descripcion1' => $this->faker->sentence(4),
            'ruc' => $this->faker->numerify('###########'),
            'domicilio_fiscal' => $this->faker->address,
            'correo' => $this->faker->companyEmail,
            'certificate' => 'certificado_prueba',
            'user_sunat' => 'USUARIO',
            'pwd_sunat' => 'clave123',
            'service' => 'FE_BETA',
            'activo' => '1',
        ];
    }
}
