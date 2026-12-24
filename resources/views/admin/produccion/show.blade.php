@extends('adminlte::page')

@section('title', 'Orden de Producción #' . $orden->id)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="mb-0">Orden de Producción #{{ $orden->id }}</h1>
            <small class="text-muted">Gestión de Producción</small>
        </div>
        <a href="{{ route('admin.produccion.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
@stop

@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @php
        $badgesEstado = [
            'PENDIENTE' => 'warning',
            'EN_PROCESO' => 'info',
            'FINALIZADO' => 'success',
            'ANULADO' => 'secondary',
        ];
        $colorEstado = $badgesEstado[$orden->estado] ?? 'secondary';
        $editable = in_array($orden->estado, ['PENDIENTE', 'EN_PROCESO'], true);
        $hayFaltantes = $preview && collect($preview['insumos'])->contains(fn ($i) => (float) $i['faltante'] > 0);
        $bloquearFinalizar = $previewError || $hayFaltantes;
        $requiereTraslado = $orden->almacen_destino_id
            && (int) $orden->almacen_destino_id !== (int) $orden->almacen_id;
    @endphp

    <div class="row">
        <div class="col-md-4">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Información de la Orden</h3>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-unbordered mb-3">
                        <li class="list-group-item">
                            <b>Fecha</b>
                            <span class="float-right">{{ $orden->fecha ? \Carbon\Carbon::parse($orden->fecha)->format('d/m/Y') : '—' }}</span>
                        </li>
                        <li class="list-group-item">
                            <b>Entrega estimada</b>
                            <span class="float-right">{{ $orden->fecha_entrega ? \Carbon\Carbon::parse($orden->fecha_entrega)->format('d/m/Y') : '—' }}</span>
                        </li>
                        <li class="list-group-item">
                            <b>Responsable</b>
                            <span class="float-right">{{ $orden->responsable->name ?? '—' }}</span>
                        </li>
                        <li class="list-group-item">
                            <b>Estado</b>
                            <span class="float-right badge badge-{{ $colorEstado }}">
                                {{ str_replace('_', ' ', $orden->estado) }}
                            </span>
                        </li>
                        <li class="list-group-item">
                            <b>Almac�n producci�n</b>
                            @if ($editable && ! $orden->almacen_destino_id)
                                <select id="almacen_produccion" class="form-control form-control-sm mt-2">
                                    @foreach ($almacenes as $almacen)
                                        <option value="{{ $almacen->alm_id }}"
                                            {{ (string) $almacen->alm_id === (string) $almacenDefault ? 'selected' : '' }}>
                                            {{ $almacen->alm_nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <span class="float-right">{{ $orden->almacen->alm_nombre ?? '-' }}</span>
                                @if ($editable && $orden->almacen_destino_id)
                                    <input type="hidden" id="almacen_produccion" value="{{ $orden->almacen_id }}">
                                @endif
                            @endif
                        </li>
                        @if ($orden->almacen_destino_id)
                            <li class="list-group-item">
                                <b>Tienda destino</b>
                                <span class="float-right">{{ $orden->almacenDestino->alm_nombre ?? '-' }}</span>
                            </li>
                        @endif
                        @if ($orden->traslado_id)
                            <li class="list-group-item">
                                <b>Traslado</b>
                                <span class="float-right">
                                    <a href="{{ route('admin.traslados.show', $orden->traslado_id) }}" target="_blank">
                                        #{{ $orden->traslado_id }}
                                    </a>
                                </span>
                            </li>
                        @endif
                    </ul>

                    <p class="text-muted mb-3">
                        <strong><i class="fas fa-book mr-1"></i> Observaciones</strong><br>
                        {{ $orden->observaciones ?: 'Sin observaciones' }}
                    </p>

                    @if ($editable)
                        <div class="d-grid gap-2">
                            @if ($orden->estado === 'PENDIENTE')
                                <button type="button" class="btn btn-info btn-block mb-2" id="btn-iniciar">
                                    <i class="fas fa-play"></i> Iniciar producción
                                </button>
                            @endif
                            <button type="button" class="btn btn-success btn-block mb-2" id="btn-finalizar"
                                {{ $bloquearFinalizar ? 'disabled' : '' }}>
                                <i class="fas fa-industry"></i> Finalizar y procesar
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-block" id="btn-anular">
                                <i class="fas fa-ban"></i> Anular orden
                            </button>
                        </div>
                        <div class="mt-2">
                            @if ($previewError)
                                <div class="alert alert-danger small mb-0">
                                    No se pudo calcular materiales: {{ $previewError }}
                                </div>
                            @elseif ($hayFaltantes)
                                <div class="alert alert-danger small mb-0">
                                    Hay insumos con stock insuficiente en este almac�n. Revisa los faltantes o cambia de almac�n.
                                </div>
                            @endif
                        </div>
                        @if ($hayFaltantes && ! $previewError && auth()->user()->can('compras.crear'))
                            <a href="{{ route('admin.compras.rapida', ['orden_id' => $orden->id]) }}" class="btn btn-warning btn-block mt-2">
                                <i class="fas fa-basket-shopping"></i> Generar compra rapida de faltantes
                            </a>
                            <div class="small text-muted mt-1">Se abrira Compra rapida con los insumos faltantes precargados.</div>
                        @endif
                    @elseif ($orden->estado === 'FINALIZADO')
                        @if ($requiereTraslado)
                            @if ($orden->traslado_id)
                                <div class="alert alert-success small mb-2">
                                    <i class="fas fa-truck"></i> Producto enviado a tienda.
                                    Traslado #{{ $orden->traslado_id }} generado.
                                </div>
                                <a href="{{ route('admin.traslados.show', $orden->traslado_id) }}" target="_blank"
                                    class="btn btn-outline-success btn-block">
                                    <i class="fas fa-file-alt"></i> Ver gu�a de traslado
                                </a>
                            @else
                                <div class="alert alert-info small mb-2">
                                    <i class="fas fa-warehouse"></i>
                                    Producci�n terminada en <strong>{{ $orden->almacen->alm_nombre ?? 'TALLER' }}</strong>.
                                    Pendiente enviar a <strong>{{ $orden->almacenDestino->alm_nombre ?? 'tienda destino' }}</strong>.
                                </div>
                                <button type="button" class="btn btn-primary btn-block mb-2" id="btn-enviar-tienda">
                                    <i class="fas fa-truck"></i> Enviar a tienda y generar gu�a
                                </button>
                            @endif
                        @else
                            <div class="alert alert-success small mb-0">
                                <i class="fas fa-check"></i> Producci�n completada. El stock y costos fueron actualizados.
                            </div>
                        @endif
                        @if (! $orden->traslado_id)
                            <button type="button" class="btn btn-outline-danger btn-block mt-2" id="btn-anular-finalizada">
                                <i class="fas fa-ban"></i> Anular orden finalizada
                            </button>
                        @endif
                    @else
                        <div class="alert alert-secondary small mb-0">
                            <i class="fas fa-ban"></i> Orden anulada. No afecta el stock.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Productos a Producir</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-sm mb-0" id="tabla-productos-orden">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Receta</th>
                                    <th class="text-center">Programada</th>
                                    <th class="text-center" width="130">Producida</th>
                                    <th class="text-center">Merma</th>
                                    <th class="text-right">Costo unit.</th>
                                    <th class="text-right">Costo total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orden->detalles as $detalle)
                                    @php
                                        $receta = $detalle->receta;
                                        $costoUnit = $orden->estado === 'FINALIZADO'
                                            ? (float) $detalle->costo_unitario
                                            : (float) ($receta->costo_estimado ?? 0);
                                        $cantidadProducida = $orden->estado === 'FINALIZADO'
                                            ? (float) $detalle->cantidad_producida
                                            : (float) $detalle->cantidad_programada;
                                        $merma = max(0, (float) $detalle->cantidad_programada - $cantidadProducida);
                                    @endphp
                                    <tr data-programada="{{ $detalle->cantidad_programada }}">
                                        <td>
                                            <strong>{{ $detalle->producto->prod_nombre ?? '—' }}</strong>
                                            @if ($detalle->producto && $detalle->producto->prod_es_preparacion)
                                                <span class="badge badge-info ml-1">Preparación</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($receta)
                                                <span class="text-primary">{{ $receta->nombre }}</span>
                                                <br>
                                                <small class="text-muted">
                                                    rinde {{ number_format((float) $receta->cantidad_base, 2) }}
                                                    {{ $receta->unidad->medida->medida_nombre ?? 'UND' }}
                                                </small>
                                            @else
                                                <span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Sin receta</span>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ number_format((float) $detalle->cantidad_programada, 2) }}</td>
                                        <td class="text-center">
                                            @if ($editable)
                                                <input type="number" class="form-control form-control-sm cantidad-producida"
                                                    data-detalle="{{ $detalle->id }}"
                                                    name="cantidades_producidas[{{ $detalle->id }}]"
                                                    value="{{ $detalle->cantidad_programada }}"
                                                    step="0.01" min="0.01"
                                                    style="width: 100px; margin: 0 auto;">
                                            @else
                                                {{ number_format($cantidadProducida, 2) }}
                                            @endif
                                        </td>
                                        <td class="text-center merma-cell">
                                            @if ($merma > 0)
                                                <span class="badge badge-warning">{{ number_format($merma, 2) }}</span>
                                            @else
                                                <span class="text-muted">0.00</span>
                                            @endif
                                        </td>
                                        <td class="text-right">S/ {{ number_format($costoUnit, 4) }}</td>
                                        <td class="text-right">
                                            S/ {{ number_format($costoUnit * ($orden->estado === 'FINALIZADO' ? $cantidadProducida : (float) $detalle->cantidad_programada), 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if ($editable && $preview)
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title">
                            Materiales Requeridos
                            <small class="text-muted">(almacén: {{ collect($almacenes)->firstWhere('alm_id', $preview['almacen_id'])->alm_nombre ?? '—' }})</small>
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        @if (! empty($preview['preparaciones']))
                            <div class="alert alert-info m-2 mb-0 py-2">
                                <strong><i class="fas fa-mortar-pestle mr-1"></i> Se producirán automáticamente:</strong>
                                @foreach ($preview['preparaciones'] as $prep)
                                    <span class="badge badge-info mr-1">
                                        {{ $prep['nombre'] }}: {{ number_format((float) $prep['cantidad'], 2) }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-sm table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>Insumo</th>
                                        <th class="text-right">Requerido</th>
                                        <th class="text-right">Stock actual</th>
                                        <th class="text-center">Estado</th>
                                        <th class="text-right">Costo unit.</th>
                                        <th class="text-right">Costo estimado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($preview['insumos'] as $insumo)
                                        <tr>
                                            <td>{{ $insumo['nombre'] }}</td>
                                            <td class="text-right">{{ number_format((float) $insumo['cantidad'], 2) }}</td>
                                            <td class="text-right">{{ number_format((float) $insumo['stock'], 2) }}</td>
                                            <td class="text-center">
                                                @if ((int) $insumo['maneja_stock'] === 0)
                                                    <span class="badge badge-secondary">Sin control</span>
                                                @elseif ((float) $insumo['faltante'] > 0)
                                                    <span class="badge badge-danger">Falta {{ number_format((float) $insumo['faltante'], 2) }}</span>
                                                @else
                                                    <span class="badge badge-success">OK</span>
                                                @endif
                                            </td>
                                            <td class="text-right">S/ {{ number_format((float) $insumo['costo_unitario'], 4) }}</td>
                                            <td class="text-right">S/ {{ number_format((float) $insumo['cantidad'] * (float) $insumo['costo_unitario'], 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-3">Sin materiales registrados.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if ($orden->estado === 'FINALIZADO' && $movimientos->count() > 0)
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title">Movimientos de Producción</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th class="text-center">Tipo</th>
                                        <th class="text-right">Cantidad</th>
                                        <th class="text-right">Costo unit.</th>
                                        <th class="text-right">Costo total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($movimientos as $mov)
                                        <tr>
                                            <td>{{ $mov->prod_nombre ?? '—' }}</td>
                                            <td class="text-center">
                                                @if ($mov->tipo === 'consumo')
                                                    <span class="badge badge-warning">Consumo</span>
                                                @else
                                                    <span class="badge badge-success">Producción</span>
                                                @endif
                                            </td>
                                            <td class="text-right">{{ number_format((float) $mov->cantidad, 2) }}</td>
                                            <td class="text-right">S/ {{ number_format((float) $mov->costo_unitario, 4) }}</td>
                                            <td class="text-right">S/ {{ number_format((float) $mov->costo_total, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            var CSRF = '{{ csrf_token() }}';
            var ordenId = {{ $orden->id }};

            function actualizarMerma() {
                $('#tabla-productos-orden tbody tr').each(function() {
                    var $tr = $(this);
                    var programada = parseFloat($tr.attr('data-programada')) || 0;
                    var $input = $tr.find('.cantidad-producida');
                    if (!$input.length) return;

                    var producida = parseFloat($input.val()) || 0;
                    var merma = Math.max(0, programada - producida);
                    var $cell = $tr.find('.merma-cell');

                    if (merma > 0) {
                        $cell.html('<span class="badge badge-warning">' + merma.toFixed(2) + '</span>');
                    } else {
                        $cell.html('<span class="text-muted">0.00</span>');
                    }
                });
            }

            $(document).on('input', '.cantidad-producida', actualizarMerma);

            $('#almacen_produccion').on('change', function() {
                window.location.href = "{{ route('admin.produccion.show', $orden->id) }}?almacen_id=" + $(this).val();
            });

            $('#btn-iniciar').on('click', function() {
                $.post("{{ url('admin/produccion') }}/" + ordenId + "/iniciar", {
                    _token: CSRF
                }).done(function(res) {
                    if (res.success) {
                        Swal.fire('Listo', res.message, 'success').then(function() {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error', res.message || 'No se pudo iniciar', 'error');
                    }
                }).fail(function(xhr) {
                    Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ||
                        'No se pudo iniciar la producción', 'error');
                });
            });

            $('#btn-anular').on('click', function() {
                Swal.fire({
                    title: '¿Anular orden?',
                    text: 'La orden se marcará como ANULADA y no afectará el stock.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Sí, anular',
                    cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    $.post("{{ url('admin/produccion') }}/" + ordenId + "/anular", {
                        _token: CSRF
                    }).done(function(res) {
                        if (res.success) {
                            Swal.fire('Listo', res.message, 'success').then(function() {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', res.message || 'No se pudo anular', 'error');
                        }
                    }).fail(function(xhr) {
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ||
                            'No se pudo anular la orden', 'error');
                    });
                });
            });

            $('#btn-anular-finalizada').on('click', function() {
                Swal.fire({
                    title: 'Anular orden finalizada?',
                    text: 'Se revertiran insumos, preparaciones y stock del producto terminado. Solo se permite antes de enviar a tienda.',
                    input: 'text',
                    inputPlaceholder: 'Motivo de anulacion',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Si, anular',
                    cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    $.post("{{ url('admin/produccion') }}/" + ordenId + "/anular", {
                        _token: CSRF,
                        motivo: result.value || ''
                    }).done(function(res) {
                        if (res.success) {
                            Swal.fire('Listo', res.message, 'success').then(function() {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', res.message || 'No se pudo anular', 'error');
                        }
                    }).fail(function(xhr) {
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ||
                            'No se pudo anular la orden', 'error');
                    });
                });
            });

            $('#btn-enviar-tienda').on('click', function() {
                Swal.fire({
                    title: '�Enviar a tienda?',
                    text: 'Se descontar� el stock del almac�n de producci�n, se sumar� a la tienda destino y se generar� el traslado.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#007bff',
                    confirmButtonText: 'S�, enviar',
                    cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    var $btn = $('#btn-enviar-tienda');
                    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Enviando...');

                    $.post("{{ url('admin/produccion') }}/" + ordenId + "/enviar-tienda", {
                        _token: CSRF
                    }).done(function(res) {
                        Swal.fire('Listo', res.message, 'success').then(function() {
                            location.reload();
                        });
                    }).fail(function(xhr) {
                        $btn.prop('disabled', false).html('<i class="fas fa-truck"></i> Enviar a tienda y generar gu�a');
                        Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) ||
                            'No se pudo enviar a tienda', 'error');
                    });
                });
            });

            $('#btn-finalizar').on('click', function() {
                var data = {
                    _token: CSRF,
                    orden_id: ordenId,
                    almacen_id: $('#almacen_produccion').val()
                };

                $('#tabla-productos-orden .cantidad-producida').each(function() {
                    data['cantidades_producidas[' + $(this).data('detalle') + ']'] = $(this).val();
                });

                Swal.fire({
                    title: '¿Finalizar producción?',
                    text: 'Se consumirán los insumos según recetas, se generarán las preparaciones necesarias y se ingresará el stock de los productos terminados.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'Sí, finalizar',
                    cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    Swal.fire({
                        title: 'Procesando...',
                        html: 'Descontando insumos y calculando costos',
                        allowOutsideClick: false,
                        didOpen: function() {
                            Swal.showLoading();
                        }
                    });

                    $.post("{{ route('admin.produccion.producir') }}", data)
                        .done(function(res) {
                            Swal.fire('Éxito', res.message, 'success').then(function() {
                                location.reload();
                            });
                        })
                        .fail(function(err) {
                            Swal.fire('Error', (err.responseJSON && err.responseJSON.message) ||
                                'Error en el proceso de producción', 'error');
                        });
                });
            });
        });
    </script>
@stop
