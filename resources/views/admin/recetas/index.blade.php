@extends('adminlte::page')

@section('title', 'Recetas')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Gestión de Recetas y Preparaciones</h1>
        <div>
            <a href="{{ url('admin/productos') }}" class="btn btn-outline-secondary btn-sm mr-1">
                <i class="fas fa-boxes"></i> Catálogo (Productos / Insumos / Preparaciones)
            </a>
            <a href="{{ route('admin.recetas.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Nueva Receta
            </a>
        </div>
    </div>
@stop

@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
    @endif

    <div class="row">
        <div class="col-md-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $stats['total'] }}</h3>
                    <p>Recetas totales</p>
                </div>
                <div class="icon"><i class="fas fa-book-open"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $stats['activas'] }}</h3>
                    <p>Activas</p>
                </div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>{{ $stats['productos'] }}</h3>
                    <p>Productos finales</p>
                </div>
                <div class="icon"><i class="fas fa-birthday-cake"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $stats['preparaciones'] }}</h3>
                    <p>Preparaciones</p>
                </div>
                <div class="icon"><i class="fas fa-mortar-pestle"></i></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="row align-items-center w-100">
                <div class="col-md-4">
                    <h3 class="card-title mb-0">Listado de recetas</h3>
                </div>
                <div class="col-md-8">
                    <div class="form-inline justify-content-end">
                        <input type="text" id="buscarReceta" class="form-control form-control-sm mr-3"
                            placeholder="Buscar producto o receta...">
                        <label class="mr-1 small text-muted mb-0" for="filtroTipoReceta">Tipo:</label>
                        <select id="filtroTipoReceta" class="form-control form-control-sm mr-3">
                            <option value="">Todos</option>
                            <option value="producto">Productos finales</option>
                            <option value="preparacion">Preparaciones</option>
                        </select>
                        <label class="mr-1 small text-muted mb-0" for="filtroEstadoReceta">Estado:</label>
                        <select id="filtroEstadoReceta" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="activa">Activas</option>
                            <option value="inactiva">Inactivas</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <table id="tabla-recetas" class="table table-bordered table-striped table-sm w-100">
                <thead>
                    <tr>
                        <th width="40"></th>
                        <th>Producto / Preparación</th>
                        <th>Nombre de receta</th>
                        <th>Tipo</th>
                        <th>Rendimiento</th>
                        <th class="text-right" title="Costo total del lote según el rendimiento">Costo lote</th>
                        <th class="text-right" title="Costo por unidad de rendimiento (ej. por UNIDAD o por GRAMO)">Costo unit.</th>
                        <th class="text-center">Estado</th>
                        <th width="145">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@stop

