@extends('layouts.tienda')

@section('title', 'Catálogo de Productos - Farmacia Online')

@section('content')
<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('tienda.index') }}">Inicio</a></li>
            <li class="breadcrumb-item active">Productos</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h1 class="fw-bold">Catálogo de Productos</h1>
            <p class="text-muted">Encuentra los mejores productos para tu salud y bienestar</p>
        </div>
        <div class="col-md-6 text-md-end">
            <p class="mb-0">
                <strong>{{ $productos->total() }}</strong> productos encontrados
                @if(request('buscar'))
                    para "<strong>{{ request('buscar') }}</strong>"
                @endif
            </p>
        </div>
    </div>

    <div class="row">
        <!-- Sidebar con filtros -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Filtros
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" id="filtros-form">
                        <!-- Búsqueda -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Buscar</label>
                            <input type="text" name="buscar" class="form-control" 
                                   placeholder="Nombre o código..." 
                                   value="{{ request('buscar') }}">
                        </div>

                        <!-- Categorías -->
                        @if($categorias->count() > 0)
                        <div class="mb-3">
                            <label class="form-label fw-bold">Categorías</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="categoria" value="" id="cat-todas"
                                       {{ !request('categoria') ? 'checked' : '' }}>
                                <label class="form-check-label" for="cat-todas">
                                    Todas las categorías
                                </label>
                            </div>
                            @foreach($categorias as $categoria)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="categoria" 
                                       value="{{ $categoria->slug }}" id="cat-{{ $categoria->id }}"
                                       {{ request('categoria') == $categoria->slug ? 'checked' : '' }}>
                                <label class="form-check-label" for="cat-{{ $categoria->id }}">
                                    <span class="badge rounded-pill me-2" 
                                          style="background-color: {{ $categoria->color }};">
                                        {{ $categoria->productos_count }}
                                    </span>
                                    {{ $categoria->nombre }}
                                </label>
                            </div>
                            @endforeach
                        </div>
                        @endif

                        <!-- Rango de precios -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Precio</label>
                            <div class="row">
                                <div class="col-6">
                                    <input type="number" name="precio_min" class="form-control form-control-sm" 
                                           placeholder="Mín" step="0.01" min="0" 
                                           value="{{ request('precio_min') }}">
                                </div>
                                <div class="col-6">
                                    <input type="number" name="precio_max" class="form-control form-control-sm" 
                                           placeholder="Máx" step="0.01" min="0" 
                                           value="{{ request('precio_max') }}">
                                </div>
                            </div>
                            <small class="text-muted">
                                Rango: S/ {{ number_format($precioMin, 2) }} - S/ {{ number_format($precioMax, 2) }}
                            </small>
                        </div>

                        <!-- Solo destacados -->
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="destacados" value="1" 
                                       id="solo-destacados" {{ request('destacados') ? 'checked' : '' }}>
                                <label class="form-check-label" for="solo-destacados">
                                    <i class="fas fa-star text-warning me-1"></i>Solo destacados
                                </label>
                            </div>
                        </div>

                        <!-- Botones -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Aplicar Filtros
                            </button>
                            <a href="{{ route('tienda.productos.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Limpiar
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Banner promocional -->
            <div class="card mt-4 bg-primary text-white">
                <div class="card-body text-center">
                    <i class="fas fa-shipping-fast fa-2x mb-2"></i>
                    <h6>Envío Gratis</h6>
                    <p class="small mb-0">En compras mayores a S/ 50</p>
                </div>
            </div>
        </div>

        <!-- Contenido principal -->
        <div class="col-lg-9">
            <!-- Barra de herramientas -->
            <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded">
                <div class="d-flex align-items-center">
                    <span class="me-3">Ordenar por:</span>
                    <select name="orden" class="form-select form-select-sm" style="width: auto;" onchange="aplicarOrden(this.value)">
                        <option value="relevancia" {{ request('orden') == 'relevancia' ? 'selected' : '' }}>Relevancia</option>
                        <option value="nombre" {{ request('orden') == 'nombre' ? 'selected' : '' }}>Nombre A-Z</option>
                        <option value="precio_asc" {{ request('orden') == 'precio_asc' ? 'selected' : '' }}>Precio: Menor a Mayor</option>
                        <option value="precio_desc" {{ request('orden') == 'precio_desc' ? 'selected' : '' }}>Precio: Mayor a Menor</option>
                        <option value="recientes" {{ request('orden') == 'recientes' ? 'selected' : '' }}>Más Recientes</option>
                    </select>
                </div>
                
                <div class="d-flex align-items-center">
                    <span class="me-2">Vista:</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-secondary active" id="vista-grid" onclick="cambiarVista('grid')">
                            <i class="fas fa-th"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="vista-lista" onclick="cambiarVista('lista')">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Productos -->
            @if($productos->count() > 0)
                <div id="productos-container">
                    <div class="row" id="productos-grid">
                        @foreach($productos as $producto)
                        <div class="col-lg-4 col-md-6 mb-4 producto-item">
                            @include('tienda.partials.product-card', ['producto' => $producto])
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Paginación -->
                @if($productos->hasPages())
                <div class="d-flex justify-content-center mt-4">
                    {{ $productos->links() }}
                </div>
                @endif
            @else
                <!-- Estado vacío -->
                <div class="text-center py-5">
                    <i class="fas fa-search fa-4x text-muted mb-3"></i>
                    <h4>No se encontraron productos</h4>
                    <p class="text-muted">
                        @if(request()->hasAny(['buscar', 'categoria', 'precio_min', 'precio_max', 'destacados']))
                            Intenta ajustar los filtros de búsqueda
                        @else
                            No hay productos disponibles en este momento
                        @endif
                    </p>
                    @if(request()->hasAny(['buscar', 'categoria', 'precio_min', 'precio_max', 'destacados']))
                        <a href="{{ route('tienda.productos.index') }}" class="btn btn-primary">
                            <i class="fas fa-times me-2"></i>Limpiar Filtros
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal de vista rápida -->
<div class="modal fade" id="modalVistaRapida" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Vista Rápida</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="vista-rapida-contenido">
                    <div class="text-center py-4">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function aplicarOrden(orden) {
    const url = new URL(window.location);
    url.searchParams.set('orden', orden);
    window.location.href = url.toString();
}

