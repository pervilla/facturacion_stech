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
                                    {{-- Prepend slot and custom ranges enables --}}
                                    @php
                                        $config = [
                                            'timePicker' => false,
                                            'startDate' => "js:moment().format('01/MM/YYYY');",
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
                $.ajax({
                    url: "{{ url('admin/comprobantes/checkStatus') }}",
                    type: "POST",
                    data: {
                        comprobante_id: data.id
                    },
                    beforeSend: function() {
                        // Mostrar loading
                        Swal.fire({
                            title: 'Procesando...',
                            text: 'Por favor espere mientras se verifica el estado',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                    },
                    success: function(response) {
                        showAlert(
                            response.success ? "Estado del Comprobante" : "Error",
                            response.message,
                            response.success ? "info" : "error", 3000
                        );
                    },
                    error: function() {
                        showAlert("Error", "No se pudo verificar el estado", "error", 3000);
                    }
                });

            });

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