@section('js')
    <script>
        function escHtmlReceta(val) {
            return $('<div>').text(val == null ? '' : val).html();
        }

        $(document).ready(function() {
            var CSRF = '{{ csrf_token() }}';
            var searchTimer = null;

            var table = $('#tabla-recetas').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ajax: {
                    url: "{{ route('admin.recetas.index') }}",
                    data: function(d) {
                        d.tipo = $('#filtroTipoReceta').val();
                        d.estado = $('#filtroEstadoReceta').val();
                        d.buscar = $('#buscarReceta').val();
                    }
                },
                columns: [{
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: function() {
                            return '<button type="button" class="btn btn-xs btn-outline-info btn-ver-detalles" title="Ver ingredientes"><i class="fas fa-list"></i></button>';
                        }
                    },
                    {
                        data: 'producto_nombre',
                        name: 'producto_nombre',
                        orderable: false
                    },
                    {
                        data: 'nombre',
                        name: 'recetas.nombre'
                    },
                    {
                        data: 'tipo',
                        name: 'tipo',
                        orderable: false,
                        className: 'text-center'
                    },
                    {
                        data: 'rendimiento',
                        name: 'rendimiento',
                        orderable: false
                    },
                    {
                        data: 'costo_lote',
                        name: 'costo_lote',
                        orderable: false,
                        className: 'text-right'
                    },
                    {
                        data: 'costo_unitario',
                        name: 'costo_unitario',
                        orderable: false,
                        className: 'text-right'
                    },
                    {
                        data: 'estado',
                        name: 'estado',
                        orderable: false,
                        className: 'text-center'
                    },
                    {
                        data: 'acciones',
                        name: 'acciones',
                        orderable: false,
                        className: 'text-center'
                    }
                ],
                order: [
                    [2, 'asc']
                ],
                pageLength: 15,
                language: {
                    processing: 'Cargando...',
                    lengthMenu: 'Mostrar _MENU_ registros',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    infoEmpty: 'Sin registros',
                    zeroRecords: 'No se encontraron recetas',
                    paginate: {
                        first: 'Primero',
                        last: 'Último',
                        next: 'Siguiente',
                        previous: 'Anterior'
                    }
                }
            });

            function formatDetalles(detalles) {
                if (!detalles || !detalles.length) {
                    return '<div class="text-muted p-2">Sin ingredientes registrados.</div>';
                }

                var rows = detalles.map(function(d) {
                    var badge = d.preparacion == 1 || d.preparacion === true
                        ? ' <span class="badge badge-info">Preparación</span>'
                        : '';
                    var costo = parseFloat(d.costo_unitario || 0);
                    var decimales = (costo > 0 && costo < 0.01) ? 6 : 4;
                    var cantidad = Number(d.cantidad || 0).toLocaleString('es-PE', {
                        maximumFractionDigits: 4
                    });

                    return '<tr>' +
                        '<td>' + escHtmlReceta(d.insumo) + badge + '</td>' +
                        '<td class="text-right">' + cantidad + '</td>' +
                        '<td>' + escHtmlReceta(d.unidad) + '</td>' +
                        '<td class="text-right">S/ ' + costo.toFixed(decimales) + '</td>' +
                        '</tr>';
                }).join('');

                return '<div class="p-2"><table class="table table-sm table-bordered mb-0">' +
                    '<thead><tr><th>Ingrediente</th><th class="text-right">Cantidad</th><th>Unidad</th><th class="text-right">Costo unit.</th></tr></thead>' +
                    '<tbody>' + rows + '</tbody></table></div>';
            }

            $('#tabla-recetas tbody').on('click', '.btn-ver-detalles', function() {
                var tr = $(this).closest('tr');
                var row = table.row(tr);

                if (row.child.isShown()) {
                    row.child.hide();
                    tr.removeClass('shown');
                } else {
                    row.child(formatDetalles(row.data().detalles)).show();
                    tr.addClass('shown');
                }
            });

            $('#filtroTipoReceta, #filtroEstadoReceta').on('change', function() {
                table.ajax.reload();
            });

            $('#buscarReceta').on('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function() {
                    table.ajax.reload();
                }, 300);
            });

            $('#tabla-recetas tbody').on('click', '.btn-duplicar', function() {
                var id = $(this).data('id');
                var form = $('<form>', {
                    method: 'POST',
                    action: "{{ url('admin/recetas') }}/" + id + "/duplicar"
                });
                form.append($('<input>', {
                    type: 'hidden',
                    name: '_token',
                    value: CSRF
                }));
                $('body').append(form);
                form.submit();
            });

            $('#tabla-recetas tbody').on('click', '.btn-eliminar', function() {
                var id = $(this).data('id');
                var nombre = $(this).data('nombre');

                Swal.fire({
                    title: '¿Eliminar receta?',
                    html: 'Se eliminará la receta <strong>' + escHtmlReceta(nombre) + '</strong>.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: "{{ url('admin/recetas') }}/" + id,
                        type: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': CSRF
                        },
                        data: {
                            _token: CSRF
                        }
                    }).done(function(res) {
                        if (res.success) {
                            toastr.success(res.message || 'Receta eliminada');
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Error', res.message || 'No se pudo eliminar', 'error');
                        }
                    }).fail(function(xhr) {
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ||
                            'No se pudo eliminar la receta', 'error');
                    });
                });
            });
        });
    </script>
@stop
