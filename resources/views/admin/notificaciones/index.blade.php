@extends('adminlte::page')

@section('title', 'Notificaciones')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Notificaciones</h1>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btnLeerTodas">
            <i class="fas fa-check-double"></i> Marcar todas como leídas
        </button>
    </div>
@stop

@section('content')
    <div class="card">
        <div class="card-body p-0">
            @forelse ($notificaciones as $notificacion)
                @php
                    $data = $notificacion->data ?? [];
                    $leida = $notificacion->read_at !== null;
                @endphp
                <div class="border-bottom p-3 d-flex justify-content-between align-items-start {{ $leida ? '' : 'bg-light' }}">
                    <div>
                        <strong>{{ $data['titulo'] ?? 'Notificación' }}</strong>
                        @if (! $leida)
                            <span class="badge badge-primary ml-1">Nueva</span>
                        @endif
                        <div class="text-muted small mt-1">{{ $data['mensaje'] ?? '' }}</div>
                        <div class="text-muted" style="font-size:11px;">
                            {{ $notificacion->created_at ? $notificacion->created_at->format('d/m/Y H:i') : '' }}
                        </div>
                    </div>
                    <div class="text-right ml-3">
                        @if (! empty($data['url']))
                            <a href="{{ $data['url'] }}" class="btn btn-sm btn-primary mr-1"
                               onclick="marcarLeida('{{ $notificacion->id }}')">
                                Ver
                            </a>
                        @endif
                        @if (! $leida)
                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                    onclick="marcarLeida('{{ $notificacion->id }}', true)">
                                <i class="fas fa-check"></i>
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center text-muted p-4">No tienes notificaciones.</div>
            @endforelse
        </div>
    </div>
@stop

@section('js')
<script>
    const csrfToken = '{{ csrf_token() }}';

    function marcarLeida(id, recargar) {
        fetch("{{ url('admin/notificaciones') }}/" + id + "/leer", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            }
        }).then(function () {
            if (recargar) window.location.reload();
        });
    }

    document.getElementById('btnLeerTodas').addEventListener('click', function () {
        fetch("{{ route('admin.notificaciones.leer-todas') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            }
        }).then(function () {
            window.location.reload();
        });
    });
</script>
@stop
