<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixCostosAlterados extends Command
{
    // Firma corregida para que coincida con 'fix:costos' y acepte --dry-run
    protected $signature = 'fix:costos {--dry-run : Ejecuta una simulación sin guardar cambios en la BD}';
    
    protected $description = 'Recupera los costos reales históricos de los items donde el costo fue sobrescrito por el precio_base';

    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        
        if ($isDryRun) {
            $this->warn('⚠️ MODO SIMULACIÓN (DRY-RUN): No se realizarán cambios reales en la base de datos.');
        } else {
            $this->warn('⚠️ Ejecutando corrección REAL en la base de datos...');
        }

        // Paso 1: Encontrar combinaciones de producto y unidad que tienen datos corruptos
        $corruptos = DB::select("
            SELECT DISTINCT producto_id, unidad_id
            FROM items
            WHERE ROUND(costo, 2) = ROUND(precio_base, 2) 
              AND costo > 0
        ");

        $this->info("Se encontraron " . count($corruptos) . " combinaciones de producto/unidad con costos sospechosos.");

        $totalActualizados = 0;
        
        if (count($corruptos) > 0) {
            $bar = $this->output->createProgressBar(count($corruptos));
            $bar->start();

            foreach ($corruptos as $item) {
                $productoId = $item->producto_id;
                $unidadId = $item->unidad_id;

                // Paso 2: Buscar el ÚLTIMO costo histórico VÁLIDO para este producto y unidad
                $costoCorrecto = DB::select("
                    SELECT i1.costo
                    FROM items i1
                    INNER JOIN (
                        SELECT MAX(id) as max_id
                        FROM items
                        WHERE producto_id = ? 
                          AND unidad_id = ?
                          AND ROUND(costo, 2) != ROUND(precio_base, 2)
                          AND costo > 0
                    ) i2 ON i1.id = i2.max_id
                ", [$productoId, $unidadId]);

                if (!empty($costoCorrecto)) {
                    $nuevoCosto = $costoCorrecto[0]->costo;

                    if ($isDryRun) {
                        $this->info("\n[DRY-RUN] Producto: {$productoId}, Unidad: {$unidadId} => Costo corregido a {$nuevoCosto}");
                    } else {
                        $affected = DB::update("
                            UPDATE items 
                            SET costo = ?
                            WHERE producto_id = ? 
                              AND unidad_id = ? 
                              AND ROUND(costo, 2) = ROUND(precio_base, 2)
                        ", [$nuevoCosto, $productoId, $unidadId]);
                        
                        $totalActualizados += $affected;
                    }
                } else {
                    $this->warn("\n⚠️ Producto: {$productoId}, Unidad: {$unidadId} => No se encontró un costo histórico válido para rescatar.");
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);
        }

        if ($isDryRun) {
            $this->info('✅ Simulación completada. Revisa los resultados arriba. Si son correctos, ejecuta el comando sin --dry-run.');
        } else {
            $this->info("✅ Proceso finalizado. Se actualizaron {$totalActualizados} registros en la tabla items.");
        }

        return Command::SUCCESS;
    }
}