<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Completa el mapeo de las categorías financieras existentes:
 * - cont_cuenta_id (cuenta contable del plan contable interno)
 * - tipo_gasto_ref (para el filtro del formulario de Gasto Rápido)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categorias_financieras') || ! Schema::hasTable('cont_cuentas')) {
            return;
        }

        $cuentas = DB::table('cont_cuentas')->pluck('id', 'codigo');

        // Ingresos -> 70 Ingresos por Ventas
        if (isset($cuentas['70'])) {
            DB::table('categorias_financieras')
                ->where('tipo', 'ingreso')
                ->whereNull('cont_cuenta_id')
                ->update(['cont_cuenta_id' => $cuentas['70']]);
        }

        // Egresos: Personal -> 62, Servicios -> 63, resto -> 60 (Compras/Insumos)
        foreach (DB::table('categorias_financieras')->where('tipo', 'egreso')->whereNull('cont_cuenta_id')->get() as $cat) {
            $nombre = mb_strtolower((string) $cat->nombre);
            if (str_contains($nombre, 'personal') || str_contains($nombre, 'sueldo') || str_contains($nombre, 'planilla')) {
                $codigo = '62';
            } elseif (str_contains($nombre, 'servicio') || str_contains($nombre, 'alquiler') || str_contains($nombre, 'luz') || str_contains($nombre, 'agua')) {
                $codigo = '63';
            } else {
                $codigo = '60';
            }
            $cuentaId = $cuentas[$codigo] ?? ($cuentas['63'] ?? null);
            if ($cuentaId) {
                DB::table('categorias_financieras')->where('id', $cat->id)->update(['cont_cuenta_id' => $cuentaId]);
            }
        }

        // tipo_gasto_ref para el formulario de Gasto Rápido
        foreach (DB::table('categorias_financieras')->where('tipo', 'egreso')->whereNull('tipo_gasto_ref')->get() as $cat) {
            $nombre = mb_strtolower((string) $cat->nombre);
            if (str_contains($nombre, 'personal') || str_contains($nombre, 'sueldo') || str_contains($nombre, 'planilla')) {
                $ref = 'personal';
            } elseif (str_contains($nombre, 'servicio') || str_contains($nombre, 'alquiler') || str_contains($nombre, 'luz') || str_contains($nombre, 'agua')) {
                $ref = 'servicios';
            } else {
                $ref = 'otros';
            }
            DB::table('categorias_financieras')->where('id', $cat->id)->update(['tipo_gasto_ref' => $ref]);
        }
    }

    public function down(): void
    {
        // No reversible: solo completa datos faltantes.
    }
};
