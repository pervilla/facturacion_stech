@php
    $cfg = config('pasteleria');
    $tz = $cfg['horario']['timezone'] ?? 'America/Lima';
    $ahora = \Carbon\Carbon::now($tz);
    $horarioDia = $cfg['horario']['semana'][$ahora->dayOfWeek] ?? null;
    $abierto = false;
    if ($horarioDia) {
        $horaActual = $ahora->format('H:i');
        $abierto = $horaActual >= $horarioDia['apertura'] && $horaActual < $horarioDia['cierre'];
    }
    $horarioHoy = $horarioDia
        ? $horarioDia['apertura'].' a '.$horarioDia['cierre']
        : 'No atiende hoy';
    $waNumero = $cfg['whatsapp']['numero'];
    $waConsulta = 'https://wa.me/'.$waNumero.'?text='.urlencode('Hola, quisiera hacer una consulta');
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', $cfg['nombre'].' - '.$cfg['eslogan'].'. Tortas, kekes, postres y bocaditos artesanales en Comas, Lima.')">
    <title>@yield('title', $cfg['nombre'].' - '.$cfg['eslogan'])</title>

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', $cfg['nombre'].' - '.$cfg['eslogan'])">
    <meta property="og:description" content="{{ $cfg['eslogan'] }}">
    <meta property="og:image" content="{{ asset('cake/images/1.jpg') }}">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- Google Fonts (Baloo 2 - títulos, Nunito - texto) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;600;700;800&family=Nunito:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <style>
        :root {
            /* Paleta Bomberry */
            --bb-cream: #F7F4EA;
            --bb-amber: #FDB900;
            --bb-charcoal: #1F1F1F;
            --bb-caramel: #E1B382;
            --bb-burgundy: #763932;
            --bb-white: #FFFFFF;

            /* Variables de compatibilidad con vistas heredadas */
            --primary-color: var(--bb-amber);
            --secondary-color: var(--bb-caramel);
            --success-color: #2f8f4e;
            --danger-color: #c0392b;
            --warning-color: var(--bb-amber);
            --info-color: var(--bb-burgundy);
            --light-color: var(--bb-cream);
            --dark-color: var(--bb-charcoal);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            font-family: 'Nunito', system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--bb-charcoal);
            background: var(--bb-cream);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Baloo 2', 'Nunito', sans-serif;
            font-weight: 800;
            color: var(--bb-charcoal);
        }

        a {
            color: var(--bb-burgundy);
        }

        /* ============ HEADER FLOTANTE ============ */
        .bb-header {
            position: sticky;
            top: 0;
            z-index: 1040;
            padding: 14px 14px 0;
        }

        .bb-nav-bar {
            position: relative;
            max-width: 1180px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 14px;
            background: rgba(255, 255, 255, .92);
            -webkit-backdrop-filter: blur(12px);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(253, 185, 0, .5);
            border-radius: 24px;
            padding: 10px 16px;
            box-shadow: 0 12px 32px rgba(31, 31, 31, .10);
        }

        .bb-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            flex-shrink: 0;
        }

        .bb-brand img {
            height: 46px;
            width: auto;
            display: block;
        }

        .bb-status {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: .76rem;
            font-weight: 800;
            padding: 6px 12px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .bb-status .bb-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
        }

        .bb-status.is-open {
            background: rgba(47, 143, 78, .12);
            color: #1f6b36;
        }

        .bb-status.is-open .bb-dot {
            animation: bbPulse 1.6s infinite;
        }

        .bb-status.is-closed {
            background: rgba(192, 57, 43, .10);
            color: #992d22;
        }

        @keyframes bbPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(47, 143, 78, .5); }
            50% { box-shadow: 0 0 0 5px rgba(47, 143, 78, 0); }
        }

        .bb-links {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-left: auto;
        }

        .bb-links a.bb-link {
            padding: 8px 14px;
            border-radius: 999px;
            font-weight: 700;
            font-size: .92rem;
            color: var(--bb-charcoal);
            text-decoration: none;
            transition: background .2s ease, color .2s ease;
        }

        .bb-links a.bb-link:hover {
            background: rgba(253, 185, 0, .2);
            color: var(--bb-charcoal);
        }

        .bb-wa-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--bb-amber);
            color: var(--bb-charcoal) !important;
            padding: 10px 16px;
            border-radius: 999px;
            font-weight: 800;
            font-size: .9rem;
            text-decoration: none;
            box-shadow: 0 6px 16px rgba(253, 185, 0, .35);
            transition: transform .2s ease, box-shadow .2s ease;
            margin-left: 6px;
        }

        .bb-wa-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(253, 185, 0, .45);
        }

        .bb-burger {
            display: none;
            border: none;
            background: var(--bb-cream);
            width: 44px;
            height: 44px;
            border-radius: 14px;
            margin-left: auto;
            font-size: 1.1rem;
            color: var(--bb-charcoal);
        }

        @media (max-width: 991.98px) {
            .bb-nav-bar {
                flex-wrap: wrap;
            }

            .bb-burger {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .bb-links {
                display: none;
                position: absolute;
                top: calc(100% + 10px);
                left: 0;
                right: 0;
                flex-direction: column;
                align-items: stretch;
                background: #fff;
                border-radius: 20px;
                padding: 12px;
                box-shadow: 0 18px 40px rgba(31, 31, 31, .18);
                border: 1px solid rgba(253, 185, 0, .4);
            }

            .bb-links.is-open {
                display: flex;
            }

            .bb-links a.bb-link {
                text-align: center;
            }

            .bb-wa-btn {
                margin-left: 0;
                justify-content: center;
                margin-top: 6px;
            }
        }

        /* ============ MAIN ============ */
        .bb-main {
            overflow-x: hidden;
        }

        /* ============ FOOTER ============ */
        .bb-footer {
            background: var(--bb-charcoal);
            color: #f4f1e8;
            border-radius: 32px 32px 0 0;
            margin-top: 40px;
            padding: 56px 0 28px;
        }

        .bb-footer h5 {
            font-family: 'Baloo 2', sans-serif;
            font-weight: 800;
            color: #fff;
            margin-bottom: 14px;
        }

        .bb-footer a {
            color: #e8dfd0;
            text-decoration: none;
            transition: color .2s ease;
            word-break: break-word;
        }

        .bb-footer a:hover {
            color: var(--bb-amber);
        }

        .bb-footer__logo {
            background: #fff;
            border-radius: 16px;
            padding: 8px 14px;
            display: inline-flex;
            align-items: center;
        }

        .bb-footer__logo img {
            height: 40px;
            width: auto;
        }

        .bb-footer__social {
            display: flex;
            gap: 10px;
            margin-top: 16px;
        }

        .bb-footer__social a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .08);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
        }

        .bb-footer__social a:hover {
            background: var(--bb-amber);
            color: var(--bb-charcoal);
        }

        .bb-footer__list li {
            margin-bottom: 10px;
            font-size: .92rem;
        }

        .bb-footer__bottom {
            border-top: 1px solid rgba(255, 255, 255, .12);
            margin-top: 34px;
            padding-top: 18px;
            font-size: .85rem;
            color: #bdb4a5;
        }

        /* ============ COMPATIBILIDAD CON VISTAS HEREDADAS ============ */
        .hero-section {
            background: linear-gradient(135deg, rgba(253, 185, 0, .18), rgba(225, 179, 130, .28));
            padding: 4rem 0;
            margin-bottom: 2rem;
        }

        .product-card {
            border: 1px solid rgba(31, 31, 31, .06);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(31, 31, 31, .06);
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(31, 31, 31, .12);
        }

        .product-image {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }

        .product-price {
            font-weight: 800;
            color: var(--bb-burgundy);
            font-size: 1.15rem;
        }

        .btn-primary {
            background: var(--bb-amber);
            border-color: var(--bb-amber);
            color: var(--bb-charcoal);
            font-weight: 800;
        }

        .btn-primary:hover {
            background: #e5a800;
            border-color: #e5a800;
            color: var(--bb-charcoal);
        }

        .btn-outline-primary {
            color: var(--bb-burgundy);
            border-color: var(--bb-burgundy);
            font-weight: 700;
        }

        .btn-outline-primary:hover {
            background: var(--bb-burgundy);
            border-color: var(--bb-burgundy);
            color: #fff;
        }

        .fade-in {
            opacity: 1;
        }

        .bb-toast-offset {
            margin-top: 90px;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
            html {
                scroll-behavior: auto;
            }
        }
    </style>

    @stack('styles')
