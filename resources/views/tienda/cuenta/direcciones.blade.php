@extends('layouts.tienda')

@section('title', 'Mis Direcciones')

@section('content')
<div class="container py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            @include('tienda.cuenta.partials.sidebar')
        </div>

        <!-- Contenido principal -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>
                    <i class="fas fa-map-marker-alt me-2"></i>Mis Direcciones
                </h4>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevaDireccion">
                    <i class="fas fa-plus me-2"></i>Nueva Dirección
                </button>
            </div>

            @if(isset($direcciones) && $direcciones->count() > 0)
                <div class="row">
                    @foreach($direcciones as $direccion)
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h6 class="card-title mb-0">
                                        {{ $direccion->alias }}
                                        @if($direccion->predeterminada)
                                            <span class="badge bg-primary ms-2">Predeterminada</span>
                                        @endif
                                    </h6>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item" href="#" onclick="editarDireccion({{ $direccion->id }})">
                                                    <i class="fas fa-edit me-2"></i>Editar
                                                </a>
                                            </li>
                                            @if(!$direccion->predeterminada)
                                            <li>
                                                <a class="dropdown-item" href="#" onclick="establecerPredeterminada({{ $direccion->id }})">
                                                    <i class="fas fa-star me-2"></i>Hacer Predeterminada
                                                </a>
                                            </li>
                                            @endif
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item text-danger" href="#" onclick="eliminarDireccion({{ $direccion->id }})">
                                                    <i class="fas fa-trash me-2"></i>Eliminar
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <p class="card-text">
                                    <i class="fas fa-map-marker-alt me-2 text-muted"></i>
                                    {{ $direccion->direccion_completa }}
                                </p>
                                
                                <div class="text-muted small">
                                    <div class="mb-1">
                                        <strong>Distrito:</strong> {{ $direccion->distrito }}
                                    </div>
                                    <div class="mb-1">
                                        <strong>Provincia:</strong> {{ $direccion->provincia }}
                                    </div>
                                    <div>
                                        <strong>Departamento:</strong> {{ $direccion->departamento }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-map-marker-alt fa-4x text-muted mb-3"></i>
                    <h5>No tienes direcciones registradas</h5>
                    <p class="text-muted">Agrega una dirección para facilitar tus compras futuras</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevaDireccion">
                        <i class="fas fa-plus me-2"></i>Agregar Primera Dirección
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Nueva/Editar Dirección -->
<div class="modal fade" id="modalNuevaDireccion" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-map-marker-alt me-2"></i>
                    <span id="modal-title">Nueva Dirección</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('tienda.cuenta.direcciones.guardar') }}" method="POST" id="form-direccion">
                @csrf
                <input type="hidden" name="_method" value="POST" id="form-method">
                <input type="hidden" name="direccion_id" id="direccion_id">
                
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="alias" class="form-label">Alias <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="alias" name="alias" 
                                   placeholder="Ej: Casa, Trabajo, Casa de mamá" required>
                            <small class="text-muted">Un nombre para identificar fácilmente esta dirección</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="departamento" class="form-label">Departamento <span class="text-danger">*</span></label>
                            <select class="form-select" id="departamento" name="departamento" required>
                                <option value="">Seleccionar...</option>
                                <option value="Lima">Lima</option>
                                <option value="Callao">Callao</option>
                                <option value="Arequipa">Arequipa</option>
                                <option value="La Libertad">La Libertad</option>
                                <option value="Piura">Piura</option>
                                <!-- Agregar más departamentos según necesidad -->
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="provincia" class="form-label">Provincia <span class="text-danger">*</span></label>
                            <select class="form-select" id="provincia" name="provincia" required>
                                <option value="">Seleccionar departamento primero...</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="distrito" class="form-label">Distrito <span class="text-danger">*</span></label>
                            <select class="form-select" id="distrito" name="distrito" required>
                                <option value="">Seleccionar provincia primero...</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="direccion" class="form-label">Dirección <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="direccion" name="direccion" 
                               placeholder="Av. Principal 123, Mz A Lt 5" required>
                        <small class="text-muted">Calle, avenida, número, manzana, lote, etc.</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="referencia" class="form-label">Referencia</label>
                            <input type="text" class="form-control" id="referencia" name="referencia" 
                                   placeholder="Frente al parque, al lado del banco, etc.">
                            <small class="text-muted">Punto de referencia para facilitar la ubicación</small>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="codigo_postal" class="form-label">Código Postal</label>
                            <input type="text" class="form-control" id="codigo_postal" name="codigo_postal" 
                                   placeholder="15001">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="predeterminada" name="predeterminada" value="1">
                            <label class="form-check-label" for="predeterminada">
                                Establecer como dirección predeterminada
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Guardar Dirección
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Datos de ubicaciones (simplificado para Lima)
const ubicaciones = {
    'Lima': {
        'Lima': ['Cercado de Lima', 'Breña', 'La Victoria', 'Lince', 'Magdalena del Mar', 'Pueblo Libre', 'Jesús María', 'San Miguel', 'Miraflores', 'San Isidro', 'Surco', 'San Borja', 'Barranco', 'Chorrillos', 'Surquillo', 'San Luis', 'Los Olivos', 'Independencia', 'San Martín de Porres', 'Comas', 'Carabayllo', 'Puente Piedra', 'Ancón', 'Santa Rosa', 'Villa El Salvador', 'Villa María del Triunfo', 'San Juan de Miraflores', 'San Juan de Lurigancho', 'El Agustino', 'Santa Anita', 'Ate', 'Chaclacayo', 'Lurigancho', 'San Antonio', 'Rímac', 'Cieneguilla']
    },
    'Callao': {
        'Callao': ['Callao', 'Bellavista', 'Carmen de la Legua Reynoso', 'La Perla', 'La Punta', 'Ventanilla', 'Mi Perú']
    }
};

