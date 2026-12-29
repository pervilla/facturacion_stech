<?php

namespace App\Services\Finanzas;

use App\Models\Comprobante;
use App\Models\FinanzasPago;
use App\Models\MovimientoFinanciero;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fuente única de los indicadores financieros para una pyme:
 * - Ventas: comprobantes de venta vigentes (sin copiarlos).
 * - Compras: comprobantes de compra vigentes.
 * - Gastos / otros ingresos: movimientos manuales (comprobante_id NULL).
 * - Cobros / pagos a crédito: tabla finanzas_pagos.
 */
class FinanzasService
{
    public const MESES_CORTOS = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun',
        7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    private const PALETA = ['#17a2b8', '#ffc107', '#6f42c1', '#dc3545', '#28a745', '#fd7e14', '#20c997', '#6610f2'];

    public function ventasQuery(?int $empresaId = null): Builder
    {
        return Comprobante::query()
            ->ventasFinancieras()
            ->when($empresaId, fn ($q) => $q->where('comprobantes.empresa_id', $empresaId));
    }

    public function comprasQuery(?int $empresaId = null): Builder
    {
        return Comprobante::query()
            ->comprasFinancieras()
            ->when($empresaId, fn ($q) => $q->where('comprobantes.empresa_id', $empresaId));
    }

    public function movimientosManualesQuery(?int $empresaId = null, ?string $tipo = null, bool $incluirAnulados = false): Builder
    {
        return MovimientoFinanciero::query()
            ->whereNull('movimientos_financieros.comprobante_id')
            ->when(! $incluirAnulados, fn ($q) => $q->where('movimientos_financieros.estado_pago', '!=', 'anulado'))
            ->when($empresaId, fn ($q) => $q->where('movimientos_financieros.empresa_id', $empresaId))
            ->when($tipo, fn ($q) => $q->where('movimientos_financieros.tipo', $tipo));
    }

    public function resumenPeriodo(string $inicio, string $fin, ?int $empresaId = null): array
    {
        $ventasQ = $this->aplicarRango($this->ventasQuery($empresaId), 'comprobantes.fecha_de_emision', $inicio, $fin);
        $comprasQ = $this->aplicarRango($this->comprasQuery($empresaId), 'comprobantes.fecha_de_emision', $inicio, $fin);
        $gastosQ = $this->aplicarRango($this->movimientosManualesQuery($empresaId, 'egreso'), 'movimientos_financieros.fecha', $inicio, $fin);
        $otrosQ = $this->aplicarRango($this->movimientosManualesQuery($empresaId, 'ingreso'), 'movimientos_financieros.fecha', $inicio, $fin);

        $cantidadVentas = (clone $ventasQ)->count();
        $cantidadCompras = (clone $comprasQ)->count();
        $cantidadGastos = (clone $gastosQ)->count();

        $ventas = round((float) (clone $ventasQ)->sum('comprobantes.total_a_pagar'), 2);
        $compras = round((float) (clone $comprasQ)->sum('comprobantes.total_a_pagar'), 2);
        $gastos = round((float) (clone $gastosQ)->sum('movimientos_financieros.monto'), 2);
        $otrosIngresos = round((float) (clone $otrosQ)->sum('movimientos_financieros.monto'), 2);

        $ingresos = round($ventas + $otrosIngresos, 2);
        $egresos = round($compras + $gastos, 2);
        $resultado = round($ingresos - $egresos, 2);

        return [
            'ventas' => $ventas,
            'compras' => $compras,
            'gastos' => $gastos,
            'otros_ingresos' => $otrosIngresos,
            'ingresos' => $ingresos,
            'egresos' => $egresos,
            'resultado' => $resultado,
            'margen' => $ingresos > 0 ? round(($resultado / $ingresos) * 100, 1) : 0.0,
            'cantidad_ventas' => $cantidadVentas,
            'cantidad_compras' => $cantidadCompras,
            'cantidad_gastos' => $cantidadGastos,
            'promedio_venta' => $cantidadVentas > 0 ? round($ventas / $cantidadVentas, 2) : 0.0,
        ];
    }

    public function resumenManual(string $inicio, string $fin, ?int $empresaId = null): array
    {
        $gastos = (float) $this->aplicarRango(
            $this->movimientosManualesQuery($empresaId, 'egreso'),
            'movimientos_financieros.fecha',
            $inicio,
            $fin
        )->sum('movimientos_financieros.monto');

        $ingresos = (float) $this->aplicarRango(
            $this->movimientosManualesQuery($empresaId, 'ingreso'),
            'movimientos_financieros.fecha',
            $inicio,
            $fin
        )->sum('movimientos_financieros.monto');

        $pendiente = function (string $tipo) use ($empresaId): float {
            return (float) MovimientoFinanciero::query()
                ->whereNull('comprobante_id')
                ->where('tipo', $tipo)
                ->whereIn('estado_pago', ['pendiente', 'parcial'])
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->sum('monto_pendiente');
        };

        return [
            'gastos' => round($gastos, 2),
            'otros_ingresos' => round($ingresos, 2),
            'pendiente_pagar' => round($pendiente('egreso'), 2),
            'pendiente_cobrar' => round($pendiente('ingreso'), 2),
        ];
    }

