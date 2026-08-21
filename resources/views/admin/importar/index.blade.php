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
                            <h3 class="card-title">COMPROBANTES</h3>
                            <div class="card-tools">
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend" id="button-addon3">
                                        <button class="btn btn-primary" type="button" data-toggle="modal"
                                            data-target="#importarSunatModal">Importar Sunat</button>
                                        <button class="btn btn-primary" type="button" data-toggle="modal"
                                            data-target="#uploadModal">Upload</button>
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
                                        <th>TIPO</th>
                                        <th>NRO_COMPROBANTE</th>
                                        <th>FECHA</th>
                                        <th>TOTAL</th>
                                        <th>GUIA</th>
                                        <th>Acciones</th>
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
                                        <input type="text" class="form-control" id="fac_cod" name="fac_cod"
                                            placeholder="Codigo">
                                        <input type="text" class="form-control" id="fac_cli" name="fac_cli"
                                            placeholder="Cliente">
                                        <input type="text" class="form-control" id="fac_ser" name="fac_ser"
                                            placeholder="Serie">
                                        <input type="text" class="form-control" id="fac_num" name="fac_num"
                                            placeholder="Numero">
                                        <input type="text" class="form-control" id="fac_tot" name="fac_tot"
                                            placeholder="Total">
                                        <span class="input-group-text p-0 border-0" style="min-width: fit-content;">
                                            <i class="fa fa-cart-plus px-2"></i>
                                        </span>
                                        <input type="text" class="form-control" id="table_total" name="table_total"
                                            placeholder="Total">

                                        <!-- Action Buttons -->
                                        <div class="input-group-append">
                                            <button class="btn bg-primary" type="button"
                                                id="btn_promedio">Promedio</button>
                                            <button class="btn bg-info" type="button" id="btn_descuento">Desc.B-A</button>
                                            <button class="btn btn-warning" type="button" id="btn_excluir">Excluir
                                                A</button>
                                            <button class="btn btn-secondary" type="button" id="btn_flete">A.Flete</button>
                                            <button class="btn btn-danger" type="button"
                                                id="btn_eliminar">Elim.Item</button>
                                            <button class="btn btn-info" type="button" id="btn_regenerar_codigos"><i
                                                    class="fas fa-sync-alt"></i> Regenerar Códigos</button>
                                            <button class="btn btn-success btn-outline" type="button"
                                                id="btn_crear_compra">Ingresar Compra</button>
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
@section('plugins.Moment', true)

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

        // ============================================
        // Funciones Helper Globales para Validación de Códigos
        // ============================================

        // Función para validar código de proveedor
        function esCodigoValido(codigo) {
            if (!codigo || codigo === 'null' || codigo === '' || codigo === '-') {
                return false;
            }

            // Si es numérico, debe ser mayor que 0
            if (!isNaN(codigo)) {
                return parseFloat(codigo) > 0;
            }

            // Si contiene letras, debe tener al menos una letra (no solo símbolos)
            const tieneLetras = /[a-zA-Z]/.test(codigo);
            const soloSimbolos = /^[^a-zA-Z0-9]+$/.test(codigo);

            return tieneLetras && !soloSimbolos;
        }

        // Función para detectar códigos duplicados
        function detectarCodigosDuplicados(detalles) {
            const codigosCont = {};
            const duplicados = [];

            detalles.forEach(item => {
                const codigo = item.cod_prod;
                if (codigo && codigo !== 'null' && codigo !== '') {
                    codigosCont[codigo] = (codigosCont[codigo] || 0) + 1;
                }
            });

            Object.keys(codigosCont).forEach(codigo => {
                if (codigosCont[codigo] > 1) {
                    duplicados.push({
                        codigo: codigo,
                        cantidad: codigosCont[codigo]
                    });
                }
            });

            return duplicados;
        }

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
            const dateFormat = 'DD/MM/YYYY';

            // Configure date range picker options
            const datePickerOptions = {
                startDate: start,
                endDate: end,
                ranges: {
                    'Hoy': [moment(), moment()],
                    'Ayer': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Últimos 7 Días': [moment().subtract(6, 'days'), moment()],
                    'Últimos 30 Días': [moment().subtract(29, 'days'), moment()],
                    'Este Mes': [moment().startOf('month'), moment().endOf('month')],
                    'Mes Pasado': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf(
                        'month')]
                },
                locale: {
                    "format": dateFormat,
                    "separator": " - ",
                    "applyLabel": "Aplicar",
                    "cancelLabel": "Cancelar",
                    "fromLabel": "Desde",
                    "toLabel": "Hasta",
                    "customRangeLabel": "Personalizado",
                    "weekLabel": "W",
                    "daysOfWeek": ["Do", "Lu", "Ma", "Mi", "Ju", "Vi", "Sa"],
                    "monthNames": ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto",
                        "Septiembre", "Octubre", "Noviembre", "Diciembre"
                    ],
                    "firstDay": 1
                }
            };

            // Initialize first date range picker
            $('#reportrange').daterangepicker(datePickerOptions, function(start, end) {
                $('#reportrange span').html(start.format(dateFormat) + ' - ' + end.format(dateFormat));
            }).on('apply.daterangepicker', function() {
                if (App.tables.documentos) {
                    App.tables.documentos.ajax.reload();
                }
            });

            // Set initial text for first date range picker
            $('#reportrange span').html(start.format(dateFormat) + ' - ' + end.format(dateFormat));

            // Initialize second date range picker with month restriction
            const currentMonthStart = moment().startOf('month');
            const currentMonthEnd = moment().endOf('month');
            const lastMonthStart = moment().subtract(1, 'month').startOf('month');
            const lastMonthEnd = moment().subtract(1, 'month').endOf('month');

            // Custom options for the second date picker to restrict to current month
            const monthRestrictedOptions = {
                ...datePickerOptions,
                startDate: currentMonthStart,
                endDate: currentMonthEnd,
                minDate: lastMonthStart,
                maxDate: currentMonthEnd,
                ranges: {
                    'Mes Actual': [currentMonthStart, currentMonthEnd],
                    'Mes Pasado': [lastMonthStart, lastMonthEnd],
                    'Primera Semana': [currentMonthStart, moment(currentMonthStart).add(6, 'days')],
                    'Segunda Semana': [moment(currentMonthStart).add(7, 'days'), moment(currentMonthStart).add(13,
                        'days')],
                    'Tercera Semana': [moment(currentMonthStart).add(14, 'days'), moment(currentMonthStart).add(20,
                        'days')],
                    'Cuarta Semana': [moment(currentMonthStart).add(21, 'days'), currentMonthEnd]
                }
            };

            $('#reportrange2').daterangepicker(monthRestrictedOptions, function(start, end) {
                $('#reportrange2 span').html(start.format(dateFormat) + ' - ' + end.format(dateFormat));

                // Update the month/year selectors to match the selected date range
                const startMonth = start.format('MM');
                const startYear = start.format('YYYY');

                // Only update if it's a full month selection (start is first day, end is last day)
                if (start.date() === 1 && end.date() === end.daysInMonth()) {
                    $('#selectMonth').val(startMonth);
                    $('#selectYear').val(startYear);
                }
            });

            // Set initial text for second date range picker
            $('#reportrange2 span').html(currentMonthStart.format(dateFormat) + ' - ' + currentMonthEnd.format(dateFormat));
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
                            startDate: moment($('#reportrange').data('daterangepicker').startDate)
                                .format('DD/MM/YYYY'),
                            endDate: moment($('#reportrange').data('daterangepicker').endDate).format(
                                'DD/MM/YYYY')
                        });
                    }
                },
                columns: [{
                        data: 'id'
                    },
                    {
                        data: 'ruc'
                    },
                    {
                        data: 'desRazonSocialEmis'
                    },
                    {
                        data: 'codCpe',
                        render: function(data, type, row) {
                            const tipos = {
                                '01': '<span class="badge badge-primary">Factura</span>',
                                '03': '<span class="badge badge-success">Boleta</span>',
                                '07': '<span class="badge badge-warning">N. Crédito</span>',
                                '08': '<span class="badge badge-info">N. Débito</span>'
                            };
                            return tipos[data] || '<span class="badge badge-secondary">Otro</span>';
                        }
                    },
                    {
                        data: 'nro_factura'
                    },
                    {
                        data: 'fecha'
                    },
                    {
                        data: 'total'
                    },
                    {
                        data: 'nro_guia'
                    },
                    {
                        data: 'nro_guia',
                        render: function(data, type, row) {
                            // Botones según estado:
                            // estado=0: Importar habilitado, Ver/Eliminar deshabilitados
                            // estado=1: Ver/Eliminar habilitados, Importar deshabilitado
                            // estado=2: Solo Ver habilitado (tiene guía, no se puede eliminar)
                            const btnImportar = row.estado == 0 ? 'btn-primary btn-imp-comp' :
                                'btn-secondary disabled';
                            const btnVer = (row.estado == 1 || row.estado == 2) ? 'btn-info btn-ver-comp' :
                                'btn-secondary disabled';
                            const btnEliminar = row.estado == 1 ? 'btn-danger btn_limpiar' :
                                'btn-secondary disabled';

                            return `\u003cdiv class=\"btn-group btn-group-sm\"\u003e
                                \u003cbutton class=\"btn ${btnImportar}\"\u003e\u003ci class=\"nav-icon fas fa-arrow-circle-down\"\u003e\u003c/i\u003e Importar\u003c/button\u003e
                                \u003cbutton class=\"btn ${btnVer}\"\u003e\u003ci class=\"nav-icon fas fa-eye\"\u003e\u003c/i\u003e Ver\u003c/button\u003e
                                \u003cbutton class=\"btn ${btnEliminar}\"\u003e\u003ci class=\"nav-icon fas fa-trash\"\u003e\u003c/i\u003e Eliminar\u003c/button\u003e
                                \u003cbutton type=\"button\" class=\"btn btn-dark btn-visor-comp\"\u003e\u003ci class=\"fas fa-file-alt\"\u003e\u003c/i\u003e Visor\u003c/button\u003e
                            \u003c/div\u003e`;
                        }
                    }
                ],
                fnRowCallback: function(nRow, aData) {
                    // Sistema de 3 estados:
                    // 0 = Sin detalle (sin color)
                    // 1 = Con detalle (amarillo/warning)
                    // 2 = Ingresada con guía (verde/success)
                    if (aData.estado == 2) {
                        $(nRow).addClass('bg-success');
                    } else if (aData.estado == 1) {
                        $(nRow).addClass('bg-warning');
                    }
                    // estado == 0 no tiene color (por defecto)
                    return nRow;
                },
                order: [
                    [0, 'desc']
                ],
                searching: false,
                paging: true,
                autoWidth: false,
                select: true
            });

            // Event handler for Visor button
            $('#table_documentos tbody').on('click', '.btn-visor-comp', function(event) {
                var data = App.tables.documentos.row($(this).parents('tr')).data();
                var codCpe = data.codCpe == '07' ? 'F7' : data.codCpe;
                var ruc = data.ruc;
                var tipoDoc = codCpe || '01';
                var nroFactura = data.nro_factura;

                var url = '{{ route('admin.importar.visor-comprobante') }}?ruc=' + ruc +
                    '&tipoDoc=' + tipoDoc + '&nroFactura=' + nroFactura;

                // Abrir en nueva ventana
                window.open(url, '_blank', 'width=1000,height=700,scrollbars=yes,resizable=yes');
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
                        return $.extend({}, d, {
                            id: App.idfact
                        });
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
                columns: [{
                        data: 'id',
                        width: '5%'
                    },
                    {
                        data: 'cod_prod',
                        width: '10%',
                        render: function(data, type, row) {
                            // Validar el código
                            const esValido = data && data !== 'null' && data !== '' && data !== '-';
                            let badge = '';
                            let title = '';

                            if (!esValido) {
                                badge =
                                    '<span class="badge badge-danger ml-1" title="Código inválido - Regenerar códigos"><i class="fas fa-exclamation-triangle"></i></span>';
                                title = 'title="⚠️ Código inválido"';
                            } else if (!isNaN(data) && parseFloat(data) <= 0) {
                                badge =
                                    '<span class="badge badge-warning ml-1" title="Código numérico debe ser mayor a 0"><i class="fas fa-exclamation"></i></span>';
                                title = 'title="⚠️ Código debe ser > 0"';
                            } else if (/^[^a-zA-Z0-9]+$/.test(data)) {
                                badge =
                                    '<span class="badge badge-warning ml-1" title="Solo símbolos - Regenerar códigos"><i class="fas fa-exclamation"></i></span>';
                                title = 'title="⚠️ Solo símbolos"';
                            }

                            return `<span ${title}>${data || '<em class="text-muted">Sin código</em>'}${badge}</span>`;
                        }
                    },
                    {
                        data: 'des_prod',
                        width: '10%'
                    },
                    {
                        data: 'cod_prod',
                        render: function(data, type, row) {
                            return `<div class="btn-group btn-group-sm">
                                <a class="openPopup" id="verProd"><i class="fas fa-eye"></i></a>
                                <a class="openPopup ${row.prod_id ? "text-success btn-nuevo-prod":"text-warning btn-ver-prod"}" id="editProd"><i class="fa fa-cubes"></i></a>
                            </div>`;
                        }
                    },
                    {
                        data: 'producto_nombre',
                        width: '10%'
                    },
                    {
                        data: 'prod_id',
                        width: '10%'
                    },
                    {
                        data: 'producto_unidad.medida.medida_codigo_unidad',
                        render: function(data, type, row) {
                            const factorActual = row.factor_import_art || 1;
                            const tieneUnidad = data && data !== 'null' && data !== '';

                            // Determinar el estilo del botón según si tiene unidad asignada
                            const btnClass = tieneUnidad ? 'btn-success' : 'btn-warning';
                            const iconoEstado = tieneUnidad ? 'fa-check-circle' : 'fa-exclamation-triangle';
                            const textoUnidad = tieneUnidad ? data : 'SIN UNIDAD';

                            return `
                                <div class="dropdown">
                                    <button class="btn btn-sm ${btnClass} dropdown-toggle" 
                                            type="button" 
                                            data-toggle="dropdown"
                                            aria-haspopup="true" 
                                            aria-expanded="false"
                                            title="${tieneUnidad ? 'Unidad asignada - Click para cambiar' : 'REQUERIDO: Asignar unidad'}">
                                        <i class="fas ${iconoEstado} mr-1"></i>
                                        <i class="${row.producto_unidad?.medida?.icono || 'fas fa-ruler'}"></i> 
                                        ${textoUnidad} ${factorActual !== 1 ? `(x${factorActual})` : ''}
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right p-0" 
                                        aria-labelledby="dropdownUnidad">
                                        <div class="list-group" style="min-width: 250px;">
                                            <div class="list-group-item ${tieneUnidad ? 'bg-success' : 'bg-warning'} text-white">
                                                <small><strong>${tieneUnidad ? '✓ Unidades disponibles:' : '⚠ Seleccione una unidad (REQUERIDO):'}</strong></small>
                                            </div>
                                            ${row.producto?.unidades?.map(unidad => {
                                                const factorParaMostrar = (unidad.factor_conversion / factorActual).toFixed(2);
                                                const esActual = unidad.prod_unidad_id === row.prod_unidad_id;
                                                return `
                                                                                                <a href="#" class="list-group-item list-group-item-action cambiar-unidad ${esActual ? 'active' : ''}"
                                                                                                data-prod-unidad-id="${unidad.prod_unidad_id}"
                                                                                                data-factor="${factorParaMostrar}">
                                                                                                    <i class="${unidad.medida.icono} mr-2"></i>
                                                                                                    ${unidad.medida.medida_codigo_unidad} 
                                                                                                    ${esActual ? '<i class="fas fa-check float-right text-success"></i>' : ''}
                                                                                                    <br>
                                                                                                    <small class="text-muted">
                                                                                                        1 ${unidad.medida.medida_codigo_unidad} = ${factorParaMostrar} ${textoUnidad !== 'SIN UNIDAD' ? textoUnidad : 'unidades'}
                                                                                                    </small>
                                                                                                </a>
                                                                                            `;
                                            }).join('') || '<div class="list-group-item text-danger"><small>No hay unidades configuradas para este producto</small></div>'}
                                        </div>
                                    </div>
                                </div>`;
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
                            return `<input type='text' id='TOT_${row.id}' class='form-control form-control-sm rowTotal' style='width:60px;' value='${data}'>`;
                        }
                    },
                    {
                        data: 'id',
                        sortable: false,
                        render: function(data) {
                            return `<input class="check_a" type="checkbox" name="group1" value="${data}"/>`;
                        }
                    },
                    {
                        data: 'id',
                        sortable: false,
                        render: function(data) {
                            return `<input class="check_b" type="checkbox" name="group2" value="${data}"/>`;
                        }
                    }
                ],
                dom: '<"row"<"col-sm-12 col-md-6"B><"col-sm-12 col-md-6"f>>' +
                    '<"row"<"col-sm-12"tr>>' +
                    '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
                order: [
                    [0, 'desc']
                ],
                paging: false,
                searching: false,
                footerCallback: function() {
                    const total = this.api()
                        .column(10)
                        .data()
                        .reduce((a, b) => parseFloat(a) + parseFloat(b), 0);
                    $("#table_total").val(total);
                },
                fnRowCallback: function(nRow, aData) {
                    const factorConversion = aData.producto_unidad ? parseFloat(aData.producto_unidad
                        .factor_conversion) || 1 : 1;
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
                },
                initComplete: function() {
                    // Verificar códigos problemáticos al cargar los datos
                    const detalles = this.api().rows().data().toArray();

                    if (detalles.length === 0) return;

                    const codigosInvalidos = detalles.filter(item => !esCodigoValido(item.cod_prod));
                    const duplicados = detectarCodigosDuplicados(detalles);

                    if (codigosInvalidos.length > 0 || duplicados.length > 0) {
                        let mensajeHtml = '<div class="text-left">';

                        if (codigosInvalidos.length > 0) {
                            const listaInvalidos = codigosInvalidos
                                .slice(0, 10)
                                .map(item =>
                                    `• ${item.des_prod || 'Sin descripción'} <span class="text-muted">(${item.cod_prod || 'vacío'})</span>`
                                )
                                .join('<br>');

                            mensajeHtml += `
                                <p><strong class="text-danger"><i class="fas fa-exclamation-triangle"></i> ${codigosInvalidos.length} producto(s) con código inválido:</strong></p>
                                <div class="alert alert-danger" style="max-height: 150px; overflow-y: auto; font-size: 0.9em;">
                                    ${listaInvalidos}
                                    ${codigosInvalidos.length > 10 ? '<br><em>... y ' + (codigosInvalidos.length - 10) + ' más</em>' : ''}
                                </div>
                            `;
                        }

                        if (duplicados.length > 0) {
                            const totalDuplicados = duplicados.reduce((sum, dup) => sum + dup.cantidad, 0);
                            const listaDuplicados = duplicados
                                .slice(0, 5)
                                .map(dup =>
                                    `• Código "<strong>${dup.codigo}</strong>" (${dup.cantidad} productos)`)
                                .join('<br>');

                            mensajeHtml += `
                                <p><strong class="text-warning"><i class="fas fa-exclamation-triangle"></i> ${totalDuplicados} producto(s) con código duplicado:</strong></p>
                                <div class="alert alert-warning" style="max-height: 100px; overflow-y: auto; font-size: 0.9em;">
                                    ${listaDuplicados}
                                    ${duplicados.length > 5 ? '<br><em>... y ' + (duplicados.length - 5) + ' más</em>' : ''}
                                </div>
                            `;
                        }

                        mensajeHtml += `
                            <div class="alert alert-info mt-2">
                                <strong><i class="fas fa-info-circle"></i> Acción Requerida:</strong><br>
                                <small>
                                    • Los códigos vacíos/duplicados causan que múltiples productos se asocien incorrectamente<br>
                                    • Debes usar <strong>"Regenerar Códigos"</strong> antes de relacionar productos
                                </small>
                            </div>
                        </div>`;

                        Swal.fire({
                            title: '⚠️ Códigos de Proveedor Problemáticos',
                            html: mensajeHtml,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: '<i class="fas fa-sync-alt"></i> Regenerar Códigos Ahora',
                            cancelButtonText: 'Entendido (revisar después)',
                            confirmButtonColor: '#17a2b8',
                            cancelButtonColor: '#6c757d',
                            allowOutsideClick: false
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $('#btn_regenerar_codigos').click();
                            }
                        });
                    }
                }
            });

            // Productos Table (for modal)
            App.tables.productos = $('#buscador_productos').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('productos.buscador') }}",
                    type: "GET",
                    data: function(d) {
                        d.busqueda = $('#busqueda').val();
                    }
                },
                columns: [{
                        data: 'prod_id',
                        name: 'prod_id'
                    },
                    {
                        data: 'prod_nombre',
                        name: 'prod_nombre'
                    },
                    {
                        data: 'unidad',
                        name: 'unidad',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'stock',
                        name: 'stock',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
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

        }

        // Event Handlers Setup
        function setupEventHandlers() {
            // Documentos Table Events
            $('#bListarDoc').click(() => App.tables.documentos.ajax.reload());
            $('#table_documentos tbody').on('click', '.btn-imp-comp', handleImportarComprobante);
            $('#table_documentos tbody').on('click', '.btn_limpiar', handleEliminarItems);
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
                                showAlert('Error', response.message || 'Error al actualizar el producto',
                                    'error');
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
                            data: {
                                prod_id: data.prod_id
                            },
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
                        html: `
                            <div class="text-left">
                                <p>Producto: <strong>${data.des_prod}</strong></p>
                                <p>Unidad actual: <strong>${data?.producto_unidad?.medida?.medida_codigo_unidad ?? 'No disponible'}</strong></p>
                                <p>Nueva unidad: <strong>${$(this).text().trim()}</strong></p>
                                <p>Factor de conversión: 
                                    <input type="number" id="factorInput" class="swal2-input" value="${factor}" min="1" step="1" 
                                    oninput="this.value = Math.max(1, this.value)" style="width: 80px;">
                                </p>
                                <p class="text-info">
                                    <i class="fas fa-info-circle"></i> 
                                    La cantidad se multiplicará por este factor y el precio se dividirá entre él.
                                </p>
                            </div>
                        `,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Confirmar Cambio',
                        cancelButtonText: 'Cancelar',
                        showLoaderOnConfirm: true,
                        preConfirm: () => {
                            const nuevoFactor = parseInt($('#factorInput').val(), 10);
                            if (isNaN(nuevoFactor) || nuevoFactor < 1) {
                                Swal.showValidationMessage(
                                    'El factor debe ser un número entero mayor o igual a 1.');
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
                            }).then(response => {
                                if (!response.success) throw new Error(response.message ||
                                    'Error al cambiar unidad');
                                return response;
                            }).catch(error => {
                                Swal.showValidationMessage(
                                    `Error: ${error.responseJSON?.message || error.statusText || error.message}`
                                );
                            });
                        },
                        allowOutsideClick: () => !Swal.isLoading()
                    }).then((result) => {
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
            $('#buscar').on('click', () => App.tables.productos.ajax.reload());

            $('#busqueda').keydown(function(event) {
                if (event.keyCode === 13) {
                    $('#buscar').trigger('click');
                } else if (event.keyCode === 40) {
                    App.tables.productos.cell(':eq(0)', ':eq(0)').focus();
                    $('#busqueda').blur();
                }
            });

            // Función para obtener la unidad con mayor factor de conversión
            const obtenerUnidadMayorFactor = (unidades) => {
                return unidades.reduce((max, unidad) =>
                    unidad.factor_conversion > max.factor_conversion ? unidad : max,
                    unidades[0]
                );
            };

            // Función para actualizar el producto
            const actualizarProducto = (rowData) => {
                const provId = $.trim($("#fac_cod").val());
                const codProd = $("input#imp_cod").val();

                if (!provId || !codProd) {
                    showToast('Error', 'Faltan datos requeridos (proveedor o código)', 'danger');
                    return Promise.reject('Datos incompletos');
                }

                const unidadMayor = obtenerUnidadMayorFactor(rowData.unidades);

                return $.ajax({
                    url: "{{ url('admin/importar/update_producto') }}",
                    type: "POST",
                    data: {
                        prov_id: provId,
                        cod_prod: codProd,
                        prod_id: rowData.prod_id,
                        prod_unidad_id: unidadMayor.prod_unidad_id,
                        factor: 1
                    },
                    dataType: 'json'
                });
            };

            // Manejador de eventos común para tecla Enter y clic
            const manejarSeleccionProducto = (rowData) => {
                showLoading('Actualizando producto...');

                actualizarProducto(rowData)
                    .then(response => {
                        Swal.close();
                        if (response.success) {
                            showToast('Éxito', response.message, 'success');
                            // Recargar tabla y cerrar modal
                            if (App.tables && App.tables.detalle) {
                                App.tables.detalle.ajax.reload(null, false);
                            }
                            $('#modal-producto').modal('hide');
                            // Forzar el cierre si es necesario
                            $('body').removeClass('modal-open');
                            $('.modal-backdrop').remove();
                        } else {
                            showToast('Error', response.message || 'Error desconocido', 'danger');
                        }
                    })
                    .catch(error => {
                        Swal.close();
                        const errorMsg = error.responseJSON?.message || error.statusText || error.message ||
                            'Error desconocido';
                        showToast('Error', `Hubo un error al actualizar el producto: ${errorMsg}`, 'danger');
                        console.error('Error detallado:', error);
                    });
            };
            // Configuración de eventos
            App.tables.productos
                .on('key', function(e, datatable, key, cell) {
                    if (key === 13) { // Enter
                        const rowData = datatable.row(cell.index().row).data();
                        manejarSeleccionProducto(rowData);
                    }
                    if (key === 27) { // Escape
                        $("#busqueda").focus();
                    }
                })
                .on('click', '.btn-select', function(e) {
                    e.preventDefault();
                    const row = $(this).closest('tr');
                    const rowData = App.tables.productos.row(row).data();
                    manejarSeleccionProducto(rowData);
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
            $('#btn_eliminar').click(handleEliminarItem);
            $('#btn_descuento').click(handleAplicarDescuento);
            $('#btn_flete').click(handleAplicarFlete);
            $('#btn_excluir').click(handleExcluirItems);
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

            const unidadConMayorFactor = product.unidades.reduce((max, unidad) => {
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
            // Validación 1: Verificar que todos los productos tengan unidad asignada
            const detalles = App.tables.detalle.rows().data().toArray();

            if (detalles.length === 0) {
                showAlert('Error', 'No hay productos en el detalle para generar la guía de ingreso', 'error');
                return;
            }

            // Validación de códigos de proveedor inválidos
            const productosCodigoInvalido = detalles.filter(item => !esCodigoValido(item.cod_prod));

            if (productosCodigoInvalido.length > 0) {
                const listaInvalidos = productosCodigoInvalido
                    .map(item =>
                        `• ${item.des_prod || 'Sin descripción'} <span class="text-danger">(Código: ${item.cod_prod || 'vacío'})</span>`
                    )
                    .join('<br>');

                Swal.fire({
                    title: 'Códigos de Proveedor Inválidos',
                    html: `<div class="text-left">
                        <p><strong>Los siguientes productos tienen códigos inválidos:</strong></p>
                        <div class="alert alert-danger mt-2 mb-2" style="max-height: 200px; overflow-y: auto;">
                            ${listaInvalidos}
                        </div>
                        <p class="text-warning">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Los códigos no pueden estar vacíos, ser guiones, o contener solo símbolos.
                        </p>
                        <p class="text-info">
                            <i class="fas fa-info-circle"></i> 
                            Usa el botón <strong>"Regenerar Códigos"</strong> para generar códigos automáticamente.
                        </p>
                    </div>`,
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-sync-alt"></i> Regenerar Códigos',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#17a2b8',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#btn_regenerar_codigos').click();
                    }
                });
                return;
            }

            // Validación de códigos duplicados
            const duplicados = detectarCodigosDuplicados(detalles);

            if (duplicados.length > 0) {
                const listaDuplicados = duplicados
                    .map(dup => {
                        const productos = detalles
                            .filter(item => item.cod_prod === dup.codigo)
                            .map(item => `&nbsp;&nbsp;&nbsp;→ ${item.des_prod || 'Sin descripción'}`)
                            .join('<br>');
                        return `• Código <strong>"${dup.codigo}"</strong> (${dup.cantidad} productos):<br>${productos}`;
                    })
                    .join('<br><br>');

                Swal.fire({
                    title: 'Códigos Duplicados Detectados',
                    html: `<div class="text-left">
                        <p><strong>Los siguientes códigos están duplicados:</strong></p>
                        <div class="alert alert-warning mt-2 mb-2" style="max-height: 250px; overflow-y: auto;">
                            ${listaDuplicados}
                        </div>
                        <p class="text-danger">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Cada producto debe tener un código único del proveedor.
                        </p>
                        <p class="text-info">
                            <i class="fas fa-question-circle"></i> 
                            ¿Deseas continuar de todas formas o prefieres regenerar los códigos?
                        </p>
                    </div>`,
                    icon: 'warning',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-sync-alt"></i> Regenerar Códigos',
                    denyButtonText: '<i class="fas fa-exclamation-triangle"></i> Continuar de todas formas',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#17a2b8',
                    denyButtonColor: '#ffc107',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#btn_regenerar_codigos').click();
                        return;
                    } else if (!result.isDenied) {
                        return; // Canceló
                    }
                    // Si eligió "Continuar de todas formas", sigue con las demás validaciones
                });

                // Si no eligió continuar, salir
                if (duplicados.length > 0) {
                    return;
                }
            }

            // Buscar productos sin unidad asignada
            const productosSinUnidad = detalles.filter(item => {
                const unidad = item.producto_unidad?.medida?.medida_codigo_unidad;
                return !unidad || unidad === 'null' || unidad === '';
            });

            if (productosSinUnidad.length > 0) {
                const listaProductos = productosSinUnidad
                    .map(item => `• ${item.des_prod || 'Producto sin nombre'}`)
                    .join('<br>');

                Swal.fire({
                    title: 'Unidades Requeridas',
                    html: `<div class="text-left">
                        <p><strong>Los siguientes productos NO tienen unidad asignada:</strong></p>
                        <div class="alert alert-warning mt-2 mb-2" style="max-height: 200px; overflow-y: auto;">
                            ${listaProductos}
                        </div>
                        <p class="text-danger">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Debes asignar una unidad a todos los productos antes de crear la guía de ingreso.
                        </p>
                    </div>`,
                    icon: 'warning',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#f39c12'
                });
                return;
            }

            // Validación 2: Verificar que fac_tot y table_total sean iguales (redondeados a 2 decimales)
            const facTot = parseFloat($('#fac_tot').val()) || 0;
            const tableTotal = parseFloat($('#table_total').val()) || 0;

            const facTotRedondeado = Math.round(facTot * 100) / 100;
            const tableTotalRedondeado = Math.round(tableTotal * 100) / 100;

            if (facTotRedondeado !== tableTotalRedondeado) {
                const diferencia = (facTotRedondeado - tableTotalRedondeado).toFixed(2);
                const signo = diferencia > 0 ? '+' : '';

                Swal.fire({
                    title: 'Totales No Coinciden',
                    html: `<div class="text-left">
                        <p><strong>Los totales de la factura no coinciden:</strong></p>
                        <table class="table table-sm table-bordered mt-2 mb-2">
                            <tr>
                                <td><strong>Total Factura:</strong></td>
                                <td class="text-right">S/. ${facTotRedondeado.toFixed(2)}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Productos:</strong></td>
                                <td class="text-right">S/. ${tableTotalRedondeado.toFixed(2)}</td>
                            </tr>
                            <tr class="table-${diferencia > 0 ? 'warning' : 'danger'}">
                                <td><strong>Diferencia:</strong></td>
                                <td class="text-right"><strong>S/. ${signo}${diferencia}</strong></td>
                            </tr>
                        </table>
                        <p class="text-info">
                            <i class="fas fa-info-circle"></i> 
                            ${diferencia > 0 
                                ? 'Usa el botón <strong>"A.Flete"</strong> para distribuir la diferencia.' 
                                : 'Verifica los precios de los productos o aplica un ajuste.'}
                        </p>
                    </div>`,
                    icon: 'warning',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#f39c12'
                });
                return;
            }

            // Si pasa todas las validaciones, mostrar confirmación
            Swal.fire({
                title: 'Generar Guía de Ingreso',
                icon: 'question',
                html: `<div class="text-left">
                    <p><b>¿Confirmas generar la guía de ingreso para esta compra?</b></p>
                    <div class="alert alert-info mt-2">
                        <small>
                            <i class="fas fa-check-circle text-success"></i> ${detalles.length} producto(s) con unidades asignadas<br>
                            <i class="fas fa-check-circle text-success"></i> Total: S/. ${facTotRedondeado.toFixed(2)}
                        </small>
                    </div>
                </div>`,
                showCancelButton: true,
                confirmButtonText: 'Sí, generar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
            }).then((result) => {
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
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post("{{ url('admin/importar/promediar-costos') }}", {
                        idfact: App.idfact,
                        ids: App.idscmb
                    }, function(response) {
                        if (response.success) {
                            App.tables.detalle.ajax.reload();
                            showAlert('¡Éxito!', 'Precios promediados correctamente.', 'success');
                        } else {
                            showAlert('Error', response.message || 'Ocurrió un error al promediar.',
                                'error');
                        }
                    }).fail(function() {
                        showAlert('Error', 'No se pudo conectar al servidor.', 'error');
                    });
                }
            });
        }

        function handleEliminarItem(event) {
            const checkboxSeleccionado = $('.check_a:checked');

            if (checkboxSeleccionado.length === 0) {
                Swal.fire({
                    title: 'Selección requerida',
                    text: 'Por favor seleccione un item para eliminar',
                    icon: 'warning',
                    confirmButtonColor: '#3085d6',
                });
                return;
            }

            Swal.fire({
                title: 'Eliminar Item',
                icon: 'question',
                html: '<b>¿Está seguro que desea eliminar este item?</b>',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
            }).then((result) => {
                if (result.isConfirmed) {
                    const id = checkboxSeleccionado.val();

                    $.ajax({
                        url: "{{ url('admin/importar/eliminar-item') }}",
                        type: 'POST',
                        data: {
                            id: id,
                            idfact: App.idfact,
                            _token: '{{ csrf_token() }}'
                        },
                        beforeSend: function() {
                            Swal.fire({
                                title: 'Procesando',
                                html: 'Eliminando item...',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });
                        },
                        success: function(response) {
                            Swal.close();
                            if (response.success) {
                                showAlert('¡Éxito!', 'Item eliminado correctamente.', 'success');
                                App.tables.detalle.ajax.reload();
                            } else {
                                showAlert('Error', response.message || 'Ocurrió un error al eliminar.',
                                    'error');
                            }
                        },
                        error: function(xhr) {
                            Swal.close();
                            showAlert('Error', 'No se pudo conectar al servidor.', 'error');
                            console.error(xhr.responseText);
                        }
                    });
                }
            });
        }

        function handleAplicarDescuento() {
            // Obtener los IDs seleccionados (checkboxes A) y el ID seleccionado (checkbox B)
            const ids = $('input.check_a:checked').map(function() {
                return parseInt(this.value);
            }).get();

            const idb = $('input.check_b:checked').val();

            // Validaciones básicas
            if (ids.length === 0) {
                showAlert('Error', 'Debe seleccionar al menos un producto para aplicar el descuento', 'error');
                return;
            }

            if (!idb) {
                showAlert('Error', 'Debe seleccionar el producto de bonificación (columna B)', 'error');
                return;
            }

            if (!App.idfact || App.idfact === 0) {
                showAlert('Error', 'No hay una factura seleccionada', 'error');
                return;
            }

            // Obtener la unidad de medida del producto de bonificación
            const rowData = App.tables.detalle.row($('input.check_b:checked').closest('tr')).data();
            const idund = rowData.producto_unidad.medida_id;

            if (!idund) {
                showAlert('Error', 'No se pudo obtener la unidad de medida del producto de bonificación', 'error');
                return;
            }

            // Mostrar confirmación
            Swal.fire({
                title: 'Aplicar Bonificación',
                html: `¿Desea aplicar la bonificación del producto seleccionado a los ${ids.length} productos marcados?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Aplicar',
                cancelButtonText: 'Cancelar',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: "{{ url('admin/importar/aplicar_bonificacion') }}",
                        method: 'POST',
                        data: {
                            ids: ids,
                            idfact: App.idfact,
                            idb: idb,
                            idund: idund,
                            cnt: rowData.cantidad // Usamos la cantidad del producto de bonificación
                        }
                    }).then(response => {
                        if (!response.success) {
                            throw new Error(response.message || 'Error al aplicar la bonificación');
                        }
                        return response;
                    }).catch(error => {
                        Swal.showValidationMessage(
                            `Error: ${error.responseJSON?.message || error.statusText || error.message}`
                        );
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {
                    showToast('Éxito', 'Bonificación aplicada correctamente', 'success');
                    // Recargar la tabla de detalles para ver los cambios
                    App.tables.detalle.ajax.reload();
                }
            });
        }

        function handleAplicarFlete() {
            if (!App.idfact || App.idfact === 0) {
                showAlert('Error', 'No hay una factura seleccionada', 'error');
                return;
            }

            // Calcular la diferencia entre fac_tot y table_total
            const facTot = parseFloat($('#fac_tot').val()) || 0;
            const tableTotal = parseFloat($('#table_total').val()) || 0;
            const diferencia = (facTot - tableTotal).toFixed(2);

            // Mostrar diálogo para ingresar el monto del flete
            Swal.fire({
                title: 'Aplicar Flete/Adicional',
                html: `
                    <div class="form-group">
                        <label for="montoAdicional">Monto del flete/adicional:</label>
                        <input type="number" id="montoAdicional" class="form-control" step="0.01" value="${diferencia}" required>
                        <small class="form-text text-muted">
                            Diferencia: ${facTot.toFixed(2)} - ${tableTotal.toFixed(2)} = ${diferencia}
                            <br>Puede ingresar valores positivos (aumentar) o negativos (disminuir)
                        </small>
                    </div>
                    <div class="form-group">
                        <label for="aplicarATodos">¿Aplicar a todos los productos?</label>
                        <select id="aplicarATodos" class="form-control">
                            <option value="1">Sí, a todos los productos</option>
                            <option value="0">No, solo a los seleccionados (columna A)</option>
                        </select>
                    </div>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Aplicar',
                cancelButtonText: 'Cancelar',
                focusConfirm: false,
                didOpen: () => {
                    // Enfocar el input y seleccionar el valor
                    const input = document.getElementById('montoAdicional');
                    input.focus();
                    input.select();
                },
                preConfirm: () => {
                    const monto = parseFloat($('#montoAdicional').val());
                    const aplicarATodos = $('#aplicarATodos').val() === '1';

                    if (isNaN(monto)) {
                        Swal.showValidationMessage('Por favor ingrese un monto válido');
                        return false;
                    }

                    if (monto === 0) {
                        Swal.showValidationMessage('El monto no puede ser cero');
                        return false;
                    }

                    // Obtener IDs si no se aplica a todos
                    let ids = [];
                    if (!aplicarATodos) {
                        ids = $('input.check_a:checked').map(function() {
                            return parseInt(this.value);
                        }).get();

                        if (ids.length === 0) {
                            Swal.showValidationMessage('Debe seleccionar al menos un producto');
                            return false;
                        }
                    }

                    return {
                        monto,
                        ids,
                        aplicarATodos
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const {
                        monto,
                        ids,
                        aplicarATodos
                    } = result.value;

                    showLoading('Aplicando flete...', 'Por favor espere');

                    $.ajax({
                        url: "{{ url('admin/importar/aplicar_adicionales') }}",
                        method: 'POST',
                        data: {
                            adicional: monto,
                            idfact: App.idfact,
                            ids: aplicarATodos ? [] : ids // Enviar array vacío si es para todos
                        },
                        success: function(response) {
                            Swal.close();
                            if (response.success) {
                                showToast('Éxito', 'Flete/adicional aplicado correctamente', 'success');
                                // Recargar la tabla de detalles para ver los cambios
                                App.tables.detalle.ajax.reload();
                            } else {
                                showAlert('Error', response.message || 'Error al aplicar el flete',
                                    'error');
                            }
                        },
                        error: function(xhr) {
                            Swal.close();
                            showAlert('Error', xhr.responseJSON?.message ||
                                'Error al conectar con el servidor', 'error');
                        }
                    });
                }
            });
        }

        function handleExcluirItems() {
            const ids = $('input.check_a:checked').map(function() {
                return parseInt(this.value);
            }).get();

            if (ids.length === 0) {
                showAlert('Error', 'Debe seleccionar al menos un producto para excluir', 'error');
                return;
            }

            Swal.fire({
                title: 'Excluir Productos',
                html: `¿Desea excluir los ${ids.length} productos seleccionados del cálculo de promedios?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Excluir',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Aquí puedes implementar la lógica para marcar los productos como excluidos
                    showToast('Éxito', 'Productos excluidos correctamente', 'success');
                }
            });
        }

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
                    html: `
                        <div class="text-left">
                            <p><b>¿Estás seguro de cambiar el monto total de la factura?</b></p>
                            <p>Monto actual: <span class="text-primary">${currentTotal}</span></p>
                            <p>Nuevo monto: <span class="text-success">${newTotal}</span></p>
                        </div>`,
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar Cambio',
                    confirmButtonColor: '#3085d6',
                    cancelButtonText: 'Cancelar',
                    cancelButtonColor: '#d33',
                    reverseButtons: true,
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        return $.ajax({
                            url: "{{ url('admin/importar/cambiar_monto') }}",
                            method: 'POST',
                            data: {
                                idfact: App.idfact,
                                total: newTotal
                            }
                        }).then(response => {
                            if (!response.success) throw new Error(response.message ||
                                'Error al actualizar el monto');
                            return response;
                        }).catch(error => {
                            Swal.showValidationMessage(
                                `Error: ${error.statusText || error.responseJSON?.message || error.message}`
                            );
                        });
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                }).then((result) => {
                    if (result.isConfirmed) {
                        showAlert('¡Éxito!', result.value?.message || 'Monto actualizado correctamente', 'success')
                            .then(() => {
                                App.tables.detalle.ajax.reload(null, false);
                                $('#fac_tot').data('current', newTotal);
                            });
                    }
                });
            }
        }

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

            // Obtener el nombre del tipo de documento para mostrar en el mensaje
            const tipoDocumento = $('#codDocIde option:selected').text();

            $btn.prop('disabled', true).text('Procesando...');
            showLoading("Procesando...", `Importando ${tipoDocumento.toLowerCase()}s desde SUNAT...`);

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
                    showAlert("Éxito", `${tipoDocumento}s procesados correctamente.`, "success");
                },
                error: function(xhr) {
                    const errorMsg = xhr.responseJSON?.message ||
                        "Hubo un problema al procesar la solicitud. Inténtelo de nuevo.";
                    showAlert("Error", errorMsg, "error");
                },
                complete: function() {
                    $btn.prop('disabled', false).text('Importar Comprobantes');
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
                html: `<p>Esta acción reemplazará los códigos de proveedor por códigos generados automáticamente basados en la descripción.</p>
                    <p><strong>¿Estás seguro de continuar?</strong></p>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, regenerar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: "{{ url('admin/importar/regenerar-codigos') }}",
                        method: 'POST',
                        data: {
                            idfact: App.idfact
                        }
                    }).then(response => {
                        if (!response.success) {
                            throw new Error(response.message);
                        }
                        return response;
                    }).catch(error => {
                        Swal.showValidationMessage(
                            `Error: ${error.responseJSON?.message || error.statusText || error.message}`
                        );
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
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
            }).then((result) => {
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
                                .then(() => {
                                    App.tables.documentos.ajax.reload();
                                });
                        } else {
                            showAlert('Error', response.message ||
                                'Ocurrió un error al importar el comprobante.', 'error');
                        }
                    }).fail(function() {
                        Swal.close();
                        showAlert('Error', 'No se pudo conectar con el servidor. Inténtalo de nuevo.',
                            'error');
                    });
                }
            });
        }

        function handleEliminarItems(event) {
            const data = App.tables.documentos.row($(this).parents('tr')).data();

            Swal.fire({
                title: 'Eliminar Items',
                icon: 'question',
                html: '<b>¿Está seguro que desea eliminar los item de esta factura?</b>',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('admin/importar/eliminar-items') }}",
                        type: 'POST',
                        data: {
                            idfact: data.id,
                            _token: '{{ csrf_token() }}'
                        },
                        beforeSend: function() {
                            Swal.fire({
                                title: 'Procesando',
                                html: 'Eliminando items...',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });
                        },
                        success: function(response) {
                            Swal.close();
                            if (response.success) {
                                showAlert('¡Éxito!', 'Items eliminado correctamente.', 'success');
                                App.tables.documentos.ajax.reload();
                            } else {
                                showAlert('Error', response.message || 'Ocurrió un error al eliminar.',
                                    'error');
                            }
                        },
                        error: function(xhr) {
                            Swal.close();
                            showAlert('Error', 'No se pudo conectar al servidor.', 'error');
                            console.error(xhr.responseText);
                        }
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
                didOpen: () => Swal.showLoading()
            });
        }
    </script>
@stop
