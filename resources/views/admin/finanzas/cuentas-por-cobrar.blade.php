@extends('adminlte::page')

@section('title', 'Cuentas por Cobrar')

@section('content_header')
    <div class="row">
        <div class="col-sm-6">
            <h1><i class="fas fa-hand-holding-usd"></i> Cuentas por Cobrar</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Inicio</a></li>
                <li class="breadcrumb-item"><a href="/admin/finanzas">Finanzas</a></li>
                <li class="breadcrumb-item active">Cuentas por Cobrar</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
<!-- Resumen de Cuentas por Cobrar -->
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3 id="totalPorCobrar">S/ 0.00</h3>
                <p>Total por Cobrar</p>
            </div>
            <div class="icon">
                <i class="fas fa-hand-holding-usd"></i>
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
        <div class="small-box bg-warning">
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
                <h3 id="totalCobradoMes">S/ 0.00</h3>
                <p>Cobrado Este Mes</p>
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
                    <i class="fas fa-list"></i> Lista de Cuentas por Cobrar
                </h3>
                <div class="card-tools">
                    <button class="btn btn-success btn-sm" onclick="cobroMasivo()">
                        <i class="fas fa-check-double"></i> Cobro Masivo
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
                            <option value="pagado">Cobrado</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-control" id="filtroCliente">
                            <option value="">Todos los clientes</option>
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
                    <table id="tablaCuentasPorCobrar" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>
                                    <input type="checkbox" id="selectAll">
                                </th>
                                <th>Fecha</th>
                                <th>Cliente</th>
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

