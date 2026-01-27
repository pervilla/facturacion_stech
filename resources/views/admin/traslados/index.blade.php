@extends('adminlte::page')

@section('title', 'Traslados entre Almacenes')

@section('content_header')
    <h1>Traslados entre Almacenes</h1>
@stop

@section('plugins.Datatables', true)

@section('content')
    <div class="card">
        <div class="card-header">
            <a href="{{ route('admin.traslados.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nuevo Traslado
            </a>
        </div>
        <div class="card-body">
            <table id="tabla-traslados" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Origen</th>
                        <th>Destino</th>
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
            $('#tabla-traslados').DataTable({
                ajax: "{{ route('admin.traslados.index') }}",
                columns: [{
                        data: 'id'
                    },
                    {
                        data: 'fecha'
                    },
                    {
                        data: 'origen_nombre'
                    },
                    {
                        data: 'destino_nombre'
                    },
                    {
                        data: 'estado'
                    },
                    {
                        data: 'usuario_nombre'
                    },
                    {
                        data: 'acciones',
                        orderable: false,
                        searchable: false
                    },
                ],
                order: [
                    [0, 'desc']
                ]
            });
        });
    </script>
@stop
