@extends('adminlte::page')

@section('title', 'Conteo de Inventario')

@section('content_header')
    <div class="row">
        <div class="col-sm-6">
            <h1><i class="fas fa-mobile-alt"></i> Conteo de Inventario</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Inicio</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.inventario.index') }}">Inventarios</a></li>
                <li class="breadcrumb-item active">Conteo</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
<div class="row">
    <div class="col-12">
        <!-- Header con información del inventario -->
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-clipboard-list"></i> {{ $inventario->nombre }}
                </h3>
                <div class="card-tools">
                    <button class="btn btn-light btn-sm" onclick="verEstadisticas()">
                        <i class="fas fa-chart-bar"></i> Estadísticas
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong><i class="fas fa-warehouse"></i> Almacén:</strong> {{ $inventario->almacen->alm_nombre }}
                    </div>
                    <div class="col-md-6">
                        <strong><i class="fas fa-barcode"></i> Código:</strong> {{ $inventario->codigo }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Panel de progreso -->
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3 id="totalProductos">0</h3>
                <p>Total Productos</p>
            </div>
            <div class="icon">
                <i class="fas fa-boxes"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3 id="productosContados">0</h3>
                <p>Contados</p>
            </div>
            <div class="icon">
                <i class="fas fa-check"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3 id="productosPendientes">0</h3>
                <p>Pendientes</p>
            </div>
            <div class="icon">
                <i class="fas fa-clock"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3 id="porcentajeAvance">0%</h3>
                <p>Completado</p>
            </div>
            <div class="icon">
                <i class="fas fa-percentage"></i>
            </div>
        </div>
    </div>
</div>

<!-- Barra de progreso -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="progress" style="height: 20px;">
                    <div class="progress-bar bg-primary progress-bar-striped" id="barraProgreso" style="width: 0%">
                        <span id="textoProgreso">0%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Buscador de productos -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-search"></i> Buscar Productos
                </h3>
            </div>
            <div class="card-body">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text">
                            <i class="fas fa-search"></i>
                        </span>
                    </div>
                    <input type="text" class="form-control form-control-lg"
                           id="buscarProducto"
                           placeholder="Buscar por código o nombre del producto..."
                           autocomplete="off">
                    <div class="input-group-append">
                        <button class="btn btn-outline-secondary" type="button" onclick="limpiarBusqueda()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Lista de productos -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list"></i> Productos para Contar
                </h3>
                <div class="card-tools">
                    <button class="btn btn-success btn-sm" onclick="finalizarInventario()">
                        <i class="fas fa-check"></i> Finalizar Inventario
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="listaProductos">
                    <!-- Los productos se cargarán aquí dinámicamente -->
                </div>

                <!-- Loading -->
                <div id="loading" class="text-center py-4" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Cargando...</span>
                    </div>
                    <p class="mt-2">Cargando productos...</p>
                </div>

                <!-- Sin resultados -->
                <div id="sinResultados" class="text-center py-4" style="display: none;">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No se encontraron productos</h5>
                    <p class="text-muted">Intenta con otro término de búsqueda</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Botón flotante para móviles -->
<div class="floating-action d-md-none">
    <button class="btn btn-success btn-lg rounded-circle" onclick="finalizarInventario()" title="Finalizar inventario">
        <i class="fas fa-check fa-lg"></i>
    </button>
</div>
@stop

<!-- Modal de conteo -->
<div class="modal fade" id="modalConteo" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h4 class="modal-title">
                    <i class="fas fa-clipboard-list"></i> Registrar Conteo
                </h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formConteo">
                <div class="modal-body">
                    <input type="hidden" id="detalleId" name="detalle_id">

                    <div class="product-info mb-3">
                        <h6 id="productoCodigo" class="text-primary mb-1"></h6>
                        <p id="productoNombre" class="mb-1"></p>
                        <small class="text-muted">Stock en sistema: <span id="stockSistema" class="font-weight-bold"></span></small>
                    </div>

                    <div class="form-group">
                        <label for="stockFisico">Stock Físico *</label>
                        <input type="number" class="form-control form-control-lg text-center"
                               id="stockFisico" name="stock_fisico"
                               min="0" required autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="observacionesConteo">Observaciones</label>
                        <textarea class="form-control" id="observacionesConteo"
                                  name="observaciones" rows="3"
                                  placeholder="Notas adicionales sobre el conteo..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Conteo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de corrección -->
<div class="modal fade" id="modalCorreccion" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h4 class="modal-title">
                    <i class="fas fa-edit"></i> Corregir Conteo
                </h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formCorreccion">
                <div class="modal-body">
                    <input type="hidden" id="detalleIdCorreccion" name="detalle_id">

                    <div class="product-info mb-3">
                        <h6 id="productoCodigoCorreccion" class="text-primary mb-1"></h6>
                        <p id="productoNombreCorreccion" class="mb-1"></p>
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Stock sistema: <span id="stockSistemaCorreccion" class="font-weight-bold"></span></small>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Stock actual: <span id="stockActualCorreccion" class="font-weight-bold"></span></small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nuevoStockFisico">Nuevo Stock Físico *</label>
                        <input type="number" class="form-control form-control-lg text-center"
                               id="nuevoStockFisico" name="nuevo_stock_fisico"
                               min="0" required autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="observacionesCorreccion">Motivo de la corrección</label>
                        <textarea class="form-control" id="observacionesCorreccion"
                                  name="observaciones" rows="3"
                                  placeholder="Explica por qué se corrige el conteo..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-edit"></i> Corregir Conteo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@section('css')
<style>
/* Estilos responsive para móviles */
.product-card {
    border: 1px solid #dee2e6;
    border-radius: 8px;
    margin-bottom: 10px;
    transition: all 0.2s;
    padding: 15px;
}

.product-card:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.product-card.contado {
    border-color: #28a745;
    background-color: #f8fff9;
}

.product-card.pendiente {
    border-color: #ffc107;
    background-color: #fffdf5;
}

.floating-action {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 1000;
}

.floating-action .btn {
    width: 60px;
    height: 60px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}

/* Optimización para pantallas pequeñas */
@media (max-width: 768px) {
    .content-wrapper {
        padding: 10px;
    }

    .card-body {
        padding: 15px;
    }

    .floating-action {
        bottom: 15px;
        right: 15px;
    }

    .floating-action .btn {
        width: 50px;
        height: 50px;
    }

    .small-box .inner h3 {
        font-size: 1.5rem;
    }
}

/* Estilos para el estado de los productos */
.badge-diferencia {
    font-size: 0.75rem;
}

.diferencia-positiva {
    color: #28a745;
}

.diferencia-negativa {
    color: #dc3545;
}

.diferencia-exacta {
    color: #6c757d;
}

/* Estilos para AdminLTE */
.small-box .inner {
    padding: 10px;
}

.progress {
    margin-bottom: 0;
}

.product-info {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 15px;
}
</style>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const inventarioId = {{ $inventario->id }};
let paginaActual = 1;
let cargando = false;
let terminoBusqueda = '';

$(document).ready(function() {
    cargarEstadisticas();
    cargarProductos();

    // Búsqueda con debounce mejorada
    let timeoutBusqueda;
    $('#buscarProducto').on('input', function() {
        clearTimeout(timeoutBusqueda);
        const valorBusqueda = $(this).val().trim();

        timeoutBusqueda = setTimeout(() => {
            terminoBusqueda = valorBusqueda;
            paginaActual = 1;
            console.log('Buscando:', terminoBusqueda);
            cargarProductos(true);
        }, 300); // Reducido a 300ms para mejor respuesta
    });

    // Búsqueda al presionar Enter
    $('#buscarProducto').on('keypress', function(e) {
        if (e.which === 13) { // Enter
            clearTimeout(timeoutBusqueda);
            terminoBusqueda = $(this).val().trim();
            paginaActual = 1;
            console.log('Búsqueda inmediata:', terminoBusqueda);
            cargarProductos(true);
        }
    });

    // Scroll infinito para móviles
    $(window).scroll(function() {
        if ($(window).scrollTop() + $(window).height() >= $(document).height() - 100) {
            if (!cargando) {
                cargarProductos();
            }
        }
    });

    // Formulario de conteo
    $('#formConteo').submit(function(e) {
        e.preventDefault();
        registrarConteo();
    });

    // Formulario de corrección
    $('#formCorreccion').submit(function(e) {
        e.preventDefault();
        corregirConteo();
    });

    // Auto-focus en campos numéricos cuando se abren los modales
    $('#modalConteo').on('shown.bs.modal', function() {
        $('#stockFisico').focus().select();
    });

    $('#modalCorreccion').on('shown.bs.modal', function() {
        $('#nuevoStockFisico').focus().select();
    });
});

function cargarEstadisticas() {
    $.get(`/admin/inventario/${inventarioId}/estadisticas`)
        .done(function(data) {
            $('#totalProductos').text(data.total_productos);
            $('#productosContados').text(data.productos_contados);
            $('#productosPendientes').text(data.productos_pendientes);
            $('#porcentajeAvance').text(data.porcentaje_avance + '%');
            $('#barraProgreso').css('width', data.porcentaje_avance + '%');
            $('#textoProgreso').text(data.porcentaje_avance + '%');

            // Cambiar color de la barra según el progreso
            const barra = $('#barraProgreso');
            barra.removeClass('bg-danger bg-warning bg-success bg-primary');
            if (data.porcentaje_avance < 25) {
                barra.addClass('bg-danger');
            } else if (data.porcentaje_avance < 50) {
                barra.addClass('bg-warning');
            } else if (data.porcentaje_avance < 100) {
                barra.addClass('bg-primary');
            } else {
                barra.addClass('bg-success');
            }
        });
}

function cargarProductos(limpiar = false) {
    if (cargando) return;

    cargando = true;
    $('#loading').show();
    $('#sinResultados').hide();

    if (limpiar) {
        $('#listaProductos').empty();
        paginaActual = 1;
    }

    // Actualizar el título según si hay búsqueda o no
    const titulo = terminoBusqueda ?
        `<i class="fas fa-search"></i> Resultados de búsqueda: "${terminoBusqueda}"` :
        '<i class="fas fa-list"></i> Productos para Contar';
    $('.card-title').html(titulo);

    $.get(`/admin/inventario/${inventarioId}/productos-pendientes`, {
        page: paginaActual,
        search: terminoBusqueda
    })
    .done(function(response) {
        if (response.data.length === 0 && paginaActual === 1) {
            if (terminoBusqueda) {
                $('#sinResultados h5').text('No se encontraron productos');
                $('#sinResultados p').text(`No hay productos que coincidan con "${terminoBusqueda}"`);
            } else {
                $('#sinResultados h5').text('No hay productos pendientes');
                $('#sinResultados p').text('Todos los productos han sido contados');
            }
            $('#sinResultados').show();
            $('#listaProductos').hide();
        } else {
            $('#sinResultados').hide();
            $('#listaProductos').show();

            response.data.forEach(function(detalle) {
                $('#listaProductos').append(crearTarjetaProducto(detalle));
            });

            if (response.next_page_url) {
                paginaActual++;
            }
        }
    })
    .fail(function(xhr) {
        console.error('Error al cargar productos:', xhr);
        mostrarError('Error al cargar productos: ' + (xhr.responseJSON?.message || 'Error desconocido'));
    })
    .always(function() {
        cargando = false;
        $('#loading').hide();
    });
}

function crearTarjetaProducto(detalle) {
    const estadoClass = detalle.estado === 'contado' ? 'contado' : 'pendiente';
    const estadoBadge = detalle.estado === 'contado' ? 
        '<span class="badge bg-success">Contado</span>' : 
        '<span class="badge bg-warning">Pendiente</span>';
    
    let diferenciaBadge = '';
    if (detalle.estado === 'contado') {
        if (detalle.diferencia > 0) {
            diferenciaBadge = `<span class="badge bg-success badge-diferencia">+${detalle.diferencia}</span>`;
        } else if (detalle.diferencia < 0) {
            diferenciaBadge = `<span class="badge bg-danger badge-diferencia">${detalle.diferencia}</span>`;
        } else {
            diferenciaBadge = `<span class="badge bg-secondary badge-diferencia">Exacto</span>`;
        }
    }
    
    const accionBoton = detalle.estado === 'contado' ? 
        `<button class="btn btn-outline-warning btn-sm" onclick="abrirCorreccion(${detalle.id})">
            <i class="fas fa-edit"></i> Corregir
        </button>` :
        `<button class="btn btn-primary btn-sm" onclick="abrirConteo(${detalle.id})">
            <i class="fas fa-clipboard-list"></i> Contar
        </button>`;
    
    return `
        <div class="product-card ${estadoClass}" data-detalle-id="${detalle.id}"
             data-stock-sistema="${detalle.stock_sistema}"
             data-stock-fisico="${detalle.stock_fisico ?? ''}">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <h6 class="mb-1 text-primary">${detalle.producto_codigo}</h6>
                        <p class="mb-1">${detalle.producto_nombre}</p>
                        <small class="text-muted">
                            Stock sistema: <span class="fw-bold stock-sistema-valor">${detalle.stock_sistema}</span>
                            ${detalle.estado === 'contado' ? `| Stock físico: <span class="fw-bold stock-fisico-valor">${detalle.stock_fisico}</span>` : ''}
                        </small>
                    </div>
                    <div class="col-auto text-end">
                        <div class="mb-2">
                            ${estadoBadge}
                            ${diferenciaBadge}
                        </div>
                        ${accionBoton}
                    </div>
                </div>
            </div>
        </div>
    `;
}

function abrirConteo(detalleId) {
    const tarjeta = $(`.product-card[data-detalle-id="${detalleId}"]`);
    const codigo = tarjeta.find('h6').text();
    const nombre = tarjeta.find('p').first().text();

    $('#detalleId').val(detalleId);
    $('#productoCodigo').text(codigo);
    $('#productoNombre').text(nombre);
    $('#stockFisico').val('');
    $('#observacionesConteo').val('');
    $('#stockSistema').text('Consultando...');

    // Obtener stock actual en tiempo real desde producto_almacen
    $.get(`/admin/inventario/${inventarioId}/stock-actual/${detalleId}`)
        .done(function(response) {
            if (response.success) {
                $('#stockSistema').text(response.stock_sistema);
                // Actualizar también el data-attribute de la tarjeta
                tarjeta.data('stock-sistema', response.stock_sistema);
            }
        })
        .fail(function() {
            // Fallback al valor del data-attribute si falla la consulta
            const stockSistema = tarjeta.data('stock-sistema');
            $('#stockSistema').text(stockSistema);
        });

    $('#modalConteo').modal('show');
}

function abrirCorreccion(detalleId) {
    const tarjeta = $(`.product-card[data-detalle-id="${detalleId}"]`);
    const codigo = tarjeta.find('h6').text();
    const nombre = tarjeta.find('p').first().text();
    const stockSistema = tarjeta.data('stock-sistema');
    const stockFisico = tarjeta.data('stock-fisico');

    $('#detalleIdCorreccion').val(detalleId);
    $('#productoCodigoCorreccion').text(codigo);
    $('#productoNombreCorreccion').text(nombre);
    $('#stockSistemaCorreccion').text(stockSistema);
    $('#stockActualCorreccion').text(stockFisico);
    $('#nuevoStockFisico').val(stockFisico);
    $('#observacionesCorreccion').val('');

    // También mostrar el stock actual del sistema como referencia
    $.get(`/admin/inventario/${inventarioId}/stock-actual/${detalleId}`)
        .done(function(response) {
            if (response.success) {
                $('#stockSistemaCorreccion').text(response.stock_sistema);
                tarjeta.data('stock-sistema', response.stock_sistema);
            }
        });

    $('#modalCorreccion').modal('show');
}

function registrarConteo() {
    const formData = new FormData($('#formConteo')[0]);

    $.ajax({
        url: `/admin/inventario/${inventarioId}/registrar-conteo`,
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                $('#modalConteo').modal('hide');

                // Actualizar la tarjeta del producto
                actualizarTarjetaProducto(response.detalle);

                // Actualizar estadísticas
                cargarEstadisticas();

                mostrarExito('Conteo registrado exitosamente');
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            mostrarError(response.message || 'Error al registrar conteo');
        }
    });
}

