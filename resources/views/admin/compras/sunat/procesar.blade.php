@extends('adminlte::page')
@section('title', 'Procesar comprobante SUNAT')
@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)

@section('content_header')
    <div class="d-flex justify-content-between">
        <h1>Procesar Comprobante <span id="nroFacturaHeader">—</span></h1>
        <div>
            <a href="{{ route('admin.compras.sunat.importar') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
@stop

@section('content')
@php
    $idfact = request('idfact');
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="card" id="cardFactura">
            <div class="card-header">
                <div class="row w-100 align-items-center">
                    <div class="col-md-4">
                        <strong>Proveedor:</strong> <span id="provNombre">—</span><br>
                        <strong>RUC:</strong> <span id="provRuc">—</span>
                    </div>
                    <div class="col-md-3">
                        <strong>Comprobante:</strong> <span id="facNro">—</span><br>
                        <strong>Fecha:</strong> <span id="facFecha">—</span>
                    </div>
                    <div class="col-md-3">
                        <strong>Total SUNAT:</strong> <span id="facTot" style="cursor:pointer" title="Click para editar">—</span><br>
                        <strong>Total tabla:</strong> <span id="tabTot" class="text-bold">—</span>
                        <span id="diffTot" class="text-danger" style="display:none"></span>
                    </div>
                    <div class="col-md-2">
                        <select id="almDestino" class="form-control form-control-sm">
                            <option value="">— Almacen —</option>
                            @foreach (auth()->user()->almacenes()->where('alm_estado', 1)->get() as $alm)
                                <option value="{{ $alm->alm_id }}">{{ $alm->alm_nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <span id="vinculadosBadge" class="badge badge-success">—</span>
                    <span id="pendientesBadge" class="badge badge-warning ml-1" style="display:none">—</span>
                    <div class="btn-group float-right">
                        <button id="btnPromediar" class="btn btn-sm btn-outline-info" disabled title="Promediar costos de items seleccionados">
                            <i class="fas fa-balance-scale"></i> Promediar
                        </button>
                        <button id="btnEliminarItem" class="btn btn-sm btn-outline-danger" disabled title="Eliminar items seleccionados">
                            <i class="fas fa-trash"></i> Eliminar sel.
                        </button>
                        <button id="btnEliminarTodos" class="btn btn-sm btn-outline-dark" title="Eliminar todos los items y re-descargar">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                        <button id="btnRegenerarCodigos" class="btn btn-sm btn-outline-secondary" title="Regenerar codigos de producto">
                            <i class="fas fa-sync-alt"></i> Codigos
                        </button>
                        <button id="btnBonificacionProd" class="btn btn-sm btn-outline-warning" disabled title="Bonificacion por producto: item bonus descuenta a seleccionados">
                            <i class="fas fa-gift"></i> Bonus
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-toggle="collapse" data-target="#panelAvanzado">
                            <i class="fas fa-wrench"></i> Ajustes
                        </button>
                    </div>
                </div>

                <div class="collapse mb-3" id="panelAvanzado">
                    <div class="card card-body bg-light">
                        <div class="row">
                            <div class="col-md-4">
                                <label>Flete/Adicional (monto a distribuir)</label>
                                <input type="number" id="inpFlete" class="form-control form-control-sm" value="0" step="0.01">
                            </div>
                            <div class="col-md-4">
                                <label>Bonificacion (% descuento)</label>
                                <input type="number" id="inpBonificacion" class="form-control form-control-sm" value="0" step="0.01" min="0" max="100">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button id="btnAplicarAjustes" class="btn btn-sm btn-primary btn-block">Aplicar Ajustes</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="tablaDetalle" class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th style="width:20px"><input type="checkbox" id="checkTodosDetalle"></th>
                                <th style="width:20px">B</th>
                                <th>Cod. Proveedor</th>
                                <th>Descripcion</th>
                                <th>Cant</th>
                                <th>P. Unit.</th>
                                <th>Total</th>
                                <th>Vinculacion</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <button id="btnCrearGuia" class="btn btn-success btn-lg btn-block" disabled>
                    <i class="fas fa-check"></i> CREAR GUIA DE INGRESO
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal buscar producto --}}
<div class="modal fade" id="modalBuscarProducto" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar producto en el sistema</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="text" id="inputBuscarProd" class="form-control mb-2" placeholder="Nombre o codigo del producto...">
                <div id="resultadosModal" style="max-height:350px;overflow-y:auto"></div>
            </div>
        </div>
    </div>
