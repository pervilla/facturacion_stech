<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategoriaFinanciera;
use App\Models\ContAsiento;
use App\Models\ContAsientoDetalle;
use App\Models\ContCuenta;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\MovimientoFinanciero;
use App\Models\SubcategoriaFinanciera;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
        $fechaInicio = $request->input('fecha_inicio', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $empresaId = $request->input('empresa_id');
        $hoy = Carbon::today();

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

        $plData = $this->calcularPL($fechaInicio, $fechaFin, $empresaId);

        $cuentasPorPagar = (clone $qEgresos)->pendientes()
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<=', Carbon::now()->addDays(7))
            ->orderBy('fecha_vencimiento')->limit(5)->get();

        $cuentasPorCobrar = (clone $qIngresos)->pendientes()
            ->orderBy('fecha_vencimiento')->limit(5)->get();

        $flujoUltimos30Dias = $this->obtenerFlujoCaja(30, $empresaId);

        $gastosPorCategoria = $this->totalesPorCategoria('egreso', $fechaInicio, $fechaFin, $empresaId);

        $empresas = Empresa::all();
        $chartPLVentas = $this->getChartPLVentas($fechaInicio, $fechaFin, $empresaId);

        return view('admin.finanzas.index', compact(
            'ingresosHoy', 'egresosHoy', 'balanceHoy',
            'ingresosMes', 'egresosMes', 'balanceMes',
            'cuentasPorPagar', 'cuentasPorCobrar',
            'flujoUltimos30Dias', 'gastosPorCategoria',
            'plData', 'empresas', 'fechaInicio', 'fechaFin', 'empresaId', 'chartPLVentas'
        ));
    }

    /**
     * Estado de resultados (P&L) desde asientos contables.
     */
    private function calcularPL(string $inicio, string $fin, $empresaId = null): array
    {
        $query = DB::table('cont_asiento_detalles as d')
            ->join('cont_asientos as a', 'd.asiento_id', '=', 'a.id')
            ->join('cont_cuentas as c', 'd.cuenta_id', '=', 'c.id')
            ->whereBetween('a.fecha', [$inicio, $fin]);

        if ($empresaId) {
            $query->where('a.empresa_id', $empresaId);
        }

        $resultsPL = $query->select(
            'c.codigo',
            DB::raw('SUM(d.debe) as total_debe'),
            DB::raw('SUM(d.haber) as total_haber')
        )
            ->groupBy('c.codigo')
            ->get();

        $plData = [
            'ingresos' => 0.0,
            'costos_produccion' => 0.0,
            'gastos_personal' => 0.0,
            'gastos_administrativos' => 0.0,
            'utilidad' => 0.0,
            'margen' => 0.0,
        ];

        foreach ($resultsPL as $row) {
            if (str_starts_with($row->codigo, '70')) {
                $plData['ingresos'] += (float) $row->total_haber - (float) $row->total_debe;
            } elseif (str_starts_with($row->codigo, '60')) {
                $plData['costos_produccion'] += (float) $row->total_debe - (float) $row->total_haber;
            } elseif (str_starts_with($row->codigo, '62')) {
                $plData['gastos_personal'] += (float) $row->total_debe - (float) $row->total_haber;
            } elseif (str_starts_with($row->codigo, '63')) {
                $plData['gastos_administrativos'] += (float) $row->total_debe - (float) $row->total_haber;
            }
        }

        $plData['utilidad'] = $plData['ingresos'] - ($plData['costos_produccion'] + $plData['gastos_personal'] + $plData['gastos_administrativos']);
        $plData['margen'] = $plData['ingresos'] > 0 ? ($plData['utilidad'] / $plData['ingresos']) * 100 : 0.0;

        return $plData;
    }

    private function getChartPLVentas($inicio, $fin, $empresaId = null)
    {
        return DB::table('cont_asiento_detalles as d')
            ->join('cont_asientos as a', 'd.asiento_id', '=', 'a.id')
            ->join('cont_cuentas as c', 'd.cuenta_id', '=', 'c.id')
            ->join('empresas as e', 'a.empresa_id', '=', 'e.id')
            ->whereBetween('a.fecha', [$inicio, $fin])
            ->when($empresaId, fn ($q) => $q->where('a.empresa_id', $empresaId))
            ->where('c.codigo', 'LIKE', '70%')
            ->select('e.empresa', DB::raw('SUM(d.haber - d.debe) as ventas'))
            ->groupBy('e.empresa')
            ->get();
    }

    /**
     * Lista de movimientos financieros (DataTables) + vista.
     */
    public function movimientos(Request $request)
    {
        if ($request->ajax()) {
            $query = MovimientoFinanciero::with(['empresa', 'categoria', 'subcategoria', 'cliente', 'proveedor'])
                ->select('movimientos_financieros.*');

            $this->aplicarFiltrosMovimientos($query, $request);

            return DataTables::of($query)
                ->editColumn('fecha', fn ($m) => $m->fecha ? $m->fecha->format('Y-m-d') : null)
                ->editColumn('fecha_vencimiento', fn ($m) => $m->fecha_vencimiento ? $m->fecha_vencimiento->format('Y-m-d') : null)
                ->addColumn('empresa_nombre', fn ($m) => $m->empresa->empresa ?? '-')
                ->addColumn('categoria_nombre', fn ($m) => $m->categoria->nombre ?? 'N/A')
                ->addColumn('subcategoria_nombre', fn ($m) => $m->subcategoria->nombre ?? '-')
                ->addColumn('entidad', function ($m) {
                    $entidad = $m->entidad;
                    if ($entidad) {
                        $tipo = $m->entidad_tipo;

                        return $entidad->razon_social.($tipo ? " ({$tipo})" : '');
                    }

                    return '-';
                })
                ->addColumn('monto_formateado', function ($m) {
                    $clase = $m->tipo === 'ingreso' ? 'text-success' : 'text-danger';
                    $signo = $m->tipo === 'ingreso' ? '+' : '-';

                    return "<span class='$clase'>$signo S/ ".number_format((float) $m->monto, 2).'</span>';
                })
                ->addColumn('estado_badge', function ($m) {
                    $badges = [
                        'pendiente' => 'warning',
                        'pagado' => 'success',
                        'parcial' => 'info',
                        'vencido' => 'danger',
                        'anulado' => 'dark',
                    ];
                    $clase = $badges[$m->estado_pago] ?? 'secondary';

                    return "<span class='badge badge-$clase'>".ucfirst((string) $m->estado_pago).'</span>';
                })
                ->addColumn('acciones', function ($m) {
                    $botones = '';

                    if (in_array($m->estado_pago, ['pendiente', 'parcial'], true)) {
                        $botones .= "<button class='btn btn-sm btn-success mr-1' onclick='marcarPagado({$m->id})' title='Registrar pago'>
                            <i class='fas fa-check'></i>
                        </button>";
                    }

                    $botones .= "<button class='btn btn-sm btn-info mr-1' onclick='verDetalle({$m->id})' title='Ver detalle'>
                        <i class='fas fa-eye'></i>
                    </button>";

                    if (empty($m->comprobante_id)) {
                        $botones .= "<button class='btn btn-sm btn-warning mr-1' onclick='editarMovimiento({$m->id})' title='Editar'>
                            <i class='fas fa-edit'></i>
                        </button>";
                    }

                    return $botones;
                })
                ->rawColumns(['monto_formateado', 'estado_badge', 'acciones'])
                ->make(true);
        }

        $categorias = CategoriaFinanciera::activas()->orderBy('tipo')->orderBy('orden')->get();
        $empresas = Empresa::all();

        return view('admin.finanzas.movimientos', compact('categorias', 'empresas'));
    }

    private function aplicarFiltrosMovimientos($query, Request $request): void
    {
        if ($request->filled('empresa_id')) {
            $query->where('movimientos_financieros.empresa_id', $request->empresa_id);
        }
        if ($request->filled('tipo')) {
            $query->where('movimientos_financieros.tipo', $request->tipo);
        }
        if ($request->filled('categoria_id')) {
            $query->where('movimientos_financieros.categoria_id', $request->categoria_id);
        }
        if ($request->filled('proveedor_id')) {
            $query->where('movimientos_financieros.proveedor_id', $request->proveedor_id);
        }
        if ($request->filled('cliente_id')) {
            $query->where('movimientos_financieros.cliente_id', $request->cliente_id);
        }
        if ($request->filled('estado_pago')) {
            $estados = collect(explode(',', (string) $request->estado_pago))
                ->map(fn ($e) => trim($e))
                ->filter()
                ->intersect(['pendiente', 'pagado', 'parcial', 'vencido', 'anulado'])
                ->values();

            if ($estados->isNotEmpty()) {
                $incluyeVencido = $estados->contains('vencido');
                $estadosBd = $estados->reject(fn ($e) => $e === 'vencido')->values();

                if ($incluyeVencido) {
                    $estadosBd = $estadosBd->merge(['pendiente', 'parcial'])->unique()->values();
                }

                $query->whereIn('movimientos_financieros.estado_pago', $estadosBd->all());

                if ($incluyeVencido && $estados->count() === 1) {
                    $query->whereNotNull('movimientos_financieros.fecha_vencimiento')
                        ->whereDate('movimientos_financieros.fecha_vencimiento', '<', now()->toDateString());
                }
            }
        }
        if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
            $query->whereBetween('movimientos_financieros.fecha', [$request->fecha_inicio, $request->fecha_fin]);
        }
        if ($request->filled('fecha_vence_desde')) {
            $query->whereDate('movimientos_financieros.fecha_vencimiento', '>=', $request->fecha_vence_desde);
        }
        if ($request->filled('fecha_vence_hasta')) {
            $query->whereDate('movimientos_financieros.fecha_vencimiento', '<=', $request->fecha_vence_hasta);
        }
        if ($request->filled('monto_minimo')) {
            $query->where('movimientos_financieros.monto', '>=', (float) $request->monto_minimo);
        }
        if ($request->filled('buscar')) {
            $texto = trim((string) $request->buscar);
            $query->where(function ($q) use ($texto) {
                $q->where('movimientos_financieros.concepto', 'like', "%{$texto}%")
                    ->orWhere('movimientos_financieros.numero_documento', 'like', "%{$texto}%");
            });
        }

        if (! $request->filled('order')) {
            $query->orderByDesc('movimientos_financieros.fecha')->orderByDesc('movimientos_financieros.id');
        }
    }

    /**
     * Resumen real de cuentas por pagar/cobrar para las tarjetas de las vistas.
     */
    public function resumenCuentas(Request $request)
    {
        $tipo = $request->get('tipo') === 'ingreso' ? 'ingreso' : 'egreso';

        return response()->json($this->calcularResumenCuentas($tipo, $request->input('empresa_id')));
    }

    private function calcularResumenCuentas(string $tipo, $empresaId = null): array
    {
        $hoy = now()->toDateString();
        $enSieteDias = now()->addDays(7)->toDateString();
        $inicioMes = now()->startOfMonth()->toDateString();
        $finMes = now()->endOfMonth()->toDateString();

        $base = MovimientoFinanciero::where('tipo', $tipo)
            ->whereIn('estado_pago', ['pendiente', 'parcial'])
            ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId));

        $totalPendiente = (clone $base)->sum('monto_pendiente');
        $totalVencido = (clone $base)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', $hoy)
            ->sum('monto_pendiente');
        $totalProximo = (clone $base)
            ->whereNotNull('fecha_vencimiento')
            ->whereBetween('fecha_vencimiento', [$hoy, $enSieteDias])
            ->sum('monto_pendiente');

        $totalPagadoMes = MovimientoFinanciero::where('tipo', $tipo)
            ->where('estado_pago', 'pagado')
            ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
            ->whereRaw('COALESCE(fecha_pago, fecha) BETWEEN ? AND ?', [$inicioMes, $finMes])
            ->sum('monto');

        return [
            'total_pendiente' => round((float) $totalPendiente, 2),
            'total_vencido' => round((float) $totalVencido, 2),
            'total_proximo' => round((float) $totalProximo, 2),
            'total_pagado_mes' => round((float) $totalPagadoMes, 2),
        ];
    }

    /**
     * Reglas y validación de categoría para crear/editar movimientos manuales.
     */
    private function validarMovimientoManual(Request $request, bool $permitirParcial = false): array
    {
        $estados = $permitirParcial ? 'pendiente,pagado,parcial' : 'pendiente,pagado';

        $data = $request->validate([
            'fecha' => 'required|date',
            'tipo' => 'required|in:ingreso,egreso',
            'empresa_id' => 'required|exists:empresas,id',
            'categoria_id' => 'required|exists:categorias_financieras,id',
            'subcategoria_id' => 'nullable|exists:subcategorias_financieras,id',
            'concepto' => 'required|string|max:255',
            'monto' => 'required|numeric|min:0.01',
            'estado_pago' => "required|in:{$estados}",
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha',
            'metodo_pago' => 'nullable|in:efectivo,transferencia,tarjeta,yape,plin,cheque,deposito',
            'numero_documento' => 'nullable|string|max:50',
            'entidad_id' => 'nullable|exists:entidades_comerciales,id',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $categoria = CategoriaFinanciera::where('id', $data['categoria_id'])
            ->where('tipo', $data['tipo'])
            ->where('activo', 1)
            ->first();

        if (! $categoria) {
            throw ValidationException::withMessages([
                'categoria_id' => 'La categoría seleccionada no corresponde al tipo de movimiento o está inactiva.',
            ]);
        }

        if (! empty($data['subcategoria_id'])) {
            $pertenece = SubcategoriaFinanciera::where('id', $data['subcategoria_id'])
                ->where('categoria_id', $categoria->id)
                ->exists();
            if (! $pertenece) {
                throw ValidationException::withMessages([
                    'subcategoria_id' => 'La subcategoría no pertenece a la categoría seleccionada.',
                ]);
            }
        }

        return $data;
    }

    /**
     * Crear nuevo movimiento financiero manual (con asiento contable).
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $data = $this->validarMovimientoManual($request);

            $movimientoData = [
                'empresa_id' => $data['empresa_id'],
                'fecha' => $data['fecha'],
                'tipo' => $data['tipo'],
                'categoria_id' => $data['categoria_id'],
                'subcategoria_id' => $data['subcategoria_id'] ?? null,
                'concepto' => $data['concepto'],
                'monto' => $data['monto'],
                'estado_pago' => $data['estado_pago'],
                'fecha_vencimiento' => $data['fecha_vencimiento'] ?? null,
                'fecha_pago' => $data['estado_pago'] === 'pagado' ? $data['fecha'] : null,
                'metodo_pago' => $data['metodo_pago'] ?? null,
                'numero_documento' => $data['numero_documento'] ?? null,
                'observaciones' => $data['observaciones'] ?? null,
                'usuario_id' => Auth::id(),
            ];

            if (! empty($data['entidad_id'])) {
                if ($data['tipo'] === 'ingreso') {
                    $movimientoData['cliente_id'] = $data['entidad_id'];
                } else {
                    $movimientoData['proveedor_id'] = $data['entidad_id'];
                }
            }

            $movimiento = MovimientoFinanciero::create($movimientoData);
            $this->crearAsientoMovimiento($movimiento);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento registrado exitosamente con asiento contable.',
                'movimiento_id' => $movimiento->id,
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al registrar movimiento: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Editar movimiento manual (los generados por comprobantes no se editan aquí).
     */
    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $movimiento = MovimientoFinanciero::findOrFail($id);

            if (! empty($movimiento->comprobante_id)) {
                throw ValidationException::withMessages([
                    'movimiento' => 'Los movimientos generados automáticamente por comprobantes no se pueden editar aquí.',
                ]);
            }

            $data = $this->validarMovimientoManual($request);

            $movimientoData = [
                'empresa_id' => $data['empresa_id'],
                'fecha' => $data['fecha'],
                'tipo' => $data['tipo'],
                'categoria_id' => $data['categoria_id'],
                'subcategoria_id' => $data['subcategoria_id'] ?? null,
                'concepto' => $data['concepto'],
                'monto' => $data['monto'],
                'estado_pago' => $data['estado_pago'],
                'fecha_vencimiento' => $data['fecha_vencimiento'] ?? null,
                'fecha_pago' => $data['estado_pago'] === 'pagado' ? ($request->input('fecha_pago') ?: $data['fecha']) : null,
                'metodo_pago' => $data['metodo_pago'] ?? null,
                'numero_documento' => $data['numero_documento'] ?? null,
                'observaciones' => $data['observaciones'] ?? null,
                'cliente_id' => $data['tipo'] === 'ingreso' ? ($data['entidad_id'] ?? null) : null,
                'proveedor_id' => $data['tipo'] === 'egreso' ? ($data['entidad_id'] ?? null) : null,
            ];

            if ($data['estado_pago'] === 'pagado') {
                $movimientoData['monto_pagado'] = $data['monto'];
                $movimientoData['monto_pendiente'] = 0;
            } elseif ($data['estado_pago'] === 'pendiente') {
                $movimientoData['monto_pagado'] = 0;
                $movimientoData['monto_pendiente'] = $data['monto'];
            }

            $movimiento->update($movimientoData);

            $this->crearAsientoMovimiento($movimiento->fresh());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento actualizado correctamente.',
                'movimiento_id' => $movimiento->id,
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar movimiento: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Detalle JSON de un movimiento (para modales de detalle/edición).
     */
    public function showMovement($id)
    {
        $movimiento = MovimientoFinanciero::with(['empresa', 'categoria', 'subcategoria', 'cliente', 'proveedor', 'usuario'])
            ->findOrFail($id);

        $entidad = $movimiento->entidad;

        return response()->json([
            'id' => $movimiento->id,
            'empresa_id' => $movimiento->empresa_id,
            'empresa' => $movimiento->empresa->empresa ?? '-',
            'fecha' => $movimiento->fecha ? $movimiento->fecha->format('Y-m-d') : null,
            'tipo' => $movimiento->tipo,
            'categoria_id' => $movimiento->categoria_id,
            'categoria' => $movimiento->categoria->nombre ?? '-',
            'subcategoria_id' => $movimiento->subcategoria_id,
            'subcategoria' => $movimiento->subcategoria->nombre ?? null,
            'concepto' => $movimiento->concepto,
            'monto' => (float) $movimiento->monto,
            'monto_pagado' => (float) $movimiento->monto_pagado,
            'monto_pendiente' => (float) $movimiento->monto_pendiente,
            'estado_pago' => $movimiento->estado_pago,
            'fecha_vencimiento' => $movimiento->fecha_vencimiento ? $movimiento->fecha_vencimiento->format('Y-m-d') : null,
            'fecha_pago' => $movimiento->fecha_pago ? $movimiento->fecha_pago->format('Y-m-d') : null,
            'metodo_pago' => $movimiento->metodo_pago,
            'numero_documento' => $movimiento->numero_documento,
            'entidad_id' => $movimiento->cliente_id ?: $movimiento->proveedor_id,
            'entidad' => $entidad->razon_social ?? null,
            'observaciones' => $movimiento->observaciones,
            'comprobante_id' => $movimiento->comprobante_id,
            'editable' => empty($movimiento->comprobante_id),
        ]);
    }

    /**
     * Registrar pago/cobro (total o parcial) de un movimiento pendiente.
     */
    public function marcarPagado(Request $request, $id)
    {
        $request->validate([
            'fecha_pago' => 'nullable|date',
            'metodo_pago' => 'required|in:efectivo,transferencia,tarjeta,yape,plin,cheque,deposito',
            'monto_pago' => 'nullable|numeric|min:0.01',
        ]);

        DB::beginTransaction();
        try {
            $movimiento = MovimientoFinanciero::lockForUpdate()->findOrFail($id);

            if ($movimiento->estado_pago === 'anulado') {
                throw ValidationException::withMessages(['movimiento' => 'El movimiento está anulado.']);
            }
            if ($movimiento->estado_pago === 'pagado') {
                throw ValidationException::withMessages(['movimiento' => 'El movimiento ya está pagado.']);
            }

            $pendiente = round((float) $movimiento->monto_pendiente, 2);
            $monto = $request->filled('monto_pago') ? round((float) $request->monto_pago, 2) : $pendiente;

            if ($monto <= 0 || $monto > $pendiente + 0.0001) {
                throw ValidationException::withMessages([
                    'monto_pago' => 'El monto debe ser mayor a 0 y no superar el saldo pendiente (S/ '.number_format($pendiente, 2).').',
                ]);
            }

            $fecha = $request->filled('fecha_pago') ? $request->fecha_pago : now()->toDateString();

            if ($monto >= $pendiente - 0.0001) {
                $movimiento->marcarComoPagado($fecha, $request->metodo_pago);
            } else {
                $movimiento->registrarPagoParcial($monto, $fecha, $request->metodo_pago);
            }

            if ($movimiento->empresa_id) {
                $this->registrarAsientoPago($movimiento, $monto, $request->metodo_pago);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pago registrado exitosamente.',
                'estado_pago' => $movimiento->estado_pago,
                'monto_pendiente' => (float) $movimiento->monto_pendiente,
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al registrar pago: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Pago/cobro masivo de movimientos pendientes.
     */
    public function pagoMasivo(Request $request)
    {
        $request->validate([
            'movimiento_ids' => 'required|array|min:1',
            'movimiento_ids.*' => 'integer|exists:movimientos_financieros,id',
            'fecha_pago' => 'nullable|date',
            'metodo_pago' => 'required|in:efectivo,transferencia,tarjeta,yape,plin,cheque,deposito',
            'observaciones' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $procesados = 0;
            $omitidos = 0;
            $fecha = $request->filled('fecha_pago') ? $request->fecha_pago : now()->toDateString();

            foreach ($request->movimiento_ids as $movId) {
                $movimiento = MovimientoFinanciero::lockForUpdate()->find($movId);
                if (! $movimiento || in_array($movimiento->estado_pago, ['pagado', 'anulado'], true) || (float) $movimiento->monto_pendiente <= 0) {
                    $omitidos++;
                    continue;
                }

                $pendiente = round((float) $movimiento->monto_pendiente, 2);
                $movimiento->marcarComoPagado($fecha, $request->metodo_pago);

                if ($request->filled('observaciones')) {
                    $movimiento->update([
                        'observaciones' => trim(($movimiento->observaciones ? $movimiento->observaciones."\n" : '').$request->observaciones),
                    ]);
                }

                if ($movimiento->empresa_id) {
                    $this->registrarAsientoPago($movimiento, $pendiente, $request->metodo_pago);
                }

                $procesados++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'pagos_procesados' => $procesados,
                'omitidos' => $omitidos,
                'message' => "{$procesados} pago(s) procesado(s).",
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al procesar pagos masivos: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Crea/regenera el asiento contable de un movimiento manual.
     */
    private function crearAsientoMovimiento(MovimientoFinanciero $movimiento): void
    {
        if (! $movimiento->empresa_id) {
            throw new \RuntimeException('El movimiento no tiene empresa asignada.');
        }

        $this->eliminarAsientosMovimiento($movimiento->id);

        $categoria = $movimiento->categoria;
        if (! $categoria) {
            throw new \RuntimeException('La categoría financiera del movimiento no existe.');
        }

        $cuentaCategoriaId = $this->resolverCuentaCategoria($categoria);
        if (! $cuentaCategoriaId) {
            throw new \RuntimeException('La categoría no tiene una cuenta contable configurada.');
        }

        $pendiente = in_array($movimiento->estado_pago, ['pendiente', 'parcial'], true);
        $cuentaCaja = $this->cuentaIdPorCodigo($this->cuentaCajaCodigo($movimiento->metodo_pago));

        if ($movimiento->tipo === 'ingreso') {
            $cuentaDebe = $pendiente ? $this->cuentaIdPorCodigo('12') : $cuentaCaja;
            $detalles = [
                ['cuenta_id_directo' => $cuentaDebe, 'debe' => $movimiento->monto, 'haber' => 0, 'nota' => $pendiente ? 'Cuentas por cobrar clientes' : 'Ingreso a caja/bancos'],
                ['cuenta_id_directo' => $cuentaCategoriaId, 'debe' => 0, 'haber' => $movimiento->monto, 'nota' => $movimiento->concepto],
            ];
        } else {
            $cuentaHaber = $pendiente ? $this->cuentaIdPorCodigo('42') : $cuentaCaja;
            $detalles = [
                ['cuenta_id_directo' => $cuentaCategoriaId, 'debe' => $movimiento->monto, 'haber' => 0, 'nota' => $movimiento->concepto],
                ['cuenta_id_directo' => $cuentaHaber, 'debe' => 0, 'haber' => $movimiento->monto, 'nota' => $pendiente ? 'Cuentas por pagar proveedores' : 'Salida de caja/bancos'],
            ];
        }

        if (in_array(null, array_column($detalles, 'cuenta_id_directo'), true)) {
            throw new \RuntimeException('Falta configurar cuentas contables base (10/104/12/42).');
        }

        $this->accounting->createAsiento(
            $movimiento->empresa_id,
            $movimiento->fecha,
            ($movimiento->tipo === 'ingreso' ? 'Ingreso' : 'Egreso').' manual: '.$movimiento->concepto,
            $detalles,
            'Finanzas',
            $movimiento->id,
            null,
            $movimiento->usuario_id ?? Auth::id()
        );
    }

    /**
     * Asiento por cobro/pago de un movimiento pendiente/parcial.
     */
    private function registrarAsientoPago(MovimientoFinanciero $movimiento, float $monto, ?string $metodoPago): void
    {
        if ($monto <= 0) {
            return;
        }

        $cuentaCaja = $this->cuentaIdPorCodigo($this->cuentaCajaCodigo($metodoPago));

        if ($movimiento->tipo === 'ingreso') {
            $detalles = [
                ['cuenta_id_directo' => $cuentaCaja, 'debe' => $monto, 'haber' => 0, 'nota' => 'Cobro a cliente'],
                ['cuenta_id_directo' => $this->cuentaIdPorCodigo('12'), 'debe' => 0, 'haber' => $monto, 'nota' => $movimiento->concepto],
            ];
            $glosa = 'Cobro mov #'.$movimiento->id.' - '.$movimiento->concepto;
        } else {
            $detalles = [
                ['cuenta_id_directo' => $this->cuentaIdPorCodigo('42'), 'debe' => $monto, 'haber' => 0, 'nota' => $movimiento->concepto],
                ['cuenta_id_directo' => $cuentaCaja, 'debe' => 0, 'haber' => $monto, 'nota' => 'Pago a proveedor'],
            ];
            $glosa = 'Pago mov #'.$movimiento->id.' - '.$movimiento->concepto;
        }

        if (in_array(null, array_column($detalles, 'cuenta_id_directo'), true)) {
            \Log::warning('Finanzas: no se generó asiento de pago por cuentas contables faltantes', ['movimiento_id' => $movimiento->id]);

            return;
        }

        $this->accounting->createAsiento(
            $movimiento->empresa_id,
            $movimiento->fecha_pago ?: now()->toDateString(),
            $glosa,
            $detalles,
            'FinanzasPago',
            $movimiento->id,
            null,
            Auth::id()
        );
    }

    private function eliminarAsientosMovimiento(int $movimientoId): void
    {
        $ids = ContAsiento::where('referencia_tipo', 'Finanzas')
            ->where('referencia_id', $movimientoId)
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            ContAsientoDetalle::whereIn('asiento_id', $ids)->delete();
            ContAsiento::whereIn('id', $ids)->delete();
        }
    }

    private function resolverCuentaCategoria(CategoriaFinanciera $categoria): ?int
    {
        if ($categoria->cont_cuenta_id) {
            return (int) $categoria->cont_cuenta_id;
        }

        $codigo = $categoria->tipo === 'ingreso' ? '70' : match ($categoria->tipo_gasto_ref) {
            'personal' => '62',
            'servicios' => '63',
            default => '63',
        };

        return $this->cuentaIdPorCodigo($codigo);
    }

    private function cuentaIdPorCodigo(string $codigo): ?int
    {
        $id = ContCuenta::where('codigo', $codigo)->value('id');

        return $id ? (int) $id : null;
    }

    private function cuentaCajaCodigo(?string $metodoPago): string
    {
        if (! $metodoPago || $metodoPago === 'efectivo') {
            return '10';
        }

        return '104';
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
        $tipo = $request->get('tipo');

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
     * Flujo de caja diario de los últimos N días.
     */
    private function obtenerFlujoCaja($dias = 30, $empresaId = null)
    {
        $fechaInicio = Carbon::now()->subDays($dias);
        $fechaFin = Carbon::now();

        $flujo = [];
        $fecha = $fechaInicio->copy();

        while ($fecha <= $fechaFin) {
            $ingresos = MovimientoFinanciero::ingresos()
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->whereDate('fecha', $fecha)
                ->sum('monto');

            $egresos = MovimientoFinanciero::egresos()
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->whereDate('fecha', $fecha)
                ->sum('monto');

            $flujo[] = [
                'fecha' => $fecha->format('Y-m-d'),
                'fecha_formateada' => $fecha->format('d/m'),
                'ingresos' => (float) $ingresos,
                'egresos' => (float) $egresos,
                'balance' => (float) $ingresos - (float) $egresos,
            ];

            $fecha->addDay();
        }

        return $flujo;
    }

    private function calcularFlujoPeriodo(string $inicio, string $fin, $empresaId = null): array
    {
        return MovimientoFinanciero::whereBetween('fecha', [$inicio, $fin])
            ->where('estado_pago', '!=', 'anulado')
            ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
            ->selectRaw("fecha, SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE 0 END) as ingresos, SUM(CASE WHEN tipo = 'egreso' THEN monto ELSE 0 END) as egresos")
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get()
            ->map(function ($row) {
                $fecha = Carbon::parse($row->fecha);

                return [
                    'fecha' => $fecha->format('Y-m-d'),
                    'fecha_formateada' => $fecha->format('d/m'),
                    'ingresos' => (float) $row->ingresos,
                    'egresos' => (float) $row->egresos,
                    'balance' => (float) $row->ingresos - (float) $row->egresos,
                ];
            })
            ->values()
            ->all();
    }

    private function totalesPorCategoria(string $tipo, string $inicio, string $fin, $empresaId = null)
    {
        return MovimientoFinanciero::where('movimientos_financieros.tipo', $tipo)
            ->whereBetween('movimientos_financieros.fecha', [$inicio, $fin])
            ->where('movimientos_financieros.estado_pago', '!=', 'anulado')
            ->when($empresaId, fn ($q) => $q->where('movimientos_financieros.empresa_id', $empresaId))
            ->join('categorias_financieras', 'movimientos_financieros.categoria_id', '=', 'categorias_financieras.id')
            ->select('categorias_financieras.nombre', 'categorias_financieras.color', DB::raw('SUM(movimientos_financieros.monto) as total'))
            ->groupBy('categorias_financieras.id', 'categorias_financieras.nombre', 'categorias_financieras.color')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['nombre' => $r->nombre, 'color' => $r->color, 'total' => (float) $r->total])
            ->values();
    }

    /**
     * Reportes financieros con datos reales.
     */
    public function reportes(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $empresaId = $request->input('empresa_id');

        $plData = $this->calcularPL($fechaInicio, $fechaFin, $empresaId);
        $flujoData = $this->calcularFlujoPeriodo($fechaInicio, $fechaFin, $empresaId);
        $ingresosCategorias = $this->totalesPorCategoria('ingreso', $fechaInicio, $fechaFin, $empresaId);
        $egresosCategorias = $this->totalesPorCategoria('egreso', $fechaInicio, $fechaFin, $empresaId);
        $resumenCobrar = $this->calcularResumenCuentas('ingreso', $empresaId);
        $resumenPagar = $this->calcularResumenCuentas('egreso', $empresaId);
        $empresas = Empresa::all();

        return view('admin.finanzas.reportes', compact(
            'fechaInicio', 'fechaFin', 'empresaId', 'empresas',
            'plData', 'flujoData', 'ingresosCategorias', 'egresosCategorias',
            'resumenCobrar', 'resumenPagar'
        ));
    }

    /**
     * Cuentas por pagar
     */
    public function cuentasPorPagar(Request $request)
    {
        $resumen = $this->calcularResumenCuentas('egreso', $request->input('empresa_id'));

        return view('admin.finanzas.cuentas-por-pagar', compact('resumen'));
    }

    /**
     * Cuentas por cobrar
     */
    public function cuentasPorCobrar(Request $request)
    {
        $resumen = $this->calcularResumenCuentas('ingreso', $request->input('empresa_id'));

        return view('admin.finanzas.cuentas-por-cobrar', compact('resumen'));
    }
}