function corregirConteo() {
    const formData = new FormData($('#formCorreccion')[0]);

    $.ajax({
        url: `/admin/inventario/${inventarioId}/corregir-conteo`,
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                $('#modalCorreccion').modal('hide');

                // Actualizar la tarjeta del producto
                actualizarTarjetaProducto(response.detalle);

                // Actualizar estadísticas
                cargarEstadisticas();

                mostrarExito('Conteo corregido exitosamente');
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            mostrarError(response.message || 'Error al corregir conteo');
        }
    });
}

function actualizarTarjetaProducto(detalle) {
    const tarjetaExistente = $(`.product-card[data-detalle-id="${detalle.id}"]`);
    const nuevaTarjeta = $(crearTarjetaProducto(detalle));
    tarjetaExistente.replaceWith(nuevaTarjeta);
}

function limpiarBusqueda() {
    $('#buscarProducto').val('');
    terminoBusqueda = '';
    paginaActual = 1;
    console.log('Búsqueda limpiada');

    // Restaurar título original
    $('.card-title').html('<i class="fas fa-list"></i> Productos para Contar');

    cargarProductos(true);
}

function finalizarInventario() {
    Swal.fire({
        title: '¿Finalizar inventario?',
        text: 'Una vez finalizado no podrás hacer más cambios',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, finalizar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#28a745'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/admin/inventario/${inventarioId}/finalizar`,
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Inventario finalizado',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 2000
                        }).then(() => {
                            window.location.href = '/admin/inventario';
                        });
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON;
                    mostrarError(response.message || 'Error al finalizar inventario');
                }
            });
        }
    });
}

