@extends('adminlte::page')

@section('title', 'Detalle del Pedido #' . $pedido->numero_pedido)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Pedido #{{ $pedido->numero_pedido }}</h1>
        <div>
            <a href="{{ route('admin.ecommerce.pedidos.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
            @if($pedido->comprobante_pago)
                <a href="{{ route('admin.ecommerce.pedidos.comprobante', $pedido->id) }}" 
                   class="btn btn-info" target="_blank">
                    <i class="fas fa-receipt"></i> Ver Comprobante
                </a>
            @endif
        </div>
    </div>
@stop

@section('content')
<div class="row">
    <!-- Información del pedido -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Información del Pedido</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Número de Pedido:</strong></td>
                                <td>#{{ $pedido->numero_pedido }}</td>
                            </tr>
                            <tr>
                                <td><strong>Fecha:</strong></td>
                                <td>{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Estado:</strong></td>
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
                            </tr>
                            <tr>
                                <td><strong>Estado del Pago:</strong></td>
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
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Método de Pago:</strong></td>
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
                            </tr>
                            <tr>
                                <td><strong>Subtotal:</strong></td>
                                <td>S/ {{ number_format($pedido->subtotal, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Costo de Envío:</strong></td>
                                <td>
                                    @if($pedido->costo_envio > 0)
                                        S/ {{ number_format($pedido->costo_envio, 2) }}
                                    @else
                                        <span class="text-success">Gratis</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Total:</strong></td>
                                <td><strong class="text-success">S/ {{ number_format($pedido->total, 2) }}</strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información del cliente -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Información del Cliente</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Nombre:</strong></td>
                                <td>{{ $pedido->cliente_nombre }}</td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td>{{ $pedido->cliente_email }}</td>
                            </tr>
                            @if($pedido->cliente_telefono)
                            <tr>
                                <td><strong>Teléfono:</strong></td>
                                <td>{{ $pedido->cliente_telefono }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Dirección de Envío:</strong></td>
                                <td>{{ $pedido->direccion_envio }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Productos del pedido -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Productos del Pedido</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-right">Precio Unit.</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pedido->detalles as $detalle)
                        <tr>
                            <td>
                                <div>
                                    <strong>{{ $detalle->producto_nombre }}</strong>
                                    <br>
                                    <small class="text-muted">Código: {{ $detalle->producto_codigo }}</small>
                                </div>
                            </td>
                            <td class="text-center">{{ $detalle->cantidad }}</td>
                            <td class="text-right">S/ {{ number_format($detalle->precio_unitario, 2) }}</td>
                            <td class="text-right">S/ {{ number_format($detalle->subtotal, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                            <td class="text-right"><strong>S/ {{ number_format($pedido->subtotal, 2) }}</strong></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right"><strong>Envío:</strong></td>
                            <td class="text-right">
                                <strong>
                                    @if($pedido->costo_envio > 0)
                                        S/ {{ number_format($pedido->costo_envio, 2) }}
                                    @else
                                        <span class="text-success">Gratis</span>
                                    @endif
                                </strong>
                            </td>
                        </tr>
                        <tr class="table-success">
                            <td colspan="3" class="text-right"><strong>Total:</strong></td>
                            <td class="text-right"><strong class="text-success">S/ {{ number_format($pedido->total, 2) }}</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Observaciones -->
        @if($pedido->observaciones_cliente || $pedido->observaciones_admin)
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Observaciones</h3>
            </div>
            <div class="card-body">
                @if($pedido->observaciones_cliente)
                    <div class="mb-3">
                        <strong>Observaciones del Cliente:</strong>
                        <p class="mb-0">{{ $pedido->observaciones_cliente }}</p>
                    </div>
                @endif
                @if($pedido->observaciones_admin)
                    <div>
                        <strong>Observaciones del Administrador:</strong>
                        <p class="mb-0">{{ $pedido->observaciones_admin }}</p>
                    </div>
                @endif
            </div>
        </div>
        @endif
    </div>

    <!-- Panel de acciones -->
    <div class="col-md-4">
        <!-- Actualizar estado del pedido -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Actualizar Estado del Pedido</h3>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.ecommerce.pedidos.estado', $pedido->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="form-group">
                        <label>Estado del Pedido</label>
                        <select name="estado" class="form-control" required>
                            <option value="pendiente" {{ $pedido->estado == 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                            <option value="confirmado" {{ $pedido->estado == 'confirmado' ? 'selected' : '' }}>Confirmado</option>
                            <option value="preparando" {{ $pedido->estado == 'preparando' ? 'selected' : '' }}>Preparando</option>
                            <option value="enviado" {{ $pedido->estado == 'enviado' ? 'selected' : '' }}>Enviado</option>
                            <option value="entregado" {{ $pedido->estado == 'entregado' ? 'selected' : '' }}>Entregado</option>
                            <option value="cancelado" {{ $pedido->estado == 'cancelado' ? 'selected' : '' }}>Cancelado</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Observaciones</label>
                        <textarea name="observaciones_admin" class="form-control" rows="3" placeholder="Observaciones del administrador...">{{ $pedido->observaciones_admin }}</textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-save"></i> Actualizar Estado
                    </button>
                </form>
            </div>
        </div>

        <!-- Actualizar estado del pago -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Estado del Pago</h3>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.ecommerce.pedidos.pago', $pedido->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="form-group">
                        <label>Estado del Pago</label>
                        <select name="estado_pago" class="form-control" required>
                            <option value="pendiente" {{ $pedido->estado_pago == 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                            <option value="confirmado" {{ $pedido->estado_pago == 'confirmado' ? 'selected' : '' }}>Confirmado</option>
                            <option value="rechazado" {{ $pedido->estado_pago == 'rechazado' ? 'selected' : '' }}>Rechazado</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Observaciones del Pago</label>
                        <textarea name="observaciones_pago" class="form-control" rows="2" placeholder="Observaciones sobre el pago...">{{ $pedido->observaciones_pago }}</textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-block">
                        <i class="fas fa-credit-card"></i> Actualizar Pago
                    </button>
                </form>
            </div>
        </div>

        <!-- Acciones adicionales -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Acciones</h3>
            </div>
            <div class="card-body">
                @if($pedido->estado !== 'cancelado')
                    <button type="button" class="btn btn-warning btn-block mb-2" onclick="cancelarPedido()">
                        <i class="fas fa-ban"></i> Cancelar Pedido
                    </button>
                @endif
                
                @if($pedido->estado === 'cancelado')
                    <button type="button" class="btn btn-danger btn-block mb-2" onclick="eliminarPedido()">
                        <i class="fas fa-trash"></i> Eliminar Pedido
                    </button>
                @endif
                
                <button type="button" class="btn btn-info btn-block" onclick="imprimirPedido()">
                    <i class="fas fa-print"></i> Imprimir Pedido
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para cancelar pedido -->
<div class="modal fade" id="modalCancelar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Cancelar Pedido</h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form action="{{ route('admin.ecommerce.pedidos.cancelar', $pedido->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label>Motivo de la Cancelación</label>
                        <textarea name="motivo_cancelacion" class="form-control" rows="3" required placeholder="Explica el motivo de la cancelación..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-danger">Cancelar Pedido</button>
                </div>
            </form>
        </div>
    </div>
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
function cancelarPedido() {
    $('#modalCancelar').modal('show');
}

function eliminarPedido() {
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
            form.action = '{{ route("admin.ecommerce.pedidos.destroy", $pedido->id) }}';
            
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

function imprimirPedido() {
    window.print();
}
</script>
@stop
