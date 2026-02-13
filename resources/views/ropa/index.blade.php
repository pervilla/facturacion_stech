@extends($layout)

@section('title', 'Farmacia Online - Tu salud es nuestra prioridad')

@section('content')
<!-- Hero Section -->
@if($productoBanner)
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-content fade-in">
                    <h1>Tu Farmacia de Confianza</h1>
                    <p class="lead">Encuentra los mejores productos para tu salud y bienestar. Entrega rápida y segura a tu domicilio.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="{{ route('tienda.productos.show', $productoBanner->slug) }}" class="btn btn-light btn-lg">
                            <i class="fas fa-star me-2"></i>Ver Producto Destacado
                        </a>
                        <a href="{{ route('tienda.productos.index') }}" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-pills me-2"></i>Ver Catálogo
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="text-center fade-in">
                    <div class="position-relative d-inline-block">
                         <img src="{{ asset($productoBanner->imagen_principal) }}" data-debug="{{ $productoBanner->imagen_principal }}" 
                             alt="{{ $productoBanner->nombre_completo }}" 
                             class="img-fluid rounded-3 shadow-lg"
                             style="max-height: 400px; object-fit: cover;">
                        <div class="position-absolute top-0 start-0 m-3">
                            <span class="badge bg-warning text-dark fs-6">
                                <i class="fas fa-star me-1"></i>Destacado
                            </span>
                        </div>
                        <div class="position-absolute bottom-0 end-0 m-3">
                            <span class="badge bg-light text-dark fs-5">
                                S/ {{ number_format($productoBanner->precio_final, 2) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@else
<section class="hero-section">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center">
                <div class="hero-content fade-in">
                    <h1>Bienvenido a tu Farmacia Online</h1>
                    <p class="lead">Productos de calidad para tu salud y bienestar</p>
                    <a href="{{ route('tienda.productos.index') }}" class="btn btn-light btn-lg">
                        <i class="fas fa-pills me-2"></i>Explorar Productos
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

<!-- Estadísticas -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-4 mb-4">
                <div class="fade-in">
                    <i class="fas fa-pills fa-3x text-primary mb-3"></i>
                    <h3 class="fw-bold">{{ $estadisticas['total_productos'] }}+</h3>
                    <p class="text-muted">Productos Disponibles</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="fade-in">
                    <i class="fas fa-tags fa-3x text-success mb-3"></i>
                    <h3 class="fw-bold">{{ $estadisticas['categorias_disponibles'] }}+</h3>
                    <p class="text-muted">Categorías</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="fade-in">
                    <i class="fas fa-shipping-fast fa-3x text-info mb-3"></i>
                    <h3 class="fw-bold">24-48h</h3>
                    <p class="text-muted">Entrega Rápida</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categorías -->
@if($categorias->count() > 0)
<section class="py-5">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12 text-center">
                <h2 class="fw-bold mb-3">Explora por Categorías</h2>
                <p class="text-muted">Encuentra exactamente lo que necesitas</p>
            </div>
        </div>
        <div class="row">
            @foreach($categorias as $categoria)
            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                <a href="{{ route('tienda.categorias.show', $categoria->slug) }}" class="text-decoration-none">
                    <div class="card category-card h-100 text-center p-4" 
                         style="background: linear-gradient(135deg, {{ $categoria->color }}15, {{ $categoria->color }}05);">
                        <div class="card-body">
                            @if($categoria->imagen)
                                <img src="{{ $categoria->imagen }}" alt="{{ $categoria->nombre }}" 
                                     class="mb-3" style="width: 60px; height: 60px; object-fit: cover; border-radius: 50%;">
                            @else
                                <div class="category-icon" style="color: {{ $categoria->color }};">
                                    <i class="fas fa-pills"></i>
                                </div>
                            @endif
                            <h5 class="card-title fw-bold">{{ $categoria->nombre }}</h5>
                            <p class="card-text text-muted small">{{ $categoria->productos_count }} productos</p>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- Productos Destacados -->
@if($productosDestacados->count() > 0)
<section class="py-5 bg-light">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12 text-center">
                <h2 class="fw-bold mb-3">Productos Destacados</h2>
                <p class="text-muted">Los más recomendados por nuestros especialistas</p>
            </div>
        </div>
        <div class="row">
            @foreach($productosDestacados as $producto)
            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                @include('tienda.partials.product-card', ['producto' => $producto])
            </div>
            @endforeach
        </div>
        <div class="text-center">
            <a href="{{ route('tienda.productos.index', ['destacados' => 1]) }}" class="btn btn-primary">
                Ver Todos los Destacados <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>
@endif

<!-- Productos Recientes -->
@if($productosRecientes->count() > 0)
<section class="py-5">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12 text-center">
                <h2 class="fw-bold mb-3">Productos Recientes</h2>
                <p class="text-muted">Las últimas incorporaciones a nuestro catálogo</p>
            </div>
        </div>
        <div class="row">
            @foreach($productosRecientes as $producto)
            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                @include('tienda.partials.product-card', ['producto' => $producto])
            </div>
            @endforeach
        </div>
        <div class="text-center">
            <a href="{{ route('tienda.productos.index') }}" class="btn btn-outline-primary">
                Ver Todos los Productos <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>
@endif

<!-- Call to Action -->
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h3 class="fw-bold mb-2">¿Necesitas ayuda para encontrar un producto?</h3>
                <p class="mb-0">Nuestros especialistas están aquí para ayudarte</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="#" class="btn btn-light btn-lg">
                    <i class="fas fa-whatsapp me-2"></i>Contactar por WhatsApp
                </a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
// Función para formatear precio (helper de JavaScript)
function formatearPrecio(precio) {
    return 'S/ ' + parseFloat(precio).toFixed(2);
}

$(document).ready(function() {
    // Animaciones de entrada escalonadas
    $('.fade-in').each(function(index) {
        $(this).delay(index * 200).queue(function() {
            $(this).addClass('animate__animated animate__fadeInUp').dequeue();
        });
    });

    // Lazy loading para imágenes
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

    // Smooth scroll para enlaces internos
    $('a[href^="#"]').on('click', function(event) {
        const target = $(this.getAttribute('href'));
        if (target.length) {
            event.preventDefault();
            $('html, body').stop().animate({
                scrollTop: target.offset().top - 100
            }, 1000);
        }
    });
});
</script>
@endpush
