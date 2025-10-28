@extends('adminlte::page')

@section('title', 'Seguridad del Sistema')

@section('content_header')
    <h1>Seguridad del Sistema</h1>
@stop

@section('content')
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $stats['usuarios'] }}</h3>
                <p>Usuarios Totales</p>
            </div>
            <div class="icon">
                <i class="fas fa-users"></i>
            </div>
            <a href="{{ route('admin.seguridad.usuarios') }}" class="small-box-footer">
                Gestionar <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $stats['activos'] }}</h3>
                <p>Usuarios Activos</p>
            </div>
            <div class="icon">
                <i class="fas fa-user-check"></i>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $stats['roles'] }}</h3>
                <p>Roles del Sistema</p>
            </div>
            <div class="icon">
                <i class="fas fa-user-tag"></i>
            </div>
            <a href="{{ route('admin.seguridad.roles') }}" class="small-box-footer">
                Gestionar <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3>{{ $stats['permisos'] }}</h3>
                <p>Permisos</p>
            </div>
            <div class="icon">
                <i class="fas fa-key"></i>
            </div>
            <a href="{{ route('admin.seguridad.permisos') }}" class="small-box-footer">
                Gestionar <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Accesos Rápidos</h3>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <a href="{{ route('admin.seguridad.usuarios') }}" class="list-group-item list-group-item-action">
                        <i class="fas fa-users text-primary"></i> Gestión de Usuarios
                        <small class="text-muted d-block">Crear, editar y desactivar usuarios</small>
                    </a>
                    <a href="{{ route('admin.seguridad.roles') }}" class="list-group-item list-group-item-action">
                        <i class="fas fa-user-tag text-warning"></i> Gestión de Roles
                        <small class="text-muted d-block">Administrar roles y asignar permisos</small>
                    </a>
                    <a href="{{ route('admin.seguridad.permisos') }}" class="list-group-item list-group-item-action">
                        <i class="fas fa-key text-danger"></i> Gestión de Permisos
                        <small class="text-muted d-block">Crear y administrar permisos del sistema</small>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Información del Sistema</h3>
            </div>
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-6">Usuario Actual:</dt>
                    <dd class="col-sm-6">{{ auth()->user()->name }}</dd>
                    
                    <dt class="col-sm-6">Rol:</dt>
                    <dd class="col-sm-6">
                        @foreach(auth()->user()->roles as $role)
                            <span class="badge badge-primary">{{ $role->name }}</span>
                        @endforeach
                    </dd>
                    
                    <dt class="col-sm-6">Último Acceso:</dt>
                    <dd class="col-sm-6">{{ auth()->user()->ultimo_acceso ? auth()->user()->ultimo_acceso->format('d/m/Y H:i') : 'N/A' }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@stop