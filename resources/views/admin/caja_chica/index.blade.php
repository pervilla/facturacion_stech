@extends('adminlte::page')

@section('title', 'Caja Chica')

@section('content_header')
    <h1>Gestión de Caja Chica</h1>
@stop

@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)

@section('content')
    <div class="card">
        <div class="card-header">
            <button class="btn btn-primary" onclick="abrirModalCrear()">
                <i class="fas fa-plus"></i> Nueva Caja Chica
            </button>
        </div>
        <div class="card-body">
            <table id="tabla-caja" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Saldo</th>
                        <th>Estado</th>
                        <th>Responsable</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nueva Caja -->
    <div class="modal fade" id="modal-crear" tabindex="-1">
        <div class="modal-dialog">
            <form id="form-crear">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Nueva Caja Chica</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nombre Identificador</label>
                            <input type="text" name="nombre" class="form-control" required
                                placeholder="Ej: Caja Chica Administración">
                        </div>
                        <div class="form-group">
                            <label>Saldo Inicial</label>
                            <input type="number" name="saldo_inicial" class="form-control" value="0.00" step="0.01">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Movimiento -->
    <div class="modal fade" id="modal-movimiento" tabindex="-1">
        <div class="modal-dialog">
            <form id="form-movimiento">
                @csrf
                <input type="hidden" name="caja_chica_id" id="mov_caja_id">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Registrar Movimiento</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Tipo</label>
                            <select name="tipo" class="form-control">
                                <option value="EGRESO">EGRESO (Gasto)</option>
                                <option value="INGRESO">INGRESO (Reposición)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Monto</label>
                            <input type="number" name="monto" class="form-control" required step="0.01">
                        </div>
                        <div class="form-group">
                            <label>Concepto</label>
                            <input type="text" name="concepto" class="form-control" required
                                placeholder="Ej: Pasajes, Útiles de limpieza...">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Registrar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@stop

@section('js')
    <script>
        let tabla;
        $(document).ready(function() {
            tabla = $('#tabla-caja').DataTable({
                ajax: "{{ route('admin.caja_chica.index') }}",
                columns: [{
                        data: 'id'
                    },
                    {
                        data: 'nombre'
                    },
                    {
                        data: 'saldo',
                        render: $.fn.dataTable.render.number(',', '.', 2, 'S/ ')
                    },
                    {
                        data: 'estado'
                    },
                    {
                        data: 'responsable'
                    },
                    {
                        data: 'acciones',
                        orderable: false,
                        searchable: false
                    },
                ]
            });

            $('#form-crear').submit(function(e) {
                e.preventDefault();
                $.post("{{ route('admin.caja_chica.store') }}", $(this).serialize())
                    .done(function() {
                        $('#modal-crear').modal('hide');
                        tabla.ajax.reload();
                        Swal.fire('Éxito', 'Caja creada', 'success');
                    });
            });

            $('#form-movimiento').submit(function(e) {
                e.preventDefault();
                $.post("{{ route('admin.caja_chica.movimiento') }}", $(this).serialize())
                    .done(function() {
                        $('#modal-movimiento').modal('hide');
                        tabla.ajax.reload();
                        Swal.fire('Éxito', 'Movimiento registrado', 'success');
                    })
                    .fail(function(err) {
                        Swal.fire('Error', err.responseJSON.message || 'Error al guardar', 'error');
                    });
            });
        });

        function abrirModalCrear() {
            $('#form-crear')[0].reset();
            $('#modal-crear').modal('show');
        }

        function abrirModalMovimiento(id) {
            $('#form-movimiento')[0].reset();
            $('#mov_caja_id').val(id);
            $('#modal-movimiento').modal('show');
        }

        function verHistorial(id) {
            // Implementar modal historial o redirección
            alert('Historial de caja ' + id);
        }
    </script>
@stop
