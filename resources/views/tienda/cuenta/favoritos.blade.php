@extends('layouts.tienda')

@section('title', 'Mis Favoritos')

@section('content')
<div class="container py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            @include('tienda.cuenta.partials.sidebar')
        </div>

        <!-- Contenido principal -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>
                    <i class="fas fa-heart me-2 text-danger"></i>Mis Favoritos
                </h4>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="limpiarFavoritos()" id="btn-limpiar" style="display: none;">
                        <i class="fas fa-trash me-1"></i>Limpiar Todo
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="seleccionarTodos()" id="btn-seleccionar">
                        <i class="fas fa-check-square me-1"></i>Seleccionar Todo
                    </button>
                </div>
            </div>

            <!-- Contenedor de favoritos -->
            <div id="favoritos-container">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <p class="mt-2">Cargando favoritos...</p>
                </div>
            </div>

            <!-- Paginación -->
            <div id="favoritos-pagination" class="d-flex justify-content-center mt-4" style="display: none !important;">
            </div>
        </div>
    </div>
</div>

<!-- Modal de confirmación -->
<div class="modal fade" id="modalConfirmacion" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Acción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="mensaje-confirmacion"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="btn-confirmar">Confirmar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let favoritosSeleccionados = [];
let todoSeleccionado = false;

$(document).ready(function() {
    cargarFavoritos();
});

function cargarFavoritos(pagina = 1) {
    $('#favoritos-container').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
            <p class="mt-2">Cargando favoritos...</p>
        </div>
    `);

    $.get(`{{ route('tienda.favoritos.index') }}?page=${pagina}`)
        .done(function(response) {
            mostrarFavoritos(response.favoritos);
            mostrarPaginacion(response.pagination);
        })
        .fail(function() {
            $('#favoritos-container').html(`
                <div class="alert alert-danger text-center">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Error al cargar los favoritos. 
                    <button class="btn btn-link p-0" onclick="cargarFavoritos()">Intentar de nuevo</button>
                </div>
            `);
        });
}

function mostrarFavoritos(favoritos) {
    if (favoritos.length === 0) {
        $('#favoritos-container').html(`
            <div class="text-center py-5">
                <i class="fas fa-heart fa-4x text-muted mb-3"></i>
                <h5>No tienes productos favoritos</h5>
                <p class="text-muted">Explora nuestros productos y agrega los que más te gusten</p>
                <a href="{{ route('tienda.productos.index') }}" class="btn btn-primary">
                    <i class="fas fa-shopping-bag me-2"></i>Ver Productos
                </a>
            </div>
        `);
        $('#btn-limpiar, #btn-seleccionar').hide();
        return;
    }

    let html = '<div class="row">';
    
    favoritos.forEach(favorito => {
        const producto = favorito.producto;
        html += `
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 favorito-item" data-producto="${producto.id}">
                    <!-- Checkbox de selección -->
                    <div class="position-absolute top-0 start-0 m-2" style="z-index: 10;">
                        <input type="checkbox" class="form-check-input favorito-checkbox" 
                               value="${producto.id}" onchange="toggleSeleccion(${producto.id})">
                    </div>
                    
                    <!-- Botón de eliminar -->
                    <div class="position-absolute top-0 end-0 m-2" style="z-index: 10;">
                        <button type="button" class="btn btn-sm btn-danger rounded-circle" 
                                onclick="eliminarFavorito(${producto.id})" title="Eliminar de favoritos">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <!-- Imagen del producto -->
                    <div class="position-relative">
                        <img src="${producto.imagen_principal}" 
                             alt="${producto.nombre_completo}" 
                             class="card-img-top product-image"
                             style="height: 200px; object-fit: cover;">
                        
                        ${producto.destacado ? '<div class="badge-stock"><span class="badge bg-warning text-dark"><i class="fas fa-star me-1"></i>Destacado</span></div>' : ''}
                    </div>

                    <!-- Contenido de la tarjeta -->
                    <div class="card-body d-flex flex-column">
                        <!-- Código del producto -->
                        <div class="mb-2">
                            <small class="text-muted fw-bold">${producto.codigo}</small>
                        </div>

                        <!-- Nombre del producto -->
                        <h6 class="card-title mb-2">
                            <a href="/tienda/productos/${producto.slug}" class="text-decoration-none text-dark">
                                ${producto.nombre_completo.length > 60 ? producto.nombre_completo.substring(0, 60) + '...' : producto.nombre_completo}
                            </a>
                        </h6>

                        <!-- Descripción corta -->
                        ${producto.descripcion_corta ? `
                            <p class="card-text text-muted small mb-2">
                                ${producto.descripcion_corta.length > 80 ? producto.descripcion_corta.substring(0, 80) + '...' : producto.descripcion_corta}
                            </p>
                        ` : ''}

                        <!-- Categorías -->
                        <div class="mb-2">
                            ${producto.categorias.slice(0, 2).map(cat => 
                                `<span class="badge rounded-pill me-1" style="background-color: ${cat.color}15; color: ${cat.color}; border: 1px solid ${cat.color}30;">${cat.nombre}</span>`
                            ).join('')}
                            ${producto.categorias.length > 2 ? `<span class="badge bg-light text-muted">+${producto.categorias.length - 2}</span>` : ''}
                        </div>

                        <!-- Precio -->
                        <div class="mb-3 mt-auto">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="h6 text-primary">S/ ${parseFloat(producto.precio_final).toFixed(2)}</span>
                                </div>
                                <div class="text-end">
                                    ${producto.tiene_stock ? 
                                        '<small class="text-success"><i class="fas fa-check-circle me-1"></i>Disponible</small>' :
                                        '<small class="text-danger"><i class="fas fa-times-circle me-1"></i>Sin stock</small>'
                                    }
                                </div>
                            </div>
                        </div>

                        <!-- Botones de acción -->
                        <div class="d-grid gap-2">
                            ${producto.tiene_stock ? `
                                <button type="button" class="btn btn-primary btn-sm agregar-carrito" 
                                        data-producto="${producto.id}"
                                        data-nombre="${producto.nombre_completo}"
                                        data-precio="${producto.precio_final}">
                                    <i class="fas fa-shopping-cart me-2"></i>Agregar al Carrito
                                </button>
                            ` : `
                                <button type="button" class="btn btn-secondary btn-sm" disabled>
                                    <i class="fas fa-times me-2"></i>Sin Stock
                                </button>
                            `}
                            
                            <a href="/tienda/productos/${producto.slug}" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-info-circle me-2"></i>Ver Detalles
                            </a>
                        </div>
                    </div>

                    <!-- Footer con fecha agregado -->
                    <div class="card-footer bg-transparent border-0 pt-0">
                        <small class="text-muted">
                            <i class="fas fa-heart me-1"></i>Agregado ${new Date(favorito.created_at).toLocaleDateString()}
                        </small>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    
    $('#favoritos-container').html(html);
    $('#btn-limpiar, #btn-seleccionar').show();
    
    // Reinicializar eventos
    inicializarEventos();
}

