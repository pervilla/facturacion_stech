@extends($layout)

@section('title', 'Pedido Confirmado')

@section('content')
<div class="container py-5">
    <!-- Mensaje de éxito -->
    <div class="row justify-content-center mb-4">
        <div class="col-md-8 text-center">
            <div class="success-animation mb-4">
                <i class="fas fa-check-circle fa-5x text-success"></i>
            </div>
            <h1 class="text-success mb-3">¡Pedido Realizado Exitosamente!</h1>
            <p class="lead text-muted">
                Gracias por tu compra. Hemos recibido tu pedido y lo procesaremos pronto.
            </p>
        </div>
    </div>

    <!-- Información del pedido -->
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-receipt me-2"></i>Detalles del Pedido
                    </h4>
                </div>
                <div class="card-body">
                    <!-- Información básica -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-muted">Número de Pedido</h6>
                            <p class="h5 text-primary">#{{ $pedido->numero_pedido }}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Fecha del Pedido</h6>
                            <p>{{ $pedido->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                    </div>

                    <!-- Estado -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-muted">Estado del Pedido</h6>
                            <span class="badge bg-warning fs-6">
                                <i class="fas fa-clock me-1"></i>{{ ucfirst($pedido->estado) }}
                            </span>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Estado del Pago</h6>
                            <span class="badge bg-info fs-6">
                                <i class="fas fa-credit-card me-1"></i>{{ ucfirst($pedido->estado_pago) }}
                            </span>
                        </div>
                    </div>

                    <!-- Información del cliente -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="text-muted">Información de Contacto</h6>
                            <div class="bg-light p-3 rounded">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>Nombre:</strong> {{ $pedido->cliente_nombre }}</p>
                                        <p class="mb-1"><strong>Email:</strong> {{ $pedido->cliente_email }}</p>
                                    </div>
                                    <div class="col-md-6">
                                        @if($pedido->cliente_telefono)
                                            <p class="mb-1"><strong>Teléfono:</strong> {{ $pedido->cliente_telefono }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dirección de envío -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="text-muted">Dirección de Envío</h6>
                            <div class="bg-light p-3 rounded">
                                <p class="mb-0">
                                    <i class="fas fa-map-marker-alt me-2"></i>
                                    {{ $pedido->direccion_envio }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Productos -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="text-muted">Productos Pedidos</h6>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Producto</th>
                                            <th class="text-center">Cantidad</th>
                                            <th class="text-end">Precio Unit.</th>
                                            <th class="text-end">Subtotal</th>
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
                                            <td class="text-end">S/ {{ number_format($detalle->precio_unitario, 2) }}</td>
                                            <td class="text-end">S/ {{ number_format($detalle->subtotal, 2) }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                            <td class="text-end"><strong>S/ {{ number_format($pedido->subtotal, 2) }}</strong></td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" class="text-end"><strong>Envío:</strong></td>
                                            <td class="text-end">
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
                                            <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                            <td class="text-end"><strong class="text-success">S/ {{ number_format($pedido->total, 2) }}</strong></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Método de pago -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-muted">Método de Pago</h6>
                            <div class="bg-light p-3 rounded">
                                <p class="mb-0">
                                    @switch($pedido->metodo_pago)
                                        @case('yape')
                                            <i class="fas fa-mobile-alt me-2 text-purple"></i>Yape
                                            @break
                                        @case('plin')
                                            <i class="fas fa-mobile-alt me-2 text-info"></i>Plin
                                            @break
                                        @case('transferencia')
                                            <i class="fas fa-university me-2 text-primary"></i>Transferencia Bancaria
                                            @break
                                        @case('deposito')
                                            <i class="fas fa-money-bill-wave me-2 text-success"></i>Depósito en Cuenta
                                            @break
                                    @endswitch
                                </p>
                            </div>
                        </div>
                        @if($pedido->comprobante_pago)
                        <div class="col-md-6">
                            <h6 class="text-muted">Comprobante de Pago</h6>
                            <div class="bg-light p-3 rounded text-center">
                                <a href="{{ route('cliente.comprobante_pago', $pedido->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye me-1"></i>Ver Comprobante
                                </a>
                            </div>
                        </div>
                        @endif
                    </div>

                    <!-- Observaciones -->
                    @if($pedido->observaciones_cliente)
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="text-muted">Observaciones</h6>
                            <div class="bg-light p-3 rounded">
                                <p class="mb-0">{{ $pedido->observaciones_cliente }}</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Información adicional -->
            <div class="row mt-4">
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-clock fa-2x text-info mb-3"></i>
                            <h6>¿Qué sigue?</h6>
                            <p class="small text-muted mb-0">
                                Revisaremos tu comprobante de pago y confirmaremos tu pedido en las próximas 2-4 horas.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-truck fa-2x text-success mb-3"></i>
                            <h6>Tiempo de Entrega</h6>
                            <p class="small text-muted mb-0">
                                Una vez confirmado el pago, tu pedido será enviado en 24-48 horas.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Acciones -->
            <div class="row mt-4">
                <div class="col-12 text-center">
                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <a href="{{ route('tienda.cuenta.pedidos') }}" class="btn btn-primary">
                            <i class="fas fa-list me-2"></i>Ver Mis Pedidos
                        </a>
                        <a href="{{ route('tienda.productos.index') }}" class="btn btn-outline-primary">
                            <i class="fas fa-shopping-bag me-2"></i>Seguir Comprando
                        </a>
                        <a href="{{ route('tienda.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-home me-2"></i>Ir al Inicio
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.success-animation {
    animation: bounce 1s ease-in-out;
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% {
        transform: translateY(0);
    }
    40% {
        transform: translateY(-10px);
    }
    60% {
        transform: translateY(-5px);
    }
}

.text-purple {
    color: #6f42c1 !important;
}
</style>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Mostrar notificación de éxito
    toastr.success('¡Tu pedido ha sido registrado exitosamente!', 'Pedido Confirmado', {
        timeOut: 5000,
        extendedTimeOut: 2000
    });

    // Confetti effect (opcional)
    if (typeof confetti !== 'undefined') {
        confetti({
            particleCount: 100,
            spread: 70,
            origin: { y: 0.6 }
        });
    }
});
</script>
@endpush
