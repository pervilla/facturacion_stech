@extends('adminlte::page')

@section('title', 'Cuentas por Pagar')

@section('content_header')
    <div class="row">
        <div class="col-sm-6">
            <h1><i class="fas fa-file-invoice-dollar"></i> Cuentas por Pagar</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Inicio</a></li>
                <li class="breadcrumb-item"><a href="/admin/finanzas">Finanzas</a></li>
                <li class="breadcrumb-item active">Cuentas por Pagar</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
<!-- Resumen de Cuentas por Pagar -->
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3 id="totalPendiente">S/ 0.00</h3>
                <p>Total Pendiente</p>
            </div>
            <div class="icon">
                <i class="fas fa-clock"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3 id="totalVencido">S/ 0.00</h3>
                <p>Total Vencido</p>
            </div>
            <div class="icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3 id="totalProximoVencer">S/ 0.00</h3>
                <p>Vence en 7 días</p>
            </div>
            <div class="icon">
                <i class="fas fa-calendar-alt"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3 id="totalPagadoMes">S/ 0.00</h3>
                <p>Pagado Este Mes</p>
            </div>
            <div class="icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
    </div>
</div>

<!-- Filtros y Tabla -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list"></i> Lista de Cuentas por Pagar
                </h3>
                <div class="card-tools">
                    <button class="btn btn-success btn-sm" onclick="pagarMasivo()">
                        <i class="fas fa-check-double"></i> Pago Masivo
                    </button>
                </div>
            </div>
            <div class="card-body">
                <!-- Filtros -->
                <div class="row mb-3">
                    <div class="col-md-2">
                        <select class="form-control" id="filtroEstado">
                            <option value="">Todos los estados</option>
                            <option value="pendiente" selected>Pendiente</option>
                            <option value="parcial">Parcial</option>
                            <option value="vencido">Vencido</option>
                            <option value="pagado">Pagado</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-control" id="filtroProveedor">
                            <option value="">Todos los proveedores</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="date" class="form-control" id="fechaVenceDesde" placeholder="Vence desde">
                    </div>
                    <div class="col-md-2">
                        <input type="date" class="form-control" id="fechaVenceHasta" placeholder="Vence hasta">
                    </div>
                    <div class="col-md-2">
                        <input type="number" class="form-control" id="montoMinimo" placeholder="Monto mínimo" step="0.01">
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-primary" onclick="aplicarFiltros()">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>

                <!-- Tabla -->
                <div class="table-responsive">
                    <table id="tablaCuentasPorPagar" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>
                                    <input type="checkbox" id="selectAll">
                                </th>
                                <th>Fecha</th>
                                <th>Proveedor</th>
                                <th>Concepto</th>
                                <th>Documento</th>
                                <th>Vencimiento</th>
                                <th>Monto Total</th>
                                <th>Monto Pendiente</th>
                                <th>Estado</th>
                                <th>Días</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para Pago Individual -->
