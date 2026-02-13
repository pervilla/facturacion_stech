@extends('layouts.admin')

@section('title', 'Productos E-commerce')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Productos E-commerce</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Inicio</a></li>
                            <li class="breadcrumb-item active">Productos E-commerce</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <!-- Filtros y acciones -->
                <div class="card">
                    <div class="card-header">
                        <div class="row">
                            <div class="col-md-6">
                                <h3 class="card-title">
                                    <i class="fas fa-shopping-cart"></i> Gestión de Productos
                                </h3>
                            </div>
                            <div class="col-md-6 text-right">
                                <a href="{{ route('admin.ecommerce.productos.disponibles') }}" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Agregar Productos
                                </a>
                                <a href="{{ route('admin.ecommerce.categorias.index') }}" class="btn btn-info">
                                    <i class="fas fa-tags"></i> Categorías
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filtros -->
                        <form method="GET" class="mb-3">
                            <div class="row">
                                <div class="col-md-3">
                                    <input type="text" name="buscar" class="form-control"
                                        placeholder="Buscar producto..." value="{{ request('buscar') }}">
                                </div>
                                <div class="col-md-2">
                                    <select name="categoria" class="form-control">
                                        <option value="">Todas las categorías</option>
                                        @foreach ($categorias as $categoria)
                                            <option value="{{ $categoria->id }}"
                                                {{ request('categoria') == $categoria->id ? 'selected' : '' }}>
                                                {{ $categoria->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="estado" class="form-control">
                                        <option value="">Todos los estados</option>
                                        <option value="activo" {{ request('estado') == 'activo' ? 'selected' : '' }}>Activos
                                        </option>
                                        <option value="inactivo" {{ request('estado') == 'inactivo' ? 'selected' : '' }}>
                                            Inactivos</option>
                                        <option value="destacado" {{ request('estado') == 'destacado' ? 'selected' : '' }}>
                                            Destacados</option>
                                        <option value="banner" {{ request('estado') == 'banner' ? 'selected' : '' }}>Banner
                                            Principal</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filtrar
                                    </button>
                                </div>
                                <div class="col-md-3 text-right">
                                    <span class="badge badge-info">{{ $productos->total() }} productos</span>
                                </div>
                            </div>
                        </form>

                        <!-- Tabla de productos -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th width="60">Orden</th>
                                        <th width="80">Imagen</th>
                                        <th>Producto</th>
                                        <th width="100">Precio</th>
                                        <th width="80">Stock</th>
                                        <th width="120">Estado</th>
                                        <th width="120">Destacado</th>
                                        <th width="100">Banner</th>
                                        <th width="150">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="productos-sortable">
                                    @forelse($productos as $producto)
                                        <tr data-id="{{ $producto->id }}">
                                            <td class="text-center">
                                                <span class="handle" style="cursor: move;">
                                                    <i class="fas fa-grip-vertical"></i>
                                                </span>
                                                <small class="d-block">{{ $producto->orden }}</small>
                                            </td>
                                            <td class="text-center">
                                                <img src="{{ $producto->imagen_principal }}"
                                                    alt="{{ $producto->nombre_completo }}" class="img-thumbnail"
                                                    style="width: 50px; height: 50px; object-fit: cover;">
                                            </td>
                                            <td>
                                                <strong>{{ $producto->codigo }}</strong><br>
                                                <span class="text-muted">{{ $producto->nombre_completo }}</span>
                                                @if ($producto->categorias->count() > 0)
                                                    <br>
                                                    @foreach ($producto->categorias as $categoria)
                                                        <span
                                                            class="badge badge-secondary badge-sm">{{ $categoria->nombre }}</span>
                                                    @endforeach
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                <strong>S/ {{ number_format($producto->precio_final, 2) }}</strong>
                                                @if ($producto->precio_online)
                                                    <br><small class="text-success">Precio online</small>
                                                @else
                                                    @php
                                                        $primeraUnidad = $producto->producto->unidades()->first();
                                                    @endphp
                                                    @if ($primeraUnidad)
                                                        <br><small class="text-muted">Precio unidad: S/
                                                            {{ number_format($primeraUnidad->precio, 2) }}</small>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <span
                                                    class="badge badge-{{ $producto->tiene_stock ? 'success' : 'danger' }}">
                                                    {{ $producto->stock_disponible }}
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <button type="button"
                                                    class="btn btn-sm btn-{{ $producto->activo ? 'success' : 'secondary' }} toggle-activo"
                                                    data-id="{{ $producto->id }}">
                                                    <i class="fas fa-{{ $producto->activo ? 'check' : 'times' }}"></i>
                                                    {{ $producto->activo ? 'Activo' : 'Inactivo' }}
                                                </button>
                                            </td>
                                            <td class="text-center">
                                                <button type="button"
                                                    class="btn btn-sm btn-{{ $producto->destacado ? 'warning' : 'outline-warning' }} toggle-destacado"
                                                    data-id="{{ $producto->id }}">
                                                    <i class="fas fa-star"></i>
                                                    {{ $producto->destacado ? 'Sí' : 'No' }}
                                                </button>
                                            </td>
                                            <td class="text-center">
                                                <button type="button"
                                                    class="btn btn-sm btn-{{ $producto->banner_principal ? 'danger' : 'outline-danger' }} toggle-banner"
                                                    data-id="{{ $producto->id }}">
                                                    <i class="fas fa-flag"></i>
                                                    {{ $producto->banner_principal ? 'Sí' : 'No' }}
                                                </button>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group">
                                                    <a href="{{ route('admin.ecommerce.productos.edit', $producto) }}"
                                                        class="btn btn-sm btn-primary" title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-danger eliminar-producto"
                                                        data-id="{{ $producto->id }}" title="Eliminar">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center py-4">
                                                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                                <h5 class="text-muted">No hay productos en el e-commerce</h5>
                                                <a href="{{ route('admin.ecommerce.productos.disponibles') }}"
                                                    class="btn btn-success">
                                                    <i class="fas fa-plus"></i> Agregar Productos
                                                </a>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Paginación -->
                        @if ($productos->hasPages())
                            <div class="d-flex justify-content-center">
                                {{ $productos->appends(request()->query())->links() }}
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
                    <p>¿Estás seguro de que deseas eliminar este producto del e-commerce?</p>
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

@section('adminlte_js')
    @parent
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        $(document).ready(function() {
            let productoAEliminar = null;

            // Sortable para ordenar productos
            const sortable = Sortable.create(document.getElementById('productos-sortable'), {
                handle: '.handle',
                animation: 150,
                onEnd: function(evt) {
                    const productos = [];
                    $('#productos-sortable tr').each(function(index) {
                        const id = $(this).data('id');
                        if (id) {
                            productos.push({
                                id: id,
                                orden: index + 1
                            });
                        }
                    });

                    // Enviar orden actualizado
                    $.ajax({
                        url: '{{ route('admin.ecommerce.productos.orden') }}',
                        method: 'POST',
                        data: {
                            productos: productos,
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
                const btn = $(this);

                $.ajax({
                    url: `/admin/ecommerce/productos/${id}/toggle-activo`,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        location.reload();
                    }
                });
            });

            // Toggle destacado
            $('.toggle-destacado').click(function() {
                const id = $(this).data('id');

                $.ajax({
                    url: `/admin/ecommerce/productos/${id}/toggle-destacado`,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        location.reload();
                    }
                });
            });

            // Toggle banner
            $('.toggle-banner').click(function() {
                const id = $(this).data('id');

                $.ajax({
                    url: `/admin/ecommerce/productos/${id}/toggle-banner`,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        location.reload();
                    }
                });
            });

            // Eliminar producto
            $('.eliminar-producto').click(function() {
                productoAEliminar = $(this).data('id');
                $('#modalEliminar').modal('show');
            });

            $('#confirmarEliminar').click(function() {
                console.log('Confirmar eliminar. ID:', productoAEliminar);
                if (productoAEliminar) {
                    $.ajax({
                        url: `/admin/ecommerce/productos/${productoAEliminar}`,
                        method: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            $('#modalEliminar').modal('hide');
                            location.reload();
                        },
                        error: function(xhr) {
                            console.error('Error delete:', xhr);
                            toastr.error('Error al eliminar: ' + xhr.responseText);
                        }
                    });
                } else {
                    console.error('No ID to delete');
                    toastr.error('Error: No se identificó el producto a eliminar');
                }
            });
        });
    </script>
@stop
