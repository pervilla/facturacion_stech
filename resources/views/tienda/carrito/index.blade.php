@extends('layouts.tienda')

@section('title', 'Carrito de Compras')

@section('content')
<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('tienda.index') }}">Inicio</a></li>
            <li class="breadcrumb-item active">Carrito de Compras</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="fw-bold">
                <i class="fas fa-shopping-cart me-2"></i>Carrito de Compras
            </h1>
        </div>
        <div class="col-md-4 text-md-end">
            @if($items->count() > 0)
                <button type="button" class="btn btn-outline-danger" onclick="vaciarCarrito()">
                    <i class="fas fa-trash me-2"></i>Vaciar Carrito
                </button>
            @endif
        </div>
    </div>

    @if($items->count() > 0)
        <div class="row">
            <!-- Items del carrito -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Productos en tu carrito ({{ $items->count() }} {{ $items->count() == 1 ? 'producto' : 'productos' }})</h5>
                    </div>
                    <div class="card-body p-0">
                        @foreach($items as $index => $item)
                        <div class="cart-item border-bottom p-3" data-producto="{{ $item['producto']->id }}">
                            <div class="row align-items-center">
                                <!-- Imagen del producto -->
                                <div class="col-md-2 col-3 mb-2">
                                    <img src="{{ $item['producto']->imagen_principal }}"
                                         alt="{{ $item['producto']->nombre_completo }}"
                                         class="img-fluid rounded"
                                         style="height: 80px; object-fit: cover;">
                                </div>

                                <!-- Información del producto -->
                                <div class="col-md-4 col-9 mb-2">
                                    <h6 class="mb-1">
                                        <a href="{{ route('tienda.productos.show', $item['producto']->slug) }}"
                                           class="text-decoration-none">
                                            {{ $item['producto']->nombre_completo }}
                                        </a>
                                    </h6>
                                    <small class="text-muted">Código: {{ $item['producto']->codigo }}</small>
                                    <br>
                                    <small class="text-success">
                                        <i class="fas fa-check me-1"></i>En stock ({{ $item['producto']->stock_disponible }} disponibles)
                                    </small>
                                </div>

                                <!-- Precio unitario -->
                                <div class="col-md-2 col-6 mb-2 text-center">
                                    <div class="fw-bold">S/ {{ number_format($item['precio_unitario'], 2) }}</div>
                                    <small class="text-muted">c/u</small>
                                </div>

                                <!-- Cantidad -->
                                <div class="col-md-2 col-6 mb-2">
                                    <div class="input-group input-group-sm">
                                        <button class="btn btn-outline-secondary" type="button"
                                                onclick="cambiarCantidad({{ $item['producto']->id }}, -1)">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                        <input type="number" class="form-control text-center cantidad-input"
                                               value="{{ $item['cantidad'] }}"
                                               min="1"
                                               max="{{ $item['producto']->stock_disponible }}"
                                               data-producto="{{ $item['producto']->id }}"
                                               onchange="actualizarCantidad({{ $item['producto']->id }}, this.value)">
                                        <button class="btn btn-outline-secondary" type="button"
                                                onclick="cambiarCantidad({{ $item['producto']->id }}, 1)">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Subtotal -->
                                <div class="col-md-1 col-6 mb-2 text-center">
                                    <div class="fw-bold subtotal-item" data-producto="{{ $item['producto']->id }}">
                                        S/ {{ number_format($item['subtotal'], 2) }}
                                    </div>
                                </div>

                                <!-- Eliminar -->
                                <div class="col-md-1 col-6 mb-2 text-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm"
                                            onclick="eliminarProducto({{ $item['producto']->id }}, '{{ $item['producto']->nombre_completo }}')"
                                            title="Eliminar producto">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Continuar comprando -->
                <div class="mt-3">
                    <a href="{{ route('tienda.productos.index') }}" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Continuar Comprando
                    </a>
                </div>
            </div>

            <!-- Resumen del pedido -->
            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 100px;">
                    <div class="card-header">
                        <h5 class="mb-0">Resumen del Pedido</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span id="subtotal-carrito">S/ {{ number_format($total, 2) }}</span>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span>Costo de envío:</span>
                            <span id="costo-envio">
                                @if($costoEnvio > 0)
                                    S/ {{ number_format($costoEnvio, 2) }}
                                @else
                                    <span class="text-success">Gratis</span>
                                @endif
                            </span>
                        </div>

                        @if($total < 50 && $costoEnvio > 0)
                        <div class="alert alert-info small">
                            <i class="fas fa-info-circle me-1"></i>
                            Agrega S/ {{ number_format(50 - $total, 2) }} más para envío gratis
                        </div>
                        @endif

                        <hr>

                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong id="total-carrito" class="text-primary">S/ {{ number_format($totalFinal, 2) }}</strong>
                        </div>

                        <div class="d-grid gap-2">
                            @auth('cliente')
                                <a href="{{ route('tienda.checkout.index') }}" class="btn btn-primary btn-lg">
                                    <i class="fas fa-credit-card me-2"></i>Proceder al Pago
                                </a>
                            @else
                                <a href="{{ route('tienda.login') }}?redirect={{ urlencode(route('tienda.checkout.index')) }}" class="btn btn-primary btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión para Comprar
                                </a>
                                <a href="{{ route('tienda.registro') }}" class="btn btn-outline-primary">
                                    <i class="fas fa-user-plus me-2"></i>Crear Cuenta
                                </a>
                            @endauth
                        </div>

                        <!-- Información adicional -->
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt me-1"></i>Compra 100% segura<br>
                                <i class="fas fa-truck me-1"></i>Entrega en 24-48 horas<br>
                                <i class="fas fa-undo me-1"></i>Garantía de satisfacción
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- Carrito vacío -->
        <div class="text-center py-5">
            <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
            <h4>Tu carrito está vacío</h4>
            <p class="text-muted">Agrega productos para comenzar tu compra</p>
            <div class="d-flex justify-content-center gap-3">
                <a href="{{ route('tienda.productos.index') }}" class="btn btn-primary">
                    <i class="fas fa-pills me-2"></i>Ver Productos
                </a>
                <a href="{{ route('tienda.index') }}" class="btn btn-outline-primary">
                    <i class="fas fa-home me-2"></i>Ir al Inicio
                </a>
            </div>
        </div>
    @endif