</head>

<body>
    <!-- Header flotante -->
    <header class="bb-header">
        <nav class="bb-nav-bar" aria-label="Navegación principal">
            <a class="bb-brand" href="{{ route('pasteleria.index') }}" aria-label="{{ $cfg['nombre'] }}">
                <img src="{{ asset($cfg['logo']) }}" alt="{{ $cfg['nombre'] }}">
            </a>

            <span class="bb-status {{ $abierto ? 'is-open' : 'is-closed' }}"
                title="Horario de hoy: {{ $horarioHoy }}">
                <span class="bb-dot"></span>{{ $abierto ? 'Abierto' : 'Cerrado' }}
            </span>

            <button type="button" class="bb-burger" id="bbBurger" aria-label="Abrir menú"
                aria-expanded="false" aria-controls="bbLinks">
                <i class="fas fa-bars"></i>
            </button>

            <div class="bb-links" id="bbLinks">
                <a class="bb-link" href="{{ route('pasteleria.index') }}#inicio">Inicio</a>
                <a class="bb-link" href="{{ route('pasteleria.index') }}#catalogo">Catálogo</a>
                <a class="bb-link" href="{{ route('pasteleria.index') }}#locales">Locales</a>
                <a class="bb-link" href="{{ route('pasteleria.index') }}#contacto">Contacto</a>
                <a class="bb-wa-btn" href="{{ $waConsulta }}" target="_blank" rel="noopener">
                    <i class="fab fa-whatsapp"></i> WhatsApp
                </a>
            </div>
        </nav>
    </header>

    <main class="bb-main">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bb-footer" id="contacto">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="bb-footer__logo">
                        <img src="{{ asset($cfg['logo']) }}" alt="{{ $cfg['nombre'] }}">
                    </div>
                    <p class="mt-3 mb-2">{{ $cfg['eslogan'] }}. Tortas, kekes, postres y bocaditos hechos con
                        cariño en Comas.</p>
                    <p class="mb-0" style="font-size:.9rem;color:#bdb4a5;">
                        {{ $abierto ? 'Estamos abiertos ahora' : 'Estamos cerrados ahora' }} · Hoy:
                        {{ $horarioHoy }}
                    </p>
                    <div class="bb-footer__social">
                        <a href="{{ $cfg['redes']['instagram'] }}" target="_blank" rel="noopener"
                            aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="{{ $cfg['redes']['tiktok'] }}" target="_blank" rel="noopener"
                            aria-label="TikTok"><i class="fab fa-tiktok"></i></a>
                        <a href="https://wa.me/{{ $waNumero }}" target="_blank" rel="noopener"
                            aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <h5>Contacto</h5>
                    <ul class="list-unstyled bb-footer__list">
                        @foreach ($cfg['telefonos'] as $telefono)
                            <li>
                                <a href="tel:+51{{ preg_replace('/\D/', '', $telefono) }}">
                                    <i class="fas fa-phone me-2"></i>{{ $telefono }}
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <a href="https://wa.me/{{ $waNumero }}?text={{ urlencode('Hola, quisiera cotizar un pedido') }}"
                                target="_blank" rel="noopener">
                                <i class="fab fa-whatsapp me-2"></i>{{ $cfg['whatsapp']['numero_visible'] }}
                                (cotizaciones)
                            </a>
                        </li>
                        @foreach ($cfg['correos'] as $correo)
                            <li>
                                <a href="mailto:{{ $correo }}">
                                    <i class="fas fa-envelope me-2"></i>{{ $correo }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="col-sm-6 col-lg-5">
                    <h5>Nuestros locales</h5>
                    <div class="row g-2">
                        @foreach ($cfg['locales'] as $local)
                            <div class="col-sm-6">
                                <div class="bb-footer__list">
                                    <strong style="color:#fff;">{{ $local['nombre'] }}</strong><br>
                                    <span style="font-size:.86rem;color:#c9c0b0;">{{ $local['direccion'] }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="bb-footer__bottom">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <span>&copy; {{ date('Y') }} {{ $cfg['nombre'] }}. Todos los derechos reservados.</span>
                    <span>Hecho con <i class="fas fa-heart" style="color:var(--bb-amber);"></i> en Comas, Lima</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        if (window.toastr) {
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-right",
                "timeOut": "3000"
            };
            @if (session('success'))
                toastr.success(@json(session('success')));
            @endif
            @if (session('error'))
                toastr.error(@json(session('error')));
            @endif
            @if (session('warning'))
                toastr.warning(@json(session('warning')));
            @endif
            @if (session('info'))
                toastr.info(@json(session('info')));
            @endif
        }

        if (window.jQuery) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
        }

        // Funciones globales usadas por vistas heredadas
        function showLoading() {
            if (!document.getElementById('loading-overlay')) {
                const overlay = document.createElement('div');
                overlay.id = 'loading-overlay';
                overlay.className = 'loading-overlay';
                overlay.style.cssText = 'position:fixed;inset:0;background:rgba(31,31,31,.35);z-index:2000;display:flex;align-items:center;justify-content:center;';
                overlay.innerHTML = '<div style="width:46px;height:46px;border-radius:50%;border:4px solid rgba(253,185,0,.35);border-top-color:#FDB900;animation:spin 0.8s linear infinite;"></div>';
                document.body.appendChild(overlay);
            }
        }

        function hideLoading() {
            const overlay = document.getElementById('loading-overlay');
            if (overlay) overlay.remove();
        }

        function actualizarContadorCarrito() {
            const badge = document.getElementById('cart-count');
            if (!badge || !window.jQuery) return;
            $.get('{{ route('pasteleria.carrito.info') }}')
                .done(function (response) {
                    badge.textContent = response.total_items ?? 0;
                })
                .fail(function () {
                    badge.textContent = '0';
                });
        }

        // Menú móvil
        document.addEventListener('DOMContentLoaded', function () {
            const burger = document.getElementById('bbBurger');
            const links = document.getElementById('bbLinks');
            if (burger && links) {
                burger.addEventListener('click', function () {
                    const open = links.classList.toggle('is-open');
                    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
                links.querySelectorAll('a').forEach(function (a) {
                    a.addEventListener('click', function () {
                        links.classList.remove('is-open');
                        burger.setAttribute('aria-expanded', 'false');
                    });
                });
            }
            actualizarContadorCarrito();
        });
    </script>

    <style>
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>

    @stack('scripts')
</body>

</html>
