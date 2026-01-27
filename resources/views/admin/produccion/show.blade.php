@extends('adminlte::page')
@section('title', 'Detalle Orden Producción')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1>Orden de Producción #{{ $orden->id }}</h1>
        </div>
        <div class="col-sm-6 text-right">
            <a href="{{ route('admin.produccion.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
@stop

@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)

@section('content')
    <div class="row">
        <div class="col-md-4">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Información de la Orden</h3>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-unbordered mb-3">
                        <li class="list-group-item">
                            <b>Fecha de Orden</b> <a class="float-right text-dark">{{ $orden->fecha }}</a>
                        </li>
                        <li class="list-group-item">
                            <b>Entrega Estimada</b> <a class="float-right text-dark">{{ $orden->fecha_entrega }}</a>
                        </li>
                        <li class="list-group-item">
                            <b>Responsable</b> <a class="float-right text-dark">{{ $orden->responsable->name ?? '-' }}</a>
                        </li>
                        <li class="list-group-item">
                            <b>Estado</b>
                            <span
                                class="float-right badge badge-{{ $orden->estado == 'FINALIZADO' ? 'success' : ($orden->estado == 'PENDIENTE' ? 'warning' : 'info') }}">
                                {{ $orden->estado }}
                            </span>
                        </li>
                    </ul>
                    <p class="text-muted">
                        <strong><i class="fas fa-book mr-1"></i> Observaciones</strong>
                        <br>
                        {{ $orden->observaciones ?: 'Sin observaciones' }}
                    </p>

                    @if ($orden->estado != 'FINALIZADO' && $orden->estado != 'ANULADO')
                        <button class="btn btn-success btn-block" id="btn-producir">
                            <i class="fas fa-industry"></i> <b>Finalizar y Procesar</b>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Productos a Producir</h3>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Receta</th>
                                <th class="text-center">Cant. Programada</th>
                                <th class="text-center">Cant. Producida</th>
                                <th class="text-right">Costo Est. Unit (Ref)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orden->detalles as $detalle)
                                <tr>
                                    <td>{{ $detalle->producto->prod_nombre }}</td>
                                    <td>
                                        @if ($detalle->receta)
                                            <span class="text-primary">{{ $detalle->receta->nombre }}</span>
                                        @else
                                            <span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Sin
                                                Receta</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ number_format($detalle->cantidad_programada, 4) }}</td>
                                    <td class="text-center">
                                        @if ($orden->estado == 'FINALIZADO')
                                            {{ number_format($detalle->cantidad_producida, 4) }}
                                        @else
                                            <span class="text-muted">Pendiente</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        @if ($orden->estado == 'FINALIZADO')
                                            S/ {{ number_format($detalle->costo_unitario, 4) }}
                                        @else
                                            S/
                                            {{ number_format($detalle->receta ? $detalle->receta->costo_estimado : 0, 4) }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($orden->estado == 'FINALIZADO')
                <div class="alert alert-success mt-3">
                    <h5><i class="icon fas fa-check"></i> Producción Completada</h5>
                    El stock de los insumos ha sido descontado y el stock de los productos terminados ha sido incrementado.
                    Los costos promedio de los productos terminados han sido recalculados.
                </div>
            @endif
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            $('#btn-producir').click(function() {
                Swal.fire({
                    title: '¿Confirmar ejecución de producción?',
                    text: "Se descontará el stock de insumos según las recetas y se cargará el producto terminado.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sí, Producir ahora',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        procesarProduccion();
                    }
                });
            });

            function procesarProduccion() {
                Swal.fire({
                    title: 'Procesando...',
                    html: 'Descontando insumos y calculando costos',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading()
                    }
                });

                $.post("{{ route('admin.produccion.producir') }}", {
                        _token: "{{ csrf_token() }}",
                        orden_id: "{{ $orden->id }}"
                    })
                    .done(function(res) {
                        Swal.fire('Éxito', res.message, 'success').then(() => {
                            location.reload();
                        });
                    })
                    .fail(function(err) {
                        Swal.fire('Error', err.responseJSON.message || 'Error en el proceso', 'error');
                    });
            }
        });
    </script>
@stop
