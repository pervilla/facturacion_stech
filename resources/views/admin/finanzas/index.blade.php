@extends('adminlte::page')

@section('title', 'Dashboard Financiero')

@section('content_header')
    <div class="row">
        <div class="col-sm-6">
            <h1><i class="fas fa-chart-line"></i> Dashboard Financiero</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Inicio</a></li>
                <li class="breadcrumb-item active">Finanzas</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
<!-- Resumen del Día -->
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>S/ {{ number_format($ingresosHoy, 2) }}</h3>
                <p>Ingresos Hoy</p>
            </div>
            <div class="icon">
                <i class="fas fa-arrow-up"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3>S/ {{ number_format($egresosHoy, 2) }}</h3>
                <p>Egresos Hoy</p>
            </div>
            <div class="icon">
                <i class="fas fa-arrow-down"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box {{ $balanceHoy >= 0 ? 'bg-info' : 'bg-warning' }}">
            <div class="inner">
                <h3>S/ {{ number_format($balanceHoy, 2) }}</h3>
                <p>Balance Hoy</p>
            </div>
            <div class="icon">
                <i class="fas fa-balance-scale"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3>{{ $cuentasPorPagar->count() }}</h3>
                <p>Pagos Urgentes</p>
            </div>
            <div class="icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
    </div>
</div>

<!-- Resumen del Mes -->
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-area"></i> Flujo de Caja - Últimos 30 Días
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <canvas id="flujoChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-calendar-month"></i> Resumen del Mes
                </h3>
            </div>
            <div class="card-body">
                <div class="info-box">
                    <span class="info-box-icon bg-success">
                        <i class="fas fa-plus"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Ingresos</span>
                        <span class="info-box-number">S/ {{ number_format($ingresosMes, 2) }}</span>
                    </div>
                </div>
                
                <div class="info-box">
                    <span class="info-box-icon bg-danger">
                        <i class="fas fa-minus"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Egresos</span>
                        <span class="info-box-number">S/ {{ number_format($egresosMes, 2) }}</span>
                    </div>
                </div>
                
                <div class="info-box">
                    <span class="info-box-icon {{ $balanceMes >= 0 ? 'bg-info' : 'bg-warning' }}">
                        <i class="fas fa-equals"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Balance</span>
                        <span class="info-box-number">S/ {{ number_format($balanceMes, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cuentas por Pagar y Cobrar -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-warning">
                <h3 class="card-title">
                    <i class="fas fa-file-invoice-dollar"></i> Cuentas por Pagar Urgentes
                </h3>
                <div class="card-tools">
                    <a href="/admin/finanzas/cuentas-por-pagar" class="btn btn-tool">
                        <i class="fas fa-external-link-alt"></i>
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                @if($cuentasPorPagar->count() > 0)
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Concepto</th>
                            <th>Vencimiento</th>
                            <th class="text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cuentasPorPagar as $cuenta)
                        <tr>
                            <td>{{ Str::limit($cuenta->concepto, 30) }}</td>
                            <td>
                                <span class="badge {{ $cuenta->es_vencido ? 'badge-danger' : 'badge-warning' }}">
                                    {{ $cuenta->fecha_vencimiento->format('d/m/Y') }}
                                </span>
                            </td>
                            <td class="text-right">S/ {{ number_format($cuenta->monto_pendiente, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <div class="text-center py-4">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <p class="text-muted">No hay pagos urgentes</p>
                </div>
                @endif
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-info">
                <h3 class="card-title">
                    <i class="fas fa-hand-holding-usd"></i> Cuentas por Cobrar
                </h3>
                <div class="card-tools">
                    <a href="/admin/finanzas/cuentas-por-cobrar" class="btn btn-tool">
                        <i class="fas fa-external-link-alt"></i>
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                @if($cuentasPorCobrar->count() > 0)
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Vencimiento</th>
                            <th class="text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cuentasPorCobrar as $cuenta)
                        <tr>
                            <td>{{ $cuenta->cliente->cli_nombre ?? 'Cliente General' }}</td>
                            <td>
                                @if($cuenta->fecha_vencimiento)
                                <span class="badge {{ $cuenta->es_vencido ? 'badge-danger' : 'badge-info' }}">
                                    {{ $cuenta->fecha_vencimiento->format('d/m/Y') }}
                                </span>
                                @else
                                <span class="badge badge-secondary">Sin fecha</span>
                                @endif
                            </td>
                            <td class="text-right">S/ {{ number_format($cuenta->monto_pendiente, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <div class="text-center py-4">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <p class="text-muted">No hay cuentas por cobrar</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Gastos por Categoría -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-pie"></i> Gastos por Categoría - Este Mes
                </h3>
            </div>
            <div class="card-body">
                <canvas id="gastosChart" height="80"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Acciones Rápidas -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-bolt"></i> Acciones Rápidas
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <a href="/admin/finanzas/movimientos" class="btn btn-primary btn-block">
                            <i class="fas fa-list"></i> Ver Movimientos
                        </a>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-success btn-block" onclick="nuevoIngreso()">
                            <i class="fas fa-plus"></i> Registrar Ingreso
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-danger btn-block" onclick="nuevoEgreso()">
                            <i class="fas fa-minus"></i> Registrar Gasto
                        </button>
                    </div>
                    <div class="col-md-3">
                        <a href="/admin/finanzas/reportes" class="btn btn-info btn-block">
                            <i class="fas fa-chart-bar"></i> Reportes
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
.info-box {
    margin-bottom: 15px;
}
.small-box .inner h3 {
    font-size: 1.8rem;
}
</style>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Datos para el gráfico de flujo de caja
const flujoData = @json($flujoUltimos30Dias);

// Gráfico de flujo de caja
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
            tension: 0.1
        }, {
            label: 'Egresos',
            data: flujoData.map(d => d.egresos),
            borderColor: '#dc3545',
            backgroundColor: 'rgba(220, 53, 69, 0.1)',
            tension: 0.1
        }, {
            label: 'Balance',
            data: flujoData.map(d => d.balance),
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'S/ ' + value.toLocaleString();
                    }
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': S/ ' + context.parsed.y.toLocaleString();
                    }
                }
            }
        }
    }
});

// Gráfico de gastos por categoría
const gastosData = @json($gastosPorCategoria);
const gastosCtx = document.getElementById('gastosChart').getContext('2d');
new Chart(gastosCtx, {
    type: 'doughnut',
    data: {
        labels: gastosData.map(g => g.nombre),
        datasets: [{
            data: gastosData.map(g => g.total),
            backgroundColor: gastosData.map(g => g.color)
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                        return context.label + ': S/ ' + context.parsed.toLocaleString() + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});

// Funciones para acciones rápidas
function nuevoIngreso() {
    // Implementar modal para nuevo ingreso
    alert('Función en desarrollo: Nuevo Ingreso');
}

function nuevoEgreso() {
    // Implementar modal para nuevo egreso
    alert('Función en desarrollo: Nuevo Egreso');
}
</script>
@stop
