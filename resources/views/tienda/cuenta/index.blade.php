@extends('layouts.tienda')

@section('title', 'Mi Cuenta')

@section('content')
<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('tienda.index') }}">Inicio</a></li>
            <li class="breadcrumb-item active">Mi Cuenta</li>
        </ol>
    </nav>

    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            @include('tienda.cuenta.partials.sidebar')
        </div>

        <!-- Contenido principal -->
        <div class="col-lg-9">
            <!-- Bienvenida -->
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="card-title">
                        ¡Hola, {{ auth('cliente')->user()->nombre }}! 👋
                    </h2>
                    <p class="card-text text-muted">
                        Bienvenido a tu panel de control. Desde aquí puedes gestionar tus pedidos, 
                        direcciones, favoritos y mucho más.
                    </p>
                </div>
            </div>

            <!-- Estadísticas -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card text-center bg-primary text-white">
                        <div class="card-body">
                            <i class="fas fa-shopping-bag fa-2x mb-2"></i>
                            <h4 class="card-title">{{ auth('cliente')->user()->total_pedidos }}</h4>
                            <p class="card-text">Pedidos Realizados</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center bg-success text-white">
                        <div class="card-body">
                            <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                            <h4 class="card-title">S/ {{ number_format(auth('cliente')->user()->total_compras, 2) }}</h4>
                            <p class="card-text">Total Comprado</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center bg-warning text-white">
                        <div class="card-body">
                            <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                            <h4 class="card-title">{{ auth('cliente')->user()->items_en_carrito }}</h4>
                            <p class="card-text">Items en Carrito</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center bg-info text-white">
                        <div class="card-body">
                            <i class="fas fa-heart fa-2x mb-2"></i>
                            <h4 class="card-title">0</h4>
                            <p class="card-text">Favoritos</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Acciones rápidas -->
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-shopping-cart fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Continuar Comprando</h5>
                            <p class="card-text">Explora nuestro catálogo y encuentra los productos que necesitas</p>
                            <a href="{{ route('tienda.productos.index') }}" class="btn btn-primary">
                                Ver Productos
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-history fa-3x text-success mb-3"></i>
                            <h5 class="card-title">Mis Pedidos</h5>
                            <p class="card-text">Revisa el estado de tus pedidos y tu historial de compras</p>
                            <a href="{{ route('tienda.cuenta.pedidos') }}" class="btn btn-success">
                                Ver Pedidos
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información de la cuenta -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Información de la Cuenta</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Nombre:</strong> {{ auth('cliente')->user()->nombre_completo }}</p>
                            <p><strong>Email:</strong> {{ auth('cliente')->user()->email }}</p>
                            @if(auth('cliente')->user()->telefono)
                                <p><strong>Teléfono:</strong> {{ auth('cliente')->user()->telefono }}</p>
                            @endif
                        </div>
                        <div class="col-md-6">
                            @if(auth('cliente')->user()->dni)
                                <p><strong>DNI:</strong> {{ auth('cliente')->user()->dni }}</p>
                            @endif
                            <p><strong>Miembro desde:</strong> {{ auth('cliente')->user()->created_at->format('d/m/Y') }}</p>
                            <p><strong>Último acceso:</strong> 
                                {{ auth('cliente')->user()->ultimo_acceso ? auth('cliente')->user()->ultimo_acceso->diffForHumans() : 'Ahora' }}
                            </p>
                        </div>
                    </div>
                    <div class="text-end">
                        <a href="{{ route('tienda.cuenta.perfil') }}" class="btn btn-outline-primary">
                            <i class="fas fa-edit me-2"></i>Editar Perfil
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
