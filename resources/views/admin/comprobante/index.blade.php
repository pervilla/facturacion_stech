@extends('adminlte::page')
@section('title', 'Comprobantes')


@section('content')
    <!-- Main content -->
    <div class="content">
        <div class="container-fluid">
            <div style="height: 5px;"></div>
            <div class="row">
                <div class="col-lg-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Comprobantes</h3>
                            <!-- Panel de estado de SUNAT -->
                            <div class="row mb-2">
                                <div class="col-12">
                                    <div id="sunat-status-panel" class="alert alert-info" style="display: none;">
                                        <div class="row text-center">
                                            <div class="col-2">
                                                <strong id="pendientes-count">0</strong><br>
                                                <small>Pendientes</small>
                                            </div>
                                            <div class="col-2">
                                                <strong id="procesando-count">0</strong><br>
                                                <small>Procesando</small>
                                            </div>
                                            <div class="col-2">
                                                <strong id="exitosos-count">0</strong><br>
                                                <small>Exitosos</small>
                                            </div>
                                            <div class="col-2">
                                                <strong id="fallidos-count">0</strong><br>
                                                <small>Fallidos</small>
                                            </div>
                                            <div class="col-4">
                                                <button id="procesar-pendientes" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-sync"></i> Procesar Pendientes
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-tools align-items-end col-lg-9">

                                <div class="input-group col-lg-8 float-right">
                                    <div class="input-group-prepend">
                                        <button id="btn-sire-general" class="btn btn-info mr-2"
                                            title="Descargar Propuesta RVIE">
                                            <i class="fas fa-download"></i> SIRE RVIE
                                        </button>
                                        <button class="btn btn-purple mr-2" data-toggle="modal"
                                            data-target="#modalResumenDiario" title="Generar Resumen Diario">
                                            <i class="fas fa-file-archive"></i> Resumen
                                        </button>
                                        <button class="btn btn-primary">Ventas</button>
                                    </div>
                                    <select id="ventas" name="ventas" class="form-control">
                                        <option value="0">Todos</option>
                                        <option value="1">SUNAT</option>
                                    </select>
                                    <button class="form-control btn btn-primary">
                                        <b>Locales</b>
                                    </button>
                                    <select id="almacen" name="almacen" class="form-control">
                                        <option value="0">Todos</option>
                                        @foreach ($almacenes as $almacen)
                                            <option value="{{ $almacen->alm_id }}">{{ $almacen->alm_nombre }}</option>
                                        @endforeach
                                    </select>
                                    <button class="form-control btn btn-primary">
                                        <b>Factura</b>
                                    </button>
                                    <input type="text" id="factura" name="factura" class="form-control"
                                        placeholder="Número">
                                    <div class="input-group-append">
                                        <button id="buscar" name="buscar" class="btn btn-success">
                                            <i class="fa fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="input-group input-group-sm col-lg-4 float-right" style="margin-top:0px;">
                                    {{-- Prepend slot and custom ranges enables. si es desde primer dia del mes, usar:"js:moment().format('01/MM/YYYY');", --}}
                                    @php
                                        $config = [
                                            'timePicker' => false,
                                            'startDate' => 'js:moment()',
                                            'endDate' => 'js:moment()',
                                        ];
                                    @endphp
                                    @push('js')
                                        <script>
                                            moment.locale('es');
                                        </script>
                                    @endpush
                                    <x-adminlte-date-range name="drCustomRanges" enable-default-ranges="Últimos 30 días"
                                        :config="$config">
                                        <x-slot name="prependSlot">
                                            <div class="input-group-text bg-gradient-primary">
                                                <i class="fas fa-calendar-alt"></i>
                                            </div>
                                        </x-slot>
                                    </x-adminlte-date-range>
                                </div>

                            </div>
                        </div>
                        <div class="card-body table-responsive">
                            <table id="lista_comprobantes" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>FECHA</th>
                                        <th>LOCAL</th>
                                        <th>TIPO</th>
                                        <th>SERIE</th>
                                        <th>NUMERO</th>
                                        <th>RUC/DNI</th>
                                        <th>NOMBRE/RAZON SOCIAL</th>
                                        <th>MDA</th>
                                        <th>TOTAL</th>
                                        <th>ESTADO SIRE</th>
                                        <th>ESTADO SUNAT</th>
                                        <th>OPCIONES</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <!-- /.card -->
                </div>
                <!-- /.col-md-6 -->
            </div>
            <!-- /.row -->

        </div>
        <!-- /.container-fluid -->
    </div>
    <!-- /.content -->

    <!-- Modal SIRE Status -->
    <div class="modal fade" id="modalResumenDiario" tabindex="-1" role="dialog" aria-labelledby="modalResumenDiarioLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-purple text-white">
                    <h5 class="modal-title" id="modalResumenDiarioLabel">Generar Resumen Diario (Boletas)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Seleccione la fecha de las boletas a empaquetar en el resumen.</p>
                    <div class="form-group">
                        <label for="fecha_resumen">Fecha de Boletas:</label>
                        <input type="date" class="form-control" id="fecha_resumen" name="fecha_resumen"
                            value="{{ date('Y-m-d') }}">
                    </div>
                    <div id="resumen_loading" style="display:none;" class="text-center text-info">
                        <i class="fas fa-spinner fa-spin"></i> Procesando y enviando a SUNAT...
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-purple" onclick="enviarResumenDiario()">
                        <i class="fas fa-paper-plane"></i> Enviar Resumen
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal SIRE Status -->
    <div class="modal fade" id="modalSireStatus" tabindex="-1" role="dialog" aria-labelledby="modalSireStatusLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalSireStatusLabel">Estado del Comprobante (SIRE / SUNAT)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="sire_comprobante_id">
                    <input type="hidden" id="sire_comprobante_periodo"> <!-- YYYYMM -->

                    <div class="row">
                        <div class="col-md-6 border-right">
                            <h6 class="text-primary"><i class="fas fa-file-invoice"></i> Datos del Comprobante</h6>
                            <hr>
                            <p><strong>Documento:</strong> <span id="sire_serie_numero"></span></p>
                            <p><strong>Fecha Emisión:</strong> <span id="sire_fecha"></span></p>
                            <p><strong>Cliente:</strong> <span id="sire_cliente"></span></p>
                            <p><strong>Total:</strong> <span id="sire_total"></span></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-info"><i class="fas fa-cloud"></i> Estado SUNAT / SIRE</h6>
                            <hr>
                            <p><strong>Estado Envio SUNAT:</strong> <br><span id="view_estado_sunat"></span></p>
                            <p><strong>Estado en Propuesta RVIE (SIRE):</strong> <br><span id="view_estado_sire"></span>
                            </p>
                        </div>
                    </div>

                    <div id="sire_actions_container" class="mt-4 text-center">
                        <div id="sire_actions_default">
                            <!-- Botones dinamicos segun estado -->
                        </div>

                        <div id="sire_loading_area" style="display:none;">
                            <div class="d-flex justify-content-center align-items-center flex-column">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="sr-only">Cargando...</span>
                                </div>
                                <p class="mt-2 text-muted" id="sire_loading_msg">Consultando...</p>
                            </div>
                        </div>
                    </div>

                    <div id="sire_api_response" class="mt-3 alert alert-secondary"
                        style="display:none; font-size: 0.9em;">
                        <strong>Respuesta API:</strong> <span id="sire_api_msg"></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@stop
