@extends('adminlte::page')
@section('title', 'Empresa')
@section('content_header') @stop
@section('content')
    <div class="content">
        <div class="content-fluid">
            <div style="height: 5px;"></div>
            <div class="row">
                <div class="col-md-6">
                    <div class="card card-primary card-outline">
                        <div class="card-body p-1">
                            <input id="comprobante_id" name="comprobante_id" type="hidden" value="{{ $comprobante_id }}">
                            <div class="form-group mb-0">
                                <div class="row">
                                    <div class="col-10">
                                        <div class="row">
                                            <div class="col-6">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="fa fa-id-card"></i></span>
                                                    </div>
                                                    <select class="form-control" name="tipo_documento" id="tipo_documento"
                                                        required="">
                                                        <option data-tclie="">Seleccionar</option>
                                                        @foreach ($tipo_documentos as $value_tipo_documentos)
                                                            <option
                                                                value="{{ $value_tipo_documentos['tipo_documento_id'] }}"
                                                                data-serie="{{ $value_tipo_documentos['serie'] }}"
                                                                data-tclie="{{ $value_tipo_documentos['tipo_documento_id'] == 1
                                                                    ? 2
                                                                    : ($value_tipo_documentos['tipo_documento_id'] == 3
                                                                        ? 1
                                                                        : '') }}">
                                                                {{ $value_tipo_documentos['tipo_documento'] }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="form-group">
                                                    <div class="input-group date" id="fecha_emision"
                                                        data-target-input="nearest">
                                                        <input type="text" class="form-control datetimepicker-input"
                                                            data-target="#fecha_emision">
                                                        <div class="input-group-append" data-target="#fecha_emision"
                                                            data-toggle="datetimepicker">
                                                            <div class="input-group-text"><i class="fa fa-calendar"></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-7">
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="fa fa-receipt"></i></span>
                                                    </div>
                                                    <input type="text" class="form-control" id="nro_comprobante" name="nro_comprobante"
                                                        placeholder="Nro. Factura/Boleta" />
                                                </div>
                                            </div>
                                            <div class="col-5">
                                                <x-adminlte-select id="seldestino" name="seldestino">
                                                    <option>-- DESTINO --</option>
                                                    @foreach ($almacenes as $almacen)
                                                        <option value="{{ $almacen->alm_id }}">{{ $almacen->alm_nombre }}</option>
                                                    @endforeach
                                                </x-adminlte-select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-2">
                                        <button type="button" class="btn btn-app bg-primary" id="cpguarda"><i
                                                class="fas fa-save"></i> Guardar</button>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <x-adminlte-select2 name="proveedor" data-placeholder="Seleccionar Proveedor"
                                    fgroup-class="col-12">
                                    <x-slot name="prependSlot">
                                        <div class="input-group-text">
                                            <i class="fa fa-truck"></i>
                                        </div>
                                    </x-slot>
                                </x-adminlte-select2>
                            </div>
                        </div>
                    </div>
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Items</h3>
                            <div class="card-tools">
                                <div class="input-group input-group-sm" style="width: 150px;">
                                    <div class="input-group-prepend">
                                        <button class="btn btn-default">
                                            <b>S/.</b>
                                        </button>
                                    </div>
                                    <input type="text" id="table_total" name="table_total"
                                        class="form-control float-right" placeholder="Total">
                                    <div class="input-group-append">
                                        <button class="btn btn-default" id="btn-agregar-producto">
                                            <i class="fa fa-cart-plus"></i> Agregar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive mailbox-messages">
                                <table id="tabla_items" class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Producto/Servicio</th>
                                            <th>Cantidad</th>
                                            <th>Unidad</th>
                                            <th>P.UND</th>
                                            <th>IGV</th>
                                            <th>P.TOT</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="row">
                        <div class="col-12">
                            <div class="card card-primary card-outline">
                                <div class="card-header">
                                    <h3 class="card-title">Buscar Productos</h3>
                                </div>
                                <div class="card-body">
                                    <div class="input-group mb-3">
                                        <input type="text" class="form-control" id="busqueda_rapida" 
                                               placeholder="Buscar producto por nombre o código...">
                                        <div class="input-group-append">
                                            <button class="btn btn-primary" type="button" id="btn-buscar-rapido">
                                                <i class="fas fa-search"></i>
                                            </button>
                                            <button class="btn btn-info" type="button" id="btn-buscar-avanzado">
                                                <i class="fas fa-list"></i> Avanzado
                                            </button>
                                        </div>
                                    </div>
                                    <div id="resultados-busqueda" class="list-group" style="max-height: 300px; overflow-y: auto;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('admin.modals.producto')
@stop

@section('plugins.Bootstrapdatepicker', true)
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugin', true)
@section('plugins.Select2', true)
@section('plugins.Stepper', true)
@section('plugins.SweetSwal.fire2', true)
@section('plugins.Sweetalert2', true)

@section('js')
    <script type="text/javascript">
        $(function() {
            // Constantes y configuración inicial
            const CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
            const ITEMS_STORE_URL = "{{ url('admin/items/store') }}";
            const ITEMS_DESTROY_URL = "{{ url('admin/items/destroy') }}";
            const COMPROBANTES_STORE_URL = "{{ url('admin/comprobantes/store_io') }}";
            
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
            });

            // Funciones utilitarias
            const showAlert = (title, text, icon, timer = 1500) => {
                Swal.fire({
                    title,
                    text,
                    icon,
                    showConfirmButton: false,
                    timer
                });
            };

            const showProductAddedFeedback = (productName) => {
                const feedback = $(`<div class="alert alert-success alert-dismissible fade show" style="position: fixed; top: 20px; right: 20px; z-index: 9999;">
                    <strong>✔ Añadido:</strong> ${productName}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>`);
                $('body').append(feedback);
                setTimeout(() => feedback.alert('close'), 2000);
            };

            // Funciones de cálculo
            const calculateItemValues = (quantity, unitPrice, factorConversion) => {
                quantity = parseFloat(quantity) || 0;
                unitPrice = parseFloat(unitPrice) || 0;
                factorConversion = 1;

                const total = quantity * unitPrice * factorConversion;
                const igv = total - (total / (1 + {{ session('igv') }}));
                const subtotal = total - igv;
                const precio_base = unitPrice / (1 + {{ session('igv') }});

                return {
                    cantidad: quantity,
                    costo:unitPrice,
                    importe: unitPrice,
                    total: total,
                    igv: igv,
                    subtotal: subtotal,
                    precio_base: precio_base,
                    descuento: 0,
                    factor_conversion: factorConversion
                };
            };

            // Funciones de manejo de productos
            const updateItem = (data, updatedData) => {
                const payload = {
                    producto_id: data.producto_id,
                    descripcion: data.descripcion,
                    comprobante_id: {{ $comprobante_id }},
                    categoria_id: data.categoria_id,
                    unidad_id: updatedData.unidad_id || data.unidad_id,
                    tipo_igv_id: {{ session('tipo_igv_id') }},
                    ...updatedData
                };

                $.post(ITEMS_STORE_URL, payload)
                    .done(() => dtableReque.ajax.reload())
                    .fail(handleAjaxError);
            };

            const addProductToList = (productId, productName, unitPrice, unitId, factorConversion = 1) => {
                const existingItem = dtableReque.rows().data().filter(row => 
                    row.producto_id == productId && row.unidad_id == unitId
                )[0];

                const quantity = existingItem ? existingItem.cantidad + 1 : 1;
                const itemData = calculateItemValues(quantity, unitPrice, factorConversion);

                const payload = {
                    producto_id: productId,
                    descripcion: productName,
                    comprobante_id: {{ $comprobante_id }},
                    categoria_id: {{ $producto->prod_categoria_id ?? 0 }},
                    unidad_id: unitId,
                    tipo_igv_id: {{ session('tipo_igv_id') }},
                    ...itemData
                };

                $.ajax({
                    url: ITEMS_STORE_URL,
                    type: 'POST',
                    data: payload,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            dtableReque.ajax.reload();
                            showProductAddedFeedback(productName);
                        } else {
                            showAlert('Error', 'No se pudo añadir el producto', 'error');
                        }
                    },
                    error: handleAjaxError
                });
            };

            // Configuración de DataTables
            const dtableReque = $('#tabla_items').DataTable({
                rowId: "producto_id",
                ajax: {
                    url: "{{ url('admin/vender/listprod') }}",
                    type: "POST",
                    data: {
                        comprobante_id: () => $("#comprobante_id").val()
                    }
                },
                columns: [
                    { data: 'producto_id' },
                    { data: 'descripcion' },
                    { 
                        data: 'cantidad',
                        render: (data, type, row) => `
                            <input type='text' id='CAN_${row.producto_id}' 
                                   data-id='${row.producto_id}' 
                                   class='form-control form-control-sm rowCant' 
                                   style='width:60px;' 
                                   value='${row.cantidad}'>
                        `
                    },
                    { data: 'medida_select' },
                    { 
                        data: 'importe',
                        render: (data, type, row) => `
                            <input type='text' id='IMP_${row.producto_id}' 
                                   data-id='${row.producto_id}' 
                                   class='form-control form-control-sm rowImporte' 
                                   style='width:60px;' 
                                   value='${row.importe}'>
                        `
                    },
                    { data: 'igv' },
                    { 
                        data: 'total',
                        render: (data, type, row) => `
                            <input type='text' id='TOT_${row.producto_id}' 
                                   data-id='${row.producto_id}' 
                                   class='form-control form-control-sm rowTotal' 
                                   style='width:60px;' 
                                   value='${row.total}'>
                        `
                    },
                    { 
                        data: null,
                        render: () => `
                            <a class="item_mas" href="#"><i class="fa fa-plus-circle text-success"></i></a>
                            <a class="item_menos" href="#"><i class="fa fa-minus-circle"></i></a>
                            <a class="item_elim" href="#"><i class="fa fa-trash text-danger"></i></a>
                        `,
                        orderable: false
                    }
                ],
                columnDefs: [{ targets: [3], className: 'text-left' }],
                searching: false,
                paging: false,
                responsive: true,
                autoWidth: false,
                ordering: false,
                language: {
                    processing: "Actualizando. Espere por favor..."
                },
                footerCallback: function(row, data, start, end, display) {
                    const total = this.api().column(6).data().reduce((a, b) => parseFloat(a) + parseFloat(b), 0);
                    $("#table_total").val(total || 0);
                }
            });

            // Event Handlers
            $(document).on('keydown', function(event) {
                if (event.key === "Escape") {
                    $('#busqueda_rapida').focus();
                    event.preventDefault();
                }
            });

            $('#tabla_items tbody').on('click', '.item_mas, .item_menos, .item_elim', function(e) {
                e.preventDefault();
                const data = dtableReque.row($(this).closest('tr')).data();
                
                if ($(this).hasClass('item_elim')) {
                    $.post(ITEMS_DESTROY_URL, {
                        comprobante_id: {{ $comprobante_id }},
                        producto_id: data.producto_id
                    }, () => dtableReque.ajax.reload());
                    return;
                }
                
                const increment = $(this).hasClass('item_mas') ? 1 : -1;
                const updatedData = calculateItemValues(
                    Math.max(data.cantidad + increment, 1), 
                    data.importe, 
                    data.factor_conversion || 1
                );
                
                updateItem(data, updatedData);
            });

            $('#tabla_items tbody').on('change', '.rowTotal, .rowImporte, .rowCant, .medida-select', function() {
                const row = dtableReque.row($(this).closest('tr'));
                const data = row.data();
                const factor_conversion = data.factor_conversion || 1;
                
                if ($(this).hasClass('medida-select')) {
                    const selectedOption = $(this).find('option:selected');
                    const updatedData = calculateItemValues(
                        data.cantidad,
                        parseFloat(selectedOption.data('costo') || selectedOption.data('precio')),
                        1
                    );
                    updatedData.unidad_id = $(this).val();
                    updateItem(data, updatedData);
                    return;
                }
                
                const inputValue = parseFloat($(this).val());
                if (isNaN(inputValue) || inputValue <= 0) {
                    showAlert('Error', 'El valor debe ser un número positivo.', 'error');
                    $(this).val(data[$(this).hasClass('rowCant') ? 'cantidad' : 
                              $(this).hasClass('rowImporte') ? 'importe' : 'total']);
                    return;
                }
                
                let updatedData;
                if ($(this).hasClass('rowTotal')) {
                    updatedData = calculateItemValues(data.cantidad, inputValue / data.cantidad, factor_conversion);
                } else if ($(this).hasClass('rowImporte')) {
                    updatedData = calculateItemValues(data.cantidad, inputValue, factor_conversion);
                } else {
                    updatedData = calculateItemValues(inputValue, data.importe, factor_conversion);
                }
                
                updateItem(data, updatedData);
            });

            // Configuración de componentes
            $('#fecha_emision').datepicker({
                format: 'dd/mm/yyyy',
                formatSubmit: 'yyyy-mm-dd hh:mm:ss',
                startDate: '-3d',
                autoclose: true
            }).datepicker("setDate", new Date());

            // Configuración de Select2 para proveedores
            $('#proveedor').select2({
                theme: "bootstrap4",
                width: '100%',
                placeholder: 'Seleccionar Proveedor',
                allowClear: true,
                ajax: {
                    url: "{{ route('admin.entidades.select2') }}",
                    type: 'POST',
                    data: function(params) {
                        return {
                            q: params.term,
                            entity_type: 'proveedor'
                        };
                    },
                    dataType: "json",
                    delay: 250,
                    processResults: function(response) {
                        if (response && response.results) {
                            return {
                                results: response.results.map(item => ({
                                    id: item.id,
                                    text: item.text,
                                    ruc: item.ruc || ''
                                }))
                            };
                        }
                        return { results: [] };
                    }
                }
            });

            // Búsqueda rápida de productos
            let searchTimeout;
            $('#busqueda_rapida').on('input', function() {
                clearTimeout(searchTimeout);
                const query = $(this).val().trim();
                
                if (query.length < 2) {
                    $('#resultados-busqueda').empty();
                    return;
                }
                
                searchTimeout = setTimeout(() => {
                    buscarProductosRapido(query);
                }, 300);
            });
            
            $('#btn-buscar-rapido').click(() => {
                const query = $('#busqueda_rapida').val().trim();
                if (query.length >= 2) {
                    buscarProductosRapido(query);
                }
            });
            
            const buscarProductosRapido = (query) => {
                $.ajax({
                    url: "{{ route('productos.buscador') }}",
                    type: "GET",
                    data: { busqueda: query, length: 10 },
                    success: function(response) {
                        mostrarResultadosBusqueda(response.data);
                    }
                });
            };
            
            const mostrarResultadosBusqueda = (productos) => {
                const container = $('#resultados-busqueda');
                container.empty();
                
                if (!productos || productos.length === 0) {
                    container.append('<div class="list-group-item text-muted">No se encontraron productos</div>');
                    return;
                }
                
                productos.forEach(producto => {
                    const unidadMenor = producto.unidades.reduce((min, unidad) => 
                        unidad.factor_conversion < min.factor_conversion ? unidad : min, 
                        producto.unidades[0]
                    );
                    
                    const item = $(`
                        <a href="#" class="list-group-item list-group-item-action producto-item" 
                           data-id="${producto.prod_id}" 
                           data-nombre="${producto.prod_nombre}"
                           data-precio="${unidadMenor.costo || unidadMenor.precio}"
                           data-unidad="${unidadMenor.medida_id}">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">${producto.prod_nombre}</h6>
                                <small>Stock: ${producto.stock || 0}</small>
                            </div>
                            <p class="mb-1">Código: ${producto.prod_id}</p>
                            <small>Costo: S/. ${unidadMenor.costo || unidadMenor.precio}</small>
                        </a>
                    `);
                    
                    item.click(function(e) {
                        e.preventDefault();
                        addProductToList(
                            $(this).data('id'),
                            $(this).data('nombre'),
                            $(this).data('precio'),
                            $(this).data('unidad')
                        );
                        $('#busqueda_rapida').val('').focus();
                        container.empty();
                    });
                    
                    container.append(item);
                });
            };
            
            $('#btn-buscar-avanzado').click(() => {
                $('#modal-producto').modal('show');
            });

            // Funciones para manejo de comprobantes
            const saveComprobante = () => {
                if (parseFloat($("#table_total").val()) == 0) {
                    showAlert('Error', 'El Total tiene que ser mayor a cero!', 'error');
                    return;
                }
                if (!$("select#proveedor option:checked").val()) {
                    showAlert('Error', 'Seleccionar un proveedor!', 'error');
                    return;
                }
                if ($("#tipo_documento option:selected").val() == 'Seleccionar') {
                    showAlert('Error', 'Seleccionar un tipo de documento!', 'error');
                    return;
                }
                if (!$("#nro_comprobante").val().trim()) {
                    showAlert('Error', 'Ingresar el número de comprobante!', 'error');
                    return;
                }

                const comp_id = $("#comprobante_id").val();
                const nroComprobante = $("#nro_comprobante").val().trim();
                const payload = {
                    comprobante_id: comp_id,
                    id_cliente: $("select#proveedor option:checked").val(),
                    value_cliente: $("select#proveedor option:checked").text(),
                    tipo_documento_id: $("#tipo_documento option:selected").val(),
                    fecha_emision: $("#fecha_emision").data('datepicker').getFormattedDate('yyyy-mm-dd'),
                    observaciones: `Comprobante: ${nroComprobante}`,
                    elemento_adicional_id: $("#seldestino option:selected").val(),
                    accion: 'pdf'
                };

                $.ajax({
                    url: COMPROBANTES_STORE_URL,
                    type: "POST",
                    data: payload,
                    dataType: "json",
                    timeout: 30000,
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Procesando...',
                            text: 'Por favor espere mientras se procesa la guía',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => Swal.showLoading()
                        });
                    },
                    success: function(rpta) {
                        if (rpta.result.success) {
                            // Actualizar stock después de guardar el comprobante
                            $.ajax({
                                url: "{{ route('admin.movimientos.store') }}",
                                type: "POST",
                                data: { 
                                    comprobante_id: comp_id,
                                    tipo_documento_id: $("#tipo_documento option:selected").val(),
                                    proveedor_id: $("select#proveedor option:checked").val(),
                                    nro_comprobante: $("#nro_comprobante").val().trim(),
                                    alm_id: $("#seldestino option:selected").val()
                                },
                                success: function(stockResponse) {
                                    Swal.close();
                                    if (stockResponse.success) {
                                        handleSuccessResponse(rpta, comp_id);
                                    } else {
                                        showAlert('Advertencia', 'Comprobante guardado pero no se actualizó el stock: ' + stockResponse.message, 'warning');
                                    }
                                },
                                error: function() {
                                    Swal.close();
                                    showAlert('Advertencia', 'Comprobante guardado pero no se pudo actualizar el stock', 'warning');
                                }
                            });
                        } else {
                            Swal.close();
                            handleErrorResponse(rpta, comp_id);
                        }
                    },
                    error: function(xhr, status, error) {
                        Swal.close();
                        handleAjaxError(xhr, status, error, comp_id);
                    }
                });
            };

            const handleSuccessResponse = (rpta, comp_id) => {
                const nroComprobante = $("#nro_comprobante").val().trim();
                const tipoDoc = $("#tipo_documento option:selected").text();
                
                Swal.fire({
                    title: '¡Éxito!',
                    html: `
                        <div class="text-left">
                            <p><strong>Guía de Ingreso:</strong> GI-${comp_id}</p>
                            <p><strong>${tipoDoc}:</strong> ${nroComprobante}</p>
                            <p><strong>Estado:</strong> Procesado correctamente</p>
                        </div>
                    `,
                    icon: 'success',
                    showCancelButton: true,
                    confirmButtonText: 'Descargar PDF',
                    cancelButtonText: 'Nuevo Ingreso',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        downloadPdf(comp_id);
                    }
                    location.reload(true);
                });
            };

            const handleErrorResponse = (rpta, comp_id) => {
                Swal.fire({
                    title: "Algo salió mal",
                    text: rpta.result.message,
                    icon: "warning",
                    showConfirmButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'Reenviar XML',
                    cancelButtonText: 'Cerrar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        resendXml(comp_id);
                    }
                });
            };

            const handleAjaxError = (xhr, status, error, comp_id) => {
                let errorMessage = "Error en la conexión";

                if (xhr.responseJSON) {
                    errorMessage = xhr.responseJSON.message || "Error del servidor";
                }

                if (status === "timeout") {
                    errorMessage = "La operación ha excedido el tiempo de espera";
                }

                Swal.fire({
                    title: "Error",
                    text: `${errorMessage}. ¿Desea verificar el estado del comprobante?`,
                    icon: "error",
                    showConfirmButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'Verificar Estado',
                    cancelButtonText: 'Cerrar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        checkInvoiceStatus(comp_id);
                    }
                });
            };

            const resendXml = (comp_id) => {
                $.ajax({
                    url: "{{ url('admin/comprobantes/resendXml') }}",
                    type: "POST",
                    data: { comprobante_id: comp_id },
                    success: function(response) {
                        showAlert(
                            response.success ? "Éxito" : "Error",
                            response.message,
                            response.success ? "success" : "error"
                        );
                    },
                    error: () => showAlert("Error", "No se pudo reenviar el XML", "error")
                });
            };

            const checkInvoiceStatus = (comp_id) => {
                $.ajax({
                    url: "{{ url('admin/comprobantes/checkStatus') }}",
                    type: "POST",
                    data: { comprobante_id: comp_id },
                    success: function(response) {
                        showAlert(
                            response.success ? "Estado del Comprobante" : "Error",
                            response.message,
                            response.success ? "info" : "error"
                        );
                    },
                    error: () => showAlert("Error", "No se pudo verificar el estado", "error")
                });
            };

            const downloadPdf = (comp_id) => {
                const anchor = document.createElement("a");
                anchor.href = `{{ url('admin/ticket/printpdf') }}/${comp_id}`;
                anchor.download = comp_id;
                document.body.appendChild(anchor);
                anchor.click();
                document.body.removeChild(anchor);
            };

            // Event listeners para guardar comprobante
            $("#cpguarda").click(saveComprobante);

            // Buscador de Productos
            var prod_table = $('#buscador_productos').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('productos.buscador') }}",
                    type: "GET",
                    data: function(d) {
                        d.busqueda = $('#busqueda').val();
                    }
                },
                columns: [
                    { data: 'prod_id', name: 'prod_id' },
                    { data: 'prod_nombre', name: 'prod_nombre' },
                    { data: 'unidad', name: 'unidad', orderable: false, searchable: false },
                    { data: 'stock', name: 'stock', orderable: false, searchable: false },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ],
                language: {
                    info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                    infoEmpty: "No hay registros disponibles",
                    search: "Buscar:",
                    lengthMenu: "Mostrar _MENU_ registros",
                    paginate: {
                        first: "Primero",
                        last: "Último",
                        next: "Siguiente",
                        previous: "Anterior"
                    }
                },
                paging: true,
                searching: false,
                responsive: true,
                lengthChange: false,
                autoWidth: false,
                keys: true
            });

            // Inicializar KeyTable
            var table = $('#buscador_productos').DataTable();
            var keys = new $.fn.dataTable.KeyTable(table, {
                focus: ':eq(0)',
                keys: {
                    up: 38,
                    down: 40,
                    left: 37,
                    right: 39
                }
            });

            $('#buscar').on('click', function() {
                prod_table.ajax.reload();
            });

            $('#busqueda').keydown(function(event) {
                var keyCode = (event.keyCode ? event.keyCode : event.which);
                if (keyCode == 13) {
                    $('#buscar').trigger('click');
                } else if (keyCode == 40) {
                    keys.focus(table.cell(':eq(0)', ':eq(0)').node());
                    $('#busqueda').blur();
                }
            });

            $('#buscador_productos').on('click', '.btn-select', function() {
                var rowData = prod_table.row($(this).closest('tr')).data();
                var unidadConMenorFactor = rowData.unidades.reduce((min, unidad) => {
                    return unidad.factor_conversion < min.factor_conversion ? unidad : min;
                }, rowData.unidades[0]);
                addProductToList(
                    rowData.prod_id,
                    rowData.prod_nombre,
                    unidadConMenorFactor.costo || unidadConMenorFactor.precio,
                    unidadConMenorFactor.medida_id,
                    unidadConMenorFactor.factor_conversion
                );
                $('#modal-producto').modal('hide');
            });

            prod_table.on('key', function(e, datatable, key, cell, originalEvent) {
                if (key == 13) {
                    var rowData = datatable.row(cell.index().row).data();
                    var unidadConMenorFactor = rowData.unidades.reduce((min, unidad) => {
                        return unidad.factor_conversion < min.factor_conversion ? unidad : min;
                    }, rowData.unidades[0]);
                    addProductToList(
                        rowData.prod_id,
                        rowData.prod_nombre,
                        unidadConMenorFactor.precio,
                        unidadConMenorFactor.medida_id,
                        unidadConMenorFactor.factor_conversion
                    );
                    $('#modal-producto').modal('hide');
                }
                if (key == 27) {
                    $("#busqueda").focus();
                }
            });
        });
    </script>
