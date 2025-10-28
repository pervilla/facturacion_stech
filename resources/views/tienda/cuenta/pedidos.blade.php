@extends('layouts.tienda')

@section('title', 'Mis Pedidos')

@section('content')
<div class="container py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            @include('tienda.cuenta.partials.sidebar')
        </div>

        <!-- Contenido principal -->
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="fas fa-shopping-bag me-2"></i>Mis Pedidos
                    </h4>
                </div>
                <div class="card-body">
                    <p class="text-muted">Aquí aparecerán tus pedidos cuando realices tu primera compra.</p>
                    
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-bag fa-4x text-muted mb-3"></i>
                        <h5>No tienes pedidos aún</h5>
                        <p class="text-muted">¡Explora nuestros productos y realiza tu primera compra!</p>
                        <a href="{{ route('tienda.productos.index') }}" class="btn btn-primary">
                            <i class="fas fa-pills me-2"></i>Ver Productos
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