    public function serieMensual(int $anio, ?int $empresaId = null): array
    {
        $ventas = $this->ventasQuery($empresaId)
            ->whereYear('comprobantes.fecha_de_emision', $anio)
            ->selectRaw('MONTH(comprobantes.fecha_de_emision) as mes, SUM(comprobantes.total_a_pagar) as total')
            ->groupByRaw('MONTH(comprobantes.fecha_de_emision)')
            ->get()
            ->keyBy(fn ($r) => (int) $r->mes);

        $compras = $this->comprasQuery($empresaId)
            ->whereYear('comprobantes.fecha_de_emision', $anio)
            ->selectRaw('MONTH(comprobantes.fecha_de_emision) as mes, SUM(comprobantes.total_a_pagar) as total')
            ->groupByRaw('MONTH(comprobantes.fecha_de_emision)')
            ->get()
            ->keyBy(fn ($r) => (int) $r->mes);

        $manual = $this->movimientosManualesQuery($empresaId)
            ->whereYear('movimientos_financieros.fecha', $anio)
            ->selectRaw("MONTH(movimientos_financieros.fecha) as mes, SUM(CASE WHEN movimientos_financieros.tipo = 'egreso' THEN movimientos_financieros.monto ELSE 0 END) as gastos, SUM(CASE WHEN movimientos_financieros.tipo = 'ingreso' THEN movimientos_financieros.monto ELSE 0 END) as otros")
            ->groupByRaw('MONTH(movimientos_financieros.fecha)')
            ->get()
            ->keyBy(fn ($r) => (int) $r->mes);

        $meses = [];

        for ($m = 1; $m <= 12; $m++) {
            $v = round((float) ($ventas->get($m)->total ?? 0), 2);
            $c = round((float) ($compras->get($m)->total ?? 0), 2);
            $g = round((float) ($manual->get($m)->gastos ?? 0), 2);
            $o = round((float) ($manual->get($m)->otros ?? 0), 2);
            $ingresos = round($v + $o, 2);
            $egresos = round($c + $g, 2);

            $meses[] = [
                'mes' => $m,
                'label' => self::MESES_CORTOS[$m],
                'ventas' => $v,
                'compras' => $c,
                'gastos' => $g,
                'otros_ingresos' => $o,
                'ingresos' => $ingresos,
                'egresos' => $egresos,
                'resultado' => round($ingresos - $egresos, 2),
            ];
        }

        return $meses;
    }

    public function serieUltimosMeses(int $meses = 6, ?int $empresaId = null): array
    {
        $resultado = [];
        $cursor = now()->startOfMonth()->subMonths($meses - 1);

        for ($i = 0; $i < $meses; $i++) {
            $mes = $cursor->copy()->addMonths($i);
            $datos = $this->resumenPeriodo(
                $mes->copy()->startOfMonth()->toDateString(),
                $mes->copy()->endOfMonth()->toDateString(),
                $empresaId
            );

            $resultado[] = [
                'label' => self::MESES_CORTOS[$mes->month].' '.$mes->format('y'),
                'ventas' => $datos['ventas'],
                'ingresos' => $datos['ingresos'],
                'egresos' => $datos['egresos'],
                'resultado' => $datos['resultado'],
            ];
        }

        return $resultado;
    }

    public function gastosPorCategoria(string $inicio, string $fin, ?int $empresaId = null): array
    {
        $resultado = [];

        $compras = (float) $this->aplicarRango(
            $this->comprasQuery($empresaId),
            'comprobantes.fecha_de_emision',
            $inicio,
            $fin
        )->sum('comprobantes.total_a_pagar');

        if ($compras > 0) {
            $resultado[] = [
                'nombre' => 'Compras (insumos / mercadería)',
                'color' => '#ffc107',
                'total' => round($compras, 2),
            ];
        }

        $manuales = $this->aplicarRango(
            $this->movimientosManualesQuery($empresaId, 'egreso'),
            'movimientos_financieros.fecha',
            $inicio,
            $fin
        )
            ->join('categorias_financieras as cf', 'movimientos_financieros.categoria_id', '=', 'cf.id')
            ->selectRaw('cf.nombre as nombre, cf.color as color, SUM(movimientos_financieros.monto) as total')
            ->groupBy('cf.id', 'cf.nombre', 'cf.color')
            ->orderByDesc('total')
            ->get();

        foreach ($manuales as $i => $row) {
            $resultado[] = [
                'nombre' => $row->nombre,
                'color' => $row->color ?: self::PALETA[$i % count(self::PALETA)],
                'total' => round((float) $row->total, 2),
            ];
        }

        return $resultado;
    }

