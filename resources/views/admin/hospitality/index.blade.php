@extends('adminlte::page')

@section('title', 'Módulo Hospitalidad')

@section('content_header')
    <h1>Módulo de Hospitalidad</h1>
@stop

@section('content')
<div class="row">
    @foreach($tiposServicio as $tipo)
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ $tipo->nombre }}</h3>
            </div>
            <div class="card-body">
                <p>{{ $tipo->descripcion }}</p>
                <div class="row">
                    <div class="col-md-4">
                        <div class="info-box bg-success">
                            <span class="info-box-icon"><i class="fas fa-check"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Disponibles</span>
                                <span class="info-box-number">{{ $tipo->unidadesServicio->where('estado', 'disponible')->count() }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-box bg-warning">
                            <span class="info-box-icon"><i class="fas fa-users"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Ocupadas</span>
                                <span class="info-box-number">{{ $tipo->unidadesServicio->where('estado', 'ocupado')->count() }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-box bg-info">
                            <span class="info-box-icon"><i class="fas fa-calendar"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Reservadas</span>
                                <span class="info-box-number">{{ $tipo->unidadesServicio->where('estado', 'reservado')->count() }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <a href="{{ route('hospitality.unidades', $tipo->id) }}" class="btn btn-primary">
                    Ver {{ $tipo->nombre }}
                </a>
            </div>
        </div>
    </div>
    @endforeach
</div>
@stop