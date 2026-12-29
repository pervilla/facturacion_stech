@extends('adminlte::page')

@php
    $esCobrar = $tipo === 'ingreso';
    $titulo = $esCobrar ? 'Cuentas por Cobrar' : 'Cuentas por Pagar';
    $entidadLabel = $esCobrar ? 'Cliente' : 'Proveedor';
    $creditosTitle = $esCobrar ? 'Ventas al crédito' : 'Compras al crédito';
    $manualTitle = $esCobrar ? 'Otros ingresos por cobrar' : 'Gastos por pagar';
    $color = $esCobrar ? 'success' : 'danger';
    $labelTotal = $esCobrar ? 'Total por cobrar' : 'Total por pagar';
    $labelMes = $esCobrar ? 'Cobrado este mes' : 'Pagado este mes';
@endphp

@section('title', $titulo)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-0"><i class="fas fa-hand-holding-usd"></i> {{ $titulo }}</h1>
            <small class="text-muted">
                {{ $esCobrar ? 'Ventas al crédito y otros ingresos pendientes de cobro.' : 'Compras al crédito y gastos pendientes de pago.' }}
            </small>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('admin.finanzas.movimientos', ['nuevo' => $esCobrar ? 'ingreso' : 'egreso']) }}" class="btn btn-{{ $color }} btn-sm">
                <i class="fas fa-plus-circle"></i> {{ $esCobrar ? 'Registrar ingreso pendiente' : 'Registrar gasto pendiente' }}
            </a>
            <a href="{{ route('admin.finanzas') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Resumen
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-{{ $color }}">
                <div class="inner">
                    <h3 id="resTotal">S/ {{ number_format($resumen['total_pendiente'], 2) }}</h3>
                    <p>{{ $labelTotal }}</p>
                </div>
                <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3 id="resVencido">S/ {{ number_format($resumen['total_vencido'], 2) }}</h3>
                    <p>Vencido</p>
                </div>
                <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3 id="resProximo">S/ {{ number_format($resumen['total_proximo'], 2) }}</h3>
                    <p>Por vencer en 7 días</p>
                </div>
                <div class="icon"><i class="fas fa-clock"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3 id="resMes">S/ {{ number_format($resumen['total_pagado_mes'], 2) }}</h3>
                    <p>{{ $labelMes }}</p>
                </div>
                <div class="icon"><i class="fas fa-check-double"></i></div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body py-2">
            <form action="{{ $esCobrar ? route('admin.finanzas.cuentas-por-cobrar') : route('admin.finanzas.cuentas-por-pagar') }}" method="GET" class="row align-items-end">
                <div class="col-md-4 col-sm-8 mb-2">
                    <label class="small text-muted mb-1">Empresa</label>
                    <select name="empresa_id" class="form-control form-control-sm">
                        <option value="">Todas las empresas</option>
                        @foreach ($empresas as $emp)
                            <option value="{{ $emp->id }}" {{ (string) $empresaId === (string) $emp->id ? 'selected' : '' }}>{{ $emp->empresa }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-4 mb-2">
                    <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fas fa-filter"></i> Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-outline card-{{ $color }}">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-file-invoice"></i> {{ $creditosTitle }}</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tablaCreditos" class="table table-sm table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Documento</th>
                            <th>{{ $entidadLabel }}</th>
                            <th>Empresa</th>
                            <th class="text-right">Total</th>
                            <th class="text-right">Pagado</th>
                            <th class="text-right">Saldo</th>
                            <th>Vencimiento</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card card-outline card-secondary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-receipt"></i> {{ $manualTitle }}</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tablaManuales" class="table table-sm table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>{{ $entidadLabel }}</th>
                            <th>Concepto</th>
                            <th class="text-right">Total</th>
                            <th class="text-right">Pagado</th>
                            <th class="text-right">Saldo</th>
                            <th>Vencimiento</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Pago de comprobante al crédito --}}
    <div class="modal fade" id="modalPagoComprobante" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <form id="formPagoComprobante">
                    <div class="modal-header bg-{{ $color }} text-white">
                        <h5 class="modal-title">{{ $esCobrar ? 'Registrar cobro' : 'Registrar pago' }}</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="pc_comprobante_id">
                        <p class="small text-muted mb-2" id="pc_info"></p>
                        <div class="form-group">
                            <label class="small mb-1">Monto</label>
                            <input type="number" name="monto" id="pc_monto" class="form-control form-control-sm" step="0.01" min="0.01" required>
                        </div>
                        <div class="form-group">
                            <label class="small mb-1">Fecha</label>
                            <input type="date" name="fecha" id="pc_fecha" class="form-control form-control-sm" required>
                        </div>
                        <div class="form-group">
                            <label class="small mb-1">Método</label>
                            <select name="metodo_pago" class="form-control form-control-sm">
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="tarjeta">Tarjeta</option>
                                <option value="yape">Yape</option>
                                <option value="plin">Plin</option>
                                <option value="cheque">Cheque</option>
                                <option value="deposito">Depósito</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small mb-1">Observación (opcional)</label>
                            <input type="text" name="observacion" class="form-control form-control-sm" maxlength="255">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-{{ $color }} btn-sm"><i class="fas fa-check"></i> Registrar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Pago de movimiento manual pendiente --}}
    <div class="modal fade" id="modalPagoManual" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <form id="formPagoManual">
                    <div class="modal-header bg-secondary text-white">
                        <h5 class="modal-title">{{ $esCobrar ? 'Registrar cobro' : 'Registrar pago' }}</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="pm_movimiento_id">
                        <p class="small text-muted mb-2" id="pm_info"></p>
                        <div class="form-group">
                            <label class="small mb-1">Monto</label>
                            <input type="number" name="monto_pago" id="pm_monto" class="form-control form-control-sm" step="0.01" min="0.01" required>
                        </div>
                        <div class="form-group">
                            <label class="small mb-1">Fecha</label>
                            <input type="date" name="fecha_pago" id="pm_fecha" class="form-control form-control-sm" required>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small mb-1">Método</label>
                            <select name="metodo_pago" id="pm_metodo" class="form-control form-control-sm" required>
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="tarjeta">Tarjeta</option>
                                <option value="yape">Yape</option>
                                <option value="plin">Plin</option>
                                <option value="cheque">Cheque</option>
                                <option value="deposito">Depósito</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Registrar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
