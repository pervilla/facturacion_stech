@extends('adminlte::page')

@section('title', 'Recetas')

@section('content_header')
    <h1>Gestión de Recetas</h1>
@stop

@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)

@section('content')
    <div class="card">
        <div class="card-header">
            <a href="{{ route('admin.recetas.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nueva Receta
            </a>
        </div>
        <div class="card-body">
            <table id="tabla-recetas" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Producto Final</th>
                        <th>Nombre Receta</th>
                        <th>Cant. Base</th>
                        <th>Costo Est. (Unit)</th>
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
            $('#tabla-recetas').DataTable({
                ajax: "{{ route('admin.recetas.index') }}",
                columns: [{
                        data: 'id'
                    },
                    {
                        data: 'producto_nombre'
                    },
                    {
                        data: 'nombre'
                    },
                    {
                        data: 'cantidad_base'
                    },
                    {
                        data: 'costo_estimado'
                    },
                    {
                        data: 'acciones',
                        orderable: false,
                        searchable: false
                    },
                ]
            });
        });
    </script>
@stop
