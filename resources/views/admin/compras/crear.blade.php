@extends('adminlte::page')
@section('title', 'Nueva Compra Manual')
@section('plugins.Select2', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)
@section('plugins.inputmask', true)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-cart-plus text-success"></i> Nueva Compra Manual</h1>
        <a href="{{ route('admin.compras.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Volver a Compras
        </a>
    </div>
@stop

@section('content')
<div class="row">
    {{-- COLUMNA IZQUIERDA: Formulario --}}
    <div class="col-md-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-info-circle"></i> Datos de la compra</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Almacen destino <span class="text-danger">*</span></label>
                            <select id="almacenId" class="form-control">
                                @foreach ($almacenes as $alm)
                                    <option value="{{ $alm->alm_id }}" {{ $loop->first ? 'selected' : '' }}>
                                        {{ $alm->alm_nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Fecha <span class="text-danger">*</span></label>
                            <input type="date" id="fecha" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>Proveedor</label>
                            <select id="proveedorId" class="form-control select2-proveedor" style="width:100%">
                                <option value="">Buscar proveedor...</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Nro Comprobante (opcional)</label>
                            <input type="text" id="nroComprobante" class="form-control" placeholder="Ej: F001-12345">
                        </div>
                    </div>
                </div>
                <div class="row" id="rowProveedorManual" style="display:none">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>Nombre del proveedor (manual)</label>
                            <input type="text" id="proveedorManual" class="form-control" placeholder="Escriba el nombre si no aparece en la lista">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group mb-0">
                            <label>Condición de pago</label>
                            <select id="condicion_venta" class="form-control">
                                <option value="CONTADO">Contado</option>
                                <option value="CREDITO">Crédito</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4 credito-compra-campo" style="display:none">
                        <div class="form-group mb-0">
                            <label>Días de crédito</label>
                            <input type="number" id="dias_credito" class="form-control" min="0" max="365" value="30">
                        </div>
                    </div>
                    <div class="col-md-4 credito-compra-campo" style="display:none">
                        <div class="form-group mb-0">
                            <label>Fecha de vencimiento</label>
                            <input type="date" id="fecha_vencimiento" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TABLA DE ITEMS --}}
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-boxes"></i> Productos agregados</h3>
                <div class="card-tools">
                    <span class="badge badge-info mr-2" id="contadorItems" style="display:none">0 items</span>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm table-hover mb-0" id="tablaItems">
                    <thead class="bg-light">
                        <tr>
                            <th style="width:35%">Producto</th>
                            <th style="width:15%">Unidad</th>
                            <th style="width:12%">Cantidad</th>
                            <th style="width:15%">P. Unit. (inc IGV)</th>
                            <th style="width:15%">Total</th>
                            <th style="width:8%"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr id="rowEmpty">
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="fas fa-search fa-2x d-block mb-2"></i>
                                Busque productos en el panel <strong>derecho</strong> y haga clic sobre ellos para agregarlos
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-light">
                        <tr class="font-weight-bold" style="font-size:1.1em">
                            <td colspan="4" class="text-right">TOTAL:</td>
                            <td id="totalCompra" class="text-success">S/ 0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button id="btnGuardar" class="btn btn-success btn-lg flex-fill" disabled>
                <i class="fas fa-save"></i> GUARDAR COMPRA
            </button>
        </div>
    </div>

    {{-- COLUMNA DERECHA: Buscador --}}
    <div class="col-md-4">
        <div class="card card-outline card-info sticky-top" style="top:10px">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-search"></i> Buscar productos</h3>
            </div>
            <div class="card-body">
                <div class="input-group mb-3">
                    <input type="text" id="buscarProducto" class="form-control form-control-lg" placeholder="Nombre o codigo del producto..." autofocus>
                    <div class="input-group-append">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                    </div>
                </div>
                <small class="text-muted">Mostrando stock en el almacen seleccionado</small>
                <div id="resultadosBusqueda" class="mt-2" style="max-height:500px;overflow-y:auto">
                    <p class="text-muted text-center mt-4">Escriba al menos 2 caracteres para buscar...</p>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
var items = [];
var contador = 0;
var igvRate = {{ $igvVal ?? 0.18 }};
var productosCache = {};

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
    }).on('change', function() {
        $('#rowProveedorManual').toggle(!$(this).val());
    });

    var searchTimeout;
    $('#buscarProducto').on('input', function() {
        clearTimeout(searchTimeout);
        var q = $(this).val().trim();
        if (q.length < 2) {
            $('#resultadosBusqueda').html('<p class="text-muted text-center mt-4">Escriba al menos 2 caracteres para buscar...</p>');
            return;
        }
        searchTimeout = setTimeout(function() { buscarProductos(q); }, 300);
    });

    $('#btnGuardar').click(function() { guardarCompra(); });

    $('#condicion_venta').on('change', actualizarCreditoCompra);
    $('#dias_credito').on('input change', actualizarCreditoCompra);
    $('#fecha').on('change', actualizarCreditoCompra);
    actualizarCreditoCompra();

    $(document).on('click', '.producto-item', function() {
        var prodId = parseInt($(this).data('id'));
        var p = productosCache[prodId];
        if (p) agregarProducto(p);
    });

    $(document).on('change', '.itemUnidad', function() {
        var idx = $(this).data('idx');
        var opt = $(this).find(':selected');
        $('#tablaItems').find('.itemPrecio[data-idx="'+idx+'"]').val(parseFloat(opt.data('costo') || 0).toFixed(2));
        actualizarFila(idx);
    });

    $(document).on('input', '.itemCant, .itemPrecio', function() {
        actualizarFila($(this).data('idx'));
    });

    $(document).on('click', '.btnEliminar', function() {
        var idx = $(this).data('idx');
        $('#itemRow'+idx).remove();
        items = items.filter(function(_, i) { return (i+1) != idx; });
        actualizarTotales();
    });
});

