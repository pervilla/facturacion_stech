@extends('adminlte::page')

@section('title', 'Órdenes de Producción')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Órdenes de Producción</h1>
        <div>
            <a href="{{ route('admin.requerimientos.index') }}" class="btn btn-outline-secondary btn-sm mr-1">
                <i class="fas fa-clipboard-list"></i> Requerimientos
            </a>
            <a href="{{ route('admin.produccion.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Nueva Orden
            </a>
        </div>
    </div>
@stop

@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)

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
                    <h3 id="stat-en-proceso">{{ $stats['en_proceso'] }}</h3>
                    <p>En proceso</p>
                </div>
                <div class="icon"><i class="fas fa-cogs"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3 id="stat-finalizadas">{{ $stats['finalizadas'] }}</h3>
                    <p>Finalizadas</p>
                </div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-secondary">
                <div class="inner">
                    <h3 id="stat-anuladas">{{ $stats['anuladas'] }}</h3>
                    <p>Anuladas</p>
                </div>
                <div class="icon"><i class="fas fa-ban"></i></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="row align-items-center w-100">
                <div class="col-md-4">
                    <h3 class="card-title mb-0">Listado de órdenes</h3>
                </div>
                <div class="col-md-8">
                    <div class="form-inline justify-content-end">
                        <input type="text" id="buscarOrden" class="form-control form-control-sm mr-3"
                            placeholder="Buscar por N°, producto u observación...">
                        <label class="mr-1 small text-muted mb-0" for="filtroEstadoOrden">Estado:</label>
                        <select id="filtroEstadoOrden" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="PENDIENTE">Pendientes</option>
                            <option value="EN_PROCESO">En proceso</option>
                            <option value="FINALIZADO">Finalizadas</option>
                            <option value="ANULADO">Anuladas</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <table id="tabla-ordenes" class="table table-bordered table-striped table-sm w-100">
                <thead>
                    <tr>
                        <th width="60">N°</th>
                        <th>Fecha</th>
                        <th>Entrega</th>
                        <th>Almacén</th>
                        <th>Productos</th>
                        <th class="text-center">Estado</th>
                        <th>Responsable</th>
                        <th class="text-right">Costo</th>
                        <th width="100">Acciones</th>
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
            var CSRF = '{{ csrf_token() }}';
            var searchTimer = null;

            var table = $('#tabla-ordenes').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ajax: {
                    url: "{{ route('admin.produccion.index') }}",
                    data: function(d) {
                        d.estado = $('#filtroEstadoOrden').val();
                        d.buscar = $('#buscarOrden').val();
                    }
                },
                columns: [{
                        data: 'id',
                        name: 'orden_produccion.id',
                        className: 'text-center'
                    },
                    {
                        data: 'fecha_fmt',
                        name: 'orden_produccion.fecha',
                        orderable: false
                    },
                    {
                        data: 'entrega_fmt',
                        name: 'orden_produccion.fecha_entrega',
                        orderable: false
                    },
                    {
                        data: 'almacen_nombre',
                        name: 'almacen_nombre',
                        orderable: false
                    },
                    {
                        data: 'productos_resumen',
                        name: 'productos_resumen',
                        orderable: false
                    },
                    {
                        data: 'estado',
                        name: 'orden_produccion.estado',
                        className: 'text-center',
                        orderable: false
                    },
                    {
                        data: 'responsable_nombre',
                        name: 'responsable_nombre',
                        orderable: false
                    },
                    {
                        data: 'costo_total',
                        name: 'costo_total',
                        className: 'text-right',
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
                    [0, 'desc']
                ],
                pageLength: 15,
                language: {
                    processing: 'Cargando...',
                    lengthMenu: 'Mostrar _MENU_ registros',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    infoEmpty: 'Sin registros',
                    zeroRecords: 'No se encontraron órdenes',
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
                    $('#stat-en-proceso').text(json.stats.en_proceso);
                    $('#stat-finalizadas').text(json.stats.finalizadas);
                    $('#stat-anuladas').text(json.stats.anuladas);
                }
            });

            $('#filtroEstadoOrden').on('change', function() {
                table.ajax.reload();
            });

            $('#buscarOrden').on('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function() {
                    table.ajax.reload();
                }, 300);
            });

            $('#tabla-ordenes tbody').on('click', '.btn-anular', function() {
                var id = $(this).data('id');
                Swal.fire({
                    title: '¿Anular orden?',
                    text: 'La orden se marcará como ANULADA y no afectará el stock.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Sí, anular',
                    cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    $.post("{{ url('admin/produccion') }}/" + id + "/anular", {
                        _token: CSRF
                    }).done(function(res) {
                        if (res.success) {
                            toastr.success(res.message || 'Orden anulada');
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Error', res.message || 'No se pudo anular', 'error');
                        }
                    }).fail(function(xhr) {
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ||
                            'No se pudo anular la orden', 'error');
                    });
                });
            });
        });
    </script>
@stop
