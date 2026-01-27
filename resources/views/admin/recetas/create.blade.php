@extends('adminlte::page')
@section('title', 'Nueva Receta')

@section('content_header')
    <h1>Nueva Receta</h1>
@stop

@section('plugins.Select2', true)
@section('plugins.Toastr', true)

@section('content')
    <form id="form-receta">
        @csrf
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
                                    <option value="{{ $prod->prod_id }}">{{ $prod->prod_nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nombre de la Receta</label>
                            <input type="text" name="nombre" class="form-control"
                                placeholder="Ej: Receta Estándar Pan Francés" required>
                        </div>
                        <div class="form-group">
                            <label>Cantidad Base (Rendimiento)</label>
                            <div class="input-group">
                                <input type="number" name="cantidad_base" class="form-control" value="1"
                                    min="0.01" step="0.01" required>
                                <select name="unidad_id" id="unidad_final" class="form-control" required
                                    style="max-width: 150px;">
                                    <option value="">-- Unidad --</option>
                                </select>
                            </div>
                            <small class="text-muted">Cantidad de unidades que produce esta receta con los insumos indicados
                                abajo.</small>
                        </div>
                        <div class="form-group">
                            <label>Descripción / Instrucciones</label>
                            <textarea name="descripcion" class="form-control" rows="3"></textarea>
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
                        <div id="lista-insumos" class="list-group" style="max-height: 300px; overflow-y: auto;">
                            <!-- Insumos found -->
                        </div>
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
                        <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-save"></i> Guardar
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

                // Usamos la ruta dedicada para obtener el producto con sus unidades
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
                        let productos = res.data || res; // Handle DataTables or raw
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

            let detalles = [];

            function agregarDetalle(producto) {
                // Check specific unit logic or default
                let unitsSelect = '';
                let defaultPrice = 0;
                if (producto.unidades && producto.unidades.length) {
                    producto.unidades.forEach(u => {
                        let price = parseFloat(u.costo) || 0;
                        unitsSelect +=
                            `<option value="${u.id || u.prod_unidad_id}" data-costo="${price}">${u.medida_nombre || u.medida?.medida_nombre}</option>`;
                        if (!defaultPrice) defaultPrice = price; // First one
                    });
                } else {
                    unitsSelect = '<option value="">Sin Unidad</option>';
                }

                let id = Date.now();
                detalles.push({
                    id: id,
                    insumo_id: producto.prod_id
                });

                let row = `
                <tr id="row-${id}">
                    <td>${producto.prod_nombre} <input type="hidden" name="detalles[${id}][insumo_id]" value="${producto.prod_id}"></td>
                    <td>
                        <select class="form-control form-control-sm unit-select" name="detalles[${id}][unidad_id]" onchange="updateCosto(${id}, this)">
                            ${unitsSelect}
                        </select>
                    </td>
                    <td>
                        <input type="number" class="form-control" name="detalles[${id}][cantidad]" step="0.0001" min="0.0001" value="1">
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
                // Re-map indices of detalles array to be sequential 0..N for Laravel validation
                // However, name="detalles[${id}]" uses timestamp ID which renders as associative array keys in PHP side if not careful?
                // Laravel handles details[123][insumo_id] fine, but validation might want details.0.insumo_id.
                // Better to serialize and let Laravel handle. 
                // "detalles" will be an array key-ed by timestamp. request->detalles will be an array.

                $.post("{{ route('admin.recetas.store') }}", $(this).serialize())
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
