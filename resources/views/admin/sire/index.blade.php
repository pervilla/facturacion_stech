@extends('adminlte::page')

@section('title', 'SIRE - Propuesta de Ventas')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1>SIRE - Propuesta de Ventas</h1>
            <small class="text-muted">Solicitud, consulta y descarga de propuesta por empresa/RUC</small>
        </div>
    </div>
@stop

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Empresa / RUC</label>
                        <select id="sireEmpresa" class="form-control">
                            @foreach ($empresas as $empresa)
                                <option value="{{ $empresa->id }}">
                                    {{ $empresa->nombre_comercial ?: $empresa->empresa }} - {{ $empresa->ruc }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Periodo (YYYYMM)</label>
                        <input type="text" id="sirePeriodo" class="form-control" value="{{ date('Ym') }}" maxlength="6">
                    </div>
                </div>
                <div class="col-md-5 d-flex align-items-end">
                    <button type="button" class="btn btn-primary mr-2" onclick="solicitarPropuesta()">
                        <i class="fas fa-cloud-download-alt"></i> Solicitar propuesta
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="limpiarResultado()">
                        Limpiar
                    </button>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Ticket</label>
                        <input type="text" id="sireTicket" class="form-control" placeholder="Número de ticket devuelto por SUNAT">
                    </div>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <button type="button" class="btn btn-info mr-2" onclick="consultarTicket()">
                        <i class="fas fa-sync"></i> Consultar ticket
                    </button>
                    <button type="button" class="btn btn-success" onclick="descargarPropuesta()">
                        <i class="fas fa-file-download"></i> Descargar / procesar
                    </button>
                </div>
            </div>

            <div id="sireLoading" class="text-center text-muted py-3" style="display:none;">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p class="mt-2 mb-0">Consultando SUNAT...</p>
            </div>

            <div id="sireResultado" class="mt-3"></div>
        </div>
    </div>
@stop

@section('js')
<script>
    const sireBase = "{{ url('admin/comprobantes/sire') }}";

    function limpiarResultado() {
        $('#sireResultado').empty();
    }

    function mostrarResultado(data) {
        $('#sireResultado').html('<pre class="bg-light p-3 rounded" style="max-height:500px;overflow:auto;">' +
            $('<div>').text(JSON.stringify(data, null, 2)).html() + '</pre>');
    }

    function requestSire(url, onDone) {
        $('#sireLoading').show();
        $('#sireResultado').empty();
        $.ajax({
            url: url,
            type: 'GET',
            data: { empresa_id: $('#sireEmpresa').val() },
            dataType: 'json'
        }).done(function (data) {
            onDone(data);
            mostrarResultado(data);
            if (data && data.ticket) $('#sireTicket').val(data.ticket);
        }).fail(function (xhr) {
            mostrarResultado(xhr.responseJSON || { error: 'Error de comunicación con SUNAT' });
        }).always(function () {
            $('#sireLoading').hide();
        });
    }

    function solicitarPropuesta() {
        const periodo = $('#sirePeriodo').val().trim();
        if (!/^\d{6}$/.test(periodo)) {
            Swal.fire('Atención', 'Ingresa un periodo válido YYYYMM.', 'warning');
            return;
        }
        requestSire(sireBase + '/solicitar/' + periodo, function () {});
    }

    function consultarTicket() {
        const periodo = $('#sirePeriodo').val().trim();
        const ticket = $('#sireTicket').val().trim();
        if (!periodo || !ticket) {
            Swal.fire('Atención', 'Ingresa periodo y ticket.', 'warning');
            return;
        }
        requestSire(sireBase + '/ticket/' + encodeURIComponent(ticket) + '/' + periodo, function () {});
    }

    function descargarPropuesta() {
        const periodo = $('#sirePeriodo').val().trim();
        const ticket = $('#sireTicket').val().trim();
        if (!periodo || !ticket) {
            Swal.fire('Atención', 'Ingresa periodo y ticket.', 'warning');
            return;
        }
        requestSire(sireBase + '/descargar/' + encodeURIComponent(ticket) + '/' + periodo, function () {});
    }
</script>
@stop
