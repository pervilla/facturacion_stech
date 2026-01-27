<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategoriaFinanciera;
use App\Models\EntidadComercial;
use App\Models\MovimientoFinanciero;
use App\Models\SubcategoriaFinanciera;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class FinanzasController extends Controller
{
    protected $accounting;

    public function __construct(\App\Services\AccountingService $accounting)
    {
        $this->accounting = $accounting;
    }

    /**
     * Dashboard principal de finanzas
     */
    public function index(Request $request)
    {
        // 1. Filtros y Fechas
        $fechaInicio = $request->input('fecha_inicio', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $empresaId = $request->input('empresa_id');
        $hoy = Carbon::today();

        // 2. Resumen de Caja (Operativo)
        $qIngresos = MovimientoFinanciero::ingresos();
        $qEgresos = MovimientoFinanciero::egresos();

        if ($empresaId) {
            $qIngresos->where('empresa_id', $empresaId);
            $qEgresos->where('empresa_id', $empresaId);
        }

        $ingresosHoy = (clone $qIngresos)->whereDate('fecha', $hoy)->sum('monto');
        $egresosHoy = (clone $qEgresos)->whereDate('fecha', $hoy)->sum('monto');
        $balanceHoy = $ingresosHoy - $egresosHoy;

        $ingresosMes = (clone $qIngresos)->whereBetween('fecha', [$fechaInicio, $fechaFin])->sum('monto');
        $egresosMes = (clone $qEgresos)->whereBetween('fecha', [$fechaInicio, $fechaFin])->sum('monto');
        $balanceMes = $ingresosMes - $egresosMes;

        // 3. Lógica P&L Estratégica (Desde Asientos Contables)
        $qAsientos = DB::table('cont_asiento_detalles as d')
            ->join('cont_asientos as a', 'd.asiento_id', '=', 'a.id')
            ->join('cont_cuentas as c', 'd.cuenta_id', '=', 'c.id')
            ->whereBetween('a.fecha', [$fechaInicio, $fechaFin]);

        if ($empresaId) {
            $qAsientos->where('a.empresa_id', $empresaId);
        }

        $resultsPL = $qAsientos->select(
            'c.codigo',
            DB::raw('SUM(d.debe) as total_debe'),
            DB::raw('SUM(d.haber) as total_haber')
        )
            ->groupBy('c.codigo')
            ->get();

        $plData = ['ingresos' => 0, 'costos_produccion' => 0, 'gastos_personal' => 0, 'gastos_administrativos' => 0, 'utilidad' => 0];
        foreach ($resultsPL as $row) {
            if (str_starts_with($row->codigo, '70')) {
                $plData['ingresos'] += ($row->total_haber - $row->total_debe);
            } elseif (str_starts_with($row->codigo, '60')) {
                $plData['costos_produccion'] += ($row->total_debe - $row->total_haber);
            } elseif (str_starts_with($row->codigo, '62')) {
                $plData['gastos_personal'] += ($row->total_debe - $row->total_haber);
            } elseif (str_starts_with($row->codigo, '63')) {
                $plData['gastos_administrativos'] += ($row->total_debe - $row->total_haber);
            }
        }
        $plData['utilidad'] = $plData['ingresos'] - ($plData['costos_produccion'] + $plData['gastos_personal'] + $plData['gastos_administrativos']);

        // 4. Otros Datos (Cuentas, Flujo, Categorías)
        $cuentasPorPagar = (clone $qEgresos)->pendientes()
            ->where('fecha_vencimiento', '<=', Carbon::now()->addDays(7))
            ->orderBy('fecha_vencimiento')->limit(5)->get();

        $cuentasPorCobrar = (clone $qIngresos)->pendientes()
            ->orderBy('fecha_vencimiento')->limit(5)->get();

        $flujoUltimos30Dias = $this->obtenerFlujoCaja(30);

        $gastosPorCategoria = MovimientoFinanciero::where('movimientos_financieros.tipo', 'egreso')
            ->whereBetween('movimientos_financieros.fecha', [$fechaInicio, $fechaFin])
            ->when($empresaId, function ($q) use ($empresaId) {
                $q->where('movimientos_financieros.empresa_id', $empresaId);
            })
            ->join('categorias_financieras', 'movimientos_financieros.categoria_id', '=', 'categorias_financieras.id')
            ->select('categorias_financieras.nombre', 'categorias_financieras.color', DB::raw('SUM(movimientos_financieros.monto) as total'))
            ->groupBy('categorias_financieras.id', 'categorias_financieras.nombre', 'categorias_financieras.color')
            ->orderBy('total', 'desc')->get();

        $empresas = \App\Models\Empresa::all();
        $chartPLVentas = $this->getChartPLVentas($fechaInicio, $fechaFin);

        return view('admin.finanzas.index', compact(
            'ingresosHoy', 'egresosHoy', 'balanceHoy',
            'ingresosMes', 'egresosMes', 'balanceMes',
            'cuentasPorPagar', 'cuentasPorCobrar',
            'flujoUltimos30Dias', 'gastosPorCategoria',
            'plData', 'empresas', 'fechaInicio', 'fechaFin', 'empresaId', 'chartPLVentas'
        ));
    }

    private function getChartPLVentas($inicio, $fin)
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

    /**
     * Lista de movimientos financieros
     */
    public function movimientos(Request $request)
    {
        if ($request->ajax()) {
            $query = MovimientoFinanciero::with(['categoria', 'subcategoria', 'cliente', 'proveedor'])
                ->select('movimientos_financieros.*');

            // Filtros
            if ($request->filled('tipo')) {
                $query->where('tipo', $request->tipo);
            }

            if ($request->filled('categoria_id')) {
                $query->where('categoria_id', $request->categoria_id);
            }

            if ($request->filled('estado_pago')) {
                $query->where('estado_pago', $request->estado_pago);
            }

            if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
                $query->whereBetween('fecha', [$request->fecha_inicio, $request->fecha_fin]);
            }

            return DataTables::of($query)
                ->addColumn('categoria_nombre', function ($movimiento) {
                    return $movimiento->categoria->nombre ?? 'N/A';
                })
                ->addColumn('subcategoria_nombre', function ($movimiento) {
                    return $movimiento->subcategoria->nombre ?? '-';
                })
                ->addColumn('entidad', function ($movimiento) {
                    $entidad = $movimiento->entidad;
                    if ($entidad) {
                        $tipo = $movimiento->entidad_tipo;

                        return $entidad->razon_social.($tipo ? " ({$tipo})" : '');
                    }

                    return '-';
                })
                ->addColumn('monto_formateado', function ($movimiento) {
                    $clase = $movimiento->tipo === 'ingreso' ? 'text-success' : 'text-danger';
                    $signo = $movimiento->tipo === 'ingreso' ? '+' : '-';

                    return "<span class='$clase'>$signo S/ ".number_format($movimiento->monto, 2).'</span>';
                })
                ->addColumn('estado_badge', function ($movimiento) {
                    $badges = [
                        'pendiente' => 'warning',
                        'pagado' => 'success',
                        'parcial' => 'info',
                        'vencido' => 'danger',
                    ];
                    $clase = $badges[$movimiento->estado_pago] ?? 'secondary';

                    return "<span class='badge badge-$clase'>".ucfirst($movimiento->estado_pago).'</span>';
                })
                ->addColumn('acciones', function ($movimiento) {
                    $botones = '';

                    if ($movimiento->estado_pago === 'pendiente' || $movimiento->estado_pago === 'parcial') {
                        $botones .= "<button class='btn btn-sm btn-success mr-1' onclick='marcarPagado({$movimiento->id})' title='Marcar como pagado'>
                            <i class='fas fa-check'></i>
                        </button>";
                    }

                    $botones .= "<button class='btn btn-sm btn-info mr-1' onclick='verDetalle({$movimiento->id})' title='Ver detalle'>
                        <i class='fas fa-eye'></i>
                    </button>";

                    $botones .= "<button class='btn btn-sm btn-warning mr-1' onclick='editarMovimiento({$movimiento->id})' title='Editar'>
                        <i class='fas fa-edit'></i>
                    </button>";

                    return $botones;
                })
                ->rawColumns(['monto_formateado', 'estado_badge', 'acciones'])
                ->make(true);
        }

        $categorias = CategoriaFinanciera::activas()->orderBy('tipo')->orderBy('orden')->get();

        return view('admin.finanzas.movimientos', compact('categorias'));
    }

    /**
     * Crear nuevo movimiento financiero
     */
    public function store(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
            'tipo' => 'required|in:ingreso,egreso',
            'empresa_id' => 'required|exists:empresas,id',
            'categoria_id' => 'required|exists:categorias_financieras,id',
            'concepto' => 'required|string|max:255',
            'monto' => 'required|numeric|min:0.01',
            'estado_pago' => 'required|in:pendiente,pagado',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha',
            'metodo_pago' => 'nullable|in:efectivo,transferencia,tarjeta,yape,plin,cheque,deposito',
            'entidad_id' => 'nullable|exists:entidades_comerciales,id',
            'observaciones' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            // 1. Crear Movimiento
            $movimientoData = [
                'empresa_id' => $request->empresa_id,
                'fecha' => $request->fecha,
                'tipo' => $request->tipo,
                'categoria_id' => $request->categoria_id,
                'subcategoria_id' => $request->subcategoria_id,
                'concepto' => $request->concepto,
                'monto' => $request->monto,
                'estado_pago' => $request->estado_pago,
                'fecha_vencimiento' => $request->fecha_vencimiento,
                'fecha_pago' => $request->estado_pago === 'pagado' ? $request->fecha : null,
                'metodo_pago' => $request->metodo_pago,
                'numero_documento' => $request->numero_documento,
                'observaciones' => $request->observaciones,
                'usuario_id' => Auth::id(),
            ];

            // Asignar ID de cliente o proveedor según tipo
            if ($request->entidad_id) {
                if ($request->tipo === 'ingreso') {
                    $movimientoData['cliente_id'] = $request->entidad_id;
                } else {
                    $movimientoData['proveedor_id'] = $request->entidad_id;
                }
            }

            $movimiento = MovimientoFinanciero::create($movimientoData);

            // 2. Generar Asiento Contable Profesional
            $categoria = CategoriaFinanciera::find($request->categoria_id);
            if ($categoria && $categoria->cont_cuenta_id) {

                $cuentaDebe = ($request->tipo == 'egreso') ? $categoria->cont_cuenta_id : 15; // 15=70 (Ventas) if ingreso and not mapped? No.
                $cuentaHaber = ($request->tipo == 'egreso') ? 10 : $categoria->cont_cuenta_id; // 10=Caja if egreso

                // Logic based on nature
                if ($request->tipo == 'egreso') {
                    $detallesAsiento = [
                        ['cuenta_id_directo' => $categoria->cont_cuenta_id, 'debe' => $request->monto, 'haber' => 0, 'nota' => $request->concepto],
                        ['cuenta_codigo' => '10', 'debe' => 0, 'haber' => $request->monto, 'nota' => 'Salida de Caja'],
                    ];
                } else {
                    $detallesAsiento = [
                        ['cuenta_codigo' => '10', 'debe' => $request->monto, 'haber' => 0, 'nota' => 'Ingreso a Caja'],
                        ['cuenta_id_directo' => $categoria->cont_cuenta_id, 'debe' => 0, 'haber' => $request->monto, 'nota' => $request->concepto],
                    ];
                }

                $this->accounting->createAsiento(
                    $request->empresa_id,
                    $request->fecha,
                    "Mov ({$request->tipo}): ".$request->concepto,
                    $detallesAsiento,
                    'Finanzas',
                    $movimiento->id,
                    null,
                    Auth::id()
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento registrado exitosamente con asiento contable',
                'movimiento_id' => $movimiento->id,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al registrar movimiento: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Marcar movimiento como pagado
     */
    public function marcarPagado(Request $request, $id)
    {
        $request->validate([
            'fecha_pago' => 'nullable|date',
            'metodo_pago' => 'required|in:efectivo,transferencia,tarjeta,yape,plin,cheque,deposito',
            'monto_pago' => 'nullable|numeric|min:0.01',
        ]);

        try {
            $movimiento = MovimientoFinanciero::findOrFail($id);

            if ($request->monto_pago && $request->monto_pago < $movimiento->monto_pendiente) {
                // Pago parcial
                $movimiento->registrarPagoParcial(
                    $request->monto_pago,
                    $request->fecha_pago ?? now(),
                    $request->metodo_pago
                );
            } else {
                // Pago completo
                $movimiento->marcarComoPagado(
                    $request->fecha_pago ?? now(),
                    $request->metodo_pago
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Pago registrado exitosamente',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar pago: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener subcategorías por categoría
     */
    public function getSubcategorias($categoriaId)
    {
        $subcategorias = SubcategoriaFinanciera::where('categoria_id', $categoriaId)
            ->where('activo', true)
            ->orderBy('orden')
            ->get();

        return response()->json($subcategorias);
    }

    /**
     * Obtener entidades comerciales para select
     */
    public function getEntidades(Request $request)
    {
        $tipo = $request->get('tipo'); // 'cliente', 'proveedor', 'ambos'

        $query = EntidadComercial::where('estado', true);

        if ($tipo === 'cliente') {
            $query->where('es_cliente', true);
        } elseif ($tipo === 'proveedor') {
            $query->where('es_proveedor', true);
        }

        $entidades = $query->select('id', 'razon_social', 'ruc', 'es_cliente', 'es_proveedor')
            ->orderBy('razon_social')
            ->get()
            ->map(function ($entidad) {
                $tipos = [];
                if ($entidad->es_cliente) {
                    $tipos[] = 'Cliente';
                }
                if ($entidad->es_proveedor) {
                    $tipos[] = 'Proveedor';
                }

                return [
                    'id' => $entidad->id,
                    'text' => $entidad->razon_social.' ('.$entidad->ruc.') - '.implode('/', $tipos),
                    'razon_social' => $entidad->razon_social,
                    'ruc' => $entidad->ruc,
                    'tipo' => implode('/', $tipos),
                ];
            });

        return response()->json($entidades);
    }

    /**
     * Obtener datos para flujo de caja
     */
    private function obtenerFlujoCaja($dias = 30)
    {
        $fechaInicio = Carbon::now()->subDays($dias);
        $fechaFin = Carbon::now();

        $flujo = [];
        $fecha = $fechaInicio->copy();

        while ($fecha <= $fechaFin) {
            $ingresos = MovimientoFinanciero::ingresos()
                ->whereDate('fecha', $fecha)
                ->sum('monto');

            $egresos = MovimientoFinanciero::egresos()
                ->whereDate('fecha', $fecha)
                ->sum('monto');

            $flujo[] = [
                'fecha' => $fecha->format('Y-m-d'),
                'fecha_formateada' => $fecha->format('d/m'),
                'ingresos' => $ingresos,
                'egresos' => $egresos,
                'balance' => $ingresos - $egresos,
            ];

            $fecha->addDay();
        }

        return $flujo;
    }

    /**
     * Reportes financieros
     */
    public function reportes()
    {
        return view('admin.finanzas.reportes');
    }

    /**
     * Cuentas por pagar
     */
    public function cuentasPorPagar()
    {
        return view('admin.finanzas.cuentas-por-pagar');
    }

    /**
     * Cuentas por cobrar
     */
    public function cuentasPorCobrar()
    {
        return view('admin.finanzas.cuentas-por-cobrar');
    }
}
