@extends('layouts.tienda')

@section('title', $producto->nombre_completo . ' - Farmacia Online')

@section('content')
<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('tienda.index') }}">Inicio</a></li>
            <li class="breadcrumb-item"><a href="{{ route('tienda.productos.index') }}">Productos</a></li>
            @if($producto->categorias->first())
                <li class="breadcrumb-item">
                    <a href="{{ route('tienda.categorias.show', $producto->categorias->first()->slug) }}">
                        {{ $producto->categorias->first()->nombre }}
                    </a>
                </li>
            @endif
            <li class="breadcrumb-item active">{{ $producto->codigo }}</li>
        </ol>
    </nav>

    <div class="row">
        <!-- Imágenes del producto -->
        <div class="col-lg-6 mb-4">
            <div class="product-images">
                @if($producto->imagenes && count($producto->imagenes) > 0)
                    <!-- Imagen principal -->
                    <div class="main-image mb-3">
                        <img id="imagen-principal" src="{{ $producto->imagenes[0] }}" 
                             alt="{{ $producto->nombre_completo }}" 
                             class="img-fluid rounded shadow-sm w-100"
                             style="height: 400px; object-fit: cover;">
                    </div>
                    
                    <!-- Miniaturas -->
                    @if(count($producto->imagenes) > 1)
                    <div class="thumbnails">
                        <div class="row">
                            @foreach($producto->imagenes as $index => $imagen)
                            <div class="col-3 mb-2">
                                <img src="{{ $imagen }}" 
                                     alt="Imagen {{ $index + 1 }}" 
                                     class="img-fluid rounded thumbnail {{ $index === 0 ? 'active' : '' }}"
                                     style="height: 80px; object-fit: cover; cursor: pointer; border: 2px solid {{ $index === 0 ? '#007bff' : 'transparent' }};"
                                     onclick="cambiarImagenPrincipal('{{ $imagen }}', this)">
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                @else
                    <div class="main-image">
                        <img src="{{ $producto->imagen_principal }}" 
                             alt="{{ $producto->nombre_completo }}" 
                             class="img-fluid rounded shadow-sm w-100"
                             style="height: 400px; object-fit: cover;">
                    </div>
                @endif
            </div>
        </div>

        <!-- Información del producto -->
        <div class="col-lg-6">
            <div class="product-info">
                <!-- Badges -->
                <div class="mb-3">
                    @if($producto->destacado)
                        <span class="badge bg-warning text-dark me-2">
                            <i class="fas fa-star me-1"></i>Destacado
                        </span>
                    @endif
                    @if($producto->tiene_stock)
                        <span class="badge bg-success">
                            <i class="fas fa-check me-1"></i>Disponible
                        </span>
                    @else
                        <span class="badge bg-danger">
                            <i class="fas fa-times me-1"></i>Sin Stock
                        </span>
                    @endif
                </div>

                <!-- Código -->
                <p class="text-muted mb-2">
                    <strong>Código:</strong> {{ $producto->codigo }}
                </p>

                <!-- Nombre -->
                <h1 class="h2 fw-bold mb-3">{{ $producto->nombre_completo }}</h1>

                <!-- Descripción corta -->
                @if($producto->descripcion_corta)
                    <p class="lead text-muted mb-4">{{ $producto->descripcion_corta }}</p>
                @endif

                <!-- Categorías -->
                @if($producto->categorias->count() > 0)
                    <div class="mb-3">
                        <strong>Categorías:</strong>
                        @foreach($producto->categorias as $categoria)
                            <a href="{{ route('tienda.categorias.show', $categoria->slug) }}" 
                               class="badge rounded-pill text-decoration-none me-1"
                               style="background-color: {{ $categoria->color }}15; color: {{ $categoria->color }}; border: 1px solid {{ $categoria->color }}30;">
                                {{ $categoria->nombre }}
                            </a>
                        @endforeach
                    </div>
                @endif

                <!-- Precio -->
                <div class="price-section mb-4">
                    <div class="d-flex align-items-center">
                        <span class="h3 text-primary fw-bold me-3">
                            S/ {{ number_format($producto->precio_final, 2) }}
                        </span>
                        @if($producto->precio_online && $producto->precio_online < $producto->producto->prod_precio_venta_1)
                            <span class="text-muted text-decoration-line-through">
                                S/ {{ number_format($producto->producto->prod_precio_venta_1, 2) }}
                            </span>
                            <span class="badge bg-danger ms-2">
                                @php
                                    $descuento = round((($producto->producto->prod_precio_venta_1 - $producto->precio_online) / $producto->producto->prod_precio_venta_1) * 100);
                                @endphp
                                -{{ $descuento }}% OFF
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Stock -->
                <div class="stock-info mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-box me-2"></i>
                        <span>Stock disponible: <strong>{{ $producto->stock_disponible }}</strong> unidades</span>
                    </div>
                </div>

                <!-- Cantidad y agregar al carrito -->
                @if($producto->tiene_stock)
                    <div class="add-to-cart mb-4">
                        <div class="row align-items-center">
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Cantidad:</label>
                                <div class="input-group">
                                    <button class="btn btn-outline-secondary" type="button" onclick="cambiarCantidad(-1)">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" id="cantidad" class="form-control text-center" 
                                           value="{{ $cantidadEnCarrito > 0 ? $cantidadEnCarrito : 1 }}" 
                                           min="1" max="{{ $producto->stock_disponible }}">
                                    <button class="btn btn-outline-secondary" type="button" onclick="cambiarCantidad(1)">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="d-grid gap-2">
                                    <button type="button" class="btn btn-primary btn-lg agregar-carrito"
                                            data-producto="{{ $producto->id }}"
                                            data-nombre="{{ $producto->nombre_completo }}"
                                            data-precio="{{ $producto->precio_final }}">
                                        <i class="fas fa-shopping-cart me-2"></i>
                                        {{ $cantidadEnCarrito > 0 ? 'Actualizar Carrito' : 'Agregar al Carrito' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Este producto no está disponible en este momento.
                    </div>
                @endif

                <!-- Acciones adicionales -->
                <div class="product-actions mb-4">
                    <div class="row">
                        @auth('cliente')
                            <div class="col-6">
                                <button type="button" class="btn btn-outline-danger w-100 toggle-favorito {{ $esFavorito ? 'active' : '' }}"
                                        data-producto="{{ $producto->id }}">
                                    <i class="fas fa-heart me-2"></i>
                                    {{ $esFavorito ? 'En Favoritos' : 'Agregar a Favoritos' }}
                                </button>
                            </div>
                        @endauth
                        <div class="col-{{ auth('cliente')->check() ? '6' : '12' }}">
                            <button type="button" class="btn btn-outline-primary w-100" onclick="compartirProducto()">
                                <i class="fas fa-share-alt me-2"></i>Compartir
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tags -->
                @if($producto->tags && count($producto->tags) > 0)
                    <div class="product-tags mb-4">
                        <strong>Etiquetas:</strong>
                        @foreach($producto->tags as $tag)
                            <span class="badge bg-light text-dark me-1">#{{ $tag }}</span>
                        @endforeach
                    </div>
                @endif

                <!-- Información de envío -->
                <div class="shipping-info">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">
                                <i class="fas fa-shipping-fast text-primary me-2"></i>Información de Envío
                            </h6>
                            <ul class="list-unstyled mb-0">
                                <li><i class="fas fa-check text-success me-2"></i>Envío gratis en compras mayores a S/ 50</li>
                                <li><i class="fas fa-clock text-info me-2"></i>Entrega en 24-48 horas en Lima</li>
                                <li><i class="fas fa-shield-alt text-warning me-2"></i>Productos garantizados</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Descripción detallada -->
    @if($producto->descripcion_larga)
    <div class="row mt-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>Descripción Detallada
                    </h4>
                </div>
                <div class="card-body">
                    <p class="mb-0">{{ $producto->descripcion_larga }}</p>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Productos relacionados -->
    @if($productosRelacionados->count() > 0)
    <div class="row mt-5">
        <div class="col-12">
            <h3 class="mb-4">Productos Relacionados</h3>
            <div class="row">
                @foreach($productosRelacionados as $relacionado)
                <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                    @include('tienda.partials.product-card', ['producto' => $relacionado])
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function cambiarImagenPrincipal(src, thumbnail) {
    document.getElementById('imagen-principal').src = src;
    
    // Actualizar bordes de miniaturas
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.style.border = '2px solid transparent';
    });
    thumbnail.style.border = '2px solid #007bff';
}