function mostrarPaginacion(pagination) {
    if (pagination.last_page <= 1) {
        $('#favoritos-pagination').hide();
        return;
    }

    let html = '<nav><ul class="pagination">';
    
    // Página anterior
    if (pagination.current_page > 1) {
        html += `<li class="page-item"><a class="page-link" href="#" onclick="cargarFavoritos(${pagination.current_page - 1})">Anterior</a></li>`;
    }
    
    // Páginas
    for (let i = 1; i <= pagination.last_page; i++) {
        if (i === pagination.current_page) {
            html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
        } else {
            html += `<li class="page-item"><a class="page-link" href="#" onclick="cargarFavoritos(${i})">${i}</a></li>`;
        }
    }
    
    // Página siguiente
    if (pagination.current_page < pagination.last_page) {
        html += `<li class="page-item"><a class="page-link" href="#" onclick="cargarFavoritos(${pagination.current_page + 1})">Siguiente</a></li>`;
    }
    
    html += '</ul></nav>';
    
    $('#favoritos-pagination').html(html).show();
}

function inicializarEventos() {
    // Agregar al carrito desde favoritos
    $('.agregar-carrito').off('click').on('click', function() {
        const btn = $(this);
        const productoId = btn.data('producto');
        const nombre = btn.data('nombre');
        
        btn.prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin me-2"></i>Agregando...');
        
        $.ajax({
            url: '{{ route("tienda.carrito.agregar") }}',
            method: 'POST',
            data: {
                producto_id: productoId,
                cantidad: 1,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                btn.prop('disabled', false);
                btn.html('<i class="fas fa-check me-2"></i>Agregado');
                toastr.success(response.message);
                
                // Actualizar contador del carrito
                $('#cart-count').text(response.total_items);
                
                setTimeout(() => {
                    btn.html(originalText);
                }, 2000);
            },
            error: function(xhr) {
                btn.prop('disabled', false);
                btn.html(originalText);
                
                const response = xhr.responseJSON;
                toastr.error(response.message || 'Error al agregar el producto');
            }
        });
    });
}

