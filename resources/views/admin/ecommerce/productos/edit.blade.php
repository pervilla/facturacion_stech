@extends('layouts.admin')

@section('title', 'Editar Producto E-commerce')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Editar Producto E-commerce</h1>
                        <p class="text-muted">{{ $producto->codigo }} - {{ $producto->nombre_completo }}</p>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Inicio</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.ecommerce.productos.index') }}">Productos
                                    E-commerce</a></li>
                            <li class="breadcrumb-item active">Editar</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <form action="{{ route('admin.ecommerce.productos.update', $producto) }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    @method('PUT')


                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                            <h5><i class="icon fas fa-ban"></i> Error de Validación!</h5>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="row">
                        <!-- Información del producto -->
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-edit"></i> Información del Producto
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <!-- Información del producto original (solo lectura) -->
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Código del Producto</label>
                                            <input type="text" class="form-control" value="{{ $producto->codigo }}"
                                                readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Stock Disponible</label>
                                            <input type="text" class="form-control"
                                                value="{{ $producto->stock_disponible }}" readonly>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Nombre del Producto</label>
                                        <input type="text" class="form-control" value="{{ $producto->nombre_completo }}"
                                            readonly>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Precio Original</label>
                                            <input type="text" class="form-control"
                                                value="S/ {{ number_format($producto->producto->prod_precio_venta_1, 2) }}"
                                                readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Precio Online <span
                                                    class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text">S/</span>
                                                </div>
                                                <input type="number" name="precio_online"
                                                    class="form-control @error('precio_online') is-invalid @enderror"
                                                    value="{{ old('precio_online', $producto->precio_online) }}"
                                                    step="0.01" min="0"
                                                    placeholder="Dejar vacío para usar precio original">
                                            </div>
                                            @error('precio_online')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Si no especificas un precio, se usará el precio
                                                original del producto</small>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Stock Mínimo</label>
                                            <input type="number" name="stock_minimo"
                                                class="form-control @error('stock_minimo') is-invalid @enderror"
                                                value="{{ old('stock_minimo', $producto->stock_minimo) }}" min="0">
                                            @error('stock_minimo')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Stock mínimo para mostrar el producto como
                                                disponible</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Orden de Visualización</label>
                                            <input type="number" name="orden"
                                                class="form-control @error('orden') is-invalid @enderror"
                                                value="{{ old('orden', $producto->orden) }}" min="0">
                                            @error('orden')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Orden en que aparece en la tienda (menor número =
                                                mayor prioridad)</small>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Descripción Corta</label>
                                        <input type="text" name="descripcion_corta"
                                            class="form-control @error('descripcion_corta') is-invalid @enderror"
                                            value="{{ old('descripcion_corta', $producto->descripcion_corta) }}"
                                            maxlength="255">
                                        @error('descripcion_corta')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted">Descripción breve que aparece en las listas de
                                            productos</small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Descripción Detallada</label>
                                        <textarea name="descripcion_larga" class="form-control @error('descripcion_larga') is-invalid @enderror"
                                            rows="4">{{ old('descripcion_larga', $producto->descripcion_larga) }}</textarea>
                                        @error('descripcion_larga')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted">Descripción completa que aparece en la página del
                                            producto</small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Etiquetas (Tags)</label>
                                        <input type="text" name="tags"
                                            class="form-control @error('tags') is-invalid @enderror"
                                            value="{{ old('tags', is_array($producto->tags) ? implode(', ', $producto->tags) : '') }}"
                                            placeholder="vitamina, salud, bienestar">
                                        @error('tags')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted">Separar con comas. Ayudan en las búsquedas</small>
                                    </div>

                                    <!-- Categorías -->
                                    <div class="mb-3">
                                        <label class="form-label">Categorías</label>
                                        <div class="row">
                                            @foreach ($categorias as $categoria)
                                                <div class="col-md-6 col-lg-4 mb-2">
                                                    <div class="custom-control custom-checkbox">
                                                        <input type="checkbox" name="categorias[]"
                                                            value="{{ $categoria->id }}" class="custom-control-input"
                                                            id="categoria_{{ $categoria->id }}"
                                                            {{ in_array($categoria->id, $categoriasSeleccionadas) ? 'checked' : '' }}>
                                                        <label class="custom-control-label"
                                                            for="categoria_{{ $categoria->id }}">
                                                            <span class="badge"
                                                                style="background-color: {{ $categoria->color }}; color: white;">
                                                                {{ $categoria->nombre }}
                                                            </span>
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        @error('categorias')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- Imágenes -->
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-images"></i> Imágenes del Producto
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <!-- Imágenes actuales -->
                                    @if ($producto->imagenes && count($producto->imagenes) > 0)
                                        <div class="mb-3">
                                            <label class="form-label">Imágenes Actuales</label>
                                            <div class="row" id="imagenes-actuales">
                                                @foreach ($producto->imagenes as $index => $imagen)
                                                    <div class="col-md-3 mb-3" data-index="{{ $index }}">
                                                        <div class="card">
                                                            <img src="{{ $imagen }}" class="card-img-top"
                                                                style="height: 150px; object-fit: cover;">
                                                            <div class="card-body p-2 text-center">
                                                                <button type="button"
                                                                    class="btn btn-danger btn-sm eliminar-imagen"
                                                                    data-index="{{ $index }}">
                                                                    <i class="fas fa-trash"></i> Eliminar
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Subir nuevas imágenes -->
                                    <div class="mb-3">
                                        <label class="form-label">Agregar Nuevas Imágenes</label>
                                        <input type="file" name="imagenes[]"
                                            class="form-control @error('imagenes.*') is-invalid @enderror" multiple
                                            accept="image/*">
                                        @error('imagenes.*')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted">Puedes seleccionar múltiples imágenes. Formatos: JPG,
                                            PNG, GIF. Máximo 2MB por imagen.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Panel lateral -->
                        <div class="col-md-4">
                            <!-- Estados -->
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-toggle-on"></i> Estados
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <div class="custom-control custom-switch mb-3">
                                        <input type="checkbox" name="activo" value="1"
                                            class="custom-control-input" id="activo"
                                            {{ old('activo', $producto->activo) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="activo">
                                            <strong>Producto Activo</strong>
                                            <br><small class="text-muted">El producto aparece en la tienda</small>
                                        </label>
                                    </div>

                                    <div class="custom-control custom-switch mb-3">
                                        <input type="checkbox" name="destacado" value="1"
                                            class="custom-control-input" id="destacado"
                                            {{ old('destacado', $producto->destacado) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="destacado">
                                            <strong>Producto Destacado</strong>
                                            <br><small class="text-muted">Aparece en la sección de destacados</small>
                                        </label>
                                    </div>

                                    <div class="custom-control custom-switch mb-3">
                                        <input type="checkbox" name="banner_principal" value="1"
                                            class="custom-control-input" id="banner_principal"
                                            {{ old('banner_principal', $producto->banner_principal) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="banner_principal">
                                            <strong>Banner Principal</strong>
                                            <br><small class="text-muted">Aparece en el banner de la página
                                                principal</small>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Información adicional -->
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-info-circle"></i> Información
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <p><strong>Creado:</strong> {{ $producto->created_at->format('d/m/Y H:i') }}</p>
                                    <p><strong>Actualizado:</strong> {{ $producto->updated_at->format('d/m/Y H:i') }}</p>
                                    <p><strong>Slug:</strong> <code>{{ $producto->slug }}</code></p>
                                    @if ($producto->categorias->count() > 0)
                                        <p><strong>Categorías actuales:</strong></p>
                                        <div>
                                            @foreach ($producto->categorias as $categoria)
                                                <span class="badge"
                                                    style="background-color: {{ $categoria->color }}; color: white;">
                                                    {{ $categoria->nombre }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Acciones -->
                            <div class="card">
                                <div class="card-body">
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fas fa-save"></i> Guardar Cambios
                                    </button>
                                    <a href="{{ route('admin.ecommerce.productos.index') }}"
                                        class="btn btn-secondary btn-block">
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

@section('adminlte_js')
    @parent
    <script>
        $(document).ready(function() {
            // Eliminar imagen
            $('.eliminar-imagen').click(function() {
                const index = $(this).data('index');
                const card = $(this).closest('[data-index]');

                Swal.fire({
                    title: '¿Eliminar imagen?',
                    text: 'Esta acción no se puede deshacer',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ route('admin.ecommerce.productos.eliminar-imagen', ['producto' => $producto->id, 'indice' => '__INDEX__']) }}`
                                .replace('__INDEX__', index),
                            method: 'DELETE',
                            data: {
                                _token: '{{ csrf_token() }}'
                            },
                            success: function(response) {
                                toastr.success('Imagen eliminada correctamente');
                                setTimeout(function() {
                                    window.location.reload();
                                }, 1000);
                            },
                            error: function() {
                                toastr.error('Error al eliminar la imagen');
                            }
                        });
                    }
                });
            });

            // Validación del formulario
            $('form').on('submit', function(e) {
                const precioOnline = $('input[name="precio_online"]').val();
                const precioOriginal = {{ $producto->producto->prod_precio_venta_1 ?? 0 }};

                if (precioOnline && parseFloat(precioOnline) <= 0) {
                    e.preventDefault();
                    toastr.error('El precio online debe ser mayor a 0');
                    return false;
                }
            });

            // Preview de imágenes
            $('input[name="imagenes[]"]').change(function() {
                const files = this.files;
                if (files.length > 0) {
                    let totalSize = 0;
                    for (let i = 0; i < files.length; i++) {
                        totalSize += files[i].size;
                        if (files[i].size > 2048000) { // 2MB
                            toastr.error(
                                `La imagen ${files[i].name} es muy grande. Máximo 2MB por imagen.`);
                            this.value = '';
                            return;
                        }
                    }

                    if (files.length > 5) {
                        toastr.warning('Máximo 5 imágenes por vez');
                    }
                }
            });
        });
    </script>
@stop