@stop

@section('css')
<style>
    /* Estilos para Select2 */
    .select2-container--bootstrap4 .select2-selection--single {
        height: calc(2.25rem + 2px) !important;
        padding: 0.375rem 0.75rem;
        border: 1px solid #ced4da;
    }
    
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
        line-height: calc(2.25rem - 2px);
        padding-left: 0;
        padding-right: 20px;
    }
    
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
        height: calc(2.25rem + 2px);
        right: 3px;
    }
    
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow b {
        border-color: #999 transparent transparent transparent;
        border-style: solid;
        border-width: 5px 4px 0 4px;
        height: 0;
        left: 50%;
        margin-left: -4px;
        margin-top: -2px;
        position: absolute;
        top: 50%;
        width: 0;
    }
    
    /* Dropdown de resultados */
    .select2-container--bootstrap4 .select2-dropdown {
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
    }
    
    .select2-container--bootstrap4 .select2-results__option {
        padding: 0.5rem 0.75rem;
    }
    
    .select2-container--bootstrap4 .select2-results__option--highlighted {
        background-color: #007bff;
        color: white;
    }
    
    /* Ajustes para el input group */
    .input-group .select2-container {
        flex: 1 1 auto;
        width: 1% !important;
    }
    
    .input-group .select2-container .select2-selection {
        border-radius: 0;
        border-right: 0;
    }
    
    .input-group-prepend + .select2-container .select2-selection {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }
    
    .select2-container + .input-group-append .btn {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }
</style>
@stop