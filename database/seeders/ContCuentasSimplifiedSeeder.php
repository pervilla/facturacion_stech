<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContCuenta;

class ContCuentasSimplifiedSeeder extends Seeder
{
    public function run(): void
    {
        $cuentas = [
            // ACTIVO (Clase 1, 2)
            ['codigo' => '10', 'nombre' => 'Efectivo y Equivalentes', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => false, 'padre_id' => null],
            ['codigo' => '101', 'nombre' => 'Caja Chica', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => true, 'padre_id' => 1], // Assuming ID 1
            ['codigo' => '104', 'nombre' => 'Bancos / Cuentas Corrientes', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => true, 'padre_id' => 1],

            ['codigo' => '12', 'nombre' => 'Cuentas por Cobrar Comerciales', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => true, 'padre_id' => null],
            ['codigo' => '13', 'nombre' => 'Cuentas por Cobrar Socios/Intercompany', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => true, 'padre_id' => null],

            ['codigo' => '20', 'nombre' => 'Inventarios / Mercaderías', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => false, 'padre_id' => null],
            ['codigo' => '201', 'nombre' => 'Productos Terminados', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => true, 'padre_id' => 6],
            ['codigo' => '241', 'nombre' => 'Materias Primas / Insumos', 'tipo' => 'ACTIVO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => true, 'padre_id' => 6],

            // PASIVO (Clase 4)
            ['codigo' => '40', 'nombre' => 'Tributos (IGV/Renta)', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'permite_movimiento' => true, 'padre_id' => null],
            ['codigo' => '42', 'nombre' => 'Cuentas por Pagar Comerciales', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'permite_movimiento' => true, 'padre_id' => null],
            ['codigo' => '43', 'nombre' => 'Cuentas por Pagar Socios/Intercompany', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'permite_movimiento' => true, 'padre_id' => null],
            ['codigo' => '41', 'nombre' => 'Sueldos y Salarios por Pagar', 'tipo' => 'PASIVO', 'naturaleza' => 'ACREEDORA', 'permite_movimiento' => true, 'padre_id' => null],

            // PATRIMONIO (Clase 5)
            ['codigo' => '50', 'nombre' => 'Capital Social', 'tipo' => 'PATRIMONIO', 'naturaleza' => 'ACREEDORA', 'permite_movimiento' => true, 'padre_id' => null],
            ['codigo' => '59', 'nombre' => 'Resultados Acumulados', 'tipo' => 'PATRIMONIO', 'naturaleza' => 'ACREEDORA', 'permite_movimiento' => true, 'padre_id' => null],

            // INGRESOS (Clase 7)
            ['codigo' => '70', 'nombre' => 'Ingresos por Ventas', 'tipo' => 'INGRESO', 'naturaleza' => 'ACREEDORA', 'permite_movimiento' => true, 'padre_id' => null],

            // GASTOS (Clase 6)
            ['codigo' => '60', 'nombre' => 'Compras de Insumos / Mercadería', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => true, 'padre_id' => null],
            ['codigo' => '62', 'nombre' => 'Gastos de Personal', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => true, 'padre_id' => null],
            ['codigo' => '63', 'nombre' => 'Gastos por Servicios (Alquiler, Luz)', 'tipo' => 'GASTO', 'naturaleza' => 'DEUDORA', 'permite_movimiento' => true, 'padre_id' => null],
        ];

        // Inserting without IDs first might be tricky for parent_id. 
        // Let's do it in order.

        foreach ($cuentas as $c) {
            // Find parent if exists by code
            $padreId = null;
            if ($c['padre_id'] !== null) {
                // This logic is a bit flawed since we don't know the IDs yet if we rely on loop order.
                // Better insert parents first or find by code.
            }

            // Using code as temporary way to link
        }

        // Simpler for Seeder: Insert explicitly.
        $this->insertCuenta('10', 'Efectivo y Equivalentes', 'ACTIVO', 'DEUDORA', false);
        $this->insertCuenta('101', 'Caja Chica', 'ACTIVO', 'DEUDORA', true, '10');
        $this->insertCuenta('104', 'Bancos / Cuentas Corrientes', 'ACTIVO', 'DEUDORA', true, '10');
        
        $this->insertCuenta('12', 'Cuentas por Cobrar Comerciales', 'ACTIVO', 'DEUDORA', true);
        $this->insertCuenta('13', 'Cuentas por Cobrar Socios/Intercompany', 'ACTIVO', 'DEUDORA', true);
        
        $this->insertCuenta('20', 'Inventarios / Mercaderías', 'ACTIVO', 'DEUDORA', false);
        $this->insertCuenta('201', 'Productos Terminados', 'ACTIVO', 'DEUDORA', true, '20');
        $this->insertCuenta('241', 'Materias Primas / Insumos', 'ACTIVO', 'DEUDORA', true, '20');

        $this->insertCuenta('40', 'Tributos (IGV/Renta)', 'PASIVO', 'ACREEDORA', true);
        $this->insertCuenta('41', 'Sueldos y Salarios por Pagar', 'PASIVO', 'ACREEDORA', true);
        $this->insertCuenta('42', 'Cuentas por Pagar Comerciales', 'PASIVO', 'ACREEDORA', true);
        $this->insertCuenta('43', 'Cuentas por Pagar Socios/Intercompany', 'PASIVO', 'ACREEDORA', true);

        $this->insertCuenta('50', 'Capital Social', 'PATRIMONIO', 'ACREEDORA', true);
        $this->insertCuenta('59', 'Resultados Acumulados', 'PATRIMONIO', 'ACREEDORA', true);

        $this->insertCuenta('70', 'Ingresos por Ventas', 'INGRESO', 'ACREEDORA', true);

        $this->insertCuenta('60', 'Compras de Insumos / Mercadería', 'GASTO', 'DEUDORA', true);
        $this->insertCuenta('62', 'Gastos de Personal (Sueldos)', 'GASTO', 'DEUDORA', true);
        $this->insertCuenta('63', 'Gastos por Servicios (Luz, Alquiler)', 'GASTO', 'DEUDORA', true);
    }

    private function insertCuenta($codigo, $nombre, $tipo, $naturaleza, $permite, $padreCodigo = null)
    {
        $padreId = null;
        if ($padreCodigo) {
            $padreId = ContCuenta::where('codigo', $padreCodigo)->first()->id;
        }

        ContCuenta::create([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'tipo' => $tipo,
            'naturaleza' => $naturaleza,
            'permite_movimiento' => $permite,
            'padre_id' => $padreId
        ]);
    }
}
