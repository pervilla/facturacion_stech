@auth
@php
    $notifUser = Auth::user();
    $notifNoLeidas = $notifUser->unreadNotifications()->count();
    $notifRecientes = $notifUser->notifications()->latest()->take(8)->get();
@endphp
<li class="nav-item dropdown" id="navbarNotificaciones">
    <a class="nav-link" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false" title="Notificaciones">
        <i class="far fa-bell"></i>
        <span id="navbarNotifBadge" class="badge badge-warning navbar-badge {{ $notifNoLeidas > 0 ? '' : 'd-none' }}">{{ $notifNoLeidas }}</span>
    </a>
    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
        <span class="dropdown-item dropdown-header" id="navbarNotifHeader">
            {{ $notifNoLeidas }} notificación(es) sin leer
        </span>
        <div class="dropdown-divider"></div>
        <div id="navbarNotifLista" style="max-height: 340px; overflow-y: auto;">
            @forelse ($notifRecientes as $n)
                @php
                    $nd = $n->data ?? [];
                    $nLeida = $n->read_at !== null;
                @endphp
                <div class="dropdown-item navbar-notif-item {{ $nLeida ? '' : 'bg-light' }}">
                    <div class="d-flex justify-content-between">
                        <strong class="text-sm">{{ $nd['titulo'] ?? 'Notificación' }}</strong>
                        <small class="text-muted text-nowrap ml-2">{{ $n->created_at ? $n->created_at->diffForHumans() : '' }}</small>
                    </div>
                    <div class="text-muted text-sm">{{ \Illuminate\Support\Str::limit($nd['mensaje'] ?? '', 90) }}</div>
                    <div class="mt-1">
                        @if (! empty($nd['url']))
                            <a href="{{ $nd['url'] }}" class="text-primary text-sm js-notif-leer" data-id="{{ $n->id }}">Ver</a>
                        @endif
                        @if (! $nLeida)
                            <button type="button" class="btn btn-link btn-sm p-0 ml-2 js-notif-leer" data-id="{{ $n->id }}">Marcar leída</button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="dropdown-item text-muted text-center small py-3">Sin notificaciones</div>
            @endforelse
        </div>
        <div class="dropdown-divider"></div>
        <div class="d-flex">
            <a href="{{ route('admin.notificaciones.index') }}" class="dropdown-item dropdown-footer text-center flex-fill">Ver todas</a>
            <button type="button" id="navbarNotifLeerTodas" class="dropdown-item dropdown-footer text-center flex-fill border-left">Marcar todas</button>
        </div>
    </div>
</li>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var badge = document.getElementById('navbarNotifBadge');
    if (!badge) {
        return;
    }
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var urlNoLeidas = @json(route('admin.notificaciones.no-leidas'));
    var urlLeerBase = @json(url('admin/notificaciones'));
    var urlLeerTodas = @json(route('admin.notificaciones.leer-todas'));

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = (s === null || s === undefined) ? '' : String(s);
        return d.innerHTML;
    }

    function render(data) {
        var n = parseInt(data.no_leidas || 0, 10);
        badge.textContent = n;
        if (n > 0) {
            badge.classList.remove('d-none');
        } else {
            badge.classList.add('d-none');
        }
        var header = document.getElementById('navbarNotifHeader');
        if (header) {
            header.textContent = n + ' notificación(es) sin leer';
        }
        var lista = document.getElementById('navbarNotifLista');
        if (!lista) {
            return;
        }
        var items = data.items || [];
        if (!items.length) {
            lista.innerHTML = '<div class="dropdown-item text-muted text-center small py-3">Sin notificaciones</div>';
            return;
        }
        var html = '';
        items.forEach(function (it) {
            var leida = !!it.leida;
            html += '<div class="dropdown-item navbar-notif-item ' + (leida ? '' : 'bg-light') + '">' +
                '<div class="d-flex justify-content-between"><strong class="text-sm">' + esc(it.titulo) + '</strong>' +
                '<small class="text-muted text-nowrap ml-2">' + esc(it.fecha) + '</small></div>' +
                '<div class="text-muted text-sm">' + esc(it.mensaje) + '</div><div class="mt-1">' +
                (it.url ? '<a href="' + esc(it.url) + '" class="text-primary text-sm js-notif-leer" data-id="' + esc(it.id) + '">Ver</a>' : '') +
                (!leida ? '<button type="button" class="btn btn-link btn-sm p-0 ml-2 js-notif-leer" data-id="' + esc(it.id) + '">Marcar leída</button>' : '') +
                '</div></div>';
        });
        lista.innerHTML = html;
    }

    function refrescar() {
        fetch(urlNoLeidas, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) { if (d) { render(d); } })
            .catch(function () {});
    }

    document.addEventListener('click', function (e) {
        var cont = document.getElementById('navbarNotificaciones');
        var el = e.target.closest ? e.target.closest('.js-notif-leer') : null;
        if (!el || !cont || !cont.contains(el)) {
            return;
        }
        var esBoton = el.tagName === 'BUTTON';
        if (esBoton) {
            e.preventDefault();
        }
        var id = el.getAttribute('data-id');
        fetch(urlLeerBase + '/' + encodeURIComponent(id) + '/leer', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            keepalive: !esBoton
        }).then(refrescar).catch(function () {});
        if (esBoton) {
            setTimeout(refrescar, 50);
        }
    });

    var btnTodas = document.getElementById('navbarNotifLeerTodas');
    if (btnTodas) {
        btnTodas.addEventListener('click', function (e) {
            e.preventDefault();
            fetch(urlLeerTodas, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            }).then(refrescar).catch(function () {});
        });
    }

    setInterval(refrescar, 30000);
});
</script>
@endauth
