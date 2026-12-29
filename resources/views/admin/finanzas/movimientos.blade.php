@extends('adminlte::page')

@section('title', 'Gastos e Ingresos')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-0"><i class="fas fa-exchange-alt"></i> Gastos e Ingresos</h1>
            <small class="text-muted">Movimientos manuales: servicios, personal, alquileres, compras menores y otros ingresos.</small>
        </div>
        <div class="mt-2 mt-md-0">
            <button class="btn btn-danger btn-sm" onclick="abrirNuevo('egreso')">
                <i class="fas fa-minus-circle"></i> Registrar gasto
            </button>
            <button class="btn btn-info btn-sm" onclick="abrirNuevo('ingreso')">
                <i class="fas fa-plus-circle"></i> Otro ingreso
            </button>
            <a href="{{ route('admin.finanzas') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Resumen
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>S/ {{ number_format($resumenManual['gastos'], 2) }}</h3>
                    <p>Gastos del periodo</p>
                </div>
                <div class="icon"><i class="fas fa-receipt"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>S/ {{ number_format($resumenManual['otros_ingresos'], 2) }}</h3>
                    <p>Otros ingresos del periodo</p>
                </div>
                <div class="icon"><i class="fas fa-plus-circle"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>S/ {{ number_format($resumenManual['pendiente_pagar'], 2) }}</h3>
                    <p>Pendiente por pagar</p>
                </div>
                <div class="icon"><i class="fas fa-clock"></i></div>
                <a href="{{ route('admin.finanzas.cuentas-por-pagar') }}" class="small-box-footer">Ver cuentas por pagar <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>S/ {{ number_format($resumenManual['pendiente_cobrar'], 2) }}</h3>
                    <p>Pendiente por cobrar</p>
                </div>
                <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                <a href="{{ route('admin.finanzas.cuentas-por-cobrar') }}" class="small-box-footer">Ver cuentas por cobrar <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body py-2">
            <form action="{{ route('admin.finanzas.movimientos') }}" method="GET" class="row align-items-end">
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Desde</label>
                    <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control form-control-sm" value="{{ $filtros['fecha_inicio'] }}">
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Hasta</label>
                    <input type="date" name="fecha_fin" id="fecha_fin" class="form-control form-control-sm" value="{{ $filtros['fecha_fin'] }}">
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Empresa</label>
                    <select name="empresa_id" id="empresa_id" class="form-control form-control-sm">
                        <option value="">Todas</option>
                        @foreach ($empresas as $emp)
                            <option value="{{ $emp->id }}" {{ (string) $filtros['empresa_id'] === (string) $emp->id ? 'selected' : '' }}>{{ $emp->empresa }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Tipo</label>
                    <select name="tipo" id="tipo" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        <option value="egreso" {{ $filtros['tipo'] === 'egreso' ? 'selected' : '' }}>Gastos</option>
                        <option value="ingreso" {{ $filtros['tipo'] === 'ingreso' ? 'selected' : '' }}>Ingresos</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Estado</label>
                    <select name="estado_pago" id="estado_pago" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        <option value="pendiente" {{ $filtros['estado_pago'] === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                        <option value="parcial" {{ $filtros['estado_pago'] === 'parcial' ? 'selected' : '' }}>Parcial</option>
                        <option value="pagado" {{ $filtros['estado_pago'] === 'pagado' ? 'selected' : '' }}>Pagado / Cobrado</option>
                        <option value="anulado" {{ $filtros['estado_pago'] === 'anulado' ? 'selected' : '' }}>Anulado</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Categoría</label>
                    <select name="categoria_id" id="categoria_id" class="form-control form-control-sm">
                        <option value="">Todas</option>
                        @foreach ($categorias as $cat)
                            <option value="{{ $cat->id }}" {{ (string) $filtros['categoria_id'] === (string) $cat->id ? 'selected' : '' }}>{{ $cat->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-10 col-md-9 col-sm-12 mb-2">
                    <label class="small text-muted mb-1">Buscar</label>
                    <input type="text" name="buscar" id="buscar" class="form-control form-control-sm" placeholder="Concepto, documento o entidad" value="{{ $filtros['buscar'] }}">
                </div>
                <div class="col-lg-2 col-md-3 col-sm-12 mb-2">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-outline card-danger">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list"></i> Movimientos manuales</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tablaMovimientos" class="table table-sm table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Empresa</th>
                            <th>Categoría</th>
                            <th>Concepto</th>
                            <th>Entidad</th>
                            <th class="text-right">Monto</th>
                            <th>Estado</th>
                            <th class="text-nowrap">Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal nuevo / editar movimiento --}}
    <div class="modal fade" id="modalMovimiento" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="formMovimiento">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Nuevo movimiento</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Tipo <span class="text-danger">*</span></label>
                                <select name="tipo" id="form_tipo" class="form-control form-control-sm" required>
                                    <option value="egreso">Gasto (egreso)</option>
                                    <option value="ingreso">Ingreso (otro ingreso)</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Fecha <span class="text-danger">*</span></label>
                                <input type="date" name="fecha" id="form_fecha" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Empresa <span class="text-danger">*</span></label>
                                <select name="empresa_id" id="form_empresa_id" class="form-control form-control-sm" required>
                                    <option value="">Seleccionar</option>
                                    @foreach ($empresas as $emp)
                                        <option value="{{ $emp->id }}">{{ $emp->empresa }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Categoría <span class="text-danger">*</span></label>
                                <select name="categoria_id" id="form_categoria_id" class="form-control form-control-sm select-categoria" required></select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Concepto <span class="text-danger">*</span></label>
                                <input type="text" name="concepto" id="form_concepto" class="form-control form-control-sm" maxlength="255" required placeholder="Ej: Luz del local, sueldo, alquiler...">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Monto (S/) <span class="text-danger">*</span></label>
                                <input type="number" name="monto" id="form_monto" class="form-control form-control-sm" step="0.01" min="0.01" required>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Estado <span class="text-danger">*</span></label>
                                <select name="estado_pago" id="form_estado_pago" class="form-control form-control-sm" required>
                                    <option value="pagado">Pagado / Cobrado</option>
                                    <option value="pendiente">Pendiente</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group" id="camposMetodo">
                                <label>Método de pago</label>
                                <select name="metodo_pago" id="form_metodo_pago" class="form-control form-control-sm">
                                    <option value="efectivo">Efectivo</option>
                                    <option value="transferencia">Transferencia</option>
                                    <option value="tarjeta">Tarjeta</option>
                                    <option value="yape">Yape</option>
                                    <option value="plin">Plin</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="deposito">Depósito</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group" id="camposVencimiento" style="display:none;">
                                <label>Vencimiento</label>
                                <input type="date" name="fecha_vencimiento" id="form_fecha_vencimiento" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6 form-group">
                                <label id="labelEntidad">Entidad (opcional)</label>
                                <select name="entidad_id" id="form_entidad_id" class="form-control form-control-sm">
                                    <option value="">Sin entidad</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Nro. documento / recibo (opcional)</label>
                                <input type="text" name="numero_documento" id="form_numero_documento" class="form-control form-control-sm" maxlength="50">
                            </div>
                            <div class="col-md-12 form-group mb-0">
                                <label>Observaciones (opcional)</label>
                                <textarea name="observaciones" id="form_observaciones" class="form-control form-control-sm" rows="2" maxlength="500"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal registrar pago / cobro de movimiento manual --}}
    <div class="modal fade" id="modalPago" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <form id="formPago">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title">Registrar pago / cobro</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="pago_movimiento_id">
                        <p class="small text-muted mb-2" id="pago_info"></p>
                        <div class="form-group">
                            <label class="small mb-1">Monto</label>
                            <input type="number" name="monto_pago" id="monto_pago" class="form-control form-control-sm" step="0.01" min="0.01" required>
                        </div>
                        <div class="form-group">
                            <label class="small mb-1">Fecha de pago</label>
                            <input type="date" name="fecha_pago" id="fecha_pago" class="form-control form-control-sm" required>
                        </div>
                        <div class="form-group mb-0">
                            <label class="small mb-1">Método</label>
                            <select name="metodo_pago" id="metodo_pago_modal" class="form-control form-control-sm" required>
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
        const categoriasData = @json($categorias->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->nombre, 'tipo' => $c->tipo])->values());
        const urlMovimientos = @json(route('admin.finanzas.movimientos'));
        const urlEntidades = @json(route('admin.finanzas.entidades'));
        const nuevoTipo = @json($nuevoTipo);

        let tabla;
        let movimientoEditandoId = null;

        const fmt = v => 'S/ ' + Number(v || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function hoyISO() {
            const d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }

        function cargarCategorias(tipo, seleccionada) {
            const select = $('#form_categoria_id').empty();
            select.append('<option value="">Seleccionar categoría</option>');
            categoriasData.filter(c => c.tipo === tipo).forEach(c => {
                select.append(`<option value="${c.id}">${esc(c.nombre)}</option>`);
            });
            if (seleccionada) select.val(String(seleccionada));
        }

        function cargarEntidades(tipo, seleccionada) {
            const select = $('#form_entidad_id').empty().append('<option value="">Sin entidad</option>');
            $('#labelEntidad').text(tipo === 'ingreso' ? 'Cliente (opcional)' : 'Proveedor (opcional)');
            if (!tipo) return;
            $.getJSON(urlEntidades, { tipo: tipo === 'ingreso' ? 'cliente' : 'proveedor' }, function (data) {
                data.forEach(e => select.append(`<option value="${e.id}">${esc(e.text)}</option>`));
                if (seleccionada) select.val(String(seleccionada));
            });
        }

        function toggleCamposPago() {
            const pagado = $('#form_estado_pago').val() === 'pagado';
            $('#camposMetodo').toggle(pagado);
            $('#camposVencimiento').toggle(!pagado);
        }

        function abrirNuevo(tipo) {
            movimientoEditandoId = null;
            $('#modalMovimiento .modal-title').text('Nuevo movimiento');
            $('#formMovimiento')[0].reset();
            $('#form_fecha').val(hoyISO());
            $('#form_tipo').val(tipo || 'egreso');
            cargarCategorias($('#form_tipo').val());
            cargarEntidades($('#form_tipo').val());
            toggleCamposPago();
            $('#modalMovimiento').modal('show');
        }

        function guardarMovimiento(e) {
            e.preventDefault();
            const formData = new FormData(this);
            let url = urlMovimientos;
            if (movimientoEditandoId) {
                url = urlMovimientos + '/' + movimientoEditandoId;
                formData.append('_method', 'PUT');
            }

            $.ajax({
                url: url,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            }).done(function (resp) {
                if (resp.success) {
                    $('#modalMovimiento').modal('hide');
                    Swal.fire({ title: 'Listo', text: resp.message, icon: 'success', timer: 1200, showConfirmButton: false })
                        .then(() => window.location.reload());
                }
            }).fail(function (xhr) {
                const r = xhr.responseJSON || {};
                let msg = r.message || 'No se pudo guardar el movimiento.';
                if (r.errors) msg = Object.values(r.errors).flat().join(' ');
                Swal.fire('Error', msg, 'error');
            });
        }

        function verDetalle(id) {
            $.getJSON(urlMovimientos + '/' + id, function (m) {
                const html = `
                    <div class="text-left small">
                        <p class="mb-1"><strong>Empresa:</strong> ${esc(m.empresa || '-')}</p>
                        <p class="mb-1"><strong>Fecha:</strong> ${esc(m.fecha || '-')} · <strong>Tipo:</strong> ${esc(m.tipo)}</p>
                        <p class="mb-1"><strong>Categoría:</strong> ${esc(m.categoria || '-')}</p>
                        <p class="mb-1"><strong>Concepto:</strong> ${esc(m.concepto || '-')}</p>
                        <p class="mb-1"><strong>Entidad:</strong> ${esc(m.entidad || '-')}</p>
                        <p class="mb-1"><strong>Monto:</strong> ${fmt(m.monto)}</p>
                        <p class="mb-1"><strong>Pagado/Cobrado:</strong> ${fmt(m.monto_pagado)} · <strong>Pendiente:</strong> ${fmt(m.monto_pendiente)}</p>
                        <p class="mb-1"><strong>Estado:</strong> ${esc(m.estado_pago)} · <strong>Vencimiento:</strong> ${esc(m.fecha_vencimiento || '-')}</p>
                        <p class="mb-1"><strong>Método:</strong> ${esc(m.metodo_pago || '-')} · <strong>Fecha pago:</strong> ${esc(m.fecha_pago || '-')}</p>
                        <p class="mb-1"><strong>Documento:</strong> ${esc(m.numero_documento || '-')}</p>
                        <p class="mb-0"><strong>Observaciones:</strong> ${esc(m.observaciones || '-')}</p>
                    </div>`;
                Swal.fire({ title: 'Movimiento #' + m.id, html: html, width: 560, confirmButtonText: 'Cerrar' });
            });
        }

        function editarMovimiento(id) {
            $.getJSON(urlMovimientos + '/' + id, function (m) {
                if (!m.editable) {
                    Swal.fire('Información', 'Este movimiento no se puede editar en su estado actual.', 'info');
                    return;
                }
                movimientoEditandoId = id;
                $('#modalMovimiento .modal-title').text('Editar movimiento #' + id);
                $('#formMovimiento')[0].reset();
                $('#form_tipo').val(m.tipo);
                $('#form_fecha').val(m.fecha);
                $('#form_empresa_id').val(m.empresa_id);
                $('#form_concepto').val(m.concepto);
                $('#form_monto').val(m.monto);
                $('#form_estado_pago').val(m.estado_pago === 'pagado' ? 'pagado' : 'pendiente');
                $('#form_metodo_pago').val(m.metodo_pago || 'efectivo');
                $('#form_fecha_vencimiento').val(m.fecha_vencimiento || '');
                $('#form_numero_documento').val(m.numero_documento || '');
                $('#form_observaciones').val(m.observaciones || '');
                cargarCategorias(m.tipo, m.categoria_id);
                cargarEntidades(m.tipo, m.entidad_id);
                toggleCamposPago();
                $('#modalMovimiento').modal('show');
            });
        }

        function abrirPago(id) {
            $.getJSON(urlMovimientos + '/' + id, function (m) {
                $('#pago_movimiento_id').val(m.id);
                $('#pago_info').text(`${m.tipo === 'ingreso' ? 'Cobro' : 'Pago'} de "${m.concepto}" · Saldo pendiente: ${fmt(m.monto_pendiente)}`);
                $('#monto_pago').val(Number(m.monto_pendiente).toFixed(2)).attr('max', Number(m.monto_pendiente).toFixed(2));
                $('#fecha_pago').val(hoyISO());
                $('#metodo_pago_modal').val(m.metodo_pago || 'efectivo');
                $('#modalPago').modal('show');
            });
        }

        function confirmarPago(e) {
            e.preventDefault();
            const id = $('#pago_movimiento_id').val();
            $.ajax({
                url: urlMovimientos + '/' + id + '/pagar',
                method: 'POST',
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            }).done(function (resp) {
                if (resp.success) {
                    $('#modalPago').modal('hide');
                    Swal.fire({ title: 'Listo', text: resp.message, icon: 'success', timer: 1200, showConfirmButton: false })
                        .then(() => window.location.reload());
                }
            }).fail(function (xhr) {
                const r = xhr.responseJSON || {};
                let msg = r.message || 'No se pudo registrar el pago.';
                if (r.errors) msg = Object.values(r.errors).flat().join(' ');
                Swal.fire('Error', msg, 'error');
            });
        }

        function anularMovimiento(id) {
            Swal.fire({
                title: '¿Anular movimiento?',
                text: 'El movimiento quedará anulado y dejará de contar en los reportes.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, anular',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: urlMovimientos + '/' + id + '/anular',
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                }).done(function (resp) {
                    if (resp.success) {
                        Swal.fire({ title: 'Anulado', text: resp.message, icon: 'success', timer: 1200, showConfirmButton: false })
                            .then(() => window.location.reload());
                    }
                }).fail(function (xhr) {
                    Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo anular.', 'error');
                });
            });
        }

        $(function () {
            tabla = $('#tablaMovimientos').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: urlMovimientos,
                    type: 'GET',
                    data: function (d) {
                        d.fecha_inicio = $('#fecha_inicio').val();
                        d.fecha_fin = $('#fecha_fin').val();
                        d.empresa_id = $('#empresa_id').val();
                        d.tipo = $('#tipo').val();
                        d.estado_pago = $('#estado_pago').val();
                        d.categoria_id = $('#categoria_id').val();
                        d.buscar = $('#buscar').val();
                    }
                },
                columns: [
                    { data: 'fecha', name: 'movimientos_financieros.fecha' },
                    { data: 'tipo_badge', name: 'tipo_badge', orderable: false },
                    { data: 'empresa_nombre', name: 'empresa_nombre', orderable: false },
                    { data: 'categoria_nombre', name: 'categoria_nombre', orderable: false },
                    { data: 'concepto', name: 'movimientos_financieros.concepto' },
                    { data: 'entidad', name: 'entidad', orderable: false },
                    { data: 'monto_formateado', name: 'movimientos_financieros.monto', className: 'text-right' },
                    { data: 'estado_badge', name: 'estado_badge', orderable: false },
                    { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-nowrap' }
                ],
                order: [[0, 'desc']],
                pageLength: 15,
                lengthMenu: [10, 15, 25, 50, 100],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json',
                    emptyTable: 'No hay gastos ni ingresos manuales en el rango seleccionado.',
                    zeroRecords: 'No se encontraron resultados.'
                }
            });

            $('#form_tipo').on('change', function () {
                cargarCategorias($(this).val());
                cargarEntidades($(this).val());
            });
            $('#form_estado_pago').on('change', toggleCamposPago);
            $('#formMovimiento').on('submit', guardarMovimiento);
            $('#formPago').on('submit', confirmarPago);

            if (nuevoTipo) {
                abrirNuevo(nuevoTipo);
            }
        });
    </script>
@stop
