<?php

namespace App\Console\Commands;

use App\Models\InventarioDetalle;
use Illuminate\Console\Command;

class ContarProductoTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventario:contar-producto {inventario_id} {codigo} {stock_fisico}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Marcar un producto como contado para pruebas';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $inventarioId = $this->argument('inventario_id');
        $codigo = $this->argument('codigo');
        $stockFisico = $this->argument('stock_fisico');

        $this->info("📦 Marcando producto '$codigo' como contado...");

        try {
            $detalle = InventarioDetalle::where('inventario_id', $inventarioId)
                ->where('producto_codigo', $codigo)
                ->first();

            if (!$detalle) {
                $this->error("❌ Producto '$codigo' no encontrado en inventario $inventarioId");
                return 1;
            }

            $stockSistema = $detalle->stock_sistema;
            $diferencia = $stockFisico - $stockSistema;

            $detalle->stock_fisico = $stockFisico;
            $detalle->diferencia = $diferencia;
            $detalle->estado = 'contado';
            $detalle->save();

            $this->info("✅ Producto contado exitosamente:");
            $this->line("   Código: $codigo");
            $this->line("   Nombre: {$detalle->producto_nombre}");
            $this->line("   Stock Sistema: $stockSistema");
            $this->line("   Stock Físico: $stockFisico");
            $this->line("   Diferencia: $diferencia");

        } catch (\Exception $e) {
            $this->error("❌ Error: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
