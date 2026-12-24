@extends('portal.layout')

@section('title', 'Mis pedidos de producción')

@section('content')
    @php
        $catalogoUrl = route('admin.pedidos-produccion.index');
    @endphp
    <div class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <div class="brand-icon"><i class="fas fa-birthday-cake"></i></div>
                <div class="brand-text">
                    Mis pedidos
                    <small>{{ auth()->user()->name }}</small>
                </div>
            </div>
            <div class="top-actions">
                <a class="top-link" href="{{ url('admin') }}">
                    <i class="fas fa-arrow-left"></i> Panel
                </a>
                <a class="top-link" href="{{ $catalogoUrl }}">
                    <i class="fas fa-utensils"></i> Hacer pedido
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        @php
            $estadoColores = [
                'PENDIENTE' => 'warning',
                'APROBADO' => 'info',
                'RECHAZADO' => 'danger',
                'CONSOLIDADO' => 'success',
                'PARCIAL' => 'warning',
                'ENTREGADO' => 'primary',
                'ANULADO' => 'secondary',
            ];
        @endphp

        <div class="page-head" style="margin-top:8px;">
            <h1>Mis pedidos</h1>
            <p>Historial de requerimientos enviados desde tu tienda.</p>
        </div>

        @if ($requerimientos->isEmpty())
            <div class="card">
                <div class="empty">
                    <i class="fas fa-clipboard-list" style="font-size:28px; display:block; margin-bottom:8px;"></i>
                    Aún no has enviado pedidos.
                    <div style="margin-top:14px;">
                        <a class="btn btn-primary" href="{{ $catalogoUrl }}">
                            <i class="fas fa-plus"></i> Hacer mi primer pedido
                        </a>
                    </div>
                </div>
            </div>
        @else
            @foreach ($requerimientos as $req)
                <div class="hist-item">
                    <div class="hist-top">
                        <div>
                            <div class="hist-name">{{ $req['producto'] }}</div>
                            <div class="hist-meta">
                                {{ rtrim(rtrim(number_format($req['cantidad'], 2, '.', ''), '0'), '.') }}
                                {{ $req['unidad'] }} · {{ $req['fecha'] }}
                            </div>
                        </div>
                        <span class="badge badge-{{ $estadoColores[$req['estado']] ?? 'secondary' }}">
                            {{ $req['estado'] }}
                        </span>
                    </div>
                    <div class="hist-meta">
                        <i class="fas fa-warehouse"></i> {{ $req['almacen'] }} · Requerimiento #{{ $req['id'] }}
                    </div>
                    @if (! empty($req['observaciones']))
                        <div class="hist-obs">
                            <i class="fas fa-comment"></i> {{ $req['observaciones'] }}
                        </div>
                    @endif
                </div>
            @endforeach
        @endif
    </div>
@stop