    /**
     * Comprobantes de venta/compra al crédito que aún tienen saldo.
     */
    public function creditosPendientes(string $tipo, ?int $empresaId = null): Collection
    {
        $base = $tipo === 'ingreso' ? $this->ventasQuery($empresaId) : $this->comprasQuery($empresaId);

        return (clone $base)
            ->whereRaw("UPPER(TRIM(COALESCE(comprobantes.condicion_venta, ''))) = 'CREDITO'")
            ->with([
                'entidadComercial',
                'empresa',
                'pagos' => fn ($q) => $q->where('tipo', $tipo),
            ])
            ->orderBy('comprobantes.fecha_de_emision')
            ->orderBy('comprobantes.id')
            ->get()
            ->map(function (Comprobante $c) use ($tipo) {
                $pagado = round((float) $c->pagos->sum('monto'), 2);
                $total = round((float) $c->total_a_pagar, 2);
                $saldo = max(0, round($total - $pagado, 2));
                $vencimiento = $c->fecha_de_vencimiento ? $c->fecha_de_vencimiento->toDateString() : null;

                return (object) [
                    'comprobante_id' => $c->id,
                    'tipo' => $tipo,
                    'empresa_id' => $c->empresa_id,
                    'empresa' => $c->empresa->empresa ?? '-',
                    'fecha' => $c->fecha_de_emision ? $c->fecha_de_emision->format('Y-m-d') : null,
                    'documento' => $c->documentoFormateado(),
                    'entidad' => $c->entidadComercial->razon_social ?? '-',
                    'total' => $total,
                    'pagado' => $pagado,
                    'saldo' => $saldo,
                    'vencimiento' => $vencimiento,
                    'estado' => $this->estadoCobro($saldo, $pagado, $vencimiento),
                ];
            })
            ->filter(fn ($item) => $item->saldo > 0.009)
            ->values();
    }

