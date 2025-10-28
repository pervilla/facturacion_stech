@extends('adminlte::page')

@section('title', 'Gestión de Pedidos')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Gestión de Pedidos</h1>
        <div>
            <a href="{{ route('admin.ecommerce.dashboard') }}" class="btn btn-secondary">
                <i class="fas fa-chart-bar"></i> Dashboard
            </a>
            <button type="button" class="btn btn-success" onclick="exportarPedidos()">
                <i class="fas fa-file-excel"></i> Exportar
            </button>
        </div>
    </div>
@stop

@section('content')
<!-- Estadísticas rápidas -->
<div class="row mb-3">
    <div class="col-lg-2 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $estadisticas['total_pedidos'] ?? 0 }}</h3>
                <p>Total</p>
            </div>
            <div class="icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $estadisticas['pedidos_pendientes'] ?? 0 }}</h3>
                <p>Pendientes</p>
            </div>
            <div class="icon">
                <i class="fas fa-clock"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $estadisticas['pedidos_confirmados'] ?? 0 }}</h3>
                <p>Confirmados</p>
            </div>
            <div class="icon">
                <i class="fas fa-check"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3>{{ $estadisticas['pedidos_enviados'] ?? 0 }}</h3>
                <p>Enviados</p>
            </div>
            <div class="icon">
                <i class="fas fa-truck"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $estadisticas['pedidos_entregados'] ?? 0 }}</h3>
                <p>Entregados</p>
            </div>
            <div class="icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-gradient-success">
            <div class="inner">
                <h3>S/ {{ number_format($estadisticas['ventas_mes'] ?? 0, 0) }}</h3>
                <p>Ventas Mes</p>
            </div>
            <div class="icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
    </div>
</div>

