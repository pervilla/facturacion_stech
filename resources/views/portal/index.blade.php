@extends('portal.layout')

@section('title', 'Pedir Producción')

@section('head')
    <style>
        #catalogo-section { padding-bottom: 96px; }
    </style>
@stop

@section('content')
    @php
        $almacenes = $almacenes ?? ($almacen ? collect([$almacen]) : collect());
        $defaultAlmacenId = $almacen->alm_id ?? ($almacenes->first()->alm_id ?? null);
        $defaultAlmacenNombre = $almacen->alm_nombre ?? ($almacenes->first()->alm_nombre ?? null);
    @endphp
    <div class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <div class="brand-icon"><i class="fas fa-birthday-cake"></i></div>
                <div class="brand-text">
                    Pedir Producción
                    <small>{{ $user->name }}</small>
                </div>
            </div>
            <div class="top-actions">
                <a class="top-link" href="{{ url('admin') }}">
                    <i class="fas fa-arrow-left"></i> Panel
                </a>
                @if ($defaultAlmacenNombre)
                    <span class="badge badge-info"><i class="fas fa-warehouse"></i> {{ $defaultAlmacenNombre }}</span>
                @endif
                <a class="top-link" href="{{ route('admin.pedidos-produccion.historial') }}">
                    <i class="fas fa-history"></i> Mis pedidos
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        @if ($almacenes->isEmpty())
            <div class="alert alert-warning" style="margin-top:12px;">
                <i class="fas fa-exclamation-triangle"></i>
                <span>
                    Tu usuario no tiene un <strong>almacén destino</strong> asignado.
                    Asígnale un almacén en <strong>Seguridad → Acceso por Almacén/Sede</strong>.
                </span>
            </div>
        @else
            <div id="catalogo-section">
                <div class="page-head" style="margin-top:8px;">
                    <h1>Hola, {{ $user->name }}</h1>
                    <p>Elige productos y cantidades. Al enviar, se crea un requerimiento <strong>PENDIENTE</strong> que producción revisará y aprobará.</p>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <span>
                        Elige los productos y el <strong>almacén destino</strong> en el resumen.
                        Todavía no se descuenta stock; producción lo consolida en una orden.
                    </span>
                </div>

                <div class="toolbar">
                    <div class="search-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" id="buscarProducto" class="input" placeholder="Buscar producto..." autocomplete="off">
                    </div>
                    <div class="chips" id="categorias">
                        <button type="button" class="chip active" data-cat="">Todos</button>
                        @foreach ($categorias as $cat)
                            <button type="button" class="chip" data-cat="{{ $cat }}">{{ $cat }}</button>
                        @endforeach
                    </div>
                </div>

                <div id="productos-grid" class="product-grid"></div>
                <div id="sin-resultados" class="empty" style="display:none;">
                    <i class="fas fa-search"></i> No se encontraron productos con ese filtro.
                </div>
            </div>

            <div id="exito" class="exito">
                <div class="card exito-card">
                    <div class="exito-icon"><i class="fas fa-check"></i></div>
                    <h2>¡Pedido enviado!</h2>
                    <p>Tu requerimiento quedó registrado como pendiente para producción.</p>
                    <div class="exito-resumen" id="exito-resumen"></div>
                    <div class="exito-actions">
                        <a id="btn-whatsapp" class="btn btn-wa" href="#" target="_blank" rel="noopener" style="display:none;">
                            <i class="fab fa-whatsapp"></i> Enviar resumen por WhatsApp
                        </a>
                        <button type="button" class="btn btn-primary" id="btn-otro-pedido">
                            <i class="fas fa-plus"></i> Hacer otro pedido
                        </button>
                        <a class="btn btn-ghost" href="{{ route('admin.pedidos-produccion.historial') }}">
                            <i class="fas fa-history"></i> Ver mis pedidos
                        </a>
                    </div>
                </div>
            </div>

            <div class="cartbar" id="cartbar">
                <div class="cartbar-inner">
                    <div class="cart-info">
                        <strong id="cart-resumen">0 productos</strong>
                        <span id="cart-unidades">0 unidades</span>
                    </div>
                    <button type="button" class="btn btn-primary" id="btn-revisar">
                        <i class="fas fa-shopping-basket"></i> Revisar pedido
                    </button>
                </div>
            </div>

            <div class="sheet-backdrop" id="sheet-backdrop"></div>
            <div class="sheet" id="sheet">
                <div class="sheet-header">
                    <h3><i class="fas fa-shopping-basket"></i> Revisar pedido</h3>
                    <button type="button" class="sheet-close" id="sheet-close"><i class="fas fa-times"></i></button>
                </div>
                <div class="sheet-body">
                    <div id="sheet-error" class="alert alert-error sheet-error"></div>
                    <div id="sheet-items"></div>
                    <div class="sheet-total">Total: <strong id="sheet-total">0</strong> unidades</div>
                    <div class="field">
                        <label class="label" for="observaciones">Observaciones (opcional)</label>
                        <textarea id="observaciones" class="input" rows="2" maxlength="500"
                            placeholder="Ej: para mañana temprano, entregar en tienda..."></textarea>
                    </div>
                    <div class="field" style="margin-bottom:0;">
                        <label class="label" for="almacenSelect"><i class="fas fa-warehouse text-muted mr-1"></i> Almacén destino</label>
                        <select id="almacenSelect" class="input">
                            @foreach ($almacenes as $a)
                                <option value="{{ $a->alm_id }}"
                                    {{ (string) $a->alm_id === (string) $defaultAlmacenId ? 'selected' : '' }}>
                                    {{ $a->alm_nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="sheet-footer">
                    <button type="button" class="btn btn-ghost" id="sheet-cancel">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btn-enviar">
                        <i class="fas fa-paper-plane"></i> Enviar requerimiento
                    </button>
                </div>
            </div>
        @endif
    </div>
@stop

@section('scripts')
    @if ($almacenes->isNotEmpty())
        <script>
            (function() {
                const PRODUCTOS = @json($productos);
                const CSRF = '{{ csrf_token() }}';
                const STORE_URL = "{{ route('admin.pedidos-produccion.store') }}";

                const cart = {};
                const byId = {};
                PRODUCTOS.forEach(function(p) { byId[p.id] = p; });

                const grid = document.getElementById('productos-grid');
                const sinResultados = document.getElementById('sin-resultados');
                const cartbar = document.getElementById('cartbar');
                const sheet = document.getElementById('sheet');
                const backdrop = document.getElementById('sheet-backdrop');
                const sheetItems = document.getElementById('sheet-items');
                const sheetTotal = document.getElementById('sheet-total');
                const sheetError = document.getElementById('sheet-error');

                let currentCat = '';

                function esc(v) {
                    return String(v == null ? '' : v)
                        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
                }

                function norm(v) {
                    return String(v || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                }

                function renderGrid() {
                    if (!PRODUCTOS.length) {
                        grid.innerHTML = '<div class="empty" style="grid-column:1/-1;">No hay productos disponibles para pedir en este momento.</div>';
                        sinResultados.style.display = 'none';
                        return;
                    }

                    grid.innerHTML = PRODUCTOS.map(function(p) {
                        const qty = cart[p.id] || 0;
                        return '<div class="product-card' + (qty > 0 ? ' selected' : '') + '" data-id="' + p.id +
                            '" data-nombre="' + esc(norm(p.nombre)) + '" data-cat="' + esc(p.categoria || '') + '">' +
                            '<div class="product-top"><span class="product-cat">' + esc(p.categoria || '') + '</span>' +
                            '<span class="product-unit">' + esc(p.unidad || '') + '</span></div>' +
                            '<div class="product-name">' + esc(p.nombre || '') + '</div>' +
                            '<div class="product-bottom">' +
                            '<div class="product-price">' + (p.precio > 0 ? 'S/ ' + Number(p.precio).toFixed(2) : '') + '</div>' +
                            '<div class="stepper">' +
                            '<button type="button" class="qty-btn" data-action="menos" aria-label="Menos">−</button>' +
                            '<input type="number" class="qty-input" value="' + (qty > 0 ? qty : 0) + '" min="0" step="1" inputmode="numeric">' +
                            '<button type="button" class="qty-btn" data-action="mas" aria-label="Más">+</button>' +
                            '</div></div></div>';
                    }).join('');

                    applyFilters();
                }

                function applyFilters() {
                    const texto = norm(document.getElementById('buscarProducto').value.trim());
                    let visibles = 0;

                    grid.querySelectorAll('.product-card').forEach(function(card) {
                        const nombre = card.getAttribute('data-nombre') || '';
                        const cat = card.getAttribute('data-cat') || '';
                        const okCat = !currentCat || cat === currentCat;
                        const okTexto = !texto || nombre.indexOf(texto) !== -1;
                        const mostrar = okCat && okTexto;
                        card.style.display = mostrar ? '' : 'none';
                        if (mostrar) visibles++;
                    });

                    sinResultados.style.display = visibles === 0 && PRODUCTOS.length > 0 ? 'block' : 'none';
                }

                function setQty(id, qty) {
                    qty = Math.max(0, Math.floor(Number(qty) || 0));
                    if (qty <= 0) {
                        delete cart[id];
                    } else {
                        cart[id] = qty;
                    }

                    const card = grid.querySelector('.product-card[data-id="' + id + '"]');
                    if (card) {
                        const input = card.querySelector('.qty-input');
                        if (input) input.value = qty;
                        card.classList.toggle('selected', qty > 0);
                    }

                    updateCartUI();
                }

                function totals() {
                    const ids = Object.keys(cart);
                    let unidades = 0;
                    ids.forEach(function(id) { unidades += cart[id]; });
                    return { productos: ids.length, unidades: unidades };
                }

                function updateCartUI() {
                    const t = totals();
                    document.getElementById('cart-resumen').textContent = t.productos + (t.productos === 1 ? ' producto' : ' productos');
                    document.getElementById('cart-unidades').textContent = t.unidades + (t.unidades === 1 ? ' unidad' : ' unidades');
                    cartbar.classList.toggle('visible', t.unidades > 0);

                    if (sheet.classList.contains('open')) {
                        renderSheetItems();
                    }
                }

                function renderSheetItems() {
                    const ids = Object.keys(cart);
                    if (!ids.length) {
                        closeSheet();
                        return;
                    }

                    sheetItems.innerHTML = ids.map(function(id) {
                        const p = byId[id];
                        if (!p) return '';
                        return '<div class="sheet-item" data-id="' + id + '">' +
                            '<div><div class="sheet-item-name">' + esc(p.nombre) + '</div>' +
                            '<div class="sheet-item-meta">' + esc(p.unidad || '') + '</div></div>' +
                            '<div class="stepper">' +
                            '<button type="button" class="qty-btn" data-sheet-action="menos">−</button>' +
                            '<input type="number" class="qty-input sheet-qty" value="' + cart[id] + '" min="0" step="1" inputmode="numeric">' +
                            '<button type="button" class="qty-btn" data-sheet-action="mas">+</button>' +
                            '</div></div>';
                    }).join('');

                    sheetTotal.textContent = totals().unidades;
                }

                function openSheet() {
                    if (totals().unidades === 0) return;
                    sheetError.style.display = 'none';
                    renderSheetItems();
                    sheet.classList.add('open');
                    backdrop.classList.add('open');
                    document.body.style.overflow = 'hidden';
                }

                function closeSheet() {
                    sheet.classList.remove('open');
                    backdrop.classList.remove('open');
                    document.body.style.overflow = '';
                }

                grid.addEventListener('click', function(e) {
                    const btn = e.target.closest('[data-action]');
                    if (!btn) return;
                    const card = btn.closest('.product-card');
                    if (!card) return;
                    const id = card.getAttribute('data-id');
                    const actual = cart[id] || 0;
                    setQty(id, btn.getAttribute('data-action') === 'mas' ? actual + 1 : actual - 1);
                });

                grid.addEventListener('change', function(e) {
                    if (!e.target.classList.contains('qty-input')) return;
                    const card = e.target.closest('.product-card');
                    if (!card) return;
                    setQty(card.getAttribute('data-id'), e.target.value);
                });

                sheetItems.addEventListener('click', function(e) {
                    const btn = e.target.closest('[data-sheet-action]');
                    if (!btn) return;
                    const item = btn.closest('.sheet-item');
                    if (!item) return;
                    const id = item.getAttribute('data-id');
                    const actual = cart[id] || 0;
                    setQty(id, btn.getAttribute('data-sheet-action') === 'mas' ? actual + 1 : actual - 1);
                });

                sheetItems.addEventListener('change', function(e) {
                    if (!e.target.classList.contains('sheet-qty')) return;
                    const item = e.target.closest('.sheet-item');
                    if (!item) return;
                    setQty(item.getAttribute('data-id'), e.target.value);
                });

                document.getElementById('buscarProducto').addEventListener('input', applyFilters);

                document.getElementById('categorias').addEventListener('click', function(e) {
                    const chip = e.target.closest('.chip');
                    if (!chip) return;
                    document.querySelectorAll('#categorias .chip').forEach(function(c) { c.classList.remove('active'); });
                    chip.classList.add('active');
                    currentCat = chip.getAttribute('data-cat') || '';
                    applyFilters();
                });

                document.getElementById('btn-revisar').addEventListener('click', openSheet);
                document.getElementById('sheet-close').addEventListener('click', closeSheet);
                document.getElementById('sheet-cancel').addEventListener('click', closeSheet);
                backdrop.addEventListener('click', closeSheet);

                document.getElementById('btn-enviar').addEventListener('click', function() {
                    const ids = Object.keys(cart);
                    if (!ids.length) return;

                    const btn = this;
                    const errorBox = sheetError;
                    errorBox.style.display = 'none';

                    const items = ids.map(function(id) {
                        return { producto_id: Number(id), cantidad: cart[id] };
                    });
                    const observaciones = document.getElementById('observaciones').value.trim();
                    const almacenSelect = document.getElementById('almacenSelect');
                    const almacenId = almacenSelect ? Number(almacenSelect.value) : null;

                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';

                    fetch(STORE_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF
                        },
                        body: JSON.stringify({
                            almacen_id: almacenId,
                            items: items,
                            observaciones: observaciones || null
                        })
                    })
                    .then(function(response) {
                        return response.json().catch(function() { return {}; }).then(function(data) {
                            if (!response.ok || !data.success) {
                                if (data.errors) {
                                    data.message = Object.values(data.errors).flat().join(' ');
                                }
                                throw data;
                            }
                            return data;
                        });
                    })
                    .then(function(data) {
                        closeSheet();
                        showSuccess(data);
                    })
                    .catch(function(err) {
                        errorBox.textContent = (err && err.message) ? err.message : 'No se pudo enviar el pedido. Intenta nuevamente.';
                        errorBox.style.display = 'flex';
                    })
                    .finally(function() {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Enviar requerimiento';
                    });
                });

                function showSuccess(data) {
                    document.getElementById('catalogo-section').style.display = 'none';
                    cartbar.classList.remove('visible');
                    sheet.classList.remove('open');
                    backdrop.classList.remove('open');
                    document.body.style.overflow = '';

                    document.getElementById('exito-resumen').textContent = data.resumen || '';
                    const wa = document.getElementById('btn-whatsapp');
                    if (data.whatsapp_url) {
                        wa.href = data.whatsapp_url;
                        wa.style.display = 'inline-flex';
                    } else {
                        wa.style.display = 'none';
                    }

                    const exito = document.getElementById('exito');
                    exito.classList.add('show');
                    window.scrollTo(0, 0);
                }

                document.getElementById('btn-otro-pedido').addEventListener('click', function() {
                    Object.keys(cart).forEach(function(id) { delete cart[id]; });
                    document.getElementById('observaciones').value = '';
                    document.getElementById('exito').classList.remove('show');
                    document.getElementById('catalogo-section').style.display = '';
                    document.getElementById('buscarProducto').value = '';
                    currentCat = '';
                    document.querySelectorAll('#categorias .chip').forEach(function(c, i) {
                        c.classList.toggle('active', i === 0);
                    });
                    renderGrid();
                    updateCartUI();
                    window.scrollTo(0, 0);
                });

                renderGrid();
                updateCartUI();
            })();
        </script>
    @endif
@stop
