@extends('adminlte::page')
@section('title', 'Categorias')

@section('content_header')
@stop

@section('content')
    <!-- Main content -->
    <div class="content">
        <div class="container-fluid">
            <div style="height: 5px;"></div>
            <div class="row">
                <div class="col-lg-8">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Medidas Según SUNAT</h3>
                            <div class="card-tools align-items-end"></div>
                        </div>
                        <div class="card-body table-responsive">
                            <table id="lista_medidas" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>UNIDAD</th>
                                        <th>DESCRIPCION</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <!-- /.card -->
                </div>
                <div class="col-lg-4 formulario">
                    <form id="frm_producto">

                        {{-- Themes + icons --}}
                        <x-adminlte-button id="nuevo" type="reset" class="btn-sm bg-gradient-success mb-3"
                            label="Nuevo" icon="fa fa-plus-circle" />
                        <x-adminlte-button id="guardar" class="btn-sm bg-gradient-info mb-3" label="Guardar"
                            icon="fa fa-save" />

                        {{-- With prepend slot --}}
                        <x-adminlte-input name="Id" label="Id" placeholder="Id Producto"
                            label-class="text-lightblue" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fas fa-hashtag text-lightblue"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>

                        {{-- With append slot, number type and sm size --}}
                        <x-adminlte-input name="unidad" label="Unidad" placeholder="Unidad"
                            igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fa fa-cubes"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>
                        {{-- With append slot, number type and sm size --}}
                        <x-adminlte-input name="descripcion" label="Descripcion" placeholder="Descripción Medida"
                            igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fa fa-cubes"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>
                        {{-- Example with placeholder (for Select) --}}
                        <x-adminlte-select name="estado" label="Estado" label-class="text-lightblue" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text bg-gradient-info col-xs-3">
                                    <i class="fas fa-car-side"></i>
                                </div>
                            </x-slot>
                            <x-adminlte-options :options="['Deshabilitado', 'Habilitado']" placeholder="Seleccione una Opción..." />
                        </x-adminlte-select>

                    </form>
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
    <!--link rel="stylesheet" href="/css/admin_custom.css"-->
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
@section('plugins.Toastr', true)
@section('plugins.Sweetalert2', true)
@section('js')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            var dtable = $('#lista_medidas').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ url('admin/medida/list') }}",
                    dataType: "json",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                },
                columns: [{
                        data: 'medida_id'
                    },
                    {
                        data: 'medida_codigo_unidad'
                    },
                    {
                        data: 'medida_nombre'
                    },
                    {
                        data: 'medida_activo',
                        render: function(data, type, row, meta) {
                            icon = row.medida_activo == 0 ? "fa fa-times-circle text-danger" :
                                "fa fa-check text-success";
                            var mas =
                                '<button id="ver_producto" class="btn btn-outline-link text-success" ><i class="fa fa-eye"></i></button>';
                            var men =
                                '<button id="editar_producto" class="btn btn-outline-link text-primary"><i class="fa fa-edit"></i></button>';
                            var eli =
                                '<button class="btn btn-outline-link "><i class="' + icon +
                                '"></i></button>';
                            return mas + men + eli
                        }
                    },
                ],
                fnRowCallback: function(nRow, aData, iDisplayIndex, iDisplayIndexFull) {
                    switch (aData.medida_activo) {
                        case 0:
                            $(nRow).addClass('bg-dark');
                            break;
                        default:
                    }
                    return nRow;
                },
                dom: 'Bfrtip',


            });
            $('#lista_medidas tbody').on('click', 'button', function() {});
            $('#busqueda').keydown(function(event) {
                var keyCode = (event.keyCode ? event.keyCode : event.which);
                if (keyCode == 13) {
                    $('#buscar').trigger('click');
                }
            });
            $('#lista_medidas tbody').on('click', '#ver_producto', function() {
                var data = dtable.row($(this).parents('tr')).data();
                $(".formulario .form-control").prop("disabled", true);
                $("#Id").val(data.medida_id);
                $("#unidad").val(data.medida_codigo_unidad);
                $("#descripcion").val(data.medida_nombre);
                $("#estado").val(data.medida_activo).change();
            });
            $('#lista_medidas tbody').on('click', '#editar_producto', function() {
                var data = dtable.row($(this).parents('tr')).data();
                $(".formulario .form-control").prop("disabled", true);
                $("#Id").val(data.medida_id);
                $("#unidad").val(data.medida_codigo_unidad);
                $("#descripcion").val(data.medida_nombre);
                $("#estado").val(data.medida_activo).change().prop("disabled", false);
            });

            $("#buscar").click(function() {
                dtable.ajax.reload();
            });

            $("#nuevo").click(function() {
                Swal.fire({
                        icon: 'error',
                        title: 'Opción Deshabilitada',
                        showConfirmButton: false,
                        timer: 1500
                    });
            });

            $("#guardar").click(function() {
                console.log($("#Id").val());
                medida_id = $("#Id").val();
                $.ajax({
                    url: "{{ url('admin/medida/store') }}",
                    method: 'post',
                    data: $("#frm_producto").serialize() + "&medida_id=" + medida_id +
                        "_token={{ csrf_token() }}",
                    success: function(data) {
                        dtable.ajax.reload();
                    }
                });

            });

        });
    </script>
@stop