@section('css')
    <style>
        .dataTables_filter {
            float: right;
        }

        .dataTables_info {
            float: left;
        }
    </style>
@stop
@section('plugins.Daterangepicker', true)
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Inputmask', true)
@section('plugins.Stepper', true)
@section('plugins.Sweetalert2', true)
@section('css')
    <style>
        .btn-group .btn-xs {
            padding: .125rem .25rem;
            font-size: .75rem;
            line-height: 1.5;
        }

        .badge {
            font-size: 0.875rem;
        }

        .text-right {
            text-align: right !important;
        }
    </style>
@stop
@section('js')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            // Funciones auxiliares
            const showAlert = (title, text, icon, timer = 1500) => {
                Swal.fire({
                    title,
                    text,
                    icon,
                    showConfirmButton: false,
                    timer
                });
            };
            $('[data-toggle="tooltip"]').tooltip();
            $('#drCustomRanges').daterangepicker({
                ranges: {
                    'Hoy': [moment(), moment()],
                    'Ayer': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Ultimos 7 Días': [moment().subtract(6, 'days'), moment()],
                    'Ultimos 30 Días': [moment().subtract(29, 'days'), moment()],
                    'Este Mes': [moment().startOf('month'), moment().endOf('month')],
                    'Mes Pasado': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1,
                        'month').endOf('month')]
                },
                "locale": {
                    "format": "DD/MM/YYYY",
                    "separator": " - ",
                    "applyLabel": "Aplicar",
                    "cancelLabel": "Cancelar",
                    "fromLabel": "Desde",
                    "toLabel": "Hasta",
                    "customRangeLabel": "Personalizado",
                    "weekLabel": "W",
                    "daysOfWeek": [
                        "Do",
                        "Lu",
                        "Ma",
                        "Mi",
                        "Ju",
                        "Vi",
                        "Sa"
                    ],
                    "monthNames": [
                        "Enero",
                        "Febrero",
                        "Marzo",
                        "Abril",
                        "Mayo",
                        "Junio",
                        "Julio",
                        "Agosto",
                        "Septiembre",
                        "Octubre",
                        "Noviembre",
                        "Diciembre"
                    ],
                    "firstDay": 1
                }
            });

            var dtable = $('#lista_comprobantes').DataTable({
                processing: true,
                serverSide: false,
                responsive: true,
                language: {
                    processing: '<i class="fa fa-spinner fa-spin fa-3x fa-fw"></i><span class="sr-only">Cargando...</span>',
                    search: "Buscar:",
                    lengthMenu: "Mostrar _MENU_ registros",
                    info: "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                    infoEmpty: "Mostrando registros del 0 al 0 de un total de 0 registros",
                    infoFiltered: "(filtrado de un total de _MAX_ registros)",
                    infoPostFix: "",
                    loadingRecords: "Cargando...",
                    zeroRecords: "No se encontraron resultados",
                    emptyTable: "Ningún dato disponible en esta tabla",
                    paginate: {
                        first: "Primero",
                        previous: "Anterior",
                        next: "Siguiente",
                        last: "Último"
                    }
                },
                ajax: {
                    url: "{{ url('admin/comprobantes/list') }}",
                    dataType: "json",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: function(d) {
                        return $.extend({}, d, {
                            ventas: $("#ventas option:selected").val(),
                            almacen: $("#almacen option:selected").val(),
                            busqueda: $("input#factura").val(),
                            drCustomRanges: $('input#drCustomRanges').val()
                        });
                    },
                    error: function(xhr, error, thrown) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error en la carga de datos',
                            text: 'No se pudieron cargar los datos. Por favor, intente nuevamente.'
                        });
                    }
                },
                columns: [{
                        data: 'id',
                        width: '5%'
                    },
                    {
                        data: 'fecha_de_emision',
                        width: '5%',
                        render: function(data) {
                            return moment(Date.parse(data)).utc().format('DD/MM/YYYY');
                        }
                    },
                    {
                        data: 'alm_nombre',
                        width: '10%'
                    },
                    {
                        data: 'tipo_documento',
                        width: '8%'
                    },
                    {
                        data: 'serie',
                        width: '7%'
                    },
                    {
                        data: 'numero',
                        width: '7%'
                    },
                    {
                        data: 'ruc',
                        width: '10%'
                    },
                    {
                        data: 'razon_social',
                        width: '15%'
                    },
                    {
                        data: 'moneda_id',
                        width: '5%',
                        render: function(data) {
                            const monedas = {
                                1: 'PEN',
                                2: 'USD',
                                3: 'EUR'
                            };
                            return monedas[data] || data;
                        }
                    },
                    {
                        data: 'total_a_pagar',
                        width: '8%',
                        className: 'text-right',
                        render: $.fn.dataTable.render.number(',', '.', 2, '')
                    },
                    {
                        data: null,
                        width: '10%',
                        title: 'ESTADO SIRE',
                        render: function(data, type, row) {
                            if (row.tipo_documento_id == 100) return ''; // No ticket

                            if (row.estado_sire == 1) {
                                return '<span class="badge badge-success" title="Encontrado en SIRE"><i class="fas fa-check-double"></i> SIRE OK</span>';
                            } else if (row.estado_sire == 2) {
                                return '<span class="badge badge-danger" title="No coincide/Error"><i class="fas fa-times"></i> SIRE ERROR</span>';
                            } else {
                                return '<span class="badge badge-secondary" title="No verificado"><i class="fas fa-minus"></i> NO CONSULTADO</span>';
                            }
                        }
                    },
                    {
                        data: null,
                        width: '10%',
                        title: 'ESTADO SUNAT',
                        render: function(data, type, row) {
                            // Solo mostrar estado para facturas y boletas
                            if (row.tipo_documento_id == 100) {
                                return '<span class="badge badge-secondary">TICKET</span>';
                            }

                            // Determinar estado basado en enviado_sunat y estado_sunat
                            if (row.enviado_sunat == 0) {
                                return '<span class="badge badge-warning"><i class="fas fa-clock"></i> PENDIENTE</span>';
                            } else if (row.enviado_sunat == 1 && row.estado_sunat == 1) {
                                return '<span class="badge badge-success"><i class="fas fa-check"></i> ACEPTADO</span>';
                            } else if (row.enviado_sunat == 1 && row.estado_sunat == 0) {
                                return '<span class="badge badge-danger"><i class="fas fa-times"></i> RECHAZADO</span>';
                            } else if (row.enviado_sunat == 1 && row.estado_sunat == 2) {
                                return '<span class="badge badge-dark"><i class="fas fa-ban"></i> ANULADO</span>';
                            } else if (row.enviado_sunat == 1 && row.estado_sunat == 3) {
                                return '<span class="badge badge-warning"><i class="fas fa-exclamation-triangle"></i> CON OBS.</span>';
                            } else {
                                return '<span class="badge badge-info"><i class="fas fa-spinner fa-spin"></i> PROCESANDO</span>';
                            }
                        }
                    },
                    {
                        data: 'id',
                        width: '11%',
                        orderable: false,
                        render: function(data, type, row) {
                            let actions = [];
                            actions.push(`<div class="btn-group">`);
                            if ((row.enviado_sunat == 1 && row.estado_sunat != 2 && (row
                                    .tipo_documento_id == 1 || row
                                    .tipo_documento_id == 3)) || row.tipo_documento_id == 100) {
                                actions.push(`
                            <a href="{{ url('admin/ticket/printpdf') }}/${data}" 
                               target="_blank" 
                               class="btn btn-xs btn-danger" 
                               data-toggle="tooltip" 
                               title="Descargar PDF">
                                <i class="fa fa-file-pdf"></i>
                            </a>
                            <a href="javascript:void(0)" 
                               onclick="openTicketModal('{{ url('admin/ticket/printhtml') }}/${data}', 'Ticket ${row.serie}-${row.numero}')"
                               class="btn btn-xs btn-info" 
                               data-toggle="tooltip" 
                               title="Ver Ticket">
                                <i class="fas fa-receipt"></i>
                            </a>
                            <a href="javascript:void(0)" 
                               class="btn btn-xs btn-primary print_ticket" 
                               data-toggle="tooltip" 
                               title="Imprimir">
                                <i class="fa fa-print"></i></a>`);
                            }
                            if (row.tipo_documento_id != 100) {
                                actions.push(`<a href="javascript:void(0)" 
                               class="btn btn-xs btn-secondary ver_estado" 
                               data-toggle="tooltip" 
                               title="Ver Estado">
                                <i class="fa fa-eye"></i>
                            </a>`);
                            }
                            // Botón eliminar siempre visible
                            if (row.tipo_documento_id != 100 && row.estado_sunat == 1) {
                                actions.push(`<a href="javascript:void(0)" 
                                class="btn btn-xs btn-danger eliminarcompro" 
                                data-toggle="tooltip" 
                                title="Eliminar">
                                    <i class="fa fa-trash"></i>
                                </a>`);
                            }
                            actions.push('</div>');
                            return actions.join('');
                        }
                    }
                ],
                dom: '<"row"<"col-sm-12 col-md-6"B><"col-sm-12 col-md-6"f>>' +
                    '<"row"<"col-sm-12"tr>>' +
                    '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
                buttons: [{
                        extend: 'copy',
                        text: '<i class="fas fa-copy"></i> Copiar',
                        className: 'btn btn-secondary btn-sm',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<i class="fas fa-file-excel"></i> Excel',
                        className: 'btn btn-success btn-sm',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    },
                    {
                        extend: 'pdf',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger btn-sm',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print"></i> Imprimir',
                        className: 'btn btn-info btn-sm',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    }
                ],
                order: [
                    [0, 'desc']
                ],
                pageLength: 10,
                lengthMenu: [
                    [10, 25, 50, -1],
                    [10, 25, 50, "Todos"]
                ],
                initComplete: function() {
                    // Inicializar tooltips después de que la tabla se carga
                    $('[data-toggle="tooltip"]').tooltip();
                },
                drawCallback: function() {
                    // Reinicializar tooltips después de cada redibujado
                    $('[data-toggle="tooltip"]').tooltip();
                }
            });

            $('#lista_comprobantes tbody').on('click', '.print_ticket', function() {
                var data = dtable.row($(this).parents('tr')).data();
                $.get("{{ url('admin/ticket/printid/') }}/" + data.id, function(rpta, status) {
                    $.post("http://localhost/printermax/public/api/printer", {
                        datos: JSON.stringify(rpta.datos)
                    });
                    Swal.fire({
                        title: "Imprimir",
                        text: "ticket ...",
                        icon: "success",
                        timer: 1500,
                        showConfirmButton: false,
                        allowOutsideClick: false
                    });
                });
            });

            $('#lista_comprobantes tbody').on('click', '.ver_estado', function() {
                var data = dtable.row($(this).parents('tr')).data();

                // Preparar datos para el modal
                $('#sire_comprobante_id').val(data.id);
                $('#sire_serie_numero').text(data.serie + '-' + data.numero);
                $('#sire_fecha').text(moment(data.fecha_de_emision).format('DD/MM/YYYY'));
                $('#sire_cliente').text(data.razon_social);
                $('#sire_total').text('S/ ' + parseFloat(data.total_a_pagar).toFixed(2));

                // Determinar periodo YYYYMM
                var fecha = new Date(data.fecha_de_emision);
                var periodo = moment(fecha).format('YYYYMM');
                $('#sire_comprobante_periodo').val(periodo);

                // Renderizar estado SUNAT (copiado de la logica de columna)
                var htmlEstadoSunat = '';
                if (data.enviado_sunat == 0) htmlEstadoSunat =
                    '<span class="badge badge-warning">PENDIENTE</span>';
                else if (data.enviado_sunat == 1 && data.estado_sunat == 1) htmlEstadoSunat =
                    '<span class="badge badge-success">ACEPTADO</span>';
                else if (data.enviado_sunat == 1 && data.estado_sunat == 0) htmlEstadoSunat =
                    '<span class="badge badge-danger">RECHAZADO</span>';
                else if (data.enviado_sunat == 1 && data.estado_sunat == 2) htmlEstadoSunat =
                    '<span class="badge badge-dark">ANULADO</span>';
                else htmlEstadoSunat = '<span class="badge badge-info">PROCESANDO</span>';
                $('#view_estado_sunat').html(htmlEstadoSunat);

                // Renderizar estado SIRE
                var htmlEstadoSire = '';
                var mostrarBotonSire = false;

                if (data.estado_sire == 1) {
                    htmlEstadoSire =
                        '<span class="badge badge-success"><i class="fas fa-check-circle"></i> ENCONTRADO EN SIRE</span>';
                } else if (data.estado_sire == 2) {
                    htmlEstadoSire =
                        '<span class="badge badge-danger"><i class="fas fa-times-circle"></i> NO COMPATIBLE / ERROR</span>';
                    mostrarBotonSire = true;
                } else {
                    htmlEstadoSire =
                        '<span class="badge badge-secondary"><i class="fas fa-question-circle"></i> NO VERIFICADO</span>';
                    mostrarBotonSire = true;
                }
                $('#view_estado_sire').html(htmlEstadoSire);

                // Botones de accion
                var buttonsHtml = '';
                if (mostrarBotonSire) {
                    buttonsHtml += `<button class="btn btn-info" onclick="iniciarConsultaSire('${periodo}')">
                                    <i class="fas fa-sync"></i> Verificar en RVIE (${periodo})
                                   </button>`;
                }
                // Agregar boton para 'CheckStatus' antiguo (OSE) si se desea mantener funcionalidad manual
                buttonsHtml += ` <button class="btn btn-outline-secondary ml-2" onclick="checkSunatStatus(${data.id})">
                                    <i class="fas fa-search"></i> Consultar Estado SUNAT (CDR)
                                 </button>`;

                $('#sire_actions_default').html(buttonsHtml);
                $('#sire_response_container').hide();
                $('#sire_loading_area').hide();

                $('#modalSireStatus').modal('show');
            });

            // Logica para el boton general de SIRE
            $('#btn-sire-general').click(function() {
                Swal.fire({
                    title: 'Descargar Propuesta RVIE',
                    text: 'Ingrese el periodo a descargar (Formato YYYYMM)',
                    input: 'text',
                    inputValue: moment().format('YYYYMM'),
                    showCancelButton: true,
                    confirmButtonText: 'Descargar',
                    cancelButtonText: 'Cancelar',
                    inputValidator: (value) => {
                        if (!value || !/^\d{6}$/.test(value)) {
                            return 'Necesitas escribir un periodo válido (Ej: 202401)'
                        }
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        iniciarConsultaSire(result.value);
                    }
                });
            });

            // Funciones Globales para SIRE
            window.iniciarConsultaSire = function(periodo) {
                // UI Loading
                $('#sire_actions_default').hide();
                $('#sire_loading_area').show();
                $('#sire_loading_msg').text('Solicitando descarga de propuesta...');

                // Paso 1: Solicitar Ticket
                $.ajax({
                    url: "{{ url('admin/comprobantes/sire/solicitar') }}/" + periodo,
                    type: 'GET',
                    success: function(resp) {
                        if (resp.success && resp.data.numTicket) {
                            var ticket = resp.data.numTicket;
                            $('#sire_loading_msg').text('Ticket generado: ' + ticket +
                                '. Esperando generación...');
                            pollTicketStatus(ticket, periodo);
                        } else {
                            mostrarErrorSire(resp.message || 'Error al solicitar ticket');
                        }
                    },
                    error: function(err) {
                        mostrarErrorSire('Error de conexión al solicitar ticket');
                    }
                });
            };

            function pollTicketStatus(ticket, periodo, intentos = 0) {
                if (intentos > 20) { // Timeout aprox 60+ seg
                    mostrarErrorSire('Tiempo de espera agotado para la generación del reporte (Timeout).');
                    return;
                }

                setTimeout(function() {
                    $.ajax({
                        // Se agrega parametro periodo necesario para el nuevo endpoint (Path Param)
                        url: "{{ url('admin/comprobantes/sire/ticket') }}/" + ticket + "/" +
                            periodo,
                        type: 'GET',
                        success: function(resp) {
                            if (resp.success) {
                                // Verificar si ya tenemos filename (indicador de completado)
                                if (resp.filename) {
                                    descargarYProcesar(ticket, periodo);
                                } else {
                                    // Seguir esperando
                                    $('#sire_loading_msg').text(
                                        'Procesando en SUNAT... (Intento ' + (intentos +
                                            1) + ')');
                                    pollTicketStatus(ticket, periodo, intentos + 1);
                                }
                            } else {
                                // Si da error 'real', mostrar. Pero si es solo 'no listo' (raro con success=false), reintentar?
                                // Por ahora mostrar error logueado
                                mostrarErrorSire(resp.message);
                            }
                        },
                        error: function() {
                            // Error de red
                            pollTicketStatus(ticket, periodo, intentos + 1);
                        }
                    });
                }, 3000);
            }

            function descargarYProcesar(ticket, periodo) {
                $('#sire_loading_msg').text('Descargando archivo ZIP y procesando...');

                $.ajax({
                    // NOTA: El endpoint descarga usa 'ticket' pero internamente consulta el filename
                    // O debemos actualizar el endpoint de JS para usar el filename si ya lo tenemos?
                    // Mi backend 'descargarPropuesta($ticket...)' ya hace el trabajo de volver a consultar el filename.
                    // Asi que mantenemos la llamada con ticket.
                    url: "{{ url('admin/comprobantes/sire/descargar') }}/" + ticket + "/" + periodo,
                    type: 'GET',
                    success: function(resp) {
                        if (resp.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Proceso Exitoso',
                                text: resp.message
                            }).then(() => {
                                $('#modalSireStatus').modal('hide');
                                dtable.ajax.reload(null, false);
                            });
                        } else {
                            if (resp.message && resp.message.includes('aún no está listo')) {
                                // Fallback por si acaso
                                $('#sire_loading_msg').text('Sincronizando...');
                                pollTicketStatus(ticket, periodo);
                            } else {
                                mostrarErrorSire(resp.message);
                            }
                        }
                    },
                    error: function(err) {
                        mostrarErrorSire('Error al enviar solicitud de descarga.');
                    }
                });
            }

            function mostrarErrorSire(msg) {
                $('#sire_loading_area').hide();
                $('#sire_actions_default').show();
                Swal.fire('Error', msg, 'error');
            }

            window.checkSunatStatus = function(id) {
                $.ajax({
                    url: "{{ url('admin/comprobantes/checkStatus') }}",
                    type: "POST",
                    data: {
                        comprobante_id: id
                    },
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Consultando OSE...',
                            showConfirmButton: false,
                            didOpen: () => Swal.showLoading()
                        });
                    },
                    success: function(response) {
                        Swal.fire(response.success ? "Info" : "Error", response.message, response
                            .success ? "info" : "error");
                        if (response.success) dtable.ajax.reload(null, false);
                    },
                    error: function() {
                        Swal.fire("Error", "Fallo consulta", "error");
                    }
                });
            }



            // Función para enviar Resumen Diario
            window.enviarResumenDiario = function() {
                var fecha = $('#fecha_resumen').val();
                if (!fecha) {
                    Swal.fire('Error', 'Seleccione una fecha', 'warning');
                    return;
                }

                $.ajax({
                    url: "{{ url('admin/comprobantes/resumen-diario') }}",
                    type: "POST",
                    data: {
                        fecha: fecha
                    },
                    beforeSend: function() {
                        $('#resumen_loading').show();
                        $('.btn-purple').prop('disabled', true);
                    },
                    success: function(response) {
                        $('#resumen_loading').hide();
                        $('.btn-purple').prop('disabled', false);

                        if (response.success) {
                            $('#modalResumenDiario').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Resumen Enviado',
                                text: response.message + (response.ticket ? '\nTicket: ' +
                                    response
                                    .ticket : '')
                            });
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(err) {
                        $('#resumen_loading').hide();
                        $('.btn-purple').prop('disabled', false);
                        Swal.fire('Error', 'Ocurrió un error interno', 'error');
                        console.error(err);
                    }
                });
            }

            $('#lista_comprobantes tbody').on('click', '.eliminarcompro', function() {
                var data = dtable.row($(this).parents('tr')).data();

                // Mostrar confirmación con SweetAlert
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "Este comprobante será eliminado y no podrás revertir esta acción.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Enviar la petición si el usuario confirma
                        $.ajax({
                            url: "{{ url('admin/comprobantes/anularComprobante') }}",
                            type: "POST",
                            data: {
                                comprobante_id: data.id
                            },
                            beforeSend: function() {
                                // Mostrar loading
                                Swal.fire({
                                    title: 'Procesando...',
                                    text: 'Por favor espere mientras se anula el comprobante.',
                                    allowOutsideClick: false,
                                    allowEscapeKey: false,
                                    showConfirmButton: false,
                                    didOpen: () => {
                                        Swal.showLoading();
                                    }
                                });
                            },
                            success: function(response) {
                                // Mostrar alerta con el resultado
                                Swal.fire({
                                    title: response.success ?
                                        "Comprobante Anulado" : "Error",
                                    text: response.message,
                                    icon: response.success ? "success" :
                                        "error",
                                    timer: 3000,
                                    showConfirmButton: false
                                });

                                // Opcional: Actualizar tabla o realizar acciones posteriores
                                if (response.success) {
                                    dtable.ajax.reload(); // Recargar tabla
                                }
                            },
                            error: function() {
                                // Mostrar alerta de error
                                Swal.fire({
                                    title: "Error",
                                    text: "No se pudo anular el comprobante. Inténtalo nuevamente.",
                                    icon: "error",
                                    timer: 3000,
                                    showConfirmButton: false
                                });
                            }
                        });
                    }
                });
            });
            $('#busqueda').keydown(function(event) {
                var keyCode = (event.keyCode ? event.keyCode : event.which);
                if (keyCode == 13) {
                    $('#buscar').trigger('click');
                }
            });
            $("#buscar").click(function() {
                dtable.ajax.reload();
            });

            // Función para actualizar estadísticas de SUNAT
            function actualizarEstadisticasSunat() {
                $.ajax({
                    url: "{{ url('admin/comprobantes/estadisticas-jobs') }}",
                    type: "GET",
                    success: function(response) {
                        if (response.success) {
                            const data = response.data;
                            $('#pendientes-count').text(data.pendientes);
                            $('#procesando-count').text(data.procesando);
                            $('#exitosos-count').text(data.exitosos);
                            $('#fallidos-count').text(data.fallidos);

                            // Mostrar panel solo si hay actividad
                            if (data.total > 0) {
                                $('#sunat-status-panel').show();

                                // Cambiar color del panel según el estado
                                const panel = $('#sunat-status-panel');
                                panel.removeClass(
                                    'alert-info alert-warning alert-danger alert-success');

                                if (data.fallidos > 0) {
                                    panel.addClass('alert-danger');
                                } else if (data.procesando > 0 || data.pendientes > 0) {
                                    panel.addClass('alert-warning');
                                } else {
                                    panel.addClass('alert-success');
                                }
                            } else {
                                $('#sunat-status-panel').hide();
                            }
                        }
                    },
                    error: function() {
                        console.log('Error al obtener estadísticas de SUNAT');
                    }
                });
            }

            // Actualizar estadísticas cada 10 segundos
            actualizarEstadisticasSunat();
            setInterval(actualizarEstadisticasSunat, 10000);

            // Auto-procesar jobs cada 30 segundos si hay pendientes
            function autoProcesarJobs() {
                $.ajax({
                    url: "{{ url('admin/queue/status') }}",
                    type: "GET",
                    success: function(response) {
                        if (response.pending > 0) {
                            // Hay jobs pendientes, procesarlos
                            $.ajax({
                                url: "{{ url('admin/queue/process') }}",
                                type: "GET",
                                data: {
                                    token: '{{ config('queue.token', 'default-token') }}'
                                },
                                success: function(result) {
                                    console.log('Jobs procesados automáticamente:', result);
                                },
                                error: function() {
                                    console.log('Error al procesar jobs automáticamente');
                                }
                            });
                        }
                    }
                });
            }

            // Ejecutar auto-procesamiento cada 30 segundos
            setInterval(autoProcesarJobs, 30000);
            // Ejecutar inmediatamente al cargar
            setTimeout(autoProcesarJobs, 5000);

            // Actualizar tabla cada 30 segundos para reflejar cambios de estado
            setInterval(function() {
                dtable.ajax.reload(null, false); // false = no resetear paginación
            }, 30000);

            // Manejar clic en botón procesar pendientes
            $(document).on('click', '#procesar-pendientes', function() {
                const btn = $(this);
                const originalText = btn.html();

                Swal.fire({
                    title: '¿Procesar comprobantes pendientes?',
                    text: 'Se enviarán todos los comprobantes pendientes a SUNAT en segundo plano.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, procesar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        btn.prop('disabled', true).html(
                            '<i class="fas fa-spinner fa-spin"></i> Procesando...');

                        $.ajax({
                            url: "{{ url('admin/comprobantes/procesar-pendientes') }}",
                            type: "POST",
                            success: function(response) {
                                btn.prop('disabled', false).html(originalText);

                                Swal.fire({
                                    title: response.success ? 'Procesado' :
                                        'Error',
                                    text: response.message,
                                    icon: response.success ? 'success' :
                                        'error',
                                    timer: 3000,
                                    showConfirmButton: false
                                });

                                if (response.success) {
                                    // Actualizar estadísticas inmediatamente
                                    setTimeout(actualizarEstadisticasSunat, 1000);
                                }
                            },
                            error: function() {
                                btn.prop('disabled', false).html(originalText);
                                Swal.fire({
                                    title: 'Error',
                                    text: 'No se pudo procesar la solicitud',
                                    icon: 'error',
                                    timer: 3000,
                                    showConfirmButton: false
                                });
                            }
                        });
                    }
                });
            });
        });
    </script>
    @include('admin.modals.ticket_viewer')
@stop
