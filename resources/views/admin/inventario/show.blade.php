@extends('adminlte::page')

@section('title', 'Detalles del Inventario')

@section('content_header')
    <div class="row">
        <div class="col-sm-6">
            <h1><i class="fas fa-eye"></i> Detalles del Inventario</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Inicio</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.inventario.index') }}">Inventarios</a></li>
                <li class="breadcrumb-item active">{{ $inventario->codigo }}</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
<div class="row">
    <div class="col-md-4">
        <!-- Información General -->
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-info-circle"></i> Información General
                </h3>
            </div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-4">Código:</dt>
                    <dd class="col-sm-8">{{ $inventario->codigo }}</dd>
                    
                    <dt class="col-sm-4">Nombre:</dt>
                    <dd class="col-sm-8">{{ $inventario->nombre }}</dd>
                    
                    <dt class="col-sm-4">Almacén:</dt>
                    <dd class="col-sm-8">{{ $inventario->almacen->alm_nombre }}</dd>
                    
                    <dt class="col-sm-4">Usuario:</dt>
                    <dd class="col-sm-8">{{ $inventario->usuario->name }}</dd>
                    
                    <dt class="col-sm-4">Estado:</dt>
                    <dd class="col-sm-8">
                        @if($inventario->estado == 'en_proceso')
                            <span class="badge badge-warning">En Proceso</span>
                        @elseif($inventario->estado == 'finalizado')
                            <span class="badge badge-success">Finalizado</span>
                        @else
                            <span class="badge badge-danger">Cancelado</span>
                        @endif
                    </dd>
                    
                    <dt class="col-sm-4">Inicio:</dt>
                    <dd class="col-sm-8">{{ $inventario->fecha_inicio->format('d/m/Y H:i') }}</dd>
                    
                    @if($inventario->fecha_finalizacion)
                    <dt class="col-sm-4">Finalización:</dt>
                    <dd class="col-sm-8">{{ $inventario->fecha_finalizacion->format('d/m/Y H:i') }}</dd>
                    @endif
                </dl>
                
                @if($inventario->observaciones)
                <div class="mt-3">
                    <strong>Observaciones:</strong>
                    <p class="text-muted">{{ $inventario->observaciones }}</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Acciones -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-cogs"></i> Acciones
                </h3>
            </div>
            <div class="card-body">
                @if($inventario->estado == 'en_proceso')
                    <a href="{{ route('admin.inventario.contar', $inventario->id) }}" class="btn btn-primary btn-block">
                        <i class="fas fa-mobile-alt"></i> Continuar Conteo
                    </a>
                    <button class="btn btn-success btn-block mt-2" onclick="finalizarInventario()">
                        <i class="fas fa-check"></i> Finalizar Inventario
                    </button>
                @endif
                
                @if($inventario->estado == 'finalizado')
                    <a href="{{ route('admin.inventario.reporte', $inventario->id) }}" class="btn btn-secondary btn-block" target="_blank">
                        <i class="fas fa-print"></i> Imprimir Reporte
                    </a>
                    
                    @if($inventario->detallesConDiferencias->count() > 0)
                    <button class="btn btn-warning btn-block mt-2" onclick="generarMovimiento()">
                        <i class="fas fa-exchange-alt"></i> Generar Movimiento
                    </button>
                    @endif
                @endif
                
                <a href="{{ route('admin.inventario.index') }}" class="btn btn-default btn-block mt-2">
                    <i class="fas fa-arrow-left"></i> Volver a Lista
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <!-- Estadísticas -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3>{{ $inventario->total_productos }}</h3>
                        <p>Total Productos</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-boxes"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3>{{ $inventario->productos_contados }}</h3>
                        <p>Contados</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-check"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3>{{ $inventario->total_productos - $inventario->productos_contados }}</h3>
                        <p>Pendientes</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-secondary">
                    <div class="inner">
                        <h3>{{ $inventario->porcentaje_avance }}%</h3>
                        <p>Completado</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-percentage"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progreso -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-line"></i> Progreso del Inventario
                </h3>
            </div>
            <div class="card-body">
                <div class="progress" style="height: 25px;">
                    <div class="progress-bar 
                        @if($inventario->porcentaje_avance < 25) bg-danger
                        @elseif($inventario->porcentaje_avance < 50) bg-warning
                        @elseif($inventario->porcentaje_avance < 100) bg-primary
                        @else bg-success @endif
                        progress-bar-striped" 
                        style="width: {{ $inventario->porcentaje_avance }}%">
                        {{ $inventario->porcentaje_avance }}%
                    </div>
                </div>
                <div class="mt-2">
                    <small class="text-muted">
                        {{ $inventario->productos_contados }} de {{ $inventario->total_productos }} productos contados
                    </small>
                </div>
            </div>
        </div>

        <!-- Diferencias -->
        @if($inventario->detallesConDiferencias->count() > 0)
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-exclamation-triangle"></i> Productos con Diferencias
                </h3>
                <div class="card-tools">
                    <span class="badge badge-danger">{{ $inventario->detallesConDiferencias->count() }}</span>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Producto</th>
                            <th class="text-center">Sistema</th>
                            <th class="text-center">Físico</th>
                            <th class="text-center">Diferencia</th>
                            <th class="text-right">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($inventario->detallesConDiferencias->take(10) as $detalle)
                        <tr>
                            <td>{{ $detalle->producto_codigo }}</td>
                            <td>{{ Str::limit($detalle->producto_nombre, 30) }}</td>
                            <td class="text-center">{{ $detalle->stock_sistema }}</td>
                            <td class="text-center">{{ $detalle->stock_fisico }}</td>
                            <td class="text-center">
                                <span class="badge 
                                    @if($detalle->diferencia > 0) badge-success
                                    @elseif($detalle->diferencia < 0) badge-danger
                                    @else badge-secondary @endif">
                                    @if($detalle->diferencia > 0) +{{ $detalle->diferencia }}
                                    @else {{ $detalle->diferencia }} @endif
                                </span>
                            </td>
                            <td class="text-right">
                                <span class="
                                    @if($detalle->valor_diferencia > 0) text-success
                                    @elseif($detalle->valor_diferencia < 0) text-danger
                                    @else text-muted @endif">
                                    S/ {{ number_format($detalle->valor_diferencia, 2) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    @if($inventario->detallesConDiferencias->count() > 10)
                    <tfoot>
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                ... y {{ $inventario->detallesConDiferencias->count() - 10 }} productos más con diferencias
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
        @endif

        <!-- Resumen de Valores -->
        @if($inventario->estado == 'finalizado')
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-calculator"></i> Resumen de Valores
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="info-box">
                            <span class="info-box-icon bg-success">
                                <i class="fas fa-plus"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Sobrantes</span>
                                <span class="info-box-number">
                                    S/ {{ number_format($inventario->detalles()->where('diferencia', '>', 0)->sum('valor_diferencia'), 2) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-box">
                            <span class="info-box-icon bg-danger">
                                <i class="fas fa-minus"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Faltantes</span>
                                <span class="info-box-number">
                                    S/ {{ number_format(abs($inventario->detalles()->where('diferencia', '<', 0)->sum('valor_diferencia')), 2) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-box">
                            <span class="info-box-icon bg-info">
                                <i class="fas fa-equals"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Diferencia Total</span>
                                <span class="info-box-number">
                                    S/ {{ number_format($inventario->valor_diferencia_total, 2) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modal para generar movimiento -->
<div class="modal fade" id="modalMovimiento" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h4 class="modal-title">
                    <i class="fas fa-exchange-alt"></i> Generar Movimiento de Inventario
                </h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="formMovimiento">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="tipoMovimiento">Tipo de Movimiento *</label>
                        <select class="form-control" id="tipoMovimiento" name="tipo_movimiento" required>
                            <option value="">Seleccionar tipo</option>
                            <option value="ingreso">Guía de Ingreso (para sobrantes)</option>
                            <option value="salida">Guía de Salida (para faltantes)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="observacionesMovimiento">Observaciones</label>
                        <textarea class="form-control" id="observacionesMovimiento" name="observaciones" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save"></i> Generar Movimiento
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function finalizarInventario() {
    Swal.fire({
        title: '¿Finalizar inventario?',
        text: 'Esta acción no se puede deshacer',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, finalizar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/admin/inventario/{{ $inventario->id }}/finalizar`,
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire('Finalizado', response.message, 'success').then(() => {
                            location.reload();
                        });
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON;
                    Swal.fire('Error', response.message, 'error');
                }
            });
        }
    });
}

function generarMovimiento() {
    $('#modalMovimiento').modal('show');
}

$('#formMovimiento').submit(function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    $.ajax({
        url: `/admin/inventario/{{ $inventario->id }}/generar-movimiento`,
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                $('#modalMovimiento').modal('hide');
                Swal.fire('Éxito', response.message, 'success');
            }
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            Swal.fire('Error', response.message || 'Error al generar movimiento', 'error');
        }
    });
});
</script>
@stop
