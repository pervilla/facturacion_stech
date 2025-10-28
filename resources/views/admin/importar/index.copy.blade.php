@extends('adminlte::page')
@section('title', 'Importar Compras')

@section('content_header')
    <style>
        .card-header .fa {
            transition: .3s transform ease-in-out;
        }
        .card-header .collapsed .fa {
            transform: rotate(90deg);
        }
    </style>
@stop

@section('content')
    <div class="content">
        <div class="container-fluid">
            <div id="statusMessage" style="display: none;" class="alert alert-info"></div>

            <div class="row">
                <div class="col-12">
                    <div id="caja_documentos" class="card shadow">
                        <!-- Card Header Content -->
                        <div class="card-header">
                            <h3 class="card-title">FACTURA</h3>
                            <div class="card-tools">
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend" id="button-addon3">
                                        <button class="btn btn-primary" type="button" data-toggle="modal" data-target="#importarSunatModal">Importar Sunat</button>
                                        <button class="btn btn-primary" type="button" data-toggle="modal" data-target="#uploadModal">Upload</button>
                                        <button class="btn btn-dark" type="button"><i class="fa fa-qrcode"></i></button>
                                    </div>
                                    <input type="number" name="proveedor" class="form-control col-2" id="proveedor">
                                    <div id="reportrange" class="form-control">
                                        <i class="fa fa-calendar"></i>&nbsp;
                                        <span></span> <i class="fa fa-caret-down"></i>
                                    </div>
                                    <div class="input-group-append">
                                        <button id="bListarDoc" class="btn btn-danger" type="button">Buscar</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Documentos Table -->
                        <div class="card-body table-responsive p-0">
                            <table id="table_documentos" class="table table-striped table-valign-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>RUC</th>
                                        <th>NOMBRE</th>
                                        <th>NRO_FACTURA</th>
                                        <th>FECHA</th>
                                        <th>TOTAL</th>
                                        <th>GUIA</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div id="caja_detalle" class="card shadow">
                        <!-- Detalle Header -->
                        <div class="card-header">
                            <div class="row">
                                <div class="col-12">
                                    <div class="input-group input-group-sm">
                                        <!-- Input fields -->
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-file"></i></span>
                                        </div>
                                        <input type="text" class="form-control" id="fac_cod" name="fac_cod" placeholder="Codigo">
                                        <input type="text" class="form-control" id="fac_cli" name="fac_cli" placeholder="Cliente">
                                        <input type="text" class="form-control" id="fac_ser" name="fac_ser" placeholder="Serie">
                                        <input type="text" class="form-control" id="fac_num" name="fac_num" placeholder="Numero">
                                        <input type="text" class="form-control" id="fac_tot" name="fac_tot" placeholder="Total">
                                        <span class="input-group-text p-0 border-0" style="min-width: fit-content;">
                                            <i class="fa fa-cart-plus px-2"></i>
                                        </span>
                                        <input type="text" class="form-control" id="table_total" name="table_total" placeholder="Total">

                                        <!-- Action Buttons -->
                                        <div class="input-group-append">
                                            <button class="btn bg-primary" type="button" id="btn_promedio">Promedio</button>
                                            <button class="btn bg-info" type="button" id="btn_descuento">Desc.B-A</button>
                                            <button class="btn btn-warning" type="button" id="btn_excluir">Excluir A</button>
                                            <button class="btn btn-secondary" type="button" id="btn_flete">A.Flete</button>
                                            <button class="btn btn-danger" type="button" id="btn_eliminar">Elim.Item</button>
                                            <button class="btn btn-info" type="button" id="btn_regenerar_codigos"><i class="fas fa-sync-alt"></i> Regenerar Códigos</button>
                                            <button class="btn btn-success btn-outline" type="button" id="btn_crear_compra">Ingresar Compra</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Detalle Table -->
                        <div class="card-body table-responsive p-0">
                            <table id="table_detalle" class="table table-striped table-valign-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>COD.PROV</th>
                                        <th>DESCRIPCION FACTURA</th>
                                        <th>ACT</th>
                                        <th>DESCRIPCION MEDINA</th>
                                        <th>C.MED</th>
                                        <th>FAR_EQUIV</th>
                                        <th>CANT</th>
                                        <th>PU</th>
                                        <th>CoAn</th>
                                        <th>TOTAL</th>
                                        <th>A</th>
                                        <th>B</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Include Modals -->
    @include('admin.modals.importar_sunat')
    @include('admin.modals.producto')
    @include('admin.modals.equivalencia')
    @include('admin.modals.uploadfile')
    @include('admin.almacen.productos.product-form-modal')
