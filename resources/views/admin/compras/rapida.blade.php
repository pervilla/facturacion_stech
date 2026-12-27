@extends('portal.layout')

@section('title', 'Compra rápida')

@section('head')
<style>
    .section-title { margin: 0 0 10px; font-size: 16px; font-weight: 700; }
    .grid2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
    .help { display: block; font-size: 11px; color: var(--muted); margin-top: 4px; }
    .search-results {
        border: 1px solid var(--border);
        border-radius: 12px;
        background: #fff;
        overflow: hidden;
        margin-bottom: 10px;
        box-shadow: var(--shadow);
    }
    .search-result {
        padding: 10px 12px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        gap: 10px;
        align-items: center;
    }
    .search-result:last-child { border-bottom: 0; }
    .search-result:hover { background: var(--primary-soft); }
    .search-result-name { font-weight: 700; font-size: 14px; }
    .search-result-meta { font-size: 11px; color: var(--muted); }
    .item-card {
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 10px;
        margin-bottom: 8px;
        background: #fafafa;
    }
    .item-head { display: flex; justify-content: space-between; gap: 8px; align-items: flex-start; margin-bottom: 8px; }
    .item-name { font-weight: 700; font-size: 14px; }
    .mode-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 8px; }
    .mode-label { font-size: 11px; color: var(--muted); font-weight: 600; }
    .mode-toggle { display: inline-flex; border: 1px solid var(--border); border-radius: 9px; overflow: hidden; background: #fff; }
    .mode-btn {
        border: 0;
        background: #fff;
        padding: 6px 10px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        color: var(--muted);
        cursor: pointer;
    }
    .mode-btn.active { background: var(--primary); color: #fff; }
    .item-ref { font-size: 11px; color: var(--muted); margin-top: 3px; min-height: 15px; }
    .item-remove {
        border: 0;
        background: #fee2e2;
        color: #991b1b;
        width: 30px;
        height: 30px;
        border-radius: 9px;
        cursor: pointer;
        flex: 0 0 auto;
    }
    .item-grid { display: grid; grid-template-columns: 1.3fr .8fr .9fr auto; gap: 8px; align-items: end; }
    .item-grid .field { margin-bottom: 0; }
    .item-grid .label { font-size: 11px; margin-bottom: 3px; }
    .item-grid .input { padding: 8px 9px; font-size: 14px; border-radius: 9px; }
    .item-subtotal { font-weight: 700; font-size: 14px; padding-bottom: 9px; white-space: nowrap; text-align: right; min-width: 72px; }
    .totals-box {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid var(--border);
        font-size: 15px;
    }
    .totals-box strong { font-size: 20px; color: var(--primary-dark); }
    .modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .5);
        z-index: 100;
        display: none;
        align-items: flex-start;
        justify-content: center;
        padding: 16px;
        overflow-y: auto;
    }
    .modal-backdrop.open { display: flex; }
    .modal-card {
        width: 100%;
        max-width: 560px;
        background: #fff;
        border-radius: 16px;
        padding: 16px;
        margin: 20px 0;
    }
    .modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
    .modal-head h3 { margin: 0; font-size: 17px; }
    @media (max-width: 560px) {
        .item-grid { grid-template-columns: 1fr 1fr; }
        .item-subtotal { text-align: left; padding-bottom: 0; }
    }
</style>
@endsection

