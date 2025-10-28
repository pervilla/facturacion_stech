<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TestMovimientoSimple extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventario:test-simple';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prueba simple de actualización de stock';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧪 Probando actualización de stock con updateOrInsert...');

        try {
            $prodId = 91;
            $almId = 1;
            $cantidad = 5;

            // Obtener saldo actual
            $saldoActual = DB::table('producto_almacen')
                ->where('prod_id', $prodId)
                ->where('alm_id', $almId)
                ->value('saldo') ?? 0;

            $this->line("📊 Saldo actual: $saldoActual");

            // Calcular nuevo saldo
            $nuevoSaldo = $saldoActual + $cantidad;

            $this->line("🔄 Agregando $cantidad unidades...");

            // Usar updateOrInsert
            $resultado = DB::table('producto_almacen')->updateOrInsert(
                [
                    'prod_id' => $prodId,
                    'alm_id' => $almId
                ],
                [
                    'saldo' => $nuevoSaldo,
                    'creation_time' => now(),
                    'modification_time' => now()
                ]
            );

            if ($resultado) {
                $this->info('✅ UpdateOrInsert exitoso!');
            } else {
                $this->warn('⚠️ UpdateOrInsert retornó false');
            }

            // Verificar el resultado
            $saldoFinal = DB::table('producto_almacen')
                ->where('prod_id', $prodId)
                ->where('alm_id', $almId)
                ->value('saldo');

            $this->line("📈 Saldo final: $saldoFinal");

            if ($saldoFinal == $nuevoSaldo) {
                $this->info('✅ Stock actualizado correctamente!');
            } else {
                $this->error('❌ Error: El saldo no se actualizó correctamente');
            }

        } catch (\Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            $this->line('📍 Archivo: ' . $e->getFile() . ':' . $e->getLine());
        }

        return 0;
    }
}