</div>
@stop

@include('admin.almacen.productos.product-form-modal')

@section('js')
<script src="{{ asset('js/components/product-form-modal.js') }}"></script>
<script>
var idfact = '{{ $idfact }}';
var empresaIdUrl = '{{ request('empresa_id', '') }}';
var factura = null;
var detallesData = [];
var codProdBuscando = null;

$(document).ready(function() {
    cargarDetalle();

    // Inicializar modal de creacion de producto
    new ProductFormModal({
        categorias: @json($categorias),
        medidas: @json($medidas),
        saveUrl: "{{ route('productos.store') }}"
    });

    $('#btnCrearGuia').click(function() { crearGuia(); });

    $('#almDestino').change(function() { verificarBotonCrear(); });

    $('#btnAplicarAjustes').click(function() { aplicarAjustes(); });

    $('#checkTodosDetalle').change(function() {
        $('.checkDetalle').prop('checked', $(this).prop('checked'));
        actualizarBotonesAccion();
    });

    $(document).on('change', '.checkDetalle', function() { actualizarBotonesAccion(); });

    $('#btnPromediar').click(function() { promediarSeleccionados(); });
    $('#btnEliminarItem').click(function() { eliminarSeleccionados(); });
    $('#btnEliminarTodos').click(function() { eliminarTodosItems(); });
    $('#btnRegenerarCodigos').click(function() { regenerarCodigos(); });
    $('#btnBonificacionProd').click(function() { aplicarBonificacionProducto(); });

    $(document).on('click', '#facTot', function() {
        var actual = parseFloat((factura && factura.total) || 0);
        Swal.fire({
            title: 'Editar total SUNAT',
            input: 'number', inputValue: actual, inputAttributes: { step: '0.01', min: '0.01' },
            showCancelButton: true, confirmButtonText: 'Actualizar'
        }).then(function(result) {
            if (!result.isConfirmed || !result.value) return;
            $.post('{{ route("admin.compras.sunat.cambiar-monto") }}', {
                _token: '{{ csrf_token() }}', idfact: idfact, total: result.value
            }).done(function() {
                cargarDetalle();
            }).fail(function(err) {
                var msg = err.responseJSON ? err.responseJSON.message : 'Error';
                Swal.fire('Error', msg, 'error');
            });
        });
    });

    $(document).on('change', '.checkBonus', function() {
        actualizarBotonesAccion();
    });

    $('#inputBuscarProd').on('keyup', function() {
        var q = $(this).val();
        if (q.length < 2) { $('#resultadosModal').empty(); return; }
        $.get('{{ route("admin.compras.buscar-productos") }}', { q: q, alm_id: $('#almDestino').val() || 0 })
            .done(function(data) {
                var html = '';
                $.each(data, function(i, p) {
                    var unids = (p.unidades || []).map(function(u) {
                        return '<option value="'+u.prod_unidad_id+'" data-factor="1">'+u.nombre+'</option>';
                    }).join('');
                    html += '<div class="border rounded p-2 mb-1 buscar-item" style="cursor:pointer" '+
                        'data-prod-id="'+p.prod_id+'" data-nombre="'+p.nombre+'">'+
                        '<strong>'+p.nombre+'</strong> '+
                        '<select class="form-control form-control-sm d-inline-block float-right modal-unidad" style="width:120px" onclick="event.stopPropagation()">'+unids+'</select>'+
                        '</div>';
                });
                $('#resultadosModal').html(html || '<p class="text-muted">Sin coincidencias</p>');
            });
    });

    $(document).on('click', '.buscar-item', function() {
        var prodId = $(this).data('prod-id');
        var $sel = $(this).find('.modal-unidad');
        var unidId = $sel.val();
        var factor = $sel.find(':selected').data('factor') || 1;
        vincularProducto(codProdBuscando, prodId, unidId, factor);
        $('#modalBuscarProducto').modal('hide');
    });

    $(document).on('click', '.btn-vincular-manual', function() {
        codProdBuscando = $(this).data('cod');
        $('#modalBuscarProducto').modal('show');
        $('#inputBuscarProd').val('').trigger('keyup');
    });

    $(document).on('click', '.btn-crear-producto', function() {
        var nombre = $(this).data('nombre');
        $('#modal_descripcion').val(nombre);
        $('#modal_prod_id').val('');
        $('#modal-form-title').text('Nuevo Producto');
        $('#modal-product-form')[0].reset();
        $('#modal_descripcion').val(nombre);
        $('#modal_estado').val(1);
        $('#productFormModal').modal('show');
    });

    // Recargar detalle cuando se cree un producto (para que aparezca en busquedas)
    $(document).on('productCreated.productFormModal', function() {
        cargarDetalle();
    });

    $(document).on('click', '.btn-cambiar-vinc', function() {
        var cod = $(this).data('cod');
        var prodId = $(this).data('prodid');
        var $sel = $('.vinc-unidad[data-cod="'+cod+'"]');
        var unidId = $sel.val();
        var factor = parseFloat($sel.find(':selected').data('factor')) || 1;
        var detId = $sel.closest('tr').find('.checkDetalle').data('id');

        Swal.fire({ title: 'Actualizando unidad...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
        $.post('{{ route("admin.compras.sunat.actualizar-unidad") }}', {
            _token: '{{ csrf_token() }}',
            idfact: idfact,
            id: detId,
            prod_unidad_id: unidId,
            factor_conversion: factor
        }).done(function() {
            Swal.fire({ icon: 'success', title: 'Unidad actualizada', timer: 1500, showConfirmButton: false })
                .then(function() { cargarDetalle(); });
        }).fail(function(err) {
            var msg = err.responseJSON ? err.responseJSON.message : 'Error';
            Swal.fire('Error', msg, 'error');
        });
    });

    $(document).on('click', '.btn-aceptar-sug', function() {
        var cod = $(this).data('cod');
        var prodId = $(this).data('prodid');
        var $sel = $('.sugg-unidad[data-cod="'+cod+'"]');
        var unidId = $sel.val();
        var factor = $sel.find(':selected').data('factor') || 1;
        vincularProducto(cod, prodId, unidId, factor);
    });
});

function cargarDetalle() {
    if (!idfact) { Swal.fire('Error', 'No se especifico comprobante', 'error'); return; }

    Swal.fire({ title: 'Cargando detalle...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });

    $.post('{{ url("admin/compras-insumos/sunat/detalle") }}/' + idfact, {
        _token: '{{ csrf_token() }}',
        ruc: '',
        nro: '-',
        cod: '',
        empresa_id: empresaIdUrl || ''
    }).done(function(res) {
        Swal.close();
        if (!res.success) { Swal.fire('Error', res.message, 'error'); return; }
        factura = res.factura;
        detallesData = res.detalles;

        $('#provNombre').text(factura.desRazonSocialEmis || '');
        $('#provRuc').text(factura.ruc || '');
        $('#facNro').text(factura.nro_factura || '');
        $('#facFecha').text(factura.fecha || '');
        $('#facTot').text('S/ ' + parseFloat(factura.total || 0).toFixed(2));
        $('#nroFacturaHeader').text(factura.nro_factura || '');

        renderDetalle();
        verificarBotonCrear();
    }).fail(function(err) {
        Swal.fire('Error', 'No se pudo cargar el detalle', 'error');
    });
}

function renderDetalle() {
    var html = '';
    var vinculados = 0;
    var pendientes = 0;
    var tableTotal = 0;

    $.each(detallesData, function(i, d) {
        var vinculado = d.prod_id ? true : false;
        if (vinculado) vinculados++; else pendientes++;

        var totalSist = parseFloat(d.total_sist || 0);
        tableTotal += totalSist;

        var vincHtml = '';
        if (vinculado) {
            var unidsVinculado = '';
            if (d.producto && d.producto.unidades) {
                unidsVinculado = d.producto.unidades.map(function(u) {
                    var sel = u.prod_unidad_id == d.prod_unidad_id ? 'selected' : '';
                    return '<option value="'+u.prod_unidad_id+'" data-factor="'+(u.factor_conversion||1)+'" '+sel+'>'+u.medida.medida_nombre+' ('+(u.factor_conversion||1)+'x)</option>';
                }).join('');
            }
            vincHtml = '<span class="badge badge-success"><i class="fas fa-check"></i> '+(d.producto ? d.producto.prod_nombre : 'Vinculado')+'</span>'+
                (unidsVinculado ? ' <select class="form-control form-control-sm d-inline-block vinc-unidad" style="width:100px" data-cod="'+d.cod_prod+'" data-prodid="'+d.prod_id+'">'+unidsVinculado+'</select>'+
                ' <button class="btn btn-xs btn-outline-primary btn-cambiar-vinc" data-cod="'+d.cod_prod+'" data-prodid="'+d.prod_id+'">Cambiar</button>' : '');
        } else if (d.sugerencia && d.porcentaje >= 60) {
            var opts = (d.sugerencia.unidades || []).map(function(u) {
                return '<option value="'+u.prod_unidad_id+'" data-factor="1">'+u.nombre+'</option>';
            }).join('');
            vincHtml = '<span class="badge badge-warning">Sugerencia: '+d.sugerencia.nombre+' ('+d.porcentaje+'%)</span> '+
                '<select class="form-control form-control-sm d-inline-block sugg-unidad" style="width:auto" data-cod="'+d.cod_prod+'" data-prodid="'+d.sugerencia.prod_id+'">'+opts+'</select> '+
                '<button class="btn btn-xs btn-success btn-aceptar-sug" data-cod="'+d.cod_prod+'" data-prodid="'+d.sugerencia.prod_id+'">Vincular</button> '+
                '<button class="btn btn-xs btn-secondary btn-vincular-manual" data-cod="'+d.cod_prod+'">Buscar otro</button>';
        } else {
            vincHtml = '<button class="btn btn-xs btn-danger btn-vincular-manual" data-cod="'+d.cod_prod+'"><i class="fas fa-link"></i> Vincular producto</button>'+
                ' <button class="btn btn-xs btn-outline-success btn-crear-producto" data-nombre="'+d.des_prod.replace(/"/g, '&quot;')+'"><i class="fas fa-plus"></i> Crear</button>';
        }

        html += '<tr>'+
            '<td><input type="checkbox" class="checkDetalle" data-id="'+d.id+'"></td>'+
            '<td><input type="checkbox" class="checkBonus" data-id="'+d.id+'"></td>'+
            '<td>'+d.cod_prod+'</td>'+
            '<td>'+d.des_prod+'</td>'+
            '<td class="text-right">'+
                (vinculado ? parseFloat(d.cantidad || d.cantidad_ini || 0).toFixed(2) : parseFloat(d.cantidad_ini || 0).toFixed(2))+
                ' <small class="text-muted">'+(d.tipo_unidad_proveedor || '')+'</small>'+
            '</td>'+
            '<td class="text-right">S/ '+parseFloat(vinculado ? (d.precio || 0) : (d.total_sist / (d.cantidad_ini || 1)) || 0).toFixed(2)+'</td>'+
            '<td class="text-right">S/ '+totalSist.toFixed(2)+'</td>'+
            '<td>'+vincHtml+'</td>'+
            '</tr>';
    });

    $('#tablaDetalle tbody').html(html);
    $('#vinculadosBadge').text('Vinculados: '+vinculados+'/'+detallesData.length);
    $('#pendientesBadge').text('Pendientes: '+pendientes).toggle(pendientes > 0);

    $('#tabTot').text('S/ ' + tableTotal.toFixed(2));
    var facTot = parseFloat(factura.total || 0);
    if (Math.abs(facTot - tableTotal) > 0.5) {
        $('#diffTot').text('(Diferencia: S/ '+(facTot - tableTotal).toFixed(2)+')').show();
    } else {
        $('#diffTot').hide();
    }
}

function vincularProducto(codProd, prodId, prodUnidadId, factor) {
    $.post('{{ route("admin.compras.sunat.vincular") }}', {
        _token: '{{ csrf_token() }}',
        idfact: idfact,
        cod_prod: codProd,
        prod_id: prodId,
        prod_unidad_id: prodUnidadId,
        factor: factor
    }).done(function(res) {
        if (res.success) {
            toastr.success('Producto vinculado');
            cargarDetalle();
        } else {
            toastr.error(res.message);
        }
    }).fail(function(err) {
        toastr.error('Error al vincular');
    });
}

function verificarBotonCrear() {
    var todosVinculados = detallesData.length > 0 && detallesData.every(function(d) { return d.prod_id; });
    var almSel = $('#almDestino').val();
    $('#btnCrearGuia').prop('disabled', !(todosVinculados && almSel));
}

function crearGuia() {
    Swal.fire({
        title: 'Crear guia de ingreso?',
        text: 'Se generara la guia y se actualizara el stock en el almacen seleccionado.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Si, crear',
        cancelButtonText: 'Cancelar'
    }).then(function(result) {
        if (!result.isConfirmed) return;

        Swal.fire({ title: 'Creando guia...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });

        $.post('{{ route("admin.compras.sunat.crear-guia") }}', {
            _token: '{{ csrf_token() }}',
            idfact: idfact,
            alm_id: $('#almDestino').val()
        }).done(function(res) {
            Swal.fire({ icon: 'success', title: res.message, text: 'Guia: ' + res.nro_guia })
                .then(function() { window.location = '{{ route("admin.compras.index") }}'; });
        }).fail(function(err) {
            var msg = err.responseJSON ? err.responseJSON.message : 'Error';
            Swal.fire('Error', msg, 'error');
        });
    });
}
function aplicarAjustes() {
    var flete = parseFloat($('#inpFlete').val()) || 0;
    var bonif = parseFloat($('#inpBonificacion').val()) || 0;
    if (flete === 0 && bonif === 0) return;

    Swal.fire({ title: 'Aplicando ajustes...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });

    var p1 = flete > 0
        ? $.post('{{ route("admin.compras.sunat.adicionales") }}', {
            _token: '{{ csrf_token() }}', idfact: idfact, adicional: flete
        })
        : { done: function(cb) { cb({}); }, fail: function() {} };

    p1.done(function() {
        if (bonif > 0) {
            $.post('{{ route("admin.compras.sunat.bonificacion") }}', {
                _token: '{{ csrf_token() }}', idfact: idfact, porcentaje: bonif
            }).done(function() {
                Swal.close();
                $('#inpFlete').val(0);
                $('#inpBonificacion').val(0);
                cargarDetalle();
            }).fail(function(err) {
                Swal.fire('Error', 'Fallo al aplicar bonificacion', 'error');
            });
        } else {
            Swal.close();
            $('#inpFlete').val(0);
            cargarDetalle();
        }
    }).fail(function(err) {
        Swal.fire('Error', 'Fallo al aplicar flete', 'error');
    });
}

function actualizarBotonesAccion() {
    var sel = $('.checkDetalle:checked').length;
    var bonus = $('.checkBonus:checked').length;
    $('#btnPromediar').prop('disabled', sel < 2);
    $('#btnEliminarItem').prop('disabled', sel < 1);
    $('#btnBonificacionProd').prop('disabled', sel < 1 || bonus !== 1);
}

function promediarSeleccionados() {
    var ids = $('.checkDetalle:checked').map(function() { return parseInt($(this).data('id')); }).get();
    if (ids.length < 2) { toastr.warning('Seleccione al menos 2 items'); return; }

    Swal.fire({ title: 'Promediando...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
    $.post('{{ route("admin.compras.sunat.promediar-costos") }}', {
        _token: '{{ csrf_token() }}', idfact: idfact, ids: ids
    }).done(function(res) {
        Swal.fire({ icon: 'success', title: 'Costos promediados', text: 'Nuevo precio: S/ '+res.precio_promedio })
            .then(function() { cargarDetalle(); });
    }).fail(function(err) {
        var msg = err.responseJSON ? err.responseJSON.message : 'Error';
        Swal.fire('Error', msg, 'error');
    });
}

function eliminarSeleccionados() {
    var ids = $('.checkDetalle:checked').map(function() { return parseInt($(this).data('id')); }).get();
    if (ids.length < 1) return;

    Swal.fire({
        title: 'Eliminar '+ids.length+' item(s)?',
        icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Si, eliminar'
    }).then(function(result) {
        if (!result.isConfirmed) return;
        Swal.fire({ title: 'Eliminando...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
        var done = 0;
        ids.forEach(function(detId) {
            $.post('{{ route("admin.compras.sunat.eliminar-item") }}', {
                _token: '{{ csrf_token() }}', idfact: idfact, id: detId
            }).always(function() { done++; if (done >= ids.length) { cargarDetalle(); Swal.close(); } });
        });
    });
}

function eliminarTodosItems() {
    Swal.fire({
        title: 'Eliminar TODOS los items?',
        text: 'Se perdera el detalle y podra volver a descargarlo desde SUNAT.',
        icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Si, eliminar todo'
    }).then(function(result) {
        if (!result.isConfirmed) return;
        Swal.fire({ title: 'Eliminando...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
        $.post('{{ route("admin.compras.sunat.eliminar-items") }}', {
            _token: '{{ csrf_token() }}', idfact: idfact
        }).done(function(res) {
            Swal.fire({ icon: 'success', title: res.message })
                .then(function() { window.location = '{{ route("admin.compras.sunat.importar") }}'; });
        }).fail(function(err) {
            var msg = err.responseJSON ? err.responseJSON.message : 'Error';
            Swal.fire('Error', msg, 'error');
        });
    });
}

function regenerarCodigos() {
    Swal.fire({
        title: 'Regenerar codigos?',
        text: 'Se generaran nuevos codigos MD5 para todos los items.',
        icon: 'question', showCancelButton: true, confirmButtonText: 'Si, regenerar'
    }).then(function(result) {
        if (!result.isConfirmed) return;
        Swal.fire({ title: 'Regenerando...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
        $.post('{{ route("admin.compras.sunat.regenerar-codigos") }}', {
            _token: '{{ csrf_token() }}', idfact: idfact
        }).done(function(res) {
            Swal.fire({ icon: 'success', title: res.total+' codigos regenerados' })
                .then(function() { cargarDetalle(); });
        }).fail(function(err) {
            var msg = err.responseJSON ? err.responseJSON.message : 'Error';
            Swal.fire('Error', msg, 'error');
        });
    });
}

function aplicarBonificacionProducto() {
    var selIds = $('.checkDetalle:checked').map(function() { return parseInt($(this).data('id')); }).get();
    var bonusId = parseInt($('.checkBonus:checked').data('id'));

    if (selIds.length < 1 || !bonusId) { toastr.warning('Seleccione items a descontar (col A) + 1 item bonus (col B)'); return; }

    // El item bonus debe estar vinculado para obtener su costo
    var itemBonus = detallesData.find(function(d) { return d.id == bonusId; });
    if (!itemBonus || !itemBonus.prod_unidad_id) { toastr.error('El item bonus debe estar vinculado a un producto'); return; }

    Swal.fire({
        title: 'Aplicar bonificacion?',
        text: 'El valor del item bonus ('+itemBonus.des_prod+') se descontara proporcionalmente de los '+selIds.length+' items seleccionados.',
        icon: 'question', showCancelButton: true, confirmButtonText: 'Aplicar'
    }).then(function(result) {
        if (!result.isConfirmed) return;
        Swal.fire({ title: 'Aplicando...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
        $.post('{{ route("admin.compras.sunat.bonificacion-producto") }}', {
            _token: '{{ csrf_token() }}',
            idfact: idfact,
            ids: selIds,
            id_bonus: bonusId,
            unidad_id: itemBonus.prod_unidad_id
        }).done(function() {
            Swal.fire({ icon: 'success', title: 'Bonificacion aplicada', timer: 1500, showConfirmButton: false })
                .then(function() { cargarDetalle(); });
        }).fail(function(err) {
            var msg = err.responseJSON ? err.responseJSON.message : 'Error';
            Swal.fire('Error', msg, 'error');
        });
    });
}

</script>
@stop
