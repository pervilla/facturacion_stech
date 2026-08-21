@extends('adminlte::page')
@section('title', 'Nuevo Traslado')
@section('plugins.Select2', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)

@section('content_header')
    <div class="d-flex justify-content-between">
        <h1>Nuevo Traslado entre Almacenes</h1>
        <a href="{{ route('admin.compras.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
@stop

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Datos del traslado</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <label>Almacen Origen <span class="text-danger">*</span></label>
                        <select id="almacenOrigen" class="form-control">
                            <option value="">— Seleccionar —</option>
                            @foreach ($almacenes as $alm)
                                <option value="{{ $alm->alm_id }}" data-empresa="{{ $alm->empresa_id }}">
                                    {{ $alm->alm_nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Almacen Destino <span class="text-danger">*</span></label>
                        <select id="almacenDestino" class="form-control">
                            <option value="">— Seleccionar —</option>
                            @foreach ($almacenes as $alm)
                                <option value="{{ $alm->alm_id }}" data-empresa="{{ $alm->empresa_id }}">
                                    {{ $alm->alm_nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Fecha</label>
                        <input type="date" id="fechaTraslado" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-2">
                        <label>&nbsp;</label>
                        <button class="btn btn-info btn-block" id="btnCargarProductos">
                            <i class="fas fa-search"></i> Ver productos
                        </button>
                    </div>
                </div>
                <div class="row mt-1">
                    <div class="col-md-12">
                        <small id="alertaInterEmpresa" class="text-danger font-weight-bold" style="display:none">
                            <i class="fas fa-exclamation-triangle"></i> Traslado entre empresas distintas — se requeriran documentos tributarios
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-7">
        <div class="card" id="cardProductos" style="display:none">
            <div class="card-header">
                <h3 class="card-title">
                    Productos a trasladar 
                    <small class="text-muted">(stock en <span id="lblOrigen">Origen</span>)</small>
                </h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm" id="tablaTraslado">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Stock Origen</th>
                            <th>Unidad</th>
                            <th>Cantidad</th>
                            <th>Costo</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="card-footer">
                <button id="btnEjecutar" class="btn btn-lg btn-warning btn-block" disabled>
                    <i class="fas fa-truck"></i> EJECUTAR TRASLADO
                </button>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card" id="cardBusqueda" style="display:none">
            <div class="card-header">
                <h3 class="card-title">Buscar productos</h3>
            </div>
            <div class="card-body">
                <input type="text" id="buscarProdTraslado" class="form-control" placeholder="Buscar por nombre...">
                <div id="resBusquedaTraslado" class="mt-2" style="max-height:400px;overflow-y:auto"></div>
            </div>
        </div>

        <div class="card" id="cardDocs" style="display:none">
            <div class="card-header bg-warning">
                <h3 class="card-title">Documentos tributarios pendientes</h3>
            </div>
            <div class="card-body">
                <p>El traslado se ejecuto correctamente. Como es entre empresas distintas, puede generar:</p>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="chkGuia" checked>
                    <label class="form-check-label">Guia de Remision SUNAT (T001)</label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="chkFactura" checked>
                    <label class="form-check-label">Factura inter-empresa (F001, valorizada a costo)</label>
                </div>
                <button id="btnGenerarDocs" class="btn btn-success btn-block">
                    <i class="fas fa-file-invoice"></i> GENERAR DOCUMENTOS
                </button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
var itemsTraslado = [];
var contador = 0;
var trasladoId = null;

$(document).ready(function() {
    $('#almacenOrigen, #almacenDestino').change(function() {
        var oriEmp = $('#almacenOrigen option:selected').data('empresa');
        var desEmp = $('#almacenDestino option:selected').data('empresa');
        if (oriEmp && desEmp && oriEmp != desEmp) {
            $('#alertaInterEmpresa').show();
        } else {
            $('#alertaInterEmpresa').hide();
        }

        var ori = $('#almacenOrigen').val();
        var des = $('#almacenDestino').val();
        if (ori && des && ori === des) {
            toastr.warning('Origen y destino no pueden ser el mismo almacen');
            $('#almacenDestino').val('');
        }
    });

    $('#btnCargarProductos').click(function() {
        var origenId = $('#almacenOrigen').val();
        if (!origenId) { toastr.warning('Seleccione almacen origen'); return; }
        cargarProductos(origenId);
    });

    $('#buscarProdTraslado').on('keyup', function() {
        var q = $(this).val();
        var origenId = $('#almacenOrigen').val();
        if (q.length < 2) { $('#resBusquedaTraslado').empty(); return; }
        $.get('{{ route("admin.compras.buscar-productos") }}', { q: q, alm_id: origenId })
            .done(function(data) {
                var html = data.map(function(p) {
                    return '<div class="border rounded p-2 mb-1 producto-traslado" style="cursor:pointer" '+
                        'data-id="'+p.prod_id+'" data-nombre="'+p.nombre+'" data-stock="'+p.stock+'" data-unidades=\''+JSON.stringify(p.unidades)+'\'>'+
                        '<strong>'+p.nombre+'</strong> <small class="text-muted">Stock: '+parseFloat(p.stock).toFixed(2)+'</small></div>';
                }).join('');
                $('#resBusquedaTraslado').html(html || '<p class="text-muted">Sin resultados</p>');
            });
    });

    $(document).on('click', '.producto-traslado', function() {
        agregarProductoTraslado(
            $(this).data('id'), $(this).data('nombre'), $(this).data('stock'), $(this).data('unidades')
        );
        $('#buscarProdTraslado').val('').trigger('keyup');
    });

    $(document).on('input', '.trasCant', function() {
        var idx = $(this).data('idx');
        var i = idx - 1;
        if (itemsTraslado[i]) itemsTraslado[i].cantidad = parseFloat($(this).val()) || 0;
    });

    $(document).on('change', '.trasUnidad', function() {
        var idx = $(this).data('idx');
        var costo = $(this).find(':selected').data('costo') || 0;
        var i = idx - 1;
        if (itemsTraslado[i]) {
            itemsTraslado[i].unidad_id = parseInt($(this).val());
            itemsTraslado[i].costo = costo;
        }
    });

    $(document).on('click', '.trasEliminar', function() {
        var idx = $(this).data('idx');
        $('#trasRow'+idx).remove();
        itemsTraslado = itemsTraslado.filter(function(it, i) { return (i+1) != idx; });
        verificarEjecutar();
    });

    $('#btnEjecutar').click(function() { ejecutarTraslado(); });
    $('#btnGenerarDocs').click(function() { generarDocs(); });
});

function cargarProductos(origenId) {
    $('#lblOrigen').text($('#almacenOrigen option:selected').text());
    $('#cardProductos, #cardBusqueda').show();
    $('#cardDocs').hide();
    itemsTraslado = [];
    $('#tablaTraslado tbody').empty();
    verificarEjecutar();
    toastr.info('Busque productos en el panel derecho y haga clic para agregarlos');
}

function agregarProductoTraslado(prodId, nombre, stock, unidades) {
    if (!unidades || unidades.length === 0) { toastr.error('Producto sin unidades'); return; }
    contador++;
    var unid = unidades[0];
    itemsTraslado.push({
        producto_id: prodId,
        unidad_id: unid.prod_unidad_id,
        cantidad: 1,
        costo: parseFloat(unid.costo || 0)
    });

    var optsUnidad = unidades.map(function(u) {
        return '<option value="'+u.prod_unidad_id+'" data-costo="'+u.costo+'">'+u.nombre+'</option>';
    }).join('');

    var row = '<tr id="trasRow'+contador+'">'+
        '<td>'+nombre+'</td>'+
        '<td class="text-right">'+parseFloat(stock).toFixed(2)+'</td>'+
        '<td><select class="form-control form-control-sm trasUnidad" data-idx="'+contador+'">'+optsUnidad+'</select></td>'+
        '<td><input type="number" class="form-control form-control-sm trasCant" data-idx="'+contador+'" value="1" min="0.001" step="0.001"></td>'+
        '<td class="text-right">S/ '+parseFloat(unid.costo || 0).toFixed(2)+'</td>'+
        '<td><button class="btn btn-xs btn-danger trasEliminar" data-idx="'+contador+'"><i class="fas fa-trash"></i></button></td>'+
        '</tr>';
    $('#tablaTraslado tbody').append(row);
    verificarEjecutar();
}

function verificarEjecutar() {
    var ori = $('#almacenOrigen').val();
    var des = $('#almacenDestino').val();
    $('#btnEjecutar').prop('disabled', !(ori && des && itemsTraslado.length > 0));
}

function ejecutarTraslado() {
    var $btn = $('#btnEjecutar');
    Swal.fire({
        title: 'Ejecutar traslado?',
        text: 'Se restara stock del origen y se sumara al destino.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Si, ejecutar'
    }).then(function(result) {
        if (!result.isConfirmed) return;

        $btn.prop('disabled', true);
        Swal.fire({ title: 'Ejecutando...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });

        $.post('{{ route("admin.compras.traslado.store") }}', {
            _token: '{{ csrf_token() }}',
            almacen_origen_id: $('#almacenOrigen').val(),
            almacen_destino_id: $('#almacenDestino').val(),
            fecha: $('#fechaTraslado').val(),
            observaciones: '',
            items: itemsTraslado
        }).done(function(res) {
            Swal.fire({ icon: 'success', title: res.message });
            trasladoId = res.traslado_id;
            $btn.removeClass('btn-warning').addClass('btn-success')
                .html('<i class="fas fa-check"></i> TRASLADO EJECUTADO');
            if (res.es_inter_empresa) {
                $('#cardDocs').show();
            }
            // no re-habilitar: boton queda inactivo para evitar doble traslado
        }).fail(function(err) {
            $btn.prop('disabled', false);
            var msg = err.responseJSON ? err.responseJSON.message : 'Error';
            Swal.fire('Error', msg, 'error');
        });
    });
}

function generarDocs() {
    if (!trasladoId) { toastr.error('No hay traslado pendiente'); return; }
    Swal.fire({ title: 'Generando documentos...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });

    $.post('{{ url("admin/compras-insumos/traslado/docs") }}/' + trasladoId, {
        _token: '{{ csrf_token() }}'
    }).done(function(res) {
        Swal.fire({ icon: 'success', title: res.message,
            text: 'Guia: ' + res.guia_remision + ' | Factura: ' + res.factura })
            .then(function() { window.location = '{{ route("admin.compras.index") }}'; });
    }).fail(function(err) {
        var msg = err.responseJSON ? err.responseJSON.message : 'Error';
        Swal.fire('Error', msg, 'error');
    });
}
</script>
@stop
