@extends('adminlte::page')
@section('title', 'Empresa')

@section('content_header')
    <style>
        .card-header .fa {
            transition: .3s transform ease-in-out;
        }

        .card-header .collapsed .fa {
            transform: rotate(90deg);
        }
    </style>
@stop
@section('content')

    <div class="content">
        <div class="content-fluid">
            <div style="height: 5px;"></div>
            <div class="row">
                
                <!-- /.col -->
                <div class="col-md-4">
                    <div class="card card-primary card-outline">
                        <div class="card-body">
                            <input id="comprobante_id" name="comprobante_id" id="comprobante_id" type="number" value="{{ $comprobante_id }}">
                            <div class="form-group">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="fa fa-id-card"></i></span>
                                            </div>
                                            <select class="form-control" name="tipo_documento" id="tipo_documento"
                                                required="">
                                                <option data-tclie="">Seleccionar</option>
                                                @foreach ($tipo_documentos as $value_tipo_documentos)
                                                    <option value="{{ $value_tipo_documentos['tipo_documento_id'] }}"
                                                        data-serie="{{ $value_tipo_documentos['serie'] }}"
                                                        data-tclie="{{ $value_tipo_documentos['tipo_documento_id'] == 1
                                                            ? 2
                                                            : ($value_tipo_documentos['tipo_documento_id'] == 3
                                                                ? 1
                                                                : '') }}">
                                                        {{ $value_tipo_documentos['tipo_documento'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <div class="input-group date" id="fecha_emision" data-target-input="nearest">
                                                <input type="text" class="form-control datetimepicker-input"
                                                    data-target="#fecha_emision">
                                                <div class="input-group-append" data-target="#fecha_emision"
                                                    data-toggle="datetimepicker">
                                                    <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- /.form group -->
                            <div class="form-group">
                                <div class="row">
                                    <div class="col-10">
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="fa fa-id-badge"></i></span>
                                            </div>
                                            <input type="text" class="form-control" id="serie" name="serie"
                                                placeholder="Serie" />
                                            <input type="numeric" class="form-control" id="numero" name="numero"
                                                placeholder="Número" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Date mm/dd/yyyy -->
                            <div class="row">
                                <x-adminlte-select2 name="cliente" data-placeholder="Razón Social / Nombres"
                                    fgroup-class="col-12">
                                    <x-slot name="prependSlot">
                                        <div class="input-group-text">
                                            <i class="fa fa-user"></i>
                                        </div>
                                    </x-slot>
                                    <x-slot name="appendSlot">
                                        <x-adminlte-button label="" data-toggle="modal" data-target="#modalCliente"
                                            class="input-group-text bg-gradient-info" icon="fas fa-plus" />
                                    </x-slot>
                                </x-adminlte-select2>
                            </div>
                            <!-- /.form group -->
                            <!-- Date mm/dd/yyyy -->
                            <div class="form-group">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-share-square"></i></span>
                                    </div>
                                    <input type="text" id='ruc' name='ruc' class="form-control"
                                        placeholder="RUC/DNI">
                                </div>
                            </div>
                            <!-- /.form group -->

                            <!-- phone mask -->
                            <div class="form-group">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-home"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="domicilio1" name="domicilio1"
                                        placeholder="DIRECCIÓN" />
                                </div>
                                <!-- /.input group -->
                            </div>
                            <!-- /.form group -->
                            <!-- phone mask -->
                            <div class="form-group">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-phone"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="telefono_movil_1"
                                        name="telefono_movil_1" placeholder="TELEFONO" />
                                    <input type="hidden" id="estado" name="estado" />
                                </div>
                                <!-- /.input group -->
                            </div>
                            <!-- phone mask -->
                            <div class="form-group">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-car"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="observaciones" name="observaciones"
                                        placeholder="Observaciones" />
                                    <input type="hidden" id="estado" name="estado" />
                                </div>
                                <!-- /.input group -->
                            </div>

                        </div>
                        <div class="card-footer">
                            <div class="btn-group" role="group" aria-label="Facturacion">
                                <button type="button" class="btn btn-primary" id="cpguarda">Guardar</button>
                                <button type="button" class="btn btn-success" id="cpcancela">Cancelar</button>
                            </div>
                        </div>

                    </div>
                </div>
                <!-- /.col -->
            </div>
            <!-- Fin Row Principal -->

           





        </div>
    </div>

@stop
@section('plugins.Bootstrapdatepicker', true)
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugin', true)

@section('plugins.Select2', true)
@section('plugins.Stepper', true)
@section('plugins.SweetSwal.fire2', true)
@section('plugins.Sweetalert2', true)
@section('js')
    <script type="text/javascript">
        $(function() {
            $('[data-toggle="tooltip"]').tooltip();
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            $(document).on('keydown', function(event) {
                if (event.key == "Escape") {
                    $("[name='search']").val('');
                    $("[name='search']").focus();
                }
            });


            $("#cpguarda").click(function() {
                if (parseFloat($("#table_total").val()) == 0) {
                    Swal.fire({
                        icon: 'error',
                        title: 'El Total tiene que ser mayor a cero!',
                        showConfirmButton: false,
                        timer: 1500
                    });
                } else {
                    Swal.fire({
                        title: "Guardando...",
                        text: "Por favor espere...",
                        icon: "info",
                        showConfirmButton: false,
                        allowOutsideClick: false
                    });
                    $.post("{{ url('admin/comprobantes/store') }}", {
                            "_token": "{{ csrf_token() }}",
                            comprobante_id: $("#comprobante_id").val(),
                            id_cliente: $("select#cliente option:checked").val(),
                            value_cliente: $("select#cliente option:checked").text(),
                            tipo_documento_id: $("#tipo_documento option:selected").val(),
                            fecha_emision: $("#fecha_emision").data('datepicker').getFormattedDate(
                                'yyyy-mm-dd'),
                            serie: $("input#serie").val(),
                            numero: $("input#numero").val(),
                            observaciones: $("input#observaciones").val(),
                            reenvio: 1
                        },
                        function(rpta) {
                            $.post("http://localhost/printermax/public/api/printer", {
                                datos: JSON.stringify(rpta.datos)
                            });
                        }, "json").done(function(rpta) {
                        Swal.fire({
                            title: "Buenas Noticias ...",
                            text: "Comprobante Guardado",
                            icon: "success",
                            showConfirmButton: false,
                            allowOutsideClick: false
                        });
                        setTimeout(function() {
                            Swal.close();
                            location.reload(true);
                        }, 3000);
                    });
                }
            });

            //Date picker
            $('#fecha_emision').datepicker({
                format: 'dd/mm/yyyy',
                formatSubmit: 'yyyy-mm-dd hh:mm:ss',
                startDate: '-30d',
                autoclose: true
            }).datepicker("setDate", new Date()).datepicker({
                minDate: 30
            });

        })
    </script>
@stop
