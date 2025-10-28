@extends('layouts.admin')

@section('title', 'Productos Disponibles - E-commerce')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Productos Disponibles</h1>
                    <p class="text-muted">Selecciona productos para agregar al e-commerce</p>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.ecommerce.productos.index') }}">Productos E-commerce</a></li>
                        <li class="breadcrumb-item active">Disponibles</li>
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
                                <i class="fas fa-plus-circle"></i> Agregar Productos al E-commerce
                            </h3>
                        </div>
                        <div class="col-md-6 text-right">
                            <a href="{{ route('admin.ecommerce.productos.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Volver a Productos
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filtros -->
                    <form method="GET" class="mb-4">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="text" name="buscar" class="form-control" 
                                           placeholder="Buscar por código o nombre..." 
                                           value="{{ request('buscar') }}">
                                    <div class="input-group-append">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Buscar
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 text-right">
                                <span class="badge badge-info badge-lg">
                                    {{ $productos->total() }} productos disponibles
                                </span>
                            </div>
                        </div>
                    </form>

                    <!-- Lista de productos -->
                    @if($productos->count() > 0)
                        <div class="row">
                            @foreach($productos as $producto)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0">
                                                <strong>{{ $producto->prod_codigo }}</strong>
                                            </h6>
                                            <span class="badge badge-{{ $producto->prod_stock > 0 ? 'success' : 'danger' }}">
                                                Stock: {{ $producto->prod_stock }}
                                            </span>
                                        </div>
                                        
                                        <p class="card-text text-muted small mb-2">
                                            {{ Str::limit($producto->prod_nombre, 80) }}
                                        </p>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <strong class="text-primary">
                                                    S/ {{ number_format($producto->prod_precio_venta_1, 2) }}
                                                </strong>
                                                @if($producto->prod_precio_venta_2 && $producto->prod_precio_venta_2 != $producto->prod_precio_venta_1)
                                                    <br>
                                                    <small class="text-muted">
                                                        Precio 2: S/ {{ number_format($producto->prod_precio_venta_2, 2) }}
                                                    </small>
                                                @endif
                                            </div>
                                            <div class="text-right">
                                                @if($producto->categoria)
                                                    <small class="badge badge-secondary">
                                                        {{ $producto->categoria->cat_nombre }}
                                                    </small>
                                                @endif
                                            </div>
                                        </div>
                                        
                                        <div class="text-center">
                                            <button type="button" 
                                                    class="btn btn-success btn-sm agregar-producto" 
                                                    data-id="{{ $producto->prod_id }}"
                                                    data-nombre="{{ $producto->prod_nombre }}"
                                                    {{ $producto->prod_stock <= 0 ? 'disabled' : '' }}>
                                                <i class="fas fa-plus"></i> 
                                                {{ $producto->prod_stock > 0 ? 'Agregar al E-commerce' : 'Sin Stock' }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <!-- Paginación -->
                        @if($productos->hasPages())
                            <div class="d-flex justify-content-center mt-4">
                                {{ $productos->appends(request()->query())->links() }}
                            </div>
                        @endif
                    @else
                        <div class="empty-state">
                            <i class="fas fa-search"></i>
                            <h5>No se encontraron productos</h5>
                            <p class="text-muted">
                                @if(request('buscar'))
                                    No hay productos que coincidan con "{{ request('buscar') }}"
                                @else
                                    Todos los productos ya están agregados al e-commerce
                                @endif
                            </p>
                            @if(request('buscar'))
                                <a href="{{ route('admin.ecommerce.productos.disponibles') }}" class="btn btn-primary">
                                    <i class="fas fa-list"></i> Ver Todos los Productos
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal de confirmación -->
<div class="modal fade" id="modalAgregar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Agregar Producto al E-commerce</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>¿Estás seguro de que deseas agregar este producto al e-commerce?</p>
                <div class="alert alert-info">
                    <strong id="producto-nombre"></strong>
                </div>
                <p class="text-muted">
                    Podrás configurar los detalles del producto (precio online, categorías, imágenes, etc.) 
                    después de agregarlo.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" id="confirmarAgregar">
                    <i class="fas fa-plus"></i> Agregar Producto
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let productoAgregar = null;

    // Agregar producto
    $('.agregar-producto').click(function() {
        productoAgregar = $(this).data('id');
        const nombre = $(this).data('nombre');
        
        $('#producto-nombre').text(nombre);
        $('#modalAgregar').modal('show');
    });

    $('#confirmarAgregar').click(function() {
        if (productoAgregar) {
            const btn = $(this);
            const originalText = btn.html();
            
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Agregando...');
            
            $.ajax({
                url: `/admin/ecommerce/productos/${productoAgregar}/agregar`,
                method: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    $('#modalAgregar').modal('hide');
                    toastr.success('Producto agregado exitosamente');
                    
                    // Remover la tarjeta del producto
                    $(`.agregar-producto[data-id="${productoAgregar}"]`).closest('.col-md-6').fadeOut();
                    
                    // Actualizar contador
                    const contador = $('.badge-info');
                    const actual = parseInt(contador.text().split(' ')[0]);
                    contador.text(`${actual - 1} productos disponibles`);
                },
                error: function(xhr) {
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        toastr.error(xhr.responseJSON.message);
                    } else {
                        toastr.error('Error al agregar el producto');
                    }
                },
                complete: function() {
                    btn.prop('disabled', false).html(originalText);
                }
            });
        }
    });

    // Limpiar modal al cerrar
    $('#modalAgregar').on('hidden.bs.modal', function() {
        productoAgregar = null;
        $('#producto-nombre').text('');
    });
});
</script>
@endpush
