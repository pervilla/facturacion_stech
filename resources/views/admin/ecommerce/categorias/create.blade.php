@extends('layouts.admin')

@section('title', 'Nueva Categoría E-commerce')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Nueva Categoría</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.ecommerce.categorias.index') }}">Categorías</a></li>
                        <li class="breadcrumb-item active">Nueva</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="{{ route('admin.ecommerce.categorias.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-tag"></i> Información de la Categoría
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="nombre">Nombre <span class="text-danger">*</span></label>
                                            <input type="text" name="nombre" id="nombre" 
                                                   class="form-control @error('nombre') is-invalid @enderror" 
                                                   value="{{ old('nombre') }}" required>
                                            @error('nombre')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="color">Color <span class="text-danger">*</span></label>
                                            <input type="color" name="color" id="color" 
                                                   class="form-control @error('color') is-invalid @enderror" 
                                                   value="{{ old('color', '#007bff') }}" required>
                                            @error('color')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Color que representa la categoría</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="descripcion">Descripción</label>
                                    <textarea name="descripcion" id="descripcion" 
                                              class="form-control @error('descripcion') is-invalid @enderror" 
                                              rows="3">{{ old('descripcion') }}</textarea>
                                    @error('descripcion')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Descripción breve de la categoría</small>
                                </div>

                                <div class="form-group">
                                    <label for="orden">Orden de Visualización</label>
                                    <input type="number" name="orden" id="orden" 
                                           class="form-control @error('orden') is-invalid @enderror" 
                                           value="{{ old('orden', 0) }}" min="0">
                                    @error('orden')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Orden en que aparece en la tienda (menor número = mayor prioridad)</small>
                                </div>

                                <div class="form-group">
                                    <label for="imagen">Imagen de la Categoría</label>
                                    <input type="file" name="imagen" id="imagen" 
                                           class="form-control-file @error('imagen') is-invalid @enderror" 
                                           accept="image/*">
                                    @error('imagen')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Imagen representativa de la categoría. Formatos: JPG, PNG, GIF. Máximo 2MB.</small>
                                </div>

                                <!-- Preview de imagen -->
                                <div id="imagen-preview" style="display: none;">
                                    <label>Vista Previa:</label>
                                    <div>
                                        <img id="preview-img" src="" alt="Preview" 
                                             style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid #ddd;">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- Estado -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-toggle-on"></i> Estado
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="activo" value="1" class="custom-control-input" 
                                           id="activo" {{ old('activo', true) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="activo">
                                        <strong>Categoría Activa</strong>
                                        <br><small class="text-muted">La categoría aparece en la tienda</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Preview de la categoría -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-eye"></i> Vista Previa
                                </h3>
                            </div>
                            <div class="card-body text-center">
                                <div id="categoria-preview">
                                    <div class="mb-2">
                                        <div id="preview-color" style="width: 40px; height: 40px; background-color: #007bff; 
                                                    border-radius: 50%; margin: 0 auto; border: 2px solid #ddd;"></div>
                                    </div>
                                    <h6 id="preview-nombre">Nombre de la categoría</h6>
                                    <p id="preview-descripcion" class="text-muted small">Descripción de la categoría</p>
                                </div>
                            </div>
                        </div>

                        <!-- Acciones -->
                        <div class="card">
                            <div class="card-body">
                                <button type="submit" class="btn btn-success btn-block">
                                    <i class="fas fa-save"></i> Crear Categoría
                                </button>
                                <a href="{{ route('admin.ecommerce.categorias.index') }}" class="btn btn-secondary btn-block">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Preview en tiempo real
    function actualizarPreview() {
        const nombre = $('#nombre').val() || 'Nombre de la categoría';
        const descripcion = $('#descripcion').val() || 'Descripción de la categoría';
        const color = $('#color').val();
        
        $('#preview-nombre').text(nombre);
        $('#preview-descripcion').text(descripcion);
        $('#preview-color').css('background-color', color);
    }

    // Eventos para actualizar preview
    $('#nombre, #descripcion, #color').on('input', actualizarPreview);

    // Preview de imagen
    $('#imagen').change(function() {
        const file = this.files[0];
        if (file) {
            // Validar tamaño
            if (file.size > 2048000) { // 2MB
                toastr.error('La imagen es muy grande. Máximo 2MB.');
                this.value = '';
                $('#imagen-preview').hide();
                return;
            }

            // Validar tipo
            if (!file.type.startsWith('image/')) {
                toastr.error('Por favor selecciona un archivo de imagen válido.');
                this.value = '';
                $('#imagen-preview').hide();
                return;
            }

            // Mostrar preview
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#preview-img').attr('src', e.target.result);
                $('#imagen-preview').show();
            };
            reader.readAsDataURL(file);
        } else {
            $('#imagen-preview').hide();
        }
    });

    // Generar slug automáticamente
    $('#nombre').on('input', function() {
        const nombre = $(this).val();
        const slug = nombre.toLowerCase()
                          .replace(/[^a-z0-9\s-]/g, '')
                          .replace(/\s+/g, '-')
                          .replace(/-+/g, '-')
                          .trim('-');
        
        // Mostrar el slug que se generará
        if (slug) {
            if (!$('#slug-preview').length) {
                $(this).after('<small id="slug-preview" class="text-muted">URL: ' + slug + '</small>');
            } else {
                $('#slug-preview').text('URL: ' + slug);
            }
        } else {
            $('#slug-preview').remove();
        }
    });

    // Validación del formulario
    $('form').on('submit', function(e) {
        const nombre = $('#nombre').val().trim();
        
        if (!nombre) {
            e.preventDefault();
            toastr.error('El nombre de la categoría es obligatorio');
            $('#nombre').focus();
            return false;
        }

        if (nombre.length < 2) {
            e.preventDefault();
            toastr.error('El nombre debe tener al menos 2 caracteres');
            $('#nombre').focus();
            return false;
        }
    });

    // Inicializar preview
    actualizarPreview();
});
</script>
@endpush
