@extends('adminlte::page')
@section('title', 'Importar desde SUNAT')
@section('plugins.Sweetalert2', true)

@section('content_header')
    <div class="d-flex justify-content-between">
        <h1>Importar Compras desde SUNAT (SIRE RCE)</h1>
        <a href="{{ route('admin.compras.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
@stop

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <label>Empresa</label>
                <select id="empresaId" class="form-control">
                    @foreach ($empresas as $emp)
                        @php $tieneCredenciales = !empty($emp->sunat_client_id) && !empty($emp->sunat_client_secret); @endphp
                        <option value="{{ $emp->id }}"
                            {{ (!empty($empresaDefaultId) && $empresaDefaultId == $emp->id) ? 'selected' : '' }}
                            {{ $tieneCredenciales ? '' : 'disabled' }}>
                            {{ $emp->empresa }}
                            {{ $tieneCredenciales ? '' : '(sin credenciales)' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label>Tipo documento</label>
                <select id="codDocIdeLocal" class="form-control">
                    <option value="0">Todos</option>
                    <option value="01">Factura</option>
                    <option value="03">Boleta</option>
                    <option value="07">Nota Credito</option>
                    <option value="08">Nota Debito</option>
                </select>
            </div>
            <div class="col-md-3">
                <label>Buscar (RUC / Proveedor / Serie)</label>
                <input type="text" id="buscarTexto" class="form-control" placeholder="Ej. 20209762251 o F003-66311">
            </div>
            <div class="col-md-2">
                <label>Desde</label>
                <input type="date" id="fechaIni" class="form-control" value="{{ date('Y-m-01') }}">
            </div>
            <div class="col-md-2">
                <label>Hasta</label>
                <input type="date" id="fechaFin" class="form-control" value="{{ date('Y-m-d') }}">
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-md-12 d-flex align-items-center">
                <button id="btnActualizarLista" class="btn btn-outline-primary mr-3"
                    title="Recarga la lista local de comprobantes ya importados (no consulta SUNAT)">
                    <i class="fas fa-sync"></i> Actualizar lista
                </button>
                <button id="btnBuscarSunat" class="btn btn-info mr-3"
                    title="Consulta la propuesta de compras (RCE) en SIRE - SUNAT">
                    <i class="fas fa-cloud-download-alt"></i> Buscar en SUNAT (RCE)
                </button>
                <span id="sunatStatus" class="text-muted"></span>
            </div>
        </div>
    </div>
</div>

<div class="card" id="cardResultados">
    <div class="card-header">
        <h3 class="card-title mb-0">Comprobantes <span id="tituloContador" class="badge badge-secondary">0</span></h3>
        <div class="card-tools d-flex align-items-center">
            <span id="seleccionInfo" class="text-muted mr-3 small">0 seleccionados</span>
            <button id="btnImportarSel" class="btn btn-success btn-sm" disabled>
                <i class="fas fa-download"></i> Descargar detalle seleccionados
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
                        <i class="fas fa-info-circle"></i> Seleccione empresa y haga clic en <strong>Buscar en SUNAT (RCE)</strong> para consultar SUNAT o <strong>Actualizar lista</strong> para recargar los ya importados
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@stop

@section('js')
<script>
var ROUTES = {
    importados: '{{ route("admin.compras.sunat.importados") }}',
    lista: '{{ route("admin.compras.sunat.lista") }}',
    detalle: '{{ url("admin/compras-insumos/sunat/detalle") }}',
    visor: '{{ route("admin.compras.sunat.visor") }}',
    procesar: '{{ route("admin.compras.sunat.procesar") }}'
};

$(document).ready(function() {
    cargarImportados();

    var searchTimer = null;

    $('#btnActualizarLista').click(function() { cargarImportados(); });
    $('#btnBuscarSunat').click(function() { buscarEnSunat(); });

    $('#empresaId, #codDocIdeLocal, #fechaIni, #fechaFin').change(function() { cargarImportados(); });

    $('#buscarTexto').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { cargarImportados(); }, 300);
    });

    $('#checkTodos').change(function() {
        $('.checkDoc:not(:disabled)').prop('checked', $(this).prop('checked'));
        actualizarBotonImportar();
    });

    $(document).on('change', '.checkDoc', function() { actualizarBotonImportar(); });

    $('#btnImportarSel').click(function() { importarSeleccionados(); });
});

function filtros() {
    return {
        empresa_id: $('#empresaId').val() || '',
        codDocIde: $('#codDocIdeLocal').val() || '0',
        fecha_ini: $('#fechaIni').val() || '',
        fecha_fin: $('#fechaFin').val() || '',
        buscar: $('#buscarTexto').val() || ''
    };
}

function cargarImportados(silent) {
    if (silent !== true) {
        $('#sunatStatus').html('<i class="fas fa-spinner fa-spin"></i> Cargando...').css('color', '');
    }
    return $.get(ROUTES.importados, filtros()).done(function(res) {
        renderTabla(res.data || []);
        if (silent !== true) {
            $('#sunatStatus').text('').css('color', '');
        }
    }).fail(function() {
        $('#sunatStatus').text('Error al cargar').css('color', 'red');
    });
}

