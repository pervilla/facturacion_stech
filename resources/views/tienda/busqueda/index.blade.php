@extends('layouts.tienda')

@section('title', 'Resultados de búsqueda' . ($termino ? ' para "' . $termino . '"' : ''))

@section('content')
<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('tienda.index') }}">Inicio</a></li>
            <li class="breadcrumb-item"><a href="{{ route('tienda.productos.index') }}">Productos</a></li>
            <li class="breadcrumb-item active">
                @if($termino)
                    Búsqueda: "{{ $termino }}"
                @else
                    Búsqueda
                @endif
            </li>
        </ol>
    </nav>

    <!-- Header de resultados -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="h3 mb-2">
                        @if($termino)
                            Resultados para "<span class="text-primary">{{ $termino }}</span>"
                        @else
                            Todos los productos
                        @endif
                    </h1>
                    <p class="text-muted mb-0">
                        {{ $productos->count() }} {{ $productos->count() == 1 ? 'producto encontrado' : 'productos encontrados' }}
                        @if($termino)
                            <small class="ms-2">(búsqueda completada)</small>
                        @endif
                    </p>
                </div>
                
                <!-- Controles de vista -->
                <div class="d-flex align-items-center gap-2">
                    <div class="btn-group" role="group">
                        <input type="radio" class="btn-check" name="vista" id="vista-grid" value="grid" 
                               {{ request('vista', 'grid') == 'grid' ? 'checked' : '' }}>
                        <label class="btn btn-outline-secondary btn-sm" for="vista-grid">
                            <i class="fas fa-th"></i>
                        </label>
                        
                        <input type="radio" class="btn-check" name="vista" id="vista-lista" value="lista"
                               {{ request('vista') == 'lista' ? 'checked' : '' }}>
                        <label class="btn btn-outline-secondary btn-sm" for="vista-lista">
                            <i class="fas fa-list"></i>
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Sidebar de filtros -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Filtros
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('tienda.busqueda.index') }}" id="filtros-form">
                        <!-- Mantener término de búsqueda -->
                        @if($termino)
                            <input type="hidden" name="q" value="{{ $termino }}">
                        @endif
                        
                        <!-- Filtro por categoría -->
                        @if($categorias->count() > 0)
                        <div class="mb-4">
                            <h6 class="fw-bold mb-3">Categorías</h6>
                            <div class="category-filters">
                                @foreach($categorias as $cat)
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="categoria" 
                                           value="{{ $cat->slug }}" id="cat-{{ $cat->id }}"
                                           {{ request('categoria') == $cat->slug ? 'checked' : '' }}>
                                    <label class="form-check-label d-flex justify-content-between align-items-center" 
                                           for="cat-{{ $cat->id }}">
                                        <span>
                                            <span class="category-color" style="background-color: {{ $cat->color }}"></span>
                                            {{ $cat->nombre }}
                                        </span>
                                        <small class="text-muted">({{ $cat->productos_count }})</small>
                                    </label>
                                </div>
                                @endforeach
                                
                                @if(request('categoria'))
                                <div class="mt-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="limpiarCategoria()">
                                        <i class="fas fa-times me-1"></i>Limpiar
                                    </button>
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif

                        <!-- Filtro por precio -->
                        <div class="mb-4">
                            <h6 class="fw-bold mb-3">Rango de Precio</h6>
                            <div class="row">
                                <div class="col-6">
                                    <label class="form-label small">Desde</label>
                                    <input type="number" class="form-control form-control-sm" 
                                           name="precio_min" value="{{ request('precio_min') }}" 
                                           placeholder="0" min="0" step="0.01">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Hasta</label>
                                    <input type="number" class="form-control form-control-sm" 
                                           name="precio_max" value="{{ request('precio_max') }}" 
                                           placeholder="1000" min="0" step="0.01">
                                </div>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted">
                                    Precios desde S/ 1.00 hasta S/ 500.00
                                </small>
                            </div>
                        </div>

                        <!-- Botones de acción -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-search me-2"></i>Aplicar Filtros
                            </button>
                            @if(request()->hasAny(['categoria', 'precio_min', 'precio_max']))
                            <a href="{{ route('tienda.busqueda.index', ['q' => $termino]) }}"
                               class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times me-2"></i>Limpiar Filtros
                            </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <!-- Búsquedas relacionadas -->
            @if($sugerencias && count($sugerencias) > 0)
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0">Búsquedas relacionadas</h6>
                </div>
                <div class="card-body">
                    @foreach($sugerencias as $sugerencia)
                    <a href="{{ $sugerencia['url'] }}" class="d-block text-decoration-none mb-2">
                        <small class="text-muted">
                            @if($sugerencia['tipo'] == 'categoria')
                                <i class="fas fa-tag me-1"></i>
                            @else
                                <i class="fas fa-box me-1"></i>
                            @endif
                            {{ $sugerencia['texto'] }}
                        </small>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <!-- Contenido principal -->
        <div class="col-lg-9">
            <!-- Barra de ordenamiento -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="d-flex align-items-center">
                        <label class="form-label me-2 mb-0">Ordenar por:</label>
                        <select class="form-select form-select-sm" style="width: auto;" onchange="cambiarOrden(this.value)">
                            <option value="relevancia" {{ request('ordenar', 'relevancia') == 'relevancia' ? 'selected' : '' }}>
                                Relevancia
                            </option>
                            <option value="nombre_asc" {{ request('ordenar') == 'nombre_asc' ? 'selected' : '' }}>
                                Nombre A-Z
                            </option>
                            <option value="nombre_desc" {{ request('ordenar') == 'nombre_desc' ? 'selected' : '' }}>
                                Nombre Z-A
                            </option>
                            <option value="precio_asc" {{ request('ordenar') == 'precio_asc' ? 'selected' : '' }}>
                                Precio: Menor a Mayor
                            </option>
                            <option value="precio_desc" {{ request('ordenar') == 'precio_desc' ? 'selected' : '' }}>
                                Precio: Mayor a Menor
                            </option>
                            <option value="nuevo" {{ request('ordenar') == 'nuevo' ? 'selected' : '' }}>
                                Más Recientes
                            </option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex align-items-center justify-content-md-end">
                        <label class="form-label me-2 mb-0">Mostrar:</label>
                        <select class="form-select form-select-sm" style="width: auto;" onchange="cambiarPorPagina(this.value)">
                            <option value="12" {{ request('por_pagina', 12) == 12 ? 'selected' : '' }}>12</option>
                            <option value="24" {{ request('por_pagina') == 24 ? 'selected' : '' }}>24</option>
                            <option value="48" {{ request('por_pagina') == 48 ? 'selected' : '' }}>48</option>
                        </select>
                        <span class="ms-2 small text-muted">por página</span>
                    </div>
                </div>
            </div>

            <!-- Resultados -->
            @if($productos->count() > 0)
                <div id="productos-container" class="vista-{{ request('vista', 'grid') }}">
                    @if(request('vista') == 'lista')
                        <!-- Vista de lista -->
                        <div class="productos-lista">
                            @foreach($productos as $producto)
                            <div class="card mb-3 producto-item">
                                <div class="row g-0">
                                    <div class="col-md-3">
                                        <div class="position-relative">
                                            <img src="{{ $producto->imagen_principal }}" 
                                                 alt="{{ $producto->nombre_completo }}" 
                                                 class="img-fluid rounded-start h-100"
                                                 style="object-fit: cover; min-height: 200px;">
                                            
                                            @if($producto->destacado)
                                                <div class="badge-destacado">
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="fas fa-star me-1"></i>Destacado
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-9">
                                        <div class="card-body h-100 d-flex flex-column">
                                            <div class="mb-2">
                                                <small class="text-muted fw-bold">{{ $producto->codigo }}</small>
                                            </div>
                                            
                                            <h5 class="card-title">
                                                <a href="{{ route('tienda.productos.show', $producto->slug) }}" 
                                                   class="text-decoration-none">
                                                    {{ $producto->nombre_completo }}
                                                </a>
                                            </h5>
                                            
                                            @if($producto->descripcion_corta)
                                                <p class="card-text text-muted">
                                                    {{ Str::limit($producto->descripcion_corta, 150) }}
                                                </p>
                                            @endif
                                            
                                            <!-- Categorías -->
                                            <div class="mb-3">
                                                @foreach($producto->categorias->take(3) as $categoria)
                                                    <span class="badge rounded-pill me-1" 
                                                          style="background-color: {{ $categoria->color }}15; color: {{ $categoria->color }}; border: 1px solid {{ $categoria->color }}30;">
                                                        {{ $categoria->nombre }}
                                                    </span>
                                                @endforeach
                                            </div>
                                            
                                            <div class="mt-auto">
                                                <div class="row align-items-center">
                                                    <div class="col-md-6">
                                                        <div class="precio-container">
                                                            <span class="h5 text-primary mb-0">
                                                                S/ {{ number_format($producto->precio_final, 2) }}
                                                            </span>
                                                        </div>
                                                        <div class="stock-info">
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
                                                    <div class="col-md-6">
                                                        <div class="d-flex gap-2 justify-content-md-end">
                                                            @auth('cliente')
                                                                <button type="button" 
                                                                        class="btn btn-outline-danger btn-sm toggle-favorito" 
                                                                        data-producto="{{ $producto->id }}"
                                                                        title="Agregar a favoritos">
                                                                    <i class="fas fa-heart"></i>
                                                                </button>
                                                            @endauth
                                                            
                                                            @if($producto->tiene_stock)
                                                                <button type="button" 
                                                                        class="btn btn-primary btn-sm agregar-carrito" 
                                                                        data-producto="{{ $producto->id }}"
                                                                        data-nombre="{{ $producto->nombre_completo }}"
                                                                        data-precio="{{ $producto->precio_final }}">
                                                                    <i class="fas fa-shopping-cart me-1"></i>Agregar
                                                                </button>
                                                            @else
                                                                <button type="button" class="btn btn-secondary btn-sm" disabled>
                                                                    Sin Stock
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <!-- Vista de grid -->
                        <div class="row productos-grid">
                            @foreach($productos as $producto)
                            <div class="col-lg-4 col-md-6 mb-4">
                                @include('tienda.partials.product-card', ['producto' => $producto])
                            </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Paginación -->
                @if($productos->hasPages())
                <div class="d-flex justify-content-center mt-4">
                    {{ $productos->appends(request()->query())->links() }}
                </div>
                @endif
            @else
                <!-- Sin resultados -->
                <div class="text-center py-5">
                    <i class="fas fa-search fa-4x text-muted mb-3"></i>
                    <h4>No se encontraron productos</h4>
                    @if($termino)
                        <p class="text-muted">
                            No encontramos productos que coincidan con "<strong>{{ $termino }}</strong>"
                        </p>
                        <div class="mt-4">
                            <h6>Sugerencias:</h6>
                            <ul class="list-unstyled">
                                <li>• Verifica la ortografía de las palabras</li>
                                <li>• Intenta con términos más generales</li>
                                <li>• Usa menos palabras en tu búsqueda</li>
                                <li>• Explora nuestras categorías</li>
                            </ul>
                        </div>
                    @else
                        <p class="text-muted">Intenta ajustar los filtros de búsqueda</p>
                    @endif
                    
                    <div class="mt-4">
                        <a href="{{ route('tienda.productos.index') }}" class="btn btn-primary me-2">
                            <i class="fas fa-pills me-2"></i>Ver Todos los Productos
                        </a>
                        <a href="{{ route('tienda.index') }}" class="btn btn-outline-primary">
                            <i class="fas fa-home me-2"></i>Ir al Inicio
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.category-color {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    margin-right: 8px;
}