function cambiarCantidad(delta) {
    const input = document.getElementById('cantidad');
    const nuevaCantidad = parseInt(input.value) + delta;
    const max = parseInt(input.max);
    
    if (nuevaCantidad >= 1 && nuevaCantidad <= max) {
        input.value = nuevaCantidad;
    }
}

function compartirProducto() {
    if (navigator.share) {
        navigator.share({
            title: '{{ $producto->nombre_completo }}',
            text: '{{ $producto->descripcion_corta }}',
            url: window.location.href
        });
    } else {
        // Fallback: copiar URL al portapapeles
        navigator.clipboard.writeText(window.location.href).then(() => {
            toastr.success('URL copiada al portapapeles');
        });
    }
}

$(document).ready(function() {
    // Agregar al carrito
    $('.agregar-carrito').click(function() {
        const btn = $(this);
        const productoId = btn.data('producto');
        const nombre = btn.data('nombre');
        const cantidad = $('#cantidad').val();

        btn.prop('disabled', true);
        const originalText = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin me-2"></i>Agregando...');

        // Agregar al carrito via AJAX
        $.ajax({
            url: '{{ route("tienda.carrito.agregar") }}',
            method: 'POST',
            data: {
                producto_id: productoId,
                cantidad: cantidad,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                btn.prop('disabled', false);
                btn.html('<i class="fas fa-check me-2"></i>Agregado al Carrito');
                toastr.success(response.message);

                // Actualizar contador del carrito
                $('#cart-count').text(response.total_items);

                // Cambiar texto del botón
                setTimeout(() => {
                    btn.html('<i class="fas fa-shopping-cart me-2"></i>Actualizar Carrito');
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

        $.ajax({
            url: '{{ route("tienda.favoritos.toggle") }}',
            method: 'POST',
            data: {
                producto_id: productoId,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.action === 'added') {
                    btn.addClass('active');
                    btn.html('<i class="fas fa-heart me-2"></i>En Favoritos');
                    toastr.success(response.message);
                } else {
                    btn.removeClass('active');
                    btn.html('<i class="fas fa-heart me-2"></i>Agregar a Favoritos');
                    toastr.info(response.message);
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                toastr.error(response.message || 'Error al procesar favorito');
            }
        });
    });

    // Validar cantidad
    $('#cantidad').on('input', function() {
        const valor = parseInt($(this).val());
        const max = parseInt($(this).attr('max'));
        
        if (valor > max) {
            $(this).val(max);
            toastr.warning(`Stock máximo disponible: ${max}`);
        } else if (valor < 1) {
            $(this).val(1);
        }
    });
});
</script>
@endpush
