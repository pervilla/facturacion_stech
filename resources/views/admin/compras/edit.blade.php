@extends('adminlte::page')
@section('title', 'Editar Compra')
@section('plugins.Select2', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Editar Compra {{ $comprobante->serie }}-{{ $comprobante->numero }}</h1>
        <a href="{{ route('admin.compras.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
@stop

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title">Datos de la compra</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Fecha <span class="text-danger">*</span></label>
                            <input type="date" id="fecha" class="form-control" value="{{ $comprobante->fecha_de_emision->format('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>{{ $comprobante->origen_compra === 'INFORMAL' ? 'Referencia' : 'Nro Comprobante' }}</label>
                            <input type="text" id="nroComprobante" class="form-control" value="{{ $comprobante->observaciones ? str_replace(['Compra manual - ', 'Compra informal - '], '', $comprobante->observaciones) : '' }}">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>Proveedor</label>
                            <select id="proveedorId" class="form-control select2-proveedor" style="width:100%">
                                @if ($comprobante->entidadComercial)
                                    <option value="{{ $comprobante->cliente_id }}" selected>
                                        {{ $comprobante->entidadComercial->razon_social }}
                                    </option>
                                @endif
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="button" id="btnClearProveedor" class="btn btn-sm btn-outline-secondary mb-3">
                            <i class="fas fa-times"></i> Limpiar
                        </button>
                    </div>
                </div>
                @php
                    $condicionActual = strtoupper(trim((string) $comprobante->condicion_venta)) === 'CREDITO' ? 'CREDITO' : 'CONTADO';
                    $diasActuales = ($comprobante->fecha_de_emision && $comprobante->fecha_de_vencimiento)
                        ? max(0, (int) $comprobante->fecha_de_emision->diffInDays($comprobante->fecha_de_vencimiento, false))
                        : 30;
                @endphp
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group mb-0">
                            <label>Condición de pago</label>
                            <select id="condicion_venta" class="form-control">
                                <option value="CONTADO" {{ $condicionActual === 'CONTADO' ? 'selected' : '' }}>Contado</option>
                                <option value="CREDITO" {{ $condicionActual === 'CREDITO' ? 'selected' : '' }}>Crédito</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4 credito-compra-campo" style="{{ $condicionActual === 'CREDITO' ? '' : 'display:none' }}">
                        <div class="form-group mb-0">
                            <label>Días de crédito</label>
                            <input type="number" id="dias_credito" class="form-control" min="0" max="365" value="{{ $diasActuales }}">
                        </div>
                    </div>
                    <div class="col-md-4 credito-compra-campo" style="{{ $condicionActual === 'CREDITO' ? '' : 'display:none' }}">
                        <div class="form-group mb-0">
                            <label>Fecha de vencimiento</label>
                            <input type="date" id="fecha_vencimiento" class="form-control" value="{{ $comprobante->fecha_de_vencimiento ? $comprobante->fecha_de_vencimiento->format('Y-m-d') : '' }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title">Productos</h3>
                <div class="card-tools">
                    <span class="badge badge-info" id="contadorItems">0 items</span>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm table-hover mb-0" id="tablaItems">
                    <thead class="bg-light">
                        <tr>
                            <th style="width:35%">Producto</th>
                            <th style="width:15%">Unidad</th>
                            <th style="width:12%">Cantidad</th>
                            <th style="width:12%">Modo</th>
                            <th style="width:15%">Precio / Total</th>
                            <th style="width:15%">Total</th>
                            <th style="width:8%"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="card-footer">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Total: </strong><span id="totalGeneral" class="text-success font-weight-bold">S/ 0.00</span>
                    </div>
                    <div class="col-md-6 text-right">
                        <button id="btnGuardar" class="btn btn-warning btn-lg">
                            <i class="fas fa-save"></i> GUARDAR CAMBIOS
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title">Buscar productos</h3>
            </div>
            <div class="card-body">
                <input type="text" id="buscarProducto" class="form-control" placeholder="Buscar por nombre...">
                <div id="resultadosBusqueda" class="mt-2" style="max-height:500px;overflow-y:auto">
                    <p class="text-muted text-center mt-4">Escriba al menos 2 caracteres</p>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
@php
$igvVal = \App\Models\Igv::where('activo', 'activo')->value('valor') ?? 0.18;
$esInformal = $comprobante->origen_compra === 'INFORMAL';
$itemsJson = $comprobante->items->map(function($item) use ($igvVal, $esInformal) {
    $precioConIgv = $esInformal
        ? round((float) ($item->precio_base ?? 0), 2)
        : round(($item->precio_base ?? 0) * (1 + $igvVal), 2);
    $unidades = optional($item->producto)->unidades->map(function($u) {
        return [
            'prod_unidad_id' => $u->prod_unidad_id,
            'nombre'         => optional($u->medida)->medida_nombre ?? 'UND',
            'costo'          => (float) ($u->costo ?? 0),
            'factor'         => (float) ($u->factor_conversion ?? 1),
        ];
    })->values() ?? [];
    return [
        'producto_id'     => $item->producto_id,
        'producto_nombre' => optional($item->producto)->prod_nombre ?? 'Producto #'.$item->producto_id,
        'unidad_id'       => $item->unidad_id,
        'unidad_nombre'   => optional(optional($item->unidad)->medida)->medida_nombre ?? 'UND',
        'cantidad'        => (float) $item->cantidad,
        'precio'          => $precioConIgv,
        'costo'           => (float) ($item->precio_base ?? 0),
        'modo'            => $item->modo_precio ?: 'unit',
        'totalPagado'     => $item->total_pagado !== null
            ? (float) $item->total_pagado
            : round((float) $item->cantidad * $precioConIgv, 2),
        'unidades'        => $unidades,
    ];
});
@endphp
<script>
var items = [];
var contador = 0;
var igvRate = {{ $igvVal ?? 0.18 }};
var productosCache = {};
var compId = {{ $comprobante->id }};

// Precargar items existentes
var itemsIniciales = @json($itemsJson);

$(document).ready(function() {
    $('.select2-proveedor').select2({
        theme: 'bootstrap4',
        ajax: {
            url: '{{ route("admin.entidades.select2") }}',
            dataType: 'json',
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: function(p) { return { q: p.term }; },
            processResults: function(d) { return { results: d }; }
        },
        placeholder: 'Buscar proveedor...',
        allowClear: true,
        minimumInputLength: 2
    });

    $('#btnClearProveedor').click(function() {
        $('#proveedorId').val(null).trigger('change');
    });

    var searchTimeout;
    $('#buscarProducto').on('input', function() {
        clearTimeout(searchTimeout);
        var q = $(this).val().trim();
        if (q.length < 2) {
            $('#resultadosBusqueda').html('<p class="text-muted text-center mt-4">Escriba al menos 2 caracteres</p>');
            return;
        }
        searchTimeout = setTimeout(function() { buscarProductos(q); }, 300);
    });

    $('#btnGuardar').click(function() { guardarCambios(); });

    $('#condicion_venta').on('change', actualizarCreditoCompra);
    $('#dias_credito').on('input change', actualizarCreditoCompra);
    $('#fecha').on('change', actualizarCreditoCompra);

    $(document).on('click', '.producto-item', function() {
        var prodId = parseInt($(this).data('id'));
        var p = productosCache[prodId];
        if (p) agregarProducto(p);
    });

    $(document).on('input', '.cantidad-input', function() {
        var idx = parseInt($(this).data('idx'));
        if (items[idx]) {
            items[idx].cantidad = parseFloat($(this).val()) || 0;
            actualizarFila(idx);
            actualizarTotales();
        }
    });

    $(document).on('change', '.unidad-select', function() {
        var idx = parseInt($(this).data('idx'));
        var unidId = parseInt($(this).val());
        var $opt = $(this).find(':selected');
        if (items[idx]) {
            items[idx].unidad_id = unidId;
            items[idx].costo = parseFloat($opt.data('costo') || 0);
            items[idx].unidad_nombre = $opt.text();
            items[idx].precio = items[idx].costo || items[idx].precio;
            actualizarFila(idx);
            actualizarTotales();
        }
    });

    $(document).on('input', '.precio-input', function() {
        var idx = parseInt($(this).data('idx'));
        if (items[idx]) {
            var valor = parseFloat($(this).val()) || 0;
            if (items[idx].modo === 'total') {
                items[idx].totalPagado = valor;
                items[idx].precio = items[idx].cantidad > 0 ? valor / items[idx].cantidad : 0;
            } else {
                items[idx].precio = valor;
                items[idx].totalPagado = (items[idx].cantidad || 0) * valor;
            }
            actualizarFila(idx);
            actualizarTotales();
        }
    });

    $(document).on('change', '.modo-select', function() {
        var idx = parseInt($(this).data('idx'));
        if (!items[idx]) return;
        var nuevoModo = $(this).val();
        if (nuevoModo === 'total') {
            items[idx].totalPagado = (items[idx].cantidad || 0) * (items[idx].precio || 0);
            items[idx].modo = 'total';
            $('.precio-input[data-idx="' + idx + '"]').val(items[idx].totalPagado.toFixed(2));
        } else {
            items[idx].precio = (items[idx].cantidad || 0) > 0
                ? (items[idx].totalPagado || 0) / items[idx].cantidad
                : (items[idx].precio || 0);
            items[idx].modo = 'unit';
            $('.precio-input[data-idx="' + idx + '"]').val(items[idx].precio.toFixed(2));
        }
        actualizarFila(idx);
        actualizarTotales();
    });

    $(document).on('click', '.btn-eliminar', function() {
        var idx = parseInt($(this).data('idx'));
        items.splice(idx, 1);
        reindexTabla();
        actualizarTotales();
    });

    // Precargar items
    itemsIniciales.forEach(function(it) { agregarProducto(it, true); });
});

function buscarProductos(q) {
    productosCache = {};
    $.get('{{ route("admin.compras.buscar-productos") }}', { q: q, alm_id: {{ $comprobante->alm_id }} })
        .done(function(data) {
            if (!data || data.length === 0) {
                $('#resultadosBusqueda').html('<p class="text-muted text-center mt-4">Sin resultados</p>');
                return;
            }
            var html = '';
            $.each(data, function(i, p) {
                productosCache[p.prod_id] = p;
                var stockBadge = p.stock > 10
                    ? '<span class="badge badge-success float-right">'+parseFloat(p.stock).toFixed(0)+'</span>'
                    : p.stock > 0
                    ? '<span class="badge badge-warning float-right">'+parseFloat(p.stock).toFixed(0)+'</span>'
                    : '<span class="badge badge-danger float-right">0</span>';
                html += '<div class="border rounded p-2 mb-1 producto-item" style="cursor:pointer" data-id="'+p.prod_id+'">'+
                    '<strong>'+p.nombre+'</strong> '+stockBadge+'</div>';
            });
            $('#resultadosBusqueda').html(html);
        });
}

function agregarProducto(p, isPreload) {
    isPreload = isPreload || false;
    var unid = (p.unidades && p.unidades.length > 0) ? p.unidades[0] : null;
    var unidId = isPreload ? (p.unidad_id || (unid ? unid.prod_unidad_id : null)) : (unid ? unid.prod_unidad_id : null);
    var precio = p.precio || (unid ? unid.costo : 0);
    var cant  = p.cantidad || 1;

    items.push({
        producto_id: p.prod_id || p.producto_id,
        producto_nombre: p.nombre || p.producto_nombre,
        unidad_id: unidId,
        unidad_nombre: p.unidad_nombre || (unid ? unid.nombre : 'UND'),
        cantidad: cant,
        precio: precio,
        costo: p.costo || (unid ? unid.costo : 0),
        modo: p.modo || 'unit',
        totalPagado: p.totalPagado !== undefined ? p.totalPagado : (cant * precio),
        unidades: p.unidades || []
    });

    var idx = items.length - 1;
    var optsUnidad = (p.unidades || []).map(function(u) {
        var sel = u.prod_unidad_id == unidId ? 'selected' : '';
        return '<option value="'+u.prod_unidad_id+'" data-costo="'+u.costo+'" '+sel+'>'+u.nombre+'</option>';
    }).join('');

    var esTotal = items[idx].modo === 'total';
    var valorPrecio = esTotal ? items[idx].totalPagado : precio;
    var totalItem = esTotal ? items[idx].totalPagado : (cant * precio);
    var optsModo = '<option value="unit"'+(esTotal?'':' selected')+'>Por unidad</option><option value="total"'+(esTotal?' selected':'')+'>Total pagado</option>';
    var html = '<tr id="itemRow'+idx+'">'+
        '<td>'+items[idx].producto_nombre+'</td>'+
        '<td><select class="form-control form-control-sm unidad-select" data-idx="'+idx+'">'+optsUnidad+'</select></td>'+
        '<td><input type="number" class="form-control form-control-sm cantidad-input" data-idx="'+idx+'" value="'+cant+'" min="0.001" step="0.001"></td>'+
        '<td><select class="form-control form-control-sm modo-select" data-idx="'+idx+'">'+optsModo+'</select></td>'+
        '<td><input type="number" class="form-control form-control-sm precio-input" data-idx="'+idx+'" value="'+valorPrecio.toFixed(2)+'" min="0" step="0.01"></td>'+
        '<td class="text-right" id="itemTotal'+idx+'">S/ '+totalItem.toFixed(2)+'</td>'+
        '<td><button class="btn btn-xs btn-danger btn-eliminar" data-idx="'+idx+'"><i class="fas fa-trash"></i></button></td>'+
        '</tr>';
    $('#tablaItems tbody').append(html);
    $('#contadorItems').text(items.length + ' items').show();
    actualizarTotales();
}

function actualizarFila(idx) {
    var it = items[idx];
    var total = it.modo === 'total' ? (it.totalPagado || 0) : (it.cantidad * it.precio);
    $('#itemTotal'+idx).text('S/ ' + total.toFixed(2));
}

function reindexTabla() {
    $('#tablaItems tbody').empty();
    var temp = items.slice();
    items = [];
    temp.forEach(function(it) { agregarProducto(it, true); });
}

function actualizarTotales() {
    var total = 0;
    items.forEach(function(it) {
        total += it.modo === 'total' ? (it.totalPagado || 0) : (it.cantidad || 0) * (it.precio || 0);
    });
    $('#totalGeneral').text('S/ ' + total.toFixed(2));
    $('#contadorItems').text(items.length + ' items');
}

function actualizarCreditoCompra() {
    var esCredito = $('#condicion_venta').val() === 'CREDITO';
    $('.credito-compra-campo').toggle(esCredito);
    if (!esCredito) {
        $('#fecha_vencimiento').val('');
        return;
    }
    var base = $('#fecha').val();
    if (!base) return;
    var dias = parseInt($('#dias_credito').val() || '0', 10) || 0;
    var partes = base.split('-').map(Number);
    var fecha = new Date(partes[0], partes[1] - 1, partes[2]);
    if (isNaN(fecha.getTime())) return;
    fecha.setDate(fecha.getDate() + dias);
    var y = fecha.getFullYear();
    var m = String(fecha.getMonth() + 1).padStart(2, '0');
    var d = String(fecha.getDate()).padStart(2, '0');
    $('#fecha_vencimiento').val(y + '-' + m + '-' + d);
}

function guardarCambios() {
    if (items.length === 0) { toastr.warning('Agregue al menos un producto'); return; }

    Swal.fire({
        title: 'Guardar cambios?',
        text: 'Se revertira el stock anterior y se aplicara el nuevo.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Si, guardar'
    }).then(function(result) {
        if (!result.isConfirmed) return;

        Swal.fire({ title: 'Guardando...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });

        $.ajax({
            url: '{{ route("admin.compras.update", $comprobante->id) }}',
            type: 'PUT',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: {
                proveedor_id: $('#proveedorId').val(),
                fecha: $('#fecha').val(),
                nro_comprobante: $('#nroComprobante').val(),
                condicion_venta: $('#condicion_venta').val(),
                dias_credito: $('#dias_credito').val(),
                fecha_vencimiento: $('#fecha_vencimiento').val(),
                items: items.map(function(it) {
                    return {
                        producto_id: it.producto_id,
                        unidad_id: it.unidad_id,
                        cantidad: it.cantidad,
                        precio: it.modo === 'total'
                            ? (it.cantidad > 0 ? (it.totalPagado || 0) / it.cantidad : 0)
                            : it.precio,
                        modo: it.modo || 'unit',
                        total: it.modo === 'total' ? (it.totalPagado || 0) : (it.cantidad || 0) * (it.precio || 0)
                    };
                })
            }
        }).done(function(res) {
            Swal.fire({ icon: 'success', title: res.message })
                .then(function() { window.location = '{{ route("admin.compras.index") }}'; });
        }).fail(function(err) {
            var msg = err.responseJSON ? err.responseJSON.message : 'Error';
            Swal.fire('Error', msg, 'error');
        });
    });
}
</script>
@stop
