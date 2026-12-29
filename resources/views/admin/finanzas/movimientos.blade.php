@extends('adminlte::page')

@section('title', 'Movimientos Financieros')

@section('content_header')
    <div class="row">
        <div class="col-sm-6">
            <h1><i class="fas fa-exchange-alt"></i> Movimientos Financieros</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Inicio</a></li>
                <li class="breadcrumb-item"><a href="/admin/finanzas">Finanzas</a></li>
                <li class="breadcrumb-item active">Movimientos</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-list"></i> Lista de Movimientos
                    </h3>
                    <div class="card-tools">
                        <button class="btn btn-success btn-sm" onclick="nuevoMovimiento()">
                            <i class="fas fa-plus"></i> Nuevo Movimiento
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filtros -->
                    <div class="row mb-3">
                        <div class="col-md-2">
                            <select class="form-control" id="filtroTipo">
                                <option value="">Todos los tipos</option>
                                <option value="ingreso">Ingresos</option>
                                <option value="egreso">Egresos</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" id="filtroCategoria">
                                <option value="">Todas las categorías</option>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filtroEstado">
                                <option value="">Todos los estados</option>
                                <option value="pendiente">Pendiente</option>
                                <option value="pagado">Pagado</option>
                                <option value="parcial">Parcial</option>
                                <option value="vencido">Vencido</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filtroEmpresa">
                                <option value="">Todas las empresas</option>
                                @foreach ($empresas as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->empresa }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" id="fechaInicio" placeholder="Fecha inicio">
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" id="fechaFin" placeholder="Fecha fin">
                        </div>
                        <div class="col-md-1">
                            <button class="btn btn-primary" onclick="aplicarFiltros()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Tabla -->
                    <div class="table-responsive">
                        <table id="tablaMovimientos" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Categoría</th>
                                    <th>Concepto</th>
                                    <th>Entidad</th>
                                    <th>Monto</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para nuevo movimiento -->
    <div class="modal fade" id="modalMovimiento" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h4 class="modal-title">
                        <i class="fas fa-plus"></i> Nuevo Movimiento Financiero
                    </h4>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form id="formMovimiento">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="empresa_id">Empresa *</label>
                                    <select class="form-control select2" id="empresa_id" name="empresa_id" required>
                                        <option value="">Seleccionar empresa</option>
                                        @php $empresas = \App\Models\Empresa::all(); @endphp
                                        @foreach ($empresas as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->empresa }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="fecha">Fecha *</label>
                                    <input type="date" class="form-control" id="fecha" name="fecha" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tipo">Tipo *</label>
                                    <select class="form-control" id="tipo" name="tipo" required>
                                        <option value="">Seleccionar tipo</option>
                                        <option value="ingreso">Ingreso</option>
                                        <option value="egreso">Egreso</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="categoria_id">Categoría *</label>
                                    <select class="form-control" id="categoria_id" name="categoria_id" required disabled>
                                        <option value="">Seleccionar categoría</option>
                                        @foreach ($categorias as $cat)
                                            <option value="{{ $cat->id }}" data-tipo="{{ $cat->tipo }}"
                                                data-ref="{{ $cat->tipo_gasto_ref }}">
                                                {{ $cat->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="subcategoria_id">Subcategoría (Opcional)</label>
                                    <select class="form-control" id="subcategoria_id" name="subcategoria_id">
                                        <option value="">Seleccionar subcategoría</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="concepto">Concepto *</label>
                            <input type="text" class="form-control" id="concepto" name="concepto" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="monto">Monto *</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">S/</span>
                                        </div>
                                        <input type="number" class="form-control" id="monto" name="monto"
                                            step="0.01" min="0.01" required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="estado_pago">Estado de Pago *</label>
                                    <select class="form-control" id="estado_pago" name="estado_pago" required>
                                        <option value="pendiente">Pendiente</option>
                                        <option value="pagado">Pagado</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row" id="camposPago" style="display: none;">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="metodo_pago">Método de Pago</label>
                                    <select class="form-control" id="metodo_pago" name="metodo_pago">
                                        <option value="">Seleccionar método</option>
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
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="fecha_vencimiento">Fecha de Vencimiento</label>
                                    <input type="date" class="form-control" id="fecha_vencimiento"
                                        name="fecha_vencimiento">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="numero_documento">Número de Documento</label>
                                    <input type="text" class="form-control" id="numero_documento"
                                        name="numero_documento">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="entidad_id">Cliente/Proveedor</label>
                                    <select class="form-control" id="entidad_id" name="entidad_id">
                                        <option value="">Seleccionar entidad</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="observaciones">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Movimiento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para marcar como pagado -->
    <div class="modal fade" id="modalPago" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h4 class="modal-title">
                        <i class="fas fa-check"></i> Marcar como Pagado
                    </h4>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form id="formPago">
                    <div class="modal-body">
                        <input type="hidden" id="movimiento_id" name="movimiento_id">

                        <div class="form-group">
                            <label for="fecha_pago">Fecha de Pago</label>
                            <input type="date" class="form-control" id="fecha_pago" name="fecha_pago">
                        </div>

                        <div class="form-group">
                            <label for="metodo_pago_modal">Método de Pago *</label>
                            <select class="form-control" id="metodo_pago_modal" name="metodo_pago" required>
                                <option value="">Seleccionar método</option>
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="tarjeta">Tarjeta</option>
                                <option value="yape">Yape</option>
                                <option value="plin">Plin</option>
                                <option value="cheque">Cheque</option>
                                <option value="deposito">Depósito</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="monto_pago">Monto del Pago</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">S/</span>
                                </div>
                                <input type="number" class="form-control" id="monto_pago" name="monto_pago"
                                    step="0.01" min="0.01">
                            </div>
                            <small class="form-text text-muted">Dejar vacío para pago completo</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check"></i> Confirmar Pago
                        </button>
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
        let tabla;

        let allCatOptions; // Variable para clonar las opciones
        let movimientoEditandoId = null;

        $(document).ready(function() {
            // Guardar una copia de todas las opciones de categorías al cargar
            allCatOptions = $('#categoria_id').find('option').clone();

            // Inicializar DataTable
            tabla = $('#tablaMovimientos').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/admin/finanzas/movimientos',
                    data: function(d) {
                        d.tipo = $('#filtroTipo').val();
                        d.empresa_id = $('#filtroEmpresa').val();
                        d.categoria_id = $('#filtroCategoria').val();
                        d.estado_pago = $('#filtroEstado').val();
                        d.fecha_inicio = $('#fechaInicio').val();
                        d.fecha_fin = $('#fechaFin').val();
                    }
                },
                columns: [{
                        data: 'fecha',
                        name: 'fecha'
                    },
                    {
                        data: 'tipo',
                        name: 'tipo'
                    },
                    {
                        data: 'categoria_nombre',
                        name: 'categoria.nombre'
                    },
                    {
                        data: 'concepto',
                        name: 'concepto'
                    },
                    {
                        data: 'entidad',
                        name: 'entidad'
                    },
                    {
                        data: 'monto_formateado',
                        name: 'monto'
                    },
                    {
                        data: 'estado_badge',
                        name: 'estado_pago'
                    },
                    {
                        data: 'acciones',
                        name: 'acciones',
                        orderable: false,
                        searchable: false
                    }
                ],
                order: [
                    [0, 'desc']
                ],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
                }
            });

            // Configurar fecha por defecto
            $('#fecha').val(new Date().toISOString().split('T')[0]);
            $('#fecha_pago').val(new Date().toISOString().split('T')[0]);

            // Eventos
            $('#tipo').change(function() {
                cargarCategorias();
                cargarEntidades();
            });
            $('#categoria_id').change(cargarSubcategorias);
            $('#estado_pago').change(toggleCamposPago);

            // Formularios
            $('#formMovimiento').submit(guardarMovimiento);
            $('#formPago').submit(confirmarPago);
        });

        function aplicarFiltros() {
            tabla.ajax.reload();
        }

        function nuevoMovimiento() {
            movimientoEditandoId = null;
            $('#modalMovimiento .modal-title').text('Nuevo Movimiento');
            $('#formMovimiento')[0].reset();
            $('#fecha').val(new Date().toISOString().split('T')[0]);
            cargarCategorias();
            cargarEntidades();
            toggleCamposPago();
            $('#modalMovimiento').modal('show');
        }

        function cargarCategorias() {
            const tipo = $('#tipo').val();
            const categoriaSelect = $('#categoria_id');

            categoriaSelect.empty().append('<option value="">Seleccionar categoría</option>');

            if (tipo) {
                categoriaSelect.prop('disabled', false);
                allCatOptions.each(function() {
                    const catTipo = $(this).data('tipo');
                    if (catTipo === tipo || !catTipo) {
                        categoriaSelect.append($(this).clone());
                    }
                });
            } else {
                categoriaSelect.prop('disabled', true);
            }
        }

        function cargarSubcategorias(callback) {
            const categoriaId = $('#categoria_id').val();
            const subcategoriaSelect = $('#subcategoria_id');

            subcategoriaSelect.empty().append('<option value="">Seleccionar subcategoría</option>');

            if (categoriaId) {
                $.get(`/admin/finanzas/subcategorias/${categoriaId}`, function(data) {
                    data.forEach(function(sub) {
                        subcategoriaSelect.append(`<option value="${sub.id}">${sub.nombre}</option>`);
                    });
                    if (typeof callback === 'function') callback();
                });
            } else if (typeof callback === 'function') {
                callback();
            }
        }

        function cargarEntidades(callback) {
            const tipo = $('#tipo').val();
            const entidadSelect = $('#entidad_id');

            entidadSelect.empty().append('<option value="">Seleccionar entidad</option>');

            let tipoEntidad = '';
            if (tipo === 'ingreso') {
                tipoEntidad = 'cliente';
            } else if (tipo === 'egreso') {
                tipoEntidad = 'proveedor';
            }

            const params = tipoEntidad ? { tipo: tipoEntidad } : {};
            $.get('/admin/finanzas/entidades', params, function(data) {
                data.forEach(function(entidad) {
                    entidadSelect.append(`<option value="${entidad.id}">${entidad.text}</option>`);
                });
                if (typeof callback === 'function') callback();
            });
        }

        function toggleCamposPago() {
            const estado = $('#estado_pago').val();
            if (estado === 'pagado') {
                $('#camposPago').show();
                $('#metodo_pago').prop('required', true);
            } else {
                $('#camposPago').hide();
                $('#metodo_pago').prop('required', false);
            }
        }

        function guardarMovimiento(e) {
            e.preventDefault();

            const formData = new FormData(this);
            let url = '/admin/finanzas/movimientos';
            if (movimientoEditandoId) {
                url = `/admin/finanzas/movimientos/${movimientoEditandoId}`;
                formData.append('_method', 'PUT');
            }

            $.ajax({
                url: url,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success) {
                        $('#modalMovimiento').modal('hide');
                        movimientoEditandoId = null;
                        tabla.ajax.reload();
                        Swal.fire('Éxito', response.message, 'success');
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON || {};
                    let msg = response.message || 'Error al guardar movimiento';
                    if (response.errors) {
                        msg = Object.values(response.errors).flat().join(' ');
                    }
                    Swal.fire('Error', msg, 'error');
                }
            });
        }

        function marcarPagado(id) {
            $('#movimiento_id').val(id);
            $('#modalPago').modal('show');
        }

        function confirmarPago(e) {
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
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success) {
                        $('#modalPago').modal('hide');
                        $('#formPago')[0].reset();
                        tabla.ajax.reload();
                        Swal.fire('Éxito', response.message, 'success');
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON || {};
                    let msg = response.message || 'Error al registrar pago';
                    if (response.errors) {
                        msg = Object.values(response.errors).flat().join(' ');
                    }
                    Swal.fire('Error', msg, 'error');
                }
            });
        }

        function verDetalle(id) {
            $.get(`/admin/finanzas/movimientos/${id}`, function(m) {
                const html = `
                    <div class="text-left">
                        <p><strong>Empresa:</strong> ${m.empresa || '-'}</p>
                        <p><strong>Fecha:</strong> ${m.fecha || '-'}</p>
                        <p><strong>Tipo:</strong> ${m.tipo}</p>
                        <p><strong>Categoría:</strong> ${m.categoria || '-'}${m.subcategoria ? ' / ' + m.subcategoria : ''}</p>
                        <p><strong>Concepto:</strong> ${m.concepto || '-'}</p>
                        <p><strong>Entidad:</strong> ${m.entidad || '-'}</p>
                        <p><strong>Monto:</strong> S/ ${Number(m.monto || 0).toFixed(2)}</p>
                        <p><strong>Pagado:</strong> S/ ${Number(m.monto_pagado || 0).toFixed(2)} — <strong>Pendiente:</strong> S/ ${Number(m.monto_pendiente || 0).toFixed(2)}</p>
                        <p><strong>Estado:</strong> ${m.estado_pago}</p>
                        <p><strong>Vencimiento:</strong> ${m.fecha_vencimiento || '-'} — <strong>Fecha pago:</strong> ${m.fecha_pago || '-'}</p>
                        <p><strong>Método:</strong> ${m.metodo_pago || '-'}</p>
                        <p><strong>Documento:</strong> ${m.numero_documento || '-'}</p>
                        <p><strong>Observaciones:</strong> ${m.observaciones || '-'}</p>
                    </div>`;
                Swal.fire({ title: 'Detalle del movimiento #' + m.id, html: html, width: 600, confirmButtonText: 'Cerrar' });
            });
        }

        function editarMovimiento(id) {
            $.get(`/admin/finanzas/movimientos/${id}`, function(m) {
                if (!m.editable) {
                    Swal.fire('Información', 'Los movimientos generados automáticamente por comprobantes no se editan desde aquí.', 'info');
                    return;
                }

                movimientoEditandoId = id;
                $('#modalMovimiento .modal-title').text('Editar Movimiento #' + id);
                $('#formMovimiento')[0].reset();

                $('#empresa_id').val(m.empresa_id).trigger('change');
                $('#fecha').val(m.fecha);
                $('#tipo').val(m.tipo);
                cargarCategorias();
                $('#categoria_id').val(m.categoria_id);
                cargarSubcategorias(function() {
                    $('#subcategoria_id').val(m.subcategoria_id || '');
                });
                cargarEntidades(function() {
                    $('#entidad_id').val(m.entidad_id || '');
                });

                $('#concepto').val(m.concepto);
                $('#monto').val(m.monto);
                $('#estado_pago').val(m.estado_pago === 'pagado' ? 'pagado' : 'pendiente');
                $('#metodo_pago').val(m.metodo_pago || '');
                $('#fecha_vencimiento').val(m.fecha_vencimiento || '');
                $('#numero_documento').val(m.numero_documento || '');
                $('#observaciones').val(m.observaciones || '');
                toggleCamposPago();

                $('#modalMovimiento').modal('show');
            });
        }

    </script>
@stop
