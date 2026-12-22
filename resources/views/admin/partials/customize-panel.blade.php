{{-- Panel Customize (tema, densidad, layout, contenedor, color de barra lateral) --}}

@php
    $uiTheme = session('ui_theme', 'light');
    $uiDensity = session('ui_density', 'comfortable');
    $uiLayout = session('ui_layout', 'sidebar');
    $uiContainer = session('ui_container', 'fluid');
    $uiSidebarTheme = session('ui_sidebar_theme', 'light');
@endphp

{{-- Backdrop --}}
<div class="customize-backdrop" id="customizeBackdrop"></div>

{{-- Panel lateral --}}
<div class="customize-panel" id="customizePanel" role="dialog" aria-modal="true" aria-labelledby="customizeTitle">
    <div class="customize-header">
        <div>
            <h5 class="customize-title" id="customizeTitle">Personalizar</h5>
            <p class="customize-subtitle">Ajusta la apariencia de tu panel</p>
        </div>
        <button type="button" class="customize-close" id="customizeClose" aria-label="Cerrar">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="customize-body">

        {{-- Tema --}}
        <div class="customize-section">
            <div class="customize-label">Tema</div>
            <div class="customize-options" data-key="theme">
                <button type="button" class="customize-option" data-value="light" aria-pressed="false">Claro</button>
                <button type="button" class="customize-option" data-value="dark" aria-pressed="false">Oscuro</button>
                <button type="button" class="customize-option" data-value="system" aria-pressed="false">Sistema</button>
            </div>
        </div>

        {{-- Densidad --}}
        <div class="customize-section">
            <div class="customize-label">Densidad</div>
            <div class="customize-options" data-key="density">
                <button type="button" class="customize-option" data-value="compact" aria-pressed="false">Compacto</button>
                <button type="button" class="customize-option" data-value="comfortable" aria-pressed="false">Cómodo</button>
                <button type="button" class="customize-option" data-value="spacious" aria-pressed="false">Espacioso</button>
            </div>
        </div>

        {{-- Diseño --}}
        <div class="customize-section">
            <div class="customize-label">Diseño</div>
            <div class="customize-options" data-key="layout">
                <button type="button" class="customize-option" data-value="sidebar" aria-pressed="false">Lateral</button>
                <button type="button" class="customize-option" data-value="topnav" aria-pressed="false">Superior</button>
            </div>
        </div>

        {{-- Contenedor --}}
        <div class="customize-section">
            <div class="customize-label">Contenedor</div>
            <div class="customize-options" data-key="container">
                <button type="button" class="customize-option" data-value="fluid" aria-pressed="false">Fluido</button>
                <button type="button" class="customize-option" data-value="boxed" aria-pressed="false">Encajonado</button>
            </div>
        </div>

        {{-- Color del menu lateral --}}
        <div class="customize-section">
            <div class="customize-label">Color del menú lateral</div>
            <div class="customize-options" data-key="sidebar_theme">
                <button type="button" class="customize-option" data-value="light" aria-pressed="false">Claro</button>
                <button type="button" class="customize-option" data-value="dark" aria-pressed="false">Oscuro</button>
            </div>
        </div>

    </div>
</div>

{{-- Listener para aplicar y persistir las preferencias --}}

@once
@push('js')
<script>
    $(() => {

        const body = document.body;
        const panel = document.getElementById('customizePanel');
        const backdrop = document.getElementById('customizeBackdrop');
        const trigger = document.getElementById('customizeTrigger');
        const closeBtn = document.getElementById('customizeClose');

        if (!panel) {
            return;
        }

        // Abrir / cerrar el panel.

        const openPanel = () => {
            panel.classList.add('open');
            if (backdrop) {
                backdrop.classList.add('open');
            }
        };

        const closePanel = () => {
            panel.classList.remove('open');
            if (backdrop) {
                backdrop.classList.remove('open');
            }
        };

        if (trigger) {
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                openPanel();
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', closePanel);
        }

        if (backdrop) {
            backdrop.addEventListener('click', closePanel);
        }

        // Estado actual (renderizado desde la sesion del servidor).

        const state = {
            theme: '{{ $uiTheme }}',
            density: '{{ $uiDensity }}',
            layout: '{{ $uiLayout }}',
            container: '{{ $uiContainer }}',
            sidebar_theme: '{{ $uiSidebarTheme }}'
        };

        // Marcar las opciones activas.

        document.querySelectorAll('.customize-options').forEach((groupEl) => {
            groupEl.querySelectorAll('.customize-option').forEach((btn) => {
                const active = btn.dataset.value === state[groupEl.dataset.key];
                btn.classList.toggle('active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        });

        // Aplicar cada grupo de preferencias sobre el <body>.

        const syncSystemTheme = () => {
            if (body.classList.contains('theme-system')) {
                const dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                body.classList.toggle('dark-mode', dark);
            }
        };

        const applyTheme = () => {
            body.classList.remove('dark-mode', 'theme-system');
            if (state.theme === 'dark') {
                body.classList.add('dark-mode');
            } else if (state.theme === 'system') {
                body.classList.add('theme-system');
                syncSystemTheme();
            }
        };

        const applyDensity = () => {
            body.classList.remove('density-compact', 'density-comfortable', 'density-spacious');
            body.classList.add('density-' + state.density);
        };

        const applyContainer = () => {
            body.classList.toggle('layout-boxed', state.container === 'boxed');
        };

        const applySidebarTheme = () => {
            body.classList.remove('sidebar-light');
            if (state.sidebar_theme === 'light') {
                body.classList.add('sidebar-light');
            }
        };

        // Persistir las preferencias en la sesion del servidor.

        const persist = () => {
            fetch("{{ route('admin.ui-settings.store') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: new URLSearchParams(state)
            }).catch((error) => {
                console.log('Error al guardar las preferencias', error);
            });
        };

        // Click sobre una opcion del panel.

        document.querySelectorAll('.customize-options').forEach((groupEl) => {
            groupEl.addEventListener('click', (e) => {
                const btn = e.target.closest('.customize-option');
                if (!btn) {
                    return;
                }

                const key = groupEl.dataset.key;
                groupEl.querySelectorAll('.customize-option').forEach((b) => {
                    b.classList.remove('active');
                    b.setAttribute('aria-pressed', 'false');
                });
                btn.classList.add('active');
                btn.setAttribute('aria-pressed', 'true');
                state[key] = btn.dataset.value;

                if (key === 'theme') {
                    applyTheme();
                } else if (key === 'density') {
                    applyDensity();
                } else if (key === 'container') {
                    applyContainer();
                } else if (key === 'layout') {
                    persist();
                    window.location.reload();
                    return;
                } else if (key === 'sidebar_theme') {
                    applySidebarTheme();
                }

                persist();
            });
        });

        // Reaccionar a los cambios del sistema operativo cuando el tema es "System".

        const mq = window.matchMedia('(prefers-color-scheme: dark)');
        if (mq.addEventListener) {
            mq.addEventListener('change', syncSystemTheme);
        } else if (mq.addListener) {
            mq.addListener(syncSystemTheme);
        }

        // Aplicar el estado inicial (por si el servidor no agrego alguna clase).

        applyTheme();
        applyDensity();
        applyContainer();
        applySidebarTheme();
    });
</script>
@endpush
@endonce
