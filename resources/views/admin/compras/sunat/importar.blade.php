@extends('adminlte::page')
@section('title', 'Importar desde SUNAT')
@section('plugins.Sweetalert2', true)

@section('content_header')
    <div class="d-flex justify-content-between">
        <h1>Importar Comprobantes desde SUNAT</h1>
        <a href="{{ route('admin.compras.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
@stop

@section('content')
<div class="row mb-3">
    <div class="col-md-3">
        <label>Empresa</label>
        <select id="empresaId" class="form-control">
            @foreach ($empresas as $emp)
                <option value="{{ $emp->id }}"
                    {{ $emp->sunat_client_id ? '' : 'disabled' }}>
                    {{ $emp->empresa }}
                    {{ $emp->sunat_client_id ? '' : '(sin credenciales)' }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label>Tipo documento</label>
        <select id="codDocIdeLocal" class="form-control">
            <option value="">Todos</option>
            <option value="01">Factura</option>
            <option value="03">Boleta</option>
            <option value="07">Nota Credito</option>
            <option value="08">Nota Debito</option>
        </select>
    </div>
    <div class="col-md-2 d-flex align-items-end">
        <button id="btnCargarLocales" class="btn btn-outline-primary btn-block">
            <i class="fas fa-sync"></i> Cargar importados
        </button>
    </div>
    <div class="col-md-5 d-flex align-items-end">
        <div class="input-group mr-1">
            <input type="date" id="fechaIni" class="form-control form-control-sm" title="Desde" value="{{ date('Y-m-01') }}">
            <input type="date" id="fechaFin" class="form-control form-control-sm" title="Hasta" value="{{ date('Y-m-d') }}">
        </div>
        <div class="btn-group" role="group">
            <button id="btnBuscarSunat" class="btn btn-info">
                <i class="fas fa-cloud-download-alt"></i> Buscar en SUNAT
            </button>
            <span class="text-muted ml-2 align-self-center" id="sunatStatus"></span>
        </div>
    </div>
</div>

<div class="card" id="cardResultados">
    <div class="card-header">
        <h3 class="card-title">Comprobantes <span id="tituloContador" class="badge badge-secondary">0</span></h3>
        <div class="card-tools">
            <button id="btnImportarSel" class="btn btn-success btn-sm" disabled>
                <i class="fas fa-download"></i> Descargar detalle de seleccionados
            </button>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table id="tablaSunat" class="table table-bordered table-hover table-sm mb-0">
            <thead class="bg-light">
                <tr>
                    <th style="width:30px"><input type="checkbox" id="checkTodos"></th>
                    <th>RUC</th>
                    <th>Proveedor</th>
                    <th>Serie-Numero</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Empresa</th>
                    <th>Estado</th>
                    <th>Accion</th>
                </tr>
            </thead>
            <tbody>
                <tr id="rowVacio">
                    <td colspan="9" class="text-center text-muted py-4">
                        <i class="fas fa-info-circle"></i> Seleccione empresa y haga clic en <strong>Cargar importados</strong> o <strong>Buscar en SUNAT</strong>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@stop

@section('js')
<script>
$(document).ready(function() {
    $('#btnCargarLocales').click(function() { cargarLocales(); });

    $('#codDocIdeLocal').change(function() { cargarLocales(); });
    $('#empresaId').change(function() { cargarLocales(); });

    $('#btnBuscarSunat').click(function() { buscarEnSunat(); });

    $('#checkTodos').change(function() {
        $('.checkDoc').prop('checked', $(this).prop('checked'));
        actualizarBotonImportar();
    });

    $(document).on('change', '.checkDoc', function() { actualizarBotonImportar(); });

    $('#btnImportarSel').click(function() { importarSeleccionados(); });

    // Cargar locales al iniciar
    cargarLocales();
});

function cargarLocales() {
    $.get('{{ route("admin.compras.sunat.importados") }}', {
        empresa_id: $('#empresaId').val() || '',
        codDocIde: $('#codDocIdeLocal').val()
    }).done(function(res) {
        renderTabla(res.data || []);
        $('#sunatStatus').text('');
    }).fail(function() {
        $('#sunatStatus').text('Error al cargar').css('color','red');
    });
}

function buscarEnSunat() {
    var empId = $('#empresaId').val();
    if (!empId) { Swal.fire('Error', 'Seleccione una empresa', 'warning'); return; }

    $('#sunatStatus').html('<i class="fas fa-spinner fa-spin"></i> Conectando con SUNAT...').css('color','');
    $('#btnBuscarSunat').prop('disabled', true);

    var dIni = $('#fechaIni').val().split('-');
    var dFin = $('#fechaFin').val().split('-');

    $.post('{{ route("admin.compras.sunat.lista") }}', {
        _token: '{{ csrf_token() }}',
        codEstado: '0',
        codDocIde: $('#codDocIdeLocal').val() || '01',
        fecEmisionIni: dIni[2]+'/'+dIni[1]+'/'+dIni[0],
        fecEmisionFin: dFin[2]+'/'+dFin[1]+'/'+dFin[0],
        empresa_id: empId
    }).done(function(res) {
        $('#sunatStatus').text(res.message || 'OK').css('color','green');
        $('#btnBuscarSunat').prop('disabled', false);

        if (res.data && res.data.length > 0) {
            renderTabla(res.data);
        } else {
            Swal.fire('Sin resultados', 'No se encontraron comprobantes en SUNAT para este periodo', 'info');
        }
    }).fail(function(err) {
        $('#btnBuscarSunat').prop('disabled', false);
        var msg = err.responseJSON ? err.responseJSON.message : 'Error de conexion';
        $('#sunatStatus').text(msg).css('color','red');
        Swal.fire('Error', msg, 'error');
    });
}

function renderTabla(data) {
    var html = '';
    $.each(data, function(i, item) {
        var nro = (item.serie || '') + '-' + (item.numero || '');
        var estadoBadge = item.estado >= 2
            ? '<span class="badge badge-success">Con guia</span>'
            : item.estado >= 1
            ? '<span class="badge badge-info">Con detalle</span>'
            : '<span class="badge badge-secondary">Pendiente</span>';
        var accionHtml = '';
        var visorUrl = '{{ route("admin.compras.sunat.visor") }}?ruc='+item.ruc+'&tipoDoc='+item.codCpe+'&nroFactura='+nro;
        accionHtml += '<a href="'+visorUrl+'" target="_blank" class="btn btn-xs btn-outline-secondary mr-1" title="Ver comprobante"><i class="fas fa-eye"></i></a>';
        if (item.estado >= 1) {
            accionHtml += '<a href="{{ route("admin.compras.sunat.procesar") }}?idfact='+item.id+'&empresa_id='+($('#empresaId').val()||'')+'" class="btn btn-xs btn-success">Procesar</a>';
        }
        html += '<tr>'+
            '<td><input type="checkbox" class="checkDoc" '+(item.estado>=1?'disabled':'')+' data-idfact="'+item.id+'" data-ruc="'+item.ruc+'" data-nro="'+nro+'" data-cod="'+item.codCpe+'"></td>'+
            '<td>'+item.ruc+'</td>'+
            '<td>'+item.desRazonSocialEmis+'</td>'+
            '<td>'+nro+'</td>'+
            '<td>'+item.fecha+'</td>'+
            '<td>S/ '+parseFloat(item.total || 0).toFixed(2)+'</td>'+
            '<td><small>'+(item.empresa || '—')+'</small></td>'+
            '<td>'+estadoBadge+'</td>'+
            '<td>'+accionHtml+'</td>'+
            '</tr>';
    });
    $('#tablaSunat tbody').html(html);
    $('#rowVacio').toggle(data.length === 0);
    if (data.length === 0) {
        $('#tablaSunat tbody').html('<tr><td colspan="9" class="text-center text-muted py-3">Sin comprobantes</td></tr>');
    }
    $('#tituloContador').text(data.length);
    actualizarBotonImportar();
}

function actualizarBotonImportar() {
    var sel = $('.checkDoc:checked').not(':disabled').length;
    $('#btnImportarSel').prop('disabled', sel === 0).text('Descargar detalle ('+sel+' seleccionados)');
}

function importarSeleccionados() {
    var seleccionados = [];
    $('.checkDoc:checked').not(':disabled').each(function() {
        seleccionados.push({
            idfact: $(this).data('idfact'),
            ruc: $(this).data('ruc'),
            nro: $(this).data('nro'),
            cod: $(this).data('cod')
        });
    });
    if (seleccionados.length === 0) return;

    Swal.fire({ title: 'Descargando '+seleccionados.length+' detalle(s)...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
    importarUno(0, seleccionados);
}

function importarUno(idx, lista) {
    if (idx >= lista.length) {
        var fails = lista.filter(function(x) { return x.error; }).length;
        if (fails > 0) {
            Swal.fire({ icon: 'warning', title: 'Descarga con errores', text: fails + ' de ' + lista.length + ' fallaron. Revise manualmente.' })
                .then(function() { cargarLocales(); });
        } else {
            Swal.fire({ icon: 'success', title: 'Descarga completada', text: 'Los detalles estan listos para procesar' })
                .then(function() { cargarLocales(); });
        }
        return;
    }
    var item = lista[idx];
    var el = Swal.getHtmlContainer ? Swal.getHtmlContainer() : document.querySelector('.swal2-html-container');
    if (el) el.textContent = 'Descargando '+(idx+1)+'/'+lista.length+': '+item.nro;
    $.post('{{ route("admin.compras.sunat.detalle", "") }}/' + item.idfact, {
        _token: '{{ csrf_token() }}', ruc: item.ruc, nro: item.nro, cod: item.cod, empresa_id: $('#empresaId').val() || ''
    }).done(function() { importarUno(idx + 1, lista); })
      .fail(function() { item.error = true; importarUno(idx + 1, lista); });
}
</script>
@stop
