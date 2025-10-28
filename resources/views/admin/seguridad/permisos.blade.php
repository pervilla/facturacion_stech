@extends('adminlte::page')

@section('title', 'Gestión de Permisos')

@section('adminlte_css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@stop

@section('content_header')
    <h1>Gestión de Permisos</h1>
@stop

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Lista de Permisos</h3>
        <div class="card-tools">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalPermiso">
                <i class="fas fa-plus"></i> Nuevo Permiso
            </button>
        </div>
    </div>
    <div class="card-body">
        <table id="tablaPermisos" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Roles Asignados</th>
                    <th>Acciones</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Permiso -->
<div class="modal fade" id="modalPermiso">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Gestionar Permiso</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formPermiso">
                @csrf
                <div class="modal-body">
                    <input type="hidden" id="permiso_id" name="id">
                    <div class="form-group">
                        <label>Nombre del Permiso</label>
                        <input type="text" class="form-control" id="permiso_name" name="name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(document).ready(function() {
    $('#tablaPermisos').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("admin.seguridad.permisos.list") }}',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        },
        columns: [
            {data: 'id', name: 'id'},
            {data: 'name', name: 'name'},
            {data: 'roles_count', name: 'roles_count', orderable: false},
            {data: 'acciones', name: 'acciones', orderable: false, searchable: false}
        ],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json'
        }
    });

    $('#formPermiso').on('submit', function(e) {
        e.preventDefault();
        
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        
        $.post('{{ route("admin.seguridad.permisos.store") }}', $(this).serialize())
            .done(function(response) {
                $('#modalPermiso').modal('hide');
                $('#tablaPermisos').DataTable().ajax.reload();
                toastr.success(response.message);
            })
            .fail(function(xhr) {
                toastr.error('Error al guardar el permiso');
            });
    });

    $('#modalPermiso').on('hidden.bs.modal', function() {
        $('#formPermiso')[0].reset();
        $('#permiso_id').val('');
    });
});

function editarPermiso(id) {
    // Implementar edición si es necesario
    $('#permiso_id').val(id);
    $('#modalPermiso').modal('show');
}
</script>
@stop