<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategoriaFinanciera;
use App\Models\SubcategoriaFinanciera;
use App\Models\MovimientoFinanciero;
use App\Models\EntidadComercial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Yajra\DataTables\DataTables;

class FinanzasController extends Controller
{
    /**
     * Dashboard principal de finanzas
     */
    public function index()
    {
        // Datos del dashboard
        $hoy = Carbon::today();
        $inicioMes = Carbon::now()->startOfMonth();
        $finMes = Carbon::now()->endOfMonth();

        // Resumen del día
        $ingresosHoy = MovimientoFinanciero::ingresos()->whereDate('fecha', $hoy)->sum('monto');
        $egresosHoy = MovimientoFinanciero::egresos()->whereDate('fecha', $hoy)->sum('monto');
        $balanceHoy = $ingresosHoy - $egresosHoy;

        // Resumen del mes
        $ingresosMes = MovimientoFinanciero::ingresos()->whereBetween('fecha', [$inicioMes, $finMes])->sum('monto');
        $egresosMes = MovimientoFinanciero::egresos()->whereBetween('fecha', [$inicioMes, $finMes])->sum('monto');
        $balanceMes = $ingresosMes - $egresosMes;

        // Cuentas por pagar urgentes (próximas a vencer en 7 días)
        $cuentasPorPagar = MovimientoFinanciero::egresos()
            ->pendientes()
            ->where('fecha_vencimiento', '<=', Carbon::now()->addDays(7))
            ->orderBy('fecha_vencimiento')
            ->limit(5)
            ->get();

        // Cuentas por cobrar pendientes
        $cuentasPorCobrar = MovimientoFinanciero::ingresos()
            ->pendientes()
            ->orderBy('fecha_vencimiento')
            ->limit(5)
            ->get();

        // Flujo de caja últimos 30 días
        $flujoUltimos30Dias = $this->obtenerFlujoCaja(30);

        // Gastos por categoría este mes
        $gastosPorCategoria = MovimientoFinanciero::where('movimientos_financieros.tipo', 'egreso')
            ->whereBetween('movimientos_financieros.fecha', [$inicioMes, $finMes])
            ->join('categorias_financieras', 'movimientos_financieros.categoria_id', '=', 'categorias_financieras.id')
            ->select('categorias_financieras.nombre', 'categorias_financieras.color', DB::raw('SUM(movimientos_financieros.monto) as total'))
            ->groupBy('categorias_financieras.id', 'categorias_financieras.nombre', 'categorias_financieras.color')
            ->orderBy('total', 'desc')
            ->get();

        return view('admin.finanzas.index', compact(
            'ingresosHoy', 'egresosHoy', 'balanceHoy',
            'ingresosMes', 'egresosMes', 'balanceMes',
            'cuentasPorPagar', 'cuentasPorCobrar',
            'flujoUltimos30Dias', 'gastosPorCategoria'
        ));
    }

    /**
     * Lista de movimientos financieros
     */
    public function movimientos(Request $request)
    {
        if ($request->ajax()) {
            $query = MovimientoFinanciero::with(['categoria', 'subcategoria', 'entidadComercial'])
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
                        return $entidad->razon_social . ($tipo ? " ({$tipo})" : '');
                    }
                    return '-';
                })
                ->addColumn('monto_formateado', function ($movimiento) {
                    $clase = $movimiento->tipo === 'ingreso' ? 'text-success' : 'text-danger';
                    $signo = $movimiento->tipo === 'ingreso' ? '+' : '-';
                    return "<span class='$clase'>$signo S/ " . number_format($movimiento->monto, 2) . "</span>";
                })
                ->addColumn('estado_badge', function ($movimiento) {
                    $badges = [
                        'pendiente' => 'warning',
                        'pagado' => 'success',
                        'parcial' => 'info',
                        'vencido' => 'danger'
                    ];
                    $clase = $badges[$movimiento->estado_pago] ?? 'secondary';
                    return "<span class='badge badge-$clase'>" . ucfirst($movimiento->estado_pago) . "</span>";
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
            'categoria_id' => 'required|exists:categorias_financieras,id',
            'concepto' => 'required|string|max:255',
            'monto' => 'required|numeric|min:0.01',
            'estado_pago' => 'required|in:pendiente,pagado',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha',
            'metodo_pago' => 'nullable|in:efectivo,transferencia,tarjeta,yape,plin,cheque,deposito',
            'entidad_comercial_id' => 'nullable|exists:entidades_comerciales,id',
            'observaciones' => 'nullable|string|max:500'
        ]);

        try {
            $movimiento = MovimientoFinanciero::create([
                'fecha' => $request->fecha,
                'tipo' => $request->tipo,
                'categoria_id' => $request->categoria_id,
                'subcategoria_id' => $request->subcategoria_id,
                'concepto' => $request->concepto,
                'monto' => $request->monto,
                'entidad_comercial_id' => $request->entidad_comercial_id,
                'estado_pago' => $request->estado_pago,
                'fecha_vencimiento' => $request->fecha_vencimiento,
                'fecha_pago' => $request->estado_pago === 'pagado' ? $request->fecha : null,
                'metodo_pago' => $request->metodo_pago,
                'numero_documento' => $request->numero_documento,
                'observaciones' => $request->observaciones,
                'usuario_id' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Movimiento registrado exitosamente',
                'movimiento_id' => $movimiento->id
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar movimiento: ' . $e->getMessage()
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
            'monto_pago' => 'nullable|numeric|min:0.01'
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
                'message' => 'Pago registrado exitosamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar pago: ' . $e->getMessage()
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
                if ($entidad->es_cliente) $tipos[] = 'Cliente';
                if ($entidad->es_proveedor) $tipos[] = 'Proveedor';

                return [
                    'id' => $entidad->id,
                    'text' => $entidad->razon_social . ' (' . $entidad->ruc . ') - ' . implode('/', $tipos),
                    'razon_social' => $entidad->razon_social,
                    'ruc' => $entidad->ruc,
                    'tipo' => implode('/', $tipos)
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
                'balance' => $ingresos - $egresos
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
