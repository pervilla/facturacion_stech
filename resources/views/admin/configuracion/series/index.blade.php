@extends('adminlte::page')

@section('title', 'Gestión de Series')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-barcode text-primary"></i> Gestión de Series de Comprobantes</h1>
        <button class="btn btn-primary" data-toggle="modal" data-target="#modalAsignarSerie">
            <i class="fas fa-plus"></i> Asignar Serie
        </button>
    </div>
@stop

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('error') }}
        </div>
    @endif

    @foreach ($empresas as $empresa)
        <div class="card card-outline card-primary shadow-sm mb-3">
            <div class="card-header">
                <h3 class="card-title text-bold">
                    <i class="fas fa-building"></i> {{ $empresa->empresa }} ({{ $empresa->ruc }})
                </h3>
            </div>
            <div class="card-body p-0">
                @if ($empresa->almacenes->isEmpty())
                    <div class="p-3 text-muted text-center">No hay almacenes activos para esta empresa</div>
                @else
                    @foreach ($empresa->almacenes as $almacen)
                        <div class="p-3 border-bottom">
                            <h5 class="mb-2">
                                <i class="fas fa-warehouse text-info"></i> {{ $almacen->alm_nombre }}
                                <small class="text-muted">(ID: {{ $almacen->alm_id }})</small>
                            </h5>

                            @php
                                $seriesAlmacen = $series->get($almacen->alm_id, collect());
                            @endphp

                            @if ($seriesAlmacen->isEmpty())
                                <p class="text-muted mb-0"><i class="fas fa-info-circle"></i> No hay series asignadas a este
                                    almacén</p>
                            @else
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="200px">Tipo de Documento</th>
                                            <th width="100px">Serie</th>
                                            <th width="100px">Estado</th>
                                            <th width="100px">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($seriesAlmacen as $serie)
                                            <tr>
                                                <td>
                                                    <strong>{{ $serie->tipoDocumento->tipo_documento ?? 'N/A' }}</strong><br>
                                                    <small class="text-muted">Código:
                                                        {{ $serie->tipoDocumento->codigo ?? 'N/A' }}</small>
                                                </td>
                                                <td><code class="text-lg">{{ $serie->serie }}</code></td>
                                                <td>
                                                    <span class="badge badge-success">Activa</span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-warning"
                                                        onclick="editarSerie({{ $serie->id }}, '{{ $serie->serie }}')"
                                                        title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form action="{{ route('admin.series.destroy', $serie->id) }}"
                                                        method="POST" class="d-inline form-eliminar">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger"
                                                            title="Eliminar">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    @endforeach

    {{-- Modal Asignar Serie --}}
    <div class="modal fade" id="modalAsignarSerie">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('admin.series.store') }}" method="POST">
                    @csrf
                    <div class="modal-header bg-primary">
                        <h4 class="modal-title"><i class="fas fa-plus"></i> Asignar Nueva Serie</h4>
                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Almacén / Sede *</label>
                            <select name="almacen_id" class="form-control" required>
                                <option value="">Seleccionar almacén</option>
                                @foreach ($empresas as $empresa)
                                    <optgroup label="{{ $empresa->empresa }}">
                                        @foreach ($empresa->almacenes as $alm)
                                            <option value="{{ $alm->alm_id }}">{{ $alm->alm_nombre }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tipo de Documento *</label>
                            <select name="tipo_documento_id" class="form-control" required>
                                <option value="">Seleccionar tipo</option>
                                @foreach ($tiposDocumento as $tipo)
                                    <option value="{{ $tipo->id }}">{{ $tipo->tipo_documento }} ({{ $tipo->codigo }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Serie (4 dígitos) *</label>
                            <input type="text" name="serie" class="form-control text-uppercase" maxlength="4"
                                pattern="[A-Z0-9]{4}" required placeholder="Ej: F001, B002">
                            <small class="text-muted">Formato: 4 caracteres alfanuméricos (ej: F001, B002, NC01)</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Serie</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Editar Serie --}}
    <div class="modal fade" id="modalEditarSerie">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formEditarSerie" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-warning">
                        <h4 class="modal-title"><i class="fas fa-edit"></i> Editar Serie</h4>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Nueva Serie (4 dígitos) *</label>
                            <input type="text" name="serie" id="editSerie" class="form-control text-uppercase"
                                maxlength="4" pattern="[A-Z0-9]{4}" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        function editarSerie(id, serieActual) {
            $('#editSerie').val(serieActual);
            $('#formEditarSerie').attr('action', '{{ url('admin/series') }}/' + id);
            $('#modalEditarSerie').modal('show');
        }

        $('.form-eliminar').submit(function(e) {
            e.preventDefault();
            Swal.fire({
                title: '¿Eliminar esta serie?',
                text: "Esta acción no se puede deshacer",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            })
        });
    </script>
@stop
