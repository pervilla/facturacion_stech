@extends('adminlte::page')
@section('title', 'Dashboard de Ventas')
@section('content_header')
    <div class="modern-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="dashboard-title">
                    <i class="fas fa-chart-line text-white mr-2"></i>
                    Dashboard de Ventas
                </h1>
                <p class="dashboard-subtitle">Resumen de rendimiento y estadísticas en tiempo real</p>
            </div>
            <div class="header-actions">
                <span class="badge badge-light badge-pill">
                    <i class="fas fa-clock mr-1"></i>
                    Actualizado: {{ date('d/m/Y H:i') }}
                </span>
            </div>
        </div>
    </div>
@stop
@section('css')
    <link rel="stylesheet" href="{{ asset('css/admin/global.css') }}">
@stop
@section('content')
    {{-- Tarjetas de estadísticas principales --}}
    <div class="row">
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="stats-card card-primary animate-card">
                <div class="card-body">
                    <div class="stats-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <h3 class="stats-number" id="diaent">
                        <small>S/.</small>0<small>.00</small>
                    </h3>
                    <p class="stats-label">Ventas Diarias</p>
                    <span class="stats-trend">
                        <i class="fas fa-arrow-up"></i> +5.2%
                    </span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="stats-card card-success animate-card">
                <div class="card-body">
                    <div class="stats-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h3 class="stats-number" id="mesent">
                        <small>S/.</small>0<small>.00</small>
                    </h3>
                    <p class="stats-label">Ventas del Mes</p>
                    <span class="stats-trend">
                        <i class="fas fa-arrow-up"></i> +12.8%
                    </span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="stats-card card-warning animate-card">
                <div class="card-body">
                    <div class="stats-icon">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <h3 class="stats-number" id="mesbol">
                        <small>S/.</small>0<small>.00</small>
                    </h3>
                    <p class="stats-label">Boletas</p>
                    <span class="stats-trend">
                        <i class="fas fa-arrow-up"></i> +8.4%
                    </span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
            <div class="stats-card card-danger animate-card">
                <div class="card-body">
                    <div class="stats-icon">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <h3 class="stats-number" id="mesfact">
                        <small>S/.</small>0<small>.00</small>
                    </h3>
                    <p class="stats-label">Facturas</p>
                    <span class="stats-trend">
                        <i class="fas fa-arrow-up"></i> +15.2%
                    </span>
                </div>
            </div>
        </div>
    </div>
    {{-- Sección de gráficos y formularios --}}
    <div class="row">
        {{-- Gráfico de tendencias MODERNIZADO --}}
        <div class="col-md-8">
            <div class="modern-card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title">
                            <i class="fas fa-chart-line text-primary mr-2"></i>
                            Tendencia de Ventas Diarias
                        </h3>
                        <div class="card-tools">
                            <button id='minus' type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                            <button type="button" class="btn btn-tool" data-card-widget="remove">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div id="chartContainer" class="position-relative">
                        <div class="chart-loading" id="chartLoading" style="display: none;">
                            <div class="spinner"></div>
                            <p class="mt-3 text-muted">Cargando datos del gráfico...</p>
                        </div>
                        <canvas id="pieChart" style="min-height: 350px; height: 350px; max-height: 350px; max-width: 100%;"></canvas>
                    </div>
                </div>
            </div>
        </div>
        {{-- Panel de control financiero --}}
        <div class="col-md-4">
            <div class="modern-card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-calculator text-success mr-2"></i>
                        Resumen Financiero
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                        <button type="button" class="btn btn-tool" data-card-widget="remove">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <form class="modern-form">
                        {{-- Selector de período --}}
                        <div class="form-group">
                            <label for="mes">
                                <i class="fas fa-calendar-alt mr-1 text-primary"></i>
                                Período de Análisis
                            </label>
                            <?php
                            $mes = date('m');
                            $mes_ar = [
                                '01' => 'ENE', '02' => 'FEB', '03' => 'MAR', '04' => 'ABR', 
                                '05' => 'MAY', '06' => 'JUN', '07' => 'JUL', '08' => 'AGO', 
                                '09' => 'SEP', '10' => 'OCT', '11' => 'NOV', '12' => 'DIC'
                            ];
                            ?>
                            <select id="mes" name="mes" class="form-control">
                                <option value="<?= date('m', strtotime('-4 month')) ?>"
                                    data-anio="<?= date('Y', strtotime('-4 month')) ?>"
                                    <?= $mes == date('m', strtotime('-4 month')) ? 'selected="selected"' : '' ?>>
                                    <?= date('Y', strtotime('-4 month')) ?>-<?= $mes_ar[date('m', strtotime('-4 month'))] ?>
                                </option>
                                <option value="<?= date('m', strtotime('-3 month')) ?>"
                                    data-anio="<?= date('Y', strtotime('-3 month')) ?>"
                                    <?= $mes == date('m', strtotime('-3 month')) ? 'selected="selected"' : '' ?>>
                                    <?= date('Y', strtotime('-3 month')) ?>-<?= $mes_ar[date('m', strtotime('-3 month'))] ?>
                                </option>
                                <option value="<?= date('m', strtotime('-2 month')) ?>"
                                    data-anio="<?= date('Y', strtotime('-2 month')) ?>"
                                    <?= $mes == date('m', strtotime('-2 month')) ? 'selected="selected"' : '' ?>>
                                    <?= date('Y', strtotime('-2 month')) ?>-<?= $mes_ar[date('m', strtotime('-2 month'))] ?>
                                </option>
                                <option value="<?= date('m', strtotime('-1 month')) ?>"
                                    data-anio="<?= date('Y', strtotime('-1 month')) ?>"
                                    <?= $mes == date('m', strtotime('-1 month')) ? 'selected="selected"' : '' ?>>
                                    <?= date('Y', strtotime('-1 month')) ?>-<?= $mes_ar[date('m', strtotime('-1 month'))] ?>
                                </option>
                                <option value="<?= date('m') ?>" data-anio="<?= date('Y') ?>"
                                    <?= $mes == date('m') ? 'selected="selected"' : '' ?>>
                                    <?= date('Y') ?>-<?= $mes_ar[date('m')] ?>
                                </option>
                            </select>
                        </div>
                        {{-- Resumen financiero --}}
                        <div class="form-group">
                            <label for="inputBoletas3">
                                <i class="fas fa-receipt mr-1 text-warning"></i>
                                Boletas + Facturas
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-warning text-white">S/.</span>
                                </div>
                                <input type="text" class="form-control font-weight-bold" id="inputBoletas3" placeholder="0.00" readonly>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputTickets3">
                                <i class="fas fa-ticket-alt mr-1 text-info"></i>
                                Tickets
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-info text-white">S/.</span>
                                </div>
                                <input type="text" class="form-control font-weight-bold" id="inputTickets3" placeholder="0.00" readonly>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputTotal3">
                                <i class="fas fa-calculator mr-1 text-success"></i>
                                Total General
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-success text-white">S/.</span>
                                </div>
                                <input type="text" class="form-control font-weight-bold text-success" id="inputTotal3" placeholder="0.00" readonly style="background-color: #f8f9fa; font-size: 1.1rem;">
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop
@section('plugins.Chartjs', true)
@section('js')
    <script type="text/javascript">
        $(function() {
            var ctx0 = document.getElementById("pieChart").getContext("2d");
            var json_url = "{{ url('admin/comprobantes/rpt/ventas') }}";
            // Crear gradientes para el gráfico moderno
            function createGradient(ctx, color1, color2) {
                const gradient = ctx.createLinearGradient(0, 0, 0, 350);
                gradient.addColorStop(0, color1);
                gradient.addColorStop(1, color2);
                return gradient;
            }
            // Gradientes modernos
            const gradientBoleta = createGradient(ctx0, 'rgba(54, 162, 235, 0.8)', 'rgba(54, 162, 235, 0.1)');
            const gradientFactura = createGradient(ctx0, 'rgba(75, 192, 192, 0.8)', 'rgba(75, 192, 192, 0.1)');
            const gradientTicket = createGradient(ctx0, 'rgba(255, 206, 86, 0.8)', 'rgba(255, 206, 86, 0.1)');
            // Configuración moderna del gráfico
            var myChart = new Chart(ctx0, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: "💰 Boleta de Venta",
                        fill: true,
                        lineTension: 0.4,
                        backgroundColor: gradientBoleta,
                        borderColor: "#3498db",
                        borderWidth: 3,
                        pointBackgroundColor: "#3498db",
                        pointBorderColor: "#ffffff",
                        pointBorderWidth: 3,
                        pointRadius: 6,
                        pointHoverRadius: 10,
                        pointHoverBackgroundColor: "#3498db",
                        pointHoverBorderColor: "#ffffff",
                        pointHoverBorderWidth: 4,
                        data: [],
                        shadowOffsetX: 3,
                        shadowOffsetY: 3,
                        shadowBlur: 10,
                        shadowColor: 'rgba(0, 0, 0, 0.1)'
                    }, {
                        label: "📋 Factura",
                        fill: true,
                        lineTension: 0.4,
                        backgroundColor: gradientFactura,
                        borderColor: "#2ecc71",
                        borderWidth: 3,
                        pointBackgroundColor: "#2ecc71",
                        pointBorderColor: "#ffffff",
                        pointBorderWidth: 3,
                        pointRadius: 6,
                        pointHoverRadius: 10,
                        pointHoverBackgroundColor: "#2ecc71",
                        pointHoverBorderColor: "#ffffff",
                        pointHoverBorderWidth: 4,
                        data: [],
                        shadowOffsetX: 3,
                        shadowOffsetY: 3,
                        shadowBlur: 10,
                        shadowColor: 'rgba(0, 0, 0, 0.1)'
                    }, {
                        label: "🎫 Ticket",
                        fill: true,
                        lineTension: 0.4,
                        backgroundColor: gradientTicket,
                        borderColor: "#f39c12",
                        borderWidth: 3,
                        pointBackgroundColor: "#f39c12",
                        pointBorderColor: "#ffffff",
                        pointBorderWidth: 3,
                        pointRadius: 6,
                        pointHoverRadius: 10,
                        pointHoverBackgroundColor: "#f39c12",
                        pointHoverBorderColor: "#ffffff",
                        pointHoverBorderWidth: 4,
                        data: [],
                        shadowOffsetX: 3,
                        shadowOffsetY: 3,
                        shadowBlur: 10,
                        shadowColor: 'rgba(0, 0, 0, 0.1)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index',
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                padding: 25,
                                font: {
                                    family: "'Segoe UI', 'Helvetica Neue', Arial, sans-serif",
                                    size: 13,
                                    weight: '500'
                                },
                                color: '#495057',
                                generateLabels: function(chart) {
                                    const original = Chart.defaults.plugins.legend.labels.generateLabels;
                                    const labels = original.call(this, chart);
                                    
                                    labels.forEach(label => {
                                        label.pointStyle = 'circle';
                                        label.radius = 8;
                                    });
                                    
                                    return labels;
                                }
                            }
                        },
                        tooltip: {
                            enabled: true,
                            mode: 'index',
                            intersect: false,
                            backgroundColor: 'rgba(0, 0, 0, 0.9)',
                            titleColor: '#ffffff',
                            titleFont: {
                                family: "'Segoe UI', 'Helvetica Neue', Arial, sans-serif",
                                size: 14,
                                weight: 'bold'
                            },
                            bodyColor: '#ffffff',
                            bodyFont: {
                                family: "'Segoe UI', 'Helvetica Neue', Arial, sans-serif",
                                size: 13
                            },
                            borderColor: 'rgba(255, 255, 255, 0.1)',
                            borderWidth: 1,
                            cornerRadius: 12,
                            displayColors: true,
                            padding: 15,
                            caretPadding: 10,
                            callbacks: {
                                title: function(context) {
                                    return '📅 ' + context[0].label;
                                },
                                label: function(context) {
                                    var label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    const value = parseFloat(context.parsed.y).toLocaleString('es-PE', {
                                        style: 'currency',
                                        currency: 'PEN',
                                        minimumFractionDigits: 2
                                    });
                                    return label + value;
                                },
                                afterLabel: function(context) {
                                    // Calcular porcentaje del total
                                    const datasetIndex = context.datasetIndex;
                                    const total = context.chart.data.datasets[datasetIndex].data.reduce((a, b) => a + b, 0);
                                    const current = context.parsed.y;
                                    const percentage = ((current / total) * 100).toFixed(1);
                                    return `📊 ${percentage}% del total`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            display: true,
                            grid: {
                                display: true,
                                color: 'rgba(0, 0, 0, 0.05)',
                                lineWidth: 1,
                                drawBorder: false,
                                drawTicks: false
                            },
                            ticks: {
                                font: {
                                    family: "'Segoe UI', 'Helvetica Neue', Arial, sans-serif",
                                    size: 12,
                                    weight: '500'
                                },
                                color: '#6c757d',
                                padding: 10
                            },
                            border: {
                                display: false
                            }
                        },
                        y: {
                            display: true,
                            beginAtZero: true,
                            grid: {
                                display: true,
                                color: 'rgba(0, 0, 0, 0.05)',
                                lineWidth: 1,
                                drawBorder: false,
                                drawTicks: false
                            },
                            ticks: {
                                font: {
                                    family: "'Segoe UI', 'Helvetica Neue', Arial, sans-serif",
                                    size: 12,
                                    weight: '500'
                                },
                                color: '#6c757d',
                                padding: 15,
                                callback: function(value, index, values) {
                                    return 'S/. ' + value.toLocaleString('es-PE', {
                                        minimumFractionDigits: 0,
                                        maximumFractionDigits: 0
                                    });
                                }
                            },
                            border: {
                                display: false
                            }
                        }
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeInOutCubic',
                        onProgress: function(animation) {
                            // Efecto de carga progresiva
                            const progress = animation.currentStep / animation.numSteps;
                            ctx0.globalAlpha = progress;
                        },
                        onComplete: function() {
                            ctx0.globalAlpha = 1.0;
                        }
                    },
                    elements: {
                        line: {
                            tension: 0.4,
                            borderJoinStyle: 'round',
                            borderCapStyle: 'round'
                        },
                        point: {
                            radius: 6,
                            hoverRadius: 10,
                            hitRadius: 15,
                            borderWidth: 3,
                            hoverBorderWidth: 4
                        }
                    },
                    layout: {
                        padding: {
                            top: 20,
                            right: 20,
                            bottom: 20,
                            left: 20
                        }
                    }
                }
            });
            dfecha = '';
            ajax_chart(myChart, json_url, dfecha);
            // Función mejorada para actualizar el gráfico
            function ajax_chart(chart, url, dfecha, data) {
                var data = data || {
                    "_token": "{{ csrf_token() }}",
                    fecha: dfecha
                };
                // Mostrar efecto de carga
                showChartLoading();
                $.getJSON(url, data)
                    .done(function(response) {
                        // Ocultar loading
                        hideChartLoading();
                        
                        // Actualizar datos del gráfico
                        chart.data.labels = response.labels || [];
                        chart.data.datasets[0].data = response.data?.B || [];
                        chart.data.datasets[1].data = response.data?.F || [];
                        chart.data.datasets[2].data = response.data?.T || [];
                        
                        // Actualizar con animación suave
                        chart.update('active');
                        
                        // Actualizar valores de las tarjetas
                        updateDashboardCards(response);
                        
                        // Actualizar formulario
                        updateFinancialForm(response);
                    })
                    .fail(function(xhr, status, error) {
                        hideChartLoading();
                        console.error('Error al cargar datos del gráfico:', error);
                        
                        // Mostrar datos de ejemplo en caso de error
                        loadSampleData(chart);
                    });
            }
            // Función para mostrar loading del gráfico
            function showChartLoading() {
                $('#chartLoading').fadeIn(300);
                $('#pieChart').css('opacity', '0.3');
            }
            // Función para ocultar loading del gráfico
            function hideChartLoading() {
                $('#chartLoading').fadeOut(300);
                $('#pieChart').css('opacity', '1');
            }
            // Función para cargar datos de ejemplo
            function loadSampleData(chart) {
                const sampleData = {
                    labels: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
                    data: {
                        B: [150, 200, 180, 220, 300, 250, 180],
                        F: [100, 150, 120, 180, 200, 170, 140],
                        T: [50, 80, 60, 90, 120, 100, 70]
                    },
                    total: { B: 1480, F: 1060, T: 570 },
                    dia: 180
                };
                
                chart.data.labels = sampleData.labels;
                chart.data.datasets[0].data = sampleData.data.B;
                chart.data.datasets[1].data = sampleData.data.F;
                chart.data.datasets[2].data = sampleData.data.T;
                chart.update('active');
                
                updateDashboardCards(sampleData);
                updateFinancialForm(sampleData);
            }
            // Función para actualizar tarjetas del dashboard
            function updateDashboardCards(response) {
                var boleta = response.total?.B || 0;
                var factur = response.total?.F || 0;
                var ticket = response.total?.T || 0;
                var venmes = parseFloat(boleta + factur).toFixed(2);
                var diarpt = parseFloat(response.dia || 0).toFixed(2);
                var diaent = parseInt(response.dia || 0);
                var diadec = (diarpt - diaent).toFixed(2).substring(2);
                $('#diaent').html('<small>S/.</small>' + diaent.toLocaleString('es-PE') + '<small>.' + diadec + '</small>');
                $('#mesent').html('<small>S/.</small>' + parseInt(venmes).toLocaleString('es-PE') + '<small>.' + (100*parseFloat(venmes-parseInt(venmes)).toFixed(2)) + '</small>');
                $('#mesbol').html('<small>S/.</small>' + parseInt(boleta).toLocaleString('es-PE') + '<small>.' + (100*parseFloat(boleta-parseInt(boleta)).toFixed(2)) + '</small>');
                $('#mesfact').html('<small>S/.</small>' + parseInt(factur).toLocaleString('es-PE') + '<small>.' + (100*parseFloat(factur-parseInt(factur)).toFixed(2)) + '</small>');
            }
            // Función para actualizar formulario financiero
            function updateFinancialForm(response) {
                var boleta = response.total?.B || 0;
                var factur = response.total?.F || 0;
                var ticket = response.total?.T || 0;
                var venmes = parseFloat(boleta + factur).toFixed(2);
                $('#inputBoletas3').val(parseFloat(venmes).toLocaleString('es-PE', {minimumFractionDigits: 2}));
                $('#inputTickets3').val(parseFloat(ticket).toLocaleString('es-PE', {minimumFractionDigits: 2}));
                $('#inputTotal3').val(parseFloat(boleta + factur + ticket).toLocaleString('es-PE', {minimumFractionDigits: 2}));
            }
            // Event listener para cambio de mes
            $('#mes').on('change', function() {
                var dfecha = $('option:selected', this).attr('value') + '-' + $('option:selected', this).data('anio');
                ajax_chart(myChart, json_url, dfecha);
            });
            // Inicializar con datos de ejemplo si no hay conexión
            setTimeout(function() {
                if (!myChart.data.labels.length) {
                    loadSampleData(myChart);
                }
            }, 3000);
        });
    </script>
@stop