    public function resumenCuentas(string $tipo, ?int $empresaId = null): array
    {
        $hoy = now()->toDateString();
        $enSieteDias = now()->addDays(7)->toDateString();

        $manualBase = MovimientoFinanciero::query()
            ->whereNull('comprobante_id')
            ->where('tipo', $tipo)
            ->whereIn('estado_pago', ['pendiente', 'parcial'])
            ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId));

        $manualPendiente = (float) (clone $manualBase)->sum('monto_pendiente');
        $manualVencido = (float) (clone $manualBase)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', $hoy)
            ->sum('monto_pendiente');
        $manualProximo = (float) (clone $manualBase)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '>=', $hoy)
            ->whereDate('fecha_vencimiento', '<=', $enSieteDias)
            ->sum('monto_pendiente');

        $creditos = $this->creditosPendientes($tipo, $empresaId);
        $creditoPendiente = (float) $creditos->sum('saldo');
        $creditoVencido = (float) $creditos->filter(fn ($c) => $c->vencimiento && $c->vencimiento < $hoy)->sum('saldo');
        $creditoProximo = (float) $creditos->filter(fn ($c) => $c->vencimiento && $c->vencimiento >= $hoy && $c->vencimiento <= $enSieteDias)->sum('saldo');

        $inicioMes = now()->startOfMonth()->toDateString();
        $finMes = now()->endOfMonth()->toDateString();

        $pagosMes = (float) FinanzasPago::query()
            ->where('tipo', $tipo)
            ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
            ->whereBetween('fecha', [$inicioMes, $finMes])
            ->sum('monto');

        $manualMes = (float) MovimientoFinanciero::query()
            ->whereNull('comprobante_id')
            ->where('tipo', $tipo)
            ->where('estado_pago', 'pagado')
            ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
            ->whereRaw('COALESCE(fecha_pago, fecha) BETWEEN ? AND ?', [$inicioMes, $finMes])
            ->selectRaw('SUM(CASE WHEN monto_pagado > 0 THEN monto_pagado ELSE monto END) as total')
            ->value('total');

        return [
            'total_pendiente' => round($manualPendiente + $creditoPendiente, 2),
            'total_vencido' => round($manualVencido + $creditoVencido, 2),
            'total_proximo' => round($manualProximo + $creditoProximo, 2),
            'total_pagado_mes' => round($pagosMes + (float) $manualMes, 2),
        ];
    }

    public function ultimosMovimientos(?int $empresaId = null, int $limite = 8): array
    {
        $ventas = $this->ventasQuery($empresaId)
            ->with('entidadComercial')
            ->orderByDesc('comprobantes.fecha_de_emision')
            ->orderByDesc('comprobantes.id')
            ->limit($limite)
            ->get()
            ->map(function (Comprobante $c) {
                $fecha = $c->fecha_de_emision ? $c->fecha_de_emision->format('Y-m-d') : null;

                return [
                    'fecha' => $fecha,
                    'orden' => $fecha ? strtotime($fecha) : 0,
                    'tipo' => 'Venta',
                    'color' => 'success',
                    'descripcion' => 'Venta '.$c->documentoFormateado(),
                    'entidad' => $c->entidadComercial->razon_social ?? '-',
                    'monto' => round((float) $c->total_a_pagar, 2),
                    'signo' => '+',
                ];
            });

        $compras = $this->comprasQuery($empresaId)
            ->with('entidadComercial')
            ->orderByDesc('comprobantes.fecha_de_emision')
            ->orderByDesc('comprobantes.id')
            ->limit($limite)
            ->get()
            ->map(function (Comprobante $c) {
                $fecha = $c->fecha_de_emision ? $c->fecha_de_emision->format('Y-m-d') : null;

                return [
                    'fecha' => $fecha,
                    'orden' => $fecha ? strtotime($fecha) : 0,
                    'tipo' => 'Compra',
                    'color' => 'warning',
                    'descripcion' => 'Compra '.$c->documentoFormateado(),
                    'entidad' => $c->entidadComercial->razon_social ?? '-',
                    'monto' => round((float) $c->total_a_pagar, 2),
                    'signo' => '-',
                ];
            });

        $manuales = $this->movimientosManualesQuery($empresaId)
            ->with(['cliente', 'proveedor'])
            ->orderByDesc('movimientos_financieros.fecha')
            ->orderByDesc('movimientos_financieros.id')
            ->limit($limite)
            ->get()
            ->map(function (MovimientoFinanciero $m) {
                $fecha = $m->fecha ? $m->fecha->format('Y-m-d') : null;
                $esIngreso = $m->tipo === 'ingreso';
                $entidad = $m->cliente->razon_social ?? $m->proveedor->razon_social ?? '-';

                return [
                    'fecha' => $fecha,
                    'orden' => $fecha ? strtotime($fecha) : 0,
                    'tipo' => $esIngreso ? 'Ingreso' : 'Gasto',
                    'color' => $esIngreso ? 'info' : 'danger',
                    'descripcion' => $m->concepto,
                    'entidad' => $entidad,
                    'monto' => round((float) $m->monto, 2),
                    'signo' => $esIngreso ? '+' : '-',
                ];
            });

        return $ventas->concat($compras)->concat($manuales)
            ->sortByDesc(fn ($item) => $item['orden'])
            ->take($limite)
            ->map(function ($item) {
                unset($item['orden']);

                return $item;
            })
            ->values()
            ->all();
    }

    public function aniosDisponibles(): array
    {
        $comprobantes = Comprobante::query()
            ->whereIn('tipo_documento_id', [1, 3, 100, 103, 104])
            ->selectRaw('MIN(YEAR(fecha_de_emision)) as min_y, MAX(YEAR(fecha_de_emision)) as max_y')
            ->first();

        $manual = MovimientoFinanciero::query()
            ->whereNull('comprobante_id')
            ->selectRaw('MIN(YEAR(fecha)) as min_y, MAX(YEAR(fecha)) as max_y')
            ->first();

        $anios = [
            (int) now()->year,
            (int) ($comprobantes->min_y ?? now()->year),
            (int) ($comprobantes->max_y ?? now()->year),
            (int) ($manual->min_y ?? now()->year),
            (int) ($manual->max_y ?? now()->year),
        ];

        $min = max(2000, min($anios));
        $max = max($anios);

        return range($max, $min);
    }

    private function aplicarRango(Builder $query, string $columna, string $inicio, string $fin): Builder
    {
        return $query
            ->whereDate($columna, '>=', $inicio)
            ->whereDate($columna, '<=', $fin);
    }

    private function estadoCobro(float $saldo, float $pagado, ?string $vencimiento): string
    {
        if ($saldo <= 0.009) {
            return 'Pagado';
        }
        if ($vencimiento && $vencimiento < now()->toDateString()) {
            return 'Vencido';
        }

        return $pagado > 0 ? 'Parcial' : 'Pendiente';
    }
}
