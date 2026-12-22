@extends('adminlte::page')
@section('title', 'Categorías')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-tags text-primary mr-2"></i>Categorías / Familias</h1>
            <small class="text-muted">Nivel 1 del catálogo del POS: orden, visibilidad y estado</small>
        </div>
    </div>
@stop

@section('content')
    <div class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Listado de Categorías</h3>
                        </div>
                        <div class="card-body table-responsive">
                            <table id="lista_categorias" class="table table-hover table-striped table-sm">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="50">ID</th>
                                        <th>Categoría</th>
                                        <th width="70" class="text-center">Orden</th>
                                        <th width="100" class="text-center">En POS</th>
                                        <th width="110" class="text-center">Estado</th>
                                        <th width="120">Función</th>
                                        <th width="90" class="text-center">Modelos</th>
                                        <th width="130" class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card card-outline card-info">
                        <div class="card-header">
                            <h3 class="card-title" id="form-title">Nueva Categoría</h3>
                        </div>
                        <form id="frm_categoria">
                            <div class="card-body">
                                <input type="hidden" id="cat_id" name="cat_id">

                                <div class="form-group">
                                    <label for="descripcion">Nombre de la categoría</label>
                                    <input type="text" class="form-control form-control-sm" id="descripcion"
                                        name="descripcion" maxlength="100" placeholder="Ej: Tortas, Kekes..." required>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="orden">Orden en POS</label>
                                            <input type="number" class="form-control form-control-sm" id="orden"
                                                name="orden" min="0" max="9999" value="0">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="mostrar_pos">Mostrar en POS</label>
                                            <select class="form-control form-control-sm" id="mostrar_pos"
                                                name="mostrar_pos">
                                                <option value="1">Sí</option>
                                                <option value="0">No (oculta)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="estado">Estado</label>
                                            <select class="form-control form-control-sm" id="estado" name="estado">
                                                <option value="1">Habilitado</option>
                                                <option value="0">Deshabilitado</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="funcion">Función</label>
                                            <select class="form-control form-control-sm" id="funcion" name="funcion">
                                                <option value="0">Ventas / POS</option>
                                                <option value="1">Uso interno</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <small class="form-text text-muted mb-2">
                                    Las categorías ocultas en POS no muestran sus productos en el punto de venta.
                                </small>
                            </div>
                            <div class="card-footer">
                                <button type="button" id="nuevo" class="btn btn-sm btn-default">
                                    <i class="fas fa-plus-circle"></i> Nuevo
                                </button>
                                <button type="button" id="guardar" class="btn btn-sm btn-primary float-right">
                                    <i class="fas fa-save"></i> Guardar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .dataTables_filter {
            float: right;
        }

        .dataTables_info {
            float: left;
        }
    </style>
@stop

