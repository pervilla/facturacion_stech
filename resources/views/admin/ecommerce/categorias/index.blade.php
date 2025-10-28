@extends('layouts.admin')

@section('title', 'Categorías E-commerce')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Categorías E-commerce</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Inicio</a></li>
                        <li class="breadcrumb-item active">Categorías E-commerce</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <div class="row">
                        <div class="col-md-6">
                            <h3 class="card-title">
                                <i class="fas fa-tags"></i> Gestión de Categorías
                            </h3>
                        </div>
                        <div class="col-md-6 text-right">
                            <a href="{{ route('admin.ecommerce.categorias.create') }}" class="btn btn-success">
                                <i class="fas fa-plus"></i> Nueva Categoría
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if($categorias->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th width="60">Orden</th>
                                        <th width="80">Color</th>
                                        <th width="100">Imagen</th>
                                        <th>Nombre</th>
                                        <th>Descripción</th>
                                        <th width="100">Productos</th>
                                        <th width="100">Estado</th>
                                        <th width="150">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="categorias-sortable">
                                    @foreach($categorias as $categoria)
                                    <tr data-id="{{ $categoria->id }}">
                                        <td class="text-center">
                                            <span class="handle" style="cursor: move;">
                                                <i class="fas fa-grip-vertical"></i>
                                            </span>
                                            <small class="d-block">{{ $categoria->orden }}</small>
                                        </td>
                                        <td class="text-center">
                                            <div style="width: 30px; height: 30px; background-color: {{ $categoria->color }}; 
                                                        border-radius: 50%; margin: 0 auto; border: 2px solid #ddd;"></div>
                                            <small class="text-muted">{{ $categoria->color }}</small>
                                        </td>
                                        <td class="text-center">
                                            @if($categoria->imagen)
                                                <img src="{{ $categoria->imagen }}" alt="{{ $categoria->nombre }}" 
                                                     class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">
                                            @else
                                                <div class="bg-light d-flex align-items-center justify-content-center" 
                                                     style="width: 50px; height: 50px; border-radius: 4px;">
                                                    <i class="fas fa-image text-muted"></i>
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <strong>{{ $categoria->nombre }}</strong>
                                            <br><small class="text-muted">{{ $categoria->slug }}</small>
                                        </td>
                                        <td>
                                            <span class="text-muted">
                                                {{ Str::limit($categoria->descripcion, 80) }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-info">
                                                {{ $categoria->productos_count }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-{{ $categoria->activo ? 'success' : 'secondary' }} toggle-activo" 
                                                    data-id="{{ $categoria->id }}">
                                                <i class="fas fa-{{ $categoria->activo ? 'check' : 'times' }}"></i>
                                                {{ $categoria->activo ? 'Activa' : 'Inactiva' }}
                                            </button>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <a href="{{ route('admin.ecommerce.categorias.show', $categoria) }}" 
                                                   class="btn btn-sm btn-info" title="Ver productos">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('admin.ecommerce.categorias.edit', $categoria) }}" 
                                                   class="btn btn-sm btn-primary" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger eliminar-categoria" 
                                                        data-id="{{ $categoria->id }}" 
                                                        data-nombre="{{ $categoria->nombre }}"
                                                        data-productos="{{ $categoria->productos_count }}"
                                                        title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="fas fa-tags"></i>
                            <h5>No hay categorías creadas</h5>
                            <p class="text-muted">Crea tu primera categoría para organizar los productos del e-commerce</p>
                            <a href="{{ route('admin.ecommerce.categorias.create') }}" class="btn btn-success">
                                <i class="fas fa-plus"></i> Crear Primera Categoría
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal de confirmación para eliminar -->
<div class="modal fade" id="modalEliminar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Confirmar Eliminación</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas eliminar la categoría <strong id="categoria-nombre"></strong>?</p>
                <div id="advertencia-productos" class="alert alert-warning" style="display: none;">
                    <i class="fas fa-exclamation-triangle"></i>
                    Esta categoría tiene <strong id="cantidad-productos"></strong> productos asociados.
                    No se puede eliminar hasta que remuevas todos los productos de esta categoría.
                </div>
                <p class="text-muted">Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmarEliminar">Eliminar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
$(document).ready(function() {
    let categoriaAEliminar = null;

    // Sortable para ordenar categorías
    const sortable = Sortable.create(document.getElementById('categorias-sortable'), {
        handle: '.handle',
        animation: 150,
        onEnd: function(evt) {
            const categorias = [];
            $('#categorias-sortable tr').each(function(index) {
                const id = $(this).data('id');
                if (id) {
                    categorias.push({
                        id: id,
                        orden: index + 1
                    });
                }
            });

            // Enviar orden actualizado
            $.ajax({
                url: '{{ route("admin.ecommerce.categorias.index") }}/orden',
                method: 'POST',
                data: {
                    categorias: categorias,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    toastr.success(response.message);
                },
                error: function() {
                    toastr.error('Error al actualizar el orden');
                }
            });
        }
    });

    // Toggle activo
    $('.toggle-activo').click(function() {
        const id = $(this).data('id');
        
        $.ajax({
            url: `/admin/ecommerce/categorias/${id}/toggle-activo`,
            method: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                location.reload();
            }
        });
    });

    // Eliminar categoría
    $('.eliminar-categoria').click(function() {
        categoriaAEliminar = $(this).data('id');
        const nombre = $(this).data('nombre');
        const productos = $(this).data('productos');
        
        $('#categoria-nombre').text(nombre);
        
        if (productos > 0) {
            $('#cantidad-productos').text(productos);
            $('#advertencia-productos').show();
            $('#confirmarEliminar').prop('disabled', true).text('No se puede eliminar');
        } else {
            $('#advertencia-productos').hide();
            $('#confirmarEliminar').prop('disabled', false).text('Eliminar');
        }
        
        $('#modalEliminar').modal('show');
    });

    $('#confirmarEliminar').click(function() {
        if (categoriaAEliminar && !$(this).prop('disabled')) {
            $.ajax({
                url: `/admin/ecommerce/categorias/${categoriaAEliminar}`,
                method: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    $('#modalEliminar').modal('hide');
                    location.reload();
                }
            });
        }
    });

    // Limpiar modal al cerrar
    $('#modalEliminar').on('hidden.bs.modal', function() {
        categoriaAEliminar = null;
        $('#categoria-nombre').text('');
        $('#advertencia-productos').hide();
        $('#confirmarEliminar').prop('disabled', false).text('Eliminar');
    });
});
</script>
@endpush
