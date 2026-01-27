@extends('adminlte::page')
@section('title', 'Nueva Compra')

@section('content_header')
    <h1>Nueva Compra / Ingreso</h1>
@stop

@section('plugins.Select2', true)
@section('plugins.Toastr', true)

@section('content')
    <div class="row">
        <!-- Left Column: Inputs and List -->
        <div class="col-md-8">
            <form id="form-compra">
                @csrf
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-file-invoice"></i> Datos del Comprobante</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Empresa (RUC Emisor)</label>
                                    <select name="empresa_id" id="empresa_id" class="form-control select2" required>
                                        <option value="">-- Seleccione Empresa --</option>
                                        @foreach ($empresas as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->empresa }} ({{ $emp->ruc }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Almacén Destino</label>
                                    <select name="almacen_id" id="almacen_id" class="form-control" required disabled>
                                        <option value="">-- Seleccione Almacén --</option>
                                        @foreach ($almacenes as $alm)
                                            <option value="{{ $alm->alm_id }}" data-empresa="{{ $alm->empresa_id }}">
                                                {{ $alm->alm_nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Proveedor</label>
                                    <select name="proveedor_id" class="form-control select2">
                                        <option value="">-- Sin Proveedor (Varios/Informal) --</option>
                                        @foreach ($proveedores as $prov)
                                            <option value="{{ $prov->id }}">{{ $prov->razon_social }}
                                                ({{ $prov->ruc }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Fecha</label>
                                    <input type="date" name="fecha" class="form-control" value="{{ date('Y-m-d') }}"
                                        required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Tipo Doc</label>
                                    <select name="tipo_doc" class="form-control">
                                        <option value="NOTA">NOTA/RECIBO</option>
                                        <option value="FACTURA">FACTURA</option>
                                        <option value="BOLETA">BOLETA</option>
                                        <option value="GUIA">GUIA REMISION</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Serie</label>
                                <input type="text" name="serie_doc" class="form-control" placeholder="F001">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Número</label>
                                <input type="text" name="numero_doc" class="form-control" placeholder="000123">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <input type="text" name="observaciones" class="form-control" placeholder="Observaciones...">
                    </div>

                    <!-- Metodo de Pago -->
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Método de Pago</label>
                                <select name="metodo_pago" id="metodo_pago" class="form-control">
                                    <option value="CREDITO">Crédito / Por Pagar</option>
                                    <option value="CONTADO">Contado / Efectivo</option>
                                    <option value="CAJA_CHICA">Caja Chica</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6" id="div-caja-chica" style="display: none;">
                            <div class="form-group">
                                <label>Seleccionar Caja Chica</label>
                                <select name="caja_chica_id" class="form-control">
                                    @foreach ($cajasChicas as $caja)
                                        <option value="{{ $caja->id }}">{{ $caja->nombre }} (Saldo: S/
                                            {{ $caja->saldo }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
        </div>

        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">Detalle de Insumos</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="tabla-mitems">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th width="120">Unidad</th>
                                <th width="100">Cant.</th>
                                <th width="100">Costo U.</th>
                                <th width="100">Subtotal</th>
                                <th width="50"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- JS fill -->
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-right"><strong>TOTAL</strong></td>
                                <td colspan="2"><span id="span-total" class="text-bold text-lg">0.00</span></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="card-footer text-right">
                <div class="custom-control custom-checkbox d-inline mr-3">
                    <input type="checkbox" class="custom-control-input" id="check-finalizar" name="finalizar"
                        value="1">
                    <label class="custom-control-label" for="check-finalizar">Finalizar inmediatamente</label>
                </div>
                <button type="submit" class="btn btn-primary btn-lg" id="btn-guardar"><i class="fas fa-save"></i>
                    Guardar Compra</button>
            </div>
        </div>
        </form>
    </div>

    <!-- Right Column: Product Search -->
    <div class="col-md-4">
        <div class="card card-info card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-search"></i> Buscar Insumos</h3>
            </div>
            <div class="card-body">
                <div class="input-group mb-3">
                    <input type="text" class="form-control" id="busqueda_rapida"
                        placeholder="Buscar por nombre o código...">
                    <div class="input-group-append">
                        <button class="btn btn-info" type="button" id="btn-buscar-rapido">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
                <div id="resultados-busqueda" class="list-group" style="max-height: 400px; overflow-y: auto;">
                    <div class="text-center text-muted p-3">Ingrese un término para buscar insumos...</div>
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

            // State
            let detalles = [];

            // UI Logic for Company/Warehouse filtering
            $('#empresa_id').change(function() {
                const empresaId = $(this).val();
                const $almacenSelect = $('#almacen_id');

                if (empresaId) {
                    $almacenSelect.prop('disabled', false);
                    // Hide all options first
                    $almacenSelect.find('option').hide();
                    $almacenSelect.find('option[value=""]').show(); // Keep placeholder

                    // Show only options for this company
                    const $validOptions = $almacenSelect.find(`option[data-empresa="${empresaId}"]`);
                    $validOptions.show();

                    // If current selection is invalid, reset it
                    if ($almacenSelect.find('option:selected').css('display') === 'none') {
                        $almacenSelect.val('');
                    }

                    // Auto-select if only one option available
                    if ($validOptions.length === 1) {
                        $almacenSelect.val($validOptions.first().val());
                    }
                } else {
                    $almacenSelect.val('').prop('disabled', true);
                }
            });

            // UI Logic for Payment Method
            $('#metodo_pago').change(function() {
                if ($(this).val() === 'CAJA_CHICA') {
                    $('#div-caja-chica').show();
                } else {
                    $('#div-caja-chica').hide();
                }
            });

            // Busqueda Rapida
            let searchTimeout;
            $('#busqueda_rapida').on('keyup', function(e) {
                if (e.key === 'Enter') {
                    buscarProductosRapido($(this).val().trim());
                    return;
                }
                clearTimeout(searchTimeout);
                const query = $(this).val().trim();
                // Start searching after 2 chars or if empty (to reset/clear?)
                // If empty, better to wait for explicit Enter or button click to avoid spamming "recent" list
                if (query.length >= 2) {
                    searchTimeout = setTimeout(() => {
                        buscarProductosRapido(query);
                    }, 400);
                }
            });

            $('#btn-buscar-rapido').click(() => {
                const query = $('#busqueda_rapida').val().trim();
                // Allow empty query to show "recent/all" insumos (limited by controller)
                buscarProductosRapido(query);
            });

            // Trigger search on load to show likely candidates?
            // Let's NOT auto-trigger to keep it clean, user specific requests "not load all".
            // formatting: "solo que busque los que son insumos" -> search ONLY insumos.

            function buscarProductosRapido(query) {
                $('#resultados-busqueda').html(
                    '<div class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Buscando...</div>');

                $.ajax({
                    url: "{{ route('productos.buscador') }}",
                    type: "GET",
                    data: {
                        busqueda: query,
                        length: 20, // Optional: Controller defaults to 10 if empty
                        prod_es_insumo: 1 // FILTRO SOLO INSUMOS
                    },
                    success: function(response) {
                        // DataTables response: { data: [...] }
                        if (response.data) {
                            mostrarResultadosBusqueda(response.data);
                        } else {
                            // Fallback if not datatables format
                            mostrarResultadosBusqueda(response);
                        }
                    },
                    error: function(err) {
                        console.error(err);
                        $('#resultados-busqueda').html(
                            '<div class="text-danger p-3">Error al buscar.</div>');
                    }
                });
            }

            function mostrarResultadosBusqueda(productos) {
                const container = $('#resultados-busqueda');
                container.empty();

                if (!productos || productos.length === 0) {
                    container.append(
                        '<div class="list-group-item text-muted text-center">No se encontraron insumos</div>');
                    return;
                }

                productos.forEach(producto => {
                    // Determine stock text
                    let stockText = producto.stock_formateado || (producto.stock_total || 0);

                    // Unidades: DataTables might have stringified it in 'unidad' column or kept 'unidades' array
                    // We need the array. Check if 'unidades' exists and is array
                    let unidadesCount = 0;
                    if (Array.isArray(producto.unidades)) {
                        unidadesCount = producto.unidades.length;
                    }

                    const item = $(`
                    <a href="#" class="list-group-item list-group-item-action producto-item">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1 font-weight-bold text-primary">${producto.prod_nombre}</h6>
                            <small class="badge badge-info">${producto.prod_codigo}</small>
                        </div>
                         <div class="d-flex w-100 justify-content-between">
                             <small class="text-muted">Unidades: ${unidadesCount}</small>
                             <small class="text-dark">Stock: ${producto.stock_total ?? 0}</small>
                         </div>
                    </a>
                `);

                    item.data('producto', producto);

                    item.click(function(e) {
                        e.preventDefault();
                        addProductoToTable($(this).data('producto'));
                        $('#busqueda_rapida').val('').focus();
                        // Keep list open or clear? "container.empty()" clears it.
                        // Usually better to keep it if adding multiple, but user said "don't load all".
                        // Let's keep it open.
                    });

                    container.append(item);
                });
            }

            function addProductoToTable(producto) {
                // Prepare units select options
                let unitsOptions = '';
                let defaultUnitId = null;
                let defaultPrice = 0;

                // Check if unidades exists
                if (producto.unidades && Array.isArray(producto.unidades) && producto.unidades.length > 0) {
                    producto.unidades.forEach((u, index) => {
                        // u structure: { id, medida_id, medida_nombre, precio, costo, factor ... }
                        let uId = u.id || u.prod_unidad_id; // Flexible check
                        let uNombre = u.medida_nombre || u.medida?.medida_nombre || 'UND';
                        let uPrecio = parseFloat(u.costo) > 0 ? parseFloat(u.costo) : parseFloat(u.precio);

                        if (index === 0) {
                            defaultUnitId = uId;
                            defaultPrice = uPrecio;
                        }
                        unitsOptions +=
                            `<option value="${uId}" data-precio="${uPrecio}">${uNombre}</option>`;
                    });
                } else {
                    unitsOptions = '<option value="">Sin Unidad</option>';
                }

                let newItem = {
                    id: Date.now(),
                    producto_id: producto.prod_id,
                    nombre: producto.prod_nombre,
                    unidad_id: defaultUnitId,
                    cantidad: 1,
                    precio_unitario: defaultPrice,
                    subtotal: defaultPrice * 1,
                    units_html: unitsOptions
                };

                detalles.push(newItem);
                renderRow(newItem);
                calculateTotal();
            }

            function renderRow(item) {
                let rowHtml = `
                <tr id="row-${item.id}">
                    <td>${item.nombre}</td>
                    <td>
                        <select class="form-control form-control-sm unit-select" onchange="updateRow(${item.id}, 'unit', this.value)">
                            ${item.units_html}
                        </select>
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm" value="${item.cantidad}" min="0.01" step="0.01" onchange="updateRow(${item.id}, 'qty', this.value)">
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm" value="${item.precio_unitario}" min="0" step="0.01" onchange="updateRow(${item.id}, 'price', this.value)">
                    </td>
                    <td class="subtotal-cell text-right">
                        ${item.subtotal.toFixed(2)}
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-xs" onclick="removeRow(${item.id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `;
                $('#tabla-mitems tbody').prepend(rowHtml);

                // Set selected unit
                if (item.unidad_id) {
                    $(`#row-${item.id} .unit-select`).val(item.unidad_id);
                }
            }

            window.updateRow = function(id, type, value) {
                let item = detalles.find(d => d.id === id);
                if (!item) return;

                if (type === 'qty') item.cantidad = parseFloat(value) || 0;
                if (type === 'price') item.precio_unitario = parseFloat(value) || 0;
                if (type === 'unit') {
                    item.unidad_id = value;
                    // Update price from option data
                    let selectedOption = $(`#row-${id} .unit-select option:selected`);
                    let newPrice = parseFloat(selectedOption.data('precio')) || 0;
                    if (newPrice > 0) {
                        item.precio_unitario = newPrice;
                        $(`#row-${id}`).find('input[type="number"]').eq(1).val(newPrice); // 2nd input is price
                    }
                }

                item.subtotal = item.cantidad * item.precio_unitario;

                // Update view
                $(`#row-${item.id} .subtotal-cell`).text(item.subtotal.toFixed(2));
                calculateTotal();
            }

            window.removeRow = function(id) {
                detalles = detalles.filter(d => d.id !== id);
                $(`#row-${id}`).remove();
                calculateTotal();
            }

            function calculateTotal() {
                let total = detalles.reduce((sum, d) => sum + d.subtotal, 0);
                $('#span-total').text('S/ ' + total.toFixed(2));
            }

            $('#form-compra').submit(function(e) {
                e.preventDefault();

                if (detalles.length === 0) {
                    toastr.error('Agregue al menos un insumo');
                    return;
                }

                let data = $(this).serializeArray();

                detalles.forEach((d, i) => {
                    data.push({
                        name: `detalles[${i}][producto_id]`,
                        value: d.producto_id
                    });
                    data.push({
                        name: `detalles[${i}][unidad_id]`,
                        value: d.unidad_id
                    });
                    data.push({
                        name: `detalles[${i}][cantidad]`,
                        value: d.cantidad
                    });
                    data.push({
                        name: `detalles[${i}][precio_unitario]`,
                        value: d.precio_unitario
                    });
                });

                $('#btn-guardar').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> Guardando...');

                $.post("{{ route('admin.compras.store') }}", data)
                    .done(function(res) {
                        if (res.success) {
                            toastr.success(res.message);
                            setTimeout(() => window.location.href =
                                "{{ route('admin.compras.index') }}", 1000);
                        } else {
                            toastr.error(res.message);
                            $('#btn-guardar').prop('disabled', false).html(
                                '<i class="fas fa-save"></i> Guardar Compra');
                        }
                    })
                    .fail(function(err) {
                        toastr.error('Error al guardar: ' + (err.responseJSON ? err.responseJSON
                            .message : 'Error desconocido'));
                        $('#btn-guardar').prop('disabled', false).html(
                            '<i class="fas fa-save"></i> Guardar Compra');
                    });
            });
        });
    </script>
@stop