</div>

<!-- Modal de confirmación para vaciar carrito -->
<div class="modal fade" id="modalVaciarCarrito" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Vaciar Carrito</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas vaciar tu carrito de compras?</p>
                <p class="text-muted">Esta acción eliminará todos los productos de tu carrito.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" onclick="confirmarVaciarCarrito()">
                    <i class="fas fa-trash me-2"></i>Vaciar Carrito
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function cambiarCantidad(productoId, delta) {
    const input = document.querySelector(`input[data-producto="${productoId}"]`);
    const nuevaCantidad = parseInt(input.value) + delta;
    const max = parseInt(input.max);

    if (nuevaCantidad >= 1 && nuevaCantidad <= max) {
        input.value = nuevaCantidad;
        actualizarCantidad(productoId, nuevaCantidad);
    }
}

function actualizarCantidad(productoId, cantidad) {
    if (cantidad < 1) return;

    $.ajax({
        url: `/tienda/carrito/${productoId}`,
        method: 'PUT',
        data: {
            cantidad: cantidad,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            // Actualizar subtotal del producto
            $(`.subtotal-item[data-producto="${productoId}"]`).text(`S/ ${response.subtotal.toFixed(2)}`);

            // Actualizar totales
            actualizarTotales();

            // Actualizar contador del header
            $('#cart-count').text(response.total_items);

            toastr.success(response.message);
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            toastr.error(response.message || 'Error al actualizar la cantidad');

            // Revertir el valor del input
            location.reload();
        }
    });
}

function eliminarProducto(productoId, nombreProducto) {
    if (confirm(`¿Eliminar "${nombreProducto}" del carrito?`)) {
        $.ajax({
            url: `/tienda/carrito/${productoId}`,
            method: 'DELETE',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                // Remover el elemento del DOM
                $(`.cart-item[data-producto="${productoId}"]`).fadeOut(function() {
                    $(this).remove();

                    // Si no quedan productos, recargar la página
                    if ($('.cart-item').length === 0) {
                        location.reload();
                    } else {
                        actualizarTotales();
                    }
                });

                // Actualizar contador del header
                $('#cart-count').text(response.total_items);

                toastr.success(response.message);
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                toastr.error(response.message || 'Error al eliminar el producto');
            }
        });
    }
}

function vaciarCarrito() {
    $('#modalVaciarCarrito').modal('show');
}

function confirmarVaciarCarrito() {
    $.ajax({
        url: '/tienda/carrito',
        method: 'DELETE',
        data: {
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            $('#modalVaciarCarrito').modal('hide');
            location.reload();
        },
        error: function(xhr) {
            const response = xhr.responseJSON;
            toastr.error(response.message || 'Error al vaciar el carrito');
        }
    });
}

function actualizarTotales() {
    let subtotal = 0;

    $('.subtotal-item').each(function() {
        const valor = parseFloat($(this).text().replace('S/ ', '').replace(',', ''));
        subtotal += valor;
    });

    const costoEnvio = subtotal >= 50 ? 0 : 10;
    const total = subtotal + costoEnvio;

    $('#subtotal-carrito').text(`S/ ${subtotal.toFixed(2)}`);
    $('#costo-envio').html(costoEnvio > 0 ? `S/ ${costoEnvio.toFixed(2)}` : '<span class="text-success">Gratis</span>');
    $('#total-carrito').text(`S/ ${total.toFixed(2)}`);

    // Actualizar mensaje de envío gratis
    const alertEnvio = $('.alert-info');
    if (subtotal < 50 && costoEnvio > 0) {
        const faltante = 50 - subtotal;
        alertEnvio.html(`<i class="fas fa-info-circle me-1"></i>Agrega S/ ${faltante.toFixed(2)} más para envío gratis`);
        alertEnvio.show();
    } else {
        alertEnvio.hide();
    }
}

$(document).ready(function() {
    // Validar inputs de cantidad
    $('.cantidad-input').on('input', function() {
        const valor = parseInt($(this).val());
        const max = parseInt($(this).attr('max'));
        const productoId = $(this).data('producto');

        if (valor > max) {
            $(this).val(max);
            toastr.warning(`Stock máximo disponible: ${max}`);
        } else if (valor < 1) {
            $(this).val(1);
        }
    });
});
</script>
@endpush
