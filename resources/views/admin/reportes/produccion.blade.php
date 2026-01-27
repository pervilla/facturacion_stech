@extends('adminlte::page')

@section('title', 'Reporte de Producción')

@section('content_header')
    <h1>Reporte de Producción y Consumo de Insumos</h1>
@stop

@section('plugins.Daterangepicker', true)
@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)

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
                            <div class="col-md-6">
                                <label>Rango de Fechas:</label>
                                <input type="text" id="fechas" name="fechas" class="form-control"
                                    value="{{ date('01/m/Y') }} - {{ date('d/m/Y') }}">
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <button type="button" id="btnGenerar" class="btn btn-primary btn-block">
                                    <i class="fas fa-search"></i> Generar Reporte
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div id="reporteContent" style="display: none;">
        <div class="row">
            <div class="col-lg-6 col-12">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3 id="totalCostoProduccion">S/ 0.00</h3>
                        <p>Inversión Total en Producción</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-industry"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card card-success card-outline">
                    <div class="card-header">
                        <h3 class="card-title">Productos Producidos</h3>
                    </div>
                    <div class="card-body">
                        <table id="tablaProduccion" class="table table-sm table-striped">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-right">Costo Total</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card card-warning card-outline">
                    <div class="card-header">
                        <h3 class="card-title">Insumos Consumidos</h3>
                    </div>
                    <div class="card-body">
                        <table id="tablaInsumos" class="table table-sm table-striped">
                            <thead>
                                <tr>
                                    <th>Insumo</th>
                                    <th class="text-center">Total Consumido</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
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
                    monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto',
                        'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
                    ],
                    firstDay: 1
                }
            });

            $('#btnGenerar').click(function() {
                const fechas = $('#fechas').val();
                $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generando...');

                $.ajax({
                    url: '{{ route('admin.reportes.produccion.data') }}',
                    method: 'POST',
                    data: {
                        fechas: fechas,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(res) {
                        $('#totalCostoProduccion').text('S/ ' + formatNumber(res.total_costo));

                        // Llenar tabla produccion
                        let htmlProd = '';
                        res.produccion.forEach(p => {
                            htmlProd += `<tr>
                                <td>${p.nombre}</td>
                                <td class="text-center">${formatNumber(p.cantidad)}</td>
                                <td class="text-right">S/ ${formatNumber(p.costo_total)}</td>
                            </tr>`;
                        });
                        $('#tablaProduccion tbody').html(htmlProd);

                        // Llenar tabla insumos
                        let htmlIns = '';
                        res.insumos.forEach(i => {
                            htmlIns += `<tr>
                                <td>${i.nombre}</td>
                                <td class="text-center">${formatNumber(i.cantidad, 4)}</td>
                            </tr>`;
                        });
                        $('#tablaInsumos tbody').html(htmlIns);

                        $('#reporteContent').show();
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

            function formatNumber(num, decimals = 2) {
                return parseFloat(num).toFixed(decimals).replace(/\d(?=(\d{3})+\.)/g, '$&,');
            }
        });
    </script>
@stop
