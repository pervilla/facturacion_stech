@extends('adminlte::page')

@section('title', 'Resumen Financiero')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-0"><i class="fas fa-chart-pie"></i> Resumen Financiero</h1>
            <small class="text-muted">Ventas y compras tomadas directamente de tus comprobantes, sin duplicar información.</small>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('admin.finanzas.movimientos', ['nuevo' => 'egreso']) }}" class="btn btn-danger btn-sm">
                <i class="fas fa-minus-circle"></i> Registrar gasto
            </a>
            <a href="{{ route('admin.finanzas.reportes') }}" class="btn btn-outline-info btn-sm">
                <i class="fas fa-chart-bar"></i> Reportes
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body py-2">
            <form action="{{ route('admin.finanzas') }}" method="GET" class="row align-items-end">
                <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Desde</label>
                    <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="{{ $fechaInicio }}" required>
                </div>
                <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Hasta</label>
                    <input type="date" name="fecha_fin" class="form-control form-control-sm" value="{{ $fechaFin }}" required>
                </div>
                <div class="col-lg-4 col-md-4 col-sm-12 mb-2">
                    <label class="small text-muted mb-1">Empresa</label>
                    <select name="empresa_id" class="form-control form-control-sm">
                        <option value="">Todas las empresas (consolidado)</option>
                        @foreach ($empresas as $emp)
                            <option value="{{ $emp->id }}" {{ (string) $empresaId === (string) $emp->id ? 'selected' : '' }}>
                                {{ $emp->empresa }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-12 mb-2">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">
                        <i class="fas fa-sync-alt"></i> Actualizar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>S/ {{ number_format($resumen['ventas'], 2) }}</h3>
                    <p>
                        Ventas del periodo
                        <span class="d-block small">{{ $resumen['cantidad_ventas'] }} comprobante(s) · Prom. S/ {{ number_format($resumen['promedio_venta'], 2) }}</span>
                    </p>
                </div>
                <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
                <a href="{{ route('admin.finanzas.ventas', ['fecha_desde' => $fechaInicio, 'fecha_fin' => $fechaFin, 'empresa_id' => $empresaId]) }}" class="small-box-footer">
                    Ver ventas <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>S/ {{ number_format($resumen['compras'], 2) }}</h3>
                    <p>
                        Compras del periodo
                        <span class="d-block small">{{ $resumen['cantidad_compras'] }} compra(s)</span>
                    </p>
                </div>
                <div class="icon"><i class="fas fa-shopping-cart"></i></div>
                <a href="{{ route('admin.finanzas.compras', ['fecha_desde' => $fechaInicio, 'fecha_fin' => $fechaFin, 'empresa_id' => $empresaId]) }}" class="small-box-footer">
                    Ver compras <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>S/ {{ number_format($resumen['gastos'], 2) }}</h3>
                    <p>
                        Gastos manuales
                        <span class="d-block small">{{ $resumen['cantidad_gastos'] }} movimiento(s) · Otros ingresos: S/ {{ number_format($resumen['otros_ingresos'], 2) }}</span>
                    </p>
                </div>
                <div class="icon"><i class="fas fa-receipt"></i></div>
                <a href="{{ route('admin.finanzas.movimientos', ['fecha_inicio' => $fechaInicio, 'fecha_fin' => $fechaFin, 'empresa_id' => $empresaId, 'tipo' => 'egreso']) }}" class="small-box-footer">
                    Ver gastos <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box {{ $resumen['resultado'] >= 0 ? 'bg-info' : 'bg-maroon' }}">
                <div class="inner">
                    <h3>S/ {{ number_format($resumen['resultado'], 2) }}</h3>
                    <p>
                        Resultado del periodo
                        <span class="d-block small">Margen {{ number_format($resumen['margen'], 1) }}% · Egresos totales S/ {{ number_format($resumen['egresos'], 2) }}</span>
                    </p>
                </div>
                <div class="icon"><i class="fas fa-chart-line"></i></div>
                <span class="small-box-footer">Ingresos totales: S/ {{ number_format($resumen['ingresos'], 2) }}</span>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-chart-bar"></i> Ingresos vs. egresos (últimos 6 meses)</h3>
                </div>
                <div class="card-body">
                    <canvas id="chartMeses" style="height: 280px; max-height: 280px;"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-outline card-info h-100">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-hand-holding-usd"></i> Cuentas pendientes</h3>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="text-success">Por cobrar</strong>
                            <span class="h5 mb-0">S/ {{ number_format($porCobrar['total_pendiente'], 2) }}</span>
                        </div>
                        <small class="text-muted d-block">Vencido: S/ {{ number_format($porCobrar['total_vencido'], 2) }} · Próx. 7 días: S/ {{ number_format($porCobrar['total_proximo'], 2) }}</small>
                        <a href="{{ route('admin.finanzas.cuentas-por-cobrar', ['empresa_id' => $empresaId]) }}" class="btn btn-sm btn-outline-success mt-2">
                            Ver cuentas por cobrar
                        </a>
                    </div>
                    <hr>
                    <div>
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="text-danger">Por pagar</strong>
                            <span class="h5 mb-0">S/ {{ number_format($porPagar['total_pendiente'], 2) }}</span>
                        </div>
                        <small class="text-muted d-block">Vencido: S/ {{ number_format($porPagar['total_vencido'], 2) }} · Próx. 7 días: S/ {{ number_format($porPagar['total_proximo'], 2) }}</small>
                        <a href="{{ route('admin.finanzas.cuentas-por-pagar', ['empresa_id' => $empresaId]) }}" class="btn btn-sm btn-outline-danger mt-2">
                            Ver cuentas por pagar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5">
            <div class="card card-outline card-warning h-100">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-chart-pie"></i> Egresos por categoría</h3>
                </div>
                <div class="card-body">
                    @if (count($gastosCategorias) > 0)
                        <canvas id="chartGastos" style="height: 260px; max-height: 260px;"></canvas>
                    @else
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-inbox fa-2x mb-2"></i>
                            <p class="mb-0">Sin compras ni gastos registrados en el periodo.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card card-outline card-secondary h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><i class="fas fa-list"></i> Últimos movimientos</h3>
                    <a href="{{ route('admin.finanzas.movimientos') }}" class="small">Ver todos</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Descripción</th>
                                    <th>Entidad</th>
                                    <th class="text-right">Monto</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($ultimosMovimientos as $mov)
                                    <tr>
                                        <td>{{ $mov['fecha'] ?? '-' }}</td>
                                        <td><span class="badge badge-{{ $mov['color'] }}">{{ $mov['tipo'] }}</span></td>
                                        <td>{{ $mov['descripcion'] }}</td>
                                        <td>{{ $mov['entidad'] }}</td>
                                        <td class="text-right {{ $mov['signo'] === '+' ? 'text-success' : 'text-danger' }}">
                                            {{ $mov['signo'] }} S/ {{ number_format($mov['monto'], 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No hay movimientos registrados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-secondary">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap align-items-center">
                <span class="text-muted small mr-3 mb-1">Acciones rápidas:</span>
                <a href="{{ url('admin/vender') }}" class="btn btn-sm btn-outline-success mr-2 mb-1"><i class="fas fa-cash-register"></i> Nueva venta</a>
                <a href="{{ route('admin.compras.create') }}" class="btn btn-sm btn-outline-warning mr-2 mb-1"><i class="fas fa-cart-plus"></i> Nueva compra</a>
                <a href="{{ route('admin.finanzas.movimientos', ['nuevo' => 'egreso']) }}" class="btn btn-sm btn-outline-danger mr-2 mb-1"><i class="fas fa-receipt"></i> Registrar gasto</a>
                <a href="{{ route('admin.finanzas.movimientos', ['nuevo' => 'ingreso']) }}" class="btn btn-sm btn-outline-info mr-2 mb-1"><i class="fas fa-plus-circle"></i> Otro ingreso</a>
                <a href="{{ route('admin.finanzas.ventas') }}" class="btn btn-sm btn-outline-secondary mr-2 mb-1"><i class="fas fa-file-invoice-dollar"></i> Ventas</a>
                <a href="{{ route('admin.finanzas.compras') }}" class="btn btn-sm btn-outline-secondary mb-1"><i class="fas fa-shopping-cart"></i> Compras</a>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .small-box h3 { font-size: 1.55rem; }
        .small-box p { min-height: 2.6rem; }
    </style>
@stop

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const serieMeses = @json($serieMeses);
        const gastosCategorias = @json($gastosCategorias);

        document.addEventListener('DOMContentLoaded', function () {
            const ctxMeses = document.getElementById('chartMeses');
            if (ctxMeses) {
                new Chart(ctxMeses.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: serieMeses.map(d => d.label),
                        datasets: [
                            {
                                label: 'Ingresos',
                                data: serieMeses.map(d => d.ingresos),
                                backgroundColor: 'rgba(40, 167, 69, .75)',
                                borderColor: '#28a745',
                                borderWidth: 1
                            },
                            {
                                label: 'Egresos',
                                data: serieMeses.map(d => d.egresos),
                                backgroundColor: 'rgba(220, 53, 69, .70)',
                                borderColor: '#dc3545',
                                borderWidth: 1
                            },
                            {
                                label: 'Resultado',
                                data: serieMeses.map(d => d.resultado),
                                type: 'line',
                                borderColor: '#007bff',
                                backgroundColor: 'rgba(0, 123, 255, .10)',
                                tension: .25,
                                pointRadius: 3
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: { y: { beginAtZero: true } }
                    }
                });
            }

            const ctxGastos = document.getElementById('chartGastos');
            if (ctxGastos && gastosCategorias.length > 0) {
                new Chart(ctxGastos.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: gastosCategorias.map(d => d.nombre),
                        datasets: [{
                            data: gastosCategorias.map(d => d.total),
                            backgroundColor: gastosCategorias.map((d, i) => d.color || ['#17a2b8', '#ffc107', '#6f42c1', '#dc3545', '#28a745'][i % 5])
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                        }
                    }
                });
            }
        });
    </script>
@stop
