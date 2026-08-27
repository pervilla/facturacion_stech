<nav class="main-header navbar
    navbar-expand-lg
    {{ config('adminlte.classes_topnav', 'navbar-white navbar-light') }}">

    <div class="{{ session('ui_container', 'fluid') === 'boxed' ? 'container' : 'container-fluid' }}">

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

                    {{-- Header items --}}
                    @if(isset($item['header']))
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                {{ $item['header'] }}
                            </a>
                            <div class="dropdown-menu">
                                @if(isset($item['submenu']))
                                    @foreach ($item['submenu'] as $sub)
                                        @if(isset($sub['header']))
                                            <div class="dropdown-header">
                                                {{ $sub['header'] }}
                                            </div>
                                        @elseif(isset($sub['submenu']))
                                            {{-- Submenu with nested items --}}
                                            <div class="dropdown-submenu">
                                                <a class="dropdown-item dropdown-toggle {{ $sub['class'] ?? '' }}" href="#" >
                                                    @if(isset($sub['icon']))
                                                        <i class="{{ $sub['icon'] }} mr-1"></i>
                                                    @endif
                                                    {{ $sub['text'] }}
                                                </a>
                                                <div class="dropdown-menu">
                                                    @foreach ($sub['submenu'] as $nested)
                                                        @if(isset($nested['header']))
                                                            <div class="dropdown-header">
                                                                {{ $nested['header'] }}
                                                            </div>
                                                        @elseif(isset($nested['submenu']))
                                                            {{-- Nested submenu --}}
                                                            <div class="dropdown-submenu">
                                                                <a class="dropdown-item dropdown-toggle {{ $nested['class'] ?? '' }}" href="#" >
                                                                    @if(isset($nested['icon']))
                                                                        <i class="{{ $nested['icon'] }} mr-1"></i>
                                                                    @endif
                                                                    {{ $nested['text'] }}
                                                                </a>
                                                                <div class="dropdown-menu">
                                                                    @foreach ($nested['submenu'] as $deep)
                                                                        <a class="dropdown-item {{ $deep['class'] ?? '' }}" 
                                                                           @if(isset($deep['target'])) target="{{ $deep['target'] }}" @endif
                                                                           @if(isset($deep['href'])) href="{{ $deep['href'] }}" @endif>
                                                                            @if(isset($deep['icon']))
                                                                                <i class="{{ $deep['icon'] }} mr-1"></i>
                                                                            @endif
                                                                            {{ $deep['text'] }}
                                                                        </a>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @else
                                                            <a class="dropdown-item {{ $nested['class'] ?? '' }}" 
                                                               @if(isset($nested['target'])) target="{{ $nested['target'] }}" @endif
                                                               @if(isset($nested['href'])) href="{{ $nested['href'] }}" @endif>
                                                                @if(isset($nested['icon']))
                                                                    <i class="{{ $nested['icon'] }} mr-1"></i>
                                                                @endif
                                                                {{ $nested['text'] }}
                                                            </a>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <a class="dropdown-item {{ $sub['class'] ?? '' }}" 
                                               @if(isset($sub['target'])) target="{{ $sub['target'] }}" @endif
                                               @if(isset($sub['href'])) href="{{ $sub['href'] }}" @endif>
                                                @if(isset($sub['icon']))
                                                    <i class="{{ $sub['icon'] }} mr-1"></i>
                                                @endif
                                                {{ $sub['text'] }}
                                            </a>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        </li>
                    @elseif(isset($item['submenu']))
                        {{-- Submenu items --}}
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                @if(isset($item['icon']))
                                    <i class="{{ $item['icon'] }}"></i>
                                @endif
                                <span class="ml-1">{{ $item['text'] }}</span>
                            </a>
                            <div class="dropdown-menu">
                                @if(isset($item['submenu']))
                                    @foreach ($item['submenu'] as $sub)
                                        @if(isset($sub['header']))
                                            <div class="dropdown-header">
                                                {{ $sub['header'] }}
                                            </div>
                                        @elseif(isset($sub['submenu']))
                                            {{-- Submenu with nested items --}}
                                            <div class="dropdown-submenu">
                                                <a class="dropdown-item dropdown-toggle {{ $sub['class'] ?? '' }}" href="#" >
                                                    @if(isset($sub['icon']))
                                                        <i class="{{ $sub['icon'] }} mr-1"></i>
                                                    @endif
                                                    {{ $sub['text'] }}
                                                </a>
                                                <div class="dropdown-menu">
                                                    @foreach ($sub['submenu'] as $nested)
                                                        @if(isset($nested['header']))
                                                            <div class="dropdown-header">
                                                                {{ $nested['header'] }}
                                                            </div>
                                                        @elseif(isset($nested['submenu']))
                                                            {{-- Nested submenu --}}
                                                            <div class="dropdown-submenu">
                                                                <a class="dropdown-item dropdown-toggle {{ $nested['class'] ?? '' }}" href="#" >
                                                                    @if(isset($nested['icon']))
                                                                        <i class="{{ $nested['icon'] }} mr-1"></i>
                                                                    @endif
                                                                    {{ $nested['text'] }}
                                                                </a>
                                                                <div class="dropdown-menu">
                                                                    @foreach ($nested['submenu'] as $deep)
                                                                        <a class="dropdown-item {{ $deep['class'] ?? '' }}" 
                                                                           @if(isset($deep['target'])) target="{{ $deep['target'] }}" @endif
                                                                           @if(isset($deep['href'])) href="{{ $deep['href'] }}" @endif>
                                                                            @if(isset($deep['icon']))
                                                                                <i class="{{ $deep['icon'] }} mr-1"></i>
                                                                            @endif
                                                                            {{ $deep['text'] }}
                                                                        </a>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @else
                                                            <a class="dropdown-item {{ $nested['class'] ?? '' }}" 
                                                               @if(isset($nested['target'])) target="{{ $nested['target'] }}" @endif
                                                               @if(isset($nested['href'])) href="{{ $nested['href'] }}" @endif>
                                                                @if(isset($nested['icon']))
                                                                    <i class="{{ $nested['icon'] }} mr-1"></i>
                                                                @endif
                                                                {{ $nested['text'] }}
                                                            </a>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <a class="dropdown-item {{ $sub['class'] ?? '' }}" 
                                               @if(isset($sub['target'])) target="{{ $sub['target'] }}" @endif
                                               @if(isset($sub['href'])) href="{{ $sub['href'] }}" @endif>
                                                @if(isset($sub['icon']))
                                                    <i class="{{ $sub['icon'] }} mr-1"></i>
                                                @endif
                                                {{ $sub['text'] }}
                                            </a>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        </li>
                    @else
                        {{-- Regular menu items --}}
                        <li class="nav-item">
                            <a href="{{ $item['href'] }}" class="nav-link {{ $item['class'] ?? '' }}"
                               @if(isset($item['target'])) target="{{ $item['target'] }}" @endif>
                                @if(isset($item['icon']))
                                    <i class="{{ $item['icon'] }}"></i>
                                @endif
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