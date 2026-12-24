@extends('adminlte::page')

@section('title', 'Reporte de Caja Chica')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Reporte de Caja Chica</h1>
        <div>
            <a href="{{ route('admin.caja_chica.index', request()->query()) }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
            <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Imprimir</button>
        </div>
    </div>
@stop

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.caja_chica.reporte') }}" class="form-inline mb-3">
                <label class="mr-2">Desde</label>
                <input type="date" name="fecha_inicio" class="form-control form-control-sm mr-2" value="{{ request('fecha_inicio') }}">
                <label class="mr-2">Hasta</label>
                <input type="date" name="fecha_fin" class="form-control form-control-sm mr-2" value="{{ request('fecha_fin') }}">
                <input type="hidden" name="empresa_id" value="{{ request('empresa_id') }}">
                <input type="hidden" name="responsable_id" value="{{ request('responsable_id') }}">
                <input type="hidden" name="estado" value="{{ request('estado') }}">
                <button class="btn btn-sm btn-primary">Filtrar</button>
            </form>

            @foreach ($cajas as $caja)
                <h5 class="mt-3">{{ $caja->nombre }}
                    <small class="text-muted">({{ optional($caja->empresa)->nombre_comercial ?? optional($caja->empresa)->empresa ?? '' }})</small>
                </h5>
                <div class="row mb-2">
                    <div class="col-md-4"><strong>Estado:</strong> {{ $caja->estado }}</div>
                    <div class="col-md-4"><strong>Saldo sistema:</strong> S/ {{ number_format((float) $caja->saldo, 2) }}</div>
                    <div class="col-md-4"><strong>Responsable:</strong> {{ $caja->responsable->name ?? '-' }}</div>
                </div>
                <table class="table table-sm table-bordered">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Concepto</th>
                            <th>Usuario</th>
                            <th class="text-right">Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movimientos->where('caja_chica_id', $caja->id) as $mov)
                            <tr>
                                <td>{{ $mov->created_at ? $mov->created_at->format('d/m/Y H:i') : '-' }}</td>
                                <td>{{ $mov->tipo }}</td>
                                <td>{{ $mov->concepto }}</td>
                                <td>{{ $mov->usuario->name ?? '-' }}</td>
                                <td class="text-right">S/ {{ number_format((float) $mov->monto, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Sin movimientos en el rango.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endforeach
        </div>
    </div>
@stop