function cambiarVista(vista) {
    const grid = document.getElementById('productos-grid');
    const btnGrid = document.getElementById('vista-grid');
    const btnLista = document.getElementById('vista-lista');
    
    if (vista === 'lista') {
        grid.className = 'row';
        document.querySelectorAll('.producto-item').forEach(item => {
            item.className = 'col-12 mb-3 producto-item';
        });
        btnGrid.classList.remove('active');
        btnLista.classList.add('active');
    } else {
        grid.className = 'row';
        document.querySelectorAll('.producto-item').forEach(item => {
            item.className = 'col-lg-4 col-md-6 mb-4 producto-item';
        });
        btnLista.classList.remove('active');
        btnGrid.classList.add('active');
    }
    
    localStorage.setItem('vista-productos', vista);
}

// Aplicar filtros automáticamente al cambiar
document.querySelectorAll('#filtros-form input[type="radio"], #filtros-form input[type="checkbox"]').forEach(input => {
    input.addEventListener('change', function() {
        document.getElementById('filtros-form').submit();
    });
});

// Aplicar filtros de precio con delay
let timeoutPrecio;
document.querySelectorAll('input[name="precio_min"], input[name="precio_max"]').forEach(input => {
    input.addEventListener('input', function() {
        clearTimeout(timeoutPrecio);
        timeoutPrecio = setTimeout(() => {
            document.getElementById('filtros-form').submit();
        }, 1000);
    });
});

// Restaurar vista guardada
$(document).ready(function() {
    const vistaGuardada = localStorage.getItem('vista-productos');
    if (vistaGuardada === 'lista') {
        cambiarVista('lista');
    }
    
    // Lazy loading para imágenes
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.classList.remove('lazy');
                        imageObserver.unobserve(img);
                    }
                }
            });
        });

        document.querySelectorAll('img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });
    }
});

// Vista rápida de producto
function mostrarVistaRapida(productoId) {
    $('#modalVistaRapida').modal('show');
    
    $.get(`/tienda/productos/${productoId}/info-rapida`)
        .done(function(producto) {
            const contenido = `
                <div class="row">
                    <div class="col-md-6">
                        <img src="${producto.imagenes[0]}" alt="${producto.nombre}" class="img-fluid rounded">
                    </div>
                    <div class="col-md-6">
                        <h4>${producto.nombre}</h4>
                        <p class="text-muted">${producto.codigo}</p>
                        <p>${producto.descripcion_corta}</p>
                        <div class="mb-3">
                            <span class="h4 text-primary">S/ ${producto.precio.toFixed(2)}</span>
                            ${producto.precio_original > producto.precio ? 
                                `<span class="text-muted text-decoration-line-through ms-2">S/ ${producto.precio_original.toFixed(2)}</span>` : ''}
                        </div>
                        <div class="mb-3">
                            ${producto.categorias.map(cat => 
                                `<span class="badge me-1" style="background-color: ${cat.color};">${cat.nombre}</span>`
                            ).join('')}
                        </div>
                        <div class="d-grid gap-2">
                            ${producto.tiene_stock ? 
                                `<button class="btn btn-primary agregar-carrito" data-producto="${producto.id}">
                                    <i class="fas fa-shopping-cart me-2"></i>Agregar al Carrito
                                </button>` :
                                `<button class="btn btn-secondary" disabled>Sin Stock</button>`
                            }
                            <a href="${producto.url}" class="btn btn-outline-primary">Ver Detalles Completos</a>
                        </div>
                    </div>
                </div>
            `;
            $('#vista-rapida-contenido').html(contenido);
        })
        .fail(function() {
            $('#vista-rapida-contenido').html('<div class="alert alert-danger">Error al cargar la información del producto</div>');
        });
}
</script>
@endpush
