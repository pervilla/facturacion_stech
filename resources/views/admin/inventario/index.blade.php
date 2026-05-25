@extends('adminlte::page')

@section('title', 'Inventarios')

@section('content_header')
    <div class="row">
        <div class="col-sm-6">
            <h1><i class="fas fa-clipboard-list"></i> Gestión de Inventarios</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Inicio</a></li>
                <li class="breadcrumb-item active">Inventarios</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-clipboard-list"></i> Lista de Inventarios
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-light btn-sm" data-toggle="modal"
                            data-target="#modalNuevoInventario">
                            <i class="fas fa-plus"></i> Nuevo Inventario
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Filtros -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="filtroAlmacen">Almacén</label>
                                <select id="filtroAlmacen" class="form-control">
                                    <option value="">Todos los almacenes</option>
                                    @forelse($almacenes as $almacen)
                                        <option value="{{ $almacen->alm_id }}">{{ $almacen->alm_nombre }}</option>
                                    @empty
                                        <option value="" disabled>No hay almacenes disponibles</option>
                                    @endforelse
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="filtroEstado">Estado</label>
                                <select id="filtroEstado" class="form-control">
                                    <option value="">Todos los estados</option>
                                    <option value="en_proceso" selected>En Proceso</option>
                                    <option value="finalizado">Finalizado</option>
                                    <option value="cancelado">Cancelado</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="button" class="btn btn-outline-secondary btn-block"
                                        onclick="limpiarFiltros()">
                                        <i class="fas fa-times"></i> Limpiar Filtros
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla de inventarios -->
                    <div class="table-responsive">
                        <table id="tablaInventarios" class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Nombre</th>
                                    <th>Almacén</th>
                                    <th>Usuario</th>
                                    <th>Fecha Inicio</th>
                                    <th>Progreso</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nuevo Inventario -->
    <div class="modal fade" id="modalNuevoInventario" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h4 class="modal-title">
                        <i class="fas fa-plus"></i> Crear Nuevo Inventario
                    </h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formNuevoInventario">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="nombre">Nombre del Inventario *</label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="alm_id">Almacén *</label>
                                    <select class="form-control" id="alm_id" name="alm_id" required>
                                        <option value="">Seleccionar almacén</option>
                                        @forelse($almacenes as $almacen)
                                            <option value="{{ $almacen->alm_id }}">{{ $almacen->alm_nombre }}</option>
                                        @empty
                                            <option value="" disabled>No tienes almacenes asignados</option>
                                        @endforelse
                                    </select>
                                    @if ($almacenes->isEmpty())
                                        <small class="text-danger"><i class="fas fa-exclamation-triangle"></i> No tienes
                                            almacenes asignados. Contacta al administrador para asignarte almacenes.</small>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="incluir_productos">Productos a incluir *</label>
                            <select class="form-control" id="incluir_productos" name="incluir_productos" required>
                                <option value="">Seleccionar criterio</option>
                                <option value="todos">Todos los productos activos</option>
                                <option value="con_stock">Solo productos con stock</option>
                                <option value="sin_stock">Solo productos sin stock</option>
                                <option value="categoria">Por categoría específica</option>
                            </select>
                        </div>

                        <div class="form-group" id="divCategoria" style="display: none;">
                            <label for="categoria_id">Categoría</label>
                            <select class="form-control" id="categoria_id" name="categoria_id">
                                <option value="">Seleccionar categoría</option>
                                <!-- Se cargarán dinámicamente -->
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="observaciones">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Crear Inventario
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <style>
        .progress {
            height: 20px;
        }

        .badge {
            font-size: 0.875em;
        }

        .card-tools .btn {
            margin-left: 5px;
        }
    </style>
@stop

@section('js')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            // Inicializar DataTable
            const tabla = $('#tablaInventarios').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('admin.inventario.list') }}',
                    data: function(d) {
                        d.almacen_id = $('#filtroAlmacen').val();
                        d.estado = $('#filtroEstado').val();
                    }
                },
                columns: [{
                        data: 'codigo',
                        name: 'codigo'
                    },
                    {
                        data: 'nombre',
                        name: 'nombre'
                    },
                    {
                        data: 'almacen_nombre',
                        name: 'almacen.alm_nombre'
                    },
                    {
                        data: 'usuario_nombre',
                        name: 'usuario.name'
                    },
                    {
                        data: 'fecha_inicio',
                        name: 'fecha_inicio'
                    },
                    {
                        data: 'progreso',
                        name: 'progreso',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'estado_badge',
                        name: 'estado'
                    },
                    {
                        data: 'acciones',
                        name: 'acciones',
                        orderable: false,
                        searchable: false
                    }
                ],
                order: [
                    [4, 'desc']
                ],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
                }
            });

            // Filtros
            $('#filtroAlmacen, #filtroEstado').change(function() {
                tabla.ajax.reload();
            });

            // Mostrar/ocultar campo categoría
            $('#incluir_productos').change(function() {
                if ($(this).val() === 'categoria') {
                    $('#divCategoria').show();
                    $('#categoria_id').prop('required', true);
                    cargarCategorias();
                } else {
                    $('#divCategoria').hide();
                    $('#categoria_id').prop('required', false);
                }
            });

            // Enviar formulario
            $('#formNuevoInventario').submit(function(e) {
                e.preventDefault();

                const formData = new FormData(this);

                $.ajax({
                    url: '{{ route('admin.inventario.store') }}',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#modalNuevoInventario').modal('hide');
                            tabla.ajax.reload();

                            Swal.fire({
                                icon: 'success',
                                title: 'Éxito',
                                text: response.message,
                                showConfirmButton: false,
                                timer: 2000
                            }).then(() => {
                                // Redirigir al conteo
                                window.location.href =
                                    `/admin/inventario/${response.inventario_id}/contar`;
                            });
                        }
                    },
                    error: function(xhr) {
                        const response = xhr.responseJSON;
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message || 'Error al crear inventario'
                        });
                    }
                });
            });
        });

        function limpiarFiltros() {
            $('#filtroAlmacen, #filtroEstado').val('');
            $('#tablaInventarios').DataTable().ajax.reload();
        }

        function finalizarInventario(id) {
            Swal.fire({
                title: '¿Finalizar inventario?',
                text: 'Esta acción no se puede deshacer',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, finalizar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/admin/inventario/${id}/finalizar`,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            if (response.success) {
                                $('#tablaInventarios').DataTable().ajax.reload();
                                Swal.fire('Finalizado', response.message, 'success');
                            }
                        },
                        error: function(xhr) {
                            const response = xhr.responseJSON;
                            Swal.fire('Error', response.message, 'error');
                        }
                    });
                }
            });
        }

        function cargarCategorias() {
            // Implementar carga de categorías vía AJAX
            $.get('/admin/categoria/list-simple', function(data) {
                const select = $('#categoria_id');
                select.empty().append('<option value="">Seleccionar categoría</option>');

                data.forEach(function(categoria) {
                    select.append(`<option value="${categoria.cat_id}">${categoria.cat_nombre}</option>`);
                });
            });
        }
    </script>
@stop