function buscarEnSunat() {
    var empId = $('#empresaId').val();
    if (!empId) { Swal.fire('Error', 'Seleccione una empresa', 'warning'); return; }

    var ini = $('#fechaIni').val();
    var fin = $('#fechaFin').val();
    if (!ini || !fin) { Swal.fire('Error', 'Seleccione un rango de fechas', 'warning'); return; }
    if (ini > fin) { Swal.fire('Error', 'La fecha "Desde" no puede ser mayor que "Hasta"', 'warning'); return; }

    var dIni = ini.split('-');
    var dFin = fin.split('-');

    $('#sunatStatus').html('<i class="fas fa-spinner fa-spin"></i> Conectando con SUNAT...').css('color', '');
    $('#btnBuscarSunat').prop('disabled', true);

    $.post(ROUTES.lista, {
        _token: '{{ csrf_token() }}',
        codEstado: '0',
        codDocIde: $('#codDocIdeLocal').val() || '0',
        fecEmisionIni: dIni[2] + '/' + dIni[1] + '/' + dIni[0],
        fecEmisionFin: dFin[2] + '/' + dFin[1] + '/' + dFin[0],
        empresa_id: empId
    }).done(function(res) {
        $('#sunatStatus').text(res.message || 'OK').css('color', 'green');
        $('#btnBuscarSunat').prop('disabled', false);

        if (res.data && res.data.length > 0) {
            cargarImportados(true).done(function() {
                Swal.fire('Listo', 'Se encontraron ' + res.data.length + ' comprobante(s)', 'success');
            });
        } else {
            renderTabla([]);
            Swal.fire('Sin resultados', 'No se encontraron comprobantes en SUNAT para los filtros seleccionados', 'info');
        }
    }).fail(function(err) {
        $('#btnBuscarSunat').prop('disabled', false);
        var msg = err.responseJSON ? (err.responseJSON.message || 'Error de conexion') : 'Error de conexion';
        $('#sunatStatus').text(msg).css('color', 'red');
        Swal.fire('Error', msg, 'error');
    });
}

function escHtml(val) {
    return $('<div>').text(val == null ? '' : val).html();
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
        var visorUrl = ROUTES.visor + '?ruc=' + encodeURIComponent(item.ruc || '') +
            '&tipoDoc=' + encodeURIComponent(item.codCpe || '') +
            '&nroFactura=' + encodeURIComponent(nro);
        accionHtml += '<a href="' + visorUrl + '" target="_blank" class="btn btn-xs btn-outline-secondary mr-1" title="Ver comprobante"><i class="fas fa-eye"></i></a>';
        if (item.estado >= 1) {
            accionHtml += '<a href="' + ROUTES.procesar + '?idfact=' + item.id +
                '&empresa_id=' + encodeURIComponent($('#empresaId').val() || '') +
                '" class="btn btn-xs btn-success">Procesar</a>';
        }

        html += '<tr>' +
            '<td><input type="checkbox" class="checkDoc" ' + (item.estado >= 1 ? 'disabled' : '') +
            ' data-idfact="' + item.id + '" data-ruc="' + escHtml(item.ruc) + '" data-nro="' + escHtml(nro) +
            '" data-cod="' + escHtml(item.codCpe) + '"></td>' +
            '<td>' + escHtml(item.ruc) + '</td>' +
            '<td>' + escHtml(item.desRazonSocialEmis) + '</td>' +
            '<td>' + escHtml(nro) + '</td>' +
            '<td>' + escHtml(item.fecha) + '</td>' +
            '<td>S/ ' + parseFloat(item.total || 0).toFixed(2) + '</td>' +
            '<td><small>' + escHtml(item.empresa || '—') + '</small></td>' +
            '<td>' + estadoBadge + '</td>' +
            '<td>' + accionHtml + '</td>' +
            '</tr>';
    });

    if (data.length === 0) {
        html = '<tr><td colspan="9" class="text-center text-muted py-4">Sin comprobantes</td></tr>';
    }

    $('#tablaSunat tbody').html(html);
    $('#tituloContador').text(data.length);
    $('#checkTodos').prop('checked', false);
    actualizarBotonImportar();
}

function actualizarBotonImportar() {
    var sel = $('.checkDoc:checked').not(':disabled').length;
    $('#btnImportarSel').prop('disabled', sel === 0);
    $('#seleccionInfo').text(sel + (sel === 1 ? ' seleccionado' : ' seleccionados'));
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

    Swal.fire({ title: 'Descargando ' + seleccionados.length + ' detalle(s)...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
    importarUno(0, seleccionados);
}

function importarUno(idx, lista) {
    if (idx >= lista.length) {
        var fails = lista.filter(function(x) { return x.error; }).length;
        if (fails > 0) {
            Swal.fire({ icon: 'warning', title: 'Descarga con errores', text: fails + ' de ' + lista.length + ' fallaron. Revise manualmente.' })
                .then(function() { cargarImportados(); });
        } else {
            Swal.fire({ icon: 'success', title: 'Descarga completada', text: 'Los detalles estan listos para procesar' })
                .then(function() { cargarImportados(); });
        }
        return;
    }
    var item = lista[idx];
    var el = Swal.getHtmlContainer ? Swal.getHtmlContainer() : document.querySelector('.swal2-html-container');
    if (el) el.textContent = 'Descargando ' + (idx + 1) + '/' + lista.length + ': ' + item.nro;
    $.post(ROUTES.detalle + '/' + item.idfact, {
        _token: '{{ csrf_token() }}',
        ruc: item.ruc,
        nro: item.nro,
        cod: item.cod,
        empresa_id: $('#empresaId').val() || ''
    }).done(function() { importarUno(idx + 1, lista); })
      .fail(function() { item.error = true; importarUno(idx + 1, lista); });
}
</script>
@stop
