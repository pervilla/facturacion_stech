@extends('layouts.tienda')

@section('title', 'Finalizar Compra')

@section('content')
<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('tienda.index') }}">Inicio</a></li>
            <li class="breadcrumb-item"><a href="{{ route('tienda.carrito.index') }}">Carrito</a></li>
            <li class="breadcrumb-item active">Checkout</li>
        </ol>
    </nav>

    <!-- Progress Steps -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="progress-steps">
                <div class="step completed">
                    <div class="step-number">1</div>
                    <div class="step-label">Carrito</div>
                </div>
                <div class="step active">
                    <div class="step-number">2</div>
                    <div class="step-label">Checkout</div>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-label">Confirmación</div>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('tienda.checkout.procesar') }}" method="POST" enctype="multipart/form-data" id="checkout-form">
        @csrf
        
        <div class="row">
            <!-- Información del pedido -->
            <div class="col-lg-8 mb-4">
                <!-- Información de contacto -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-user me-2"></i>Información de Contacto
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Nombre:</strong> {{ $cliente->nombre_completo }}</p>
                                <p><strong>Email:</strong> {{ $cliente->email }}</p>
                            </div>
                            <div class="col-md-6">
                                @if($cliente->telefono)
                                    <p><strong>Teléfono:</strong> {{ $cliente->telefono }}</p>
                                @endif
                                @if($cliente->dni)
                                    <p><strong>DNI:</strong> {{ $cliente->dni }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="text-end">
                            <a href="{{ route('tienda.cuenta.perfil') }}" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-edit me-1"></i>Editar
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Dirección de envío -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-map-marker-alt me-2"></i>Dirección de Envío
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($direcciones->count() > 0)
                            @foreach($direcciones as $direccion)
                            <div class="form-check mb-3">
                                <input class="form-check-input @error('direccion_id') is-invalid @enderror" 
                                       type="radio" 
                                       name="direccion_id" 
                                       value="{{ $direccion->id }}" 
                                       id="direccion_{{ $direccion->id }}"
                                       {{ ($direccion->predeterminada || $loop->first) ? 'checked' : '' }}>
                                <label class="form-check-label w-100" for="direccion_{{ $direccion->id }}">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="card-title mb-1">
                                                        {{ $direccion->alias }}
                                                        @if($direccion->predeterminada)
                                                            <span class="badge bg-primary">Predeterminada</span>
                                                        @endif
                                                    </h6>
                                                    <p class="card-text mb-0">{{ $direccion->direccion_completa }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            @endforeach
                            @error('direccion_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        @else
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                No tienes direcciones registradas. 
                                <a href="{{ route('tienda.cuenta.direcciones') }}" class="alert-link">Agregar dirección</a>
                            </div>
                        @endif
                        
                        <div class="text-end">
                            <a href="{{ route('tienda.cuenta.direcciones') }}" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-plus me-1"></i>Nueva Dirección
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Método de pago -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-credit-card me-2"></i>Método de Pago
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input @error('metodo_pago') is-invalid @enderror" 
                                           type="radio" 
                                           name="metodo_pago" 
                                           value="yape" 
                                           id="yape"
                                           {{ old('metodo_pago') == 'yape' ? 'checked' : '' }}>
                                    <label class="form-check-label w-100" for="yape">
                                        <div class="card">
                                            <div class="card-body text-center">
                                                <i class="fas fa-mobile-alt fa-2x text-purple mb-2"></i>
                                                <h6>Yape</h6>
                                                <small class="text-muted">Pago inmediato con Yape</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="metodo_pago" 
                                           value="plin" 
                                           id="plin"
                                           {{ old('metodo_pago') == 'plin' ? 'checked' : '' }}>
                                    <label class="form-check-label w-100" for="plin">
                                        <div class="card">
                                            <div class="card-body text-center">
                                                <i class="fas fa-mobile-alt fa-2x text-info mb-2"></i>
                                                <h6>Plin</h6>
                                                <small class="text-muted">Pago inmediato con Plin</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="metodo_pago" 
                                           value="transferencia" 
                                           id="transferencia"
                                           {{ old('metodo_pago') == 'transferencia' ? 'checked' : '' }}>
                                    <label class="form-check-label w-100" for="transferencia">
                                        <div class="card">
                                            <div class="card-body text-center">
                                                <i class="fas fa-university fa-2x text-primary mb-2"></i>
                                                <h6>Transferencia</h6>
                                                <small class="text-muted">Transferencia bancaria</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" 
                                           type="radio" 
                                           name="metodo_pago" 
                                           value="deposito" 
                                           id="deposito"
                                           {{ old('metodo_pago') == 'deposito' ? 'checked' : '' }}>
                                    <label class="form-check-label w-100" for="deposito">
                                        <div class="card">
                                            <div class="card-body text-center">
                                                <i class="fas fa-money-bill-wave fa-2x text-success mb-2"></i>
                                                <h6>Depósito</h6>
                                                <small class="text-muted">Depósito en cuenta</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                        @error('metodo_pago')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Comprobante de pago -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-receipt me-2"></i>Comprobante de Pago
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="comprobante_pago" class="form-label">
                                Subir comprobante <span class="text-danger">*</span>
                            </label>
                            <input type="file" 
                                   class="form-control @error('comprobante_pago') is-invalid @enderror" 
                                   id="comprobante_pago" 
                                   name="comprobante_pago" 
                                   accept="image/*" 
                                   required>
                            @error('comprobante_pago')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">
                                Sube una foto clara del comprobante de pago. Formatos: JPG, PNG. Máximo 2MB.
                            </small>
                        </div>
                        
                        <!-- Preview del comprobante -->
                        <div id="comprobante-preview" style="display: none;">
                            <label class="form-label">Vista previa:</label>
                            <div>
                                <img id="preview-img" src="" alt="Preview" class="img-thumbnail" style="max-width: 200px;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Observaciones -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-comment me-2"></i>Observaciones (Opcional)
                        </h5>
                    </div>
                    <div class="card-body">
                        <textarea name="observaciones" 
                                  class="form-control @error('observaciones') is-invalid @enderror" 
                                  rows="3" 
                                  placeholder="Instrucciones especiales para la entrega...">{{ old('observaciones') }}</textarea>
                        @error('observaciones')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Resumen del pedido -->
            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 100px;">
                    <div class="card-header">
                        <h5 class="mb-0">Resumen del Pedido</h5>
                    </div>
                    <div class="card-body">
                        <!-- Items -->
                        <div class="mb-3">
                            @foreach($items as $item)
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="flex-grow-1">
                                    <h6 class="mb-0">{{ Str::limit($item['producto']->nombre_completo, 30) }}</h6>
                                    <small class="text-muted">{{ $item['cantidad'] }} x S/ {{ number_format($item['precio_unitario'], 2) }}</small>
                                </div>
                                <div class="text-end">
                                    <strong>S/ {{ number_format($item['subtotal'], 2) }}</strong>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        
                        <hr>
                        
                        <!-- Totales -->
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>S/ {{ number_format($subtotal, 2) }}</span>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Envío:</span>
                            <span>
                                @if($costoEnvio > 0)
                                    S/ {{ number_format($costoEnvio, 2) }}
                                @else
                                    <span class="text-success">Gratis</span>
                                @endif
                            </span>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong class="text-primary">S/ {{ number_format($total, 2) }}</strong>
                        </div>
                        
                        <!-- Botón de finalizar -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg" id="btn-finalizar">
                                <i class="fas fa-lock me-2"></i>Finalizar Pedido
                            </button>
                        </div>
                        
                        <!-- Información de seguridad -->
                        <div class="mt-3 text-center">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt me-1"></i>
                                Compra 100% segura y protegida
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
.progress-steps {
    display: flex;
    justify-content: center;
    align-items: center;
    margin-bottom: 2rem;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    flex: 1;
    max-width: 150px;
}

.step:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 20px;
    left: 60%;
    width: 80%;
    height: 2px;
    background-color: #dee2e6;
    z-index: 1;
}

.step.completed::after,
.step.active::after {
    background-color: #007bff;
}

.step-number {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #dee2e6;
    color: #6c757d;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-bottom: 0.5rem;
    position: relative;
    z-index: 2;
}

.step.completed .step-number {
    background-color: #28a745;
    color: white;
}

.step.active .step-number {
    background-color: #007bff;
    color: white;
}

.step-label {
    font-size: 0.875rem;
    color: #6c757d;
    text-align: center;
}

.step.completed .step-label,
.step.active .step-label {
    color: #495057;
    font-weight: 500;
}

.text-purple {
    color: #6f42c1 !important;
}
</style>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Preview del comprobante
    $('#comprobante_pago').change(function() {
        const file = this.files[0];
        if (file) {
            // Validar tamaño
            if (file.size > 2048000) { // 2MB
                toastr.error('El archivo es muy grande. Máximo 2MB.');
                this.value = '';
                $('#comprobante-preview').hide();
                return;
            }

            // Validar tipo
            if (!file.type.startsWith('image/')) {
                toastr.error('Por favor selecciona un archivo de imagen válido.');
                this.value = '';
                $('#comprobante-preview').hide();
                return;
            }

            // Mostrar preview
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#preview-img').attr('src', e.target.result);
                $('#comprobante-preview').show();
            };
            reader.readAsDataURL(file);
        } else {
            $('#comprobante-preview').hide();
        }
    });

    // Validación del formulario
    $('#checkout-form').on('submit', function(e) {
        const direccionSeleccionada = $('input[name="direccion_id"]:checked').length;
        const metodoPagoSeleccionado = $('input[name="metodo_pago"]:checked').length;
        const comprobanteSubido = $('#comprobante_pago')[0].files.length;

        if (!direccionSeleccionada) {
            e.preventDefault();
            toastr.error('Por favor selecciona una dirección de envío');
            $('html, body').animate({
                scrollTop: $('input[name="direccion_id"]').first().offset().top - 100
            }, 500);
            return false;
        }

        if (!metodoPagoSeleccionado) {
            e.preventDefault();
            toastr.error('Por favor selecciona un método de pago');
            $('html, body').animate({
                scrollTop: $('input[name="metodo_pago"]').first().offset().top - 100
            }, 500);
            return false;
        }

        if (!comprobanteSubido) {
            e.preventDefault();
            toastr.error('Por favor sube el comprobante de pago');
            $('html, body').animate({
                scrollTop: $('#comprobante_pago').offset().top - 100
            }, 500);
            return false;
        }

        // Deshabilitar botón y mostrar loading
        const btn = $('#btn-finalizar');
        btn.prop('disabled', true);
        btn.html('<i class="fas fa-spinner fa-spin me-2"></i>Procesando...');
    });
});
</script>
@endpush
