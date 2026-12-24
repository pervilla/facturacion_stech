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
                            <h3 class="card-title">Locales</h3>
                            <div class="card-tools align-items-end"></div>
                        </div>
                        <div class="card-body table-responsive">
                            <table id="lista_almacen" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>EMPRESA</th>
                                        <th>NOMBRE</th>
                                        <th>DIRECCION</th>
                                        <th>ENCARGADO</th>
                                        <th>TELEFONO</th>
                                        <th>PRINCIPAL</th>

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
                    <form id="frm_almacen">

                        {{-- Themes + icons --}}
                        <x-adminlte-button id="nuevo" type="reset" class="btn-sm bg-gradient-success mb-3"
                            label="Nuevo" icon="fa fa-plus-circle" />
                        <x-adminlte-button id="guardar" class="btn-sm bg-gradient-info mb-3" label="Guardar"
                            icon="fa fa-save" />

                        {{-- With prepend slot --}}
                        <x-adminlte-input name="Id" label="Id" placeholder="Id Almacen"
                            label-class="text-lightblue" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fas fa-hashtag text-lightblue"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>

                        {{-- Empresa select --}}
                        <x-adminlte-select name="empresa_id" label="Empresa" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fa fa-building"></i>
                                </div>
                            </x-slot>
                            <option value="">Seleccione una Empresa</option>
                            @foreach ($empresas as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->empresa }} ({{ $emp->ruc }})</option>
                            @endforeach
                        </x-adminlte-select>

                        {{-- With append slot, number type and sm size --}}
                        <x-adminlte-input name="alm_nombre" label="Nombre" placeholder="Nombre" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fa fa-cubes"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>

                        {{-- With append slot, number type and sm size --}}
                        <x-adminlte-input name="codigo_establecimiento" label="Código de establecimiento anexo SUNAT" placeholder="Ej: 0001" igroup-size="sm">
                            <x-slot name="prependSlot"><div class="input-group-text"><i class="fas fa-hashtag"></i></div></x-slot>
                        </x-adminlte-input>
                        <x-adminlte-input name="ubigeo" label="Ubigeo SUNAT" placeholder="Ej: 150103" igroup-size="sm">
                            <x-slot name="prependSlot"><div class="input-group-text"><i class="fas fa-map-pin"></i></div></x-slot>
                        </x-adminlte-input>
                        <x-adminlte-input name="alm_direccion" label="Dirección" placeholder="Dirección" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fa fa-cubes"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>

                        {{-- With append slot, number type and sm size --}}
                        <x-adminlte-input name="alm_encargado" label="Encargado" placeholder="Encargado" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fa fa-cubes"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>


                        {{-- With append slot, number type and sm size --}}
                        <x-adminlte-input name="alm_telefono" label="Teléfono" placeholder="Teléfono" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fa fa-cubes"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>

                        {{-- With append slot, number type and sm size --}}
                        <x-adminlte-input name="alm_principal" label="Principal" placeholder="Principal" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fa fa-cubes"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>

                        {{-- With append slot, number type and sm size --}}
                        <x-adminlte-input name="alm_color" label="Color" placeholder="Color" igroup-size="sm">
                            <x-slot name="prependSlot">
                                <div class="input-group-text">
                                    <i class="fa fa-cubes"></i>
                                </div>
                            </x-slot>
                        </x-adminlte-input>

                        {{-- Example with placeholder (for Select) --}}
                        <x-adminlte-select name="alm_estado" label="Estado" label-class="text-lightblue" igroup-size="sm">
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

@section('js')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            var dtable = $('#lista_almacen').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ url('admin/almacenes/list') }}",
                    dataType: "json",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                },
                columns: [{
                        data: 'alm_id'
                    },
                    {
                        data: 'empresa_nombre'
                    },
                    {
                        data: 'alm_nombre'
                    },
                    {
                        data: 'alm_direccion'
                    },
                    {
                        data: 'alm_encargado'
                    },
                    {
                        data: 'alm_telefono'
                    },
                    {
                        data: 'alm_principal'
                    },
                    {
                        data: 'alm_estado',
                        render: function(data, type, row, meta) {
                            icon = row.alm_estado == 0 ? "fa fa-times-circle text-danger" :
                                "fa fa-check text-success";
                            var mas =
                                '<button id="ver_almacen" class="btn btn-outline-link text-success" ><i class="fa fa-eye"></i></button>';
                            var men =
                                '<button id="editar_almacen" class="btn btn-outline-link text-primary"><i class="fa fa-edit"></i></button>';
                            var eli =
                                '<button class="btn btn-outline-link "><i class="' + icon +
                                '"></i></button>';
                            return mas + men + eli
                        }
                    },
                ],
                fnRowCallback: function(nRow, aData, iDisplayIndex, iDisplayIndexFull) {
                    switch (aData.alm_estado) {
                        case 0:
                            $(nRow).addClass('bg-dark');
                            break;
                        default:
                    }
                    return nRow;
                },
                dom: 'Bfrtip',


            });
            $('#lista_almacen tbody').on('click', 'button', function() {});
            $('#busqueda').keydown(function(event) {
                var keyCode = (event.keyCode ? event.keyCode : event.which);
                if (keyCode == 13) {
                    $('#buscar').trigger('click');
                }
            });
            $('#lista_almacen tbody').on('click', '#ver_almacen', function() {
                var data = dtable.row($(this).parents('tr')).data();
                $(".formulario .form-control").prop("disabled", true);
                $("#Id").val(data.alm_id);
                $("#empresa_id").val(data.empresa_id).change();
                $("#alm_nombre").val(data.alm_nombre);
                $("#alm_direccion").val(data.alm_direccion);
                $("#codigo_establecimiento").val(data.codigo_establecimiento);
                $("#ubigeo").val(data.ubigeo);
                $("#alm_encargado").val(data.alm_encargado);
                $("#alm_telefono").val(data.alm_telefono);
                $("#alm_principal").val(data.alm_principal);
                $("#alm_color").val(data.alm_color);
                $("#alm_estado").val(data.alm_estado).change();
            });
            $('#lista_almacen tbody').on('click', '#editar_almacen', function() {
                var data = dtable.row($(this).parents('tr')).data();
                $(".formulario .form-control").prop("disabled", false);
                $("#Id").val(data.alm_id).prop("disabled", true);
                $("#empresa_id").val(data.empresa_id).change();
                $("#alm_nombre").val(data.alm_nombre);
                $("#alm_direccion").val(data.alm_direccion);
                $("#codigo_establecimiento").val(data.codigo_establecimiento);
                $("#ubigeo").val(data.ubigeo);
                $("#alm_encargado").val(data.alm_encargado);
                $("#alm_telefono").val(data.alm_telefono);
                $("#alm_principal").val(data.alm_principal);
                $("#alm_color").val(data.alm_color);
                $("#alm_estado").val(data.alm_estado).change();
            });

            $("#buscar").click(function() {
                dtable.ajax.reload();
            });

            $("#nuevo").click(function() {
                $(".formulario .form-control").prop("disabled", false);
                $("#Id").val('').prop("disabled", true);
            });

            $("#guardar").click(function() {
                console.log($("#Id").val());
                alm_id = $("#Id").val();
                $.ajax({
                    url: "{{ url('admin/almacenes/store') }}",
                    method: 'post',
                    data: $("#frm_almacen").serialize() + "&alm_id=" + alm_id +
                        "_token={{ csrf_token() }}",
                    success: function(data) {
                        dtable.ajax.reload();
                    }
                });

            });

        });
    </script>
@stop