<!-- Modal para Cobro Individual -->
<div class="modal fade" id="modalCobro" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success">
                <h4 class="modal-title">
                    <i class="fas fa-hand-holding-usd"></i> Registrar Cobro
                </h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="formCobro">
                <div class="modal-body">
                    <input type="hidden" id="movimiento_id" name="movimiento_id">
                    
                    <div class="alert alert-info">
                        <strong>Cliente:</strong> <span id="clienteNombre"></span><br>
                        <strong>Concepto:</strong> <span id="conceptoCobro"></span><br>
                        <strong>Monto Pendiente:</strong> S/ <span id="montoPendiente"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_cobro">Fecha de Cobro *</label>
                        <input type="date" class="form-control" id="fecha_cobro" name="fecha_pago" required>
                    </div>

                    <div class="form-group">
                        <label for="metodo_cobro">Método de Cobro *</label>
                        <select class="form-control" id="metodo_cobro" name="metodo_pago" required>
                            <option value="">Seleccionar método</option>
                            <option value="efectivo">Efectivo</option>
                            <option value="transferencia">Transferencia Bancaria</option>
                            <option value="tarjeta">Tarjeta de Crédito/Débito</option>
                            <option value="yape">Yape</option>
                            <option value="plin">Plin</option>
                            <option value="deposito">Depósito Bancario</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="monto_cobro">Monto del Cobro *</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">S/</span>
                            </div>
                            <input type="number" class="form-control" id="monto_cobro" name="monto_pago" step="0.01" min="0.01" required>
                        </div>
                        <small class="form-text text-muted">
                            <a href="#" onclick="cobroCompleto()">Cobrar monto completo</a>
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="numero_operacion_cobro">Número de Operación</label>
                        <input type="text" class="form-control" id="numero_operacion_cobro" name="numero_operacion" placeholder="Número de transferencia, operación, etc.">
                    </div>

                    <div class="form-group">
                        <label for="observaciones_cobro">Observaciones</label>
                        <textarea class="form-control" id="observaciones_cobro" name="observaciones" rows="2" placeholder="Observaciones adicionales del cobro"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Registrar Cobro
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para Enviar Recordatorio -->
<div class="modal fade" id="modalRecordatorio" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h4 class="modal-title">
                    <i class="fas fa-envelope"></i> Enviar Recordatorio
                </h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="formRecordatorio">
                <div class="modal-body">
                    <input type="hidden" id="recordatorio_movimiento_id" name="movimiento_id">
                    
                    <div class="alert alert-info">
                        <strong>Cliente:</strong> <span id="recordatorioCliente"></span><br>
                        <strong>Monto:</strong> S/ <span id="recordatorioMonto"></span><br>
                        <strong>Vencimiento:</strong> <span id="recordatorioVencimiento"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="tipo_recordatorio">Tipo de Recordatorio *</label>
                        <select class="form-control" id="tipo_recordatorio" name="tipo" required>
                            <option value="">Seleccionar tipo</option>
                            <option value="email">Email</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="sms">SMS</option>
                            <option value="llamada">Llamada Telefónica</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mensaje_recordatorio">Mensaje</label>
                        <textarea class="form-control" id="mensaje_recordatorio" name="mensaje" rows="4" placeholder="Mensaje del recordatorio (opcional, se usará plantilla por defecto)"></textarea>
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="programar_recordatorio" name="programar">
                            <label class="custom-control-label" for="programar_recordatorio">Programar para envío posterior</label>
                        </div>
                    </div>

                    <div class="form-group" id="fecha_programada_group" style="display: none;">
                        <label for="fecha_programada">Fecha y Hora de Envío</label>
                        <input type="datetime-local" class="form-control" id="fecha_programada" name="fecha_programada">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-paper-plane"></i> Enviar Recordatorio
                    </button>
                </div>
            </form>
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
    $('#fecha_cobro').val(new Date().toISOString().split('T')[0]);

    // Inicializar DataTable
    tabla = $('#tablaCuentasPorCobrar').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/admin/finanzas/movimientos',
            data: function(d) {
                d.tipo = 'ingreso';
                d.estado_pago = $('#filtroEstado').val() || 'pendiente,parcial,vencido';
                d.cliente_id = $('#filtroCliente').val();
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
                        <button class="btn btn-success btn-sm" onclick="abrirModalCobro(${data}, '${row.entidad}', '${row.concepto}', ${row.monto_pendiente})" title="Cobrar">
                            <i class="fas fa-hand-holding-usd"></i>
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
    $('#formCobro').submit(procesarCobro);
    $('#formRecordatorio').submit(enviarRecordatorio);
    $('#selectAll').change(function() {
        $('.select-cuenta').prop('checked', this.checked);
    });
    $('#programar_recordatorio').change(function() {
        $('#fecha_programada_group').toggle(this.checked);
    });

    // Cargar clientes para filtro
    cargarClientes();
    
    // Actualizar resumen inicial
    actualizarResumen();
});

function aplicarFiltros() {
    tabla.ajax.reload();
}

function cargarClientes() {
    $.get('/admin/finanzas/entidades?tipo=cliente', function(data) {
        const select = $('#filtroCliente');
        select.empty().append('<option value="">Todos los clientes</option>');
        data.forEach(function(cliente) {
            select.append(`<option value="${cliente.id}">${cliente.razon_social}</option>`);
        });
    });
}

function abrirModalCobro(id, cliente, concepto, montoPendiente) {
    $('#movimiento_id').val(id);
    $('#clienteNombre').text(cliente);
    $('#conceptoCobro').text(concepto);
    $('#montoPendiente').text(parseFloat(montoPendiente).toLocaleString('es-PE', {minimumFractionDigits: 2}));
    $('#monto_cobro').val(montoPendiente);
    montoPendienteActual = montoPendiente;
    $('#modalCobro').modal('show');
}

function cobroCompleto() {
    $('#monto_cobro').val(montoPendienteActual);
}

function procesarCobro(e) {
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
                $('#modalCobro').modal('hide');
                tabla.ajax.reload();
                actualizarResumen();
                Swal.fire('Éxito', response.message, 'success');
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            Swal.fire('Error', response.message || 'Error al registrar cobro', 'error');
        }
    });
}