function verEstadisticas() {
    $.get(`/admin/inventario/${inventarioId}/estadisticas`)
        .done(function(data) {
            const html = `
                <div class="row text-center">
                    <div class="col-6 col-md-3 mb-3">
                        <h4 class="text-primary">${data.total_productos}</h4>
                        <small>Total productos</small>
                    </div>
                    <div class="col-6 col-md-3 mb-3">
                        <h4 class="text-success">${data.productos_contados}</h4>
                        <small>Contados</small>
                    </div>
                    <div class="col-6 col-md-3 mb-3">
                        <h4 class="text-warning">${data.productos_pendientes}</h4>
                        <small>Pendientes</small>
                    </div>
                    <div class="col-6 col-md-3 mb-3">
                        <h4 class="text-info">${data.porcentaje_avance}%</h4>
                        <small>Completado</small>
                    </div>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-4">
                        <h5 class="text-danger">${data.productos_con_diferencias}</h5>
                        <small>Con diferencias</small>
                    </div>
                    <div class="col-4">
                        <h5 class="text-success">S/ ${parseFloat(data.valor_diferencias_positivas || 0).toFixed(2)}</h5>
                        <small>Valor sobrantes</small>
                    </div>
                    <div class="col-4">
                        <h5 class="text-danger">S/ ${parseFloat(data.valor_diferencias_negativas || 0).toFixed(2)}</h5>
                        <small>Valor faltantes</small>
                    </div>
                </div>
            `;

            Swal.fire({
                title: 'Estadísticas del Inventario',
                html: html,
                width: '90%',
                showConfirmButton: false,
                showCloseButton: true
            });
        });
}

function mostrarExito(mensaje) {
    $(document).Toasts('create', {
        class: 'bg-success',
        title: 'Éxito',
        subtitle: 'Inventario',
        body: mensaje,
        autohide: true,
        delay: 3000
    });
}

function mostrarError(mensaje) {
    $(document).Toasts('create', {
        class: 'bg-danger',
        title: 'Error',
        subtitle: 'Inventario',
        body: mensaje,
        autohide: true,
        delay: 5000
    });
}
</script>
@stop