@stop

@section('js')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        const tipoCuenta = @json($tipo);
        const empresaFiltro = @json($empresaId);
        const urlPagina = @json($esCobrar ? route('admin.finanzas.cuentas-por-cobrar') : route('admin.finanzas.cuentas-por-pagar'));
        const urlResumen = @json(route('admin.finanzas.resumen-cuentas'));
        const urlPagoComprobanteBase = @json(url('admin/finanzas/comprobantes'));
        const urlMovimientos = @json(route('admin.finanzas.movimientos'));

        let tablaCreditos;
        let tablaManuales;

        const fmt = v => 'S/ ' + Number(v || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function hoyISO() {
            const d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }

        function actualizarResumen() {
            $.getJSON(urlResumen, { tipo: tipoCuenta, empresa_id: empresaFiltro || '' }, function (r) {
                $('#resTotal').text(fmt(r.total_pendiente));
                $('#resVencido').text(fmt(r.total_vencido));
                $('#resProximo').text(fmt(r.total_proximo));
                $('#resMes').text(fmt(r.total_pagado_mes));
            });
        }

        function recargarTablas() {
            if (tablaCreditos) tablaCreditos.ajax.reload(null, false);
            if (tablaManuales) tablaManuales.ajax.reload(null, false);
            actualizarResumen();
        }

        function abrirPagoComprobante(id, saldo) {
            $('#pc_comprobante_id').val(id);
            $('#pc_info').text('Saldo pendiente: ' + fmt(saldo));
            $('#pc_monto').val(Number(saldo).toFixed(2)).attr('max', Number(saldo).toFixed(2));
            $('#pc_fecha').val(hoyISO());
            $('#modalPagoComprobante').modal('show');
        }

        function abrirPagoManual(id) {
            $.getJSON(urlMovimientos + '/' + id, function (m) {
                $('#pm_movimiento_id').val(m.id);
                $('#pm_info').text(`"${m.concepto}" · Saldo pendiente: ${fmt(m.monto_pendiente)}`);
                $('#pm_monto').val(Number(m.monto_pendiente).toFixed(2)).attr('max', Number(m.monto_pendiente).toFixed(2));
                $('#pm_fecha').val(hoyISO());
                $('#pm_metodo').val(m.metodo_pago || 'efectivo');
                $('#modalPagoManual').modal('show');
            });
        }

        $(function () {
            tablaCreditos = $('#tablaCreditos').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ordering: false,
                ajax: {
                    url: urlPagina,
                    type: 'GET',
                    data: function (d) {
                        d.tabla = 'creditos';
                        d.empresa_id = empresaFiltro || '';
                    }
                },
                columns: [
                    { data: 'fecha_de_emision' },
                    { data: 'documento' },
                    { data: 'entidad' },
                    { data: 'empresa_nombre' },
                    { data: 'total_fmt', className: 'text-right' },
                    { data: 'pagado_fmt', className: 'text-right' },
                    { data: 'saldo_fmt', className: 'text-right' },
                    { data: 'vencimiento' },
                    { data: 'estado_badge' },
                    { data: 'acciones' }
                ],
                pageLength: 10,
                lengthMenu: [10, 25, 50],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json',
                    emptyTable: 'No hay documentos al crédito pendientes.',
                    zeroRecords: 'No hay documentos al crédito pendientes.'
                }
            });

            tablaManuales = $('#tablaManuales').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ordering: false,
                ajax: {
                    url: urlPagina,
                    type: 'GET',
                    data: function (d) {
                        d.tabla = 'manuales';
                        d.empresa_id = empresaFiltro || '';
                    }
                },
                columns: [
                    { data: 'fecha' },
                    { data: 'entidad' },
                    { data: 'concepto' },
                    { data: 'total_fmt', className: 'text-right' },
                    { data: 'pagado_fmt', className: 'text-right' },
                    { data: 'saldo_fmt', className: 'text-right' },
                    { data: 'vencimiento' },
                    { data: 'estado_badge' },
                    { data: 'acciones' }
                ],
                pageLength: 10,
                lengthMenu: [10, 25, 50],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json',
                    emptyTable: 'No hay movimientos manuales pendientes.',
                    zeroRecords: 'No hay movimientos manuales pendientes.'
                }
            });

            $('#formPagoComprobante').on('submit', function (e) {
                e.preventDefault();
                const id = $('#pc_comprobante_id').val();
                $.ajax({
                    url: urlPagoComprobanteBase + '/' + id + '/pago',
                    method: 'POST',
                    data: $(this).serialize(),
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                }).done(function (resp) {
                    if (resp.success) {
                        $('#modalPagoComprobante').modal('hide');
                        Swal.fire({ title: 'Listo', text: resp.message, icon: 'success', timer: 1200, showConfirmButton: false });
                        recargarTablas();
                    }
                }).fail(function (xhr) {
                    const r = xhr.responseJSON || {};
                    let msg = r.message || 'No se pudo registrar el pago.';
                    if (r.errors) msg = Object.values(r.errors).flat().join(' ');
                    Swal.fire('Error', msg, 'error');
                });
            });

            $('#formPagoManual').on('submit', function (e) {
                e.preventDefault();
                const id = $('#pm_movimiento_id').val();
                $.ajax({
                    url: urlMovimientos + '/' + id + '/pagar',
                    method: 'POST',
                    data: $(this).serialize(),
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                }).done(function (resp) {
                    if (resp.success) {
                        $('#modalPagoManual').modal('hide');
                        Swal.fire({ title: 'Listo', text: resp.message, icon: 'success', timer: 1200, showConfirmButton: false });
                        recargarTablas();
                    }
                }).fail(function (xhr) {
                    const r = xhr.responseJSON || {};
                    let msg = r.message || 'No se pudo registrar el pago.';
                    if (r.errors) msg = Object.values(r.errors).flat().join(' ');
                    Swal.fire('Error', msg, 'error');
                });
            });
        });
    </script>
@stop
