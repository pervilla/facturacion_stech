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
            background-color: rgba(0,0,0,.03);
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
                        <button class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="lista_productos" class="table table-hover table-striped">
                            <thead class="bg-lightblue">
                                <tr>
                                    <th width="5%">Código</th>
                                    <th width="25%">Producto</th>
                                    <th width="15%">Categoría</th>
                                    <th width="20%">Unidades/Precios</th>
                                    <th width="15%">Stock</th>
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
                                <input type="text" class="form-control" name="descripcion" id="descripcion" placeholder="Nombre del producto" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="categoria">Categoría</label>
                            <select class="form-control form-control-sm select2" name="categoria" id="categoria" required>
                                <option value="">Seleccione una categoría...</option>
                                @foreach($categorias as $categoria)
                                    <option value="{{ $categoria->cat_id }}">{{ $categoria->cat_nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="stock">Stock</label>
                                    <input type="number" class="form-control form-control-sm" name="stock" id="stock" min="0" value="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="minimo">Mínimo</label>
                                    <input type="number" class="form-control form-control-sm" name="minimo" id="minimo" min="0" value="0" required>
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

    // Configuración de DataTable
    var dtable = $('#lista_productos').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ url('admin/productos/list') }}",
            type: "POST"
        },
        columns: [
            { data: 'prod_codigo', name: 'prod_codigo', className: 'text-center' },
            { data: 'prod_nombre', name: 'prod_nombre' },
            { data: 'categoria', name: 'categoria' },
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
        order: [[1, 'asc']],
        dom: '<"top"<"float-left"l><"float-right"f>><"table-responsive"rt><"bottom"ip>',
        initComplete: function() {
            // Inicializar tooltips
            $('[data-toggle="tooltip"]').tooltip();
        }
    });

    // Contador para unidades
    let unidadCounter = 0;

    // Función para agregar una nueva unidad
    function agregarUnidad(unidad = null) {
        const unidadId = unidad ? unidad.medida_id : '';
        const precio = unidad ? unidad.precio : '';
        const costo = unidad ? unidad.costo : '';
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
                            @foreach($medidas as $medida)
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
            $(`.unidad-item[data-counter="${counter}"] .margen-bar`).removeClass('bg-success bg-warning').addClass('bg-danger');
        } else if (margen < 40) {
            $(`.unidad-item[data-counter="${counter}"] .margen-bar`).removeClass('bg-success bg-danger').addClass('bg-warning');
        } else {
            $(`.unidad-item[data-counter="${counter}"] .margen-bar`).removeClass('bg-warning bg-danger').addClass('bg-success');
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
        $('#stock').val(data.prod_stock?data.prod_stock:0);
        $('#minimo').val(data.prod_cantidad_minima?data.prod_cantidad_minima:0);
        $('#estado').val(data.prod_estado);
        $('#es_insumo').prop('checked', data.prod_es_insumo == 1);
        $('#venta_rapida').prop('checked', data.prod_venta_rapida == 1);
        
        // Limpiar unidades
        $('#unidades-container').empty();
        unidadCounter = 0;
        
        // Cargar unidades del producto
        $.ajax({
            url: "{{ url('admin/productos/unidades') }}",
            method: 'POST',
            data: { prod_id: data.prod_id },
            success: function(response) {
                response.forEach(function(unidad) {
                    agregarUnidad(unidad);
                });
            }
        });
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
        
        // Validar que al menos haya una unidad
        if ($('.unidad-item').length === 0) {
            toastr.error('Debe agregar al menos una unidad de medida');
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
                $('#guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando...');
            },
            success: function(response) {
                if (response.success) {
                    toastr.success('Producto guardado correctamente');
                    dtable.ajax.reload();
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
                $('#guardar').prop('disabled', false).html('<i class="fas fa-save"></i> Guardar');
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
                    data: { prod_id: data.prod_id },
                    success: function(response) {
                        if (response.success) {
                            toastr.success('Producto eliminado correctamente');
                            dtable.ajax.reload();
                        } else {
                            toastr.error(response.message || 'Error al eliminar el producto');
                        }
                    },
                    error: function() {
                        toastr.error('Error en la conexión');
                    }
                });
            }
        });
    });
});
</script>
@stop