@extends('adminlte::page')
@section('title', 'Nuevo Traslado')

@section('content_header')
    <h1>Nuevo Traslado entre Almacenes</h1>
@stop

@section('plugins.Select2', true)
@section('plugins.Toastr', true)

@section('content')
    <form id="form-traslado">
        @csrf
        <div class="row">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Configuración del Traslado</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Fecha</label>
                                    <input type="date" name="fecha" class="form-control" value="{{ date('Y-m-d') }}"
                                        required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Almacén Origen</label>
                                    <select name="almacen_origen_id" class="form-control select2" required>
                                        <option value="">-- Seleccionar --</option>
                                        @foreach ($almacenes as $alm)
                                            <option value="{{ $alm->alm_id }}">{{ $alm->alm_nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Almacén Destino</label>
                                    <select name="almacen_destino_id" class="form-control select2" required>
                                        <option value="">-- Seleccionar --</option>
                                        @foreach ($almacenes as $alm)
                                            <option value="{{ $alm->alm_id }}">{{ $alm->alm_nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Observaciones</label>
                            <input type="text" name="observaciones" class="form-control"
                                placeholder="Motivo del traslado...">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title">Productos a Trasladar</h3>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-8">
                        <div class="input-group">
                            <select id="select-producto" class="form-control select2" style="width: 50%;">
                                <option value="">-- Seleccionar Producto --</option>
                                @foreach ($productos as $p)
                                    <option value="{{ $p->prod_id }}" data-nombre="{{ $p->prod_nombre }}">
                                        {{ $p->prod_nombre }} [{{ $p->prod_codigo }}]
                                    </option>
                                @endforeach
                            </select>
                            <select id="select-unidad" class="form-control" style="max-width: 150px;">
                                <option value="">-- Unidad --</option>
                            </select>
                            <input type="number" id="input-cantidad" class="form-control" placeholder="Cant."
                                style="max-width: 100px;" step="0.0001" min="0.0001" value="1">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-success" id="btn-add"><i
                                        class="fas fa-plus"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <table class="table table-bordered table-striped" id="tabla-detalles">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Unidad</th>
                            <th width="150">Cantidad</th>
                            <th width="50"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-exchange-alt"></i> Procesar
                    Traslado</button>
            </div>
        </div>
    </form>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap4'
            });

            // Cargar unidades al seleccionar producto
            $('#select-producto').on('change', function() {
                let prodId = $(this).val();
                let unitSelect = $('#select-unidad');
                unitSelect.html('<option value="">...</option>');

                if (!prodId) return;

                $.post("{{ route('productos.get') }}", {
                        _token: "{{ csrf_token() }}",
                        prod_id: prodId
                    })
                    .done(function(res) {
                        unitSelect.empty();
                        if (res.product && res.product.unidades) {
                            res.product.unidades.forEach(u => {
                                unitSelect.append(
                                    `<option value="${u.prod_unidad_id || u.id}">${u.medida?.medida_nombre || u.medida_nombre}</option>`
                                    );
                            });
                        }
                    });
            });

            let detalles = [];

            $('#btn-add').click(function() {
                let prodId = $('#select-producto').val();
                let prodNombre = $('#select-producto option:selected').data('nombre');
                let unitId = $('#select-unidad').val();
                let unitNombre = $('#select-unidad option:selected').text();
                let cantidad = parseFloat($('#input-cantidad').val());

                if (!prodId || !unitId || cantidad <= 0) {
                    toastr.warning('Complete los datos del producto');
                    return;
                }

                let id = Date.now();
                detalles.push({
                    id,
                    producto_id: prodId,
                    unidad_id: unitId,
                    cantidad
                });

                let row = `
                <tr id="row-${id}">
                    <td>${prodNombre} <input type="hidden" name="detalles[${id}][producto_id]" value="${prodId}"></td>
                    <td>${unitNombre} <input type="hidden" name="detalles[${id}][unidad_id]" value="${unitId}"></td>
                    <td>
                        <input type="number" class="form-control" name="detalles[${id}][cantidad]" value="${cantidad}" step="0.0001" min="0.0001">
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(${id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                `;
                $('#tabla-detalles tbody').append(row);
                $('#select-producto').val('').trigger('change');
                $('#input-cantidad').val(1);
            });

            window.removeRow = function(id) {
                $(`#row-${id}`).remove();
                // Opcional: limpiar de array 'detalles' si se usa para validación previa
            }

            $('#form-traslado').submit(function(e) {
                e.preventDefault();
                if ($('#tabla-detalles tbody tr').length === 0) {
                    toastr.error('Agregue al menos un producto');
                    return;
                }

                $.post("{{ route('admin.traslados.store') }}", $(this).serialize())
                    .done(function(res) {
                        toastr.success(res.message);
                        setTimeout(() => window.location.href = "{{ route('admin.traslados.index') }}",
                            1000);
                    })
                    .fail(function(err) {
                        toastr.error(err.responseJSON.message || 'Error al procesar');
                    });
            });
        });
    </script>
@stop
