@extends('adminlte::page')

@section('title', 'SIRE Ventas - Propuesta RVIE')
@section('plugins.Sweetalert2', true)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1>SIRE Ventas - Propuesta RVIE</h1>
            <small class="text-muted">Solicita, espera, descarga y sincroniza la propuesta de ventas de SUNAT por empresa/RUC y periodo</small>
        </div>
        <a href="{{ url('admin/comprobantes') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver a Comprobantes
        </a>
    </div>
@stop

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label for="sireEmpresa">Empresa / RUC</label>
                        <select id="sireEmpresa" class="form-control">
                            @foreach ($empresas as $empresa)
                                @php $tieneCredenciales = !empty($empresa->sunat_client_id) && !empty($empresa->sunat_client_secret); @endphp
                                <option value="{{ $empresa->id }}"
                                    {{ $empresaSeleccionada == $empresa->id ? 'selected' : '' }}
                                    {{ $tieneCredenciales ? '' : 'disabled' }}>
                                    {{ $empresa->nombre_comercial ?: $empresa->empresa }} - {{ $empresa->ruc }}
                                    {{ $tieneCredenciales ? '' : '(sin credenciales SUNAT)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-0">
                        <label for="sirePeriodo">Periodo (YYYYMM)</label>
                        <input type="text" id="sirePeriodo" class="form-control" value="{{ $periodo }}"
                            maxlength="6" placeholder="Ej. 202612" autocomplete="off">
                    </div>
                </div>
                <div class="col-md-5 d-flex align-items-end">
                    <button type="button" id="btnSincronizar" class="btn btn-primary mr-2">
                        <i class="fas fa-cloud-download-alt"></i> Sincronizar con SUNAT
                    </button>
                    <button type="button" id="btnVerListado" class="btn btn-outline-secondary">
                        <i class="fas fa-list"></i> Ver comprobantes
                    </button>
                </div>
            </div>

            <div id="sireProgreso" class="mt-3 d-none">
                <div class="border rounded p-3 bg-light">
                    <ul class="list-unstyled mb-0">
                        <li id="paso-solicitar" class="mb-1"></li>
                        <li id="paso-ticket" class="mb-1"></li>
                        <li id="paso-descargar" class="mb-0"></li>
                    </ul>
                </div>
            </div>

            <div id="sireAlert" class="alert d-none mt-3 mb-0" role="alert"></div>
        </div>
    </div>

    <div class="row" id="sireResumen">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3 id="resTotal">0</h3>
                    <p>Comprobantes del periodo</p>
                </div>
                <div class="icon"><i class="fas fa-file-invoice"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3 id="resEnSire">0</h3>
                    <p>Encontrados en SIRE</p>
                </div>
                <div class="icon"><i class="fas fa-check-double"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3 id="resAceptados">0</h3>
                    <p>Aceptados en SUNAT</p>
                </div>
                <div class="icon"><i class="fas fa-cloud"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-secondary">
                <div class="inner">
                    <h3 id="resNoSire">0</h3>
                    <p>No verificados en SIRE</p>
                </div>
                <div class="icon"><i class="fas fa-question-circle"></i></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0">Comprobantes del periodo y estado SIRE</h3>
        </div>
        <div class="card-body table-responsive p-0">
            <table id="tablaSire" class="table table-sm table-bordered table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Tipo</th>
                        <th>Serie-Número</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th class="text-right">Total</th>
                        <th>Estado SUNAT</th>
                        <th>Estado SIRE</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Seleccione empresa y periodo</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('js')
<script>
(function () {
    var BASE = "{{ url('admin/comprobantes/sire') }}";
    var CSRF = "{{ csrf_token() }}";
    var pollingTimer = null;

    var PASOS = {
        'paso-solicitar': '1. Solicitar ticket a SUNAT',
        'paso-ticket': '2. Consultar ticket',
        'paso-descargar': '3. Descargar y procesar propuesta'
    };

    function empresaId() { return $('#sireEmpresa').val() || ''; }
    function periodo() { return ($('#sirePeriodo').val() || '').trim(); }
    function periodoValido(p) { return /^\d{6}$/.test(p); }
    function escHtml(v) { return $('<div>').text(v == null ? '' : v).html(); }
    function money(v) { return 'S/ ' + parseFloat(v || 0).toFixed(2); }

    function errorMessage(xhr, fallback) {
        if (xhr && xhr.responseJSON) {
            var r = xhr.responseJSON;
            if (r.message) return r.message;
            if (r.errors) {
                var first = Object.keys(r.errors)[0];
                if (first) return r.errors[first][0];
            }
        }
        return fallback;
    }

    function showAlert(type, html) {
        $('#sireAlert')
            .removeClass('d-none alert-success alert-danger alert-warning alert-info')
            .addClass('alert-' + type)
            .html(html);
    }
    function hideAlert() { $('#sireAlert').addClass('d-none').empty(); }

    function marcarPaso(id, estado, texto) {
        var icon = '<i class="fas fa-circle text-muted mr-2"></i>';
        if (estado === 'active') icon = '<i class="fas fa-spinner fa-spin text-primary mr-2"></i>';
        if (estado === 'done') icon = '<i class="fas fa-check-circle text-success mr-2"></i>';
        if (estado === 'error') icon = '<i class="fas fa-times-circle text-danger mr-2"></i>';
        $('#' + id)
            .html(icon + '<span>' + escHtml(texto || PASOS[id]) + '</span>')
            .css('color', estado === 'error' ? '#dc3545' : '');
    }
    function limpiarPasos() {
        Object.keys(PASOS).forEach(function (id) { marcarPaso(id, 'idle'); });
    }

    function setBusy(busy) {
        $('#btnSincronizar, #btnVerListado, #sireEmpresa, #sirePeriodo').prop('disabled', busy);
        $('#btnSincronizar').html(busy
            ? '<i class="fas fa-spinner fa-spin"></i> Sincronizando...'
            : '<i class="fas fa-cloud-download-alt"></i> Sincronizar con SUNAT');
    }

    function renderResumen(r) {
        var total = r.total || 0;
        var enSire = r.en_sire || 0;
        $('#resTotal').text(total);
        $('#resEnSire').text(enSire);
        $('#resAceptados').text(r.aceptados_sunat || 0);
        $('#resNoSire').text(Math.max(0, total - enSire));
    }

    function badgeSunat(row) {
        if (row.estado_sunat == 1) return '<span class="badge badge-success">ACEPTADO</span>';
        if (row.estado_sunat == 2) return '<span class="badge badge-danger">RECHAZADO/ANULADO</span>';
        if (row.enviado_sunat == 1) return '<span class="badge badge-warning">PENDIENTE</span>';
        return '<span class="badge badge-secondary">NO ENVIADO</span>';
    }

    function badgeSire(row) {
        if (row.estado_sire == 1) return '<span class="badge badge-success"><i class="fas fa-check"></i> EN SIRE</span>';
        if (row.estado_sire == 2) return '<span class="badge badge-danger">ERROR</span>';
        return '<span class="badge badge-secondary">NO VERIFICADO</span>';
    }

    function renderTabla(data) {
        if (!data || data.length === 0) {
            $('#tablaSire tbody').html('<tr><td colspan="7" class="text-center text-muted py-4">Sin comprobantes de venta para la empresa y periodo seleccionados</td></tr>');
            return;
        }
        var html = '';
        data.forEach(function (row) {
            html += '<tr>' +
                '<td>' + escHtml(row.tipo) + '</td>' +
                '<td>' + escHtml((row.serie || '') + '-' + (row.numero || '')) + '</td>' +
                '<td>' + escHtml(row.fecha) + '</td>' +
                '<td>' + escHtml(row.cliente) + '</td>' +
                '<td class="text-right">' + money(row.total) + '</td>' +
                '<td>' + badgeSunat(row) + '</td>' +
                '<td>' + badgeSire(row) + '</td>' +
                '</tr>';
        });
        $('#tablaSire tbody').html(html);
    }

    function cargarListado() {
        var p = periodo();
        var emp = empresaId();

        if (!p) return;
        if (!periodoValido(p)) {
            showAlert('warning', 'Ingrese un periodo válido en formato YYYYMM (ej. 202612).');
            return;
        }
        if (!emp) return;

        $('#tablaSire tbody').html('<tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Cargando comprobantes...</td></tr>');

        $.ajax({
            url: BASE + '/listado/' + encodeURIComponent(p) + '?empresa_id=' + encodeURIComponent(emp),
            type: 'GET',
            dataType: 'json'
        }).done(function (res) {
            if (!res || !res.success) {
                $('#tablaSire tbody').html('<tr><td colspan="7" class="text-center text-muted py-3">No se pudo cargar el listado</td></tr>');
                return;
            }
            renderResumen(res.resumen || {});
            renderTabla(res.data || []);
        }).fail(function (xhr) {
            $('#tablaSire tbody').html('<tr><td colspan="7" class="text-center text-danger py-3">' +
                escHtml(errorMessage(xhr, 'No se pudo cargar el listado')) + '</td></tr>');
        });
    }

    function fallo(msg) {
        clearTimeout(pollingTimer);
        setBusy(false);
        var activo = $('#sireProgreso li').filter(function () { return $(this).find('.fa-spinner').length > 0; });
        if (activo.length) {
            var id = activo.attr('id');
            marcarPaso(id, 'error', PASOS[id] + ' - ' + msg);
        }
        showAlert('danger', '<i class="fas fa-times-circle"></i> ' + escHtml(msg));
        Swal.fire('Error', msg, 'error');
    }

    function descargar(ticket, p) {
        $.ajax({
            url: BASE + '/descargar/' + encodeURIComponent(ticket) + '/' + encodeURIComponent(p),
            type: 'POST',
            data: { _token: CSRF, empresa_id: empresaId() },
            dataType: 'json'
        }).done(function (res) {
            if (!res || !res.success) {
                var msg = (res && res.message) || 'No se pudo procesar la propuesta.';
                // El archivo puede tardar unos segundos más en estar disponible.
                if (/no retorna un nombre de archivo|aún no está listo/i.test(msg)) {
                    marcarPaso('paso-ticket', 'active', 'El archivo aún no está listo en SUNAT, reintentando...');
                    esperarTicket(ticket, p, 0);
                    return;
                }
                fallo(msg);
                return;
            }
            marcarPaso('paso-descargar', 'done');
            setBusy(false);
            showAlert('success', '<i class="fas fa-check-circle"></i> ' + escHtml(res.message || 'Propuesta procesada correctamente.'));
            Swal.fire({ icon: 'success', title: 'Propuesta procesada', text: res.message || 'Proceso completado' });
            cargarListado();
        }).fail(function (xhr) {
            fallo(errorMessage(xhr, 'Error al descargar la propuesta.'));
        });
    }

    function esperarTicket(ticket, p, intento) {
        if (intento >= 20) {
            fallo('Tiempo de espera agotado esperando que SUNAT genere el reporte. Intente nuevamente en unos minutos.');
            return;
        }
        pollingTimer = setTimeout(function () {
            $.ajax({
                url: BASE + '/ticket/' + encodeURIComponent(ticket) + '/' + encodeURIComponent(p),
                type: 'GET',
                data: { empresa_id: empresaId() },
                dataType: 'json'
            }).done(function (res) {
                if (!res || !res.success) {
                    fallo((res && res.message) || 'Error al consultar el ticket en SUNAT.');
                    return;
                }
                if (res.filename) {
                    marcarPaso('paso-ticket', 'done', 'Ticket ' + ticket + ' listo (' + res.filename + ')');
                    marcarPaso('paso-descargar', 'active', 'Descargando y procesando la propuesta...');
                    descargar(ticket, p);
                } else {
                    marcarPaso('paso-ticket', 'active', 'SUNAT sigue procesando el reporte... (intento ' + (intento + 1) + '/20)');
                    esperarTicket(ticket, p, intento + 1);
                }
            }).fail(function (xhr) {
                // Errores de validación/autenticación: no tiene sentido reintentar.
                if (xhr && [400, 401, 403, 422].indexOf(xhr.status) !== -1) {
                    fallo(errorMessage(xhr, 'Error al consultar el ticket en SUNAT.'));
                    return;
                }
                // Error de red temporal: reintentar la consulta del ticket.
                esperarTicket(ticket, p, intento + 1);
            });
        }, 3000);
    }

    function sincronizar() {
        var p = periodo();
        var emp = empresaId();

        if (!emp) {
            Swal.fire('Atención', 'Seleccione una empresa.', 'warning');
            return;
        }
        if (!periodoValido(p)) {
            Swal.fire('Atención', 'Ingresa un periodo válido en formato YYYYMM (ej. 202612).', 'warning');
            return;
        }

        clearTimeout(pollingTimer);
        hideAlert();
        limpiarPasos();
        $('#sireProgreso').removeClass('d-none');
        setBusy(true);
        marcarPaso('paso-solicitar', 'active', 'Solicitando ticket a SUNAT...');

        $.ajax({
            url: BASE + '/solicitar/' + encodeURIComponent(p),
            type: 'POST',
            data: { _token: CSRF, empresa_id: emp },
            dataType: 'json'
        }).done(function (res) {
            var ticket = res && res.data ? res.data.numTicket : null;
            if (!res || !res.success || !ticket) {
                fallo((res && res.message) || 'SUNAT no devolvió un número de ticket.');
                return;
            }
            marcarPaso('paso-solicitar', 'done', 'Ticket solicitado: ' + ticket);
            marcarPaso('paso-ticket', 'active', 'Esperando que SUNAT genere el reporte...');
            esperarTicket(ticket, p, 0);
        }).fail(function (xhr) {
            fallo(errorMessage(xhr, 'Error de conexión al solicitar el ticket a SUNAT.'));
        });
    }

    $(function () {
        $('#btnSincronizar').on('click', sincronizar);
        $('#btnVerListado').on('click', function () { hideAlert(); cargarListado(); });
        $('#sireEmpresa, #sirePeriodo').on('change', function () { hideAlert(); cargarListado(); });
        cargarListado();
    });
})();
</script>
@stop
