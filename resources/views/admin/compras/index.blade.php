@extends('adminlte::page')
@section('title', 'Compras e Insumos')

@section('content_header')
    <h1>Registro de Compras e Insumos</h1>
@stop
@section('plugins.Toastr', true)
@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Listado de Compras</h3>
            <div class="card-tools">
                <a href="{{ route('admin.compras.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nueva Compra
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label>Desde:</label>
                    <input type="date" id="fecha_inicio" class="form-control" value="{{ date('Y-m-01') }}">
                </div>
                <div class="col-md-3">
                    <label>Hasta:</label>
                    <input type="date" id="fecha_fin" class="form-control" value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-2">
                    <label>&nbsp;</label>
                    <button id="btn-filtrar" class="btn btn-secondary btn-block">Filtrar</button>
                </div>
            </div>

            <table id="tabla-compras" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Proveedor</th>
                        <th>Documento</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Usuario</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            var table = $('#tabla-compras').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.compras.index') }}",
                    data: function(d) {
                        d.fecha_inicio = $('#fecha_inicio').val();
                        d.fecha_fin = $('#fecha_fin').val();
                    }
                },
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'fecha',
                        name: 'fecha'
                    },
                    {
                        data: 'proveedor_nombre',
                        name: 'proveedor.razon_social'
                    },
                    {
                        data: 'numero_doc',
                        name: 'numero_doc',
                        render: function(data, type, row) {
                            return (row.tipo_doc || '') + ' ' + (row.serie_doc || '') + '-' + (row
                                .numero_doc || '');
                        }
                    },
                    {
                        data: 'total',
                        name: 'total',
                        render: $.fn.dataTable.render.number(',', '.', 2, 'S/ ')
                    },
                    {
                        data: 'estado_badge',
                        name: 'estado'
                    },
                    {
                        data: 'usuario_nombre',
                        name: 'usuario.name'
                    },
                    {
                        data: 'acciones',
                        name: 'acciones',
                        orderable: false,
                        searchable: false
                    },
                ],
                order: [
                    [0, 'desc']
                ]
            });

            $('#btn-filtrar').click(function() {
                table.draw();
            });
        });

        function finalizarCompra(id) {
            if (confirm('¿Está seguro de finalizar esta compra? Esto actualizará el stock y costos.')) {
                $.post("{{ url('admin/compras-insumos') }}/" + id + "/finalizar", {
                        _token: "{{ csrf_token() }}"
                    })
                    .done(function(res) {
                        if (res.success) {
                            toastr.success(res.message);
                            $('#tabla-compras').DataTable().ajax.reload();
                        } else {
                            toastr.error(res.message);
                        }
                    })
                    .fail(function(err) {
                        toastr.error('Error al finalizar');
                    });
            }
        }
    </script>
@stop
