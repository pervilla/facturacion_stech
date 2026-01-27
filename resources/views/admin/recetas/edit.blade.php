@extends('adminlte::page')
@section('title', 'Editar Receta')

@section('content_header')
    <h1>Editar Receta: {{ $receta->nombre }}</h1>
@stop

@section('plugins.Select2', true)
@section('plugins.Toastr', true)

@section('content')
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
                            <label>Producto Final (Lo que se va a producir)</label>
                            <select name="producto_id" class="form-control select2" required>
                                <option value="">-- Seleccionar Producto --</option>
                                @foreach ($productos as $prod)
                                    <option value="{{ $prod->prod_id }}"
                                        {{ $receta->producto_id == $prod->prod_id ? 'selected' : '' }}>
                                        {{ $prod->prod_nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nombre de la Receta</label>
                            <input type="text" name="nombre" class="form-control" value="{{ $receta->nombre }}"
                                required>
                        </div>
                        <div class="form-group">
                            <label>Cantidad Base (Rendimiento)</label>
                            <div class="input-group">
                                <input type="number" name="cantidad_base" class="form-control"
                                    value="{{ $receta->cantidad_base }}" min="0.01" step="0.01" required>
                                <select name="unidad_id" id="unidad_final" class="form-control" required
                                    style="max-width: 150px;">
                                    @foreach ($receta->producto->unidades as $u)
                                        <option value="{{ $u->prod_unidad_id }}"
                                            {{ $receta->unidad_id == $u->prod_unidad_id ? 'selected' : '' }}>
                                            {{ $u->medida->medida_nombre ?? $u->medida_nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <small class="text-muted">Cantidad de unidades que produce esta receta.</small>
                        </div>
                        <div class="form-group">
                            <label>Descripción / Instrucciones</label>
                            <textarea name="descripcion" class="form-control" rows="3">{{ $receta->descripcion }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-search"></i> Buscar Insumos</h3>
                    </div>
                    <div class="card-body">
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" id="busqueda_insumo" placeholder="Buscar insumo...">
                            <div class="input-group-append">
                                <button class="btn btn-info" type="button" id="btn-buscar">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div id="lista-insumos" class="list-group" style="max-height: 300px; overflow-y: auto;"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title">Ingredientes / Insumos Requeridos</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped" id="tabla-detalles">
                            <thead>
                                <tr>
                                    <th>Insumo</th>
                                    <th>Unidad</th>
                                    <th width="150">Cantidad</th>
                                    <th>Costo Ref.</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- JS items -->
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-right">
                        <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-save"></i> Actualizar
                            Receta</button>
                    </div>
                </div>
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

            // Cargar unidades del producto final al cambiar
            $('select[name="producto_id"]').on('change', function() {
                let prodId = $(this).val();
                let unitSelect = $('#unidad_final');
                unitSelect.html('<option value="">Cargando...</option>');

                if (!prodId) {
                    unitSelect.html('<option value="">-- Unidad --</option>');
                    return;
                }

                $.post("{{ route('productos.get') }}", {
                        _token: "{{ csrf_token() }}",
                        prod_id: prodId
                    })
                    .done(function(res) {
                        let p = res.product;
                        unitSelect.empty();
                        if (p && p.unidades) {
                            p.unidades.forEach(u => {
                                unitSelect.append(
                                    `<option value="${u.prod_unidad_id || u.id}">${u.medida?.medida_nombre || u.medida_nombre}</option>`
                                );
                            });
                        } else {
                            unitSelect.html('<option value="">Sin Unidades</option>');
                        }
                    });
            });

            let detalles = [];

            // Inicializar datos existentes
            const existingDetalles = @json($receta->detalles);

            existingDetalles.forEach(d => {
                // El controller ya carga d.insumo y d.insumo.unidades
                if (d.insumo) {
                    agregarDetalle(d.insumo, d);
                }
            });

            let searchTimeout;
            $('#busqueda_insumo').on('keyup', function(e) {
                if (e.key === 'Enter') {
                    buscarInsumo($(this).val().trim());
                    return;
                }
                clearTimeout(searchTimeout);
                let query = $(this).val().trim();
                if (query.length >= 2) {
                    searchTimeout = setTimeout(() => {
                        buscarInsumo(query);
                    }, 400);
                }
            });

            $('#btn-buscar').click(() => buscarInsumo($('#busqueda_insumo').val().trim()));

            function buscarInsumo(query) {
                $('#lista-insumos').html(
                    '<div class="p-2 text-center"><i class="fas fa-spinner fa-spin"></i></div>');
                $.get("{{ route('productos.buscador') }}", {
                        busqueda: query,
                        prod_es_insumo: 1
                    })
                    .done(function(res) {
                        let productos = res.data || res;
                        const container = $('#lista-insumos');
                        container.empty();

                        if (!productos.length) {
                            container.html('<div class="p-2 text-muted">No encontrado</div>');
                            return;
                        }

                        productos.forEach(p => {
                            let item = $(`
                    <a href="#" class="list-group-item list-group-item-action">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1 text-primary text-bold">${p.prod_nombre}</h6>
                            <small>${p.prod_codigo}</small>
                        </div>
                    </a>
                    `);
                            item.click((e) => {
                                e.preventDefault();
                                agregarDetalle(p);
                            });
                            container.append(item);
                        });
                    });
            }

            function agregarDetalle(producto, existingData = null) {
                let unitsSelect = '';
                let defaultPrice = 0;
                let selectedUnit = existingData ? existingData.unidad_id : null;
                let qty = existingData ? existingData.cantidad : 1;

                // Check if units array exists (from eager loading or ajax search)
                let unidades = producto.unidades || [];

                if (unidades.length) {
                    unidades.forEach(u => {
                        let price = parseFloat(u.costo) || 0;
                        let uId = u.id || u.prod_unidad_id;
                        let uNombre = u.medida_nombre || (u.medida ? u.medida.medida_nombre : 'UND');

                        // Check selection
                        let selected = (uId == selectedUnit) ? 'selected' : '';

                        unitsSelect +=
                            `<option value="${uId}" data-costo="${price}" ${selected}>${uNombre}</option>`;

                        // Set default price logic
                        if (!defaultPrice) defaultPrice = price;
                        if (uId == selectedUnit) defaultPrice = price;
                    });
                } else {
                    unitsSelect = '<option value="">Sin Unidad</option>';
                }

                let id = Date.now() + Math.floor(Math.random() * 1000);

                let row = `
                <tr id="row-${id}">
                    <td>${producto.prod_nombre} <input type="hidden" name="detalles[${id}][insumo_id]" value="${producto.prod_id}"></td>
                    <td>
                        <select class="form-control form-control-sm unit-select" name="detalles[${id}][unidad_id]" onchange="updateCosto(${id}, this)">
                            ${unitsSelect}
                        </select>
                    </td>
                    <td>
                        <input type="number" class="form-control" name="detalles[${id}][cantidad]" step="0.0001" min="0.0001" value="${qty}">
                    </td>
                    <td class="costo-ref text-muted">S/ ${defaultPrice}</td>
                    <td><button type="button" class="btn btn-danger btn-xs" onclick="$('#row-${id}').remove()"><i class="fas fa-trash"></i></button></td>
                </tr>
            `;
                $('#tabla-detalles tbody').append(row);
            }

            window.updateCosto = function(id, select) {
                let costo = $(select).find(':selected').data('costo');
                $(`#row-${id} .costo-ref`).text('S/ ' + costo);
            }

            $('#form-receta').submit(function(e) {
                e.preventDefault();
                $.post("{{ route('admin.recetas.update', $receta->id) }}", $(this).serialize())
                    .done(function(res) {
                        toastr.success(res.message);
                        setTimeout(() => window.location.href = "{{ route('admin.recetas.index') }}",
                            1000);
                    })
                    .fail(function(err) {
                        toastr.error(err.responseJSON.message || 'Error al guardar');
                    });
            });
        });
    </script>
@stop
