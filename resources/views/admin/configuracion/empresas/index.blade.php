@extends('adminlte::page')

@section('title', 'Empresas y Sedes')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-building text-primary"></i> Empresas y Sedes</h1>
        <a href="{{ route('admin.empresa.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nueva Sede
        </a>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary elevation-2">
        <div class="card-body">
            <table class="table table-hover table-striped" id="tablaEmpresas">
                <thead class="bg-light">
                    <tr>
                        <th>Logo</th>
                        <th>Empresa / Razón Social</th>
                        <th>RUC</th>
                        <th>Ubicación</th>
                        <th>Estado</th>
                        <th width="150px">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($empresas as $emp)
                        <tr>
                            <td>
                                <img src="{{ asset('images/' . ($emp->foto ?? 'default.png')) }}" alt="Logo"
                                    height="40px" class="rounded elevation-1">
                            </td>
                            <td>
                                <strong>{{ $emp->empresa }}</strong><br>
                                <small class="text-muted">{{ $emp->nombre_comercial }}</small>
                            </td>
                            <td><code>{{ $emp->ruc }}</code></td>
                            <td>{{ $emp->distrito }}, {{ $emp->departamento }}</td>
                            <td>
                                <span class="badge badge-{{ $emp->activo == '1' ? 'success' : 'secondary' }}">
                                    {{ $emp->activo == '1' ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="{{ route('admin.empresa.edit', $emp->id) }}" class="btn btn-sm btn-info"
                                        title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('admin.empresa.destroy', $emp->id) }}" method="POST"
                                        class="d-inline form-eliminar">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            $('#tablaEmpresas').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
                },
                "responsive": true
            });

            $('.form-eliminar').submit(function(e) {
                e.preventDefault();
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "Esta acción no se puede deshacer.",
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
        });
    </script>
@stop
