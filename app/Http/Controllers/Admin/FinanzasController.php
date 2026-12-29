<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategoriaFinanciera;
use App\Models\Comprobante;
use App\Models\ContAsiento;
use App\Models\ContAsientoDetalle;
use App\Models\ContCuenta;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\FinanzasPago;
use App\Models\MovimientoFinanciero;
use App\Models\SubcategoriaFinanciera;
use App\Services\AccountingService;
use App\Services\Finanzas\FinanzasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class FinanzasController extends Controller
{
    private const METODOS_PAGO = 'efectivo,transferencia,tarjeta,yape,plin,cheque,deposito';

    public function __construct(
        private FinanzasService $finanzas,
        private AccountingService $accounting
    ) {
    }

    /**
     * Resumen financiero (dashboard) para una pyme.
     * Ventas y compras se leen de comprobantes; gastos/ingresos de movimientos manuales.
     */
    public function index(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date',
            'empresa_id' => 'nullable|integer',
        ]);

        $fechaInicio = $request->input('fecha_inicio', now()->startOfMonth()->toDateString());
        $fechaFin = $request->input('fecha_fin', now()->endOfMonth()->toDateString());

        if ($fechaFin < $fechaInicio) {
            [$fechaInicio, $fechaFin] = [$fechaFin, $fechaInicio];
        }

        $empresaId = $request->filled('empresa_id') ? (int) $request->empresa_id : null;

        $resumen = $this->finanzas->resumenPeriodo($fechaInicio, $fechaFin, $empresaId);
        $porCobrar = $this->finanzas->resumenCuentas('ingreso', $empresaId);
        $porPagar = $this->finanzas->resumenCuentas('egreso', $empresaId);
        $serieMeses = $this->finanzas->serieUltimosMeses(6, $empresaId);
        $gastosCategorias = $this->finanzas->gastosPorCategoria($fechaInicio, $fechaFin, $empresaId);
        $ultimosMovimientos = $this->finanzas->ultimosMovimientos($empresaId, 8);
        $empresas = Empresa::orderBy('empresa')->get();

        return view('admin.finanzas.index', compact(
            'fechaInicio',
            'fechaFin',
            'empresaId',
            'resumen',
            'porCobrar',
            'porPagar',
            'serieMeses',
            'gastosCategorias',
            'ultimosMovimientos',
            'empresas'
        ));
    }

    /**
     * Listado de ventas (comprobantes de venta vigentes).
     */
    public function ventas(Request $request)
    {
        return $this->listarComprobantes($request, 'venta');
    }

    /**
     * Listado de compras (comprobantes de compra vigentes).
     */
    public function compras(Request $request)
    {
        return $this->listarComprobantes($request, 'compra');
    }

    private function listarComprobantes(Request $request, string $tipo)
    {
        $esVenta = $tipo === 'venta';
        $base = $esVenta ? $this->finanzas->ventasQuery() : $this->finanzas->comprasQuery();

        if ($request->ajax()) {
            $query = (clone $base)
                ->with(['entidadComercial', 'empresa', 'tipoDocumento'])
                ->select('comprobantes.*');

            $this->aplicarFiltrosComprobantes($query, $request);

            return DataTables::eloquent($query)
                ->editColumn('fecha_de_emision', fn ($c) => $c->fecha_de_emision ? $c->fecha_de_emision->format('Y-m-d') : '-')
                ->addColumn('documento', fn ($c) => $c->documentoFormateado())
                ->addColumn('tipo_doc', fn ($c) => $c->tipoDocumento->tipo_documento ?? '-')
                ->addColumn('entidad', fn ($c) => $c->entidadComercial->razon_social ?? '-')
                ->addColumn('empresa_nombre', fn ($c) => $c->empresa->empresa ?? '-')
                ->addColumn('condicion_badge', fn ($c) => $c->esAlCredito()
                    ? '<span class="badge badge-warning">Crédito</span>'
                    : '<span class="badge badge-success">Contado</span>')
                ->addColumn('total_formateado', fn ($c) => '<span class="font-weight-bold">S/ '.number_format((float) $c->total_a_pagar, 2).'</span>')
                ->rawColumns(['condicion_badge', 'total_formateado'])
                ->make(true);
        }

        $filtros = $this->filtrosComprobantes($request);
        $resumenQuery = (clone $base);
        $this->aplicarFiltrosComprobantes($resumenQuery, $request);
        $total = round((float) (clone $resumenQuery)->sum('comprobantes.total_a_pagar'), 2);
        $count = (clone $resumenQuery)->count();

        $resumen = [
            'total' => $total,
            'count' => $count,
            'promedio' => $count > 0 ? round($total / $count, 2) : 0.0,
        ];

        $empresas = Empresa::orderBy('empresa')->get();
        $tipos = $esVenta
            ? [1 => 'Factura', 3 => 'Boleta', 100 => 'Ticket']
            : [103 => 'Factura de compra', 104 => 'Boleta de compra'];

        return view('admin.finanzas.comprobantes', compact(
            'esVenta',
            'filtros',
            'resumen',
            'empresas',
            'tipos'
        ));
    }

    private function filtrosComprobantes(Request $request): array
    {
        return [
            'fecha_desde' => $request->input('fecha_desde', now()->startOfMonth()->toDateString()),
            'fecha_fin' => $request->input('fecha_fin', now()->endOfMonth()->toDateString()),
            'empresa_id' => $request->filled('empresa_id') ? (string) $request->empresa_id : '',
            'tipo_documento_id' => $request->filled('tipo_documento_id') ? (string) $request->tipo_documento_id : '',
            'buscar' => trim((string) $request->input('buscar', '')),
        ];
    }

    private function aplicarFiltrosComprobantes($query, Request $request): void
    {
        $f = $this->filtrosComprobantes($request);

        if ($f['fecha_desde']) {
            $query->whereDate('comprobantes.fecha_de_emision', '>=', $f['fecha_desde']);
        }
        if ($f['fecha_fin']) {
            $query->whereDate('comprobantes.fecha_de_emision', '<=', $f['fecha_fin']);
        }
        if ($f['empresa_id'] !== '') {
            $query->where('comprobantes.empresa_id', (int) $f['empresa_id']);
        }
        if ($f['tipo_documento_id'] !== '') {
            $query->where('comprobantes.tipo_documento_id', (int) $f['tipo_documento_id']);
        }

        $texto = $f['buscar'] !== '' ? $f['buscar'] : trim((string) $request->input('search.value', ''));

        if ($texto !== '') {
            $query->where(function ($q) use ($texto) {
                $q->where('comprobantes.serie', 'like', "%{$texto}%")
                    ->orWhere('comprobantes.numero', 'like', "%{$texto}%")
                    ->orWhereHas('entidadComercial', fn ($qq) => $qq->where('razon_social', 'like', "%{$texto}%"));
            });
        }
    }

    /**
     * Gastos e ingresos manuales (no provienen de comprobantes).
     */
    public function movimientos(Request $request)
    {
        if ($request->ajax()) {
            $query = MovimientoFinanciero::with(['empresa', 'categoria', 'subcategoria', 'cliente', 'proveedor'])
                ->whereNull('movimientos_financieros.comprobante_id')
                ->select('movimientos_financieros.*');

            $this->aplicarFiltrosManuales($query, $request);

            return DataTables::eloquent($query)
                ->editColumn('fecha', fn ($m) => $m->fecha ? $m->fecha->format('Y-m-d') : '-')
                ->editColumn('fecha_vencimiento', fn ($m) => $m->fecha_vencimiento ? $m->fecha_vencimiento->format('Y-m-d') : '-')
                ->addColumn('tipo_badge', fn ($m) => $m->tipo === 'ingreso'
                    ? '<span class="badge badge-info">Ingreso</span>'
                    : '<span class="badge badge-danger">Gasto</span>')
                ->addColumn('empresa_nombre', fn ($m) => $m->empresa->empresa ?? '-')
                ->addColumn('categoria_nombre', fn ($m) => $m->categoria->nombre ?? 'N/A')
                ->addColumn('entidad', function ($m) {
                    $entidad = $m->entidad;
                    if (! $entidad) {
                        return '-';
                    }
                    $tipo = $m->entidad_tipo;

                    return $entidad->razon_social.($tipo ? " ({$tipo})" : '');
                })
                ->addColumn('monto_formateado', function ($m) {
                    $clase = $m->tipo === 'ingreso' ? 'text-success' : 'text-danger';
                    $signo = $m->tipo === 'ingreso' ? '+' : '-';

                    return "<span class='{$clase} font-weight-bold'>{$signo} S/ ".number_format((float) $m->monto, 2).'</span>';
                })
                ->addColumn('estado_badge', fn ($m) => $this->badgeEstado($m->estado_pago))
                ->addColumn('acciones', function ($m) {
                    $botones = '';

                    if (in_array($m->estado_pago, ['pendiente', 'parcial'], true)) {
                        $botones .= "<button class='btn btn-sm btn-success mr-1' onclick='abrirPago({$m->id})' title='Registrar pago/cobro'><i class='fas fa-check'></i></button>";
                    }

                    $botones .= "<button class='btn btn-sm btn-info mr-1' onclick='verDetalle({$m->id})' title='Ver detalle'><i class='fas fa-eye'></i></button>";

                    if (in_array($m->estado_pago, ['pendiente', 'pagado'], true)) {
                        $botones .= "<button class='btn btn-sm btn-warning mr-1' onclick='editarMovimiento({$m->id})' title='Editar'><i class='fas fa-edit'></i></button>";
                    }

                    if ($m->estado_pago !== 'anulado') {
                        $botones .= "<button class='btn btn-sm btn-outline-danger' onclick='anularMovimiento({$m->id})' title='Anular'><i class='fas fa-ban'></i></button>";
                    }

                    return $botones;
                })
                ->rawColumns(['tipo_badge', 'monto_formateado', 'estado_badge', 'acciones'])
                ->make(true);
        }

        $filtros = $this->filtrosManuales($request);
        $empresaId = $filtros['empresa_id'] !== '' ? (int) $filtros['empresa_id'] : null;
        $inicioResumen = $filtros['fecha_inicio'] ?: now()->startOfMonth()->toDateString();
        $finResumen = $filtros['fecha_fin'] ?: now()->endOfMonth()->toDateString();

        $resumenManual = $this->finanzas->resumenManual($inicioResumen, $finResumen, $empresaId);
        $empresas = Empresa::orderBy('empresa')->get();
        $categorias = CategoriaFinanciera::activas()->orderBy('tipo')->orderBy('orden')->get();
        $nuevoTipo = $request->input('nuevo') === 'ingreso' ? 'ingreso' : ($request->input('nuevo') === 'egreso' ? 'egreso' : null);

        return view('admin.finanzas.movimientos', compact(
            'filtros',
            'resumenManual',
            'empresas',
            'categorias',
            'nuevoTipo'
        ));
    }

    private function filtrosManuales(Request $request): array
    {
        return [
            'fecha_inicio' => $request->input('fecha_inicio', now()->startOfMonth()->toDateString()),
            'fecha_fin' => $request->input('fecha_fin', now()->endOfMonth()->toDateString()),
            'empresa_id' => $request->filled('empresa_id') ? (string) $request->empresa_id : '',
            'tipo' => $request->filled('tipo') ? (string) $request->tipo : '',
            'categoria_id' => $request->filled('categoria_id') ? (string) $request->categoria_id : '',
            'estado_pago' => $request->filled('estado_pago') ? (string) $request->estado_pago : '',
            'buscar' => trim((string) $request->input('buscar', '')),
        ];
    }

    private function aplicarFiltrosManuales($query, Request $request): void
    {
        $f = $this->filtrosManuales($request);

        if ($f['fecha_inicio']) {
            $query->whereDate('movimientos_financieros.fecha', '>=', $f['fecha_inicio']);
        }
        if ($f['fecha_fin']) {
            $query->whereDate('movimientos_financieros.fecha', '<=', $f['fecha_fin']);
        }
        if ($f['empresa_id'] !== '') {
            $query->where('movimientos_financieros.empresa_id', (int) $f['empresa_id']);
        }
        if ($f['tipo'] !== '') {
            $query->where('movimientos_financieros.tipo', $f['tipo']);
        }
        if ($f['categoria_id'] !== '') {
            $query->where('movimientos_financieros.categoria_id', (int) $f['categoria_id']);
        }
        if ($f['estado_pago'] !== '') {
            $query->where('movimientos_financieros.estado_pago', $f['estado_pago']);
        }

        $texto = $f['buscar'] !== '' ? $f['buscar'] : trim((string) $request->input('search.value', ''));

        if ($texto !== '') {
            $query->where(function ($q) use ($texto) {
                $q->where('movimientos_financieros.concepto', 'like', "%{$texto}%")
                    ->orWhere('movimientos_financieros.numero_documento', 'like', "%{$texto}%")
                    ->orWhereHas('cliente', fn ($qq) => $qq->where('razon_social', 'like', "%{$texto}%"))
                    ->orWhereHas('proveedor', fn ($qq) => $qq->where('razon_social', 'like', "%{$texto}%"));
            });
        }
    }

    /**
     * Cuentas por cobrar: ventas al crédito + ingresos manuales pendientes.
     */
    public function cuentasPorCobrar(Request $request)
    {
        return $this->cuentas($request, 'ingreso');
    }

    /**
     * Cuentas por pagar: compras al crédito + gastos manuales pendientes.
     */
    public function cuentasPorPagar(Request $request)
    {
        return $this->cuentas($request, 'egreso');
    }

    private function cuentas(Request $request, string $tipo)
    {
        $empresaId = $request->filled('empresa_id') ? (int) $request->empresa_id : null;

        if ($request->ajax()) {
            if ($request->input('tabla') === 'creditos') {
                return $this->dataTableCreditos($tipo, $empresaId);
            }

            return $this->dataTableManualesPendientes($tipo, $empresaId);
        }

        $resumen = $this->finanzas->resumenCuentas($tipo, $empresaId);
        $empresas = Empresa::orderBy('empresa')->get();

        return view('admin.finanzas.cuentas', compact('tipo', 'empresaId', 'resumen', 'empresas'));
    }

    private function dataTableCreditos(string $tipo, ?int $empresaId)
    {
        $base = $tipo === 'ingreso' ? $this->finanzas->ventasQuery($empresaId) : $this->finanzas->comprasQuery($empresaId);

        $query = (clone $base)
            ->whereRaw("UPPER(TRIM(COALESCE(comprobantes.condicion_venta, ''))) = 'CREDITO'")
            ->leftJoinSub(
                DB::table('finanzas_pagos')
                    ->select('comprobante_id', DB::raw('SUM(monto) as pagado_total'))
                    ->where('tipo', $tipo)
                    ->whereNotNull('comprobante_id')
                    ->groupBy('comprobante_id'),
                'fp',
                fn ($join) => $join->on('fp.comprobante_id', '=', 'comprobantes.id')
            )
            ->whereRaw('comprobantes.total_a_pagar - COALESCE(fp.pagado_total, 0) > 0.009')
            ->with(['entidadComercial', 'empresa'])
            ->select([
                'comprobantes.*',
                DB::raw('COALESCE(fp.pagado_total, 0) as pagado_total'),
                DB::raw('comprobantes.total_a_pagar - COALESCE(fp.pagado_total, 0) as saldo_total'),
            ]);

        return DataTables::eloquent($query)
            ->editColumn('fecha_de_emision', fn ($c) => $c->fecha_de_emision ? $c->fecha_de_emision->format('Y-m-d') : '-')
            ->addColumn('documento', fn ($c) => $c->documentoFormateado())
            ->addColumn('entidad', fn ($c) => $c->entidadComercial->razon_social ?? '-')
            ->addColumn('empresa_nombre', fn ($c) => $c->empresa->empresa ?? '-')
            ->addColumn('total_fmt', fn ($c) => 'S/ '.number_format((float) $c->total_a_pagar, 2))
            ->addColumn('pagado_fmt', fn ($c) => 'S/ '.number_format((float) $c->pagado_total, 2))
            ->addColumn('saldo_fmt', fn ($c) => '<span class="font-weight-bold">S/ '.number_format((float) $c->saldo_total, 2).'</span>')
            ->addColumn('vencimiento', fn ($c) => $c->fecha_de_vencimiento ? $c->fecha_de_vencimiento->format('Y-m-d') : '-')
            ->addColumn('estado_badge', function ($c) use ($tipo) {
                $saldo = (float) $c->saldo_total;
                $pagado = (float) $c->pagado_total;
                $venc = $c->fecha_de_vencimiento ? $c->fecha_de_vencimiento->toDateString() : null;
                $estado = ($venc && $venc < now()->toDateString()) ? 'vencido' : ($pagado > 0 ? 'parcial' : 'pendiente');

                return $this->badgeEstado($estado);
            })
            ->addColumn('acciones', function ($c) use ($tipo) {
                $saldo = number_format((float) $c->saldo_total, 2, '.', '');

                return "<button class='btn btn-sm btn-success' onclick='abrirPagoComprobante({$c->id}, {$saldo}, \"{$tipo}\")' title='Registrar pago/cobro'><i class='fas fa-cash-register'></i> Registrar pago</button>";
            })
            ->rawColumns(['saldo_fmt', 'estado_badge', 'acciones'])
            ->make(true);
    }

    private function dataTableManualesPendientes(string $tipo, ?int $empresaId)
    {
        $query = MovimientoFinanciero::with(['empresa', 'categoria', 'cliente', 'proveedor'])
            ->whereNull('movimientos_financieros.comprobante_id')
            ->where('movimientos_financieros.tipo', $tipo)
            ->whereIn('movimientos_financieros.estado_pago', ['pendiente', 'parcial'])
            ->when($empresaId, fn ($q) => $q->where('movimientos_financieros.empresa_id', $empresaId))
            ->select('movimientos_financieros.*');

        return DataTables::eloquent($query)
            ->editColumn('fecha', fn ($m) => $m->fecha ? $m->fecha->format('Y-m-d') : '-')
            ->addColumn('entidad', fn ($m) => $m->entidad->razon_social ?? '-')
            ->addColumn('empresa_nombre', fn ($m) => $m->empresa->empresa ?? '-')
            ->addColumn('total_fmt', fn ($m) => 'S/ '.number_format((float) $m->monto, 2))
            ->addColumn('pagado_fmt', fn ($m) => 'S/ '.number_format((float) $m->monto_pagado, 2))
            ->addColumn('saldo_fmt', fn ($m) => '<span class="font-weight-bold">S/ '.number_format((float) $m->monto_pendiente, 2).'</span>')
            ->addColumn('vencimiento', fn ($m) => $m->fecha_vencimiento ? $m->fecha_vencimiento->format('Y-m-d') : '-')
            ->addColumn('estado_badge', function ($m) {
                $estado = $m->fecha_vencimiento && $m->fecha_vencimiento->toDateString() < now()->toDateString()
                    ? 'vencido'
                    : $m->estado_pago;

                return $this->badgeEstado($estado);
            })
            ->addColumn('acciones', fn ($m) => "<button class='btn btn-sm btn-success' onclick='abrirPagoManual({$m->id})' title='Registrar pago/cobro'><i class='fas fa-check'></i> Registrar pago</button>")
            ->rawColumns(['saldo_fmt', 'estado_badge', 'acciones'])
            ->make(true);
    }

    private function badgeEstado(?string $estado): string
    {
        $map = [
            'pendiente' => 'warning',
            'parcial' => 'info',
            'pagado' => 'success',
            'vencido' => 'danger',
            'anulado' => 'dark',
        ];
        $clase = $map[$estado] ?? 'secondary';
        $texto = $estado === 'parcial' ? 'Parcial' : ($estado === 'vencido' ? 'Vencido' : ucfirst((string) $estado));

        return "<span class='badge badge-{$clase}'>{$texto}</span>";
    }

    /**
     * Resumen JSON de cuentas por cobrar/pagar (para actualizar tarjetas sin recargar).
     */
    public function resumenCuentas(Request $request)
    {
        $tipo = $request->get('tipo') === 'ingreso' ? 'ingreso' : 'egreso';
        $empresaId = $request->filled('empresa_id') ? (int) $request->empresa_id : null;

        return response()->json($this->finanzas->resumenCuentas($tipo, $empresaId));
    }

    /*
    |--------------------------------------------------------------------------
    | Movimientos manuales (gastos / otros ingresos)
    |--------------------------------------------------------------------------
    */

    private function validarMovimientoManual(Request $request): array
    {
        $data = $request->validate([
            'fecha' => 'required|date',
            'tipo' => 'required|in:ingreso,egreso',
            'empresa_id' => 'required|exists:empresas,id',
            'categoria_id' => 'required|exists:categorias_financieras,id',
            'subcategoria_id' => 'nullable|exists:subcategorias_financieras,id',
            'concepto' => 'required|string|max:255',
            'monto' => 'required|numeric|min:0.01',
            'estado_pago' => 'required|in:pendiente,pagado',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha',
            'metodo_pago' => 'nullable|in:'.self::METODOS_PAGO,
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

    private function datosMovimientoManual(array $data, ?string $fechaPago = null): array
    {
        $esPagado = $data['estado_pago'] === 'pagado';
        $metodo = $esPagado ? ($data['metodo_pago'] ?? 'efectivo') : null;

        return [
            'empresa_id' => $data['empresa_id'],
            'fecha' => $data['fecha'],
            'tipo' => $data['tipo'],
            'categoria_id' => $data['categoria_id'],
            'subcategoria_id' => $data['subcategoria_id'] ?? null,
            'concepto' => $data['concepto'],
            'monto' => $data['monto'],
            'estado_pago' => $data['estado_pago'],
            'fecha_vencimiento' => $data['fecha_vencimiento'] ?? null,
            'fecha_pago' => $esPagado ? ($fechaPago ?: $data['fecha']) : null,
            'metodo_pago' => $metodo,
            'numero_documento' => $data['numero_documento'] ?? null,
            'observaciones' => $data['observaciones'] ?? null,
            'monto_pagado' => $esPagado ? $data['monto'] : 0,
            'monto_pendiente' => $esPagado ? 0 : $data['monto'],
            'cliente_id' => $data['tipo'] === 'ingreso' ? ($data['entidad_id'] ?? null) : null,
            'proveedor_id' => $data['tipo'] === 'egreso' ? ($data['entidad_id'] ?? null) : null,
        ];
    }

    public function store(Request $request)
    {
        DB::beginTransaction();

        try {
            $data = $this->validarMovimientoManual($request);
            $movimiento = MovimientoFinanciero::create(array_merge(
                $this->datosMovimientoManual($data),
                ['usuario_id' => Auth::id() ?: 1]
            ));

            $this->crearAsientoMovimiento($movimiento);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento registrado correctamente.',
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

    public function update(Request $request, $id)
    {
        DB::beginTransaction();

        try {
            $movimiento = MovimientoFinanciero::whereNull('comprobante_id')->findOrFail($id);

            if ($movimiento->estado_pago === 'parcial') {
                throw ValidationException::withMessages([
                    'movimiento' => 'No se puede editar un movimiento que tiene pagos parciales.',
                ]);
            }
            if ($movimiento->estado_pago === 'anulado') {
                throw ValidationException::withMessages([
                    'movimiento' => 'El movimiento está anulado.',
                ]);
            }

            $data = $this->validarMovimientoManual($request);
            $movimiento->update($this->datosMovimientoManual($data, $request->input('fecha_pago')));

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

    public function showMovement($id)
    {
        $movimiento = MovimientoFinanciero::with(['empresa', 'categoria', 'subcategoria', 'cliente', 'proveedor', 'usuario'])
            ->whereNull('comprobante_id')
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
            'editable' => in_array($movimiento->estado_pago, ['pendiente', 'pagado'], true),
            'anulable' => $movimiento->estado_pago !== 'anulado',
        ]);
    }

    /**
     * Registrar pago/cobro (total o parcial) de un movimiento manual.
     */
    public function marcarPagado(Request $request, $id)
    {
        $request->validate([
            'fecha_pago' => 'nullable|date',
            'metodo_pago' => 'required|in:'.self::METODOS_PAGO,
            'monto_pago' => 'nullable|numeric|min:0.01',
        ]);

        DB::beginTransaction();

        try {
            $movimiento = MovimientoFinanciero::whereNull('comprobante_id')->lockForUpdate()->findOrFail($id);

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

            $this->registrarAsientoPago($movimiento, $monto, $request->metodo_pago);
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
     * Anular un movimiento manual (no se elimina: queda como historial).
     */
    public function anularMovimiento($id)
    {
        DB::beginTransaction();

        try {
            $movimiento = MovimientoFinanciero::whereNull('comprobante_id')->lockForUpdate()->findOrFail($id);

            if ($movimiento->estado_pago === 'anulado') {
                throw ValidationException::withMessages(['movimiento' => 'El movimiento ya está anulado.']);
            }

            $movimiento->update([
                'estado_pago' => 'anulado',
                'fecha_pago' => null,
                'metodo_pago' => null,
                'monto_pagado' => 0,
                'monto_pendiente' => 0,
            ]);

            $this->eliminarAsientosMovimiento((int) $movimiento->id);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Movimiento anulado correctamente.',
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al anular movimiento: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Registrar pago/cobro aplicado a un comprobante al crédito.
     */
    public function registrarPagoComprobante(Request $request, $id)
    {
        $request->validate([
            'monto' => 'required|numeric|min:0.01',
            'fecha' => 'required|date',
            'metodo_pago' => 'nullable|in:'.self::METODOS_PAGO,
            'observacion' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();

        try {
            $comprobante = Comprobante::lockForUpdate()->findOrFail($id);
            $esVenta = in_array((int) $comprobante->tipo_documento_id, [1, 3, 100], true);
            $esCompra = in_array((int) $comprobante->tipo_documento_id, [103, 104], true);

            if (! $esVenta && ! $esCompra) {
                throw ValidationException::withMessages(['comprobante' => 'El comprobante no es de venta ni de compra.']);
            }
            if ((int) $comprobante->anulado === 1 || (int) $comprobante->eliminado === 1) {
                throw ValidationException::withMessages(['comprobante' => 'El comprobante está anulado o eliminado.']);
            }
            if (strtoupper(trim((string) $comprobante->condicion_venta)) === 'TRASLADO'
                || ($esVenta && $comprobante->esVentaIntercompany())) {
                throw ValidationException::withMessages(['comprobante' => 'El comprobante no es financiero.']);
            }

            $tipo = $esVenta ? 'ingreso' : 'egreso';
            $pagado = (float) FinanzasPago::where('comprobante_id', $comprobante->id)->where('tipo', $tipo)->sum('monto');
            $saldo = round((float) $comprobante->total_a_pagar - $pagado, 2);

            if ($saldo <= 0.009) {
                throw ValidationException::withMessages(['monto' => 'El comprobante ya está pagado en su totalidad.']);
            }

            $monto = round((float) $request->monto, 2);

            if ($monto > $saldo + 0.0001) {
                throw ValidationException::withMessages([
                    'monto' => 'El monto supera el saldo pendiente (S/ '.number_format($saldo, 2).').',
                ]);
            }

            FinanzasPago::create([
                'empresa_id' => $comprobante->empresa_id,
                'comprobante_id' => $comprobante->id,
                'tipo' => $tipo,
                'monto' => $monto,
                'fecha' => $request->fecha,
                'metodo_pago' => $request->metodo_pago,
                'observacion' => $request->observacion,
                'usuario_id' => Auth::id(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pago registrado exitosamente.',
                'saldo_restante' => round($saldo - $monto, 2),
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

    /*
    |--------------------------------------------------------------------------
    | Reportes financieros (resultados mensuales)
    |--------------------------------------------------------------------------
    */

    public function reportes(Request $request)
    {
        $request->validate([
            'anio' => 'nullable|integer|min:2000|max:2100',
            'empresa_id' => 'nullable|integer',
        ]);

        $anio = (int) $request->input('anio', now()->year);
        $empresaId = $request->filled('empresa_id') ? (int) $request->empresa_id : null;

        $serie = $this->finanzas->serieMensual($anio, $empresaId);
        $totales = [
            'ventas' => round(array_sum(array_column($serie, 'ventas')), 2),
            'compras' => round(array_sum(array_column($serie, 'compras')), 2),
            'gastos' => round(array_sum(array_column($serie, 'gastos')), 2),
            'otros_ingresos' => round(array_sum(array_column($serie, 'otros_ingresos')), 2),
            'ingresos' => round(array_sum(array_column($serie, 'ingresos')), 2),
            'egresos' => round(array_sum(array_column($serie, 'egresos')), 2),
            'resultado' => round(array_sum(array_column($serie, 'resultado')), 2),
        ];
        $totales['margen'] = $totales['ingresos'] > 0
            ? round(($totales['resultado'] / $totales['ingresos']) * 100, 1)
            : 0.0;

        $gastosCategorias = $this->finanzas->gastosPorCategoria($anio.'-01-01', $anio.'-12-31', $empresaId);
        $empresas = Empresa::orderBy('empresa')->get();
        $anios = $this->finanzas->aniosDisponibles();

        return view('admin.finanzas.reportes', compact(
            'anio',
            'empresaId',
            'serie',
            'totales',
            'gastosCategorias',
            'empresas',
            'anios'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Catálogos auxiliares
    |--------------------------------------------------------------------------
    */

    public function getSubcategorias($categoriaId)
    {
        $subcategorias = SubcategoriaFinanciera::where('categoria_id', $categoriaId)
            ->where('activo', true)
            ->orderBy('orden')
            ->get();

        return response()->json($subcategorias);
    }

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

    /*
    |--------------------------------------------------------------------------
    | Asientos contables automáticos de movimientos manuales
    |--------------------------------------------------------------------------
    */

    private function crearAsientoMovimiento(MovimientoFinanciero $movimiento): void
    {
        if (! $movimiento->empresa_id) {
            throw new \RuntimeException('El movimiento no tiene empresa asignada.');
        }

        $this->eliminarAsientosMovimiento((int) $movimiento->id);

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
                ['cuenta_id_directo' => $cuentaDebe, 'debe' => $movimiento->monto, 'haber' => 0, 'nota' => $pendiente ? 'Cuentas por cobrar' : 'Ingreso a caja/bancos'],
                ['cuenta_id_directo' => $cuentaCategoriaId, 'debe' => 0, 'haber' => $movimiento->monto, 'nota' => $movimiento->concepto],
            ];
        } else {
            $cuentaHaber = $pendiente ? $this->cuentaIdPorCodigo('42') : $cuentaCaja;
            $detalles = [
                ['cuenta_id_directo' => $cuentaCategoriaId, 'debe' => $movimiento->monto, 'haber' => 0, 'nota' => $movimiento->concepto],
                ['cuenta_id_directo' => $cuentaHaber, 'debe' => 0, 'haber' => $movimiento->monto, 'nota' => $pendiente ? 'Cuentas por pagar' : 'Salida de caja/bancos'],
            ];
        }

        if (in_array(null, array_column($detalles, 'cuenta_id_directo'), true)) {
            throw new \RuntimeException('Falta configurar cuentas contables base (10/104/12/42).');
        }

        $this->accounting->createAsiento(
            $movimiento->empresa_id,
            $movimiento->fecha,
            ($movimiento->tipo === 'ingreso' ? 'Ingreso' : 'Gasto').' manual: '.$movimiento->concepto,
            $detalles,
            'Finanzas',
            $movimiento->id,
            null,
            $movimiento->usuario_id ?? Auth::id() ?? 1
        );
    }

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
            Auth::id() ?? 1
        );
    }

    private function eliminarAsientosMovimiento(int $movimientoId): void
    {
        $ids = ContAsiento::whereIn('referencia_tipo', ['Finanzas', 'FinanzasPago'])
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
}
