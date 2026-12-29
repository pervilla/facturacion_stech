<?php

namespace App\Console\Commands;

use App\Models\Comprobante;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LimpiarEvidenciasCompras extends Command
{
    /**
     * @var string
     */
    protected $signature = 'compras:limpiar-evidencias
                            {--dias=365 : Antigüedad mínima (en días) de compras anuladas/eliminadas}
                            {--ejecutar : Ejecuta la limpieza real (sin esta opción solo simula)}';

    /**
     * @var string
     */
    protected $description = 'Limpieza controlada y opcional de evidencias/soportes de compras anuladas o eliminadas antiguas, conservando el registro de la compra para auditoría';

    public function handle(): int
    {
        $dias = max(0, (int) $this->option('dias'));
        $ejecutar = (bool) $this->option('ejecutar');
        $limite = now()->subDays($dias);

        $candidatos = Comprobante::query()
            ->where(function ($q) {
                $q->where('anulado', 1)->orWhere('eliminado', 1);
            })
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNotNull('soporte_compra')->where('soporte_compra', '<>', '');
                })->orWhere(function ($q2) {
                    $q2->whereNotNull('evidencia_compra')->where('evidencia_compra', '<>', '');
                });
            })
            ->where(function ($q) use ($limite) {
                $q->where('fecha_de_emision', '<', $limite)
                    ->orWhere(function ($q2) use ($limite) {
                        $q2->whereNull('fecha_de_emision')->where('fecha_insert', '<', $limite);
                    });
            })
            ->orderBy('id')
            ->get();

        if ($candidatos->isEmpty()) {
            $this->info("No hay evidencias de compras anuladas/eliminadas con más de {$dias} día(s) de antigüedad.");

            return self::SUCCESS;
        }

        $rows = [];
        foreach ($candidatos as $c) {
            $archivos = [];
            foreach (['soporte_compra', 'evidencia_compra'] as $campo) {
                $path = $c->{$campo};
                if (! $path) {
                    continue;
                }
                $existe = $this->rutaSegura($path) && (Storage::disk('local')->exists($path) || Storage::disk('public')->exists($path));
                $archivos[] = $path.($existe ? '' : ' (no existe en disco)');
            }

            $rows[] = [
                $c->id,
                $c->origen_compra ?: '-',
                trim(($c->serie ?? '').'-'.($c->numero ?? '')),
                $c->fecha_de_emision ? $c->fecha_de_emision->format('Y-m-d') : '-',
                $c->anulado ? 'Sí' : 'No',
                $c->eliminado ? 'Sí' : 'No',
                implode(', ', $archivos),
            ];
        }

        $this->table(['ID', 'Origen', 'Comprobante', 'Fecha', 'Anulado', 'Eliminado', 'Archivos'], $rows);

        if (! $ejecutar) {
            $this->warn('[SIMULACIÓN] Se limpiarían las evidencias de '.count($rows).' compra(s). Ejecute con --ejecutar para aplicar los cambios.');
            $this->line('Los registros de las compras NO se eliminan; solo se borran los archivos y sus referencias.');

            return self::SUCCESS;
        }

        $archivosBorrados = 0;
        $ids = [];

        foreach ($candidatos as $c) {
            foreach (['soporte_compra', 'evidencia_compra'] as $campo) {
                $path = $c->{$campo};
                if ($path && $this->rutaSegura($path)) {
                    foreach (['local', 'public'] as $disk) {
                        if (Storage::disk($disk)->exists($path)) {
                            Storage::disk($disk)->delete($path);
                            $archivosBorrados++;
                        }
                    }
                }
            }

            Comprobante::where('id', $c->id)->update([
                'soporte_compra' => null,
                'evidencia_compra' => null,
            ]);
            $ids[] = $c->id;
        }

        Log::info('Limpieza de evidencias de compras ejecutada', [
            'comprobantes' => $ids,
            'archivos_borrados' => $archivosBorrados,
            'dias' => $dias,
        ]);

        $this->info("Limpieza completada: {$archivosBorrados} archivo(s) eliminado(s) de ".count($ids)." compra(s). Los registros contables se conservan.");

        return self::SUCCESS;
    }

    /**
     * Solo permitir rutas dentro de compras/ (evita traversal accidental).
     */
    private function rutaSegura(?string $path): bool
    {
        return ! empty($path)
            && str_starts_with($path, 'compras/')
            && ! str_contains($path, '..');
    }
}
