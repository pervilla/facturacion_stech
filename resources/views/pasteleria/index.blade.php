@extends($layout)

@section('title', 'Pastelería Artisan - Dulces Momentos')

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Poppins:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <style>
        .pasteleria-theme {
            --primary-color: #D8436A;
            /* Warm Raspberry */
            --primary-hover: #b03252;
            --secondary-color: #FDFBF7;
            /* Cream/Vanilla */
            --accent-color: #Cca876;
            /* Gold/Crust */
            --text-color: #4a4a4a;
            --heading-font: 'Playfair Display', serif;
            --body-font: 'Poppins', sans-serif;
        }

        .pasteleria-theme {
            font-family: var(--body-font);
            color: var(--text-color);
            background-color: var(--secondary-color);
        }

        .pasteleria-theme h1,
        .pasteleria-theme h2,
        .pasteleria-theme h3,
        .pasteleria-theme h4,
        .pasteleria-theme h5 {
            font-family: var(--heading-font);
            color: #2c2c2c;
        }

        /* Hero Section */
        .pasteleria-hero {
            position: relative;
            padding: 6rem 0;
            background: linear-gradient(135deg, #fff0f3 0%, #fff5e6 100%);
            overflow: hidden;
        }

        .pasteleria-hero::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 50%;
            height: 100%;
            background-image: url('https://img.freepik.com/free-photo/side-view-chocolate-cake-with-chocolate-shavings-strawberries_141793-12968.jpg');
            /* Placeholder stylised image */
            background-size: cover;
            background-position: center;
            opacity: 0.1;
            mask-image: linear-gradient(to right, transparent, black);
            -webkit-mask-image: linear-gradient(to right, transparent, black);
            z-index: 0;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            color: #666;
            margin-bottom: 2rem;
            font-weight: 300;
        }

        /* Buttons */
        .btn-pasteleria {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 0.8rem 2rem;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(216, 67, 106, 0.3);
        }

        .btn-pasteleria:hover {
            background-color: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(216, 67, 106, 0.4);
            color: white;
        }

        .btn-pasteleria-outline {
            background-color: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            border-radius: 50px;
            padding: 0.8rem 2rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-pasteleria-outline:hover {
            background-color: var(--primary-color);
            color: white;
        }

        /* Cards */
        .category-card-pasteleria {
            border-radius: 20px;
            background: white;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
            height: 100%;
        }

        .category-card-pasteleria:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(216, 67, 106, 0.15);
        }

        .category-icon-wrapper {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #fff0f3;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--primary-color);
            font-size: 2rem;
            transition: all 0.3s ease;
        }

        .category-card-pasteleria:hover .category-icon-wrapper {
            background: var(--primary-color);
            color: white;
        }

        /* Product Cards - Scoped Overrides */
        .card.product-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
            background: white;
        }

        .card.product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        }

        .card.product-card .product-image {
            border-radius: 15px 15px 0 0;
            height: 220px;
            object-fit: cover;
        }

        .card.product-card .card-title a {
            font-family: var(--heading-font);
            color: #2c2c2c;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .card.product-card .product-price {
            color: var(--primary-color);
            font-family: var(--heading-font);
            font-weight: 700;
            font-size: 1.3rem;
        }

        .card.product-card .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 25px;
        }

        .card.product-card .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
        }

        /* Section Dividers */
        .wave-divider {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            overflow: hidden;
            line-height: 0;
            transform: rotate(180deg);
        }

        .wave-divider svg {
            position: relative;
            display: block;
            width: calc(100% + 1.3px);
            height: 60px;
        }

        .wave-divider .shape-fill {
            fill: var(--secondary-color);
        }

        /* Stats Section */
        .stats-section {
            background-color: white;
            border-radius: 30px;
            margin-top: -50px;
            position: relative;
            z-index: 2;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            padding: 3rem 1rem;
        }

        .stat-item {
            padding: 1rem;
        }

        .stat-number {
            font-family: var(--heading-font);
            font-size: 2.5rem;
            color: var(--primary-color);
            font-weight: 700;
        }
    </style>
@endpush

