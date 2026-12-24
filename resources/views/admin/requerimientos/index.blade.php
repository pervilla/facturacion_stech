@extends('adminlte::page')

@section('title', 'Requerimientos de Producción')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Requerimientos de Producción</h1>
        <a href="{{ route('admin.produccion.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-industry"></i> Órdenes de producción
        </a>
    </div>
@stop

@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Select2', true)

@section('content')
    <div class="row">
        <div class="col-md-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3 id="stat-pendientes">{{ $stats['pendientes'] }}</h3>
                    <p>Pendientes</p>
                </div>
                <div class="icon"><i class="fas fa-clock"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3 id="stat-aprobados">{{ $stats['aprobados'] }}</h3>
                    <p>Aprobados</p>
                </div>
                <div class="icon"><i class="fas fa-check"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3 id="stat-consolidados">{{ $stats['consolidados'] }}</h3>
                    <p>Consolidados</p>
                </div>
                <div class="icon"><i class="fas fa-layer-group"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-secondary">
                <div class="inner">
                    <h3 id="stat-otros">{{ $stats['otros'] }}</h3>
                    <p>Rechazados / Anulados</p>
                </div>
                <div class="icon"><i class="fas fa-ban"></i></div>
            </div>
        </div>
    </div>

    <div class="alert alert-light border small mb-3 py-2">
        <i class="fas fa-info-circle text-primary mr-1"></i>
        <strong>Flujo:</strong> Solicitar → Aprobar → <strong>Consolidar</strong> para generar la orden de producción.
        Aprobar <strong>no crea</strong> la orden todavía; después de aprobar, presiona el botón
        <span class="badge badge-success"><i class="fas fa-industry"></i></span> en la fila o selecciónalo y usa
        <strong>Consolidar seleccionados</strong>.
    </div>

    <div class="card">
        <div class="card-header">
            <div class="row align-items-center w-100">
                <div class="col-md-5">
                    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modal-nuevo-requerimiento">
                        <i class="fas fa-plus"></i> Nuevo Requerimiento
                    </button>
                    @can('produccion.gestionar')
                        <button type="button" id="btn-consolidar" class="btn btn-success btn-sm ml-2">
                            <i class="fas fa-layer-group"></i> Consolidar seleccionados (<span id="count-selected">0</span>)
                        </button>
                    @endcan
                    @can('produccion.solicitar')
                        <a href="{{ route('admin.pedidos-produccion.index') }}" class="btn btn-info btn-sm ml-2">
                            <i class="fas fa-clipboard-list"></i> Pedir Producción
                        </a>
                    @endcan
                </div>
                <div class="col-md-7">
                    <div class="form-inline justify-content-end">
                        <input type="text" id="buscarRequerimiento" class="form-control form-control-sm mr-3"
                            placeholder="Buscar por N°, producto u observación...">
                        <label class="mr-1 small text-muted mb-0" for="filtroEstadoReq">Estado:</label>
                        <select id="filtroEstadoReq" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="PENDIENTE">Pendientes</option>
                            <option value="APROBADO">Aprobados</option>
                            <option value="CONSOLIDADO">Consolidados</option>
                            <option value="PARCIAL">Entrega parcial</option>
                            <option value="CERRADO">Cerrado parcial</option>
                            <option value="ENTREGADO">Entregados a tienda</option>
                            <option value="RECHAZADO">Rechazados</option>
                            <option value="ANULADO">Anulados</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <table id="tabla-requerimientos" class="table table-bordered table-striped table-sm w-100">
                <thead>
                    <tr>
                        <th width="35"><input type="checkbox" id="select-all"></th>
                        <th width="60">N°</th>
                        <th>Producto</th>
                        <th class="text-right">Cantidad</th>
                        <th>Almacén</th>
                        <th>Usuario</th>
                        <th class="text-center">Estado</th>
                        <th>Fecha</th>
                        <th width="170">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nuevo Requerimiento -->
    <div class="modal fade" id="modal-nuevo-requerimiento" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <div>
                        <h5 class="modal-title mb-0"><i class="fas fa-clipboard-list"></i> Nuevo Requerimiento de Producción</h5>
                        <small class="text-white-50">Solicitud interna para que producción fabrique productos o preparaciones.</small>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="form-masivo">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-light border mb-3">
                            <div class="d-flex">
                                <i class="fas fa-info-circle text-primary fa-lg mr-2 mt-1"></i>
                                <div class="small">
                                    <strong>¿Para qué sirve?</strong> Registra lo que necesitas producir.
                                    Aquí no se descuenta stock ni se crea la orden todavía: un responsable aprueba la solicitud y,
                                    al <strong>consolidar</strong>, se agrupa por almacén y producto para generar una
                                    <strong>orden de producción</strong> lista para procesar.
                                    <div class="mt-2">
                                        <span class="badge badge-primary">1. Solicita</span>
                                        <span class="badge badge-info ml-1">2. Aprueba</span>
                                        <span class="badge badge-success ml-1">3. Consolida en orden</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label><i class="fas fa-warehouse text-muted mr-1"></i> Almacén / Destino</label>
                                    <select name="almacen_id" id="almacen_masivo" class="form-control select2" style="width: 100%;" required>
                                        @foreach ($almacenes as $a)
                                            <option value="{{ $a->alm_id }}">{{ $a->alm_nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-7 d-flex align-items-end">
                                <p class="text-muted small mb-2">
                                    <i class="fas fa-lightbulb text-warning mr-1"></i>
                                    Solo se muestran productos y preparaciones con receta activa. Puedes agregar varias filas.
                                </p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-hover mb-2" id="tabla-masiva">
                                <thead>
                                    <tr class="bg-light">
                                        <th>Producto / Preparación</th>
                                        <th width="150">Cantidad</th>
                                        <th>Observaciones</th>
                                        <th width="45"></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <button type="button" id="btn-add-row" class="btn btn-sm btn-outline-info">
                            <i class="fas fa-plus"></i> Agregar fila
                        </button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-save"></i> Guardar requerimientos
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        function escReq(val) {
            return $('<div>').text(val == null ? '' : val).html();
        }

        $(document).ready(function() {
            var CSRF = '{{ csrf_token() }}';
            var CAN_GESTIONAR = @json(Auth::user()->can('produccion.gestionar'));
            var PRODUCTOS = @json($productos->map(fn ($p) => ['id' => $p->prod_id, 'nombre' => $p->prod_nombre, 'prep' => (int) $p->prod_es_preparacion]));
            var searchTimer = null;

            function productOptions() {
                var html = '<option value="">Seleccione producto...</option>';
                PRODUCTOS.forEach(function(p) {
                    html += '<option value="' + p.id + '">' + escReq(p.nombre) +
                        (p.prep ? ' (Preparación)' : '') + '</option>';
                });
                return html;
            }

            var table = $('#tabla-requerimientos').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ajax: {
                    url: "{{ route('admin.requerimientos.index') }}",
                    data: function(d) {
                        d.estado = $('#filtroEstadoReq').val();
                        d.buscar = $('#buscarRequerimiento').val();
                    }
                },
                columns: [{
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: function(data, type, row) {
                            if (!CAN_GESTIONAR) return '';
                            if (['PENDIENTE', 'APROBADO'].includes(row.estado_codigo)) {
                                return '<input type="checkbox" class="req-checkbox" value="' + data + '">';
                            }
                            return '';
                        }
                    },
                    {
                        data: 'id',
                        name: 'requerimientos_produccion.id',
                        className: 'text-center'
                    },
                    {
                        data: 'producto_nombre',
                        name: 'producto_nombre',
                        orderable: false
                    },
                    {
                        data: 'cantidad_fmt',
                        name: 'requerimientos_produccion.cantidad',
                        className: 'text-right',
                        orderable: false
                    },
                    {
                        data: 'almacen_nombre',
                        name: 'almacen_nombre',
                        orderable: false
                    },
                    {
                        data: 'usuario_nombre',
                        name: 'usuario_nombre',
                        orderable: false
                    },
                    {
                        data: 'estado',
                        name: 'requerimientos_produccion.estado',
                        className: 'text-center',
                        orderable: false
                    },
                    {
                        data: 'fecha_fmt',
                        name: 'requerimientos_produccion.created_at',
                        orderable: false
                    },
                    {
                        data: 'acciones',
                        name: 'acciones',
                        orderable: false,
                        className: 'text-center'
                    }
                ],
                order: [
                    [1, 'desc']
                ],
                pageLength: 15,
                language: {
                    processing: 'Cargando...',
                    lengthMenu: 'Mostrar _MENU_ registros',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    infoEmpty: 'Sin registros',
                    zeroRecords: 'No se encontraron requerimientos',
                    paginate: {
                        first: 'Primero',
                        last: 'Último',
                        next: 'Siguiente',
                        previous: 'Anterior'
                    }
                }
            });

            table.on('xhr.dt', function(e, settings, json) {
                if (json && json.stats) {
                    $('#stat-pendientes').text(json.stats.pendientes);
                    $('#stat-aprobados').text(json.stats.aprobados);
                    $('#stat-consolidados').text(json.stats.consolidados);
                    $('#stat-otros').text(json.stats.otros);
                }
                updateCount();
            });

            $('#filtroEstadoReq').on('change', function() {
                table.ajax.reload();
            });

            $('#buscarRequerimiento').on('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function() {
                    table.ajax.reload();
                }, 300);
            });

            // Selección
            $('#select-all').on('click', function() {
                $('.req-checkbox').prop('checked', this.checked);
                updateCount();
            });

            $(document).on('change', '.req-checkbox', updateCount);

            function updateCount() {
                $('#count-selected').text($('.req-checkbox:checked').length);
            }

            // Acciones de estado
            function cambiarEstado(id, estado) {
                var texto = estado === 'APROBADO' ? 'aprobar' : (estado === 'RECHAZADO' ? 'rechazar' : 'anular');
                Swal.fire({
                    title: '¿' + texto.charAt(0).toUpperCase() + texto.slice(1) + ' requerimiento?',
                    text: 'El requerimiento pasará a estado ' + estado + '.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, continuar',
                    cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    $.post("{{ url('admin/requerimientos-produccion') }}/" + id + "/estado", {
                        _token: CSRF,
                        estado: estado
                    }).done(function(res) {
                        if (res.success) {
                            var extra = estado === 'APROBADO'
                                ? ' Ya puedes consolidarlo para generar la orden de producción.'
                                : '';
                            Swal.fire('Listo', res.message + extra, 'success');
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Error', res.message || 'No se pudo actualizar', 'error');
                        }
                    }).fail(function(xhr) {
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ||
                            'No se pudo actualizar el estado', 'error');
                    });
                });
            }

            $('#tabla-requerimientos tbody').on('click', '.btn-aprobar', function() {
                cambiarEstado($(this).data('id'), 'APROBADO');
            });

            $('#tabla-requerimientos tbody').on('click', '.btn-rechazar', function() {
                cambiarEstado($(this).data('id'), 'RECHAZADO');
            });

            $('#tabla-requerimientos tbody').on('click', '.btn-anular-req', function() {
                cambiarEstado($(this).data('id'), 'ANULADO');
            });

            // Consolidar
            function consolidarRequerimientos(ids) {
                Swal.fire({
                    title: '¿Consolidar en orden de producción?',
                    text: 'Se agruparán por almacén y producto para generar la orden.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, consolidar',
                    cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    $.post("{{ route('admin.requerimientos.consolidar') }}", {
                        _token: CSRF,
                        ids: ids
                    }).done(function(res) {
                        if (res.success) {
                            Swal.fire('Listo', res.message, 'success');
                            table.ajax.reload(null, false);
                            $('#select-all').prop('checked', false);
                            updateCount();
                        } else {
                            Swal.fire('Error', res.message || 'No se pudo consolidar', 'error');
                        }
                    }).fail(function(xhr) {
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ||
                            'No se pudo consolidar', 'error');
                    });
                });
            }

            $('#btn-consolidar').on('click', function() {
                var selected = [];
                $('.req-checkbox:checked').each(function() {
                    selected.push($(this).val());
                });

                if (selected.length === 0) {
                    Swal.fire('Atención', 'Selecciona al menos un requerimiento pendiente o aprobado.', 'warning');
                    return;
                }

                consolidarRequerimientos(selected);
            });

            $('#tabla-requerimientos tbody').on('click', '.btn-consolidar-uno', function() {
                consolidarRequerimientos([$(this).data('id')]);
            });

            $('#tabla-requerimientos tbody').on('click', '.btn-reprogramar-parcial', function() {
                var id = $(this).data('id');
                Swal.fire({
                    title: 'Reprogramar cantidad pendiente?',
                    text: 'Se creará un nuevo requerimiento aprobado por el saldo pendiente.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, reprogramar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    $.post("{{ url('admin/requerimientos-produccion') }}/" + id + "/reprogramar", {
                        _token: "{{ csrf_token() }}"
                    }).done(function(res) {
                        Swal.fire('Listo', res.message || 'Reprogramado', 'success').then(function() {
                            table.ajax.reload();
                        });
                    }).fail(function(xhr) {
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo reprogramar', 'error');
                    });
                });
            });

            // Modal requerimiento
            var rowIdx = 0;

            function addRow() {
                var idx = rowIdx++;
                var row = '<tr>' +
                    '<td><select name="detalles[' + idx + '][producto_id]" class="form-control select2-prod" style="width:100%;" required>' +
                    productOptions() + '</select></td>' +
                    '<td><input type="number" name="detalles[' + idx + '][cantidad]" step="0.01" min="0.01" class="form-control" placeholder="0.00" required></td>' +
                    '<td><input type="text" name="detalles[' + idx + '][observaciones]" class="form-control" placeholder="Opcional"></td>' +
                    '<td><button type="button" class="btn btn-sm btn-danger btn-remove-row"><i class="fas fa-trash"></i></button></td>' +
                    '</tr>';
                $('#tabla-masiva tbody').append(row);
                $('#tabla-masiva tbody tr').last().find('.select2-prod').select2({
                    theme: 'bootstrap4',
                    width: '100%'
                });
            }

            addRow();

            $('#almacen_masivo').select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            $('#modal-nuevo-requerimiento').on('shown.bs.modal', function() {
                if ($('#tabla-masiva tbody tr').length === 0) {
                    addRow();
                }
            });

            $('#btn-add-row').on('click', addRow);

            $(document).on('click', '.btn-remove-row', function() {
                if ($('#tabla-masiva tbody tr').length > 1) {
                    $(this).closest('tr').remove();
                } else {
                    var $tr = $(this).closest('tr');
                    $tr.find('input').val('');
                    $tr.find('.select2-prod').val('').trigger('change');
                }
            });

            $('#form-masivo').on('submit', function(e) {
                e.preventDefault();

                if ($('#tabla-masiva tbody tr').length === 0) {
                    Swal.fire('Atención', 'Agrega al menos una fila de producto.', 'warning');
                    return;
                }

                $.post("{{ route('admin.requerimientos.store') }}", $(this).serialize())
                    .done(function(res) {
                        if (res.success) {
                            Swal.fire('Listo', res.message, 'success');
                            $('#modal-nuevo-requerimiento').modal('hide');
                            table.ajax.reload(null, false);
                            $('#form-masivo')[0].reset();
                            $('#tabla-masiva tbody').empty();
                            rowIdx = 0;
                            addRow();
                            $('#almacen_masivo').select2({
                                theme: 'bootstrap4',
                                width: '100%'
                            });
                            $('#select-all').prop('checked', false);
                            updateCount();
                        } else {
                            Swal.fire('Error', res.message || 'No se pudieron guardar los requerimientos', 'error');
                        }
                    })
                    .fail(function(xhr) {
                        var msg = 'No se pudieron guardar los requerimientos.';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire('Error', msg, 'error');
                    });
            });
        });
    </script>
@stop
