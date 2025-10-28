<?php 
// database/seeders/GrupoClienteSeeder.php
namespace Database\Seeders;

use App\Models\GrupoCliente;
use Illuminate\Database\Seeder;

class GrupoClienteSeeder extends Seeder
{
    public function run()
    {
        $grupos = [
            ['nombre' => 'Minoristas', 'codigo' => 'MIN', 'descuento' => 5],
            ['nombre' => 'Mayoristas', 'codigo' => 'MAY', 'descuento' => 15],
            ['nombre' => 'Distribuidores', 'codigo' => 'DIS', 'descuento' => 20],
        ];
        
        foreach ($grupos as $grupo) {
            GrupoCliente::create($grupo);
        }
    }
}