@section('content')
    <div class="pasteleria-theme">
        <!-- Hero Section -->
        <section class="pasteleria-hero">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6">
                        <div class="hero-content fade-in">
                            @if ($productoBanner)
                                <span class="badge rounded-pill bg-warning text-dark mb-3 px-3 py-2">
                                    <i class="fas fa-star me-2"></i>Producto Estrella
                                </span>
                                <h1 class="hero-title">{{ $productoBanner->nombre_completo }}</h1>
                                <p class="hero-subtitle">
                                    {{ Str::limit($productoBanner->descripcion_corta ?? 'Descubre el sabor auténtico de nuestra pastelería artesanal.', 120) }}
                                </p>
                                <div class="d-flex gap-3">
                                    <a href="{{ route($theme . '.productos.show', $productoBanner->slug) }}"
                                        class="btn btn-pasteleria">
                                        Lo quiero ahora
                                    </a>
                                    <a href="{{ route($theme . '.productos.index') }}" class="btn btn-pasteleria-outline">
                                        Ver todo el menú
                                    </a>
                                </div>
                            @else
                                <h1 class="hero-title">Dulzura en cada bocado</h1>
                                <p class="hero-subtitle">
                                    Pasteles artesanales, postres finos y los mejores ingredientes para tus celebraciones.
                                </p>
                                <a href="{{ route($theme . '.productos.index') }}" class="btn btn-pasteleria btn-lg">
                                    Explorar Delicias
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-6 d-none d-lg-block">
                        @if ($productoBanner)
                            <div class="position-relative fade-in">
                                <div class="position-absolute top-50 start-50 translate-middle"
                                    style="width: 100%; height: 100%; background: radial-gradient(circle, rgba(216,67,106,0.1) 0%, rgba(255,255,255,0) 70%); z-index: -1;">
                                </div>
                                <img src="{{ $productoBanner->imagen_principal }}"
                                    alt="{{ $productoBanner->nombre_completo }}" class="img-fluid rounded-circle shadow-lg"
                                    style="border: 8px solid white; max-height: 450px; object-fit: cover; animation: float 6s ease-in-out infinite;">
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Wave Divider -->
            <div class="wave-divider" style="bottom: -1px; transform: rotate(0deg);">
                <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120"
                    preserveAspectRatio="none">
                    <path
                        d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z"
                        class="shape-fill"></path>
                </svg>
            </div>
        </section>

        <!-- Stats Section -->
        <div class="container">
            <div class="stats-section">
                <div class="row text-center">
                    <div class="col-md-4 mb-4 mb-md-0 border-end">
                        <div class="stat-item fade-in">
                            <i class="fas fa-birthday-cake fa-2x text-muted mb-3"></i>
                            <div class="stat-number counters" data-target="{{ $estadisticas['total_productos'] }}">0</div>
                            <p class="text-muted mb-0">Variedades de Postres</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4 mb-md-0 border-end">
                        <div class="stat-item fade-in" style="animation-delay: 0.2s;">
                            <i class="fas fa-heart fa-2x text-muted mb-3"></i>
                            <div class="stat-number">100%</div>
                            <p class="text-muted mb-0">Artesanal & Fresco</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-item fade-in" style="animation-delay: 0.4s;">
                            <i class="fas fa-truck fa-2x text-muted mb-3"></i>
                            <div class="stat-number">24h</div>
                            <p class="text-muted mb-0">Entrega Garantizada</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Categorías -->
        @if ($categorias->count() > 0)
            <section class="py-5">
                <div class="container py-4">
                    <div class="text-center mb-5">
                        <span class="text-uppercase text-muted letter-spacing-2 small fw-bold">Nuestras
                            Especialidades</span>
                        <h2 class="display-5 fw-bold mt-2" style="font-family: var(--heading-font);">Explora por Categorías
                        </h2>
                        <div style="width: 60px; height: 3px; background: var(--primary-color); margin: 1rem auto;"></div>
                    </div>

                    <div class="row g-4">
                        @foreach ($categorias as $categoria)
                            <div class="col-lg-3 col-md-4 col-sm-6">
                                <a href="{{ route($theme . '.categorias.show', $categoria->slug) }}"
                                    class="text-decoration-none">
                                    <div class="category-card-pasteleria p-4 text-center h-100">
                                        <div class="category-icon-wrapper">
                                            @if ($categoria->imagen)
                                                <img src="{{ $categoria->imagen }}" alt="{{ $categoria->nombre }}"
                                                    style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                                            @else
                                                <i class="fas fa-cheese"></i>
                                            @endif
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">{{ $categoria->nombre }}</h5>
                                        <small class="text-muted">{{ $categoria->productos_count }} delicias</small>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- Productos Destacados -->
        @if ($productosDestacados->count() > 0)
            <section class="py-5" style="background-color: #fffaf0;">
                <div class="container py-4">
                    <div class="d-flex justify-content-between align-items-end mb-5">
                        <div>
                            <span class="text-primary fw-bold text-uppercase small">Los favoritos de todos</span>
                            <h2 class="fw-bold mb-0">Productos Destacados</h2>
                        </div>
                        <a href="{{ route($theme . '.productos.index', ['destacados' => 1]) }}"
                            class="btn btn-outline-dark rounded-pill btn-sm px-4">
                            Ver todos
                        </a>
                    </div>

                    <div class="row">
                        @foreach ($productosDestacados as $producto)
                            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                                @include('tienda.partials.product-card', ['producto' => $producto])
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- Call to Action -->
        <section class="py-5 text-white text-center position-relative"
            style="background-color: var(--primary-color); overflow: hidden;">
            <div class="position-absolute top-0 start-0 w-100 h-100"
                style="opacity: 0.1; background-image: url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%23ffffff\' fill-opacity=\'1\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');">
            </div>
            <div class="container position-relative z-1">
                <h2 class="display-6 fw-bold mb-3">¿Tienes un evento especial?</h2>
                <p class="lead mb-4 px-lg-5">Hacemos tortas personalizadas y mesas de dulces para que tu celebración sea
                    inolvidable.</p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="#" class="btn btn-light rounded-pill px-4 py-2 text-primary fw-bold">
                        <i class="fas fa-whatsapp me-2"></i>Cotizar Pedido
                    </a>
                    <a href="{{ route($theme . '.productos.index') }}"
                        class="btn btn-outline-light rounded-pill px-4 py-2">
                        Ver Catálogo
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        // Animation basics
        @keyframes float {
            0 % {
                transform: translateY(0 px);
            }
            50 % {
                transform: translateY(-20 px);
            }
            100 % {
                transform: translateY(0 px);
            }
        }

        $(document).ready(function() {
            // Simple counter animation
            const counters = document.querySelectorAll('.counters');
            counters.forEach(counter => {
                const target = +counter.getAttribute('data-target');
                const inc = target / 200;

                const updateCount = () => {
                    const count = +counter.innerText;
                    if (count < target) {
                        counter.innerText = Math.ceil(count + inc);
                        setTimeout(updateCount, 20);
                    } else {
                        counter.innerText = target + '+';
                    }
                };
                updateCount();
            });

            // Entrance animations
            $('.fade-in').each(function(index) {
                $(this).css({
                    opacity: 0,
                    marginTop: '20px'
                });
                $(this).delay(index * 150).animate({
                    opacity: 1,
                    marginTop: '0px'
                }, 800);
            });
        });
    </script>
@endpush
