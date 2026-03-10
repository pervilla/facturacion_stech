@extends('adminlte::page')

@section('title', 'Requerimientos de Producción')

@section('content_header')
    <h1>Requerimientos de Producción</h1>
@stop

@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Select2', true)

@section('content')
    <div class="card">
        <div class="card-header">
            <div class="float-left">
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modal-nuevo-requerimiento">
                    <i class="fas fa-plus"></i> Nuevo Requerimiento Masivo
                </button>
                @can('produccion.gestionar')
                    <button type="button" id="btn-consolidar" class="btn btn-success ml-2">
                        <i class="fas fa-layer-group"></i> Consolidar Seleccionados (<span id="count-selected">0</span>)
                    </button>
                @endcan
            </div>
        </div>
        <div class="card-body">
            <table id="tabla-requerimientos" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th width="10"><input type="checkbox" id="select-all"></th>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Almacén</th>
                        <th>Usuario</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nuevo Requerimiento Masivo -->
    <div class="modal fade" id="modal-nuevo-requerimiento" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title">Solicitud Masiva de Producción</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="form-masivo">
                    @csrf
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label>Almacén / Destino</label>
                                <select name="almacen_id" class="form-control select2" style="width: 100%;" required>
                                    @foreach ($almacenes as $a)
                                        <option value="{{ $a->alm_id }}">{{ $a->alm_nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <table class="table table-sm table-bordered" id="tabla-masiva">
                            <thead>
                                <tr class="bg-light">
                                    <th>Producto</th>
                                    <th width="150">Cantidad</th>
                                    <th>Observaciones</th>
                                    <th width="50"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <select name="detalles[0][producto_id]" class="form-control select2-prod"
                                            style="width: 100%;" required>
                                            <option value="">Seleccione producto...</option>
                                            @foreach ($productos as $p)
                                                <option value="{{ $p->prod_id }}">{{ $p->prod_nombre }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="number" name="detalles[0][cantidad]" step="0.01"
                                            class="form-control" required></td>
                                    <td><input type="text" name="detalles[0][observaciones]" class="form-control"></td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                        <button type="button" id="btn-add-row" class="btn btn-sm btn-info">
                            <i class="fas fa-plus"></i> Agregar Fila
                        </button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar todos los requerimientos</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            var table = $('#tabla-requerimientos').DataTable({
                ajax: "{{ route('admin.requerimientos.index') }}",
                columns: [{
                        data: 'id',
                        render: function(data, type, row) {
                            var validStates = ['APROBADO', 'PENDIENTE'];
                            if (validStates.includes(row.estado) &&
                                "{{ Auth::user()->can('produccion.gestionar') }}") {
                                return '<input type="checkbox" class="req-checkbox" value="' +
                                    data + '">';
                            }
                            return '';
                        },
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'producto_nombre'
                    },
                    {
                        data: 'cantidad'
                    },
                    {
                        data: 'almacen_nombre'
                    },
                    {
                        data: 'usuario_nombre'
                    },
                    {
                        data: 'estado'
                    },
                    {
                        data: 'created_at',
                        render: function(data) {
                            return moment(data).format('DD/MM/YYYY HH:mm');
                        }
                    },
                    {
                        data: 'acciones',
                        orderable: false,
                        searchable: false
                    },
                ],
                order: [
                    [6, 'desc']
                ]
            });

            // Select2 init
            $('.select2').select2({
                theme: 'bootstrap4'
            });
            $('.select2-prod').select2({
                theme: 'bootstrap4'
            });

            // Row management
            var rowIdx = 1;
            $('#btn-add-row').click(function() {
                var newRow = `
                    <tr>
                        <td>
                            <select name="detalles[${rowIdx}][producto_id]" class="form-control select2-prod" style="width: 100%;" required>
                                <option value="">Seleccione producto...</option>
                                @foreach ($productos as $p)
                                    <option value="{{ $p->prod_id }}">{{ $p->prod_nombre }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="number" name="detalles[${rowIdx}][cantidad]" step="0.01" class="form-control" required></td>
                        <td><input type="text" name="detalles[${rowIdx}][observaciones]" class="form-control"></td>
                        <td><button type="button" class="btn btn-sm btn-danger btn-remove-row"><i class="fas fa-trash"></i></button></td>
                    </tr>
                `;
                $('#tabla-masiva tbody').append(newRow);
                $('.select2-prod').last().select2({
                    theme: 'bootstrap4'
                });
                rowIdx++;
            });

            $(document).on('click', '.btn-remove-row', function() {
                $(this).closest('tr').remove();
            });

            // Submit masivo
            $('#form-masivo').submit(function(e) {
                e.preventDefault();
                $.post("{{ route('admin.requerimientos.store') }}", $(this).serialize())
                    .done(function(res) {
                        Swal.fire('¡Éxito!', res.message, 'success');
                        $('#modal-nuevo-requerimiento').modal('hide');
                        table.ajax.reload();
                        // Reset form
                        $('#form-masivo')[0].reset();
                        $('#tabla-masiva tbody').html(`
                        <tr>
                            <td>
                                <select name="detalles[0][producto_id]" class="form-control select2-prod" style="width: 100%;" required>
                                    <option value="">Seleccione producto...</option>
                                    @foreach ($productos as $p)
                                        <option value="{{ $p->prod_id }}">{{ $p->prod_nombre }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="number" name="detalles[0][cantidad]" step="0.01" class="form-control" required></td>
                            <td><input type="text" name="detalles[0][observaciones]" class="form-control"></td>
                            <td></td>
                        </tr>
                    `);
                        $('.select2-prod').select2({
                            theme: 'bootstrap4'
                        });
                    })
                    .fail(function(err) {
                        Swal.fire('Error', 'No se pudieron guardar los requerimientos.', 'error');
                    });
            });

            // Checkbox logic
            $('#select-all').on('click', function() {
                $('.req-checkbox').prop('checked', this.checked);
                updateCount();
            });

            $(document).on('change', '.req-checkbox', function() {
                updateCount();
            });

            function updateCount() {
                $('#count-selected').text($('.req-checkbox:checked').length);
            }

            // Status actions
            $(document).on('click', '.btn-aprobar', function() {
                cambiarEstado($(this).data('id'), 'APROBADO');
            });

            $(document).on('click', '.btn-rechazar', function() {
                cambiarEstado($(this).data('id'), 'RECHAZADO');
            });

            function cambiarEstado(id, estado) {
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "El requerimiento pasará a estado " + estado,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, cambiar',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post("{{ url('admin/requerimientos-produccion') }}/" + id + "/estado", {
                            _token: "{{ csrf_token() }}",
                            estado: estado
                        }).done(function(res) {
                            Swal.fire('¡Listo!', res.message, 'success');
                            table.ajax.reload();
                        });
                    }
                });
            }

            // Consolidation
            $('#btn-consolidar').click(function() {
                var selected = [];
                $('.req-checkbox:checked').each(function() {
                    selected.push($(this).val());
                });

                if (selected.length === 0) {
                    Swal.fire('Atención', 'Selecciona al menos un requerimiento aprobado para consolidar',
                        'warning');
                    return;
                }

                $.post("{{ route('admin.requerimientos.consolidar') }}", {
                    _token: "{{ csrf_token() }}",
                    ids: selected
                }).done(function(res) {
                    Swal.fire('¡Éxito!', res.message, 'success');
                    table.ajax.reload();
                    $('#select-all').prop('checked', false);
                    updateCount();
                });
            });
        });
    </script>
@stop
