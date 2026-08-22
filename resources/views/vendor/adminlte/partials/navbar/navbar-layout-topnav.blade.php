<nav class="main-header navbar
    navbar-expand-lg
    {{ config('adminlte.classes_topnav', 'navbar-white navbar-light') }}">

    <div class="{{ config('adminlte.classes_topnav_container', 'container-fluid') }}">

        {{-- Navbar brand logo --}}
        @if(config('adminlte.logo_img_xl'))
            @include('adminlte::partials.common.brand-logo-xl')
        @else
            @include('adminlte::partials.common.brand-logo-xs')
        @endif

        {{-- Navbar toggler button --}}
        <button class="navbar-toggler order-1" type="button" data-toggle="collapse" data-target="#zenithTopNav"
                aria-controls="zenithTopNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        {{-- Navbar collapsible menu --}}
        <div class="collapse navbar-collapse order-3" id="zenithTopNav">

            {{-- Menu principal (items de la sidebar renderizados en horizontal) --}}
            <ul class="nav navbar-nav">
                @foreach ($adminlte->menu('sidebar') as $item)

                    @if(isset($item['header']))
                        <li class="nav-item topnav-header">
                            <span class="nav-text">
                                {{ is_string($item) ? $item : $item['header'] }}
                            </span>
                        </li>
                    @elseif(isset($item['submenu']))
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle {{ $item['class'] ?? '' }}"
                               data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                @isset($item['icon'])
                                    <i class="{{ $item['icon'] }}"></i>
                                @endisset
                                <span class="ml-1">{{ $item['text'] }}</span>
                            </a>
                            <div class="dropdown-menu">
                                @foreach ($item['submenu'] as $sub)
                                    @if(isset($sub['header']))
                                        <div class="dropdown-header">{{ is_string($sub) ? $sub : $sub['header'] }}</div>
                                    @else
                                        <a class="dropdown-item {{ $sub['class'] ?? '' }}" href="{{ $sub['href'] }}"
                                           @isset($sub['target']) target="{{ $sub['target'] }}" @endisset>
                                            @isset($sub['icon'])
                                                <i class="{{ $sub['icon'] }} mr-1"></i>
                                            @endisset
                                            {{ $sub['text'] }}
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </li>
                    @else
                        <li class="nav-item">
                            <a href="{{ $item['href'] }}" class="nav-link {{ $item['class'] ?? '' }}"
                               @isset($item['target']) target="{{ $item['target'] }}" @endisset>
                                @isset($item['icon'])
                                    <i class="{{ $item['icon'] }}"></i>
                                @endisset
                                <span class="ml-1">{{ $item['text'] }}</span>
                            </a>
                        </li>
                    @endif

                @endforeach
            </ul>

            {{-- Navbar right links --}}
            <ul class="navbar-nav ml-auto">
                {{-- Configured right links --}}
                @foreach ($adminlte->menu('navbar-right') as $item)
                    @if (isset($item['type']) && $item['type'] == 'fullscreen-widget')
                        @include('admin.partials.navbar-licencia')
                    @endif
                    @include('adminlte::partials.navbar.menu-item', ['item' => $item])
                @endforeach

                {{-- Panel Customize --}}
                @include('admin.partials.customize-trigger')

                {{-- User menu link --}}
                @if(Auth::user())
                    @include('adminlte::partials.navbar.menu-item-dropdown-user-menu')
                @endif

                {{-- Right sidebar toggler link --}}
                @if(config('adminlte.right_sidebar'))
                    @include('adminlte::partials.navbar.menu-item-right-sidebar-toggler')
                @endif
            </ul>

        </div>

    </div>

</nav>
