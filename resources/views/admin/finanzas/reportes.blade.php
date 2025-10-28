@extends('adminlte::page')

@section('title', 'Reportes Financieros')

@section('content_header')
    <div class="row">
        <div class="col-sm-6">
            <h1><i class="fas fa-chart-bar"></i> Reportes Financieros</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Inicio</a></li>
                <li class="breadcrumb-item"><a href="/admin/finanzas">Finanzas</a></li>
                <li class="breadcrumb-item active">Reportes</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
<!-- Filtros Generales -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-filter"></i> Filtros de Reportes
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="fechaInicio">Fecha Inicio</label>
                            <input type="date" class="form-control" id="fechaInicio">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="fechaFin">Fecha Fin</label>
                            <input type="date" class="form-control" id="fechaFin">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="periodoRapido">Período Rápido</label>
                            <select class="form-control" id="periodoRapido">
                                <option value="">Personalizado</option>
                                <option value="hoy">Hoy</option>
                                <option value="ayer">Ayer</option>
                                <option value="esta_semana">Esta Semana</option>
                                <option value="semana_pasada">Semana Pasada</option>
                                <option value="este_mes" selected>Este Mes</option>
                                <option value="mes_pasado">Mes Pasado</option>
                                <option value="este_trimestre">Este Trimestre</option>
                                <option value="este_año">Este Año</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <div>
                                <button class="btn btn-primary btn-block" onclick="actualizarReportes()">
                                    <i class="fas fa-sync"></i> Actualizar Reportes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reportes Principales -->
<div class="row">
    <!-- Estado de Resultados -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-line"></i> Estado de Resultados
                </h3>
                <div class="card-tools">
                    <button class="btn btn-tool" onclick="exportarReporte('estado_resultados')">
                        <i class="fas fa-download"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tbody>
                        <tr class="bg-success">
                            <td><strong>INGRESOS</strong></td>
                            <td class="text-right"><strong id="totalIngresos">S/ 0.00</strong></td>
                        </tr>
                        <tr>
                            <td class="pl-3">Ventas</td>
                            <td class="text-right" id="ingresoVentas">S/ 0.00</td>
                        </tr>
                        <tr>
                            <td class="pl-3">Servicios</td>
                            <td class="text-right" id="ingresoServicios">S/ 0.00</td>
                        </tr>
                        <tr>
                            <td class="pl-3">Otros Ingresos</td>
                            <td class="text-right" id="otrosIngresos">S/ 0.00</td>
                        </tr>
                        <tr class="bg-danger">
                            <td><strong>EGRESOS</strong></td>
                            <td class="text-right"><strong id="totalEgresos">S/ 0.00</strong></td>
                        </tr>
                        <tr>
                            <td class="pl-3">Compras</td>
                            <td class="text-right" id="egresoCompras">S/ 0.00</td>
                        </tr>
                        <tr>
                            <td class="pl-3">Gastos Personal</td>
                            <td class="text-right" id="egresoPersonal">S/ 0.00</td>
                        </tr>
                        <tr>
                            <td class="pl-3">Servicios Básicos</td>
                            <td class="text-right" id="egresoServicios">S/ 0.00</td>
                        </tr>
                        <tr>
                            <td class="pl-3">Otros Gastos</td>
                            <td class="text-right" id="otrosEgresos">S/ 0.00</td>
                        </tr>
                        <tr class="bg-info">
                            <td><strong>UTILIDAD/PÉRDIDA</strong></td>
                            <td class="text-right"><strong id="utilidadPerdida">S/ 0.00</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Flujo de Caja -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-water"></i> Flujo de Caja
                </h3>
                <div class="card-tools">
                    <button class="btn btn-tool" onclick="exportarReporte('flujo_caja')">
                        <i class="fas fa-download"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <canvas id="flujoChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Gráficos Adicionales -->
