@extends('adminlte::page')

@section('title', 'Reportes Financieros')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-chart-bar"></i> Reportes Financieros</h1>
        <div>
            <a href="{{ route('admin.finanzas') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Control Center
            </a>
            <a href="{{ route('admin.finanzas.movimientos') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-exchange-alt"></i> Movimientos
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body py-2">
            <form action="{{ route('admin.finanzas.reportes') }}" method="GET" class="row align-items-end">
                <div class="col-md-3">
                    <label class="small text-muted mb-1">Desde</label>
                    <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="{{ $fechaInicio }}">
                </div>
                <div class="col-md-3">
                    <label class="small text-muted mb-1">Hasta</label>
                    <input type="date" name="fecha_fin" class="form-control form-control-sm" value="{{ $fechaFin }}">
                </div>
                <div class="col-md-4">
                    <label class="small text-muted mb-1">Unidad de Negocio / Empresa</label>
                    <select name="empresa_id" class="form-control form-control-sm">
                        <option value="">-- Consolidado (Todas) --</option>
                        @foreach ($empresas as $emp)
                            <option value="{{ $emp->id }}" {{ (string) $empresaId === (string) $emp->id ? 'selected' : '' }}>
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

    {{-- Estado de resultados --}}
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>S/ {{ number_format($plData['ingresos'], 2) }}</h3>
                    <p>Ingresos (cuenta 70)</p>
                </div>
                <div class="icon"><i class="fas fa-shopping-bag"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>S/ {{ number_format($plData['costos_produccion'], 2) }}</h3>
                    <p>Costos (cuenta 60)</p>
                </div>
                <div class="icon"><i class="fas fa-industry"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>S/ {{ number_format($plData['gastos_personal'] + $plData['gastos_administrativos'], 2) }}</h3>
                    <p>Gastos (62 + 63)</p>
                </div>
                <div class="icon"><i class="fas fa-users-cog"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box {{ $plData['utilidad'] >= 0 ? 'bg-success' : 'bg-danger' }}">
                <div class="inner">
                    <h3>S/ {{ number_format($plData['utilidad'], 2) }}</h3>
                    <p>Utilidad · Margen {{ number_format($plData['margen'], 1) }}%</p>
                </div>
                <div class="icon"><i class="fas fa-chart-line"></i></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><i class="fas fa-water"></i> Flujo de Caja del Periodo</h3>
                    <button class="btn btn-sm btn-outline-secondary" onclick="exportarFlujo()">
                        <i class="fas fa-file-csv"></i> CSV
                    </button>
                </div>
                <div class="card-body">
                    <canvas id="flujoChart" style="height: 280px;"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-hand-holding-usd"></i> Cuentas Pendientes</h3></div>
                <div class="card-body">
                    <p class="mb-1"><strong>Por cobrar:</strong> S/ {{ number_format($resumenCobrar['total_pendiente'], 2) }}</p>
                    <p class="small text-muted">Vencido: S/ {{ number_format($resumenCobrar['total_vencido'], 2) }} · Próx. 7 días: S/ {{ number_format($resumenCobrar['total_proximo'], 2) }}</p>
                    <a href="{{ route('admin.finanzas.cuentas-por-cobrar') }}" class="btn btn-sm btn-outline-success mb-3">Ver cuentas por cobrar</a>
                    <hr>
                    <p class="mb-1"><strong>Por pagar:</strong> S/ {{ number_format($resumenPagar['total_pendiente'], 2) }}</p>
                    <p class="small text-muted">Vencido: S/ {{ number_format($resumenPagar['total_vencido'], 2) }} · Próx. 7 días: S/ {{ number_format($resumenPagar['total_proximo'], 2) }}</p>
                    <a href="{{ route('admin.finanzas.cuentas-por-pagar') }}" class="btn btn-sm btn-outline-danger">Ver cuentas por pagar</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie"></i> Ingresos por Categoría</h3></div>
                <div class="card-body"><canvas id="ingresosChart" style="height: 240px;"></canvas></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie"></i> Egresos por Categoría</h3></div>
                <div class="card-body"><canvas id="egresosChart" style="height: 240px;"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><i class="fas fa-list"></i> Detalle de Ingresos por Categoría</h3>
                    <button class="btn btn-sm btn-outline-secondary" onclick="exportarCategorias('ingreso')"><i class="fas fa-file-csv"></i> CSV</button>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0" id="tablaIngresosCat">
                        <thead><tr><th>Categoría</th><th class="text-right">Total</th></tr></thead>
                        <tbody>
                            @forelse ($ingresosCategorias as $c)
                                <tr><td>{{ $c['nombre'] }}</td><td class="text-right">S/ {{ number_format($c['total'], 2) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-3">Sin ingresos en el periodo</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><i class="fas fa-list"></i> Detalle de Egresos por Categoría</h3>
                    <button class="btn btn-sm btn-outline-secondary" onclick="exportarCategorias('egreso')"><i class="fas fa-file-csv"></i> CSV</button>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0" id="tablaEgresosCat">
                        <thead><tr><th>Categoría</th><th class="text-right">Total</th></tr></thead>
                        <tbody>
                            @forelse ($egresosCategorias as $c)
                                <tr><td>{{ $c['nombre'] }}</td><td class="text-right">S/ {{ number_format($c['total'], 2) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-3">Sin egresos en el periodo</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const flujoData = @json($flujoData);
    const ingresosData = @json($ingresosCategorias);
    const egresosData = @json($egresosCategorias);

    document.addEventListener('DOMContentLoaded', function () {
        const flujoCtx = document.getElementById('flujoChart').getContext('2d');
        new Chart(flujoCtx, {
            type: 'line',
            data: {
                labels: flujoData.map(d => d.fecha_formateada),
                datasets: [
                    { label: 'Ingresos', data: flujoData.map(d => d.ingresos), borderColor: '#28a745', backgroundColor: 'rgba(40,167,69,.1)', tension: .2 },
                    { label: 'Egresos', data: flujoData.map(d => d.egresos), borderColor: '#dc3545', backgroundColor: 'rgba(220,53,69,.1)', tension: .2 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
        });

        const crearDona = function (id, data) {
            const ctx = document.getElementById(id).getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: data.map(d => d.nombre),
                    datasets: [{ data: data.map(d => d.total), backgroundColor: data.map((d, i) => d.color || ['#17a2b8', '#28a745', '#6f42c1', '#ffc107', '#dc3545'][i % 5]) }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        };
        crearDona('ingresosChart', ingresosData);
        crearDona('egresosChart', egresosData);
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

    function exportarFlujo() {
        const filas = [['Fecha', 'Ingresos', 'Egresos', 'Balance']];
        flujoData.forEach(d => filas.push([d.fecha, d.ingresos.toFixed(2), d.egresos.toFixed(2), d.balance.toFixed(2)]));
        descargarCSV('flujo_caja', filas);
    }

    function exportarCategorias(tipo) {
        const data = tipo === 'ingreso' ? ingresosData : egresosData;
        const filas = [['Categoría', 'Total']];
        data.forEach(d => filas.push([d.nombre, d.total.toFixed(2)]));
        descargarCSV('categorias_' + tipo, filas);
    }
</script>
@stop