@stop

@section('css')
@stop

@section('plugins.Daterangepicker', true)
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugin', true)
@section('plugins.Inputmask', true)
@section('plugins.Toastr', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Select2', true)

@section('js')
    <script src="{{ asset('js/components/product-form-modal.js') }}"></script>
    <script>
        // Global variables
        const App = {
            idfact: 0,
            idart: 0,
            codprod: 0,
            canti: 0,
            equiv: 1,
            idscmb: [],
            idcmbb: 0,
            tables: {},
            productModal: null
        };

        // Document Ready
        $(document).ready(function() {
            // Initialize CSRF token for AJAX requests
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // Initialize product modal
            App.productModal = new ProductFormModal({
                categorias: @json($categorias),
                medidas: @json($medidas),
                saveUrl: "{{ url('admin/productos/store') }}",
                onSave: handleProductSave
            });

            // Initialize date range pickers
            initializeDateRangePickers();

            // Initialize DataTables
            initializeDataTables();

            // Set up event handlers
            setupEventHandlers();
        });

        // Date Range Picker Initialization
        function initializeDateRangePickers() {
            const start = moment().subtract(15, 'days');
            const end = moment();

            $('#reportrange').daterangepicker({
                startDate: start,
                endDate: end,
                ranges: {
                    'Hoy': [moment(), moment()],
                    'Ayer': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Últimos 7 Días': [moment().subtract(6, 'days'), moment()],
                    'Últimos 30 Días': [moment().subtract(29, 'days'), moment()],
                    'Este Mes': [moment().startOf('month'), moment().endOf('month')],
                    'Mes Pasado': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                },
                locale: {
                    "format": "DD/MM/YYYY",
                    "separator": " - ",
                    "applyLabel": "Aplicar",
                    "cancelLabel": "Cancelar",
                    "fromLabel": "Desde",
                    "toLabel": "Hasta",
                    "customRangeLabel": "Personalizado",
                    "weekLabel": "W",
                    "daysOfWeek": ["Do", "Lu", "Ma", "Mi", "Ju", "Vi", "Sa"],
                    "monthNames": ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"],
                    "firstDay": 1
                }
            }, function(start, end) {
                $('#reportrange span').html(start.format('DD/MM/YYYY') + ' - ' + end.format('DD/MM/YYYY'));
            }).on('apply.daterangepicker', function() {
                App.tables.documentos.ajax.reload();
            });

            // Initialize second date range picker if needed
            $('#reportrange2').daterangepicker({
                startDate: start,
                endDate: end,
                locale: {
                    "format": "DD/MM/YYYY",
                    "separator": " - ",
                    "applyLabel": "Aplicar",
                    "cancelLabel": "Cancelar",
                    "fromLabel": "Desde",
                    "toLabel": "Hasta",
                    "customRangeLabel": "Personalizado",
                    "weekLabel": "W",
                    "daysOfWeek": ["Do", "Lu", "Ma", "Mi", "Ju", "Vi", "Sa"],
                    "monthNames": ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"],
                    "firstDay": 1
                }
            }, function(start, end) {
                $('#reportrange2 span').html(start.format('DD/MM/YYYY') + ' - ' + end.format('DD/MM/YYYY'));
            });
        }

        // DataTables Initialization
        function initializeDataTables() {
            // Documentos Table
            App.tables.documentos = $('#table_documentos').DataTable({
                processing: true,
                serverSide: false,
                responsive: true,
                language: {
                    processing: '<i class="fa fa-spinner fa-spin fa-3x fa-fw"></i><span class="sr-only">Cargando...</span>',
                    search: "Buscar:",
                    lengthMenu: "Mostrar _MENU_ registros",
                    info: "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                    infoEmpty: "Mostrando registros del 0 al 0 de un total de 0 registros",
                    zeroRecords: "No se encontraron resultados",
                    emptyTable: "Ningún dato disponible en esta tabla",
                    paginate: {
                        first: "Primero",
                        previous: "Anterior",
                        next: "Siguiente",
                        last: "Último"
                    }
                },
                ajax: {
                    url: "{{ url('admin/importar/list') }}",
                    type: "POST",
                    data: function(d) {
                        return $.extend({}, d, {
                            ruc: $("#proveedor").val(),
                            startDate: moment($('#reportrange').data('daterangepicker').startDate).format('DD/MM/YYYY'),
                            endDate: moment($('#reportrange').data('daterangepicker').endDate).format('DD/MM/YYYY')
                        });
                    }
                },
                columns: [
                    { data: 'id' },
                    { data: 'ruc' },
                    { data: 'desRazonSocialEmis' },
                    { data: 'nro_factura' },
                    { data: 'fecha' },
                    { data: 'total' },
                    { data: 'nro_guia' },
                    { 
                        data: 'nro_guia',
                        render: function(data, type, row) {
                            return '<div class="btn-group btn-group-sm">' +
                                '<button class="btn ' + (row.estado == 10 ? 'btn-primary btn-imp-comp' : 'btn-secondary') + '"><i class="nav-icon fas fa-arrow-circle-down"></i> Importar</button>' +
                                '<button class="btn ' + (row.estado == 0 ? 'btn-info btn-ver-comp' : 'btn-secondary') + '"><i class="nav-icon fas fa-eye"></i> Ver</button>' +
                                '<button class="btn ' + (row.estado == 1 ? 'btn-danger btn-del-comp' : 'btn-secondary') + '"><i class="nav-icon fas fa-trash"></i> Eliminar</button>' +
                            '</div>';
                        }
                    }
                ],
                fnRowCallback: function(nRow, aData) {
                    if (aData.estado == 1) $(nRow).addClass('bg-success');
                    if (aData.estado == 0) $(nRow).addClass('bg-warning');
                    return nRow;
                },
                order: [[0, 'desc']],
                searching: false,
                paging: true,
                autoWidth: false,
                select: true
            });

            // Detalle Table
            App.tables.detalle = $('#table_detalle').DataTable({
                processing: true,
                serverSide: false,
                responsive: true,
                ajax: {
                    url: "{{ url('admin/importar/listarDetalleDocumentos') }}",
                    type: "POST",
                    data: function(d) {
                        return $.extend({}, d, { id: App.idfact });
                    },
                    beforeSend: function() {
                        if (App.idfact === 0) return false;
                        return true;
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error en la carga de datos',
                            text: 'No se pudieron cargar los datos. Por favor, intente nuevamente.'
                        });
                    }
                },
                data: App.idfact === 0 ? [] : null,
                columns: [
                    { data: 'id', width: '5%' },
                    { data: 'cod_prod', width: '10%' },
                    { data: 'des_prod', width: '10%' },
                    { 
                        data: 'cod_prod',
                        render: function(data, type, row) {
                            return '<div class="btn-group btn-group-sm">' +
                                '<a class="openPopup" id="verProd"><i class="fas fa-eye"></i></a>' +
                                '<a class="openPopup ' + (row.prod_id ? 'text-success btn-nuevo-prod' : 'text-warning btn-ver-prod') + '" id="editProd"><i class="fa fa-cubes"></i></a>' +
                            '</div>';
                        }
                    },
                    { data: 'producto_nombre', width: '10%' },
                    { data: 'prod_id', width: '10%' },
                    { 
                        data: 'producto_unidad.medida.medida_codigo_unidad',
                        render: function(data, type, row) {
                            const factorActual = row.factor_import_art || 1;
                            let unidadesHtml = '';
                            
                            if (row.producto && row.producto.unidades) {
                                unidadesHtml = row.producto.unidades.map(function(unidad) {
                                    const factorParaMostrar = (unidad.factor_conversion / factorActual).toFixed(2);
                                    return '<a href="#" class="list-group-item list-group-item-action cambiar-unidad"' +
                                        ' data-prod-unidad-id="' + unidad.prod_unidad_id + '"' +
                                        ' data-factor="' + factorParaMostrar + '">' +
                                        '<i class="' + (unidad.medida.icono || '') + ' mr-2"></i>' +
                                        unidad.medida.medida_codigo_unidad + 
                                        '<small class="text-muted">' +
                                        ' (1 ' + unidad.medida.medida_codigo_unidad + ' = ' + factorParaMostrar + ' ' + data + ')' +
                                        '</small>' +
                                    '</a>';
                                }).join('');
                            }

                            return '<div class="dropdown">' +
                                '<button class="btn btn-sm btn-outline-secondary dropdown-toggle"' +
                                        ' type="button"' +
                                        ' data-toggle="dropdown"' +
                                        ' aria-haspopup="true"' +
                                        ' aria-expanded="false">' +
                                    '<i class="' + (row.producto_unidad?.medida?.icono || 'fa-ruler') + '"></i>' +
                                    data + (factorActual !== 1 ? ' (Factor: ' + factorActual + ')' : '') +
                                '</button>' +
                                '<div class="dropdown-menu dropdown-menu-right p-0"' +
                                    ' aria-labelledby="dropdownUnidad">' +
                                    '<div class="list-group" style="min-width: 250px;">' +
                                        '<div class="list-group-item bg-light">' +
                                            '<small>Unidades disponibles:</small>' +
                                        '</div>' +
                                        unidadesHtml +
                                    '</div>' +
                                '</div>' +
                            '</div>';
                        }
                    },
                    { 
                        data: 'cantidad',
                        render: function(data) {
                            return Math.round(data * 1000) / 1000;
                        }
                    },
                    { 
                        data: 'precio',
                        render: $.fn.dataTable.render.number(',', '.', 2, 'S/. ')
                    },
                    { 
                        data: 'producto_costo',
                        render: $.fn.dataTable.render.number(',', '.', 2, 'S/. ')
                    },
                    { 
                        data: 'total_sist',
                        render: function(data, type, row) {
                            return '<input type="text" id="TOT_' + row.id + '" class="form-control form-control-sm rowTotal" style="width:60px;" value="' + data + '">';
                        }
                    },
                    { 
                        data: 'id',
                        sortable: false,
                        render: function(data) {
                            return '<input class="check_a" type="checkbox" name="group1" value="' + data + '"/>';
                        }
                    },
                    { 
                        data: 'id',
                        sortable: false,
                        render: function(data) {
                            return '<input class="check_b" type="checkbox" name="group2" value="' + data + '"/>';
                        }
                    }
                ],
                dom: '<"row"<"col-sm-12 col-md-6"B><"col-sm-12 col-md-6"f>>' +
                     '<"row"<"col-sm-12"tr>>' +
                     '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
                order: [[0, 'desc']],
                paging: false,
                searching: false,
                footerCallback: function() {
                    const total = this.api()
                        .column(10)
                        .data()
                        .reduce(function(a, b) { return parseFloat(a) + parseFloat(b); }, 0);
                    $("#table_total").val(total);
                },
                fnRowCallback: function(nRow, aData) {
                    const factorConversion = aData.producto_unidad ? parseFloat(aData.producto_unidad.factor_conversion) || 1 : 1;
                    const costo = parseFloat(aData.producto_costo) || 0;
                    const min = costo * 0.85;
                    const max = costo * 1.15;
                    
                    if (aData.estado == 1) {
                        $(nRow).addClass('bg-warning');
                    } else if (max > parseFloat(aData.precio) && parseFloat(aData.precio) > min) {
                        $(nRow).addClass('bg-light');
                    } else {
                        $(nRow).addClass('bg-danger');
                    }
                    return nRow;
                }
            });

            // Productos Table (for modal)
            App.tables.productos = $('#productos_centro').DataTable({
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

            // Initialize KeyTable for productos table
            new $.fn.dataTable.KeyTable(App.tables.productos, {
                focus: ':eq(0)',
                keys: {
                    up: 38,
                    down: 40,
                    left: 37,
                    right: 39
                }
            });
        }

        // Event Handlers Setup
        function setupEventHandlers() {
            // Documentos Table Events
            $('#bListarDoc').click(function() { App.tables.documentos.ajax.reload(); });
            $('#table_documentos tbody').on('click', '.btn-imp-comp', handleImportarComprobante);
            $('#table_documentos tbody').on('click', '.btn-ver-comp', function() {
                const data = App.tables.documentos.row($(this).parents('tr')).data();
                App.idfact = data.id;
                App.tables.detalle.ajax.reload();

                $("#imp_ruc_f").val(data.prov_id);
                $("#fac_cod").val(data.prov_id);
                $("#fac_cli").val(data.desRazonSocialEmis);
                $("#fac_ser").val(data.nro_factura);
                $("#fac_num").val(data.fecha);
                $("#fac_tot").val(data.total).data('current', data.total);
                
                $(this).toggleClass('selected');
                App.tables.documentos.$('tr.selected').removeClass('selected');
                $(this).addClass('selected');
            });

            // Detalle Table Events
            $('#table_detalle tbody')
                .on('click', '.check_a', function() {
                    App.idscmb = $('input[name="group1"]:checked').map(function() {
                        return this.value;
                    }).get();
                })
                .on('click', '.check_b', function() {
                    $('input[name="group2"]').not(this).prop('checked', false);
                    App.idcmbb = this.value;
                    const rowData = App.tables.detalle.row($(this).parents('tr')).data();
                    App.canti = rowData.cantidad;
                })
                .on('change', '.rowTotal', function() {
                    const row = $(this).parents('tr');
                    const data = App.tables.detalle.row(row).data();
                    const newTotal = parseFloat($(this).val()) || 0;

                    if (newTotal <= 0) {
                        showAlert('Error', 'El monto debe ser mayor a cero', 'error');
                        $(this).val('0');
                        return;
                    }

                    showLoading('Actualizando producto...');
                    
                    $.ajax({
                        url: "{{ url('admin/importar/actualizaProd') }}",
                        method: 'POST',
                        data: {
                            id: data.id,
                            idfact: App.idfact,
                            cantidad: data.cantidad,
                            total: newTotal
                        },
                        success: function(response) {
                            Swal.close();
                            if (response.success) {
                                showToast('¡Éxito!', 'Producto actualizado correctamente', 'success');
                                data.precio = response.data.precio;
                                data.total_sist = response.data.total_sist;
                                App.tables.detalle.row(row).data(data).draw(false);
                                $(row).find('.rowTotal').val(response.data.total_sist);
                            } else {
                                showAlert('Error', response.message || 'Error al actualizar el producto', 'error');
                            }
                        },
                        error: function() {
                            Swal.close();
                            showAlert('Error', 'Error al comunicarse con el servidor', 'error');
                        }
                    });
                })
                .on('click', '#verProd', function() {
                    const data = App.tables.detalle.row($(this).parents('tr')).data();
                    $("#modal-producto").modal("show");
                    $("input#imp_cod").val(data.cod_prod);
                    $("input#busqueda").val(data.des_prod);
                    $('#busqueda').trigger('focus');
                })
                .on('click', '#editProd', function(e) {
                    e.preventDefault();
                    const row = $(this).closest('tr');
                    const data = App.tables.detalle.row(row).data();
                    App.codprod = data.cod_prod;
                    
                    if (data.prod_id) {
                        $.ajax({
                            url: "{{ url('admin/productos/get') }}",
                            method: 'POST',
                            data: { prod_id: data.prod_id },
                            success: function(response) {
                                if (response.success) {
                                    App.productModal.show(response.product);
                                }
                            }
                        });
                    } else {
                        App.productModal.show(data.des_prod);
                    }
                })
                .on('click', '.cambiar-unidad', function(e) {
                    e.preventDefault();
                    const row = $(this).closest('tr');
                    const data = App.tables.detalle.row(row).data();
                    const prodUnidadId = $(this).data('prod-unidad-id');
                    const factor = $(this).data('factor');

                    Swal.fire({
                        title: '¿Cambiar unidad de medida?',
                        html: '<div class="text-left">' +
                            '<p>Producto: <strong>' + data.des_prod + '</strong></p>' +
                            '<p>Unidad actual: <strong>' + (data.producto_unidad?.medida?.medida_codigo_unidad || '') + '</strong></p>' +
                            '<p>Nueva unidad: <strong>' + $(this).text().trim() + '</strong></p>' +
                            '<p>Factor de conversión: ' +
                                '<input type="number" id="factorInput" class="swal2-input" value="' + factor + '" min="1" step="1" ' +
                                'oninput="this.value = Math.max(1, this.value)" style="width: 80px;">' +
                            '</p>' +
                            '<p class="text-info">' +
                                '<i class="fas fa-info-circle"></i>' +
                                'La cantidad se multiplicará por este factor y el precio se dividirá entre él.' +
                            '</p>' +
                        '</div>',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Confirmar Cambio',
                        cancelButtonText: 'Cancelar',
                        showLoaderOnConfirm: true,
                        preConfirm: function() {
                            const nuevoFactor = parseInt($('#factorInput').val(), 10);
                            if (isNaN(nuevoFactor) || nuevoFactor < 1) {
                                Swal.showValidationMessage('El factor debe ser un número entero mayor o igual a 1.');
                                return false;
                            }

                            return $.ajax({
                                url: "/admin/importar/actualizar-unidad",
                                method: 'POST',
                                data: {
                                    id: data.id,
                                    idfact: data.idfact ?? App.idfact,
                                    prod_unidad_id: prodUnidadId,
                                    factor_conversion: nuevoFactor
                                }
                            }).then(function(response) {
                                if (!response.success) throw new Error(response.message || 'Error al cambiar unidad');
                                return response;
                            }).catch(function(error) {
                                Swal.showValidationMessage('Error: ' + (error.responseJSON?.message || error.statusText || error.message));
                            });
                        },
                        allowOutsideClick: function() { return !Swal.isLoading(); }
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            const newData = result.value.data;
                            data.cantidad = newData.cantidad;
                            data.precio = newData.precio;
                            data.total_sist = newData.total_sist;
                            data.producto_unidad = {
                                ...data.producto_unidad,
                                medida: {
                                    ...data.producto_unidad.medida,
                                    medida_codigo_unidad: newData.unidad
                                }
                            };

                            App.tables.detalle.row(row).data(data).draw(false);
                            showToast('¡Éxito!', 'Unidad cambiada correctamente', 'success');
                        }
                    });
                });

            // Productos Table Events (modal)
            $('#buscar').on('click', function() { App.tables.productos.ajax.reload(); });
            
            $('#busqueda').keydown(function(event) {
                if (event.keyCode === 13) {
                    $('#buscar').trigger('click');
                } else if (event.keyCode === 40) {
                    App.tables.productos.cell(':eq(0)', ':eq(0)').focus();
                    $('#busqueda').blur();
                }
            });

            App.tables.productos.on('key', function(e, datatable, key, cell) {
                if (key == 13) {
                    const rowData = datatable.row(cell.index().row).data();
                    const unidadConMayorFactor = rowData.unidades.reduce(function(max, unidad) {
                        return unidad.factor_conversion > max.factor_conversion ? unidad : max;
                    }, rowData.unidades[0]);
                    const prod_unidad_id_mayor = unidadConMayorFactor.prod_unidad_id;

                    $.post(
                        "{{ url('admin/importar/update_producto') }}", {
                            prov_id: $.trim($("#fac_cod").val()),
                            cod_prod: $("input#imp_cod").val(),
                            prod_id: rowData.prod_id,
                            prod_unidad_id: prod_unidad_id_mayor,
                            factor: 1
                        },
                        function(response) {
                            showToast('Producto', response.message, response.success ? 'success' : 'danger');
                            App.tables.detalle.ajax.reload();
                            $('#modal-producto').modal('hide');
                        }
                    ).fail(function(jqXHR, textStatus) {
                        showToast('Error', 'Hubo un error al actualizar el producto: ' + textStatus, 'danger');
                    });
                }
                if (key == 27) {
                    $("#busqueda").focus();
                }
            });

            // Form Submissions
            $('#uploadForm').on('submit', function(e) {
                e.preventDefault();
                $('.overlay').show();
                const formData = new FormData(this);
                
                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(data) {
                        $('.overlay').hide();
                        if (data.status === 200) {
                            App.tables.detalle.ajax.reload(null, false);
                            $('#uploadModal').modal('hide');
                            showToast('¡Éxito!', 'Factura procesada con éxito.', 'success');
                        } else {
                            showAlert('Error', data.message, 'error');
                        }
                    },
                    error: function(xhr, status, error) {
                        $('.overlay').hide();
                        showAlert('Error', 'Error al procesar la factura: ' + error, 'error');
                    }
                });
            });

            // Button Actions
            $('#btn_crear_compra').click(handleCrearCompra);
            $('#btn_promedio').click(handlePromediarCostos);
            $('#fac_tot').on('keydown', handleCambiarMontoFactura);
            $('#bimpsunat').on('click', handleImportarSunat);
            $('#btn_regenerar_codigos').click(handleRegenerarCodigos);
        }

        // Handle Product Save
        function handleProductSave(product) {
            const provId = $("#fac_cod").val();
            const codProd = App.codprod;

            if (!provId || !codProd) {
                showAlert('Error', 'No se pudo obtener el proveedor o código de producto', 'error');
                return;
            }

            const unidadConMayorFactor = product.unidades.reduce(function(max, unidad) {
                return unidad.factor_conversion > max.factor_conversion ? unidad : max;
            }, product.unidades[0]);

            showLoading('Actualizando producto...', 'Por favor espere...');

            $.ajax({
                url: "{{ url('admin/importar/update_producto') }}",
                method: 'POST',
                data: {
                    prov_id: provId,
                    cod_prod: codProd,
                    prod_id: product.prod_id,
                    prod_unidad_id: unidadConMayorFactor.prod_unidad_id,
                    factor: 1
                },
                success: function(response) {
                    if (response.message) {
                        showAlert('Éxito', response.message, 'success');  
                        App.tables.detalle.ajax.reload();
                        if (App.productModal && App.productModal.modal) {
                            App.productModal.modal.modal('hide');
                        }
                    } else {
                        showAlert('Error', 'Respuesta inesperada del servidor', 'error');
                    }
                },
                error: function(xhr) {
                    let errorMsg = 'Error al actualizar el producto';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.statusText) {
                        errorMsg += ': ' + xhr.statusText;
                    }                    
                    showAlert('Error', errorMsg, 'error');
                }
            });
        }

        // Handle Crear Compra
        function handleCrearCompra() {
            Swal.fire({
                title: 'Generar Guía de Ingreso',
                icon: 'question',
                html: '<b>¿Confirmas generar la guía de ingreso para esta compra?</b>',
                showCancelButton: true,
                confirmButtonText: 'Sí, generar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.post("{{ url('admin/importar/crear-guia-ingreso') }}", {
                        idfact: App.idfact,
                        alm_id: {{ session('almacen') }},
                        empleado_insert: {{ auth()->user()->id }},
                        tipo_documento_id: 103
                    }, function(response) {
                        if (response.success) {
                            App.tables.documentos.ajax.reload();
                            App.tables.detalle.ajax.reload();
                            showAlert('¡Éxito!', response.message, 'success');
                        } else {
                            showAlert('Error', response.message, 'error');
                        }
                    }).fail(function() {
                        showAlert('Error', 'Error al conectar con el servidor', 'error');
                    });
                }
            });
        }

        // Handle Promediar Costos
        function handlePromediarCostos() {
            Swal.fire({
                title: 'Promediar Costos',
                icon: 'question',
                html: '<b>¿Vas a promediar el precio de venta?</b>',
                showCancelButton: true,
                confirmButtonText: 'Sí, promediar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.post("{{ url('admin/importar/promediar-costos') }}", {
                        idfact: App.idfact,
                        ids: App.idscmb
                    }, function(response) {
                        if (response.success) {
                            App.tables.detalle.ajax.reload();
                            showAlert('¡Éxito!', 'Precios promediados correctamente.', 'success');
                        } else {
                            showAlert('Error', response.message || 'Ocurrió un error al promediar.', 'error');
                        }
                    }).fail(function() {
                        showAlert('Error', 'No se pudo conectar al servidor.', 'error');
                    });
                }
            });
        }

        // Handle Cambiar Monto Factura
        function handleCambiarMontoFactura(event) {
            if (event.keyCode === 13 || event.which === 13) {
                event.preventDefault();
                const newTotal = $(this).val().trim();
                const currentTotal = $('#fac_tot').data('current') || 'No disponible';

                if (!newTotal || isNaN(newTotal) || parseFloat(newTotal) <= 0) {
                    showAlert('Error', 'Por favor ingrese un monto válido (número mayor a cero)', 'error');
                    return;
                }

                Swal.fire({
                    title: '¿Cambiar monto de factura?',
                    icon: 'question',
                    html: '<div class="text-left">' +
                        '<p><b>¿Estás seguro de cambiar el monto total de la factura?</b></p>' +
                        '<p>Monto actual: <span class="text-primary">' + currentTotal + '</span></p>' +
                        '<p>Nuevo monto: <span class="text-success">' + newTotal + '</span></p>' +
                    '</div>',
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar Cambio',
                    confirmButtonColor: '#3085d6',
                    cancelButtonText: 'Cancelar',
                    cancelButtonColor: '#d33',
                    reverseButtons: true,
                    showLoaderOnConfirm: true,
                    preConfirm: function() {
                        return $.ajax({
                            url: "{{ url('admin/importar/cambiar_monto') }}",
                            method: 'POST',
                            data: {
                                idfact: App.idfact,
                                total: newTotal
                            }
                        }).then(function(response) {
                            if (!response.success) throw new Error(response.message || 'Error al actualizar el monto');
                            return response;
                        }).catch(function(error) {
                            Swal.showValidationMessage('Error: ' + (error.statusText || error.responseJSON?.message || error.message));
                        });
                    },
                    allowOutsideClick: function() { return !Swal.isLoading(); }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        showAlert('¡Éxito!', result.value?.message || 'Monto actualizado correctamente', 'success')
                            .then(function() {
                                App.tables.detalle.ajax.reload(null, false);
                                $('#fac_tot').data('current', newTotal);
                            });
                    }
                });
            }
        }

        // Handle Importar Sunat
        function handleImportarSunat() {
            const $btn = $(this);
            const codEstado = $('#codEstado').val().trim();
            const codDocIde = $('#codDocIde').val().trim();
            const dateRangePicker = $('#reportrange2').data('daterangepicker');
            
            if (!dateRangePicker) {
                showAlert("Error", "No se pudo obtener el rango de fechas.", "error");
                return;
            }

            const fechaInicio = moment(dateRangePicker.startDate).format('DD/MM/YYYY');
            const fechaFin = moment(dateRangePicker.endDate).format('DD/MM/YYYY');

            if (!codEstado || !codDocIde || !fechaInicio || !fechaFin) {
                showAlert("Atención", "Por favor, complete todos los campos.", "warning");
                return;
            }

            $btn.prop('disabled', true).text('Procesando...');
            showLoading("Procesando...", "Por favor, espere mientras se importan los datos.");

            $.ajax({
                url: "{{ url('admin/importar/listaComprasSunat') }}",
                type: 'POST',
                data: {
                    codEstado: codEstado,
                    codDocIde: codDocIde,
                    fecEmisionIni: fechaInicio,
                    fecEmisionFin: fechaFin
                },
                success: function(response) {
                    App.tables.documentos.ajax.reload();
                    $('#importarSunatModal').modal('hide');
                    showAlert("Éxito", "Datos procesados correctamente.", "success");
                },
                error: function() {
                    showAlert("Error", "Hubo un problema al procesar la solicitud. Inténtelo de nuevo.", "error");
                },
                complete: function() {
                    $btn.prop('disabled', false).text('Importar desde SUNAT');
                }
            });
        }

        function handleRegenerarCodigos() {
            if (!App.idfact || App.idfact === 0) {
                showAlert('Advertencia', 'No hay una factura seleccionada', 'warning');
                return;
            }

            Swal.fire({
                title: '¿Regenerar códigos de producto?',
                html: '<p>Esta acción reemplazará los códigos de proveedor por códigos generados automáticamente basados en la descripción.</p>' +
                    '<p><strong>¿Estás seguro de continuar?</strong></p>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, regenerar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                showLoaderOnConfirm: true,
                preConfirm: function() {
                    return $.ajax({
                        url: "{{ url('admin/importar/regenerar-codigos') }}",
                        method: 'POST',
                        data: { idfact: App.idfact }
                    }).then(function(response) {
                        if (!response.success) {
                            throw new Error(response.message);
                        }
                        return response;
                    }).catch(function(error) {
                        Swal.showValidationMessage('Error: ' + (error.responseJSON?.message || error.statusText || error.message));
                    });
                },
                allowOutsideClick: function() { return !Swal.isLoading(); }
            }).then(function(result) {
                if (result.isConfirmed) {
                    showToast('Éxito', result.value.message, 'success');
                    // Recargar la tabla de detalles para ver los cambios
                    App.tables.detalle.ajax.reload();
                }
            });
        }

        function handleImportarComprobante(event) {
            const data = App.tables.documentos.row($(this).parents('tr')).data();

            Swal.fire({
                title: 'Importar Detalle Comprobante',
                text: '¿Vas a importar el detalle del comprobante desde la Sunat?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, Importar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33'
            }).then(function(result) {
                if (result.isConfirmed) {
                    showLoading('Procesando...', 'Por favor, espera mientras se importa el comprobante.');

                    $.post("{{ url('admin/importar/importa-detalle-comprobante') }}", {
                        ruc: data.ruc,
                        nro: data.nro_factura,
                        cod: data.codCpe
                    }, function(response) {
                        Swal.close();
                        
                        if (response.status === 200) {
                            showAlert('Éxito', response.message, 'success')
                                .then(function() {
                                    App.tables.documentos.ajax.reload();
                                });
                        } else {
                            showAlert('Error', response.message || 'Ocurrió un error al importar el comprobante.', 'error');
                        }
                    }).fail(function() {
                        Swal.close();
                        showAlert('Error', 'No se pudo conectar con el servidor. Inténtalo de nuevo.', 'error');
                    });
                }
            });
        }

        // Helper Functions
        function showAlert(title, text, icon) {
            return Swal.fire({
                title: title,
                text: text,
                icon: icon,
                confirmButtonText: 'Entendido'
            });
        }

        function showToast(title, text, type) {
            const colorClass = type === 'success' ? 'bg-success' : 'bg-danger';
            $(document).Toasts('create', {
                class: colorClass,
                title: title,
                body: text,
                position: 'bottomRight',
                icon: type === 'success' ? 'far fa-check-circle fa-lg' : 'far fa-times-circle fa-lg',
                animation: true,
                autohide: true,
                delay: 2500
            });
        }

        function showLoading(title, text) {
            Swal.fire({
                title: title,
                text: text,
                allowOutsideClick: false,
                didOpen: function() { Swal.showLoading(); }
            });
        }
    </script>
@stop