<div class="row">
    <!-- Ingresos por Categoría -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-pie"></i> Ingresos por Categoría
                </h3>
            </div>
            <div class="card-body">
                <canvas id="ingresosChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Egresos por Categoría -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-pie"></i> Egresos por Categoría
                </h3>
            </div>
            <div class="card-body">
                <canvas id="egresosChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Reportes Detallados -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-table"></i> Reportes Detallados
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="card bg-primary">
                            <div class="card-body text-center">
                                <h5>Movimientos Detallados</h5>
                                <button class="btn btn-light btn-sm" onclick="generarReporteDetallado('movimientos')">
                                    <i class="fas fa-file-excel"></i> Exportar Excel
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success">
                            <div class="card-body text-center">
                                <h5>Cuentas por Cobrar</h5>
                                <button class="btn btn-light btn-sm" onclick="generarReporteDetallado('cuentas_cobrar')">
                                    <i class="fas fa-file-excel"></i> Exportar Excel
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning">
                            <div class="card-body text-center">
                                <h5>Cuentas por Pagar</h5>
                                <button class="btn btn-light btn-sm" onclick="generarReporteDetallado('cuentas_pagar')">
                                    <i class="fas fa-file-excel"></i> Exportar Excel
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info">
                            <div class="card-body text-center">
                                <h5>Análisis por Entidad</h5>
                                <button class="btn btn-light btn-sm" onclick="generarReporteDetallado('analisis_entidades')">
                                    <i class="fas fa-file-excel"></i> Exportar Excel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Indicadores Financieros -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-tachometer-alt"></i> Indicadores Financieros
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-info">
                                <i class="fas fa-percentage"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Margen de Utilidad</span>
                                <span class="info-box-number" id="margenUtilidad">0%</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-success">
                                <i class="fas fa-chart-line"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Crecimiento Mensual</span>
                                <span class="info-box-number" id="crecimientoMensual">0%</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-warning">
                                <i class="fas fa-clock"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Días Promedio Cobro</span>
                                <span class="info-box-number" id="diasPromedioCobro">0</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Ratio Liquidez</span>
                                <span class="info-box-number" id="ratioLiquidez">0.0</span>
                            </div>
                        </div>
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
.card .card-body canvas {
    max-height: 300px;
}
</style>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let flujoChart, ingresosChart, egresosChart;

$(document).ready(function() {
    // Configurar fechas por defecto (este mes)
    const hoy = new Date();
    const primerDia = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
    const ultimoDia = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0);
    
    $('#fechaInicio').val(primerDia.toISOString().split('T')[0]);
    $('#fechaFin').val(ultimoDia.toISOString().split('T')[0]);

    // Evento para período rápido
    $('#periodoRapido').change(function() {
        const periodo = $(this).val();
        if (periodo) {
            const fechas = calcularFechasPeriodo(periodo);
            $('#fechaInicio').val(fechas.inicio);
            $('#fechaFin').val(fechas.fin);
        }
    });

    // Inicializar gráficos
    inicializarGraficos();
    
    // Cargar datos iniciales
    actualizarReportes();
});

function calcularFechasPeriodo(periodo) {
    const hoy = new Date();
    let inicio, fin;

    switch(periodo) {
        case 'hoy':
            inicio = fin = hoy.toISOString().split('T')[0];
            break;
        case 'ayer':
            const ayer = new Date(hoy);
            ayer.setDate(ayer.getDate() - 1);
            inicio = fin = ayer.toISOString().split('T')[0];
            break;
        case 'esta_semana':
            const inicioSemana = new Date(hoy);
            inicioSemana.setDate(hoy.getDate() - hoy.getDay());
            inicio = inicioSemana.toISOString().split('T')[0];
            fin = hoy.toISOString().split('T')[0];
            break;
        case 'este_mes':
            inicio = new Date(hoy.getFullYear(), hoy.getMonth(), 1).toISOString().split('T')[0];
            fin = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0).toISOString().split('T')[0];
            break;
        case 'mes_pasado':
            inicio = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1).toISOString().split('T')[0];
            fin = new Date(hoy.getFullYear(), hoy.getMonth(), 0).toISOString().split('T')[0];
            break;
        case 'este_año':
            inicio = new Date(hoy.getFullYear(), 0, 1).toISOString().split('T')[0];
            fin = new Date(hoy.getFullYear(), 11, 31).toISOString().split('T')[0];
            break;
        default:
            return null;
    }

    return { inicio, fin };
}

