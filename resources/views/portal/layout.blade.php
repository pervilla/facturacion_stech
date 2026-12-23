<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#b45309">
    <title>@yield('title', 'Portal de Pedidos')</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
    <style>
        :root {
            --bg: #f4f5f7;
            --card: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --primary: #c2410c;
            --primary-dark: #9a3412;
            --primary-soft: #fff7ed;
            --success: #16a34a;
            --success-dark: #15803d;
            --danger: #dc2626;
            --warning: #d97706;
            --info: #2563eb;
            --radius: 14px;
            --shadow: 0 2px 10px rgba(15, 23, 42, .06);
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-tap-highlight-color: transparent;
            font-size: 15px;
            line-height: 1.4;
        }
        a { color: var(--primary); text-decoration: none; }
        .container {
            width: 100%;
            max-width: 1080px;
            margin: 0 auto;
            padding: 14px;
        }
        /* Topbar */
        .topbar {
            background: #fff;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .topbar-inner {
            max-width: 1080px;
            margin: 0 auto;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            color: var(--text);
            font-size: 16px;
            min-width: 0;
        }
        .brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), #f59e0b);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex: 0 0 auto;
        }
        .brand small {
            display: block;
            font-weight: 400;
            font-size: 11px;
            color: var(--muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .brand-text { min-width: 0; }
        .top-actions {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .top-user {
            font-size: 12px;
            color: var(--muted);
            text-align: right;
            line-height: 1.2;
        }
        .top-user strong { color: var(--text); display: block; font-size: 13px; }
        .top-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--text);
            font-size: 13px;
            font-weight: 600;
        }
        .top-link:hover { border-color: var(--primary); color: var(--primary); }
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            transition: transform .05s ease, opacity .15s ease, background .15s ease;
            text-align: center;
        }
        .btn:active { transform: translateY(1px); }
        .btn[disabled] { opacity: .55; cursor: not-allowed; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-dark); color: #fff; }
        .btn-ghost { background: #fff; border: 1px solid var(--border); color: var(--text); }
        .btn-success { background: var(--success); color: #fff; }
        .btn-success:hover { background: var(--success-dark); }
        .btn-wa { background: #16a34a; color: #fff; }
        .btn-wa:hover { background: #15803d; color: #fff; }
        .btn-block { width: 100%; }
        .btn-sm { padding: 8px 12px; font-size: 13px; border-radius: 10px; }
        /* Cards & alerts */
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 14px;
        }
        .alert {
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 13px;
            margin-bottom: 12px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        .alert-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
        .alert-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-secondary { background: #e5e7eb; color: #374151; }
        .muted { color: var(--muted); }
        .text-center { text-align: center; }
        /* Login */
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(160deg, #fff7ed 0%, #f4f5f7 60%);
        }
        .login-card {
            width: 100%;
            max-width: 390px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: 0 12px 40px rgba(120, 53, 15, .12);
            padding: 26px 22px;
        }
        .login-logo {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            background: linear-gradient(135deg, var(--primary), #f59e0b);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin: 0 auto 14px;
        }
        .login-card h1 { font-size: 20px; text-align: center; margin: 0 0 4px; }
        .login-card .subtitle { text-align: center; color: var(--muted); font-size: 13px; margin-bottom: 20px; }
        .field { margin-bottom: 14px; }
        .label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #374151; }
        .input {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px 13px;
            font-size: 16px;
            font-family: inherit;
            background: #fff;
            color: var(--text);
            outline: none;
        }
        .input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(194, 65, 12, .12); }
        .field-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .checkbox { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); }
        .checkbox input { width: 16px; height: 16px; accent-color: var(--primary); }
        .login-help { text-align: center; font-size: 12px; color: var(--muted); margin-top: 16px; }
        /* Catalog */
        .page-head { margin-bottom: 12px; }
        .page-head h1 { font-size: 20px; margin: 0 0 4px; }
        .page-head p { margin: 0; color: var(--muted); font-size: 13px; }
        .toolbar { display: flex; flex-direction: column; gap: 10px; margin-bottom: 12px; }
        .search-wrap { position: relative; }
        .search-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            font-size: 14px;
        }
        .search-wrap .input { padding-left: 38px; }
        .chips {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 2px;
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .chips::-webkit-scrollbar { display: none; }
        .chip {
            flex: 0 0 auto;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--text);
            border-radius: 999px;
            padding: 8px 13px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .chip.active { background: var(--primary); border-color: var(--primary); color: #fff; }
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 10px;
        }
        .product-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 13px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .product-card.selected { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(194, 65, 12, .12); }
        .product-top { display: flex; justify-content: space-between; gap: 8px; align-items: center; }
        .product-cat { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: .03em; font-weight: 700; }
        .product-unit { font-size: 11px; color: var(--muted); background: #f3f4f6; padding: 3px 8px; border-radius: 999px; white-space: nowrap; }
        .product-name { font-size: 15px; font-weight: 700; line-height: 1.25; }
        .product-bottom { margin-top: auto; display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .product-price { font-size: 13px; color: var(--muted); font-weight: 600; }
        .stepper { display: inline-flex; align-items: center; border: 1px solid var(--border); border-radius: 11px; overflow: hidden; background: #fff; }
        .qty-btn {
            border: 0;
            background: #f9fafb;
            width: 36px;
            height: 36px;
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            cursor: pointer;
            font-family: inherit;
        }
        .qty-btn:active { background: #f3f4f6; }
        .qty-input {
            width: 46px;
            height: 36px;
            border: 0;
            text-align: center;
            font-size: 15px;
            font-weight: 700;
            font-family: inherit;
            color: var(--text);
            outline: none;
            -moz-appearance: textfield;
        }
        .qty-input::-webkit-outer-spin-button,
        .qty-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .empty {
            text-align: center;
            color: var(--muted);
            padding: 32px 12px;
            font-size: 14px;
        }
        /* Bottom cart bar */
        .cartbar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 10px 14px calc(10px + env(safe-area-inset-bottom));
            background: rgba(255, 255, 255, .97);
            border-top: 1px solid var(--border);
            box-shadow: 0 -6px 20px rgba(15, 23, 42, .08);
            z-index: 60;
            display: none;
        }
        .cartbar.visible { display: block; }
        .cartbar-inner {
            max-width: 1080px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .cart-info { font-size: 13px; color: var(--muted); line-height: 1.3; }
        .cart-info strong { display: block; color: var(--text); font-size: 15px; }
        /* Sheet */
        .sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .45);
            z-index: 80;
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease;
        }
        .sheet-backdrop.open { opacity: 1; pointer-events: auto; }
        .sheet {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 90;
            background: #fff;
            border-radius: 20px 20px 0 0;
            max-height: 88vh;
            display: flex;
            flex-direction: column;
            transform: translateY(105%);
            transition: transform .25s ease;
            padding-bottom: env(safe-area-inset-bottom);
        }
        .sheet.open { transform: translateY(0); }
        .sheet-header {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .sheet-header h3 { margin: 0; font-size: 17px; }
        .sheet-close { border: 0; background: #f3f4f6; width: 34px; height: 34px; border-radius: 999px; cursor: pointer; color: var(--text); }
        .sheet-body { padding: 14px 16px; overflow-y: auto; flex: 1; }
        .sheet-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .sheet-item:last-child { border-bottom: 0; }
        .sheet-item-name { font-weight: 700; font-size: 14px; }
        .sheet-item-meta { font-size: 12px; color: var(--muted); }
        .sheet-total { font-size: 13px; color: var(--muted); margin: 10px 0 12px; text-align: right; }
        .sheet-total strong { color: var(--text); }
        .sheet-footer {
            padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
            border-top: 1px solid var(--border);
            background: #fff;
            display: flex;
            gap: 10px;
        }
        .sheet-footer .btn { flex: 1; }
        .sheet-error { display: none; }
        /* Success */
        .exito { display: none; }
        .exito.show { display: block; }
        .exito-card { text-align: center; padding: 28px 20px; }
        .exito-icon {
            width: 64px;
            height: 64px;
            border-radius: 999px;
            background: #dcfce7;
            color: var(--success);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin: 0 auto 14px;
        }
        .exito-card h2 { margin: 0 0 6px; font-size: 20px; }
        .exito-card p { margin: 0 0 16px; color: var(--muted); font-size: 13px; }
        .exito-resumen {
            text-align: left;
            white-space: pre-line;
            background: #f9fafb;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .exito-actions { display: grid; gap: 10px; }
        /* History */
        .hist-item {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 13px;
            margin-bottom: 10px;
            box-shadow: var(--shadow);
        }
        .hist-top { display: flex; justify-content: space-between; gap: 10px; align-items: flex-start; margin-bottom: 6px; }
        .hist-name { font-weight: 700; font-size: 15px; }
        .hist-meta { font-size: 12px; color: var(--muted); }
        .hist-obs { font-size: 12px; color: var(--muted); margin-top: 6px; padding-top: 6px; border-top: 1px dashed var(--border); }
        @media (min-width: 700px) {
            .topbar-inner { padding: 12px 20px; }
            .container { padding: 20px; }
            .toolbar { flex-direction: row; align-items: center; }
            .search-wrap { flex: 0 0 320px; }
            .chips { flex: 1; }
        }
        .has-cart { padding-bottom: 110px; }
    </style>
    @yield('head')
</head>
<body>
    @yield('content')
    @yield('scripts')
</body>
</html>