function buscarProductos(q) {
    productosCache = {};
    $.get('{{ route("admin.compras.buscar-productos") }}', { q: q, alm_id: $('#almacenId').val() })
        .done(function(data) {
            if (!data || data.length === 0) {
                $('#resultadosBusqueda').html('<p class="text-muted text-center mt-4">Sin resultados para "'+q+'"</p>');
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
                var costoMostrar = p.unidades && p.unidades.length > 0 ? parseFloat(p.unidades[0].costo || 0).toFixed(2) : '0.00';
                html += '<div class="border rounded p-2 mb-1 producto-item" style="cursor:pointer" data-id="'+p.prod_id+'">'+
                    stockBadge+
                    '<strong>'+p.nombre+'</strong><br>'+
                    '<small class="text-muted">Cod: '+(p.codigo || '-')+' | Costo: S/'+costoMostrar+'</small>'+
                    '</div>';
            });
            $('#resultadosBusqueda').html(html);
        })
        .fail(function() {
            $('#resultadosBusqueda').html('<p class="text-danger text-center mt-4">Error al buscar productos</p>');
        });
}

function agregarProducto(p) {
    if (!p.unidades || p.unidades.length === 0) { toastr.error('Producto sin unidades configuradas'); return; }
    contador++;
    var idx = contador;
    var unid = p.unidades[0];

    items.push({
        producto_id: p.prod_id,
        unidad_id: unid.prod_unidad_id,
        cantidad: 1,
        precio: parseFloat(unid.costo || 0)
    });

    $('#rowEmpty').hide();

    var optsUnidad = '';
    $.each(p.unidades, function(i, u) {
        optsUnidad += '<option value="'+u.prod_unidad_id+'" data-costo="'+(u.costo ||0)+'" data-factor="'+(u.factor||1)+'">'+u.nombre+'</option>';
    });

    var row = '<tr id="itemRow'+idx+'">'+
        '<td>'+p.nombre+'<input type="hidden" class="itemProdId" value="'+p.prod_id+'"></td>'+
        '<td><select class="form-control form-control-sm itemUnidad" data-idx="'+idx+'">'+optsUnidad+'</select></td>'+
        '<td><input type="number" class="form-control form-control-sm itemCant" data-idx="'+idx+'" value="1" min="0.001" step="any"></td>'+
        '<td><input type="number" class="form-control form-control-sm itemPrecio" data-idx="'+idx+'" value="'+parseFloat(unid.costo || 0).toFixed(2)+'" step="0.01"></td>'+
        '<td class="itemTotal" data-idx="'+idx+'">S/ '+parseFloat(unid.costo || 0).toFixed(2)+'</td>'+
        '<td><button class="btn btn-xs btn-outline-danger btnEliminar" data-idx="'+idx+'"><i class="fas fa-trash"></i></button></td>'+
        '</tr>';
    $('#tablaItems tbody').append(row);
    actualizarTotales();
    toastr.success(p.nombre + ' agregado');
}

function actualizarFila(idx) {
    var cant = parseFloat($('#tablaItems').find('.itemCant[data-idx="'+idx+'"]').val()) || 0;
    var precio = parseFloat($('#tablaItems').find('.itemPrecio[data-idx="'+idx+'"]').val()) || 0;
    var total = cant * precio;
    $('#tablaItems').find('.itemTotal[data-idx="'+idx+'"]').text('S/ '+total.toFixed(2));

    var i = idx - 1;
    if (i >= 0 && items[i]) {
        items[i].cantidad = cant;
        items[i].precio = precio;
        items[i].unidad_id = parseInt($('#tablaItems').find('.itemUnidad[data-idx="'+idx+'"]').val());
    }
    actualizarTotales();
}

function actualizarTotales() {
    var total = 0;
    $.each(items, function(_, it) { total += (it.cantidad || 0) * (it.precio || 0); });
    $('#totalCompra').text('S/ '+total.toFixed(2));
    $('#contadorItems').text(items.length + ' items').toggle(items.length > 0);
    $('#btnGuardar').prop('disabled', items.length === 0);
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

function guardarCompra() {
    if (items.length === 0) { Swal.fire('Error', 'Agregue al menos un producto', 'error'); return; }

    var data = {
        _token: '{{ csrf_token() }}',
        alm_id: $('#almacenId').val(),
        proveedor_id: $('#proveedorId').val(),
        proveedor_nombre: $('#proveedorManual').val(),
        nro_comprobante: $('#nroComprobante').val(),
        fecha: $('#fecha').val(),
        condicion_venta: $('#condicion_venta').val(),
        dias_credito: $('#dias_credito').val(),
        fecha_vencimiento: $('#fecha_vencimiento').val(),
        items: items
    };

    Swal.fire({ title: 'Guardando compra...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });

    $.post('{{ route("admin.compras.store") }}', data)
        .done(function(res) {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'Compra registrada', text: 'Guia: ' + res.nro_guia })
                    .then(function() { window.location = '{{ route("admin.compras.index") }}'; });
            } else {
                Swal.fire('Error', res.message || 'Error desconocido', 'error');
            }
        })
        .fail(function(err) {
            var msg = err.responseJSON ? err.responseJSON.message : 'Error al guardar la compra';
            Swal.fire('Error', msg, 'error');
        });
}
</script>
@stop