function toggleSeleccion(productoId) {
    const checkbox = $(`.favorito-checkbox[value="${productoId}"]`);
    
    if (checkbox.is(':checked')) {
        if (!favoritosSeleccionados.includes(productoId)) {
            favoritosSeleccionados.push(productoId);
        }
    } else {
        favoritosSeleccionados = favoritosSeleccionados.filter(id => id !== productoId);
    }
    
    actualizarBotones();
}

function seleccionarTodos() {
    if (todoSeleccionado) {
        // Deseleccionar todos
        $('.favorito-checkbox').prop('checked', false);
        favoritosSeleccionados = [];
        todoSeleccionado = false;
        $('#btn-seleccionar').html('<i class="fas fa-check-square me-1"></i>Seleccionar Todo');
    } else {
        // Seleccionar todos
        $('.favorito-checkbox').prop('checked', true);
        favoritosSeleccionados = [];
        $('.favorito-checkbox').each(function() {
            favoritosSeleccionados.push(parseInt($(this).val()));
        });
        todoSeleccionado = true;
        $('#btn-seleccionar').html('<i class="fas fa-square me-1"></i>Deseleccionar Todo');
    }
    
    actualizarBotones();
}

function actualizarBotones() {
    if (favoritosSeleccionados.length > 0) {
        $('#btn-limpiar').show().html(`<i class="fas fa-trash me-1"></i>Eliminar Seleccionados (${favoritosSeleccionados.length})`);
    } else {
        $('#btn-limpiar').html('<i class="fas fa-trash me-1"></i>Limpiar Todo');
    }
}

function eliminarFavorito(productoId) {
    $('#mensaje-confirmacion').text('¿Estás seguro de que deseas eliminar este producto de tus favoritos?');
    $('#btn-confirmar').off('click').on('click', function() {
        toggleFavorito(productoId);
        $('#modalConfirmacion').modal('hide');
    });
    $('#modalConfirmacion').modal('show');
}

function limpiarFavoritos() {
    if (favoritosSeleccionados.length > 0) {
        $('#mensaje-confirmacion').text(`¿Estás seguro de que deseas eliminar ${favoritosSeleccionados.length} productos de tus favoritos?`);
        $('#btn-confirmar').off('click').on('click', function() {
            eliminarMultiplesFavoritos();
            $('#modalConfirmacion').modal('hide');
        });
    } else {
        $('#mensaje-confirmacion').text('¿Estás seguro de que deseas eliminar TODOS tus productos favoritos?');
        $('#btn-confirmar').off('click').on('click', function() {
            limpiarTodosFavoritos();
            $('#modalConfirmacion').modal('hide');
        });
    }
    $('#modalConfirmacion').modal('show');
}

function toggleFavorito(productoId) {
    $.ajax({
        url: '{{ route("tienda.favoritos.toggle") }}',
        method: 'POST',
        data: {
            producto_id: productoId,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            toastr.success(response.message);
            cargarFavoritos(); // Recargar la lista
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            toastr.error(response.message || 'Error al procesar la solicitud');
        }
    });
}

function eliminarMultiplesFavoritos() {
    $.ajax({
        url: '{{ route("tienda.favoritos.eliminar-multiples") }}',
        method: 'DELETE',
        data: {
            productos: favoritosSeleccionados,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            toastr.success(response.message);
            favoritosSeleccionados = [];
            todoSeleccionado = false;
            cargarFavoritos();
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            toastr.error(response.message || 'Error al eliminar los favoritos');
        }
    });
}

function limpiarTodosFavoritos() {
    $.ajax({
        url: '{{ route("tienda.favoritos.limpiar") }}',
        method: 'DELETE',
        data: {
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            toastr.success(response.message);
            favoritosSeleccionados = [];
            todoSeleccionado = false;
            cargarFavoritos();
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            toastr.error(response.message || 'Error al limpiar los favoritos');
        }
    });
}
</script>
@endpush