function inicializarGraficos() {
    // Gráfico de Flujo de Caja
    const flujoCtx = document.getElementById('flujoChart').getContext('2d');
    flujoChart = new Chart(flujoCtx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Ingresos',
                data: [],
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.1
            }, {
                label: 'Egresos',
                data: [],
                borderColor: '#dc3545',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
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
            }
        }
    });

    // Gráfico de Ingresos por Categoría
    const ingresosCtx = document.getElementById('ingresosChart').getContext('2d');
    ingresosChart = new Chart(ingresosCtx, {
        type: 'doughnut',
        data: {
            labels: [],
            datasets: [{
                data: [],
                backgroundColor: ['#28a745', '#17a2b8', '#6f42c1']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Gráfico de Egresos por Categoría
    const egresosCtx = document.getElementById('egresosChart').getContext('2d');
    egresosChart = new Chart(egresosCtx, {
        type: 'doughnut',
        data: {
            labels: [],
            datasets: [{
                data: [],
                backgroundColor: ['#dc3545', '#fd7e14', '#ffc107', '#20c997', '#6c757d']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
}

function actualizarReportes() {
    const fechaInicio = $('#fechaInicio').val();
    const fechaFin = $('#fechaFin').val();

    if (!fechaInicio || !fechaFin) {
        Swal.fire('Error', 'Debe seleccionar las fechas de inicio y fin', 'error');
        return;
    }

    // Mostrar loading
    Swal.fire({
        title: 'Generando reportes...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    // Simular carga de datos (aquí harías las llamadas AJAX reales)
    setTimeout(() => {
        cargarDatosEjemplo();
        Swal.close();
    }, 1500);
}

function cargarDatosEjemplo() {
    // Estado de Resultados (datos de ejemplo)
    $('#totalIngresos').text('S/ 45,250.00');
    $('#ingresoVentas').text('S/ 38,500.00');
    $('#ingresoServicios').text('S/ 5,200.00');
    $('#otrosIngresos').text('S/ 1,550.00');
    
    $('#totalEgresos').text('S/ 32,180.00');
    $('#egresoCompras').text('S/ 18,500.00');
    $('#egresoPersonal').text('S/ 8,200.00');
    $('#egresoServicios').text('S/ 2,480.00');
    $('#otrosEgresos').text('S/ 3,000.00');
    
    const utilidad = 45250 - 32180;
    $('#utilidadPerdida').text('S/ ' + utilidad.toLocaleString('es-PE', {minimumFractionDigits: 2}));

    // Indicadores
    const margen = (utilidad / 45250 * 100).toFixed(1);
    $('#margenUtilidad').text(margen + '%');
    $('#crecimientoMensual').text('12.5%');
    $('#diasPromedioCobro').text('15');
    $('#ratioLiquidez').text('2.3');

    // Actualizar gráficos
    actualizarGraficoFlujo();
    actualizarGraficoIngresos();
    actualizarGraficoEgresos();
}

function actualizarGraficoFlujo() {
    // Datos de ejemplo para flujo de caja
    const labels = ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4'];
    const ingresos = [12000, 15000, 11000, 18000];
    const egresos = [8000, 9500, 7200, 12000];

    flujoChart.data.labels = labels;
    flujoChart.data.datasets[0].data = ingresos;
    flujoChart.data.datasets[1].data = egresos;
    flujoChart.update();
}

function actualizarGraficoIngresos() {
    ingresosChart.data.labels = ['Ventas', 'Servicios', 'Otros'];
    ingresosChart.data.datasets[0].data = [38500, 5200, 1550];
    ingresosChart.update();
}

function actualizarGraficoEgresos() {
    egresosChart.data.labels = ['Compras', 'Personal', 'Servicios', 'Transporte', 'Otros'];
    egresosChart.data.datasets[0].data = [18500, 8200, 2480, 1500, 1500];
    egresosChart.update();
}

function exportarReporte(tipo) {
    Swal.fire('Información', `Exportando reporte de ${tipo}...`, 'info');
    // Aquí implementarías la exportación real
}

function generarReporteDetallado(tipo) {
    const fechaInicio = $('#fechaInicio').val();
    const fechaFin = $('#fechaFin').val();
    
    Swal.fire('Información', `Generando reporte detallado de ${tipo}...`, 'info');
    // Aquí implementarías la generación del reporte Excel
}
</script>
@stop
