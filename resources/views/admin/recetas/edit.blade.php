@extends('adminlte::page')

@section('title', 'Editar Receta')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Editar Receta: {{ $receta->nombre }}</h1>
        <a href="{{ route('admin.recetas.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
@stop

@section('plugins.Select2', true)
@section('plugins.Toastr', true)

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
    @endif

    @php
        $factorReceta = (float) optional($receta->unidad)->factor_conversion ?: 1;
        $baseProducida = (float) $receta->cantidad_base * $factorReceta;
        $nombreUnidadReceta = optional(optional($receta->unidad)->medida)->medida_nombre ?? 'UND';
        $nombreUnidadBase = optional(optional($unidadBase)->medida)->medida_nombre ?? 'unidad base';
    @endphp
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        Esta receta está configurada para rendir
        <strong>{{ number_format((float) $receta->cantidad_base, 2) }} {{ $nombreUnidadReceta }}</strong>
        por lote, que equivalen a <strong>{{ number_format($baseProducida, 2) }} {{ $nombreUnidadBase }}</strong> de stock base.
        @if (abs($factorReceta - 1) >= 0.00001)
            <br>
            <small>La unidad de receta no es la unidad base de stock: el sistema convierte automáticamente usando el factor {{ number_format($factorReceta, 2) }}. Verifica si la orden se programa en unidades de receta o en piezas/unidades base.</small>
        @endif
    </div>

    <form id="form-receta">
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-md-6">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Datos Generales</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Producto Final / Preparación</label>
                            <select name="producto_id" class="form-control select2" required>
                                <option value="">-- Seleccionar --</option>
                                @foreach ($productos as $prod)
                                    <option value="{{ $prod->prod_id }}"
                                        {{ $receta->producto_id == $prod->prod_id ? 'selected' : '' }}>
                                        {{ $prod->prod_nombre }}{{ $prod->prod_es_preparacion ? ' (Preparación)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Puede ser un producto terminado o una preparación (semi-elaborado).</small>
                        </div>
                        <div class="form-group">
                            <label>Nombre de la Receta</label>
                            <input type="text" name="nombre" class="form-control" value="{{ $receta->nombre }}"
                                required>
                        </div>
                        <div class="form-group">
                            <label>Rendimiento (Cantidad Base)</label>
                            <div class="input-group">
                                <input type="number" name="cantidad_base" class="form-control"
                                    value="{{ $receta->cantidad_base }}" min="0.01" step="0.01" required>
                                <select name="unidad_id" id="unidad_final" class="form-control" required
                                    style="max-width: 180px;">
                                    @foreach ($receta->producto->unidades as $u)
                                        <option value="{{ $u->prod_unidad_id }}"
                                            data-precio="{{ $u->precio }}"
                                            {{ $receta->unidad_id == $u->prod_unidad_id ? 'selected' : '' }}>
                                            {{ $u->medida->medida_nombre ?? $u->medida_nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <small class="text-muted">
                                Cuántas unidades produce esta receta con los ingredientes indicados. Ej: 10 molde/UNIDAD,
                                8500 GRAMO.
                            </small>
                        </div>
                        <div class="form-group">
                            <label>Descripción / Instrucciones</label>
                            <textarea name="descripcion" class="form-control" rows="3">{{ $receta->descripcion }}</textarea>
                        </div>
                        <div class="form-group form-check">
                            <input type="hidden" name="activa" value="0">
                            <input type="checkbox" class="form-check-input" name="activa" id="activa" value="1"
                                {{ $receta->activa ? 'checked' : '' }}>
                            <label class="form-check-label" for="activa">Receta activa</label>
                            <small class="form-text text-muted">
                                Solo puede existir una receta activa por producto/preparación.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-search"></i> Buscar Insumos / Preparaciones</h3>
                    </div>
                    <div class="card-body">
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" id="busqueda_insumo"
                                placeholder="Buscar insumo o preparación...">
                            <div class="input-group-append">
                                <button class="btn btn-info" type="button" id="btn-buscar">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div id="lista-insumos" class="list-group" style="max-height: 320px; overflow-y: auto;">
                            <div class="list-group-item text-muted small">
                                Escriba al menos 2 letras para buscar insumos o preparaciones.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title">Ingredientes Requeridos</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-sm mb-0" id="tabla-detalles">
                                <thead>
                                    <tr>
                                        <th>Ingrediente</th>
                                        <th width="170">Unidad</th>
                                        <th width="130">Cantidad</th>
                                        <th class="text-right" width="110">Costo unit.</th>
                                        <th class="text-right" width="110">Costo línea</th>
                                        <th width="50"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="fila-vacia">
                                        <td colspan="6" class="text-center text-muted py-3">Sin ingredientes.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card card-outline card-secondary">
                    <div class="card-header">
                        <h3 class="card-title">Resumen de Costos</h3>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item">
                                <b>Costo total insumos</b>
                                <span class="float-right" id="resumen-total">S/ 0.00</span>
                            </li>
                            <li class="list-group-item">
                                <b>Costo por unidad</b>
                                <span class="float-right" id="resumen-unitario">S/ 0.0000</span>
                            </li>
                            <li class="list-group-item">
                                <b>Precio venta (unidad)</b>
                                <span class="float-right" id="resumen-precio">—</span>
                            </li>
                            <li class="list-group-item">
                                <b>Margen estimado</b>
                                <span class="float-right" id="resumen-margen">—</span>
                            </li>
                        </ul>
                        <small class="text-muted d-block mb-3">
                            El costo se calcula con los costos actuales de los insumos/preparaciones y el rendimiento indicado.
                        </small>
                        <button type="submit" class="btn btn-success btn-block">
                            <i class="fas fa-save"></i> Actualizar Receta
                        </button>
                        <a href="{{ route('admin.recetas.index') }}" class="btn btn-default btn-block">
                            Cancelar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="card card-outline card-secondary mt-3">
        <div class="card-header">
            <h3 class="card-title">Historial de versiones (versión actual: {{ $receta->version ?? 1 }})</h3>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm table-striped mb-0">
                <thead>
                    <tr>
                        <th>Versión</th>
                        <th>Fecha</th>
                        <th>Nombre</th>
                        <th>Rendimiento</th>
                        <th>Ingredientes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($historial as $h)
                        <tr>
                            <td>v{{ $h->version }}</td>
                            <td>{{ $h->created_at ? $h->created_at->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $h->snapshot['nombre'] ?? '-' }}</td>
                            <td>{{ $h->snapshot['cantidad_base'] ?? '-' }}</td>
                            <td>{{ count($h->snapshot['detalles'] ?? []) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Sin versiones anteriores.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('js')
    <script>
        function escReceta(val) {
            return $('<div>').text(val == null ? '' : val).html();
        }

        function fmtCosto(v) {
            v = parseFloat(v) || 0;
            return v.toFixed(v > 0 && v < 0.01 ? 6 : 4);
        }

        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap4'
            });

            var rowCounter = 0;

            function recalcularCostos() {
                var total = 0;

                $('#tabla-detalles tbody tr').not('.fila-vacia').each(function() {
                    var $tr = $(this);
                    var cantidad = parseFloat($tr.find('.cantidad-input').val()) || 0;
                    var costo = parseFloat($tr.find('.unit-select option:selected').data('costo')) || 0;
                    var linea = cantidad * costo;

                    $tr.find('.costo-unit').text('S/ ' + fmtCosto(costo));
                    $tr.find('.costo-linea').text('S/ ' + fmtCosto(linea));
                    total += linea;
                });

                var cantidadBase = parseFloat($('input[name="cantidad_base"]').val()) || 0;
                var costoUnitario = cantidadBase > 0 ? (total / cantidadBase) : 0;

                $('#resumen-total').text('S/ ' + total.toFixed(2));
                $('#resumen-unitario').text('S/ ' + fmtCosto(costoUnitario));

                var precio = parseFloat($('#unidad_final option:selected').data('precio')) || 0;
                var $margen = $('#resumen-margen');

                if (precio > 0 && costoUnitario > 0) {
                    var margen = ((precio - costoUnitario) / costoUnitario) * 100;
                    $('#resumen-precio').text('S/ ' + precio.toFixed(2));
                    $margen.text(margen.toFixed(1) + '%')
                        .removeClass('text-danger text-warning text-success text-dark')
                        .addClass(margen < 20 ? 'text-danger' : (margen < 40 ? 'text-warning' : 'text-success'));
                } else {
                    $('#resumen-precio').text('--');
                    $margen.text('--').removeClass('text-danger text-warning text-success').addClass('text-dark');
                }
            }

            $('select[name="producto_id"]').on('change', function() {
                var prodId = $(this).val();
                var unitSelect = $('#unidad_final');
                unitSelect.html('<option value="">Cargando...</option>');

                if (!prodId) {
                    unitSelect.html('<option value="">-- Unidad --</option>');
                    recalcularCostos();
                    return;
                }

                $.post("{{ route('productos.get') }}", {
                        _token: "{{ csrf_token() }}",
                        prod_id: prodId
                    })
                    .done(function(res) {
                        var p = res.product;
                        unitSelect.empty();

                        if (p && p.unidades && p.unidades.length) {
                            p.unidades.forEach(function(u) {
                                var nombre = (u.medida && u.medida.medida_nombre) || u.medida_nombre || 'UND';
                                unitSelect.append(
                                    '<option value="' + (u.prod_unidad_id || u.id) + '" data-precio="' +
                                    (parseFloat(u.precio) || 0) + '">' + nombre + '</option>'
                                );
                            });
                        } else {
                            unitSelect.html('<option value="">Sin Unidades</option>');
                        }
                        recalcularCostos();
                    });
            });

            var searchTimeout;
            $('#busqueda_insumo').on('keyup', function(e) {
                if (e.key === 'Enter') {
                    buscarInsumo($(this).val().trim());
                    return;
                }
                clearTimeout(searchTimeout);
                var query = $(this).val().trim();
                if (query.length >= 2) {
                    searchTimeout = setTimeout(function() {
                        buscarInsumo(query);
                    }, 400);
                }
            });

            $('#btn-buscar').click(function() {
                buscarInsumo($('#busqueda_insumo').val().trim());
            });

            function buscarInsumo(query) {
                $('#lista-insumos').html(
                    '<div class="p-2 text-center"><i class="fas fa-spinner fa-spin"></i></div>');

                $.get("{{ route('productos.buscador') }}", {
                        busqueda: query,
                        prod_es_insumo: 1,
                        prod_estado: 1
                    })
                    .done(function(res) {
                        var productos = res.data || res;
                        var container = $('#lista-insumos');
                        container.empty();

                        if (!productos.length) {
                            container.html('<div class="p-2 text-muted">No encontrado</div>');
                            return;
                        }

                        productos.forEach(function(p) {
                            var badge = p.prod_es_preparacion == 1 ?
                                '<span class="badge badge-info ml-1">Preparación</span>' : '';
                            var costoBase = parseFloat(p.costo_base_calculado) || 0;
                            var item = $(
                                '<a href="#" class="list-group-item list-group-item-action">' +
                                '<div class="d-flex w-100 justify-content-between">' +
                                '<div><h6 class="mb-1 text-primary text-bold">' + escReceta(p.prod_nombre) +
                                badge + '</h6>' +
                                '<small class="text-muted">Costo base: S/ ' + fmtCosto(costoBase) + '</small></div>' +
                                '<small>' + escReceta(p.prod_codigo) + '</small>' +
                                '</div></a>'
                            );
                            item.click(function(e) {
                                e.preventDefault();
                                agregarDetalle(p);
                            });
                            container.append(item);
                        });
                    });
            }

            function agregarDetalle(producto, existingData) {
                existingData = existingData || null;

                var unidades = producto.unidades || [];
                var baseCalc = parseFloat(producto.costo_base_calculado) || 0;
                var selectedUnit = existingData ? existingData.unidad_id : null;
                var qty = existingData ? existingData.cantidad : 1;
                var unitsSelect = '';
                var defaultPrice = 0;

                if (unidades.length) {
                    unidades.forEach(function(u) {
                        var factor = parseFloat(u.factor_conversion) || 1;
                        var precio = parseFloat(u.costo) || 0;
                        if (baseCalc > 0) {
                            precio = baseCalc * factor;
                        }
                        var uId = u.prod_unidad_id || u.id;
                        var uNombre = (u.medida && u.medida.medida_nombre) || u.medida_nombre || 'UND';
                        var selected = (String(uId) === String(selectedUnit)) ? 'selected' : '';

                        unitsSelect += '<option value="' + uId + '" data-costo="' + precio +
                            '" data-factor="' + factor + '" ' + selected + '>' + escReceta(uNombre) + '</option>';

                        if (String(uId) === String(selectedUnit)) {
                            defaultPrice = precio;
                        }
                    });

                    if (!selectedUnit) {
                        var $firstOpt = $(unitsSelect).first();
                        defaultPrice = parseFloat($firstOpt.data('costo')) || 0;
                    }
                } else {
                    unitsSelect = '<option value="">Sin Unidad</option>';
                }

                var badge = producto.prod_es_preparacion == 1 ?
                    '<span class="badge badge-info ml-1">Preparación</span>' : '';
                var id = Date.now() + '_' + (rowCounter++);

                var row = '<tr id="row-' + id + '">' +
                    '<td><strong>' + escReceta(producto.prod_nombre) + '</strong>' + badge +
                    '<input type="hidden" name="detalles[' + id + '][insumo_id]" value="' + producto.prod_id + '"></td>' +
                    '<td><select class="form-control form-control-sm unit-select" name="detalles[' + id +
                    '][unidad_id]" required>' + unitsSelect + '</select></td>' +
                    '<td><input type="number" class="form-control form-control-sm cantidad-input" name="detalles[' +
                    id + '][cantidad]" step="0.0001" min="0.0001" value="' + qty + '" required></td>' +
                    '<td class="text-right costo-unit">S/ ' + fmtCosto(defaultPrice) + '</td>' +
                    '<td class="text-right costo-linea">S/ 0.0000</td>' +
                    '<td class="text-center"><button type="button" class="btn btn-danger btn-xs btn-quitar">' +
                    '<i class="fas fa-trash"></i></button></td>' +
                    '</tr>';

                $('.fila-vacia').remove();
                $('#tabla-detalles tbody').append(row);
                recalcularCostos();
            }

            // Cargar ingredientes existentes
            var existingDetalles = @json($receta->detalles);
            existingDetalles.forEach(function(d) {
                if (d.insumo) {
                    agregarDetalle(d.insumo, d);
                }
            });
            recalcularCostos();

            $(document).on('input', '.cantidad-input', recalcularCostos);
            $(document).on('change', '.unit-select', recalcularCostos);
            $(document).on('change input', 'input[name="cantidad_base"]', recalcularCostos);
            $('#unidad_final').on('change', recalcularCostos);
            $(document).on('click', '.btn-quitar', function() {
                $(this).closest('tr').remove();
                recalcularCostos();
            });

            $('#form-receta').submit(function(e) {
                e.preventDefault();

                if ($('#tabla-detalles tbody tr').not('.fila-vacia').length === 0) {
                    toastr.warning('Agregue al menos un ingrediente');
                    return;
                }

                $.post("{{ route('admin.recetas.update', $receta->id) }}", $(this).serialize())
                    .done(function(res) {
                        toastr.success(res.message);
                        setTimeout(function() {
                            window.location.href = "{{ route('admin.recetas.index') }}";
                        }, 800);
                    })
                    .fail(function(err) {
                        var msg = 'Error al guardar la receta';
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