<div class="modal fade" id="modalPago" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success">
                <h4 class="modal-title">
                    <i class="fas fa-money-bill-wave"></i> Registrar Pago
                </h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="formPago">
                <div class="modal-body">
                    <input type="hidden" id="movimiento_id" name="movimiento_id">
                    
                    <div class="alert alert-info">
                        <strong>Proveedor:</strong> <span id="proveedorNombre"></span><br>
                        <strong>Concepto:</strong> <span id="conceptoPago"></span><br>
                        <strong>Monto Pendiente:</strong> S/ <span id="montoPendiente"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_pago">Fecha de Pago *</label>
                        <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" required>
                    </div>

                    <div class="form-group">
                        <label for="metodo_pago">Método de Pago *</label>
                        <select class="form-control" id="metodo_pago" name="metodo_pago" required>
                            <option value="">Seleccionar método</option>
                            <option value="efectivo">Efectivo</option>
                            <option value="transferencia">Transferencia Bancaria</option>
                            <option value="cheque">Cheque</option>
                            <option value="tarjeta">Tarjeta de Crédito</option>
                            <option value="deposito">Depósito Bancario</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="monto_pago">Monto del Pago *</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">S/</span>
                            </div>
                            <input type="number" class="form-control" id="monto_pago" name="monto_pago" step="0.01" min="0.01" required>
                        </div>
                        <small class="form-text text-muted">
                            <a href="#" onclick="pagoCompleto()">Pagar monto completo</a>
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="numero_operacion">Número de Operación</label>
                        <input type="text" class="form-control" id="numero_operacion" name="numero_operacion" placeholder="Número de transferencia, cheque, etc.">
                    </div>

                    <div class="form-group">
                        <label for="observaciones_pago">Observaciones</label>
                        <textarea class="form-control" id="observaciones_pago" name="observaciones" rows="2" placeholder="Observaciones adicionales del pago"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Registrar Pago
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para Pago Masivo -->
<div class="modal fade" id="modalPagoMasivo" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h4 class="modal-title">
                    <i class="fas fa-check-double"></i> Pago Masivo
                </h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    Seleccione las cuentas que desea pagar marcando las casillas en la tabla.
                </div>
                
                <div id="cuentasSeleccionadas">
                    <!-- Se llenará dinámicamente -->
                </div>

                <form id="formPagoMasivo">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fecha_pago_masivo">Fecha de Pago *</label>
                                <input type="date" class="form-control" id="fecha_pago_masivo" name="fecha_pago" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="metodo_pago_masivo">Método de Pago *</label>
                                <select class="form-control" id="metodo_pago_masivo" name="metodo_pago" required>
                                    <option value="">Seleccionar método</option>
                                    <option value="transferencia">Transferencia Bancaria</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="efectivo">Efectivo</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="observaciones_masivo">Observaciones</label>
                        <textarea class="form-control" id="observaciones_masivo" name="observaciones" rows="2" placeholder="Observaciones para todos los pagos"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="confirmarPagoMasivo()">
                    <i class="fas fa-check-double"></i> Procesar Pagos
                </button>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
<style>
.table th, .table td {
    vertical-align: middle;
}
.badge-vencido {
    background-color: #dc3545;
}
.badge-proximo-vencer {
    background-color: #ffc107;
    color: #212529;
}
.badge-pendiente {
    background-color: #17a2b8;
}
</style>
@stop

@section('js')
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let tabla;
let montoPendienteActual = 0;

