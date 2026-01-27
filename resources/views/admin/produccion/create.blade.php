@extends('adminlte::page')
@section('title', 'Nueva Orden Producción')

@section('content_header')
    <h1>Nueva Orden de Producción</h1>
@stop

@section('plugins.Select2', true)
@section('plugins.Toastr', true)

@section('content')
    <form id="form-orden">
        @csrf
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Datos Generales</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Fecha Inicio</label>
                            <input type="date" name="fecha" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Fecha Entrega (Est.)</label>
                            <input type="date" name="fecha_entrega" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Observaciones</label>
                            <input type="text" name="observaciones" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title">Productos a Producir</h3>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <select id="select-producto" class="form-control select2">
                                <option value="">-- Seleccionar Producto (Con Receta) --</option>
                                @foreach ($productos as $p)
                                    <option value="{{ $p->prod_id }}" data-nombre="{{ $p->prod_nombre }}">
                                        {{ $p->prod_nombre }}</option>
                                @endforeach
                            </select>
                            <div class="input-group-append">
                                <input type="number" id="input-cantidad" class="form-control" placeholder="Cant."
                                    style="width: 100px;" min="1" value="1">
                                <button type="button" class="btn btn-success" id="btn-add">Agregar</button>
                            </div>
                        </div>
                    </div>
                </div>

                <table class="table table-bordered table-striped" id="tabla-detalles">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th width="150">Cantidad Programada</th>
                            <th width="50"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Generar Orden</button>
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

            let detalles = [];

            $('#btn-add').click(function() {
                let prodId = $('#select-producto').val();
                let prodNombre = $('#select-producto option:selected').data('nombre');
                let cantidad = parseFloat($('#input-cantidad').val());

                if (!prodId || cantidad <= 0) {
                    toastr.warning('Seleccione producto y cantidad válida');
                    return;
                }

                // Check duplicate
                if (detalles.find(d => d.producto_id == prodId)) {
                    toastr.warning('El producto ya está en la lista');
                    return;
                }

                let id = Date.now();
                detalles.push({
                    id,
                    producto_id: prodId,
                    cantidad
                });

                let row = `
                <tr id="row-${id}">
                    <td>${prodNombre} <input type="hidden" name="detalles[${id}][producto_id]" value="${prodId}"></td>
                    <td>
                        <input type="number" class="form-control" name="detalles[${id}][cantidad]" value="${cantidad}" step="0.01" min="0.01">
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(${id}, ${prodId})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `;
                $('#tabla-detalles tbody').append(row);

                // Reset
                $('#select-producto').val('').trigger('change');
                $('#input-cantidad').val(1);
            });

            window.removeRow = function(id, prodId) {
                detalles = detalles.filter(d => d.producto_id != prodId);
                $(`#row-${id}`).remove();
            }

            $('#form-orden').submit(function(e) {
                e.preventDefault();
                if (detalles.length === 0) {
                    toastr.error('Agregue al menos un producto');
                    return;
                }

                $.post("{{ route('admin.produccion.store') }}", $(this).serialize())
                    .done(function(res) {
                        toastr.success(res.message);
                        setTimeout(() => window.location.href = "{{ route('admin.produccion.index') }}",
                            1000);
                    })
                    .fail(function(err) {
                        toastr.error(err.responseJSON.message || 'Error al guardar');
                    });
            });
        });
    </script>
@stop
