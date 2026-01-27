@extends('adminlte::page')

@section('title', 'Control Center Financiero')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-chart-line text-primary"></i> Control Center Financiero</h1>
        <div class="btn-group">
            <a href="{{ route('admin.gastos.rapido') }}" class="btn btn-danger mr-2">
                <i class="fas fa-bolt"></i> REGISTRAR GASTO
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Imprimir
            </button>
        </div>
    </div>
@stop

@section('content')
    <div class="container-fluid">
        {{-- Filtros Superiores --}}
        <div class="card card-outline card-primary shadow-sm">
            <div class="card-body py-2">
                <form action="{{ route('admin.finanzas') }}" method="GET" class="row align-items-end">
                    <div class="col-md-3">
                        <label class="small text-muted mb-1">Desde</label>
                        <input type="date" name="fecha_inicio" class="form-control form-control-sm"
                            value="{{ $fechaInicio }}">
                    </div>
                    <div class="col-md-3">
                        <label class="small text-muted mb-1">Hasta</label>
                        <input type="date" name="fecha_fin" class="form-control form-control-sm"
                            value="{{ $fechaFin }}">
                    </div>
                    <div class="col-md-4">
                        <label class="small text-muted mb-1">Unidad de Negocio / Partner</label>
                        <select name="empresa_id" class="form-control form-control-sm">
                            <option value="">-- Consolidado (Todas) --</option>
                            @foreach ($empresas as $emp)
                                <option value="{{ $emp->id }}" {{ $empresaId == $emp->id ? 'selected' : '' }}>
                                    {{ $emp->empresa }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success btn-sm btn-block">
                            <i class="fas fa-sync"></i> Actualizar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Métricas de Resultados (P&L) - ESTRATÉGICO --}}
        <h5 class="mb-3 text-muted"><i class="fas fa-chess-king"></i> Visión Estratégica (Resultados)</h5>
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-info elevation-2">
                    <div class="inner">
                        <h3>S/ {{ number_format($plData['ingresos'], 2) }}</h3>
                        <p>Ventas Totales (P&L)</p>
                    </div>
                    <div class="icon"><i class="fas fa-shopping-bag"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-warning elevation-2">
                    <div class="inner">
                        <h3>S/ {{ number_format($plData['costos_produccion'], 2) }}</h3>
                        <p>Costos Operativos</p>
                    </div>
                    <div class="icon"><i class="fas fa-industry"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-danger elevation-2">
                    <div class="inner">
                        <h3>S/ {{ number_format($plData['gastos_personal'] + $plData['gastos_administrativos'], 2) }}</h3>
                        <p>Gastos Fijos / Personal</p>
                    </div>
                    <div class="icon"><i class="fas fa-users-cog"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div
                    class="small-box {{ $plData['utilidad'] >= 0 ? 'bg-gradient-success' : 'bg-gradient-maroon' }} elevation-2">
                    <div class="inner">
                        <h3>S/ {{ number_format($plData['utilidad'], 2) }}</h3>
                        <p>Utilidad Operativa Real</p>
                    </div>
                    <div class="icon"><i class="fas fa-chart-line"></i></div>
                </div>
            </div>
        </div>

        <div class="row">
            {{-- Gráfico Flujo de Caja --}}
            <div class="col-md-8">
                <div class="card elevation-2">
                    <div class="card-header border-0 bg-white">
                        <h3 class="card-title text-bold"><i class="fas fa-money-bill-wave text-success"></i> Flujo de Caja
                            (Caja Real)</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="flujoChart" style="height: 250px;"></canvas>
                    </div>
                </div>
            </div>

            {{-- Resumen de Saldos Hoy --}}
            <div class="col-md-4">
                <div class="card elevation-2 bg-white">
                    <div class="card-header border-0">
                        <h3 class="card-title text-bold"><i class="fas fa-hourglass-half"></i> Balance del Día (Caja)</h3>
                    </div>
                    <div class="card-body text-center py-2">
                        <div class="row border-bottom pb-2 mb-2">
                            <div class="col-6 text-muted">Ingresos Hoy</div>
                            <div class="col-6 text-success text-bold">S/ {{ number_format($ingresosHoy, 2) }}</div>
                        </div>
                        <div class="row border-bottom pb-2 mb-2">
                            <div class="col-6 text-muted">Egresos Hoy</div>
                            <div class="col-6 text-danger text-bold">S/ {{ number_format($egresosHoy, 2) }}</div>
                        </div>
                        <div class="row pt-2">
                            <div class="col-6 text-muted">Balance Hoy</div>
                            <div class="col-6 text-primary h4 mb-0">S/ {{ number_format($balanceHoy, 2) }}</div>
                        </div>
                        <hr>
                        <div class="small text-muted mb-3">Resumen Consolidado del Periodo</div>
                        <div class="progress progress-sm mb-2">
                            @php $balPercent = $ingresosMes > 0 ? ($egresosMes / $ingresosMes) * 100 : 0; @endphp
                            <div class="progress-bar bg-danger" style="width: {{ min(100, $balPercent) }}%"></div>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span>Egresos: {{ number_format($balPercent, 1) }}%</span>
                            <span>Total Ingreso: S/ {{ number_format($ingresosMes, 0) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            {{-- Cuentas Pendientes --}}
            <div class="col-md-6">
                <div class="card card-outline card-warning elevation-2">
                    <div class="card-header">
                        <h3 class="card-title text-bold">Cuentas por Pagar (Próx. 7 días)</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-valign-middle">
                            <tbody>
                                @forelse($cuentasPorPagar as $c)
                                    <tr>
                                        <td>{{ $c->concepto }}</td>
                                        <td class="text-right text-danger text-bold">S/
                                            {{ number_format($c->monto_pendiente, 2) }}</td>
                                        <td class="text-right"><span
                                                class="badge badge-warning">{{ $c->fecha_vencimiento->format('d/m') }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">No hay deudas próximas</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Distribución por Unidades --}}
            <div class="col-md-6">
                <div class="card card-outline card-info elevation-2">
                    <div class="card-header">
                        <h3 class="card-title text-bold">Ventas por Unidad de Negocio</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="unidadesChart" style="height: 180px;"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        $(function() {
            // Chart 1: Flujo de Caja
            const flujoData = @json($flujoUltimos30Dias);
            const flujoCtx = document.getElementById('flujoChart').getContext('2d');
            new Chart(flujoCtx, {
                type: 'line',
                data: {
                    labels: flujoData.map(d => d.fecha_formateada),
                    datasets: [{
                        label: 'Ingresos',
                        data: flujoData.map(d => d.ingresos),
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        fill: true,
                        tension: 0.3
                    }, {
                        label: 'Egresos',
                        data: flujoData.map(d => d.egresos),
                        borderColor: '#dc3545',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // Chart 2: Unidades
            const unidadesData = @json($chartPLVentas);
            const unidadesCtx = document.getElementById('unidadesChart').getContext('2d');
            new Chart(unidadesCtx, {
                type: 'bar',
                data: {
                    labels: unidadesData.map(d => d.empresa),
                    datasets: [{
                        label: 'Ventas (S/)',
                        data: unidadesData.map(d => d.ventas),
                        backgroundColor: '#17a2b8',
                        borderRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        });
    </script>
@stop

@section('css')
    <style>
        .small-box h3 {
            font-size: 1.6rem;
            font-weight: 700;
        }

        .card-title {
            font-size: 1.1rem;
        }

        .bg-gradient-info {
            background: linear-gradient(45deg, #17a2b8, #20c997) !important;
            color: white !important;
        }

        .bg-gradient-success {
            background: linear-gradient(45deg, #28a745, #85cf4c) !important;
            color: white !important;
        }

        .bg-gradient-warning {
            background: linear-gradient(45deg, #ffc107, #ff9800) !important;
            color: white !important;
        }

        .bg-gradient-danger {
            background: linear-gradient(45deg, #dc3545, #f44336) !important;
            color: white !important;
        }

        .bg-gradient-maroon {
            background: linear-gradient(45deg, #d81b60, #e91e63) !important;
            color: white !important;
        }

        @media print {

            .card-outline,
            .btn,
            form,
            footer {
                display: none !important;
            }

            .content-wrapper {
                background: white !important;
            }
        }
    </style>
@stop