$(document).ready(function() {
    // Configurar fechas por defecto
    $('#fecha_pago').val(new Date().toISOString().split('T')[0]);
    $('#fecha_pago_masivo').val(new Date().toISOString().split('T')[0]);

    // Inicializar DataTable
    tabla = $('#tablaCuentasPorPagar').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/admin/finanzas/movimientos',
            data: function(d) {
                d.tipo = 'egreso';
                d.estado_pago = $('#filtroEstado').val() || 'pendiente,parcial,vencido';
                d.proveedor_id = $('#filtroProveedor').val();
                d.fecha_vence_desde = $('#fechaVenceDesde').val();
                d.fecha_vence_hasta = $('#fechaVenceHasta').val();
                d.monto_minimo = $('#montoMinimo').val();
            }
        },
        columns: [
            {
                data: 'id',
                orderable: false,
                searchable: false,
                render: function(data) {
                    return `<input type="checkbox" class="select-cuenta" value="${data}">`;
                }
            },
            {data: 'fecha', name: 'fecha'},
            {data: 'entidad', name: 'entidad'},
            {data: 'concepto', name: 'concepto'},
            {data: 'numero_documento', name: 'numero_documento'},
            {
                data: 'fecha_vencimiento',
                name: 'fecha_vencimiento',
                render: function(data, type, row) {
                    if (!data) return '-';
                    
                    const hoy = new Date();
                    const vencimiento = new Date(data);
                    const diffTime = vencimiento - hoy;
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                    
                    let clase = 'badge-pendiente';
                    if (diffDays < 0) clase = 'badge-vencido';
                    else if (diffDays <= 7) clase = 'badge-proximo-vencer';
                    
                    return `<span class="badge ${clase}">${new Date(data).toLocaleDateString()}</span>`;
                }
            },
            {
                data: 'monto',
                name: 'monto',
                render: function(data) {
                    return 'S/ ' + parseFloat(data).toLocaleString('es-PE', {minimumFractionDigits: 2});
                }
            },
            {
                data: 'monto_pendiente',
                name: 'monto_pendiente',
                render: function(data) {
                    return 'S/ ' + parseFloat(data).toLocaleString('es-PE', {minimumFractionDigits: 2});
                }
            },
            {data: 'estado_badge', name: 'estado_pago'},
            {
                data: 'fecha_vencimiento',
                orderable: false,
                searchable: false,
                render: function(data) {
                    if (!data) return '-';
                    
                    const hoy = new Date();
                    const vencimiento = new Date(data);
                    const diffTime = vencimiento - hoy;
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                    
                    if (diffDays < 0) {
                        return `<span class="text-danger">${Math.abs(diffDays)} días vencido</span>`;
                    } else if (diffDays === 0) {
                        return '<span class="text-warning">Vence hoy</span>';
                    } else {
                        return `${diffDays} días`;
                    }
                }
            },
            {
                data: 'id',
                orderable: false,
                searchable: false,
                render: function(data, type, row) {
                    return `
                        <button class="btn btn-success btn-sm" onclick="abrirModalPago(${data}, '${row.entidad}', '${row.concepto}', ${row.monto_pendiente})" title="Pagar">
                            <i class="fas fa-money-bill-wave"></i>
                        </button>
                        <button class="btn btn-info btn-sm ml-1" onclick="verDetalle(${data})" title="Ver detalle">
                            <i class="fas fa-eye"></i>
                        </button>
                    `;
                }
            }
        ],
        order: [[5, 'asc']], // Ordenar por fecha de vencimiento
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
        },
        drawCallback: function() {
            actualizarResumen();
        }
    });

    // Eventos
    $('#formPago').submit(procesarPago);
    $('#selectAll').change(function() {
        $('.select-cuenta').prop('checked', this.checked);
    });

    // Cargar proveedores para filtro
    cargarProveedores();
    
    // Actualizar resumen inicial
    actualizarResumen();
});

function aplicarFiltros() {
    tabla.ajax.reload();
}

function cargarProveedores() {
    $.get('/admin/finanzas/entidades?tipo=proveedor', function(data) {
        const select = $('#filtroProveedor');
        select.empty().append('<option value="">Todos los proveedores</option>');
        data.forEach(function(proveedor) {
            select.append(`<option value="${proveedor.id}">${proveedor.razon_social}</option>`);
        });
    });
}

function abrirModalPago(id, proveedor, concepto, montoPendiente) {
    $('#movimiento_id').val(id);
    $('#proveedorNombre').text(proveedor);
    $('#conceptoPago').text(concepto);
    $('#montoPendiente').text(parseFloat(montoPendiente).toLocaleString('es-PE', {minimumFractionDigits: 2}));
    $('#monto_pago').val(montoPendiente);
    montoPendienteActual = montoPendiente;
    $('#modalPago').modal('show');
}

function pagoCompleto() {
    $('#monto_pago').val(montoPendienteActual);
}

function procesarPago(e) {
    e.preventDefault();
    
    const id = $('#movimiento_id').val();
    const formData = new FormData(this);
    
    $.ajax({
        url: `/admin/finanzas/movimientos/${id}/pagar`,
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                $('#modalPago').modal('hide');
                tabla.ajax.reload();
                actualizarResumen();
                Swal.fire('Éxito', response.message, 'success');
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            Swal.fire('Error', response.message || 'Error al registrar pago', 'error');
        }
    });
}

