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
                            <h3 class="card-title">Productos</h3>
                            <div class="card-tools align-items-end"></div>
                        </div>
                        <div class="card-body table-responsive">
                            <table id="lista_categorias" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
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
                    <table id="lista_usuarios" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>DESCRIPCION</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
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
        var alm_id = 0;
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            var dtable = $('#lista_categorias').DataTable({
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
                        data: 'alm_nombre'
                    },
                    {
                        data: 'alm_estado',
                        render: function(data, type, row, meta) {
                            icon = row.alm_estado == 0 ? "fa fa-times-circle text-danger" :
                                "fa fa-check text-success";
                            var mas =
                                '<button id="ver_usuarios" class="btn btn-outline-link text-success" ><i class="fa fa-users"></i></button>';
                            var men =
                                '';
                            var eli =
                                '<button class="btn btn-outline-link "><i class="' + icon +
                                '"></i></button>';
                            return mas + men + eli
                        }
                    },
                ],
                fnRowCallback: function(nRow, aData, iDisplayIndex, iDisplayIndexFull) {
                    switch (aData.cat_estado) {
                        case 0:
                            $(nRow).addClass('bg-dark');
                            break;
                        default:
                    }
                    return nRow;
                },
                dom: 'Bfrtip',
            });
            $('#lista_categorias tbody').on('click', 'button', function() {});
            $('#busqueda').keydown(function(event) {
                var keyCode = (event.keyCode ? event.keyCode : event.which);
                if (keyCode == 13) {
                    $('#buscar').trigger('click');
                }
            });
            $('#lista_categorias tbody').on('click', '#ver_usuarios', function() {
                var data = dtable.row($(this).parents('tr')).data();
                alm_id = data.alm_id;
                dtableUsers.ajax.reload();
            });
            $('#lista_usuarios tbody').on('change', '#statusAlm', function() {
                var data = dtableUsers.row($(this).parents('tr')).data();
                console.log(data.id);
                $.post("{{ url('admin/user/almacen/store') }}", {
                    "_token": "{{ csrf_token() }}",
                    user_id: data.id,
                    alm_id: alm_id,
                }, function(htmlexterno) {});
            });
            var dtableUsers = $('#lista_usuarios').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ url('admin/user/almacen/list') }}",
                    dataType: "json",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: {
                        alm_id: function() {
                            return alm_id;
                        },
                        _token: "{{ csrf_token() }}"
                    },
                },
                columns: [{
                        data: 'id'
                    },
                    {
                        data: 'name'
                    },
                    {
                        data: 'alm_id',
                        render: function(data, type, row, meta) {
                            value = row.alm_id == alm_id ? 1 : 0;
                            check = value == 1 ? "checked" : "";
                            var mas = '<input type="checkbox" id="statusAlm" value="' + value +
                                '" ' + check + '>';

                            return mas
                        }
                    },
                ],
                "paging": false, // for disable paging
                //"pagelength": 15, // paging size of page
                //"lengthMenu": true, // Table length
                //"info": false, // for disable information display
                "filter": false, // this is for disable filter (search box)
                "ordering": false, // this is for disable sort order
                "orderMulti": false, // for disable multiple column at once

            });

        });
    </script>
@stop
