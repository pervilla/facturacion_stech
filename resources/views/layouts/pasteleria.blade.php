<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Pastelería Online')</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Open+Sans:wght@300;400;600&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --primary-color: #ffafcc;
            --secondary-color: #a2d2ff;
            --success-color: #bde0fe;
            --danger-color: #ff8fab;
            --warning-color: #ffd166;
            --info-color: #cdb4db;
            --light-color: #fff0f3;
            --dark-color: #2d1b00;
        }

        body {
            font-family: 'Open Sans', sans-serif;
            line-height: 1.6;
            color: #333;
        }

        /* Títulos */
        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }

        /* Header */
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }

        .navbar-nav .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .navbar-nav .nav-link:hover {
            color: var(--primary-color) !important;
        }

        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(rgba(45, 27, 0, 0.7), rgba(45, 27, 0, 0.5)), url('https://bomberry.juanjui.pe/cake/images/1.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 6rem 0;
            margin-bottom: 2rem;
            position: relative;
        }

        .hero-content h1 {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .hero-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }

        /* Product Cards */
        .product-card {
            border: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .product-image {
            height: 200px;
            width: 100%;
            object-fit: cover;
            border-radius: 8px 8px 0 0;
        }

        .product-price {
            font-size: 1.25rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        .product-original-price {
            text-decoration: line-through;
            color: var(--secondary-color);
            font-size: 0.9rem;
        }

        .badge-stock {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 1;
        }

        .badge-discount {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 1;
        }

        /* Category Cards */
        .category-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            transition: transform 0.3s ease;
            cursor: pointer;
        }

        .category-card:hover {
            transform: scale(1.05);
        }

        .category-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        /* Buttons */
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 25px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
            transform: translateY(-2px);
        }

        .btn-outline-primary {
            border-radius: 25px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
        }

        .btn-cart {
            border-radius: 20px;
            padding: 0.4rem 1rem;
            font-size: 0.9rem;
        }

        /* Footer */
        .footer {
            background-color: var(--dark-color);
            color: white;
            padding: 3rem 0 1rem;
            margin-top: 4rem;
        }

        .footer h5 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .footer a {
            color: #adb5bd;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer a:hover {
            color: white;
        }

        /* Search Bar */
        .search-container {
            position: relative;
            max-width: 500px;
        }

        .search-input {
            border-radius: 25px;
            padding-left: 2.5rem;
            border: 2px solid #e9ecef;
            transition: border-color 0.3s ease;
        }

        .search-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, .25);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--secondary-color);
        }

        .search-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            max-height: 400px;
            overflow-y: auto;
        }

        .suggestion-item {
            padding: 12px 16px;
            border-bottom: 1px solid #f8f9fa;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .suggestion-item:hover {
            background-color: #f8f9fa;
        }

        .suggestion-item:last-child {
            border-bottom: none;
        }

        .suggestion-product {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .suggestion-product img {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 4px;
        }

        .suggestion-info h6 {
            margin: 0;
            font-size: 0.9rem;
            color: #333;
        }

        .suggestion-info small {
            color: #6c757d;
        }

        .suggestion-price {
            margin-left: auto;
            font-weight: 600;
            color: var(--primary-color);
        }

        /* Loading */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-content h1 {
                font-size: 2rem;
            }

            .hero-content p {
                font-size: 1rem;
            }

            .product-card {
                margin-bottom: 1rem;
            }
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .slide-in {
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateX(-100%);
            }

            to {
                transform: translateX(0);
            }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #0056b3;
        }
    </style>

    @stack('styles')
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm sticky-top" style="background-color: var(--dark-color);">
        <div class="container">
            <a class="navbar-brand text-primary" href="{{ route('pasteleria.index') }}">
                <img src="cake/images/bomberry.png"
                    style="-webkit-filter: drop-shadow(2px 5px 3px #222);
							filter: drop-shadow(2px 5px 3px #222);"
                    class="img-fluid"></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Search Bar -->
                <div class="mx-auto d-none d-lg-block">
                    <form action="{{ route('pasteleria.busqueda.index') }}" method="GET" class="search-container">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="q" class="form-control search-input"
                            placeholder="Buscar productos..." value="{{ request('q') }}" id="main-search-input"
                            autocomplete="off">

                        <!-- Dropdown de sugerencias -->
                        <div class="search-suggestions" id="main-search-suggestions" style="display: none;">
                            <div class="suggestions-content"></div>
                        </div>
                    </form>
                </div>

                <!-- Navigation Links -->
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('pasteleria.index') }}">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('pasteleria.productos.index') }}">Productos</a>
                    </li>

                    <!-- Cart -->
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="{{ route('pasteleria.carrito.index') }}">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="cart-badge" id="cart-count">0</span>
                        </a>
                    </li>

                    <!-- User Menu -->
                    @auth('cliente')
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button"
                                data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i>{{ auth('cliente')->user()->nombre }}
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('pasteleria.cuenta.index') }}">Mi Cuenta</a>
                                </li>
                                <li><a class="dropdown-item" href="{{ route('pasteleria.cuenta.pedidos') }}">Mis Pedidos</a>
                                </li>
                                <li><a class="dropdown-item"
                                        href="{{ route('pasteleria.cuenta.favoritos') }}">Favoritos</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form action="{{ route('pasteleria.logout') }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="dropdown-item">Cerrar Sesión</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('pasteleria.login') }}">Iniciar Sesión</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('pasteleria.registro') }}">Registrarse</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-birthday-cake me-2"></i>Pastelería Online</h5>
                    <p>Deliciosos pasteles y postres artesanales. Endulzamos tus momentos especiales con productos de
                        alta calidad y entrega rápida.</p>
                    <div class="d-flex">
                        <a href="#" class="me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-whatsapp fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-md-2 mb-4">
                    <h5>Productos</h5>
                    <ul class="list-unstyled">
                        <li><a href="{{ route('pasteleria.productos.index') }}">Todos</a></li>
                        <li><a href="#">Pasteles</a></li>
                        <li><a href="#">Postres</a></li>
                        <li><a href="#">Panadería</a></li>
                        <li><a href="#">Repostería</a></li>
                    </ul>
                </div>
                <div class="col-md-2 mb-4">
                    <h5>Ayuda</h5>
                    <ul class="list-unstyled">
                        <li><a href="#">Preguntas Frecuentes</a></li>
                        <li><a href="#">Envíos</a></li>
                        <li><a href="#">Devoluciones</a></li>
                        <li><a href="#">Contacto</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Contacto</h5>
                    <p><i class="fas fa-map-marker-alt me-2"></i>Lima, Perú</p>
                    <p><i class="fas fa-phone me-2"></i>+51 999 999 999</p>
                    <p><i class="fas fa-envelope me-2"></i>info@pasteleriaonline.com</p>
                    <p><i class="fas fa-clock me-2"></i>Lun - Sáb: 8:00 AM - 10:00 PM</p>
                </div>
            </div>
            <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">&copy; {{ date('Y') }} Pastelería Online. Todos los derechos reservados.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">
                        <a href="#">Términos de Uso</a> |
                        <a href="#">Política de Privacidad</a>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Modal Vista Rápida -->
    <div class="modal fade" id="modalVistaRapida" tabindex="-1" aria-labelledby="modalVistaRapidaLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalVistaRapidaLabel">Vista Rápida del Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Contenido cargado dinámicamente -->
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        // Configuración de toastr
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "toast-top-right",
            "timeOut": "3000"
        };

        // Mostrar mensajes de sesión
        @if (session('success'))
            toastr.success('{{ session('success') }}');
        @endif

        @if (session('error'))
            toastr.error('{{ session('error') }}');
        @endif

        @if (session('warning'))
            toastr.warning('{{ session('warning') }}');
        @endif

        @if (session('info'))
            toastr.info('{{ session('info') }}');
        @endif

        // Configuración global de AJAX
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        // Funciones globales
        function showLoading() {
            if (!document.getElementById('loading-overlay')) {
                const overlay = document.createElement('div');
                overlay.id = 'loading-overlay';
                overlay.className = 'loading-overlay';
                overlay.innerHTML = '<div class="spinner"></div>';
                document.body.appendChild(overlay);
            }
        }

        function hideLoading() {
            const overlay = document.getElementById('loading-overlay');
            if (overlay) {
                overlay.remove();
            }
        }

        // Actualizar contador del carrito
        function actualizarContadorCarrito() {
            $.get('{{ route('pasteleria.carrito.info') }}')
                .done(function(response) {
                    $('#cart-count').text(response.total_items);
                })
                .fail(function() {
                    $('#cart-count').text('0');
                });
        }

        // Sistema de búsqueda con autocompletado
        let searchTimeout;
        let currentSearchRequest;

        function initSearchAutocomplete() {
            const searchInput = $('#main-search-input');
            const suggestionsContainer = $('#main-search-suggestions');

            searchInput.on('input', function() {
                const query = $(this).val().trim();

                // Limpiar timeout anterior
                clearTimeout(searchTimeout);

                // Cancelar request anterior si existe
                if (currentSearchRequest) {
                    currentSearchRequest.abort();
                }

                if (query.length < 2) {
                    suggestionsContainer.hide();
                    return;
                }

                // Delay para evitar muchas requests
                searchTimeout = setTimeout(() => {
                    buscarSugerencias(query);
                }, 300);
            });

            // Ocultar sugerencias al hacer clic fuera
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.search-container').length) {
                    suggestionsContainer.hide();
                }
            });

            // Manejar teclas de navegación
            searchInput.on('keydown', function(e) {
                const suggestions = suggestionsContainer.find('.suggestion-item');
                const active = suggestions.filter('.active');

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (active.length === 0) {
                        suggestions.first().addClass('active');
                    } else {
                        active.removeClass('active').next().addClass('active');
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (active.length > 0) {
                        active.removeClass('active').prev().addClass('active');
                    }
                } else if (e.key === 'Enter') {
                    if (active.length > 0) {
                        e.preventDefault();
                        active.click();
                    }
                } else if (e.key === 'Escape') {
                    suggestionsContainer.hide();
                }
            });
        }

        function buscarSugerencias(query) {
            currentSearchRequest = $.ajax({
                url: '{{ route('pasteleria.busqueda.rapida') }}',
                method: 'GET',
                data: {
                    q: query
                },
                success: function(response) {
                    mostrarSugerencias(response, query);
                },
                error: function(xhr) {
                    if (xhr.statusText !== 'abort') {
                        console.error('Error en búsqueda:', xhr);
                    }
                }
            });
        }

        function mostrarSugerencias(response, query) {
            const suggestionsContainer = $('#main-search-suggestions');
            const content = suggestionsContainer.find('.suggestions-content');

            content.empty();

            if (response.productos.length === 0) {
                content.append(`
                    <div class="suggestion-item text-center text-muted">
                        <small>No se encontraron productos</small>
                    </div>
                `);
            } else {
                // Mostrar productos
                response.productos.forEach(producto => {
                    content.append(`
                        <div class="suggestion-item" onclick="window.location.href='${producto.url}'">
                            <div class="suggestion-product">
                                <img src="${producto.imagen}" alt="${producto.nombre}">
                                <div class="suggestion-info">
                                    <h6>${producto.nombre}</h6>
                                    <small>${producto.codigo}</small>
                                </div>
                                <div class="suggestion-price">
                                    S/ ${parseFloat(producto.precio).toFixed(2)}
                                </div>
                            </div>
                        </div>
                    `);
                });

                // Mostrar enlace para ver todos los resultados
                if (response.total > response.productos.length) {
                    content.append(`
                        <div class="suggestion-item border-top" onclick="window.location.href='${response.url_completa}'">
                            <div class="text-center text-primary">
                                <i class="fas fa-search me-2"></i>
                                Ver todos los resultados (${response.total})
                            </div>
                        </div>
                    `);
                }
            }

            suggestionsContainer.show();
        }

        // Formatear precio
        function formatearPrecio(precio) {
            return 'S/ ' + parseFloat(precio).toFixed(2);
        }

        // Inicializar al cargar la página
        $(document).ready(function() {
            actualizarContadorCarrito();
            initSearchAutocomplete();

            // Animaciones de entrada
            $('.fade-in').each(function(index) {
                $(this).delay(index * 100).queue(function() {
                    $(this).addClass('fade-in').dequeue();
                });
            });
        });
    </script>

    @stack('scripts')
</body>

</html>
