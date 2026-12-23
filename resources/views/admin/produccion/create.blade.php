@extends('adminlte::page')

@section('title', 'Nueva Orden de Producción')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Nueva Orden de Producción</h1>
        <a href="{{ route('admin.produccion.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
@stop

@section('plugins.Select2', true)
@section('plugins.Toastr', true)

@section('content')
    <div class="card card-outline card-info mb-3">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap align-items-center">
                <div class="mr-4 mb-2 mb-md-0" style="min-width: 280px; max-width: 480px;">
                    <h5 class="mb-1 text-info"><i class="fas fa-info-circle mr-1"></i> ¿Para qué sirve esta pantalla?</h5>
                    <p class="mb-0 small text-muted">
                        Programa una orden de producción directa: eliges productos/preparaciones y cantidad.
                        Luego revisas insumos y faltantes, ajustas la cantidad real producida y finalizas para mover el stock.
                    </p>
                </div>
                <div class="d-flex flex-wrap align-items-center ml-md-auto">
                    <div class="d-flex align-items-center mr-3 mb-2 mb-md-0">
                        <span class="badge badge-primary badge-pill mr-2">1</span>
                        <div><strong>Programa</strong><br><small class="text-muted">Productos y cantidades</small></div>
                    </div>
                    <i class="fas fa-chevron-right text-muted mr-3 d-none d-md-block"></i>
                    <div class="d-flex align-items-center mr-3 mb-2 mb-md-0">
                        <span class="badge badge-info badge-pill mr-2">2</span>
                        <div><strong>Revisa</strong><br><small class="text-muted">Insumos y faltantes</small></div>
                    </div>
                    <i class="fas fa-chevron-right text-muted mr-3 d-none d-md-block"></i>
                    <div class="d-flex align-items-center">
                        <span class="badge badge-success badge-pill mr-2">3</span>
                        <div><strong>Finaliza</strong><br><small class="text-muted">Consume y carga stock</small></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
                            <label>Fecha de orden</label>
                            <input type="date" name="fecha" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Fecha de entrega (est.)</label>
                            <input type="date" name="fecha_entrega" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Almacén de producción</label>
                            <select name="almacen_id" class="form-control" required>
                                @foreach ($almacenes as $almacen)
                                    <option value="{{ $almacen->alm_id }}"
                                        {{ (string) $almacen->alm_id === (string) $almacenDefault ? 'selected' : '' }}>
                                        {{ $almacen->alm_nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Observaciones</label>
                            <input type="text" name="observaciones" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title">Productos a Producir</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Producto / Preparación (con receta activa)</label>
                            <div class="input-group">
                                <select id="select-producto" class="form-control select2" style="width: 75%;">
                                    <option value="">-- Seleccionar --</option>
                                    @foreach ($productos as $p)
                                        <option value="{{ $p['prod_id'] }}"
                                            data-nombre="{{ $p['prod_nombre'] }}"
                                            data-prep="{{ $p['prod_es_preparacion'] }}"
                                            data-rendimiento="{{ $p['rendimiento'] }}"
                                            data-unidad="{{ $p['unidad'] }}"
                                            data-costo="{{ $p['costo'] }}">
                                            {{ $p['prod_nombre'] }}{{ $p['prod_es_preparacion'] ? ' (Preparación)' : '' }}
                                            — rinde {{ number_format($p['rendimiento'], 2) }} {{ $p['unidad'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="input-group-append" style="flex: 1;">
                                    <input type="number" id="input-cantidad" class="form-control" placeholder="Cantidad"
                                        style="max-width: 110px;" min="0.01" step="0.01" value="1">
                                    <button type="button" class="btn btn-success" id="btn-add">
                                        <i class="fas fa-plus"></i> Agregar
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted">La cantidad se ingresa en las unidades de rendimiento de la receta.</small>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0" id="tabla-detalles">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th width="150">Rendimiento</th>
                                        <th width="120">Cantidad</th>
                                        <th class="text-right" width="120">Costo est. unit.</th>
                                        <th class="text-right" width="120">Costo est.</th>
                                        <th width="45"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="fila-vacia">
                                        <td colspan="6" class="text-center text-muted py-3">Agrega los productos a producir.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card card-outline card-secondary" style="position: sticky; top: 15px;">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calculator"></i> Resumen</h3>
                    </div>
                    <div class="card-body">
                        <div class="text-center border rounded p-3 mb-3 bg-light">
                            <small class="text-muted text-uppercase">Costo estimado</small>
                            <h3 class="mb-0 text-success" id="resumen-costo">S/ 0.00</h3>
                        </div>
                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item">
                                <b>Productos en la orden</b>
                                <span class="badge badge-secondary float-right" id="resumen-productos">0</span>
                            </li>
                        </ul>
                        <div class="alert alert-light border small mb-3">
                            <i class="fas fa-lightbulb text-warning mr-1"></i>
                            Después de crearla podrás ver los materiales requeridos, el stock y los faltantes antes de procesarla.
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-save"></i> Generar Orden
                        </button>
                        <a href="{{ route('admin.produccion.index') }}" class="btn btn-default btn-block">
                            Cancelar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop

@section('js')
    <script>
        function escOrden(val) {
            return $('<div>').text(val == null ? '' : val).html();
        }

        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap4'
            });

            var rowCounter = 0;

            function recalcular() {
                var total = 0;
                var count = 0;

                $('#tabla-detalles tbody tr').not('.fila-vacia').each(function() {
                    var $tr = $(this);
                    var cantidad = parseFloat($tr.find('.cantidad-input').val()) || 0;
                    var costo = parseFloat($tr.attr('data-costo')) || 0;
                    var linea = cantidad * costo;

                    $tr.find('.costo-linea').text('S/ ' + linea.toFixed(2));
                    total += linea;
                    count++;
                });

                $('#resumen-productos').text(count);
                $('#resumen-costo').text('S/ ' + total.toFixed(2));
            }

            $('#btn-add').click(function() {
                var $opt = $('#select-producto option:selected');
                var prodId = $('#select-producto').val();
                var prodNombre = $opt.data('nombre');
                var prep = $opt.data('prep');
                var rendimiento = parseFloat($opt.data('rendimiento')) || 1;
                var unidad = $opt.data('unidad') || 'UNIDAD';
                var costo = parseFloat($opt.data('costo')) || 0;
                var cantidad = parseFloat($('#input-cantidad').val());

                if (!prodId || !cantidad || cantidad <= 0) {
                    toastr.warning('Seleccione un producto y una cantidad válida');
                    return;
                }

                var duplicado = false;
                $('#tabla-detalles tbody tr').not('.fila-vacia').each(function() {
                    if (String($(this).attr('data-producto')) === String(prodId)) {
                        duplicado = true;
                    }
                });
                if (duplicado) {
                    toastr.warning('El producto ya está en la lista');
                    return;
                }

                var badge = prep == 1 ? ' <span class="badge badge-info">Preparación</span>' : '';
                var id = Date.now() + '_' + (rowCounter++);

                var row = '<tr id="row-' + id + '" data-producto="' + prodId + '" data-costo="' + costo + '">' +
                    '<td><strong>' + escOrden(prodNombre) + '</strong>' + badge +
                    '<input type="hidden" name="detalles[' + id + '][producto_id]" value="' + prodId + '"></td>' +
                    '<td class="text-muted">' + numberFormat(rendimiento, 2) + ' ' + escOrden(unidad) + '</td>' +
                    '<td><input type="number" class="form-control form-control-sm cantidad-input" name="detalles[' +
                    id + '][cantidad]" value="' + cantidad + '" step="0.01" min="0.01" required></td>' +
                    '<td class="text-right">S/ ' + costo.toFixed(2) + '</td>' +
                    '<td class="text-right costo-linea">S/ 0.00</td>' +
                    '<td class="text-center"><button type="button" class="btn btn-danger btn-xs btn-quitar">' +
                    '<i class="fas fa-trash"></i></button></td>' +
                    '</tr>';

                $('.fila-vacia').remove();
                $('#tabla-detalles tbody').append(row);
                recalcular();

                $('#select-producto').val('').trigger('change');
                $('#input-cantidad').val(1);
            });

            function numberFormat(n, d) {
                return Number(n || 0).toLocaleString('es-PE', {
                    minimumFractionDigits: d,
                    maximumFractionDigits: d
                });
            }

            $(document).on('input', '.cantidad-input', recalcular);
            $(document).on('click', '.btn-quitar', function() {
                $(this).closest('tr').remove();
                recalcular();
            });

            $('#form-orden').submit(function(e) {
                e.preventDefault();

                if ($('#tabla-detalles tbody tr').not('.fila-vacia').length === 0) {
                    toastr.error('Agregue al menos un producto');
                    return;
                }

                $.post("{{ route('admin.produccion.store') }}", $(this).serialize())
                    .done(function(res) {
                        toastr.success(res.message || 'Orden creada');
                        setTimeout(function() {
                            window.location.href = "{{ url('admin/produccion') }}/" + res.orden_id;
                        }, 700);
                    })
                    .fail(function(err) {
                        var msg = 'Error al guardar la orden';
                        if (err.responseJSON) {
                            if (err.responseJSON.errors) {
                                msg = Object.values(err.responseJSON.errors).flat().join('<br>');
                            } else if (err.responseJSON.message) {
                                msg = err.responseJSON.message;
                            }
                        }
                        toastr.error(msg);
                    });
            });
        });
    </script>
@stop
