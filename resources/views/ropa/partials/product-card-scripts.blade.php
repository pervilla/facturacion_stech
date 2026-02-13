{{-- Scripts para las tarjetas de productos --}}

// Agregar producto al carrito
$(document).on('click', '.agregar-carrito', function(e) {
    e.preventDefault();
    
    const btn = $(this);
    const productoId = btn.data('producto');
    const productoNombre = btn.data('nombre');
    const productoPrecio = btn.data('precio');
    const cantidad = btn.data('cantidad') || 1;
    
    // Deshabilitar botón temporalmente
    btn.prop('disabled', true);
    const textoOriginal = btn.html();
    btn.html('<i class="fas fa-spinner fa-spin me-1"></i>Agregando...');
    
    $.ajax({
        url: '{{ route("tienda.carrito.agregar") }}',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            producto_id: productoId,
            cantidad: cantidad
        },
        success: function(response) {
            if (response.success) {
                // Mostrar mensaje de éxito
                toastr.success(`${productoNombre} agregado al carrito`, 'Producto agregado');
                
                // Actualizar contador del carrito
                actualizarContadorCarrito();
                
                // Cambiar botón temporalmente
                btn.removeClass('btn-primary').addClass('btn-success');
                btn.html('<i class="fas fa-check me-1"></i>¡Agregado!');
                
                // Restaurar botón después de 2 segundos
                setTimeout(() => {
                    btn.removeClass('btn-success').addClass('btn-primary');
                    btn.html(textoOriginal);
                    btn.prop('disabled', false);
                }, 2000);
                
            } else {
                toastr.error(response.message || 'Error al agregar el producto', 'Error');
                btn.html(textoOriginal);
                btn.prop('disabled', false);
            }
        },
        error: function(xhr) {
            let mensaje = 'Error al agregar el producto al carrito';
            
            if (xhr.status === 401) {
                mensaje = 'Debes iniciar sesión para agregar productos al carrito';
                // Redirigir al login después de mostrar el mensaje
                setTimeout(() => {
                    window.location.href = '{{ route("tienda.login") }}';
                }, 2000);
            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                mensaje = xhr.responseJSON.message;
            }
            
            toastr.error(mensaje, 'Error');
            btn.html(textoOriginal);
            btn.prop('disabled', false);
        }
    });
});

// Toggle favoritos
$(document).on('click', '.toggle-favorito', function(e) {
    e.preventDefault();
    
    const btn = $(this);
    const productoId = btn.data('producto');
    const icon = btn.find('i');
    
    // Verificar si el usuario está autenticado
    @guest('cliente')
        toastr.info('Debes iniciar sesión para agregar favoritos', 'Iniciar sesión');
        setTimeout(() => {
            window.location.href = '{{ route("tienda.login") }}';
        }, 1500);
        return;
    @endguest
    
    $.ajax({
        url: '{{ route("tienda.favoritos.toggle") }}',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            producto_id: productoId
        },
        success: function(response) {
            if (response.success) {
                if (response.agregado) {
                    // Producto agregado a favoritos
                    icon.removeClass('far').addClass('fas');
                    btn.removeClass('btn-outline-danger').addClass('btn-danger');
                    toastr.success('Producto agregado a favoritos', 'Favorito');
                } else {
                    // Producto removido de favoritos
                    icon.removeClass('fas').addClass('far');
                    btn.removeClass('btn-danger').addClass('btn-outline-danger');
                    toastr.info('Producto removido de favoritos', 'Favorito');
                }
            } else {
                toastr.error(response.message || 'Error al actualizar favoritos', 'Error');
            }
        },
        error: function(xhr) {
            let mensaje = 'Error al actualizar favoritos';
            
            if (xhr.status === 401) {
                mensaje = 'Debes iniciar sesión para gestionar favoritos';
                setTimeout(() => {
                    window.location.href = '{{ route("tienda.login") }}';
                }, 2000);
            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                mensaje = xhr.responseJSON.message;
            }
            
            toastr.error(mensaje, 'Error');
        }
    });
});

// Vista rápida del producto
$(document).on('click', '.vista-rapida', function(e) {
    e.preventDefault();
    
    const productoId = $(this).data('producto');
    
    // Mostrar modal de carga
    $('#modalVistaRapida').modal('show');
    $('#modalVistaRapida .modal-body').html(`
        <div class="text-center py-4">
            <i class="fas fa-spinner fa-spin fa-2x text-primary mb-3"></i>
            <p>Cargando información del producto...</p>
        </div>
    `);
    
    $.ajax({
        url: '{{ route("tienda.productos.vista-rapida") }}',
        method: 'GET',
        data: { id: productoId },
        success: function(response) {
            if (response.success) {
                // Cargar contenido del producto
                $('#modalVistaRapida .modal-body').html(response.html);
            } else {
                $('#modalVistaRapida .modal-body').html(`
                    <div class="text-center py-4">
                        <i class="fas fa-exclamation-triangle fa-2x text-warning mb-3"></i>
                        <p>Error al cargar la información del producto</p>
                    </div>
                `);
            }
        },
        error: function() {
            $('#modalVistaRapida .modal-body').html(`
                <div class="text-center py-4">
                    <i class="fas fa-times-circle fa-2x text-danger mb-3"></i>
                    <p>Error al cargar la información del producto</p>
                </div>
            `);
        }
    });
});

// Comparar productos
$(document).on('click', '.comparar-producto', function(e) {
    e.preventDefault();
    
    const productoId = $(this).data('producto');
    const productoNombre = $(this).data('nombre');
    
    // Obtener productos en comparación desde localStorage
    let productosComparacion = JSON.parse(localStorage.getItem('productos_comparacion') || '[]');
    
    // Verificar si el producto ya está en comparación
    const yaEnComparacion = productosComparacion.find(p => p.id == productoId);
    
    if (yaEnComparacion) {
        toastr.info('Este producto ya está en tu lista de comparación', 'Comparación');
        return;
    }
    
    // Limitar a máximo 4 productos
    if (productosComparacion.length >= 4) {
        toastr.warning('Solo puedes comparar hasta 4 productos a la vez', 'Límite alcanzado');
        return;
    }
    
    // Agregar producto a comparación
    productosComparacion.push({
        id: productoId,
        nombre: productoNombre
    });
    
    localStorage.setItem('productos_comparacion', JSON.stringify(productosComparacion));
    
    // Actualizar contador de comparación
    actualizarContadorComparacion();
    
    toastr.success(`${productoNombre} agregado para comparar`, 'Comparación');
});

// Función para actualizar contador de comparación
function actualizarContadorComparacion() {
    const productosComparacion = JSON.parse(localStorage.getItem('productos_comparacion') || '[]');
    const contador = $('#comparacion-count');
    
    if (contador.length) {
        if (productosComparacion.length > 0) {
            contador.text(productosComparacion.length).show();
        } else {
            contador.hide();
        }
    }
}

// Función para actualizar contador del carrito (ya definida en layout)
function actualizarContadorCarrito() {
    if (typeof window.actualizarContadorCarrito === 'function') {
        window.actualizarContadorCarrito();
    } else {
        $.get('{{ route("tienda.carrito.info") }}')
            .done(function(response) {
                $('#cart-count').text(response.total_items);
            })
            .fail(function() {
                $('#cart-count').text('0');
            });
    }
}

// Inicializar tooltips
$(document).ready(function() {
    // Inicializar tooltips de Bootstrap
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Actualizar contador de comparación al cargar
    actualizarContadorComparacion();
});

// Lazy loading de imágenes
$(document).ready(function() {
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            });
        });

        document.querySelectorAll('img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });
    }
});
