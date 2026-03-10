@extends('adminlte::page')

@section('title', 'Solicitar Requerimiento')

@section('content_header')
    <h1>Nuevo Requerimiento de Producción</h1>
@stop

@section('plugins.Select2', true)
@section('plugins.Sweetalert2', true)

@section('content')
    <div class="row">
        <div class="col-md-6">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Detalles de la Solicitud</h3>
                </div>
                <form id="form-requerimiento">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label>Producto a Fabricar</label>
                            <select name="producto_id" class="form-control select2" style="width: 100%;" required>
                                <option value="">Seleccione un producto con receta...</option>
                                @foreach ($productos as $p)
                                    <option value="{{ $p->prod_id }}">{{ $p->prod_nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Cantidad Solicitada</label>
                            <input type="number" name="cantidad" step="0.01" class="form-control" placeholder="0.00"
                                required>
                        </div>
                        <div class="form-group">
                            <label>Almacén / Destino</label>
                            <select name="almacen_id" class="form-control select2" style="width: 100%;" required>
                                @foreach ($almacenes as $a)
                                    <option value="{{ $a->alm_id }}">{{ $a->alm_nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Observaciones (Opcional)</label>
                            <textarea name="observaciones" class="form-control" rows="3" placeholder="Detalles adicionales..."></textarea>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enviar Requerimiento
                        </button>
                        <a href="{{ route('admin.requerimientos.index') }}" class="btn btn-default float-right">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">Información</h3>
                </div>
                <div class="card-body">
                    <p>Utiliza este formulario para solicitar la producción de artículos que tengan una receta definida.</p>
                    <ul>
                        <li>Los administradores revisarán y aprobarán tu solicitud.</li>
                        <li>Una vez aprobada, el taller consolidará tu pedido con otros para iniciar la producción.</li>
                        <li>Podrás ver el avance en el listado de requerimientos.</li>
                    </ul>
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

            $('#form-requerimiento').submit(function(e) {
                e.preventDefault();

                $.post("{{ route('admin.requerimientos.store') }}", $(this).serialize())
                    .done(function(res) {
                        Swal.fire({
                            title: '¡Registrado!',
                            text: res.message,
                            icon: 'success'
                        }).then(() => {
                            window.location.href = "{{ route('admin.requerimientos.index') }}";
                        });
                    })
                    .fail(function(err) {
                        Swal.fire('Error', 'No se pudo guardar el requerimiento. Revisa los campos.',
                            'error');
                    });
            });
        });
    </script>
@stop
