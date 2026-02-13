<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-user me-2"></i>Mi Cuenta
        </h5>
    </div>
    <div class="list-group list-group-flush">
        <a href="{{ route('tienda.cuenta.index') }}" 
           class="list-group-item list-group-item-action {{ request()->routeIs('tienda.cuenta.index') ? 'active' : '' }}">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
        </a>
        <a href="{{ route('tienda.cuenta.pedidos') }}" 
           class="list-group-item list-group-item-action {{ request()->routeIs('tienda.cuenta.pedidos*') ? 'active' : '' }}">
            <i class="fas fa-shopping-bag me-2"></i>Mis Pedidos
        </a>
        <a href="{{ route('tienda.cuenta.direcciones') }}" 
           class="list-group-item list-group-item-action {{ request()->routeIs('tienda.cuenta.direcciones') ? 'active' : '' }}">
            <i class="fas fa-map-marker-alt me-2"></i>Direcciones
        </a>
        <a href="{{ route('tienda.cuenta.favoritos') }}"
           class="list-group-item list-group-item-action {{ request()->routeIs('tienda.cuenta.favoritos') ? 'active' : '' }}">
            <i class="fas fa-heart me-2"></i>Favoritos
        </a>
        <a href="{{ route('tienda.cuenta.notificaciones') }}"
           class="list-group-item list-group-item-action {{ request()->routeIs('tienda.cuenta.notificaciones') ? 'active' : '' }}">
            <i class="fas fa-bell me-2"></i>Notificaciones
            @if(auth('cliente')->user()->unreadNotifications->count() > 0)
                <span class="badge bg-danger ms-auto">{{ auth('cliente')->user()->unreadNotifications->count() }}</span>
            @endif
        </a>
        <a href="{{ route('tienda.cuenta.perfil') }}"
           class="list-group-item list-group-item-action {{ request()->routeIs('tienda.cuenta.perfil') ? 'active' : '' }}">
            <i class="fas fa-user-edit me-2"></i>Perfil
        </a>
        <div class="list-group-item">
            <form action="{{ route('tienda.logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none">
                    <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                </button>
            </form>
        </div>
    </div>
</div>
