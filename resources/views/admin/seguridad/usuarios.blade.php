@extends('adminlte::page')

@section('title', 'Gestión de Usuarios')

@section('adminlte_css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@stop

@section('content_header')
    <h1>Gestión de Usuarios</h1>
@stop

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Lista de Usuarios</h3>
        <div class="card-tools">
            <button class="btn btn-primary" onclick="nuevoUsuario()">
                <i class="fas fa-plus"></i> Nuevo Usuario
            </button>
        </div>
    </div>
    <div class="card-body">
        <table id="tablaUsuarios" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Estado</th>
                    <th>Roles</th>
                    <th>Último Acceso</th>
                    <th>Acciones</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Usuario -->
<div class="modal fade" id="modalUsuario" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Gestión de Usuario</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formUsuario">
                @csrf
                <div class="modal-body">
                    <input type="hidden" id="usuario_id" name="id">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nombre Completo *</label>
                                <input type="text" name="name" id="name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email *</label>
                                <input type="email" name="email" id="email" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Contraseña</label>
                                <input type="password" name="password" id="password" class="form-control">
                                <small class="text-muted">Dejar vacío para mantener la actual</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Estado</label>
                                <div class="form-check">
                                    <input type="checkbox" name="activo" id="activo" class="form-check-input" value="1">
                                    <label class="form-check-label">Usuario Activo</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Roles</label>
                        <div id="rolesContainer">
                            <!-- Se cargan dinámicamente -->
                        </div>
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

@section('plugins.Datatables', true)
@section('js')
<script>
let tabla;

$(document).ready(function() {
    tabla = $('#tablaUsuarios').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('admin.seguridad.usuarios.list') }}",
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        },
        columns: [
            {data: 'id'},
            {data: 'name'},
            {data: 'email'},
            {data: 'estado'},
            {data: 'roles'},
            {data: 'ultimo_acceso'},
            {data: 'acciones', orderable: false, searchable: false}
        ],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        }
    });
    
    cargarRoles();
});

function nuevoUsuario() {
    $('#formUsuario')[0].reset();
    $('#usuario_id').val('');
    $('#modalUsuario').modal('show');
}

function editarUsuario(id) {
    $.get(`{{ url('admin/seguridad/usuarios') }}/${id}`, function(data) {
        $('#usuario_id').val(data.id);
        $('#name').val(data.name);
        $('#email').val(data.email);
        $('#activo').prop('checked', data.activo);
        
        // Marcar roles asignados
        $('input[name="roles[]"]').prop('checked', false);
        data.roles.forEach(roleId => {
            $(`input[name="roles[]"][value="${roleId}"]`).prop('checked', true);
        });
        
        $('#modalUsuario').modal('show');
    });
}

function toggleUsuario(id) {
    if (confirm('¿Cambiar el estado de este usuario?')) {
        $.post(`{{ url('admin/seguridad/usuarios') }}/${id}/toggle`, {
            _token: '{{ csrf_token() }}'
        }, function(response) {
            if (response.success) {
                tabla.ajax.reload();
                alert(response.message);
            }
        });
    }
}

function cargarRoles() {
    $.get('{{ route('admin.seguridad.roles.all') }}', function(roles) {
        let html = '';
        roles.forEach(role => {
            html += `
                <div class="form-check">
                    <input type="checkbox" name="roles[]" value="${role.id}" class="form-check-input">
                    <label class="form-check-label">${role.name}</label>
                </div>
            `;
        });
        $('#rolesContainer').html(html);
    });
}

$('#formUsuario').on('submit', function(e) {
    e.preventDefault();
    
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    
    $.post('{{ route('admin.seguridad.usuarios.store') }}', $(this).serialize(), function(response) {
        if (response.success) {
            $('#modalUsuario').modal('hide');
            tabla.ajax.reload();
            alert(response.message);
        }
    }).fail(function(xhr) {
        alert('Error: ' + xhr.responseJSON.message);
    });
});
</script>
@stop