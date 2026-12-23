@extends('adminlte::page')
@section('title', 'Bienvenido')

@section('content_header')
    <div class="modern-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="dashboard-title">
                    <i class="fas fa-home text-white mr-2"></i>
                    Bienvenido al Sistema
                </h1>
                <p class="dashboard-subtitle">{{ auth()->user()->name }}</p>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('css/admin/global.css') }}">
    <style>
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }
        .welcome-icon {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.9;
        }
        .quick-access-card {
            border-radius: 10px;
            transition: transform 0.3s, box-shadow 0.3s;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .quick-access-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .quick-access-icon {
            font-size: 40px;
            margin-bottom: 15px;
        }
    </style>
@stop

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="welcome-card">
                <div class="welcome-icon">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h2>¡Hola, {{ auth()->user()->name }}!</h2>
                <p class="lead mb-0">Bienvenido al sistema de facturación</p>
            </div>
        </div>
    </div>

    @if (auth()->user()->can('produccion.solicitar'))
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="background:linear-gradient(135deg,#c2410c,#f59e0b);color:#fff;">
                    <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
                        <div class="mb-2 mb-md-0">
                            <h4 class="mb-1"><i class="fas fa-clipboard-list mr-2"></i> Pedir Producción</h4>
                            <p class="mb-0">Elige productos y envía tu requerimiento de producción desde tu celular.</p>
                        </div>
                        <a href="{{ route('admin.pedidos-produccion.index') }}" class="btn btn-light font-weight-bold">
                            <i class="fas fa-arrow-right mr-1"></i> Ir a Pedir Producción
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-md-4">
            <div class="card quick-access-card">
                <div class="card-body text-center">
                    <div class="quick-access-icon text-primary">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h5 class="card-title">Realizar Venta</h5>
                    <p class="card-text text-muted">Accede al módulo de ventas</p>
                    <a href="{{ url('admin/vender') }}" class="btn btn-primary">
                        <i class="fas fa-arrow-right mr-1"></i> Ir a Ventas
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card quick-access-card">
                <div class="card-body text-center">
                    <div class="quick-access-icon text-success">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <h5 class="card-title">Comprobantes</h5>
                    <p class="card-text text-muted">Ver comprobantes emitidos</p>
                    <a href="{{ url('admin/comprobantes') }}" class="btn btn-success">
                        <i class="fas fa-arrow-right mr-1"></i> Ver Comprobantes
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card quick-access-card">
                <div class="card-body text-center">
                    <div class="quick-access-icon text-info">
                        <i class="fas fa-box"></i>
                    </div>
                    <h5 class="card-title">Productos</h5>
                    <p class="card-text text-muted">Consultar inventario</p>
                    <a href="{{ url('admin/productos') }}" class="btn btn-info">
                        <i class="fas fa-arrow-right mr-1"></i> Ver Productos
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle mr-2"></i>
                        Información del Sistema
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5><i class="fas fa-user text-primary mr-2"></i>Tu Perfil</h5>
                            <ul class="list-unstyled">
                                <li><strong>Nombre:</strong> {{ auth()->user()->name }}</li>
                                <li><strong>Email:</strong> {{ auth()->user()->email }}</li>
                                <li><strong>Rol:</strong> 
                                    @foreach(auth()->user()->roles as $role)
                                        <span class="badge badge-info">{{ $role->name }}</span>
                                    @endforeach
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5><i class="fas fa-clock text-success mr-2"></i>Acceso</h5>
                            <ul class="list-unstyled">
                                <li><strong>Último acceso:</strong> {{ now()->format('d/m/Y H:i') }}</li>
                                <li><strong>Estado:</strong> <span class="badge badge-success">Activo</span></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
