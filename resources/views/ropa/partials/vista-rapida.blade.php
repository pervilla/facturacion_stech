{{-- Vista rápida del producto --}}
<div class="row">
    <!-- Imagen del producto -->
    <div class="col-md-6">
        <div class="product-image-container">
            <img src="{{ $producto->imagen_principal }}" 
                 alt="{{ $producto->nombre_completo }}" 
                 class="img-fluid rounded">
            
            @if($producto->destacado)
                <div class="badge-destacado">
                    <span class="badge bg-warning text-dark">
                        <i class="fas fa-star me-1"></i>Destacado
                    </span>
                </div>
            @endif
        </div>
    </div>
    
    <!-- Información del producto -->
    <div class="col-md-6">
        <div class="product-info">
            <!-- Código -->
            <div class="mb-2">
                <small class="text-muted fw-bold">{{ $producto->codigo }}</small>
            </div>
            
            <!-- Nombre -->
            <h4 class="product-title mb-3">{{ $producto->nombre_completo }}</h4>
            
            <!-- Categorías -->
            @if($producto->categorias->count() > 0)
                <div class="mb-3">
                    @foreach($producto->categorias as $categoria)
                        <span class="badge rounded-pill me-1" 
                              style="background-color: {{ $categoria->color }}15; color: {{ $categoria->color }}; border: 1px solid {{ $categoria->color }}30;">
                            {{ $categoria->nombre }}
                        </span>
                    @endforeach
                </div>
            @endif
            
            <!-- Precio -->
            <div class="price-container mb-3">
                <div class="current-price">
                    <span class="h3 text-primary mb-0">S/ {{ number_format($producto->precio_final, 2) }}</span>
                </div>
                @if($producto->precio_online && $producto->precio_base != $producto->precio_online)
                    <div class="original-price">
                        <small class="text-muted text-decoration-line-through">
                            S/ {{ number_format($producto->precio_base, 2) }}
                        </small>
                        <small class="text-success ms-2">
                            ¡Oferta especial online!
                        </small>
                    </div>
                @endif
            </div>
            
            <!-- Stock -->
            <div class="stock-info mb-3">
                @if($producto->tiene_stock)
                    <span class="badge bg-success">
                        <i class="fas fa-check-circle me-1"></i>Disponible
                    </span>
                    <small class="text-muted ms-2">Stock: {{ $producto->stock_disponible }} unidades</small>
                @else
                    <span class="badge bg-danger">
                        <i class="fas fa-times-circle me-1"></i>Sin stock
                    </span>
                @endif
            </div>
            
            <!-- Descripción corta -->
            @if($producto->descripcion_corta)
                <div class="description mb-4">
                    <p class="text-muted">{{ $producto->descripcion_corta }}</p>
                </div>
            @endif
            
            <!-- Acciones -->
            <div class="product-actions">
                <div class="row">
                    <div class="col-12 mb-3">
                        @if($producto->tiene_stock)
                            <button type="button" 
                                    class="btn btn-primary btn-lg w-100 agregar-carrito" 
                                    data-producto="{{ $producto->id }}"
                                    data-nombre="{{ $producto->nombre_completo }}"
                                    data-precio="{{ $producto->precio_final }}">
                                <i class="fas fa-shopping-cart me-2"></i>Agregar al Carrito
                            </button>
                        @else
                            <button type="button" class="btn btn-secondary btn-lg w-100" disabled>
                                <i class="fas fa-times me-2"></i>Sin Stock
                            </button>
                        @endif
                    </div>
                    
                    <div class="col-6">
                        @auth('cliente')
                            <button type="button" 
                                    class="btn btn-outline-danger w-100 toggle-favorito" 
                                    data-producto="{{ $producto->id }}"
                                    title="Agregar a favoritos">
                                <i class="fas fa-heart me-1"></i>Favorito
                            </button>
                        @else
                            <a href="{{ route('tienda.login') }}" class="btn btn-outline-danger w-100">
                                <i class="fas fa-heart me-1"></i>Favorito
                            </a>
                        @endauth
                    </div>
                    
                    <div class="col-6">
                        <a href="{{ route('tienda.productos.show', $producto->slug) }}" 
                           class="btn btn-outline-primary w-100">
                            <i class="fas fa-eye me-1"></i>Ver Detalles
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.product-image-container {
    position: relative;
    overflow: hidden;
    border-radius: 8px;
}

.product-image-container img {
    transition: transform 0.3s ease;
}

.product-image-container:hover img {
    transform: scale(1.05);
}

.badge-destacado {
    position: absolute;
    top: 10px;
    left: 10px;
    z-index: 2;
}

.product-title {
    color: #333;
    font-weight: 600;
    line-height: 1.3;
}

.price-container .current-price {
    margin-bottom: 5px;
}

.stock-info {
    padding: 10px 0;
    border-top: 1px solid #eee;
    border-bottom: 1px solid #eee;
}

.description {
    line-height: 1.6;
}

.product-actions .btn {
    border-radius: 6px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.product-actions .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

@media (max-width: 768px) {
    .product-actions .col-6 {
        margin-bottom: 10px;
    }
}
</style>