@section('plugins.Datatables', true)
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

            var dtable = $('#lista_categorias').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ url('admin/categoria/list') }}",
                    dataType: "json",
                    type: "POST"
                },
                columns: [{
                        data: 'cat_id',
                        className: 'text-center'
                    },
                    {
                        data: 'cat_nombre'
                    },
                    {
                        data: 'cat_orden',
                        className: 'text-center'
                    },
                    {
                        data: 'cat_mostrar_pos',
                        className: 'text-center',
                        render: function(data) {
                            return Number(data) === 1 ?
                                '<span class="badge badge-success">Sí</span>' :
                                '<span class="badge badge-secondary">No</span>';
                        }
                    },
                    {
                        data: 'cat_estado',
                        className: 'text-center',
                        render: function(data) {
                            return Number(data) === 1 ?
                                '<span class="badge badge-success">Habilitado</span>' :
                                '<span class="badge badge-danger">Deshabilitado</span>';
                        }
                    },
                    {
                        data: 'cat_funcion',
                        render: function(data) {
                            return Number(data) === 1 ? 'Uso interno' : 'Ventas / POS';
                        }
                    },
                    {
                        data: 'modelos_count',
                        className: 'text-center'
                    },
                    {
                        data: 'acciones',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    }
                ],
                order: [
                    [4, 'desc'],
                    [2, 'asc'],
                    [1, 'asc']
                ],
                pageLength: 10,
                language: {
                    processing: "Actualizando...",
                    paginate: {
                        first: "Primero",
                        last: "Último",
                        next: "Siguiente",
                        previous: "Anterior"
                    },
                    info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                    infoEmpty: "No hay registros",
                    emptyTable: "No hay categorías"
                }
            });

            function limpiarFormulario() {
                $('#frm_categoria')[0].reset();
                $('#cat_id').val('');
                $('#orden').val(0);
                $('#mostrar_pos').val('1');
                $('#estado').val('1');
                $('#funcion').val('0');
            }

            function habilitarFormulario(habilitar) {
                $('#frm_categoria .form-control').prop('disabled', !habilitar);
            }

            function cargarFormulario(data, soloLectura) {
                limpiarFormulario();
                $('#cat_id').val(data.cat_id);
                $('#descripcion').val(data.cat_nombre);
                $('#orden').val(data.cat_orden ?? 0);
                $('#mostrar_pos').val(Number(data.cat_mostrar_pos) === 1 ? '1' : '0');
                $('#estado').val(Number(data.cat_estado) === 1 ? '1' : '0');
                $('#funcion').val(Number(data.cat_funcion) === 1 ? '1' : '0');
                habilitarFormulario(!soloLectura);
                $('#form-title').text(soloLectura ? 'Ver Categoría' : 'Editar Categoría');
            }

            $('#nuevo').on('click', function() {
                limpiarFormulario();
                habilitarFormulario(true);
                $('#form-title').text('Nueva Categoría');
                $('#descripcion').focus();
            });

            $('#lista_categorias tbody').on('click', '.btn-view', function() {
                cargarFormulario(dtable.row($(this).parents('tr')).data(), true);
            });

            $('#lista_categorias tbody').on('click', '.btn-edit', function() {
                cargarFormulario(dtable.row($(this).parents('tr')).data(), false);
                $('#descripcion').focus();
            });

            $('#lista_categorias tbody').on('click', '.btn-delete', function() {
                var data = dtable.row($(this).parents('tr')).data();

                Swal.fire({
                    title: '¿Eliminar categoría?',
                    text: 'Se eliminará "' + data.cat_nombre + '"',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) {
                        return;
                    }

                    $.ajax({
                        url: "{{ url('admin/categoria/delete') }}",
                        method: 'POST',
                        data: {
                            cat_id: data.cat_id
                        },
                        success: function(response) {
                            if (response.success) {
                                toastr.success(response.message);
                                dtable.ajax.reload(null, false);
                            } else {
                                toastr.error(response.message || 'No se pudo eliminar');
                            }
                        },
                        error: function(xhr) {
                            const message = xhr.responseJSON && xhr.responseJSON.message ?
                                xhr.responseJSON.message :
                                'No se pudo eliminar la categoría';
                            toastr.error(message);
                        }
                    });
                });
            });

            $('#guardar').on('click', function() {
                if (!$('#descripcion').val().trim()) {
                    toastr.error('El nombre de la categoría es requerido');
                    return;
                }

                $.ajax({
                    url: "{{ url('admin/categoria/store') }}",
                    method: 'POST',
                    data: {
                        cat_id: $('#cat_id').val(),
                        descripcion: $('#descripcion').val(),
                        orden: $('#orden').val(),
                        mostrar_pos: $('#mostrar_pos').val(),
                        estado: $('#estado').val(),
                        funcion: $('#funcion').val()
                    },
                    beforeSend: function() {
                        $('#guardar').prop('disabled', true)
                            .html('<i class="fas fa-spinner fa-spin"></i> Guardando...');
                    },
                    success: function(response) {
                        if (response.success) {
                            toastr.success(response.message);
                            dtable.ajax.reload(null, false);
                            limpiarFormulario();
                            habilitarFormulario(true);
                            $('#form-title').text('Nueva Categoría');
                        } else {
                            toastr.error(response.message || 'No se pudo guardar');
                        }
                    },
                    error: function(xhr) {
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            Object.values(xhr.responseJSON.errors).forEach(function(errores) {
                                toastr.error(errores[0]);
                            });
                        } else {
                            toastr.error('No se pudo guardar la categoría');
                        }
                    },
                    complete: function() {
                        $('#guardar').prop('disabled', false)
                            .html('<i class="fas fa-save"></i> Guardar');
                    }
                });
            });
        });
    </script>
@stop
