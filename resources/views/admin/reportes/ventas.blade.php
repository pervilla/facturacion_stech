@extends('adminlte::page')

@section('title', 'Reporte de Ventas')

@section('content_header')
    <h1>Reporte de Ventas y Margen de Ganancia</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Filtros</h3>
                </div>
                <div class="card-body">
                    <form id="filtrosForm">
                        <div class="row">
                            <div class="col-md-4">
                                <label>Rango de Fechas:</label>
                                <input type="text" id="fechas" name="fechas" class="form-control"
                                    value="{{ date('01/m/Y') }} - {{ date('d/m/Y') }}">
                            </div>
                            <div class="col-md-4">
                                <label>Almacén:</label>
                                <select name="almacen" id="almacen" class="form-control">
                                    <option value="0">Todos los almacenes</option>
                                    @foreach ($almacenes as $almacen)
                                        <option value="{{ $almacen->alm_id }}">{{ $almacen->alm_nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="button" id="btnGenerar" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Generar Reporte
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row" id="resumenSection" style="display: none;">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3 id="totalVentas">S/ 0.00</h3>
                    <p>Total Ventas</p>
                </div>
                <div class="icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3 id="totalCosto">S/ 0.00</h3>
                    <p>Total Costo</p>
                </div>
                <div class="icon">
                    <i class="fas fa-coins"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3 id="margenBruto">S/ 0.00</h3>
                    <p>Margen Bruto</p>
                </div>
                <div class="icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3 id="porcentajeMargen">0%</h3>
                    <p>% Margen</p>
                </div>
                <div class="icon">
                    <i class="fas fa-percentage"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card" id="tablaSection" style="display: none;">
                <div class="card-header">
                    <h3 class="card-title">Detalle de Ventas</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-success btn-sm" id="btnExportar">
                            <i class="fas fa-file-excel"></i> Exportar Excel
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <table id="tablaVentas" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Comprobante</th>
                                <th>Cliente</th>
                                <th>Total Venta</th>
                                <th>Total Costo</th>
                                <th>Margen Bruto</th>
                                <th>% Margen</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .small-box h3 {
            font-size: 1.8rem;
        }

        .table th {
            background-color: #f8f9fa;
        }

        .text-success {
            color: #28a745 !important;
        }

        .text-danger {
            color: #dc3545 !important;
        }
    </style>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            // Inicializar daterangepicker
            $('#fechas').daterangepicker({
                locale: {
                    format: 'DD/MM/YYYY',
                    separator: ' - ',
                    applyLabel: 'Aplicar',
                    cancelLabel: 'Cancelar',
                    fromLabel: 'Desde',
                    toLabel: 'Hasta',
                    customRangeLabel: 'Personalizado',
                    weekLabel: 'S',
                    daysOfWeek: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa'],
                    monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
                    ],
                    firstDay: 1
                },
                ranges: {
                    'Hoy': [moment(), moment()],
                    'Ayer': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Últimos 7 días': [moment().subtract(6, 'days'), moment()],
                    'Últimos 30 días': [moment().subtract(29, 'days'), moment()],
                    'Este mes': [moment().startOf('month'), moment().endOf('month')],
                    'Mes pasado': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1,
                        'month').endOf('month')]
                }
            });

            // Generar reporte
            $('#btnGenerar').click(function() {
                const fechas = $('#fechas').val();
                const almacen = $('#almacen').val();

                if (!fechas) {
                    Swal.fire('Error', 'Debe seleccionar un rango de fechas', 'error');
                    return;
                }

                $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generando...');

                $.ajax({
                    url: '{{ route('admin.reportes.ventas.data') }}',
                    method: 'POST',
                    data: {
                        fechas: fechas,
                        almacen: almacen,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        mostrarResumen(response.resumen);
                        mostrarDetalle(response.detalle);
                        $('#resumenSection, #tablaSection').show();
                    },
                    error: function() {
                        Swal.fire('Error', 'Error al generar el reporte', 'error');
                    },
                    complete: function() {
                        $('#btnGenerar').prop('disabled', false).html(
                            '<i class="fas fa-search"></i> Generar Reporte');
                    }
                });
            });

            function mostrarResumen(resumen) {
                $('#totalVentas').text('S/ ' + formatNumber(resumen.total_ventas));
                $('#totalCosto').text('S/ ' + formatNumber(resumen.total_costo));
                $('#margenBruto').text('S/ ' + formatNumber(resumen.margen_bruto));
                $('#porcentajeMargen').text(formatNumber(resumen.porcentaje_margen) + '%');
            }

            function mostrarDetalle(detalle) {
                if ($.fn.DataTable.isDataTable('#tablaVentas')) {
                    $('#tablaVentas').DataTable().destroy();
                }

                $('#tablaVentas tbody').empty();

                detalle.forEach(function(item) {
                    const margenClass = item.porcentaje_margen >= 20 ? 'text-success' :
                        item.porcentaje_margen >= 10 ? 'text-warning' : 'text-danger';

                    $('#tablaVentas tbody').append(`
                <tr>
                    <td>${item.fecha}</td>
                    <td>${item.tipo_doc}</td>
                    <td>${item.serie_numero}</td>
                    <td>${item.cliente}</td>
                    <td>S/ ${formatNumber(item.total_venta)}</td>
                    <td>S/ ${formatNumber(item.total_costo)}</td>
                    <td>S/ ${formatNumber(item.margen_bruto)}</td>
                    <td class="${margenClass}">${formatNumber(item.porcentaje_margen)}%</td>
                    <td>
                        <button type="button" class="btn btn-xs btn-info" 
                            onclick="openTicketModal('{{ url('admin/ticket/printhtml') }}/${item.id}', 'Ticket ${item.serie_numero}')"
                            title="Ver Ticket">
                            <i class="fas fa-receipt"></i>
                        </button>
                    </td>
                </tr>
            `);
                });

                $('#tablaVentas').DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                    },
                    dom: 'Bfrtip',
                    buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
                    order: [
                        [0, 'desc']
                    ],
                    pageLength: 25
                });
            }

            function formatNumber(num) {
                return parseFloat(num).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
            }

            // Exportar a Excel
            $('#btnExportar').click(function() {
                if ($.fn.DataTable.isDataTable('#tablaVentas')) {
                    $('#tablaVentas').DataTable().button('.buttons-excel').trigger();
                }
            });
        });
    </script>
@stop

@include('admin.modals.ticket_viewer')
