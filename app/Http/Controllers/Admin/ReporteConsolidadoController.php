<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContAsiento;
use App\Models\ContAsientoDetalle;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteConsolidadoController extends Controller
{
    public function index(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio', now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', now()->endOfMonth()->format('Y-m-d'));
        $empresaId = $request->input('empresa_id'); // null means consolidated

        $empresas = Empresa::all();

        // 1. Query for aggregations
        $query = DB::table('cont_asiento_detalles as d')
            ->join('cont_asientos as a', 'd.asiento_id', '=', 'a.id')
            ->join('cont_cuentas as c', 'd.cuenta_id', '=', 'c.id')
            ->whereBetween('a.fecha', [$fechaInicio, $fechaFin]);

        if ($empresaId) {
            $query->where('a.empresa_id', $empresaId);
        }

        $results = $query->select(
            'c.codigo',
            'c.tipo',
            DB::raw('SUM(d.debe) as total_debe'),
            DB::raw('SUM(d.haber) as total_haber')
        )
        ->groupBy('c.codigo', 'c.tipo')
        ->get();

        // 2. Map results to operational categories
        $data = [
            'ingresos' => 0,
            'costos_produccion' => 0,
            'gastos_administrativos' => 0,
            'gastos_personal' => 0,
            'total_gastos' => 0,
            'utilidad' => 0
        ];

        foreach ($results as $row) {
            if (str_starts_with($row->codigo, '70')) {
                $data['ingresos'] += ($row->total_haber - $row->total_debe);
            } elseif (str_starts_with($row->codigo, '60')) {
                $data['costos_produccion'] += ($row->total_debe - $row->total_haber);
            } elseif (str_starts_with($row->codigo, '62')) {
                $data['gastos_personal'] += ($row->total_debe - $row->total_haber);
            } elseif (str_starts_with($row->codigo, '63')) {
                $data['gastos_administrativos'] += ($row->total_debe - $row->total_haber);
            }
        }

        $data['total_gastos'] = $data['costos_produccion'] + $data['gastos_personal'] + $data['gastos_administrativos'];
        $data['utilidad'] = $data['ingresos'] - $data['total_gastos'];

        // 3. Data for Charts (Breakdown by Empresa)
        $chartData = $this->getChartData($fechaInicio, $fechaFin);

        return view('admin.reportes.consolidado', compact('data', 'empresas', 'fechaInicio', 'fechaFin', 'empresaId', 'chartData'));
    }

    private function getChartData($inicio, $fin)
    {
        return DB::table('cont_asiento_detalles as d')
            ->join('cont_asientos as a', 'd.asiento_id', '=', 'a.id')
            ->join('cont_cuentas as c', 'd.cuenta_id', '=', 'c.id')
            ->join('empresas as e', 'a.empresa_id', '=', 'e.id')
            ->whereBetween('a.fecha', [$inicio, $fin])
            ->where('c.codigo', 'LIKE', '70%')
            ->select('e.empresa', DB::raw('SUM(d.haber - d.debe) as ventas'))
            ->groupBy('e.empresa')
            ->get();
    }
}
