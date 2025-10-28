<?php

namespace App\Console\Commands;

use App\Models\InventarioDetalle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestBusquedaInventario extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventario:test-busqueda {inventario_id} {termino}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Probar la búsqueda de productos en inventario';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $inventarioId = $this->argument('inventario_id');
        $termino = $this->argument('termino');

        $this->info("🔍 Probando búsqueda en inventario $inventarioId con término: '$termino'");

        try {
            // Simular la misma lógica del controlador
            $query = InventarioDetalle::where('inventario_id', $inventarioId);

            $search = trim($termino);
            $palabras = explode(' ', $search);
            
            $query->where(function ($q) use ($search, $palabras) {
                // Búsqueda exacta por código o nombre
                $q->where('producto_codigo', 'like', "%{$search}%")
                  ->orWhere('producto_nombre', 'like', "%{$search}%");
                
                // Búsqueda por palabras individuales si hay múltiples términos
                if (count($palabras) > 1) {
                    foreach ($palabras as $palabra) {
                        if (strlen($palabra) >= 2) { // Solo palabras de 2+ caracteres
                            $q->orWhere('producto_codigo', 'like', "%{$palabra}%")
                              ->orWhere('producto_nombre', 'like', "%{$palabra}%");
                        }
                    }
                }
            });
            
            // Ordenar: primero pendientes, luego contados, luego por relevancia
            $query->orderByRaw("CASE WHEN estado = 'pendiente' THEN 0 ELSE 1 END")
                  ->orderByRaw("CASE 
                      WHEN producto_codigo LIKE '{$search}%' THEN 0
                      WHEN producto_nombre LIKE '{$search}%' THEN 1
                      WHEN producto_codigo LIKE '%{$search}%' THEN 2
                      ELSE 3
                  END")
                  ->orderBy('producto_codigo');

            $resultados = $query->get();

            $this->line("📊 Resultados encontrados: " . $resultados->count());

            if ($resultados->count() > 0) {
                $this->line("\n📋 Productos encontrados:");

                foreach ($resultados->take(20) as $index => $detalle) {
                    $estado = $detalle->estado === 'pendiente' ? '⏳ Pendiente' : '✅ Contado';
                    $diferencia = '';
                    
                    if ($detalle->estado === 'contado') {
                        if ($detalle->diferencia > 0) {
                            $diferencia = " (+{$detalle->diferencia})";
                        } elseif ($detalle->diferencia < 0) {
                            $diferencia = " ({$detalle->diferencia})";
                        } else {
                            $diferencia = " (Exacto)";
                        }
                    }
                    
                    $posicion = $index + 1;
                    $this->line("  $posicion. {$detalle->producto_codigo}: {$detalle->producto_nombre}");
                    $this->line("     Estado: $estado$diferencia");
                    $this->line("     Stock Sistema: {$detalle->stock_sistema}" .
                               ($detalle->estado === 'contado' ? " | Stock Físico: {$detalle->stock_fisico}" : ""));
                    $this->line("");
                }

                if ($resultados->count() > 20) {
                    $this->line("... y " . ($resultados->count() - 20) . " más");
                }
            } else {
                $this->warn("❌ No se encontraron productos que coincidan con '$termino'");
                
                // Sugerir productos similares
                $this->line("\n💡 Productos disponibles en el inventario:");
                $productos = InventarioDetalle::where('inventario_id', $inventarioId)
                    ->select('producto_codigo', 'producto_nombre', 'estado')
                    ->take(5)
                    ->get();
                
                foreach ($productos as $producto) {
                    $this->line("  - {$producto->producto_codigo}: {$producto->producto_nombre}");
                }
            }

            // Estadísticas del inventario
            $stats = DB::table('inventario_detalles')
                ->where('inventario_id', $inventarioId)
                ->selectRaw('
                    COUNT(*) as total,
                    SUM(CASE WHEN estado = "pendiente" THEN 1 ELSE 0 END) as pendientes,
                    SUM(CASE WHEN estado = "contado" THEN 1 ELSE 0 END) as contados
                ')
                ->first();

            $this->line("\n📈 Estadísticas del inventario:");
            $this->line("  Total productos: {$stats->total}");
            $this->line("  Pendientes: {$stats->pendientes}");
            $this->line("  Contados: {$stats->contados}");

        } catch (\Exception $e) {
            $this->error("❌ Error: " . $e->getMessage());
            $this->line("📍 Archivo: " . $e->getFile() . ":" . $e->getLine());
            return 1;
        }

        return 0;
    }
}
