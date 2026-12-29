@extends('adminlte::page')

@section('title', 'Reportes Financieros')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-0"><i class="fas fa-chart-bar"></i> Reportes Financieros</h1>
            <small class="text-muted">Resultados mensuales calculados desde comprobantes y movimientos manuales.</small>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('admin.finanzas') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Resumen
            </a>
            <button class="btn btn-outline-success btn-sm" onclick="exportarMensual()">
                <i class="fas fa-file-csv"></i> Exportar mensual
            </button>
        </div>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body py-2">
            <form action="{{ route('admin.finanzas.reportes') }}" method="GET" class="row align-items-end">
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Año</label>
                    <select name="anio" class="form-control form-control-sm">
                        @foreach ($anios as $y)
                            <option value="{{ $y }}" {{ (int) $anio === (int) $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-4 col-md-5 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Empresa</label>
                    <select name="empresa_id" class="form-control form-control-sm">
                        <option value="">Todas las empresas (consolidado)</option>
                        @foreach ($empresas as $emp)
                            <option value="{{ $emp->id }}" {{ (string) $empresaId === (string) $emp->id ? 'selected' : '' }}>{{ $emp->empresa }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-2 col-sm-12 mb-2">
                    <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fas fa-sync-alt"></i> Actualizar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>S/ {{ number_format($totales['ventas'], 2) }}</h3>
                    <p>Ventas {{ $anio }}</p>
                </div>
                <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>S/ {{ number_format($totales['egresos'], 2) }}</h3>
                    <p>Egresos {{ $anio }} <span class="d-block small">Compras {{ number_format($totales['compras'], 2) }} · Gastos {{ number_format($totales['gastos'], 2) }}</span></p>
                </div>
                <div class="icon"><i class="fas fa-shopping-cart"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box {{ $totales['resultado'] >= 0 ? 'bg-info' : 'bg-maroon' }}">
                <div class="inner">
                    <h3>S/ {{ number_format($totales['resultado'], 2) }}</h3>
                    <p>Resultado del año</p>
                </div>
                <div class="icon"><i class="fas fa-chart-line"></i></div>
                <span class="small-box-footer">Ingresos totales S/ {{ number_format($totales['ingresos'], 2) }}</span>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>{{ number_format($totales['margen'], 1) }}%</h3>
                    <p>Margen del año</p>
                </div>
                <div class="icon"><i class="fas fa-percentage"></i></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-chart-bar"></i> Comportamiento mensual {{ $anio }}</h3>
                </div>
                <div class="card-body">
                    <canvas id="chartReporte" style="height: 300px; max-height: 300px;"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card card-outline card-warning h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><i class="fas fa-chart-pie"></i> Egresos por categoría</h3>
                    <button class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="exportarCategorias()" title="Exportar CSV">
                        <i class="fas fa-file-csv"></i>
                    </button>
                </div>
                <div class="card-body">
                    @if (count($gastosCategorias) > 0)
                        <canvas id="chartGastos" style="height: 220px; max-height: 220px;"></canvas>
                    @else
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-inbox fa-2x mb-2"></i>
                            <p class="mb-0">Sin egresos en {{ $anio }}.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-table"></i> Detalle mensual {{ $anio }}</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0" id="tablaMensual">
                    <thead class="thead-light">
                        <tr>
                            <th>Mes</th>
                            <th class="text-right">Ventas</th>
                            <th class="text-right">Compras</th>
                            <th class="text-right">Gastos</th>
                            <th class="text-right">Otros ingresos</th>
                            <th class="text-right">Ingresos</th>
                            <th class="text-right">Egresos</th>
                            <th class="text-right">Resultado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($serie as $fila)
                            <tr>
                                <td>{{ $fila['label'] }}</td>
                                <td class="text-right">{{ number_format($fila['ventas'], 2) }}</td>
                                <td class="text-right">{{ number_format($fila['compras'], 2) }}</td>
                                <td class="text-right">{{ number_format($fila['gastos'], 2) }}</td>
                                <td class="text-right">{{ number_format($fila['otros_ingresos'], 2) }}</td>
                                <td class="text-right">{{ number_format($fila['ingresos'], 2) }}</td>
                                <td class="text-right">{{ number_format($fila['egresos'], 2) }}</td>
                                <td class="text-right font-weight-bold {{ $fila['resultado'] < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($fila['resultado'], 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="thead-light font-weight-bold">
                        <tr>
                            <td>Total {{ $anio }}</td>
                            <td class="text-right">{{ number_format($totales['ventas'], 2) }}</td>
                            <td class="text-right">{{ number_format($totales['compras'], 2) }}</td>
                            <td class="text-right">{{ number_format($totales['gastos'], 2) }}</td>
                            <td class="text-right">{{ number_format($totales['otros_ingresos'], 2) }}</td>
                            <td class="text-right">{{ number_format($totales['ingresos'], 2) }}</td>
                            <td class="text-right">{{ number_format($totales['egresos'], 2) }}</td>
                            <td class="text-right {{ $totales['resultado'] < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($totales['resultado'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="card card-outline card-warning">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list"></i> Detalle de egresos por categoría ({{ $anio }})</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Categoría</th>
                            <th class="text-right">Total</th>
                            <th class="text-right">% del egreso</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($gastosCategorias as $cat)
                            <tr>
                                <td><span class="badge mr-1" style="background:{{ $cat['color'] }}">&nbsp;</span>{{ $cat['nombre'] }}</td>
                                <td class="text-right">S/ {{ number_format($cat['total'], 2) }}</td>
                                <td class="text-right">{{ $totales['egresos'] > 0 ? number_format(($cat['total'] / $totales['egresos']) * 100, 1) : 0 }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Sin egresos registrados en {{ $anio }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const serie = @json($serie);
        const gastosCategorias = @json($gastosCategorias);
        const anioReporte = @json((int) $anio);

        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('chartReporte');
            if (ctx) {
                new Chart(ctx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: serie.map(d => d.label),
                        datasets: [
                            { label: 'Ventas', data: serie.map(d => d.ventas), backgroundColor: 'rgba(40, 167, 69, .75)' },
                            { label: 'Compras', data: serie.map(d => d.compras), backgroundColor: 'rgba(255, 193, 7, .80)' },
                            { label: 'Gastos', data: serie.map(d => d.gastos), backgroundColor: 'rgba(220, 53, 69, .75)' },
                            {
                                label: 'Resultado',
                                data: serie.map(d => d.resultado),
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
                        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
                    }
                });
            }
        });

        function descargarCSV(nombre, filas) {
            const contenido = filas.map(f => f.map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(';')).join('\n');
            const blob = new Blob(['\uFEFF' + contenido], { type: 'text/csv;charset=utf-8;' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = nombre + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }

        function exportarMensual() {
            const filas = [['Mes', 'Ventas', 'Compras', 'Gastos', 'Otros ingresos', 'Ingresos', 'Egresos', 'Resultado']];
            serie.forEach(d => filas.push([
                d.label,
                d.ventas.toFixed(2),
                d.compras.toFixed(2),
                d.gastos.toFixed(2),
                d.otros_ingresos.toFixed(2),
                d.ingresos.toFixed(2),
                d.egresos.toFixed(2),
                d.resultado.toFixed(2)
            ]));
            descargarCSV('reporte_mensual_' + anioReporte, filas);
        }

        function exportarCategorias() {
            const filas = [['Categoría', 'Total']];
            gastosCategorias.forEach(d => filas.push([d.nombre, d.total.toFixed(2)]));
            descargarCSV('egresos_por_categoria_' + anioReporte, filas);
        }
    </script>
@stop