function pagarMasivo() {
    const seleccionados = $('.select-cuenta:checked');
    if (seleccionados.length === 0) {
        Swal.fire('Atención', 'Debe seleccionar al menos una cuenta para pagar', 'warning');
        return;
    }
    
    // Mostrar cuentas seleccionadas
    let html = '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Proveedor</th><th>Concepto</th><th>Monto</th></tr></thead><tbody>';
    let total = 0;
    
    seleccionados.each(function() {
        const row = tabla.row($(this).closest('tr')).data();
        html += `<tr><td>${row.entidad}</td><td>${row.concepto}</td><td>S/ ${parseFloat(row.monto_pendiente).toLocaleString('es-PE', {minimumFractionDigits: 2})}</td></tr>`;
        total += parseFloat(row.monto_pendiente);
    });
    
    html += `</tbody><tfoot><tr><th colspan="2">Total:</th><th>S/ ${total.toLocaleString('es-PE', {minimumFractionDigits: 2})}</th></tr></tfoot></table></div>`;
    
    $('#cuentasSeleccionadas').html(html);
    $('#modalPagoMasivo').modal('show');
}

function confirmarPagoMasivo() {
    const seleccionados = $('.select-cuenta:checked');
    const ids = [];
    
    seleccionados.each(function() {
        ids.push($(this).val());
    });
    
    const formData = {
        movimiento_ids: ids,
        fecha_pago: $('#fecha_pago_masivo').val(),
        metodo_pago: $('#metodo_pago_masivo').val(),
        observaciones: $('#observaciones_masivo').val()
    };
    
    $.ajax({
        url: '/admin/finanzas/pago-masivo',
        method: 'POST',
        data: formData,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                $('#modalPagoMasivo').modal('hide');
                tabla.ajax.reload();
                actualizarResumen();
                Swal.fire('Éxito', `${response.pagos_procesados} pagos procesados exitosamente`, 'success');
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            Swal.fire('Error', response.message || 'Error al procesar pagos masivos', 'error');
        }
    });
}

function actualizarResumen() {
    $.get('/admin/finanzas/resumen-cuentas', { tipo: 'egreso' }, function(r) {
        const fmt = function(v) { return 'S/ ' + Number(v || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
        $('#totalPendiente').text(fmt(r.total_pendiente));
        $('#totalVencido').text(fmt(r.total_vencido));
        $('#totalProximoVencer').text(fmt(r.total_proximo));
        $('#totalPagadoMes').text(fmt(r.total_pagado_mes));
    });
}

function verDetalle(id) {
    $.get(`/admin/finanzas/movimientos/${id}`, function(m) {
        const html = `<div class="text-left">
            <p><strong>Empresa:</strong> ${m.empresa || '-'}</p>
            <p><strong>Fecha:</strong> ${m.fecha || '-'}</p>
            <p><strong>Proveedor:</strong> ${m.entidad || '-'}</p>
            <p><strong>Concepto:</strong> ${m.concepto || '-'}</p>
            <p><strong>Monto:</strong> S/ ${Number(m.monto || 0).toFixed(2)}</p>
            <p><strong>Pagado:</strong> S/ ${Number(m.monto_pagado || 0).toFixed(2)} — <strong>Pendiente:</strong> S/ ${Number(m.monto_pendiente || 0).toFixed(2)}</p>
            <p><strong>Estado:</strong> ${m.estado_pago}</p>
            <p><strong>Vencimiento:</strong> ${m.fecha_vencimiento || '-'}</p>
            <p><strong>Documento:</strong> ${m.numero_documento || '-'}</p>
            <p><strong>Observaciones:</strong> ${m.observaciones || '-'}</p>
        </div>`;
        Swal.fire({ title: 'Detalle #' + m.id, html: html, width: 600, confirmButtonText: 'Cerrar' });
    });
}
</script>
@stop
