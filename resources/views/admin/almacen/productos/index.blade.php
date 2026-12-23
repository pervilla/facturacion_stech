@extends('adminlte::page')
@section('title', 'Gestión de Productos')
@section('css')
    <link rel="stylesheet" href="{{ asset('css/admin/global.css') }}">
    <style>
        .select2-container--default .select2-selection--single {
            height: calc(1.8125rem + 2px) !important;
            padding-top: 0.26rem !important;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, .03);
        }

        .bg-lightblue {
            background-color: #3c8dbc !important;
            color: white;
        }

        .unidad-item {
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }

        .unidad-item:last-child {
            border-bottom: none;
        }
    </style>
@stop
@section('content_header')
    <div class="modern-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="dashboard-title">
                    <i class="fas fa-boxes text-white mr-2"></i>
                    Gestión de Productos
                </h1>
                <p class="dashboard-subtitle">Edición y creación de nuevos productos</p>
            </div>
            <div class="header-actions">
                <span class="badge badge-light badge-pill">
                    <i class="fas fa-clock mr-1"></i>
                    Actualizado: {{ date('d/m/Y H:i') }}
                </span>
            </div>
        </div>
    </div>
@stop
@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="modern-card">
                <div class="card-header">
                    <h3 class="card-title">Listado de Productos</h3>
                    <div class="card-tools">
                        <button type="button" id="btn-nuevo-insumo" class="btn btn-sm btn-success mr-2">
                            <i class="fas fa-leaf"></i> Nuevo Insumo
                        </button>
                        <button type="button" id="btn-merge-products" class="btn btn-sm btn-warning mr-2">
                            <i class="fas fa-object-group"></i> Unir Productos
                        </button>
                        <button class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Barra de Filtros -->
                    <div class="mb-3">
                        <div class="form-inline mb-2">
                            <label class="mr-2 small text-muted mb-0" for="filtroTipo">Tipo:</label>
                            <select id="filtroTipo" class="form-control form-control-sm">
                                <option value="producto" selected>Productos terminados</option>
                                <option value="insumo">Insumos</option>
                                <option value="preparacion">Preparaciones</option>
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="btn-group btn-group-sm flex-wrap" role="group">
                            <button type="button" class="btn btn-outline-secondary filter-btn active" data-filter="">
                                <i class="fas fa-list"></i> Todos
                            </button>
                            <button type="button" class="btn btn-outline-danger filter-btn" data-filter="zero_price">
                                <i class="fas fa-dollar-sign"></i> Precio = 0
                            </button>
                            <button type="button" class="btn btn-outline-warning filter-btn"
                                data-filter="price_below_cost">
                                <i class="fas fa-exclamation-triangle"></i> Precio < Costo </button>
                                    <button type="button" class="btn btn-outline-info filter-btn" data-filter="no_stock">
                                        <i class="fas fa-box-open"></i> Sin Stock
                                    </button>
                                    <button type="button" class="btn btn-outline-primary filter-btn"
                                        data-filter="low_stock">
                                        <i class="fas fa-battery-quarter"></i> Stock Bajo
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary filter-btn"
                                        data-filter="inactive">
                                        <i class="fas fa-ban"></i> Inactivos
                                    </button>
                                    <button type="button" class="btn btn-outline-dark filter-btn" data-filter="no_units">
                                        <i class="fas fa-ruler"></i> Sin Unidades
                                    </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="lista_productos" class="table table-hover table-striped">
                            <thead class="bg-lightblue">
                                <tr>
                                    <th width="5%">Código</th>
                                    <th width="22%">Producto</th>
                                    <th width="10%">Tipo</th>
                                    <th width="13%">Categoría</th>
                                    <th width="18%">Unidades/Precios</th>
                                    <th width="12%">Stock</th>
                                    <th width="10%">Estado</th>
                                    <th width="10%">Acciones</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="modern-card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-edit"></i>
                        <span id="form-title">Nuevo Producto</span>
                    </h3>
                </div>
                <form id="frm_producto" class="modern-form">
                    <div class="card-body">
                        <input type="hidden" name="prod_id" id="prod_id">

                        <div class="form-group">
                            <label for="descripcion">Descripción</label>
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-cubes"></i></span>
                                </div>
                                <input type="text" class="form-control" name="descripcion" id="descripcion"
                                    placeholder="Nombre del producto" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="categoria">Categoría</label>
                            <div class="input-group input-group-sm">
                                <select class="form-control form-control-sm select2" name="categoria" id="categoria"
                                    required>
                                    <option value="">Seleccione una categoría...</option>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->cat_id }}">{{ $categoria->cat_nombre }}</option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-success btn-sm" id="btn-nueva-categoria"
                                        title="Nueva Categoría">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <style>
                            /* Ajustar el ancho del contenedor Select2 */
                            #categoria+.select2-container {
                                width: calc(100% - 40px) !important;
                            }
                        </style>

                        <div class="form-group">
                            <label for="prod_padre_id">Producto modelo (Nivel 2)</label>
                            <select class="form-control form-control-sm select2" name="prod_padre_id" id="prod_padre_id">
                                <option value="">Sin modelo (producto independiente / modelo)</option>
                                @foreach ($padres as $padre)
                                    <option value="{{ $padre->prod_id }}" data-categoria="{{ $padre->prod_categoria_id }}">
                                        {{ $padre->prod_nombre }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">Se muestran los modelos de la categoría seleccionada. Si es una presentación de un modelo, selecciónalo aquí.</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="presentacion">Presentación / Tamaño</label>
                                    <input type="text" class="form-control form-control-sm" name="presentacion"
                                        id="presentacion" placeholder="Ej: Ø 18, Porción, 1/4 Kilo">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="orden">Orden POS</label>
                                    <input type="number" class="form-control form-control-sm" name="orden"
                                        id="orden" min="0" value="0">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="stock">Stock</label>
                                    <input type="number" class="form-control form-control-sm" name="stock"
                                        id="stock" min="0" value="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="minimo">Mínimo</label>
                                    <input type="number" class="form-control form-control-sm" name="minimo"
                                        id="minimo" min="0" value="0" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="estado">Estado</label>
                            <select class="form-control form-control-sm" name="estado" id="estado" required>
                                <option value="1">Habilitado</option>
                                <option value="0">Deshabilitado</option>
                            </select>
                        </div>

                        <div class="form-group form-check">
                            <input type="checkbox" class="form-check-input" name="es_insumo" id="es_insumo">
                            <label class="form-check-label" for="es_insumo">Es insumo</label>
                        </div>

                        <div class="form-group form-check">
                            <input type="checkbox" class="form-check-input" name="es_preparacion" id="es_preparacion">
                            <label class="form-check-label" for="es_preparacion">Es preparación (semi-elaborado)</label>
                        </div>

                        <div class="form-group form-check" id="wrap_maneja_stock" style="display:none;">
                            <input type="hidden" name="maneja_stock" value="0">
                            <input type="checkbox" class="form-check-input" name="maneja_stock" id="maneja_stock" value="1" checked>
                            <label class="form-check-label" for="maneja_stock">Maneja stock (se produce por lote)</label>
                        </div>

                        <div class="form-group form-check">
                            <input type="checkbox" class="form-check-input" name="venta_rapida" id="venta_rapida">
                            <label class="form-check-label" for="venta_rapida">Venta rápida</label>
                        </div>

                        <div class="modern-card card-primary card-outline mt-3">
                            <div class="card-header">
                                <h3 class="card-title">Unidades y Precios</h3>
                                <div class="card-tools">
                                    <button type="button" id="agregar-unidad" class="btn btn-sm btn-success">
                                        <i class="fas fa-plus"></i> Agregar
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-2" id="unidades-container">
                                <!-- Unidades se agregarán aquí dinámicamente -->
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="button" id="nuevo" class="btn btn-sm btn-default">
                            <i class="fas fa-plus-circle"></i> Nuevo
                        </button>
                        <button type="button" id="guardar" class="btn btn-sm btn-primary float-right">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Nuevo Insumo rápido -->
    <div class="modal fade" id="modalNuevoInsumo" tabindex="-1" role="dialog" aria-labelledby="modalNuevoInsumoLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h5 class="modal-title" id="modalNuevoInsumoLabel">
                        <i class="fas fa-leaf"></i> Nuevo Insumo
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="form-nuevo-insumo">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="ins_nombre">Nombre del insumo</label>
                            <input type="text" name="nombre" id="ins_nombre" class="form-control form-control-sm"
                                placeholder="Ej: Harina de trigo" required>
                        </div>
                        <div class="form-group">
                            <label for="ins_tipo">Tipo</label>
                            <select name="tipo" id="ins_tipo" class="form-control form-control-sm">
                                <option value="insumo" selected>Insumo (materia prima)</option>
                                <option value="preparacion">Preparación (semi-elaborado)</option>
                            </select>
                        </div>
                        <div class="form-check mb-2" id="ins_maneja_wrap" style="display:none;">
                            <input type="hidden" name="maneja_stock" value="0">
                            <input type="checkbox" name="maneja_stock" id="ins_maneja_stock" class="form-check-input" value="1" checked>
                            <label class="form-check-label" for="ins_maneja_stock">Maneja stock (producir por lote)</label>
                        </div>
                        <div class="form-group">
                            <label for="ins_categoria">Categoría</label>
                            <select name="categoria_id" id="ins_categoria" class="form-control form-control-sm" required>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->cat_id }}">{{ $categoria->cat_nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ins_medida_base">Unidad base (se usa en recetas)</label>
                                    <select name="medida_base_id" id="ins_medida_base" class="form-control form-control-sm" required>
                                        @foreach ($medidas as $medida)
                                            <option value="{{ $medida->medida_id }}"
                                                {{ $medida->medida_codigo_unidad === 'GRM' ? 'selected' : '' }}>
                                                {{ $medida->medida_codigo_unidad }} - {{ $medida->medida_nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6" id="ins_compra_col">
                                <div class="form-group">
                                    <label for="ins_medida_compra">Presentación de compra</label>
                                    <select name="medida_compra_id" id="ins_medida_compra" class="form-control form-control-sm" required>
                                        @foreach ($medidas as $medida)
                                            <option value="{{ $medida->medida_id }}"
                                                {{ $medida->medida_codigo_unidad === 'BG' ? 'selected' : '' }}>
                                                {{ $medida->medida_codigo_unidad }} - {{ $medida->medida_nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info py-2 small" id="ins_prep_note" style="display:none;">
                            Las preparaciones se producen con su propia receta. El costo se calculará automáticamente al producirlas.
                        </div>
                        <div class="row" id="ins_compra_row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ins_factor">Contenido (unidad base)</label>
                                    <input type="number" name="factor" id="ins_factor" class="form-control form-control-sm"
                                        step="0.0001" min="0.0001" value="1" required>
                                    <small class="text-muted">Ej: bolsa de 50 kg = 50000 g</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ins_costo">Costo de la presentación</label>
                                    <input type="number" name="costo_presentacion" id="ins_costo" class="form-control form-control-sm"
                                        step="0.0001" min="0" value="0" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ins_rendimiento">Rendimiento</label>
                                    <input type="number" name="rendimiento" id="ins_rendimiento" class="form-control form-control-sm"
                                        step="0.0001" min="0.0001" max="1000" value="1">
                                    <small class="text-muted">Ej: 0.85 = 85% aprovechable</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ins_costo_base">Costo por unidad base</label>
                                    <input type="text" id="ins_costo_base" class="form-control form-control-sm" readonly value="0.000000">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ins_almacen">Almacén</label>
                                    <select name="almacen_id" id="ins_almacen" class="form-control form-control-sm">
                                        @foreach ($almacenes as $almacen)
                                            <option value="{{ $almacen->alm_id }}">{{ $almacen->alm_nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ins_stock">Stock inicial (unidad base)</label>
                                    <input type="number" name="stock_inicial" id="ins_stock" class="form-control form-control-sm"
                                        step="0.0001" min="0" value="0">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fas fa-save"></i> Guardar insumo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop



@section('plugins.Datatables', true)
@section('plugins.Select2', true)
@section('plugins.Toastr', true)
@section('plugins.Sweetalert2', true)

@section('js')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // Inicializar select2
            $('.select2').select2({
                width: '100%',
                placeholder: "Seleccione una opción",
                allowClear: true
            });

            const modelosPadres = @json($padres_json);

            function filtrarModelosPorCategoria(categoriaId, seleccionado) {
                const select = $('#prod_padre_id');
                const valorActual = seleccionado !== undefined && seleccionado !== null
                    ? String(seleccionado)
                    : String(select.val() || '');

                select.empty();
                select.append(new Option('Sin modelo (producto independiente / modelo)', ''));

                modelosPadres.forEach(function(modelo) {
                    if (!categoriaId || String(modelo.categoria) === String(categoriaId)) {
                        const opcion = new Option(modelo.nombre, modelo.id);
                        $(opcion).attr('data-categoria', modelo.categoria);
                        select.append(opcion);
                    }
                });

                const existe = select.find('option').filter(function() {
                    return String($(this).val()) === valorActual;
                }).length > 0;

                select.val(existe ? valorActual : '').trigger('change');
            }

            $('#categoria').on('change', function() {
                filtrarModelosPorCategoria($(this).val());
            });

            $('#prod_padre_id').on('change', function() {
                const categoriaPadre = $(this).find('option:selected').data('categoria');
                if (categoriaPadre && !$('#categoria').val()) {
                    $('#categoria').val(String(categoriaPadre)).trigger('change');
                }
            });

            // Variable para almacenar el filtro actual
            let currentFilter = '';

            // Configuración de DataTable
            window.dtable = $('#lista_productos').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ url('admin/productos/list') }}",
                    type: "POST",
                    data: function(d) {
                        d.filter = currentFilter;
                        d.tipo = $('#filtroTipo').val();
                    }
                },
                columns: [{
                        data: 'prod_codigo',
                        name: 'prod_codigo',
                        className: 'text-center'
                    },
                    {
                        data: 'producto_display',
                        name: 'prod_nombre'
                    },
                    {
                        data: 'tipo',
                        name: 'tipo',
                        className: 'text-center'
                    },
                    {
                        data: 'categoria',
                        name: 'categoria'
                    },
                    {
                        data: 'unidades_formateadas',
                        name: 'unidades_formateadas',
                        render: function(data) {
                            return data || '<span class="text-muted">Sin unidades</span>';
                        }
                    },
                    {
                        data: 'stock_formateado',
                        name: 'stock_formateado',
                        className: 'text-center',
                        render: function(data) {
                            return data || '<span class="text-muted">Sin stock</span>';
                        }
                    },
                    {
                        data: 'estado_formateado',
                        name: 'estado_formateado',
                        className: 'text-center'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    }
                ],
                order: [
                    [1, 'asc']
                ],
                dom: '<"top"<"float-left"l><"float-right"f>><"table-responsive"rt><"bottom"ip>',
                initComplete: function() {
                    // Inicializar tooltips
                    $('[data-toggle="tooltip"]').tooltip();
                }
            });

            // Manejador de filtros
            $('.filter-btn').click(function() {
                $('.filter-btn').removeClass('active');
                $(this).addClass('active');
                currentFilter = $(this).data('filter');
                dtable.ajax.reload();
            });

            $('#filtroTipo').on('change', function() {
                dtable.ajax.reload();
            });

            // Contador para unidades
            let unidadCounter = 0;

            // Función para agregar una nueva unidad
            function agregarUnidad(unidad = null) {
                const unidadId = unidad ? unidad.medida_id : '';
                const precio = unidad ? unidad.precio : '0.00';
                const costo = unidad ? unidad.costo : '0.00';
                const factor = unidad ? unidad.factor_conversion : '1';
                const prodUnidadId = unidad ? unidad.prod_unidad_id : '';

                const unidadHtml = `
        <div class="unidad-item" data-counter="${unidadCounter}">
            <input type="hidden" name="unidades[${unidadCounter}][prod_unidad_id]" value="${prodUnidadId}">
            
            <div class="row">
                <div class="col-md-5">
                    <div class="form-group">
                        <label>Unidad de Medida</label>
                        <select name="unidades[${unidadCounter}][medida_id]" class="form-control form-control-sm select2-medida" required>
                            <option value="">Seleccione...</option>
                            @foreach ($medidas as $medida)
                                <option value="{{ $medida->medida_id }}" ${unidadId == {{ $medida->medida_id }} ? 'selected' : ''}>
                                    {{ $medida->medida_codigo_unidad }} - {{ $medida->medida_nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Factor</label>
                        <input type="number" name="unidades[${unidadCounter}][factor_conversion]" 
                               class="form-control form-control-sm" min="1" step="1" 
                               value="${factor}" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Costo</label>
                        <input type="number" name="unidades[${unidadCounter}][costo]" 
                               class="form-control form-control-sm costo" min="0" step="0.01" 
                               value="${costo}" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Precio</label>
                        <input type="number" name="unidades[${unidadCounter}][precio]" 
                               class="form-control form-control-sm precio" min="0" step="0.01" 
                               value="${precio}" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Margen %</label>
                        <div class="input-group input-group-sm">
                            <input type="number" class="form-control form-control-sm margen" 
                                   readonly value="0">
                            <div class="input-group-append">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-sm btn-danger btn-eliminar-unidad mt-4">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="progress progress-xs mb-0">
                        <div class="progress-bar bg-success progress-bar-striped margen-bar" 
                             role="progressbar" style="width: 0%"></div>
                    </div>
                    <small class="text-muted margen-text">Margen: 0% (S/.0.00)</small>
                </div>
            </div>
        </div>`;

                $('#unidades-container').append(unidadHtml);

                // Inicializar select2 para esta unidad
                $(`[name="unidades[${unidadCounter}][medida_id]"]`).select2({
                    width: '100%',
                    placeholder: "Seleccione una unidad",
                    allowClear: true
                });

                // Calcular margen inicial
                calcularMargen(unidadCounter);

                unidadCounter++;
            }

            // Calcular margen de ganancia
            function calcularMargen(counter) {
                const costo = parseFloat($(`[name="unidades[${counter}][costo]"]`).val()) || 0;
                const precio = parseFloat($(`[name="unidades[${counter}][precio]"]`).val()) || 0;

                let margen = 0;
                let ganancia = 0;

                if (costo > 0) {
                    ganancia = precio - costo;
                    margen = (ganancia / costo) * 100;
                }

                // Actualizar campos
                $(`[name="unidades[${counter}][margen]"]`).val(margen.toFixed(2));
                $(`.unidad-item[data-counter="${counter}"] .margen`).val(margen.toFixed(2));
                $(`.unidad-item[data-counter="${counter}"] .margen-bar`).css('width', `${Math.min(margen, 100)}%`);

                // Colores según margen
                if (margen < 20) {
                    $(`.unidad-item[data-counter="${counter}"] .margen-bar`).removeClass('bg-success bg-warning')
                        .addClass('bg-danger');
                } else if (margen < 40) {
                    $(`.unidad-item[data-counter="${counter}"] .margen-bar`).removeClass('bg-success bg-danger')
                        .addClass('bg-warning');
                } else {
                    $(`.unidad-item[data-counter="${counter}"] .margen-bar`).removeClass('bg-warning bg-danger')
                        .addClass('bg-success');
                }

                $(`.unidad-item[data-counter="${counter}"] .margen-text`).text(
                    `Margen: ${margen.toFixed(2)}% (S/.${ganancia.toFixed(2)})`
                );
            }

            // Calcular precio basado en margen deseado
            function calcularPrecioDesdeMargen(counter) {
                const costo = parseFloat($(`[name="unidades[${counter}][costo]"]`).val()) || 0;
                const margenDeseado = parseFloat($(`[name="unidades[${counter}][margen]"]`).val()) || 0;

                if (costo > 0 && margenDeseado >= 0) {
                    const precio = costo * (1 + (margenDeseado / 100));
                    $(`[name="unidades[${counter}][precio]"]`).val(precio.toFixed(2));
                    calcularMargen(counter);
                }
            }

            // Eventos para calcular márgenes en tiempo real
            $(document).on('change keyup', '.costo, .precio', function() {
                const counter = $(this).closest('.unidad-item').data('counter');
                calcularMargen(counter);
            });

            // Evento para agregar nueva unidad
            $('#agregar-unidad').click(function() {
                agregarUnidad();
            });

            // Evento para eliminar unidad
            $(document).on('click', '.btn-eliminar-unidad', function() {
                $(this).closest('.unidad-item').remove();
            });

            // Botón Nuevo
            $('#nuevo').click(function() {
                $('#form-title').text('Nuevo Producto');
                $('#frm_producto')[0].reset();
                $('#unidades-container').empty();
                $('.form-control').prop('disabled', false);
                $('#prod_id').val('');
                $('#categoria').val('').trigger('change');
                filtrarModelosPorCategoria('', '');
                $('#presentacion').val('');
                $('#orden').val(0);
                $('#wrap_maneja_stock').hide();
                unidadCounter = 0;
            });

            // Editar producto
            $('#lista_productos tbody').on('click', '.btn-edit', function() {
                var data = dtable.row($(this).parents('tr')).data();
                console.log(data);
                $('#form-title').text('Editar Producto: ' + data.prod_nombre);
                $('.form-control').prop('disabled', false);

                $('#prod_id').val(data.prod_id).prop('disabled', true);
                $('#codigo').val(data.prod_codigo);
                $('#descripcion').val(data.prod_nombre);
                $('#categoria').val(data.prod_categoria_id).trigger('change');
                $('#stock').val(data.prod_stock ? data.prod_stock : 0);
                $('#minimo').val(data.prod_cantidad_minima ? data.prod_cantidad_minima : 0);
                $('#estado').val(data.prod_estado);
                $('#es_insumo').prop('checked', data.prod_es_insumo == 1);
                $('#es_preparacion').prop('checked', data.prod_es_preparacion == 1);
                $('#maneja_stock').prop('checked', data.prod_maneja_stock != 0);
                $('#wrap_maneja_stock').toggle(data.prod_es_preparacion == 1);
                $('#venta_rapida').prop('checked', data.prod_venta_rapida == 1);
                filtrarModelosPorCategoria(data.prod_categoria_id, data.prod_padre_id || '');
                $('#prod_padre_id').trigger('change');
                $('#presentacion').val(data.prod_presentacion || '');
                $('#orden').val(data.prod_orden || 0);

                // Limpiar unidades
                $('#unidades-container').empty();
                unidadCounter = 0;

                // Cargar unidades del producto
                $.ajax({
                    url: "{{ url('admin/productos/unidades') }}",
                    method: 'POST',
                    data: {
                        prod_id: data.prod_id
                    },
                    success: function(response) {
                        response.forEach(function(unidad) {
                            agregarUnidad(unidad);
                        });
                    }
                });
            });

            $('#es_preparacion').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#es_insumo').prop('checked', true);
                }
                $('#wrap_maneja_stock').toggle($(this).is(':checked'));
            });

            // Guardar producto
            $('#guardar').click(function() {
                // Validar formulario
                if (!$('#descripcion').val()) {
                    toastr.error('La descripción del producto es requerida');
                    return;
                }

                if (!$('#categoria').val()) {
                    toastr.error('Debe seleccionar una categoría');
                    return;
                }

                // Validar que todas las unidades tengan medida seleccionada
                let unidadesValidas = true;
                $('.select2-medida').each(function() {
                    if (!$(this).val()) {
                        unidadesValidas = false;
                        return false;
                    }
                });

                if (!unidadesValidas) {
                    toastr.error('Todas las unidades deben tener una medida seleccionada');
                    return;
                }

                // Habilitar el campo prod_id temporalmente para el envío
                $('#prod_id').prop('disabled', false);

                const formData = new FormData($('#frm_producto')[0]);

                $.ajax({
                    url: "{{ url('admin/productos/store') }}",
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    beforeSend: function() {
                        $('#guardar').prop('disabled', true).html(
                            '<i class="fas fa-spinner fa-spin"></i> Guardando...');
                    },
                    success: function(response) {
                        if (response.success) {
                            toastr.success('Producto guardado correctamente');
                            dtable.ajax.reload(null,
                                false); // false = mantener la página actual
                            $('#nuevo').click(); // Limpiar formulario
                        } else {
                            toastr.error(response.message || 'Error al guardar el producto');
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = 'Error en la conexión';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            errorMsg = '';
                            $.each(xhr.responseJSON.errors, function(key, value) {
                                errorMsg += value + '<br>';
                            });
                        }
                        toastr.error(errorMsg);
                    },
                    complete: function() {
                        $('#guardar').prop('disabled', false).html(
                            '<i class="fas fa-save"></i> Guardar');
                        $('#prod_id').prop('disabled', true);
                    }
                });
            });

            // Eliminar producto
            $('#lista_productos tbody').on('click', '.btn-delete', function() {
                var data = dtable.row($(this).parents('tr')).data();

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: `Vas a eliminar el producto "${data.prod_nombre}"`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('admin/productos/delete') }}",
                            method: 'POST',
                            data: {
                                prod_id: data.prod_id
                            },
                            success: function(response) {
                                if (response.success) {
                                    toastr.success('Producto eliminado correctamente');
                                    dtable.ajax.reload(null,
                                        false); // false = mantener la página actual
                                } else {
                                    toastr.error(response.message ||
                                        'Error al eliminar el producto');
                                }
                            },
                            error: function() {
                                toastr.error('Error en la conexión');
                            }
                        });
                    }
                });
            });

            // ============================================
            // NUEVO INSUMO (formulario rápido)
            // ============================================
            function calcularCostoBaseInsumo() {
                const factor = parseFloat($('#ins_factor').val()) || 0;
                const costo = parseFloat($('#ins_costo').val()) || 0;
                const rendimiento = parseFloat($('#ins_rendimiento').val()) || 1;
                const base = factor > 0 ? (costo / (factor * rendimiento)) : 0;
                $('#ins_costo_base').val(base.toFixed(6));
            }

            $('#ins_factor, #ins_costo, #ins_rendimiento').on('input change', calcularCostoBaseInsumo);

            function actualizarTipoInsumoModal() {
                const esPrep = $('#ins_tipo').val() === 'preparacion';
                $('#ins_maneja_wrap').toggle(esPrep);
                $('#ins_compra_col, #ins_compra_row').toggle(!esPrep);
                $('#ins_prep_note').toggle(esPrep);
                $('#ins_compra_col select, #ins_compra_row input').prop('disabled', esPrep);

                const codigoDefault = esPrep ? 'NIU' : 'GRM';
                $('#ins_medida_base option').each(function() {
                    if ($(this).text().indexOf(codigoDefault) !== -1) {
                        $('#ins_medida_base').val($(this).val());
                        return false;
                    }
                });

                $('#modalNuevoInsumo .modal-title').html(esPrep
                    ? '<i class="fas fa-mortar-pestle"></i> Nueva Preparación'
                    : '<i class="fas fa-leaf"></i> Nuevo Insumo');
                $('#form-nuevo-insumo button[type="submit"]').html(esPrep
                    ? '<i class="fas fa-save"></i> Guardar preparación'
                    : '<i class="fas fa-save"></i> Guardar insumo');
            }

            $('#ins_tipo').on('change', actualizarTipoInsumoModal);

            $('#btn-nuevo-insumo').click(function() {
                $('#form-nuevo-insumo')[0].reset();
                $('#ins_categoria option').each(function() {
                    if ($(this).text().toLowerCase().indexOf('insumo') !== -1) {
                        $('#ins_categoria').val($(this).val());
                        return false;
                    }
                });
                actualizarTipoInsumoModal();
                calcularCostoBaseInsumo();
                $('#modalNuevoInsumo').modal('show');
            });

            $('#form-nuevo-insumo').submit(function(e) {
                e.preventDefault();
                const $btn = $(this).find('button[type="submit"]');
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando...');

                $.post("{{ route('productos.insumo-rapido') }}", $(this).serialize())
                    .done(function(res) {
                        if (res.success) {
                            toastr.success(res.message || 'Insumo creado');
                            $('#modalNuevoInsumo').modal('hide');
                            $('#filtroTipo').val(res.tipo || 'insumo');
                            dtable.ajax.reload(null, false);
                        } else {
                            toastr.error(res.message || 'Error al crear el insumo');
                        }
                    })
                    .fail(function(xhr) {
                        let msg = 'Error al crear el insumo';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        toastr.error(msg);
                    })
                    .always(function() {
                        $btn.prop('disabled', false);
                        actualizarTipoInsumoModal();
                    });
            });
        });

        // ============================================
        // FUNCIONALIDAD DE UNIÓN DE PRODUCTOS
        // ============================================

        let mainProductId = null;
        let secondaryProductIds = [];
        let currentSearchMode = null; // 'main' o 'secondary'

        // Abrir modal de unión
        $('#btn-merge-products').click(function() {
            mainProductId = null;
            secondaryProductIds = [];
            $('#main-product-info').hide();
            $('#secondary-products-list').html(
                '<p class="text-muted text-center">No hay productos seleccionados</p>');
            $('#merge-preview').hide();
            $('#btn-confirm-merge').hide().prop('disabled', false)
                .html('<i class="fas fa-check"></i> Confirmar Unión');
            $('#btn-preview-merge').prop('disabled', false)
                .html('<i class="fas fa-eye"></i> Ver Preview');
            $('#search-main-product').val('');
            $('#search-secondary-product').val('');
            $('#modal-merge-products').modal('show');
        });

        // Buscar producto principal - Click en botón
        $(document).on('click', '#btn-search-main', function(e) {
            e.preventDefault();
            const query = $('#search-main-product').val();
            if (query.length >= 2) {
                currentSearchMode = 'main';
                searchProducts(query);
            } else {
                toastr.warning('Ingrese al menos 2 caracteres para buscar');
            }
        });

        // Buscar producto principal - Enter en input
        $(document).on('keypress', '#search-main-product', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                const query = $(this).val();
                if (query.length >= 2) {
                    currentSearchMode = 'main';
                    searchProducts(query);
                } else {
                    toastr.warning('Ingrese al menos 2 caracteres para buscar');
                }
            }
        });

        // Buscar producto secundario - Click en botón
        $(document).on('click', '#btn-search-secondary', function(e) {
            e.preventDefault();
            const query = $('#search-secondary-product').val();
            if (query.length >= 2) {
                currentSearchMode = 'secondary';
                searchProducts(query);
            } else {
                toastr.warning('Ingrese al menos 2 caracteres para buscar');
            }
        });

        // Buscar producto secundario - Enter en input
        $(document).on('keypress', '#search-secondary-product', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                const query = $(this).val();
                if (query.length >= 2) {
                    currentSearchMode = 'secondary';
                    searchProducts(query);
                } else {
                    toastr.warning('Ingrese al menos 2 caracteres para buscar');
                }
            }
        });

        // Función para buscar productos
        function searchProducts(query) {
            $.ajax({
                url: "{{ url('admin/productos/search-for-merge') }}",
                method: 'GET',
                data: {
                    q: query
                },
                success: function(response) {
                    if (response.success && response.data && response.data.length > 0) {
                        showSearchResults(response.data);
                    } else {
                        toastr.info('No se encontraron productos');
                    }
                },
                error: function(xhr) {
                    toastr.error('Error al buscar productos: ' + (xhr.responseJSON?.message ||
                        'Error desconocido'));
                }
            });
        }

        // Mostrar resultados de búsqueda
        function showSearchResults(products) {
            const tbody = $('#search-products-table tbody');
            tbody.empty();

            products.forEach(function(product) {
                const unidades = product.unidades ? product.unidades.map(u =>
                    `${u.medida_nombre}: S/.${u.precio}`
                ).join('<br>') : 'Sin unidades';

                const stock = product.stock ? product.stock.map(s =>
                    `${s.almacen}: ${s.saldo}`
                ).join('<br>') : 'Sin stock';

                const row = `
                    <tr>
                        <td>${product.prod_codigo || 'N/A'}</td>
                        <td>${product.prod_nombre}</td>
                        <td>${unidades}</td>
                        <td>${stock}</td>
                        <td>
                            <button class="btn btn-sm btn-primary btn-select-product" 
                                    data-id="${product.prod_id}"
                                    data-name="${product.prod_nombre}"
                                    data-code="${product.prod_codigo || 'N/A'}">
                                <i class="fas fa-check"></i> Seleccionar
                            </button>
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });

            $('#modal-search-products').modal('show');
        }

        // Seleccionar producto de la búsqueda
        $(document).on('click', '.btn-select-product', function() {
            const productId = $(this).data('id');
            const productName = $(this).data('name');
            const productCode = $(this).data('code');

            if (currentSearchMode === 'main') {
                selectMainProduct(productId, productName, productCode);
            } else if (currentSearchMode === 'secondary') {
                addSecondaryProduct(productId, productName, productCode);
            }

            $('#modal-search-products').modal('hide');
        });

        // Seleccionar producto principal
        function selectMainProduct(id, name, code) {
            // Validar que no esté en la lista de secundarios
            if (secondaryProductIds.includes(id)) {
                toastr.error('Este producto ya está en la lista de productos secundarios');
                return;
            }

            mainProductId = id;
            $('#main-product-name').text(name);
            $('#main-product-code').text(code);
            $('#main-product-id').text(id);
            $('#main-product-info').show();
            $('#merge-preview').hide();
            $('#btn-confirm-merge').hide();
            toastr.success('Producto principal seleccionado');
        }

        // Agregar producto secundario
        function addSecondaryProduct(id, name, code) {
            // Validar que no sea el producto principal
            if (id === mainProductId) {
                toastr.error('Este producto es el producto principal');
                return;
            }

            // Validar que no esté ya en la lista
            if (secondaryProductIds.includes(id)) {
                toastr.warning('Este producto ya está en la lista');
                return;
            }

            secondaryProductIds.push(id);
            updateSecondaryProductsList();
            $('#merge-preview').hide();
            $('#btn-confirm-merge').hide();
            toastr.success('Producto agregado a la lista');
        }

        // Actualizar lista de productos secundarios
        function updateSecondaryProductsList() {
            const container = $('#secondary-products-list');

            if (secondaryProductIds.length === 0) {
                container.html('<p class="text-muted text-center">No hay productos seleccionados</p>');
                return;
            }

            let html = '<div class="list-group">';
            secondaryProductIds.forEach(function(id, index) {
                html += `
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fas fa-box"></i> 
                            Producto ID: ${id}
                        </span>
                        <button class="btn btn-sm btn-danger btn-remove-secondary" data-id="${id}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            });
            html += '</div>';
            container.html(html);
        }

        // Remover producto secundario
        $(document).on('click', '.btn-remove-secondary', function() {
            const id = $(this).data('id');
            secondaryProductIds = secondaryProductIds.filter(pid => pid !== id);
            updateSecondaryProductsList();
            $('#merge-preview').hide();
            $('#btn-confirm-merge').hide();
        });

        // Ver preview de la unión
        $(document).on('click', '#btn-preview-merge', function() {
            if (!mainProductId) {
                toastr.error('Debe seleccionar un producto principal');
                return;
            }

            if (secondaryProductIds.length === 0) {
                toastr.error('Debe agregar al menos un producto secundario');
                return;
            }

            $.ajax({
                url: "{{ url('admin/productos/merge-preview') }}",
                method: 'POST',
                data: {
                    main_product_id: mainProductId,
                    secondary_product_ids: secondaryProductIds
                },
                beforeSend: function() {
                    $('#btn-preview-merge').prop('disabled', true)
                        .html('<i class="fas fa-spinner fa-spin"></i> Cargando...');
                },
                success: function(response) {
                    if (response.success) {
                        displayPreview(response);
                        $('#merge-preview').show();
                        $('#btn-confirm-merge').show();
                        toastr.success('Preview generado correctamente');
                    } else {
                        toastr.error(response.message || 'Error al generar preview');
                    }
                },
                error: function(xhr) {
                    toastr.error('Error al generar preview: ' + (xhr.responseJSON?.message ||
                        'Error desconocido'));
                },
                complete: function() {
                    $('#btn-preview-merge').prop('disabled', false)
                        .html('<i class="fas fa-eye"></i> Ver Preview');
                }
            });
        });

        // Mostrar preview
        function displayPreview(data) {
            // Mostrar unidades consolidadas
            const unitsBody = $('#preview-units-body');
            unitsBody.empty();

            if (data.unidades_preview && data.unidades_preview.length > 0) {
                data.unidades_preview.forEach(function(unidad) {
                    const origenClass = unidad.origen === 'Principal' ? 'badge-primary' :
                        unidad.origen === 'Consolidado' ? 'badge-warning' : 'badge-secondary';

                    const row = `
                        <tr>
                            <td>${unidad.medida_nombre}</td>
                            <td>${unidad.factor_conversion}</td>
                            <td>S/. ${parseFloat(unidad.precio).toFixed(2)}</td>
                            <td>S/. ${parseFloat(unidad.costo).toFixed(2)}</td>
                            <td><span class="badge ${origenClass}">${unidad.origen}</span></td>
                        </tr>
                    `;
                    unitsBody.append(row);
                });
            } else {
                unitsBody.append('<tr><td colspan="5" class="text-center text-muted">Sin unidades</td></tr>');
            }

            // Mostrar stock consolidado
            const stockBody = $('#preview-stock-body');
            stockBody.empty();

            if (data.stock_preview && data.stock_preview.length > 0) {
                data.stock_preview.forEach(function(stock) {
                    const saldoClass = stock.saldo < 0 ? 'text-danger' :
                        stock.saldo === 0 ? 'text-warning' : 'text-success';

                    const row = `
                        <tr>
                            <td>${stock.almacen_nombre}</td>
                            <td class="${saldoClass}"><strong>${stock.saldo}</strong></td>
                        </tr>
                    `;
                    stockBody.append(row);
                });
            } else {
                stockBody.append('<tr><td colspan="2" class="text-center text-muted">Sin stock</td></tr>');
            }
        }

        // Confirmar unión
        $(document).on('click', '#btn-confirm-merge', function() {
            Swal.fire({
                title: '¿Confirmar Unión de Productos?',
                html: `
                    <p>Esta acción <strong>NO es reversible</strong>.</p>
                    <p>Los productos secundarios serán eliminados y toda su información se transferirá al producto principal.</p>
                    <p class="text-muted">Se recomienda hacer un respaldo antes de continuar.</p>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f39c12',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, Unir Productos',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    executeMerge();
                }
            });
        });

        // Ejecutar unión
        function executeMerge() {
            $.ajax({
                url: "{{ url('admin/productos/merge') }}",
                method: 'POST',
                data: {
                    main_product_id: mainProductId,
                    secondary_product_ids: secondaryProductIds
                },
                beforeSend: function() {
                    $('#btn-confirm-merge').prop('disabled', true)
                        .html('<i class="fas fa-spinner fa-spin"></i> Uniendo...');
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: '¡Éxito!',
                            text: 'Los productos se han unido correctamente',
                            icon: 'success',
                            confirmButtonColor: '#28a745'
                        });

                        // Cerrar modal y recargar tabla
                        $('#modal-merge-products').modal('hide');
                        window.dtable.ajax.reload(null, false); // false = mantener la página actual

                        // Resetear variables
                        mainProductId = null;
                        secondaryProductIds = [];
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: response.message || 'Error al unir productos',
                            icon: 'error',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Error al unir productos: ' + (xhr.responseJSON?.message ||
                            'Error desconocido'),
                        icon: 'error',
                        confirmButtonColor: '#dc3545'
                    });
                },
                complete: function() {
                    $('#btn-confirm-merge').prop('disabled', false)
                        .html('<i class="fas fa-check"></i> Confirmar Unión');
                }
            });
        }

        // ============================================
        // FUNCIONALIDAD DE CREACIÓN DE CATEGORÍA
        // ============================================

        // Botón Nueva Categoría
        $('#btn-nueva-categoria').click(function() {
            $('#modal-nueva-categoria').modal('show');
            $('#nueva_categoria_nombre').val('');
        });

        // Guardar nueva categoría
        $('#guardar-categoria').click(function() {
            const nombreCategoria = $('#nueva_categoria_nombre').val().trim();

            if (!nombreCategoria) {
                toastr.error('El nombre de la categoría es requerido');
                return;
            }

            $.ajax({
                url: "{{ url('admin/productos/categoria/store') }}",
                method: 'POST',
                data: {
                    cat_nombre: nombreCategoria
                },
                beforeSend: function() {
                    $('#guardar-categoria').prop('disabled', true)
                        .html('<i class="fas fa-spinner fa-spin"></i> Guardando...');
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success('Categoría creada exitosamente');

                        // Agregar la nueva categoría al select
                        const newOption = new Option(
                            response.categoria.cat_nombre,
                            response.categoria.cat_id,
                            true,
                            true
                        );
                        $('#categoria').append(newOption).trigger('change');

                        // Cerrar modal
                        $('#modal-nueva-categoria').modal('hide');
                    } else {
                        toastr.error(response.message || 'Error al crear la categoría');
                    }
                },
                error: function(xhr) {
                    let errorMsg = 'Error al crear la categoría';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        errorMsg = Object.values(xhr.responseJSON.errors).join('<br>');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    toastr.error(errorMsg);
                },
                complete: function() {
                    $('#guardar-categoria').prop('disabled', false)
                        .html('<i class="fas fa-save"></i> Guardar');
                }
            });
        });
    </script>

    <!-- Modal de Nueva Categoría -->
    <div class="modal fade" id="modal-nueva-categoria">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h4 class="modal-title">
                        <i class="fas fa-plus-circle"></i> Nueva Categoría
                    </h4>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="nueva_categoria_nombre">Nombre de la Categoría</label>
                        <input type="text" class="form-control" id="nueva_categoria_nombre"
                            placeholder="Ej: Electrónicos" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="guardar-categoria">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Unión de Productos -->
    <div class="modal fade" id="modal-merge-products" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h4 class="modal-title">
                        <i class="fas fa-object-group"></i> Unir Productos Duplicados
                    </h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Selección de Producto Principal -->
                        <div class="col-md-6">
                            <div class="card card-primary card-outline">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-star"></i> Producto Principal (Destino)
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Buscar Producto Principal</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="search-main-product"
                                                placeholder="Escriba para buscar...">
                                            <div class="input-group-append">
                                                <button class="btn btn-primary" type="button" id="btn-search-main">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="main-product-info" class="alert alert-info" style="display: none;">
                                        <h5 id="main-product-name"></h5>
                                        <p class="mb-0">
                                            <strong>Código:</strong> <span id="main-product-code"></span><br>
                                            <strong>ID:</strong> <span id="main-product-id"></span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Selección de Productos Secundarios -->
                        <div class="col-md-6">
                            <div class="card card-secondary card-outline">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-layer-group"></i> Productos Secundarios (Origen)
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label>Buscar Productos a Unir</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="search-secondary-product"
                                                placeholder="Escriba para buscar...">
                                            <div class="input-group-append">
                                                <button class="btn btn-secondary" type="button"
                                                    id="btn-search-secondary">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="secondary-products-list">
                                        <p class="text-muted text-center">No hay productos seleccionados</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Preview de Consolidación -->
                    <div id="merge-preview" style="display: none;">
                        <hr>
                        <h5><i class="fas fa-eye"></i> Preview de Consolidación</h5>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">Unidades de Medida Consolidadas</h3>
                                    </div>
                                    <div class="card-body p-0">
                                        <table class="table table-sm table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Unidad</th>
                                                    <th>Factor</th>
                                                    <th>Precio</th>
                                                    <th>Costo</th>
                                                    <th>Origen</th>
                                                </tr>
                                            </thead>
                                            <tbody id="preview-units-body">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">Stock Consolidado por Almacén</h3>
                                    </div>
                                    <div class="card-body p-0">
                                        <table class="table table-sm table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Almacén</th>
                                                    <th>Saldo</th>
                                                </tr>
                                            </thead>
                                            <tbody id="preview-stock-body">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <div>
                        <button type="button" class="btn btn-info" id="btn-preview-merge">
                            <i class="fas fa-eye"></i> Ver Preview
                        </button>
                        <button type="button" class="btn btn-warning" id="btn-confirm-merge" style="display: none;">
                            <i class="fas fa-check"></i> Confirmar Unión
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Búsqueda de Productos -->
    <div class="modal fade" id="modal-search-products">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Buscar Producto</h4>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <table id="search-products-table" class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>Unidades</th>
                                <th>Stock</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