.vista-lista .productos-lista .card {
    transition: all 0.3s ease;
}

.vista-lista .productos-lista .card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.badge-destacado {
    position: absolute;
    top: 10px;
    left: 10px;
    z-index: 2;
}

.precio-container {
    margin-bottom: 5px;
}

.stock-info {
    font-size: 0.875rem;
}

.category-filters .form-check-label {
    cursor: pointer;
    width: 100%;
}

.category-filters .form-check-label:hover {
    background-color: #f8f9fa;
    border-radius: 4px;
    padding: 2px 4px;
}

@media (max-width: 768px) {
    .vista-lista .productos-lista .card .row {
        flex-direction: column;
    }
    
    .vista-lista .productos-lista .card .col-md-3,
    .vista-lista .productos-lista .card .col-md-9 {
        flex: 0 0 100%;
        max-width: 100%;
    }
}
</style>
@endpush

@push('scripts')
<script>
function cambiarOrden(valor) {
    const url = new URL(window.location);
    url.searchParams.set('ordenar', valor);
    url.searchParams.delete('page'); // Reset pagination
    window.location.href = url.toString();
}

function cambiarPorPagina(valor) {
    const url = new URL(window.location);
    url.searchParams.set('por_pagina', valor);
    url.searchParams.delete('page'); // Reset pagination
    window.location.href = url.toString();
}

function limpiarCategoria() {
    const url = new URL(window.location);
    url.searchParams.delete('categoria');
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

$(document).ready(function() {
    // Cambiar vista
    $('input[name="vista"]').change(function() {
        const vista = $(this).val();
        const url = new URL(window.location);
        url.searchParams.set('vista', vista);
        window.location.href = url.toString();
    });

    // Auto-submit filtros cuando cambian los precios
    $('input[name="precio_min"], input[name="precio_max"]').on('change', function() {
        // Opcional: auto-submit después de un delay
        // setTimeout(() => $('#filtros-form').submit(), 1000);
    });

    // Incluir scripts de product-card
    @include('tienda.partials.product-card-scripts')
});
</script>
@endpush
