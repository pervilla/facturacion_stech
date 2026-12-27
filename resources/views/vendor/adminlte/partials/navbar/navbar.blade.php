<nav
    class="main-header navbar
    {{ config('adminlte.classes_topnav_nav', 'navbar-expand') }}
    {{ config('adminlte.classes_topnav', 'navbar-white navbar-light') }}">

    {{-- Navbar left links --}}
    <ul class="navbar-nav">
        {{-- Left sidebar toggler link --}}
        @include('adminlte::partials.navbar.menu-item-left-sidebar-toggler')

        {{-- Selector de Almacenes --}}


        @if (isset($almacenes_navbar) && $almacenes_navbar->count() > 0)
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#" aria-expanded="false">
                    <i class="fas fa-warehouse mr-1"></i>
                    <span class="d-none d-md-inline">
                        {{ $almacen_actual ? $almacen_actual->alm_nombre : 'Seleccionar Local' }}
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-left" style="left: 0px; right: inherit;">
                    <span class="dropdown-item dropdown-header">Locales</span>
                    <div class="dropdown-divider"></div>
                    @foreach ($almacenes_navbar as $alm)
                        <a href="{{ route('admin.caja.ingreso.edit', $alm->alm_id) }}"
                            class="dropdown-item {{ $almacen_actual && $almacen_actual->alm_id == $alm->alm_id ? 'active' : '' }}">
                            <i class="fas fa-store mr-2"></i> {{ $alm->alm_nombre }}
                            @if ($almacen_actual && $almacen_actual->alm_id == $alm->alm_id)
                                <span class="float-right text-muted text-sm"><i class="fas fa-check"></i></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </li>
        @endif

        {{-- Configured left links --}}
        @each('adminlte::partials.navbar.menu-item', $adminlte->menu('navbar-left'), 'item')

        {{-- Custom left links --}}
        @yield('content_top_nav_left')
    </ul>

    {{-- Navbar right links --}}
    <ul class="navbar-nav ml-auto">
        {{-- Custom right links --}}
        @yield('content_top_nav_right')

        {{-- Configured right links --}}
        @foreach ($adminlte->menu('navbar-right') as $item)
            @if (isset($item['type']) && $item['type'] == 'fullscreen-widget')
                @include('admin.partials.navbar-licencia')
            @endif
            @include('adminlte::partials.navbar.menu-item', ['item' => $item])
        @endforeach

        {{-- Toggle del tema de la barra lateral (claro/oscuro) --}}
        {{-- @include('admin.partials.sidebar-theme-toggle') --}}

        {{-- Campana de notificaciones internas --}}
        @include('admin.partials.navbar-notificaciones')

        {{-- Panel Customize --}}
        @include('admin.partials.customize-trigger')

        {{-- User menu link --}}
        @if (Auth::user())
            @if (config('adminlte.usermenu_enabled'))
                @include('adminlte::partials.navbar.menu-item-dropdown-user-menu')
            @else
                @include('adminlte::partials.navbar.menu-item-logout-link')
            @endif
        @endif

        {{-- Right sidebar toggler link --}}
        @if (config('adminlte.right_sidebar'))
            @include('adminlte::partials.navbar.menu-item-right-sidebar-toggler')
        @endif
    </ul>

</nav>
