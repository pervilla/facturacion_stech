@extends('layouts.tienda')

@section('title', 'Mis Notificaciones')

@section('content')
<div class="container py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            @include('tienda.cuenta.partials.sidebar')
        </div>

        <!-- Contenido principal -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>
                    <i class="fas fa-bell me-2"></i>Mis Notificaciones
                </h4>
                @if($notificaciones->where('read_at', null)->count() > 0)
                    <form action="{{ route('tienda.cuenta.notificaciones.marcar-todas') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-check-double me-1"></i>Marcar Todas como Leídas
                        </button>
                    </form>
                @endif
            </div>

            @if($notificaciones->count() > 0)
                <div class="notifications-container">
                    @foreach($notificaciones as $notificacion)
                    <div class="card mb-3 notification-item {{ $notificacion->read_at ? '' : 'unread' }}" 
                         data-notification-id="{{ $notificacion->id }}">
                        <div class="card-body">
                            <div class="d-flex align-items-start">
                                <!-- Icono según tipo de notificación -->
                                <div class="notification-icon me-3">
                                    @if(str_contains($notificacion->type, 'PedidoConfirmado'))
                                        <i class="fas fa-check-circle fa-2x text-success"></i>
                                    @elseif(str_contains($notificacion->type, 'EstadoPedidoCambiado'))
                                        <i class="fas fa-truck fa-2x text-info"></i>
                                    @elseif(str_contains($notificacion->type, 'BienvenidaCliente'))
                                        <i class="fas fa-heart fa-2x text-danger"></i>
                                    @else
                                        <i class="fas fa-bell fa-2x text-primary"></i>
                                    @endif
                                </div>

                                <!-- Contenido de la notificación -->
                                <div class="notification-content flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="notification-title mb-0">
                                            @if(str_contains($notificacion->type, 'PedidoConfirmado'))
                                                Pedido Confirmado
                                            @elseif(str_contains($notificacion->type, 'EstadoPedidoCambiado'))
                                                Estado de Pedido Actualizado
                                            @elseif(str_contains($notificacion->type, 'BienvenidaCliente'))
                                                ¡Bienvenido a Farmacia Online!
                                            @else
                                                Notificación
                                            @endif
                                            @if(!$notificacion->read_at)
                                                <span class="badge bg-primary ms-2">Nuevo</span>
                                            @endif
                                        </h6>
                                        <small class="text-muted">{{ $notificacion->created_at->diffForHumans() }}</small>
                                    </div>

                                    <p class="notification-message mb-2">
                                        {{ $notificacion->data['mensaje'] ?? 'Nueva notificación disponible' }}
                                    </p>

                                    <!-- Información adicional según el tipo -->
                                    @if(isset($notificacion->data['numero_pedido']))
                                        <div class="notification-details">
                                            <small class="text-muted">
                                                <strong>Pedido:</strong> #{{ $notificacion->data['numero_pedido'] }}
                                                @if(isset($notificacion->data['estado_actual']))
                                                    <br>
                                                    <strong>Estado:</strong> {{ ucfirst($notificacion->data['estado_actual']) }}
                                                @endif
                                            </small>
                                        </div>
                                    @endif

                                    <!-- Acciones -->
                                    <div class="notification-actions mt-3">
                                        @if(isset($notificacion->data['pedido_id']))
                                            <a href="{{ route('tienda.cuenta.pedido', $notificacion->data['pedido_id']) }}" 
                                               class="btn btn-sm btn-outline-primary me-2"
                                               onclick="marcarComoLeida('{{ $notificacion->id }}')">
                                                <i class="fas fa-eye me-1"></i>Ver Pedido
                                            </a>
                                        @endif
                                        
                                        @if(!$notificacion->read_at)
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-secondary"
                                                    onclick="marcarComoLeida('{{ $notificacion->id }}')">
                                                <i class="fas fa-check me-1"></i>Marcar como Leída
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Paginación -->
                @if($notificaciones->hasPages())
                    <div class="d-flex justify-content-center">
                        {{ $notificaciones->links() }}
                    </div>
                @endif
            @else
                <div class="text-center py-5">
                    <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                    <h5>No tienes notificaciones</h5>
                    <p class="text-muted">Cuando tengas nuevas notificaciones aparecerán aquí</p>
                    <a href="{{ route('tienda.productos.index') }}" class="btn btn-primary">
                        <i class="fas fa-shopping-bag me-2"></i>Explorar Productos
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.notification-item {
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.notification-item.unread {
    background-color: #f8f9fa;
    border-left-color: #007bff;
}

.notification-item:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.notification-icon {
    min-width: 50px;
}

.notification-title {
    font-weight: 600;
    color: #495057;
}

.notification-message {
    color: #6c757d;
    line-height: 1.5;
}

.notification-details {
    background-color: #e9ecef;
    padding: 8px 12px;
    border-radius: 4px;
    border-left: 3px solid #007bff;
}

.notification-actions {
    border-top: 1px solid #dee2e6;
    padding-top: 12px;
}

.notifications-container .card {
    border: 1px solid #dee2e6;
}

.notifications-container .card.unread {
    border-color: #007bff;
}
</style>
@endpush

@push('scripts')
<script>
function marcarComoLeida(notificationId) {
    $.ajax({
        url: `/tienda/cuenta/notificaciones/${notificationId}/leida`,
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                // Remover clase unread y badge
                const notificationItem = $(`.notification-item[data-notification-id="${notificationId}"]`);
                notificationItem.removeClass('unread');
                notificationItem.find('.badge').remove();
                notificationItem.find('.btn-outline-secondary').remove();
                
                // Actualizar contador en el header si existe
                actualizarContadorNotificaciones();
                
                toastr.success('Notificación marcada como leída');
            }
        },
        error: function() {
            toastr.error('Error al marcar la notificación');
        }
    });
}

function actualizarContadorNotificaciones() {
    // Actualizar contador de notificaciones en el header
    $.get('{{ route("tienda.cuenta.notificaciones.no-leidas") }}')
        .done(function(response) {
            const contador = $('#notifications-count');
            if (contador.length) {
                if (response.total_no_leidas > 0) {
                    contador.text(response.total_no_leidas).show();
                } else {
                    contador.hide();
                }
            }
        });
}

$(document).ready(function() {
    // Marcar automáticamente como leída al hacer clic en "Ver Pedido"
    $('.notification-actions a').on('click', function() {
        const notificationId = $(this).closest('.notification-item').data('notification-id');
        if (notificationId) {
            marcarComoLeida(notificationId);
        }
    });
});
</script>
@endpush
