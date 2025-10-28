@extends('adminlte::page')

@section('title', 'Gestión de Roles')

@section('adminlte_css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@stop

@section('content_header')
    <h1>Gestión de Roles</h1>
@stop

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Lista de Roles</h3>
        <div class="card-tools">
            <button class="btn btn-primary" onclick="nuevoRol()">
                <i class="fas fa-plus"></i> Nuevo Rol
            </button>
        </div>
    </div>
    <div class="card-body">
        <table id="tablaRoles" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Usuarios</th>
                    <th>Permisos</th>
                    <th>Acciones</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Rol -->
<div class="modal fade" id="modalRol" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Gestión de Rol</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formRol">
                @csrf
                <div class="modal-body">
                    <input type="hidden" id="rol_id" name="id">
                    <div class="form-group">
                        <label>Nombre del Rol *</label>
                        <input type="text" name="name" id="rol_name" class="form-control" required>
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

<!-- Modal Permisos -->
<div class="modal fade" id="modalPermisos" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Asignar Permisos</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formPermisos">
                <div class="modal-body">
                    <input type="hidden" id="permisos_rol_id">
                    <div id="permisosContainer">
                        <!-- Se cargan dinámicamente -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Permisos</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('plugins.Datatables', true)
@section('js')
<script>
let tabla;

$(document).ready(function() {
    tabla = $('#tablaRoles').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('admin.seguridad.roles.list') }}",
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        },
        columns: [
            {data: 'id'},
            {data: 'name'},
            {data: 'usuarios_count'},
            {data: 'permisos_count'},
            {data: 'acciones', orderable: false, searchable: false}
        ],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        }
    });
});

function nuevoRol() {
    $('#formRol')[0].reset();
    $('#rol_id').val('');
    $('#modalRol').modal('show');
}

function editarRol(id) {
    $.get(`{{ url('admin/seguridad/roles') }}/${id}/get`, function(data) {
        $('#rol_id').val(data.id);
        $('#rol_name').val(data.name);
        $('#modalRol').modal('show');
    });
}

function asignarPermisos(id) {
    $('#permisos_rol_id').val(id);
    
    $.get(`{{ url('admin/seguridad/roles') }}/${id}/permisos`, function(data) {
        let html = '<div class="row">';
        
        data.permisos.forEach((permiso, index) => {
            const checked = data.asignados.includes(permiso.id) ? 'checked' : '';
            
            if (index % 3 === 0 && index > 0) {
                html += '</div><div class="row">';
            }
            
            html += `
                <div class="col-md-4">
                    <div class="form-check">
                        <input type="checkbox" name="permisos[]" value="${permiso.id}" class="form-check-input" ${checked}>
                        <label class="form-check-label">${permiso.name}</label>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        $('#permisosContainer').html(html);
        $('#modalPermisos').modal('show');
    });
}

$('#formRol').on('submit', function(e) {
    e.preventDefault();
    
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    
    $.post('{{ route('admin.seguridad.roles.store') }}', $(this).serialize(), function(response) {
        if (response.success) {
            $('#modalRol').modal('hide');
            tabla.ajax.reload();
            alert(response.message);
        }
    }).fail(function(xhr) {
        alert('Error: ' + xhr.responseJSON.message);
    });
});

$('#formPermisos').on('submit', function(e) {
    e.preventDefault();
    
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    
    const rolId = $('#permisos_rol_id').val();
    
    $.post(`{{ url('admin/seguridad/roles') }}/${rolId}/permisos`, $(this).serialize(), function(response) {
        if (response.success) {
            $('#modalPermisos').modal('hide');
            tabla.ajax.reload();
            alert(response.message);
        }
    }).fail(function(xhr) {
        alert('Error: ' + xhr.responseJSON.message);
    });
});
</script>
@stop