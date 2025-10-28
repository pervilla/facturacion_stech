@extends('adminlte::page')

@section('title', 'Dashboard E-commerce')

@section('content_header')
    <h1>Dashboard E-commerce</h1>
@stop

@section('content')
<div class="row">
    <!-- Estadísticas principales -->
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $estadisticas['pedidos_hoy'] }}</h3>
                <p>Pedidos Hoy</p>
            </div>
            <div class="icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>S/ {{ number_format($estadisticas['ventas_hoy'], 2) }}</h3>
                <p>Ventas Hoy</p>
            </div>
            <div class="icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $estadisticas['pendientes'] }}</h3>
                <p>Pedidos Pendientes</p>
            </div>
            <div class="icon">
                <i class="fas fa-clock"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3>{{ $estadisticas['pagos_pendientes'] }}</h3>
                <p>Pagos Pendientes</p>
            </div>
            <div class="icon">
                <i class="fas fa-credit-card"></i>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Gráfico de ventas -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Ventas de los Últimos 7 Días</h3>
            </div>
            <div class="card-body">
                <canvas id="ventasChart" style="height: 300px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Estados de pedidos -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Estados de Pedidos</h3>
            </div>
            <div class="card-body">
                <canvas id="estadosChart" style="height: 300px;"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Pedidos recientes -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Pedidos Recientes</h3>
                <div class="card-tools">
                    <a href="{{ route('admin.ecommerce.pedidos.index') }}" class="btn btn-primary btn-sm">
                        Ver Todos
                    </a>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pedidosRecientes as $pedido)
                        <tr>
                            <td>
                                <strong>#{{ $pedido->numero_pedido }}</strong>
                            </td>
                            <td>
                                {{ $pedido->cliente_nombre }}
                                <br>
                                <small class="text-muted">{{ $pedido->cliente_email }}</small>
                            </td>
                            <td>
                                <strong>S/ {{ number_format($pedido->total, 2) }}</strong>
                            </td>
                            <td>
                                @switch($pedido->estado)
                                    @case('pendiente')
                                        <span class="badge bg-warning">Pendiente</span>
                                        @break
                                    @case('confirmado')
                                        <span class="badge bg-info">Confirmado</span>
                                        @break
                                    @case('preparando')
                                        <span class="badge bg-primary">Preparando</span>
                                        @break
                                    @case('enviado')
                                        <span class="badge bg-secondary">Enviado</span>
                                        @break
                                    @case('entregado')
                                        <span class="badge bg-success">Entregado</span>
                                        @break
                                    @case('cancelado')
                                        <span class="badge bg-danger">Cancelado</span>
                                        @break
                                @endswitch
                            </td>
                            <td>
                                {{ $pedido->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td>
                                <a href="{{ route('admin.ecommerce.pedidos.show', $pedido->id) }}" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Métodos de pago -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Métodos de Pago</h3>
            </div>
            <div class="card-body">
                @foreach($metodosPago as $metodo)
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>
                        @switch($metodo->metodo_pago)
                            @case('yape')
                                <i class="fas fa-mobile-alt text-purple"></i> Yape
                                @break
                            @case('plin')
                                <i class="fas fa-mobile-alt text-info"></i> Plin
                                @break
                            @case('transferencia')
                                <i class="fas fa-university text-primary"></i> Transferencia
                                @break
                            @case('deposito')
                                <i class="fas fa-money-bill-wave text-success"></i> Depósito
                                @break
                        @endswitch
                    </span>
                    <span class="badge bg-secondary">{{ $metodo->total }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Estadísticas del mes -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Resumen del Mes</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <div class="border-right">
                            <h4 class="text-primary">{{ $estadisticas['pedidos_mes'] }}</h4>
                            <p class="text-muted">Pedidos del Mes</p>
                        </div>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="border-right">
                            <h4 class="text-success">S/ {{ number_format($estadisticas['ventas_mes'], 2) }}</h4>
                            <p class="text-muted">Ventas del Mes</p>
                        </div>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="border-right">
                            <h4 class="text-info">{{ $estadisticas['confirmados'] }}</h4>
                            <p class="text-muted">Pedidos Confirmados</p>
                        </div>
                    </div>
                    <div class="col-md-3 text-center">
                        <h4 class="text-warning">{{ $estadisticas['entregados'] }}</h4>
                        <p class="text-muted">Pedidos Entregados</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
.text-purple {
    color: #6f42c1 !important;
}
.border-right {
    border-right: 1px solid #dee2e6;
}
</style>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Gráfico de ventas
const ventasCtx = document.getElementById('ventasChart').getContext('2d');
const ventasChart = new Chart(ventasCtx, {
    type: 'line',
    data: {
        labels: {!! json_encode(array_column($ventasPorDia, 'fecha')) !!},
        datasets: [{
            label: 'Ventas (S/)',
            data: {!! json_encode(array_column($ventasPorDia, 'ventas')) !!},
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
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
                        return 'S/ ' + value.toFixed(2);
                    }
                }
            }
        }
    }
});

// Gráfico de estados
const estadosCtx = document.getElementById('estadosChart').getContext('2d');
const estadosChart = new Chart(estadosCtx, {
    type: 'doughnut',
    data: {
        labels: ['Pendientes', 'Confirmados', 'Enviados', 'Entregados'],
        datasets: [{
            data: [
                {{ $estadisticas['pendientes'] }},
                {{ $estadisticas['confirmados'] }},
                {{ $estadisticas['enviados'] }},
                {{ $estadisticas['entregados'] }}
            ],
            backgroundColor: [
                '#ffc107',
                '#17a2b8',
                '#6c757d',
                '#28a745'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>
@stop
