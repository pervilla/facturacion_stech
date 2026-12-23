@extends('adminlte::page')

@section('title', 'Caja Chica')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1>Caja Chica</h1>
            <small class="text-muted">Control de efectivo para compras y gastos menores</small>
        </div>
        <button class="btn btn-primary" onclick="abrirModalCrear()">
            <i class="fas fa-plus"></i> Nueva Caja Chica
        </button>
    </div>
@stop

@section('plugins.Sweetalert2', true)

@section('content')
    <div class="row">
        @forelse ($cajas as $caja)
            <div class="col-md-6 col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="mb-1">{{ $caja->nombre }}</h5>
                                <small class="text-muted">{{ optional($caja->empresa)->nombre_comercial ?? optional($caja->empresa)->empresa ?? 'Sin empresa' }}</small>
                            </div>
                            @if (strtoupper((string) $caja->estado) === 'ABIERTA')
                                <span class="badge badge-success">ABIERTA</span>
                            @else
                                <span class="badge badge-secondary">{{ $caja->estado }}</span>
                            @endif
                        </div>
                        <div class="mb-1 small text-muted">Saldo disponible</div>
                        <div class="display-4" style="font-size:28px; font-weight:700; color:#1f2937;">
                            S/ {{ number_format((float) $caja->saldo, 2) }}
                        </div>
                        <div class="small text-muted mt-2">
                            Responsable: {{ $caja->responsable->name ?? '—' }}
                        </div>
                        <div class="mt-3 d-flex flex-wrap" style="gap:6px;">
                            <button type="button" class="btn btn-sm btn-success" onclick="abrirModalMovimiento({{ $caja->id }})">
                                <i class="fas fa-plus"></i> Movimiento
                            </button>
                            <button type="button" class="btn btn-sm btn-info" data-nombre="{{ $caja->nombre }}" onclick="verHistorial({{ $caja->id }}, this.dataset.nombre)">
                                <i class="fas fa-history"></i> Historial
                            </button>
                            <a href="{{ route('admin.compras.rapida', ['caja_chica_id' => $caja->id]) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-basket-shopping"></i> Compra rapida
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info">
                    Aun no hay cajas chicas registradas. Crea una para descontar compras rapidas del saldo disponible.
                </div>
            </div>
        @endforelse
    </div>

    <div class="modal fade" id="modalCrear" tabindex="-1">
        <div class="modal-dialog">
            <form id="formCrear">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Nueva Caja Chica</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Empresa</label>
                            <select name="empresa_id" class="form-control" required>
                                <option value="">Seleccione...</option>
                                @foreach ($empresas as $empresa)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nombre_comercial ?: $empresa->empresa }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nombre identificador</label>
                            <input type="text" name="nombre" class="form-control" required maxlength="255"
                                placeholder="Ej: Caja chica administracion">
                        </div>
                        <div class="form-group">
                            <label>Saldo inicial</label>
                            <input type="number" name="saldo_inicial" class="form-control" value="0.00" step="0.01" min="0">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalMovimiento" tabindex="-1">
        <div class="modal-dialog">
            <form id="formMovimiento" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="caja_chica_id" id="movCajaId">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Registrar Movimiento</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Tipo</label>
                            <select name="tipo" class="form-control">
                                <option value="EGRESO">EGRESO (Gasto)</option>
                                <option value="INGRESO">INGRESO (Reposicion)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Monto</label>
                            <input type="number" name="monto" class="form-control" required step="0.01" min="0.01">
                        </div>
                        <div class="form-group">
                            <label>Concepto</label>
                            <input type="text" name="concepto" class="form-control" required maxlength="255"
                                placeholder="Ej: Pasajes, utiles de limpieza...">
                        </div>
                        <div class="form-group">
                            <label>Evidencia (opcional)</label>
                            <input type="file" name="evidencia" class="form-control-file" accept="image/*" capture="environment">
                            <small class="text-muted">Foto del recibo o gasto. Maximo 4 MB.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Registrar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalHistorial" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Historial: <span id="historialTitulo"></span></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="historialBody" style="max-height:65vh; overflow-y:auto;">
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': csrfToken } });

    function abrirModalCrear() {
        $('#formCrear')[0].reset();
        $('#modalCrear').modal('show');
    }

    function abrirModalMovimiento(id) {
        $('#formMovimiento')[0].reset();
        $('#movCajaId').val(id);
        $('#modalMovimiento').modal('show');
    }

    $('#formCrear').submit(function (e) {
        e.preventDefault();
        $.post("{{ route('admin.caja_chica.store') }}", $(this).serialize())
            .done(function (res) {
                $('#modalCrear').modal('hide');
                Swal.fire('Listo', res.message || 'Caja creada', 'success').then(function () {
                    window.location.reload();
                });
            })
            .fail(function (xhr) {
                let msg = 'No se pudo crear la caja chica.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire('Error', msg, 'error');
            });
    });

    $('#formMovimiento').submit(function (e) {
        e.preventDefault();
        const $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Registrando...');

        const formData = new FormData(this);
        $.ajax({
            url: "{{ route('admin.caja_chica.movimiento') }}",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        })
            .done(function (res) {
                $('#modalMovimiento').modal('hide');
                Swal.fire('Listo', res.message || 'Movimiento registrado', 'success').then(function () {
                    window.location.reload();
                });
            })
            .fail(function (xhr) {
                let msg = 'No se pudo registrar el movimiento.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire('Error', msg, 'error');
            })
            .always(function () {
                $btn.prop('disabled', false).html('Registrar');
            });
    });

    function verHistorial(id, nombre) {
        $('#historialTitulo').text(nombre);
        $('#historialBody').html('<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>');
        $('#modalHistorial').modal('show');

        $.get("{{ url('admin/caja-chica') }}/" + id + "/historial")
            .done(function (data) {
                if (!Array.isArray(data) || !data.length) {
                    $('#historialBody').html('<div class="text-center text-muted py-4">Sin movimientos registrados.</div>');
                    return;
                }
                const html = data.map(function (m) {
                    const esIngreso = m.tipo === 'INGRESO';
                    const badge = esIngreso
                        ? '<span class="badge badge-success">INGRESO</span>'
                        : '<span class="badge badge-danger">EGRESO</span>';
                    const montoColor = esIngreso ? 'text-success' : 'text-danger';
                    const signo = esIngreso ? '+' : '-';
                    const evidencia = m.evidencia_url
                        ? '<a href="' + m.evidencia_url + '" target="_blank" class="btn btn-xs btn-outline-secondary ml-1" title="Ver evidencia"><i class="fas fa-image"></i></a>'
                        : '';
                    const compra = m.comprobante_url
                        ? '<a href="' + m.comprobante_url + '" class="btn btn-xs btn-outline-primary ml-1" title="Ver compra"><i class="fas fa-file-invoice"></i> Compra</a>'
                        : '';
                    return '<div class="border-bottom pb-2 mb-2">' +
                        '<div class="d-flex justify-content-between align-items-start">' +
                            '<div>' + badge + ' <strong>' + $('<div>').text(m.concepto).html() + '</strong>' +
                                '<div class="small text-muted">' + m.fecha + ' | ' + $('<div>').text(m.usuario || '—').html() + '</div>' +
                            '</div>' +
                            '<div class="text-right ' + montoColor + '" style="font-weight:700; white-space:nowrap;">' +
                                signo + ' S/ ' + Number(m.monto || 0).toFixed(2) +
                                '<div class="mt-1">' + evidencia + compra + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
                }).join('');
                $('#historialBody').html(html);
            })
            .fail(function () {
                $('#historialBody').html('<div class="text-danger py-3">No se pudo cargar el historial.</div>');
            });
    }
</script>
@stop
