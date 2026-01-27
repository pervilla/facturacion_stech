@extends('adminlte::page')

@section('title', 'Reporte P&L Consolidado')

@section('content_header')
    <div class="d-flex justify-content-between">
        <h1>Dashboard de Resultados (P&L)</h1>
        <div class="btn-group">
            <a href="{{ route('admin.gastos.rapido') }}" class="btn btn-danger">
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
        {{-- Filtros --}}
        <div class="card card-outline card-primary">
            <div class="card-body">
                <form action="{{ route('admin.reportes.consolidado') }}" method="GET" class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Desde</label>
                            <input type="date" name="fecha_inicio" class="form-control" value="{{ $fechaInicio }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Hasta</label>
                            <input type="date" name="fecha_fin" class="form-control" value="{{ $fechaFin }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Empresa / Partner</label>
                            <select name="empresa_id" class="form-control select2">
                                <option value="">-- Consolidado (Todas) --</option>
                                @foreach ($empresas as $emp)
                                    <option value="{{ $emp->id }}" {{ $empresaId == $emp->id ? 'selected' : '' }}>
                                        {{ $emp->empresa }} ({{ $emp->ruc }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2 mt-4">
                        <button type="submit" class="btn btn-block btn-success">
                            <i class="fas fa-sync"></i> Actualizar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Resumen High-Level --}}
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3>S/ {{ number_format($data['ingresos'], 2) }}</h3>
                        <p>Ingresos Operativos</p>
                    </div>
                    <div class="icon"><i class="fas fa-shopping-cart"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3>S/ {{ number_format($data['costos_produccion'], 2) }}</h3>
                        <p>Costos de Producción / Insumos</p>
                    </div>
                    <div class="icon"><i class="fas fa-industry"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3>S/ {{ number_format($data['gastos_personal'] + $data['gastos_administrativos'], 2) }}</h3>
                        <p>Gastos Administrativos / Personal</p>
                    </div>
                    <div class="icon"><i class="fas fa-users-cog"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box {{ $data['utilidad'] >= 0 ? 'bg-success' : 'bg-maroon' }}">
                    <div class="inner">
                        <h3>S/ {{ number_format($data['utilidad'], 2) }}</h3>
                        <p>Utilidad Operativa Real</p>
                    </div>
                    <div class="icon"><i class="fas fa-chart-line"></i></div>
                </div>
            </div>
        </div>

        <div class="row">
            {{-- Gráfico comparativo por Empresa --}}
            <div class="col-md-7">
                <div class="card card-dark">
                    <div class="card-header border-0">
                        <h3 class="card-title">Distribución de Ventas por Socio/Sede</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="salesChart" style="height: 300px;"></canvas>
                    </div>
                </div>
            </div>

            {{-- Desglose de Gastos --}}
            <div class="col-md-5">
                <div class="card card-secondary">
                    <div class="card-header border-0">
                        <h3 class="card-title">Estructura de Gastos</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="expenseStructure" style="height: 300px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabla de Detalle --}}
        <div class="row">
            <div class="col-12">
                <div class="card elevation-2">
                    <div class="card-header bg-primary">
                        <h3 class="card-title">Detalle del Estado de Resultados</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Concepto</th>
                                    <th class="text-right">Monto (S/)</th>
                                    <th class="text-center">% sobre Ventas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><i class="fas fa-plus-circle text-success"></i> <strong>INGRESOS BRUTOS</strong>
                                    </td>
                                    <td class="text-right"><strong>{{ number_format($data['ingresos'], 2) }}</strong></td>
                                    <td class="text-center">100%</td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-minus-circle text-danger"></i> Costo de Insumos / Producción</td>
                                    <td class="text-right">{{ number_format($data['costos_produccion'], 2) }}</td>
                                    <td class="text-center">
                                        {{ $data['ingresos'] > 0 ? round(($data['costos_produccion'] / $data['ingresos']) * 100, 1) : 0 }}%
                                    </td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-minus-circle text-danger"></i> Gastos de Personal (Sueldos)</td>
                                    <td class="text-right">{{ number_format($data['gastos_personal'], 2) }}</td>
                                    <td class="text-center">
                                        {{ $data['ingresos'] > 0 ? round(($data['gastos_personal'] / $data['ingresos']) * 100, 1) : 0 }}%
                                    </td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-minus-circle text-danger"></i> Gastos por Servicios (Luz, Alquiler,
                                        Otros)</td>
                                    <td class="text-right">{{ number_format($data['gastos_administrativos'], 2) }}</td>
                                    <td class="text-center">
                                        {{ $data['ingresos'] > 0 ? round(($data['gastos_administrativos'] / $data['ingresos']) * 100, 1) : 0 }}%
                                    </td>
                                </tr>
                                <tr class="bg-gray-light">
                                    <td><strong>UTILIDAD OPERATIVA</strong></td>
                                    <td
                                        class="text-right text-bold {{ $data['utilidad'] >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($data['utilidad'], 2) }}
                                    </td>
                                    <td class="text-center text-bold">
                                        {{ $data['ingresos'] > 0 ? round(($data['utilidad'] / $data['ingresos']) * 100, 1) : 0 }}%
                                    </td>
                                </tr>
                            </tbody>
                        </table>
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
            // Chart 1: Sales by Entity
            const salesCtx = document.getElementById('salesChart').getContext('2d');
            const salesData = @json($chartData);

            new Chart(salesCtx, {
                type: 'bar',
                data: {
                    labels: salesData.map(d => d.empresa),
                    datasets: [{
                        label: 'Ventas por Socio (S/)',
                        data: salesData.map(d => d.ventas),
                        backgroundColor: 'rgba(60,141,188,0.9)',
                        borderColor: 'rgba(60,141,188,1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // Chart 2: Expense Structure
            const expenseCtx = document.getElementById('expenseStructure').getContext('2d');
            new Chart(expenseCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Insumos', 'Personal', 'Servicios'],
                    datasets: [{
                        data: [
                            {{ $data['costos_produccion'] }},
                            {{ $data['gastos_personal'] }},
                            {{ $data['gastos_administrativos'] }}
                        ],
                        backgroundColor: ['#f39c12', '#dd4b39', '#605ca8']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        });
    </script>
@stop

@section('css')
    <style>
        .small-box .icon {
            top: 10px;
        }

        @media print {

            .card-outline,
            .btn-primary,
            form {
                display: none !important;
            }

            .content-wrapper {
                background: white !important;
            }
        }
    </style>
@stop
