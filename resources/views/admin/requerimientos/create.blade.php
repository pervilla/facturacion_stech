@extends('adminlte::page')

@section('title', 'Nuevo Requerimiento de Producción')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Nuevo Requerimiento de Producción</h1>
        <a href="{{ route('admin.requerimientos.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
@stop

@section('plugins.Select2', true)
@section('plugins.Sweetalert2', true)

@section('content')
    <div class="card card-outline card-info mb-3">
        <div class="card-body py-3">
            <div class="d-flex align-items-start">
                <i class="fas fa-info-circle text-info fa-lg mr-2 mt-1"></i>
                <div class="small">
                    <strong>¿Para qué sirve?</strong> Registra una <strong>solicitud interna</strong> de producción.
                    No descuenta stock ni crea la orden: un responsable la aprueba y, al <strong>consolidar</strong>,
                    se genera la orden de producción agrupada por almacén y producto.
                    <div class="mt-2">
                        <span class="badge badge-primary">1. Solicita</span>
                        <span class="badge badge-info ml-1">2. Aprueba</span>
                        <span class="badge badge-success ml-1">3. Consolida en orden</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-7">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-clipboard-list mr-1"></i> Detalles de la Solicitud</h3>
                </div>
                <form id="form-requerimiento">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label><i class="fas fa-cube text-muted mr-1"></i> Producto / Preparación a fabricar</label>
                            <select name="detalles[0][producto_id]" class="form-control select2" style="width: 100%;" required>
                                <option value="">Seleccione un producto con receta activa...</option>
                                @foreach ($productos as $p)
                                    <option value="{{ $p->prod_id }}">
                                        {{ $p->prod_nombre }}{{ $p->prod_es_preparacion ? ' (Preparación)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-sort-numeric-up text-muted mr-1"></i> Cantidad solicitada</label>
                                    <input type="number" name="detalles[0][cantidad]" step="0.01" min="0.01"
                                        class="form-control" placeholder="0.00" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-warehouse text-muted mr-1"></i> Almacén / Destino</label>
                                    <select name="almacen_id" class="form-control select2" style="width: 100%;" required>
                                        @foreach ($almacenes as $a)
                                            <option value="{{ $a->alm_id }}">{{ $a->alm_nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label><i class="fas fa-comment text-muted mr-1"></i> Observaciones (opcional)</label>
                            <textarea name="detalles[0][observaciones]" class="form-control" rows="3"
                                placeholder="Detalles adicionales..."></textarea>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <a href="{{ route('admin.requerimientos.index') }}" class="btn btn-default">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enviar Requerimiento
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card card-info card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list-ol mr-1"></i> ¿Cómo funciona?</h3>
                </div>
                <div class="card-body">
                    <div class="d-flex mb-3">
                        <span class="badge badge-primary badge-pill mr-2" style="height: 22px;">1</span>
                        <div>
                            <strong>Solicita</strong>
                            <div class="small text-muted">Registra producto/preparación, cantidad y almacén destino.</div>
                        </div>
                    </div>
                    <div class="d-flex mb-3">
                        <span class="badge badge-info badge-pill mr-2" style="height: 22px;">2</span>
                        <div>
                            <strong>Aprobación</strong>
                            <div class="small text-muted">El responsable revisa y aprueba o rechaza la solicitud.</div>
                        </div>
                    </div>
                    <div class="d-flex mb-0">
                        <span class="badge badge-success badge-pill mr-2" style="height: 22px;">3</span>
                        <div>
                            <strong>Consolidación</strong>
                            <div class="small text-muted">Al consolidar, se crea la orden de producción agrupada por almacén y producto.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap4'
            });

            $('#form-requerimiento').on('submit', function(e) {
                e.preventDefault();

                $.post("{{ route('admin.requerimientos.store') }}", $(this).serialize())
                    .done(function(res) {
                        if (res.success) {
                            Swal.fire({
                                title: 'Registrado',
                                text: res.message,
                                icon: 'success'
                            }).then(function() {
                                window.location.href = "{{ route('admin.requerimientos.index') }}";
                            });
                        } else {
                            Swal.fire('Error', res.message || 'No se pudo guardar el requerimiento', 'error');
                        }
                    })
                    .fail(function(xhr) {
                        var msg = 'No se pudo guardar el requerimiento. Revisa los campos.';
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