$(document).ready(function() {
    // Manejar cambio de departamento
    $('#departamento').change(function() {
        const departamento = $(this).val();
        const provinciaSelect = $('#provincia');
        const distritoSelect = $('#distrito');
        
        provinciaSelect.html('<option value="">Seleccionar...</option>');
        distritoSelect.html('<option value="">Seleccionar provincia primero...</option>');
        
        if (departamento && ubicaciones[departamento]) {
            Object.keys(ubicaciones[departamento]).forEach(provincia => {
                provinciaSelect.append(`<option value="${provincia}">${provincia}</option>`);
            });
        }
    });
    
    // Manejar cambio de provincia
    $('#provincia').change(function() {
        const departamento = $('#departamento').val();
        const provincia = $(this).val();
        const distritoSelect = $('#distrito');
        
        distritoSelect.html('<option value="">Seleccionar...</option>');
        
        if (departamento && provincia && ubicaciones[departamento] && ubicaciones[departamento][provincia]) {
            ubicaciones[departamento][provincia].forEach(distrito => {
                distritoSelect.append(`<option value="${distrito}">${distrito}</option>`);
            });
        }
    });
    
    // Limpiar modal al cerrarse
    $('#modalNuevaDireccion').on('hidden.bs.modal', function() {
        $('#form-direccion')[0].reset();
        $('#modal-title').text('Nueva Dirección');
        $('#form-method').val('POST');
        $('#direccion_id').val('');
        $('#form-direccion').attr('action', '{{ route("tienda.cuenta.direcciones.guardar") }}');
    });
});

function editarDireccion(id) {
    // Implementar edición (requiere endpoint adicional)
    toastr.info('Funcionalidad de edición en desarrollo');
}

function establecerPredeterminada(id) {
    if (confirm('¿Establecer esta dirección como predeterminada?')) {
        // Implementar establecer como predeterminada
        toastr.info('Funcionalidad en desarrollo');
    }
}

function eliminarDireccion(id) {
    if (confirm('¿Estás seguro de que deseas eliminar esta dirección?')) {
        // Implementar eliminación
        toastr.info('Funcionalidad de eliminación en desarrollo');
    }
}
</script>
@endpush
