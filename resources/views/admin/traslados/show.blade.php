@extends('adminlte::page')
@section('title', 'Detalle de Traslado')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1>Traslado #{{ $traslado->id }}</h1>
        </div>
        <div class="col-sm-6 text-right">
            <a href="{{ route('admin.traslados.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-md-4">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Información General</h3>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-unbordered mb-3">
                        <li class="list-group-item">
                            <b>Fecha</b> <span class="float-right">{{ $traslado->fecha }}</span>
                        </li>
                        <li class="list-group-item">
                            <b>Origen</b> <span
                                class="float-right text-danger"><b>{{ $traslado->origen->alm_nombre }}</b></span>
                        </li>
                        <li class="list-group-item">
                            <b>Destino</b> <span
                                class="float-right text-success"><b>{{ $traslado->destino_almacen->alm_nombre }}</b></span>
                        </li>
                        <li class="list-group-item">
                            <b>Estado</b>
                            <span
                                class="float-right badge badge-{{ $traslado->estado == 'COMPLETADO' ? 'success' : 'warning' }}">
                                {{ $traslado->estado }}
                            </span>
                        </li>
                        <li class="list-group-item">
                            <b>Usuario</b> <span class="float-right">{{ $traslado->usuario->name }}</span>
                        </li>
                    </ul>
                    <strong><i class="fas fa-comment mr-1"></i> Observaciones</strong>
                    <p class="text-muted">{{ $traslado->observaciones ?: 'Sin observaciones' }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Productos Trasladados</h3>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Unidad</th>
                                <th class="text-center">Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($traslado->detalles as $detalle)
                                <tr>
                                    <td>{{ $detalle->producto->prod_nombre }}</td>
                                    <td>{{ $detalle->unidad->medida->medida_nombre ?? '-' }}</td>
                                    <td class="text-center">{{ number_format($detalle->cantidad, 4) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
