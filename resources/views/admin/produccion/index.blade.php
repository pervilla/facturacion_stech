@extends('adminlte::page')

@section('title', 'Ordenes de Producción')

@section('content_header')
    <h1>Ordenes de Producción</h1>
@stop

@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)

@section('content')
    <div class="card">
        <div class="card-header">
            <a href="{{ route('admin.produccion.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nueva Orden
            </a>
        </div>
        <div class="card-body">
            <table id="tabla-ordenes" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Entrega</th>
                        <th>Estado</th>
                        <th>Responsable</th>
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
            $('#tabla-ordenes').DataTable({
                ajax: "{{ route('admin.produccion.index') }}",
                columns: [{
                        data: 'id'
                    },
                    {
                        data: 'fecha'
                    },
                    {
                        data: 'fecha_entrega'
                    },
                    {
                        data: 'estado'
                    },
                    {
                        data: 'responsable_nombre'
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
