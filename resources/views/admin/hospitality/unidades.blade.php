@extends('adminlte::page')

@section('title', 'Unidades de Servicio')

@section('content_header')
    <h1>Unidades de Servicio</h1>
@stop

@section('content')
<div class="row mb-3">
    <div class="col-md-12">
        <div class="btn-group" role="group">
            <a href="{{ route('hospitality.unidades') }}" class="btn btn-outline-primary {{ !request('tipo') ? 'active' : '' }}">
                Todas
            </a>
            @foreach($tipos as $tipo)
            <a href="{{ route('hospitality.unidades', $tipo->id) }}" class="btn btn-outline-primary {{ request('tipo') == $tipo->id ? 'active' : '' }}">
                {{ $tipo->nombre }}
            </a>
            @endforeach
        </div>
    </div>
</div>

<div class="row">
    @foreach($unidades as $unidad)
    <div class="col-md-3 mb-3">
        <div class="card {{ $unidad->estado === 'disponible' ? 'border-success' : ($unidad->estado === 'ocupado' ? 'border-warning' : 'border-info') }}">
            <div class="card-header text-center">
                <h5>{{ $unidad->nombre }}</h5>
                <span class="badge badge-{{ $unidad->estado === 'disponible' ? 'success' : ($unidad->estado === 'ocupado' ? 'warning' : 'info') }}">
                    {{ ucfirst($unidad->estado) }}
                </span>
            </div>
            <div class="card-body text-center">
                <p><i class="fas fa-users"></i> Capacidad: {{ $unidad->capacidad }}</p>
                <p><i class="fas fa-tag"></i> {{ $unidad->tipoServicio->nombre }}</p>
                
                @if($unidad->estado === 'disponible')
                    <button class="btn btn-success btn-sm" onclick="abrirOrden({{ $unidad->id }})">
                        <i class="fas fa-play"></i> Abrir
                    </button>
                @elseif($unidad->estado === 'ocupado' && $unidad->ordenActiva)
                    <a href="{{ route('hospitality.orden', $unidad->ordenActiva->id) }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-eye"></i> Ver Orden
                    </a>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>

<!-- Modal para abrir orden -->
<div class="modal fade" id="modalAbrirOrden" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Abrir Nueva Orden</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formAbrirOrden">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Cliente (Opcional)</label>
                        <div class="btn-group w-100" role="group">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <i class="fa fa-user"></i>
                                </div>
                            </div>
                            <select id="cliente_orden" name="cliente_id" class="form-control"
                                data-placeholder="Razón Social / Nombres">
                                <option value="">Sin cliente específico</option>
                            </select>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-default bg-gradient-info" data-toggle="modal"
                                    data-target="#modalClienteHospitality">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Abrir Orden</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.btn-group {
    height: 38px;
}

.btn-group>.select2-container .select2-selection {
    height: 38px !important;
    line-height: 26px;
    padding: 0.375rem 0.75rem;
}

.btn-group>.select2-container .select2-selection .select2-selection__rendered {
    line-height: 26px;
}

.btn-group>.select2-container .select2-selection .select2-selection__arrow {
    height: 38px;
    right: 10px;
}

.btn-group>.input-group-prepend .input-group-text,
.btn-group>.input-group-append .btn {
    height: 38px;
    display: flex;
    align-items: center;
    padding: 0.375rem 0.75rem;
}
</style>
@stop

@include('admin.modals.entidad_comercial_m', [
    'modalId' => 'modalClienteHospitality',
    'formId' => 'entidadFormHospitality',
    'submitButtonId' => 'guardarEntidadHospitality',
    'searchButtonId' => 'importarHospitality',
    'title' => 'Nuevo Cliente',
    'focusEsCliente' => true,
    'showEsProveedor' => false
])

@section('plugins.Select2', true)
@section('js')
<script>
const entidadesHospitalityConfig = {
    routes: {
        getdata: "{{ route('admin.entidades.getdata', '') }}",
        store: "{{ route('admin.entidades.store') }}",
        getsunat: "{{ route('admin.entidades.getsunat') }}",
        select2: "{{ route('admin.entidades.select2') }}"
    },
    csrfToken: "{{ csrf_token() }}"
};
</script>
<script src="{{ asset('js/admin/entidades-pos.js') }}"></script>
<script>
let unidadSeleccionada = null;

function abrirOrden(unidadId) {
    unidadSeleccionada = unidadId;
    $('#modalAbrirOrden').modal('show');
}

$('#formAbrirOrden').on('submit', function(e) {
    e.preventDefault();
    
    $.ajax({
        url: `/admin/hospitality/unidades/${unidadSeleccionada}/abrir`,
        method: 'POST',
        data: $(this).serialize(),
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            $('#modalAbrirOrden').modal('hide');
            location.reload();
        },
        error: function(xhr) {
            alert('Error: ' + xhr.responseJSON.error);
        }
    });
});

$('#cliente_orden').select2({
    theme: "bootstrap4",
    width: '100%',
    placeholder: 'Buscar cliente...',
    ajax: {
        url: "{{ route('admin.entidades.select2') }}",
        type: 'POST',
        data: function(params) {
            return {
                q: params.term,
                entity_type: 'cliente',
                t: 1 // Por defecto personas naturales para órdenes
            };
        },
        processResults: function(response) {
            return {
                results: response.results.map(item => ({
                    id: item.id,
                    text: item.text
                }))
            };
        }
    }
});
</script>
@stop