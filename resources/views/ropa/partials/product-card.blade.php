<div class="card product-card h-100">
    <!-- Badges -->
    @if($producto->destacado)
        <div class="badge-stock">
            <span class="badge bg-warning text-dark">
                <i class="fas fa-star me-1"></i>Destacado
            </span>
        </div>
    @endif
    
    @if($producto->precio_online && $producto->precio_online < $producto->producto->prod_precio_venta_1)
        <div class="badge-discount">
            <span class="badge bg-danger">
                @php
                    $descuento = round((($producto->producto->prod_precio_venta_1 - $producto->precio_online) / $producto->producto->prod_precio_venta_1) * 100);
                @endphp
                -{{ $descuento }}%
            </span>
        </div>
    @endif

    <!-- Imagen del producto -->
    <div class="position-relative">
         <img src="{{ asset($producto->imagen_principal) }}" 
             alt="{{ $producto->nombre_completo }}" 
             class="product-image card-img-top"
             loading="lazy">
        
        <!-- Overlay con acciones rápidas -->
        <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center opacity-0 transition-opacity" 
             style="background: rgba(0,0,0,0.7); transition: opacity 0.3s ease;"
             onmouseenter="this.style.opacity='1'" 
             onmouseleave="this.style.opacity='0'">
            <div class="d-flex gap-2">
                <a href="{{ route($theme . '.productos.show', $producto->slug) }}" 
                   class="btn btn-light btn-sm rounded-circle" 
                   title="Ver detalles">
                    <i class="fas fa-eye"></i>
                </a>
                @auth('cliente')
                    <button type="button" 
                            class="btn btn-light btn-sm rounded-circle toggle-favorito" 
                            data-producto="{{ $producto->id }}"
                            title="Agregar a favoritos">
                        <i class="fas fa-heart"></i>
                    </button>
                @endauth
            </div>
        </div>
    </div>

    <!-- Contenido de la tarjeta -->
    <div class="card-body d-flex flex-column">
        <!-- Código del producto -->
        <div class="mb-2">
            <small class="text-muted fw-bold">{{ $producto->codigo }}</small>
        </div>

        <!-- Nombre del producto -->
        <h6 class="card-title mb-2">
            <a href="{{ route($theme . '.productos.show', $producto->slug) }}" 
               class="text-decoration-none text-dark">
                {{ Str::limit($producto->nombre_completo, 60) }}
            </a>
        </h6>

        <!-- Descripción corta -->
        @if($producto->descripcion_corta)
            <p class="card-text text-muted small mb-2">
                {{ Str::limit($producto->descripcion_corta, 80) }}
            </p>
        @endif

        <!-- Categorías -->
        @if($producto->categorias->count() > 0)
            <div class="mb-2">
                @foreach($producto->categorias->take(2) as $categoria)
                    <span class="badge rounded-pill me-1" 
                          style="background-color: {{ $categoria->color }}15; color: {{ $categoria->color }}; border: 1px solid {{ $categoria->color }}30;">
                        {{ $categoria->nombre }}
                    </span>
                @endforeach
                @if($producto->categorias->count() > 2)
                    <span class="badge bg-light text-muted">+{{ $producto->categorias->count() - 2 }}</span>
                @endif
            </div>
        @endif

        <!-- Precio -->
        <div class="mb-3 mt-auto">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="product-price">S/ {{ number_format($producto->precio_final, 2) }}</span>
                    @if($producto->precio_online && $producto->precio_online < $producto->producto->prod_precio_venta_1)
                        <br>
                        <small class="product-original-price">
                            S/ {{ number_format($producto->producto->prod_precio_venta_1, 2) }}
                        </small>
                    @endif
                </div>
                <div class="text-end">
                    @if($producto->tiene_stock)
                        <small class="text-success">
                            <i class="fas fa-check-circle me-1"></i>Disponible
                        </small>
                    @else
                        <small class="text-danger">
                            <i class="fas fa-times-circle me-1"></i>Sin stock
                        </small>
                    @endif
                </div>
            </div>
        </div>

        <!-- Botones de acción -->
        <div class="d-grid gap-2">
            @if($producto->tiene_stock)
                <button type="button" 
                        class="btn btn-primary btn-cart agregar-carrito" 
                        data-producto="{{ $producto->id }}"
                        data-nombre="{{ $producto->nombre_completo }}"
                        data-precio="{{ $producto->precio_final }}">
                    <i class="fas fa-shopping-cart me-2"></i>Agregar al Carrito
                </button>
            @else
                <button type="button" class="btn btn-secondary btn-cart" disabled>
                    <i class="fas fa-times me-2"></i>Sin Stock
                </button>
            @endif
            
            <a href="{{ route($theme . '.productos.show', $producto->slug) }}" 
               class="btn btn-outline-primary btn-sm">
                <i class="fas fa-info-circle me-2"></i>Ver Detalles
            </a>
        </div>
    </div>

    <!-- Footer con información adicional -->
    <div class="card-footer bg-transparent border-0 pt-0">
        <div class="d-flex justify-content-between align-items-center">
            <small class="text-muted">
                <i class="fas fa-box me-1"></i>Stock: {{ $producto->stock_disponible }}
            </small>
            @if($producto->tags && count($producto->tags) > 0)
                <small class="text-muted" title="{{ implode(', ', $producto->tags) }}">
                    <i class="fas fa-tags me-1"></i>{{ count($producto->tags) }} etiquetas
                </small>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Agregar al carrito
    $('.agregar-carrito').click(function() {
        const btn = $(this);
        const productoId = btn.data('producto');
        const nombre = btn.data('nombre');
        const precio = btn.data('precio');

        // Deshabilitar botón temporalmente
        btn.prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin me-2"></i>Agregando...');

        // Agregar al carrito via AJAX
        $.ajax({
            url: '{{ route($theme . ".carrito.agregar") }}',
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

                // Restaurar texto original después de 2 segundos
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

    // Toggle favoritos
    $('.toggle-favorito').click(function() {
        const btn = $(this);
        const productoId = btn.data('producto');

        // Verificar si el usuario está autenticado
        @guest('cliente')
            toastr.warning('Debes iniciar sesión para agregar favoritos');
            window.location.href = '{{ route($theme . ".login") }}';
            return;
        @endguest

        $.ajax({
            url: '{{ route($theme . ".favoritos.toggle") }}',
            method: 'POST',
            data: {
                producto_id: productoId,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.action === 'added') {
                    btn.addClass('text-danger');
                    toastr.success(response.message);
                } else {
                    btn.removeClass('text-danger');
                    toastr.info(response.message);
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                toastr.error(response.message || 'Error al procesar favorito');
            }
        });
    });
});
</script>
@endpush
