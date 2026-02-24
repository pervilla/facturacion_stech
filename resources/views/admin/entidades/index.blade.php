@extends('adminlte::page')
@section('title', 'Entidades Comerciales')

@section('content_header')
    <h1>Gestión de <span id="tipoEntidadTitulo">{{ ucfirst($filtro_tipo ?? 'Entidades') }}</span></h1>
@stop

@section('content')
    <div class="content">
        <div class="container-fluid">
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="btn-group">
                        <a href="{{ url('admin/entidades?tipo=clientes') }}"
                            class="btn btn-primary {{ ($filtro_tipo ?? 'clientes') == 'clientes' ? 'active' : '' }}">Clientes</a>
                        <a href="{{ url('admin/entidades?tipo=proveedores') }}"
                            class="btn btn-info {{ ($filtro_tipo ?? '') == 'proveedores' ? 'active' : '' }}">Proveedores</a>
                        <a href="{{ url('admin/entidades?tipo=ambos') }}"
                            class="btn btn-secondary {{ ($filtro_tipo ?? '') == 'ambos' ? 'active' : '' }}">Ambos</a>
                    </div>
                    <button type="button" id="btnAbrirModalNuevo" class="btn btn-success float-right">
                        <i class="fas fa-plus"></i> Nueva Entidad
                    </button>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Listado de Entidades</h3>
                        </div>
                        <div class="card-body table-responsive">
                            <table id="tabla_entidades" class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Tipo Doc.</th>
                                        <th>RUC/DNI</th>
                                        <th>Nombre/Razón Social</th>
                                        <th>Teléfono</th>
                                        <th>Email</th>
                                        <th>Cliente</th>
                                        <th>Proveedor</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('admin.modals.entidad_comercial_m', [
        'showEsProveedor' => true,
        'title' => 'Agregar/Editar Entidad',
    ])
@stop

@section('css')
    <style>
        .badge {
            font-size: 90%;
        }

        .table th,
        .table td {
            vertical-align: middle;
        }
    </style>
@stop

@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)

@section('js')
    <script>
        window.entidadesConfig = {
            routes: {
                list: "{{ route('admin.entidades.list') }}",
                getdata: "{{ route('admin.entidades.getdata', '') }}",
                store: "{{ route('admin.entidades.store') }}",
                getsunat: "{{ route('admin.entidades.getsunat') }}",
                destroy: "{{ route('admin.entidades.destroy', '') }}"
            },
            can_delete: @can('entidades.eliminar')
                true
            @else
                false
            @endcan ,
            csrfToken: "{{ csrf_token() }}"
        };
    </script>
    <script src="{{ asset('js/admin/entidades.js') }}"></script>
@stop