function abrirModalRecordatorio(id, cliente, monto, vencimiento) {
    $('#recordatorio_movimiento_id').val(id);
    $('#recordatorioCliente').text(cliente);
    $('#recordatorioMonto').text(parseFloat(monto).toLocaleString('es-PE', {minimumFractionDigits: 2}));
    $('#recordatorioVencimiento').text(vencimiento ? new Date(vencimiento).toLocaleDateString() : 'Sin fecha');
    $('#modalRecordatorio').modal('show');
}

function enviarRecordatorio(e) {
    e.preventDefault();
    
    // Aquí implementarías la lógica para enviar recordatorios
    Swal.fire('Información', 'Funcionalidad de recordatorios en desarrollo', 'info');
    $('#modalRecordatorio').modal('hide');
}

function enviarRecordatorios() {
    const seleccionados = $('.select-cuenta:checked');
    if (seleccionados.length === 0) {
        Swal.fire('Atención', 'Debe seleccionar al menos una cuenta para enviar recordatorios', 'warning');
        return;
    }
    
    Swal.fire('Información', 'Funcionalidad de recordatorios masivos en desarrollo', 'info');
}

function cobroMasivo() {
    const seleccionados = $('.select-cuenta:checked');
    if (seleccionados.length === 0) {
        Swal.fire('Atención', 'Debe seleccionar al menos una cuenta para cobrar', 'warning');
        return;
    }

    const ids = [];
    seleccionados.each(function() { ids.push($(this).val()); });

    Swal.fire({
        title: '¿Registrar cobro masivo?',
        text: `Se marcarán ${ids.length} cuenta(s) como cobradas (efectivo, fecha de hoy).`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, cobrar',
        cancelButtonText: 'Cancelar'
    }).then(function(result) {
        if (!result.isConfirmed) return;
        const hoy = new Date().toISOString().split('T')[0];
        $.ajax({
            url: '/admin/finanzas/pago-masivo',
            method: 'POST',
            data: { movimiento_ids: ids, fecha_pago: hoy, metodo_pago: 'efectivo' },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response.success) {
                    tabla.ajax.reload();
                    actualizarResumen();
                    Swal.fire('Éxito', response.message, 'success');
                }
            },
            error: function(xhr) {
                const response = xhr.responseJSON || {};
                let msg = response.message || 'Error al procesar cobros masivos';
                if (response.errors) msg = Object.values(response.errors).flat().join(' ');
                Swal.fire('Error', msg, 'error');
            }
        });
    });
}

function actualizarResumen() {
    $.get('/admin/finanzas/resumen-cuentas', { tipo: 'ingreso' }, function(r) {
        const fmt = function(v) { return 'S/ ' + Number(v || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
        $('#totalPorCobrar').text(fmt(r.total_pendiente));
        $('#totalVencido').text(fmt(r.total_vencido));
        $('#totalProximoVencer').text(fmt(r.total_proximo));
        $('#totalCobradoMes').text(fmt(r.total_pagado_mes));
    });
}

function verDetalle(id) {
    $.get(`/admin/finanzas/movimientos/${id}`, function(m) {
        const html = `<div class="text-left">
            <p><strong>Empresa:</strong> ${m.empresa || '-'}</p>
            <p><strong>Fecha:</strong> ${m.fecha || '-'}</p>
            <p><strong>Cliente:</strong> ${m.entidad || '-'}</p>
            <p><strong>Concepto:</strong> ${m.concepto || '-'}</p>
            <p><strong>Monto:</strong> S/ ${Number(m.monto || 0).toFixed(2)}</p>
            <p><strong>Cobrado:</strong> S/ ${Number(m.monto_pagado || 0).toFixed(2)} — <strong>Pendiente:</strong> S/ ${Number(m.monto_pendiente || 0).toFixed(2)}</p>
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