<!-- Filtros -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Filtros de Búsqueda</h3>
        <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.ecommerce.pedidos.index') }}">
            <div class="row">
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Estado</label>
                        <select name="estado" class="form-control">
                            <option value="">Todos</option>
                            <option value="pendiente" {{ request('estado') == 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                            <option value="confirmado" {{ request('estado') == 'confirmado' ? 'selected' : '' }}>Confirmado</option>
                            <option value="preparando" {{ request('estado') == 'preparando' ? 'selected' : '' }}>Preparando</option>
                            <option value="enviado" {{ request('estado') == 'enviado' ? 'selected' : '' }}>Enviado</option>
                            <option value="entregado" {{ request('estado') == 'entregado' ? 'selected' : '' }}>Entregado</option>
                            <option value="cancelado" {{ request('estado') == 'cancelado' ? 'selected' : '' }}>Cancelado</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Estado Pago</label>
                        <select name="estado_pago" class="form-control">
                            <option value="">Todos</option>
                            <option value="pendiente" {{ request('estado_pago') == 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                            <option value="confirmado" {{ request('estado_pago') == 'confirmado' ? 'selected' : '' }}>Confirmado</option>
                            <option value="rechazado" {{ request('estado_pago') == 'rechazado' ? 'selected' : '' }}>Rechazado</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Método Pago</label>
                        <select name="metodo_pago" class="form-control">
                            <option value="">Todos</option>
                            <option value="yape" {{ request('metodo_pago') == 'yape' ? 'selected' : '' }}>Yape</option>
                            <option value="plin" {{ request('metodo_pago') == 'plin' ? 'selected' : '' }}>Plin</option>
                            <option value="transferencia" {{ request('metodo_pago') == 'transferencia' ? 'selected' : '' }}>Transferencia</option>
                            <option value="deposito" {{ request('metodo_pago') == 'deposito' ? 'selected' : '' }}>Depósito</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Desde</label>
                        <input type="date" name="fecha_desde" class="form-control" value="{{ request('fecha_desde') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Hasta</label>
                        <input type="date" name="fecha_hasta" class="form-control" value="{{ request('fecha_hasta') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Buscar</label>
                        <input type="text" name="buscar" class="form-control" placeholder="Pedido, cliente..." value="{{ request('buscar') }}">
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    <a href="{{ route('admin.ecommerce.pedidos.index') }}" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Limpiar
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Lista de pedidos -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            Lista de Pedidos ({{ $pedidos->total() }} encontrados)
        </h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
            <thead>
                <tr>
                    <th>Pedido</th>
                    <th>Cliente</th>
                    <th>Total</th>
                    <th>Método Pago</th>
                    <th>Estado Pedido</th>
                    <th>Estado Pago</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pedidos as $pedido)
                <tr>
                    <td>
                        <strong>#{{ $pedido->numero_pedido }}</strong>
                        <br>
                        <small class="text-muted">{{ $pedido->detalles->count() }} productos</small>
                    </td>
                    <td>
                        <strong>{{ $pedido->cliente_nombre }}</strong>
                        <br>
                        <small class="text-muted">{{ $pedido->cliente_email }}</small>
                        @if($pedido->cliente_telefono)
                            <br>
                            <small class="text-muted">{{ $pedido->cliente_telefono }}</small>
                        @endif
                    </td>
                    <td>
                        <strong>S/ {{ number_format($pedido->total, 2) }}</strong>
                        <br>
                        <small class="text-muted">
                            Subtotal: S/ {{ number_format($pedido->subtotal, 2) }}
                            @if($pedido->costo_envio > 0)
                                <br>Envío: S/ {{ number_format($pedido->costo_envio, 2) }}
                            @endif
                        </small>
                    </td>
                    <td>
                        @switch($pedido->metodo_pago)
                            @case('yape')
                                <i class="fas fa-mobile-alt text-purple"></i> Yape
                                @break
                            @case('plin')
                                <i class="fas fa-mobile-alt text-info"></i> Plin
                                @break
                            @case('transferencia')
                                <i class="fas fa-university text-primary"></i> Transferencia
                                @break
                            @case('deposito')
                                <i class="fas fa-money-bill-wave text-success"></i> Depósito
                                @break
                        @endswitch
                    </td>
                    <td>
                        @switch($pedido->estado)
                            @case('pendiente')
                                <span class="badge bg-warning">Pendiente</span>
                                @break
                            @case('confirmado')
                                <span class="badge bg-info">Confirmado</span>
                                @break
                            @case('preparando')
                                <span class="badge bg-primary">Preparando</span>
                                @break
                            @case('enviado')
                                <span class="badge bg-secondary">Enviado</span>
                                @break
                            @case('entregado')
                                <span class="badge bg-success">Entregado</span>
                                @break
                            @case('cancelado')
                                <span class="badge bg-danger">Cancelado</span>
                                @break
                        @endswitch
                    </td>
                    <td>
                        @switch($pedido->estado_pago)
                            @case('pendiente')
                                <span class="badge bg-warning">Pendiente</span>
                                @break
                            @case('confirmado')
                                <span class="badge bg-success">Confirmado</span>
                                @break
                            @case('rechazado')
                                <span class="badge bg-danger">Rechazado</span>
                                @break
                        @endswitch
                    </td>
                    <td>
                        {{ $pedido->created_at->format('d/m/Y') }}
                        <br>
                        <small class="text-muted">{{ $pedido->created_at->format('H:i') }}</small>
                    </td>
                    <td>
                        <div class="btn-group">
                            <a href="{{ route('admin.ecommerce.pedidos.show', $pedido->id) }}" 
                               class="btn btn-sm btn-outline-primary" title="Ver detalles">
                                <i class="fas fa-eye"></i>
                            </a>
                            @if($pedido->comprobante_pago)
                                <a href="{{ route('admin.ecommerce.pedidos.comprobante', $pedido->id) }}" 
                                   class="btn btn-sm btn-outline-info" title="Ver comprobante" target="_blank">
                                    <i class="fas fa-receipt"></i>
                                </a>
                            @endif
                            @if($pedido->estado === 'cancelado')
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="eliminarPedido({{ $pedido->id }})" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <br>
                        <strong>No se encontraron pedidos</strong>
                        <br>
                        <small class="text-muted">Intenta ajustar los filtros de búsqueda</small>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($pedidos->hasPages())
    <div class="card-footer">
        {{ $pedidos->appends(request()->query())->links() }}
    </div>
    @endif
</div>
@stop

@section('css')
<style>
.text-purple {
    color: #6f42c1 !important;
}
</style>
@stop

@section('js')
<script>
function exportarPedidos() {
    // Implementar exportación
    Swal.fire('Info', 'Funcionalidad de exportación en desarrollo', 'info');
}

function eliminarPedido(id) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: 'Esta acción no se puede deshacer',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            // Crear formulario para eliminar
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/admin/ecommerce/pedidos/${id}`;
            
            const methodField = document.createElement('input');
            methodField.type = 'hidden';
            methodField.name = '_method';
            methodField.value = 'DELETE';
            
            const tokenField = document.createElement('input');
            tokenField.type = 'hidden';
            tokenField.name = '_token';
            tokenField.value = '{{ csrf_token() }}';
            
            form.appendChild(methodField);
            form.appendChild(tokenField);
            document.body.appendChild(form);
            form.submit();
        }
    });
}
</script>
@stop
