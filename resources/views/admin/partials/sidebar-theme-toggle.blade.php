{{-- Toggle del tema de la barra lateral (claro/oscuro) --}}

<li class="nav-item sidebar-theme-widget" id="sidebarThemeToggle" title="Cambiar color de la barra lateral">
    <a class="nav-link" href="#" role="button">
        <i class="fas fa-palette"></i>
    </a>
</li>

{{-- Listener para alternar el tema de la barra lateral --}}

@once
@push('js')
<script>
    $(() => {

        const body = document.querySelector('body');
        const widget = document.querySelector('#sidebarThemeToggle');

        if (!widget) {
            return;
        }

        // Alternar el tema de la barra lateral (claro/oscuro).

        widget.addEventListener('click', (e) => {

            e.preventDefault();

            const light = !body.classList.contains('sidebar-light');
            body.classList.toggle('sidebar-light', light);

            // Persistir la preferencia en la sesion del servidor.

            const fetchCfg = {
                headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'},
                method: 'POST',
                body: new URLSearchParams({
                    theme: light ? 'light' : 'dark'
                })
            };

            fetch(
                "{{ route('admin.sidebar-theme.toggle') }}",
                fetchCfg
            ).catch((error) => {
                console.log(
                    'Error al guardar el tema de la barra lateral',
                    error
                );
            });
        });
    });
</script>
@endpush
@endonce