@section('content')
<div class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <div class="brand-icon"><i class="fas fa-basket-shopping"></i></div>
            <div class="brand-text">
                Compra rápida
                <small>Mercado / compra informal</small>
            </div>
        </div>
        <div class="top-actions">
            @if (!empty($prefillOrdenId))
                <a href="{{ route('admin.produccion.show', $prefillOrdenId) }}" class="top-link"><i class="fas fa-arrow-left"></i> Volver a orden</a>
            @else
                <a href="{{ route('admin.compras.index') }}" class="top-link"><i class="fas fa-arrow-left"></i> Compras</a>
            @endif
            <div class="top-user">
                <strong>{{ auth()->user()->name ?? '' }}</strong>
                {{ auth()->user()->email ?? '' }}
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="page-head">
        <h1>Compra rápida</h1>
        <p>Registra compras del mercado o sin comprobante formal. El costo real se calcula por rendimiento y no se separa IGV.</p>
    </div>

    @if (session('error'))
        <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i><div>{{ session('error') }}</div></div>
    @endif
    @if (isset($errors) && $errors->any())
        <div class="alert alert-error">
            <i class="fas fa-circle-exclamation"></i>
            <div>
                <strong>Revisa los datos:</strong>
                <ul style="margin:4px 0 0 16px; padding:0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if (!empty($prefillOrdenId) && !empty($prefillItems))
        <div class="alert alert-info">
            <i class="fas fa-industry"></i>
            <div>
                Se precargaron <strong>{{ count($prefillItems) }}</strong> insumos faltantes de la orden de produccion
                <strong>#{{ $prefillOrdenId }}</strong>. Completa precios, proveedor y caja chica para registrarla.
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.compras.rapida.store') }}" enctype="multipart/form-data" id="formCompra">
        @csrf
        @if (!empty($prefillOrdenId))
            <input type="hidden" name="compra_orden_id" value="{{ $prefillOrdenId }}">
        @endif

        <div class="card" style="margin-bottom:12px;">
            <h2 class="section-title"><i class="fas fa-receipt" style="color:var(--primary);"></i> Datos de la compra</h2>
            <div class="grid2">
                <div class="field">
                    <label class="label">Empresa</label>
                    <select name="empresa_id" id="empresaSelect" class="input" required>
                        @foreach ($empresas as $empresa)
                            <option value="{{ $empresa->id }}" {{ (string) old('empresa_id', $prefillEmpresaId ?? '') === (string) $empresa->id ? 'selected' : '' }}>
                                {{ $empresa->nombre_comercial ?: $empresa->empresa }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label">Almacén destino</label>
                    <select name="alm_id" id="almacenSelect" class="input" required>
                        @foreach ($almacenes as $alm)
                            <option value="{{ $alm->alm_id }}" data-empresa="{{ $alm->empresa_id }}" {{ (string) old('alm_id', $prefillAlmacenId ?? '') === (string) $alm->alm_id ? 'selected' : '' }}>
                                {{ $alm->alm_nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label">Fecha de compra</label>
                    <input type="date" name="fecha" class="input" value="{{ old('fecha', now()->toDateString()) }}" required>
                </div>
                <div class="field">
                    <label class="label">Caja chica</label>
                    <select name="caja_chica_id" id="cajaSelect" class="input">
                        <option value="">No descontar de caja chica</option>
                        @foreach ($cajas as $caja)
                            <option value="{{ $caja->id }}" data-empresa="{{ $caja->empresa_id }}" data-saldo="{{ number_format((float) $caja->saldo, 2, '.', '') }}" {{ (string) old('caja_chica_id', request('caja_chica_id')) === (string) $caja->id ? 'selected' : '' }}>
                                {{ $caja->nombre }} - S/ {{ number_format((float) $caja->saldo, 2) }}
                            </option>
                        @endforeach
                    </select>
                    <span class="help">Si eliges una caja, se descuenta el total de la compra.</span>
                </div>
            </div>

            <div class="grid2" style="margin-top:12px;">
                <div class="field">
                    <label class="label">Proveedor / negocio / mercado</label>
                    <input type="text" name="proveedor_nombre" class="input" value="{{ old('proveedor_nombre') }}" placeholder="Ej: Mercado de abastos">
                </div>
                <div class="field">
                    <label class="label">DNI / RUC del proveedor (opcional)</label>
                    <input type="text" name="proveedor_doc" class="input" value="{{ old('proveedor_doc') }}" maxlength="20" placeholder="Opcional">
                </div>
                <div class="field">
                    <label class="label">Lugar de compra (opcional)</label>
                    <input type="text" name="lugar_compra" class="input" value="{{ old('lugar_compra') }}" placeholder="Ej: Mercado central, tienda de la esquina">
                </div>
                <div class="field">
                    <label class="label">Notas (opcional)</label>
                    <input type="text" name="notas" class="input" value="{{ old('notas', $prefillNotas ?? '') }}" maxlength="500" placeholder="Detalle adicional">
                </div>
            </div>

            <div class="grid2" style="margin-top:12px;">
                <div class="field">
                    <label class="label">Foto del comprobante / boleta (opcional)</label>
                    <input type="file" name="soporte_compra" class="input" accept="image/*,application/pdf">
                    <span class="help">JPG, PNG, WEBP o PDF. Maximo 4 MB.</span>
                </div>
                <div class="field">
                    <label class="label">Foto de la compra / productos (opcional)</label>
                    <input type="file" name="evidencia_compra" class="input" accept="image/*" capture="environment">
                    <span class="help">Se guarda como evidencia de la compra.</span>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom:12px;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
                <h2 class="section-title" style="margin:0;"><i class="fas fa-carrot" style="color:var(--primary);"></i> Productos</h2>
                <button type="button" class="btn btn-ghost btn-sm" onclick="abrirNuevoInsumo()">
                    <i class="fas fa-plus"></i> Nuevo insumo
                </button>
            </div>
            <p class="muted" style="font-size:12px; margin:0 0 6px;">Puedes ingresar el precio por unidad o el <strong>total pagado</strong> (Ej: 5 kg por S/ 50). Cambia entre kg, gramos o unidad y el sistema convierte la cantidad automáticamente. El stock y costo se calculan según la unidad y el rendimiento del insumo.</p>
            <p class="muted" style="font-size:12px; margin:0 0 10px;"><i class="fas fa-pen"></i> Después de agregar un producto, edita su unidad, cantidad y precio directamente en su tarjeta. Si falta una presentación (ej: 19 kg), pulsa <strong>Agregar presentación</strong>. Presionar <strong>Enter</strong> ya no guarda la compra: solo el botón <strong>Registrar compra</strong>.</p>

            <div class="toolbar" style="margin-bottom:8px;">
                <div class="search-wrap" style="width:100%; flex:1 1 auto;">
                    <i class="fas fa-search"></i>
                    <input type="text" id="buscarProducto" class="input" placeholder="Buscar insumo por nombre o codigo..." autocomplete="off">
                </div>
            </div>
            <div id="resultadosBusqueda" class="search-results" style="display:none;"></div>

            <div id="itemsWrap"></div>
            <div id="sinItems" class="empty">Busca y selecciona al menos un producto.</div>

            <div class="totals-box">
                <span>Total a pagar</span>
                <strong id="totalDisplay">S/ 0.00</strong>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" id="btnGuardar" style="margin-bottom:24px;">
            <i class="fas fa-save"></i> Registrar compra
        </button>
    </form>
</div>

<div class="modal-backdrop" id="modalInsumo">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Nuevo insumo</h3>
            <button type="button" class="sheet-close" onclick="cerrarNuevoInsumo()"><i class="fas fa-xmark"></i></button>
        </div>
        <form id="formNuevoInsumo">
            <div class="grid2">
                <div class="field" style="grid-column:1/-1;">
                    <label class="label">Nombre del insumo</label>
                    <input type="text" name="nombre" class="input" required maxlength="200" placeholder="Ej: Tomate italiano">
                </div>
                <div class="field">
                    <label class="label">Categoria</label>
                    <select name="categoria_id" class="input" required>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->cat_id }}">{{ $categoria->cat_nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label">Unidad base (stock y recetas)</label>
                    <select name="medida_base_id" class="input" required>
                        @foreach ($medidas as $medida)
                            <option value="{{ $medida->medida_id }}">{{ $medida->medida_nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label">Unidad de compra / presentacion</label>
                    <select name="medida_compra_id" class="input" required>
                        @foreach ($medidas as $medida)
                            <option value="{{ $medida->medida_id }}" {{ $loop->index === 1 ? 'selected' : '' }}>{{ $medida->medida_nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label">Contenido (unidades base)</label>
                    <input type="number" name="factor" class="input" step="0.0001" min="0.0001" value="1" required>
                    <span class="help">Ej: 1 kg = 1000 g -> contenido 1000.</span>
                </div>
                <div class="field">
                    <label class="label">Costo de la presentacion</label>
                    <input type="number" name="costo_presentacion" class="input" step="0.01" min="0" value="0" required>
                </div>
                <div class="field">
                    <label class="label">Rendimiento (opcional)</label>
                    <input type="number" name="rendimiento" class="input" step="0.0001" min="0.0001" max="1000" value="1">
                    <span class="help">Ej: 0.85 si se aprovecha el 85% del peso comprado.</span>
                </div>
            </div>
            <input type="hidden" name="tipo" value="insumo">
            <input type="hidden" name="maneja_stock" value="1">
            <div id="insumoError" class="alert alert-error" style="display:none; margin-top:10px;"></div>
            <button type="submit" class="btn btn-primary btn-block" id="btnGuardarInsumo" style="margin-top:12px;">
                <i class="fas fa-plus"></i> Crear insumo y buscarlo
            </button>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalPresentacion">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Nueva presentación <small id="presentacionProducto" class="text-muted" style="font-weight:400;font-size:13px;"></small></h3>
            <button type="button" class="sheet-close" onclick="cerrarPresentacion()"><i class="fas fa-xmark"></i></button>
        </div>
        <form id="formPresentacion">
            <input type="hidden" name="prod_id" id="presentacionProdId">
            <div class="grid2">
                <div class="field">
                    <label class="label">Unidad de medida</label>
                    <select name="medida_id" id="presentacionMedida" class="input" required>
                        @foreach ($medidas as $medida)
                            <option value="{{ $medida->medida_id }}">{{ $medida->medida_nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label" id="presentacionContenidoLabel">Contenido de la presentación</label>
                    <input type="number" name="factor_conversion" class="input" step="0.0001" min="0.0001" value="1" required>
                    <span class="help" id="presentacionContenidoHelp">Indica cuántas unidades base contiene la presentación.</span>
                </div>
                <div class="field" style="grid-column:1/-1;">
                    <label class="label">Costo de la presentación (opcional)</label>
                    <input type="number" name="costo" class="input" step="0.01" min="0" value="0">
                    <span class="help">Se usará como precio inicial del ítem; luego puedes editarlo en la tarjeta.</span>
                </div>
            </div>
            <div id="presentacionError" class="alert alert-error" style="display:none; margin-top:10px;"></div>
            <button type="submit" class="btn btn-primary btn-block" id="btnGuardarPresentacion" style="margin-top:12px;">
                <i class="fas fa-plus"></i> Agregar presentación
            </button>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const buscarUrl = '{{ route('admin.compras.buscar-productos') }}';
    const insumoUrl = '{{ route('admin.compras.rapida.insumo') }}';
    const unidadUrl = '{{ route('admin.compras.rapida.unidad') }}';

    let items = @json($prefillItems ?? []);
    let resultados = [];
    let busquedaTimer = null;

    function esc(text) {
        return String(text ?? '').replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c];
        });
    }

    function money(value) {
        return 'S/ ' + (Number(value) || 0).toFixed(2);
    }

    function unidadBaseDe(it) {
        const unidades = (it && Array.isArray(it.unidades)) ? it.unidades : [];
        return unidades.find(function (u) { return Number(u.factor || 1) === 1; })
            || unidades.slice().sort(function (a, b) { return Number(a.factor || 1) - Number(b.factor || 1); })[0]
            || null;
    }

    function unidadLabel(u, it) {
        const factor = Number(u.factor || 1);
        if (!factor || factor === 1) {
            return u.nombre || 'UND';
        }
        const base = unidadBaseDe(it);
        const baseTxt = base && base.nombre ? ' ' + base.nombre : '';
        return (u.nombre || 'UND') + ' (x' + factor + baseTxt + ')';
    }

    function filtrarPorEmpresa() {
        const empresaId = document.getElementById('empresaSelect').value;
        const almacenSelect = document.getElementById('almacenSelect');
        const cajaSelect = document.getElementById('cajaSelect');

        let almacenVisible = false;
        Array.from(almacenSelect.options).forEach(function (opt) {
            const ok = String(opt.dataset.empresa || '') === String(empresaId);
            opt.hidden = !ok;
            opt.disabled = !ok;
            if (ok) almacenVisible = true;
        });
        if (!almacenVisible) {
            Array.from(almacenSelect.options).forEach(function (opt) {
                opt.hidden = false;
                opt.disabled = false;
            });
        }
        if (almacenSelect.selectedOptions.length && almacenSelect.selectedOptions[0].disabled) {
            const first = Array.from(almacenSelect.options).find(function (o) { return !o.disabled; });
            if (first) almacenSelect.value = first.value;
        }

        let cajaVisible = false;
        Array.from(cajaSelect.options).forEach(function (opt) {
            if (!opt.value) return;
            const optEmpresa = String(opt.dataset.empresa || '');
            const ok = optEmpresa === '' || optEmpresa === String(empresaId);
            opt.hidden = !ok;
            opt.disabled = !ok;
            if (ok) cajaVisible = true;
        });
        if (cajaSelect.selectedOptions.length && cajaSelect.selectedOptions[0].disabled) {
            cajaSelect.value = '';
        }
        if (!cajaVisible) {
            cajaSelect.value = '';
        }
    }

    function abrirNuevoInsumo() {
        document.getElementById('modalInsumo').classList.add('open');
    }
    function cerrarNuevoInsumo() {
        document.getElementById('modalInsumo').classList.remove('open');
        document.getElementById('insumoError').style.display = 'none';
    }

    document.getElementById('formNuevoInsumo').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('btnGuardarInsumo');
        const errorBox = document.getElementById('insumoError');
        errorBox.style.display = 'none';
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando...';

        const formData = new FormData(this);
        try {
            const resp = await fetch(insumoUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: formData
            });
            const data = await resp.json();
            if (!resp.ok || !data.success) {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'No se pudo crear el insumo.');
                throw new Error(msg);
            }
            const nombre = this.querySelector('[name="nombre"]').value;
            cerrarNuevoInsumo();
            this.reset();
            const input = document.getElementById('buscarProducto');
            input.value = nombre;
            buscarProductos();
        } catch (err) {
            errorBox.textContent = err.message || 'Error al crear el insumo.';
            errorBox.style.display = 'flex';
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-plus"></i> Crear insumo y buscarlo';
        }
    });

    document.getElementById('buscarProducto').addEventListener('input', function () {
        clearTimeout(busquedaTimer);
        busquedaTimer = setTimeout(buscarProductos, 250);
    });

    async function buscarProductos() {
        const q = document.getElementById('buscarProducto').value.trim();
        const box = document.getElementById('resultadosBusqueda');
        if (q.length < 2) {
            resultados = [];
            box.style.display = 'none';
            box.innerHTML = '';
            return;
        }
        const almId = document.getElementById('almacenSelect').value;
        try {
            const resp = await fetch(buscarUrl + '?q=' + encodeURIComponent(q) + '&alm_id=' + encodeURIComponent(almId), {
                headers: { 'Accept': 'application/json' }
            });
            resultados = await resp.json();
            if (!Array.isArray(resultados)) resultados = [];
        } catch (err) {
            resultados = [];
        }

        if (!resultados.length) {
            box.innerHTML = '<div class="empty" style="padding:14px;">Sin resultados</div>';
            box.style.display = 'block';
            return;
        }

        box.innerHTML = resultados.map(function (p, idx) {
            const rend = Number(p.rendimiento || 1);
            const rendTxt = rend !== 1 ? ' | Rend. ' + Math.round(rend * 100) + '%' : '';
            return '<div class="search-result" onclick="agregarProducto(' + idx + ')">' +
                '<div><div class="search-result-name">' + esc(p.nombre) + '</div>' +
                '<div class="search-result-meta">' + esc(p.codigo || '') + ' | Stock: ' + Number(p.stock || 0).toFixed(2) + rendTxt + '</div></div>' +
                '<span class="badge badge-success"><i class="fas fa-plus"></i> Agregar</span>' +
                '</div>';
        }).join('');
        box.style.display = 'block';
    }

    function redondear(value, decimals) {
        const f = Math.pow(10, decimals);
        return Math.round((Number(value) || 0) * f) / f;
    }

    function subtotalItem(it) {
        if ((it.modo || 'unit') === 'total') {
            return redondear(Number(it.totalPagado) || 0, 2);
        }
        return redondear((Number(it.cantidad) || 0) * (Number(it.precio) || 0), 2);
    }

    function precioUnitarioItem(it) {
        if ((it.modo || 'unit') === 'total') {
            const cantidad = Number(it.cantidad) || 0;
            return cantidad > 0 ? (Number(it.totalPagado) || 0) / cantidad : 0;
        }
        return Number(it.precio) || 0;
    }

    function agregarProducto(idx) {
        const p = resultados[idx];
        if (!p) return;
        const existente = items.find(function (it) { return Number(it.producto_id) === Number(p.prod_id); });
        if (existente) {
            const cantidadActual = Number(existente.cantidad) || 0;
            if ((existente.modo || 'unit') === 'total') {
                const unitario = cantidadActual > 0 ? (Number(existente.totalPagado) || 0) / cantidadActual : (Number(existente.precio) || 0);
                existente.cantidad = cantidadActual + 1;
                existente.precio = unitario;
                existente.totalPagado = redondear(unitario * existente.cantidad, 2);
            } else {
                existente.cantidad = cantidadActual + 1;
                existente.totalPagado = redondear(existente.cantidad * (Number(existente.precio) || 0), 2);
            }
        } else {
            const unidades = Array.isArray(p.unidades) ? p.unidades : [];
            const primera = unidades[0] || null;
            if (!primera) {
                alert('El producto no tiene unidades configuradas.');
                return;
            }
            const costo = Number(primera.costo || 0);
            items.push({
                producto_id: p.prod_id,
                nombre: p.nombre,
                codigo: p.codigo || '',
                rendimiento: Number(p.rendimiento || 1),
                unidad_id: primera.prod_unidad_id,
                unidades: unidades,
                cantidad: 1,
                precio: costo > 0 ? costo : 0,
                totalPagado: redondear(costo > 0 ? costo : 0, 2),
                modo: 'unit',
                descripcion: p.nombre
            });
        }
        document.getElementById('buscarProducto').value = '';
        document.getElementById('resultadosBusqueda').style.display = 'none';
        document.getElementById('resultadosBusqueda').innerHTML = '';
        resultados = [];
        renderItems();
    }

    function quitarItem(idx) {
        items.splice(idx, 1);
        renderItems();
    }

    function cambiarUnidad(idx, unidadId) {
        const it = items[idx];
        if (!it) return;
        const oldId = Number(it.unidad_id);
        const newId = Number(unidadId);
        if (oldId === newId) return;

        const oldUnidad = (it.unidades || []).find(function (u) { return Number(u.prod_unidad_id) === oldId; });
        const newUnidad = (it.unidades || []).find(function (u) { return Number(u.prod_unidad_id) === newId; });
        const oldFactor = oldUnidad ? (Number(oldUnidad.factor) || 1) : 1;
        const newFactor = newUnidad ? (Number(newUnidad.factor) || 1) : 1;

        if (oldFactor > 0 && newFactor > 0) {
            const cantidadActual = Number(it.cantidad) || 0;
            it.cantidad = redondear(cantidadActual * oldFactor / newFactor, 4);
            if ((it.modo || 'unit') === 'total') {
                it.precio = precioUnitarioItem(it);
            } else {
                it.precio = redondear((Number(it.precio) || 0) * newFactor / oldFactor, 6);
                it.totalPagado = redondear(it.cantidad * it.precio, 2);
            }
        }

        it.unidad_id = newId;
        renderItems();
    }

    function cambiarModo(idx, modo) {
        const it = items[idx];
        if (!it || (it.modo || 'unit') === modo) return;

        if (modo === 'total') {
            it.totalPagado = subtotalItem(it);
            it.precio = precioUnitarioItem(it);
        } else {
            it.precio = precioUnitarioItem(it);
            it.totalPagado = redondear((Number(it.cantidad) || 0) * it.precio, 2);
        }
        it.modo = modo;
        renderItems();
    }

    function actualizarCampo(idx, campo, value) {
        const it = items[idx];
        if (!it) return;

        if (campo === 'descripcion') {
            it.descripcion = value;
            return;
        }

        const num = parseFloat(value) || 0;
        if (campo === 'cantidad') {
            it.cantidad = num;
            if ((it.modo || 'unit') === 'total') {
                it.precio = num > 0 ? (Number(it.totalPagado) || 0) / num : 0;
            } else {
                it.totalPagado = redondear(num * (Number(it.precio) || 0), 2);
            }
        } else if (campo === 'precio') {
            it.precio = num;
            it.totalPagado = redondear((Number(it.cantidad) || 0) * num, 2);
        } else if (campo === 'totalPagado') {
            it.totalPagado = num;
            it.precio = (Number(it.cantidad) || 0) > 0 ? num / (Number(it.cantidad) || 0) : 0;
        }

        sincronizarItemDom(idx);
    }

    function sincronizarItemDom(idx) {
        const it = items[idx];
        if (!it) return;

        const precioInput = document.querySelector('input[name="items[' + idx + '][precio]"]');
        if (precioInput) precioInput.value = precioUnitarioItem(it).toFixed(6);

        const totalInput = document.querySelector('input[name="items[' + idx + '][total]"]');
        if (totalInput) totalInput.value = subtotalItem(it).toFixed(2);

        const subEl = document.querySelector('[data-subtotal="' + idx + '"]');
        if (subEl) subEl.textContent = money(subtotalItem(it));

        const refEl = document.querySelector('[data-ref="' + idx + '"]');
        if (refEl) {
            refEl.textContent = (it.modo || 'unit') === 'total'
                ? 'Unitario: ' + money(precioUnitarioItem(it))
                : '';
        }

        actualizarSubtotales();
    }

    function renderItems() {
        const wrap = document.getElementById('itemsWrap');
        const vacio = document.getElementById('sinItems');
        if (!items.length) {
            wrap.innerHTML = '';
            vacio.style.display = 'block';
            actualizarSubtotales();
            return;
        }
        vacio.style.display = 'none';

        wrap.innerHTML = items.map(function (it, idx) {
            const rend = Number(it.rendimiento || 1);
            const rendTxt = rend !== 1 ? ' | Rend. ' + Math.round(rend * 100) + '%' : '';
            const esTotal = (it.modo || 'unit') === 'total';
            const unidades = (it.unidades || []).map(function (u) {
                const sel = Number(u.prod_unidad_id) === Number(it.unidad_id) ? ' selected' : '';
                return '<option value="' + u.prod_unidad_id + '"' + sel + '>' + esc(unidadLabel(u, it)) + '</option>';
            }).join('');

            const precioHtml = esTotal
                ? '<div class="field"><label class="label">Total pagado</label>' +
                    '<input type="number" class="input" step="0.01" min="0" required value="' + (Number(it.totalPagado) || 0).toFixed(2) + '" oninput="actualizarCampo(' + idx + ', \'totalPagado\', this.value)">' +
                    '<div class="item-ref" data-ref="' + idx + '">Unitario: ' + money(precioUnitarioItem(it)) + '</div>' +
                  '</div>'
                : '<div class="field"><label class="label">Precio por unidad</label>' +
                    '<input type="number" class="input" step="0.0001" min="0" required value="' + (Number(it.precio) || 0) + '" oninput="actualizarCampo(' + idx + ', \'precio\', this.value)">' +
                    '<div class="item-ref" data-ref="' + idx + '"></div>' +
                  '</div>';

            return '<div class="item-card">' +
                '<div class="item-head">' +
                    '<div><div class="item-name">' + esc(it.nombre) + '</div>' +
                    '<div class="search-result-meta">' + esc(it.codigo) + rendTxt + '</div></div>' +
                    '<button type="button" class="item-remove" onclick="quitarItem(' + idx + ')" title="Quitar"><i class="fas fa-trash"></i></button>' +
                '</div>' +
                '<div class="mode-row">' +
                    '<span class="mode-label">Ingresar precio:</span>' +
                    '<div class="mode-toggle">' +
                        '<button type="button" class="mode-btn' + (!esTotal ? ' active' : '') + '" onclick="cambiarModo(' + idx + ', \'unit\')">Por unidad</button>' +
                        '<button type="button" class="mode-btn' + (esTotal ? ' active' : '') + '" onclick="cambiarModo(' + idx + ', \'total\')">Total pagado</button>' +
                    '</div>' +
                '</div>' +
                '<div class="item-grid">' +
                    '<div class="field"><label class="label">Unidad de compra</label>' +
                        '<select class="input" onchange="cambiarUnidad(' + idx + ', this.value)">' + unidades + '</select>' +
                        '<button type="button" class="btn btn-ghost btn-sm" style="margin-top:6px;width:100%;" onclick="abrirPresentacion(' + idx + ')"><i class="fas fa-plus"></i> Agregar presentación</button>' +
                        '<input type="hidden" name="items[' + idx + '][producto_id]" value="' + it.producto_id + '">' +
                        '<input type="hidden" name="items[' + idx + '][unidad_id]" value="' + it.unidad_id + '">' +
                        '<input type="hidden" name="items[' + idx + '][descripcion]" value="' + esc(it.descripcion) + '">' +
                        '<input type="hidden" name="items[' + idx + '][precio]" value="' + precioUnitarioItem(it).toFixed(6) + '">' +
                        '<input type="hidden" name="items[' + idx + '][total]" value="' + subtotalItem(it).toFixed(2) + '">' +
                        '<input type="hidden" name="items[' + idx + '][modo]" value="' + (it.modo || 'unit') + '">' +
                    '</div>' +
                    '<div class="field"><label class="label">Cantidad</label>' +
                        '<input type="number" class="input" name="items[' + idx + '][cantidad]" step="0.0001" min="0.0001" required value="' + it.cantidad + '" oninput="actualizarCampo(' + idx + ', \'cantidad\', this.value)">' +
                    '</div>' +
                    precioHtml +
                    '<div class="item-subtotal" data-subtotal="' + idx + '">' + money(subtotalItem(it)) + '</div>' +
                '</div>' +
            '</div>';
        }).join('');

        actualizarSubtotales();
    }

    function actualizarSubtotales() {
        let total = 0;
        items.forEach(function (it, idx) {
            const sub = subtotalItem(it);
            total += sub;
            const el = document.querySelector('[data-subtotal="' + idx + '"]');
            if (el) el.textContent = money(sub);
        });
        document.getElementById('totalDisplay').textContent = money(total);
    }

    let presentacionIndex = null;

    function abrirPresentacion(idx) {
        const it = items[idx];
        if (!it) return;
        presentacionIndex = idx;

        const form = document.getElementById('formPresentacion');
        form.reset();
        document.getElementById('presentacionProdId').value = it.producto_id;
        document.getElementById('presentacionProducto').textContent = '- ' + it.nombre;

        // Preseleccionar la unidad de medida de la unidad actual del ítem (ej: KILOGRAMO).
        const actual = (it.unidades || []).find(function (u) {
            return Number(u.prod_unidad_id) === Number(it.unidad_id);
        });
        if (actual && actual.medida_id) {
            document.getElementById('presentacionMedida').value = String(actual.medida_id);
        }

        // Indicar en qué unidad base se debe expresar el contenido (ej: GRAMO o KILOGRAMO).
        const base = unidadBaseDe(it);
        const baseNombre = (base && base.nombre) ? base.nombre : 'unidad base';
        document.getElementById('presentacionContenidoLabel').textContent = 'Contenido de la presentación (en ' + baseNombre + ')';
        let ayuda = 'Indica cuántas unidades base (' + baseNombre + ') contiene la presentación.';
        if (/^GRAMO/i.test(baseNombre)) {
            ayuda = 'La unidad base es GRAMO: para un balde de 19 kg escribe 19000.';
        } else if (/^(KILOGRAMO|KILO)/i.test(baseNombre)) {
            ayuda = 'La unidad base es KILOGRAMO: para un balde de 19 kg escribe 19.';
        }
        document.getElementById('presentacionContenidoHelp').textContent = ayuda;

        document.getElementById('presentacionError').style.display = 'none';
        document.getElementById('modalPresentacion').classList.add('open');
    }

    function cerrarPresentacion() {
        document.getElementById('modalPresentacion').classList.remove('open');
        document.getElementById('presentacionError').style.display = 'none';
    }

    document.getElementById('formPresentacion').addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target && e.target.tagName === 'INPUT') {
            e.preventDefault();
        }
    });

    document.getElementById('formPresentacion').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('btnGuardarPresentacion');
        const errorBox = document.getElementById('presentacionError');
        errorBox.style.display = 'none';
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Agregando...';

        try {
            const resp = await fetch(unidadUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: new FormData(this)
            });
            const data = await resp.json();
            if (!resp.ok || !data.success) {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'No se pudo agregar la presentación.');
                throw new Error(msg);
            }

            const it = items[presentacionIndex];
            if (it && data.unidad) {
                const nueva = data.unidad;
                it.unidades = Array.isArray(it.unidades) ? it.unidades : [];
                const existe = it.unidades.some(function (u) {
                    return Number(u.prod_unidad_id) === Number(nueva.prod_unidad_id);
                });
                if (!existe) it.unidades.push(nueva);
                it.unidad_id = nueva.prod_unidad_id;

                if (Number(nueva.costo) > 0) {
                    it.precio = Number(nueva.costo);
                    it.totalPagado = redondear((Number(it.cantidad) || 0) * it.precio, 2);
                }
                renderItems();
            }
            cerrarPresentacion();
        } catch (err) {
            errorBox.textContent = err.message || 'Error al agregar la presentación.';
            errorBox.style.display = 'flex';
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-plus"></i> Agregar presentación';
        }
    });

    // Evitar que Enter dentro de un campo guarde la compra por accidente.
    // En el buscador, Enter agrega el primer resultado si existe.
    document.getElementById('formCompra').addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        const t = e.target;
        if (!t) return;

        if (t.id === 'buscarProducto') {
            e.preventDefault();
            if (resultados.length > 0 && t.value.trim().length >= 2) {
                agregarProducto(0);
            } else {
                t.blur();
            }
            return;
        }

        if (t.tagName === 'INPUT' && ['submit', 'button', 'file', 'checkbox', 'radio'].indexOf(t.type) === -1) {
            e.preventDefault();
            t.blur();
        }
    });

    // En el modal de nuevo insumo, Enter tampoco debe crear el insumo por accidente.
    document.getElementById('formNuevoInsumo').addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target && e.target.tagName === 'INPUT') {
            e.preventDefault();
        }
    });

    document.getElementById('formCompra').addEventListener('submit', function (e) {
        const btnGuardar = document.getElementById('btnGuardar');
        if (btnGuardar.disabled) {
            e.preventDefault();
            return;
        }
        if (!items.length) {
            e.preventDefault();
            alert('Agrega al menos un producto a la compra.');
            return;
        }
        const cajaSelect = document.getElementById('cajaSelect');
        if (cajaSelect.value) {
            const opt = cajaSelect.selectedOptions[0];
            const saldo = Number(opt.dataset.saldo || 0);
            const total = items.reduce(function (acc, it) {
                return acc + subtotalItem(it);
            }, 0);
            if (total > saldo + 0.0001) {
                e.preventDefault();
                alert('Saldo insuficiente en la caja chica. Disponible: ' + money(saldo) + ', total: ' + money(total));
                return;
            }
        }
        btnGuardar.disabled = true;
        btnGuardar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    });

    (function initEmpresaDesdeCaja() {
        const cajaSelect = document.getElementById('cajaSelect');
        if (cajaSelect.value) {
            const opt = cajaSelect.selectedOptions[0];
            const emp = opt ? String(opt.dataset.empresa || '') : '';
            const empresaSelect = document.getElementById('empresaSelect');
            if (emp && empresaSelect.querySelector('option[value="' + emp + '"]')) {
                empresaSelect.value = emp;
            }
        }
    })();

    document.getElementById('empresaSelect').addEventListener('change', filtrarPorEmpresa);
    filtrarPorEmpresa();
    renderItems();
</script>
@endsection
