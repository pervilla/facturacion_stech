@extends('adminlte::page')

@section('title', 'Acceso por Almacén/Sede')

@section('content_header')
    <h1><i class="fas fa-warehouse text-primary"></i> Gestión de Acceso por Almacén/Sede</h1>
@stop
@section('plugins.Toastr', true)
@section('content')
    <div class="card card-outline card-primary">
        <div class="card-body">
            <div class="form-group">
                <label>Seleccionar Usuario</label>
                <select id="selectUsuario" class="form-control">
                    <option value="">-- Seleccione un usuario --</option>
                    @foreach ($usuarios as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </select>
            </div>

            <div id="contenedorAccesos" style="display:none;">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Selecciona los almacenes a los que este usuario tendrá acceso. Puedes
                    asignar acceso completo a una empresa con el botón correspondiente.
                </div>

                @foreach ($empresas as $empresa)
                    <div class="card card-outline card-secondary mb-3">
                        <div class="card-header">
                            <h3 class="card-title text-bold">
                                <i class="fas fa-building"></i> {{ $empresa->empresa }}
                                <small class="text-muted">({{ $empresa->ruc }})</small>
                            </h3>
                            <div class="card-tools">
                                <button class="btn btn-sm btn-success"
                                    onclick="asignarEmpresaCompleta({{ $empresa->id }})">
                                    <i class="fas fa-check-double"></i> Acceso Total a Esta Empresa
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            @if ($empresa->almacenes->isEmpty())
                                <p class="text-muted">No hay almacenes activos en esta empresa</p>
                            @else
                                <div class="row">
                                    @foreach ($empresa->almacenes as $almacen)
                                        <div class="col-md-4 mb-2">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input checkbox-almacen"
                                                    id="alm_{{ $almacen->alm_id }}" data-almacen-id="{{ $almacen->alm_id }}"
                                                    data-empresa-id="{{ $empresa->id }}">
                                                <label class="custom-control-label" for="alm_{{ $almacen->alm_id }}">
                                                    <strong>{{ $almacen->alm_nombre }}</strong>
                                                    @if ($almacen->alm_principal)
                                                        <span class="badge badge-primary">Principal</span>
                                                    @endif
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="card bg-light">
                    <div class="card-body">
                        <h5><i class="fas fa-chart-pie"></i> Resumen de Acceso</h5>
                        <p id="resumenAcceso" class="mb-0">Selecciona un usuario para ver su resumen de acceso</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        let usuarioActual = null;

        $('#selectUsuario').change(function() {
            usuarioActual = $(this).val();

            if (!usuarioActual) {
                $('#contenedorAccesos').hide();
                return;
            }

            $('#contenedorAccesos').show();
            cargarAccesosUsuario(usuarioActual);
        });

        function cargarAccesosUsuario(userId) {
            $.post('{{ url('admin/user/almacen/list') }}', {
                _token: '{{ csrf_token() }}',
                user_id: userId
            }, function(data) {
                // Desmarcar todos
                $('.checkbox-almacen').prop('checked', false);

                // Marcar los asignados
                data.almacenes_asignados.forEach(function(almId) {
                    $('#alm_' + almId).prop('checked', true);
                });

                actualizarResumen();
            });
        }

        $('.checkbox-almacen').change(function() {
            if (!usuarioActual) {
                alert('Primero selecciona un usuario');
                $(this).prop('checked', false);
                return;
            }

            const almacenId = $(this).data('almacen-id');

            $.post('{{ route('user.almacen.store') }}', {
                _token: '{{ csrf_token() }}',
                user_id: usuarioActual,
                alm_id: almacenId
            }, function(response) {
                toastr.success(response.message);
                actualizarResumen();
            }).fail(function() {
                toastr.error('Error al actualizar el acceso');
            });
        });

        function asignarEmpresaCompleta(empresaId) {
            if (!usuarioActual) {
                alert('Primero selecciona un usuario');
                return;
            }

            Swal.fire({
                title: '¿Asignar acceso completo?',
                text: "Se dará acceso a todos los almacenes de esta empresa",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, asignar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post('{{ url('admin/user/almacen/empresa-completa') }}', {
                        _token: '{{ csrf_token() }}',
                        user_id: usuarioActual,
                        empresa_id: empresaId
                    }, function(response) {
                        toastr.success(response.message);
                        cargarAccesosUsuario(usuarioActual);
                    });
                }
            });
        }

        function actualizarResumen() {
            const totalMarcados = $('.checkbox-almacen:checked').length;
            const empresasConAcceso = new Set();

            $('.checkbox-almacen:checked').each(function() {
                empresasConAcceso.add($(this).data('empresa-id'));
            });

            $('#resumenAcceso').html(`
        <i class="fas fa-check-circle text-success"></i> 
        <strong>${totalMarcados}</strong> almacenes asignados en 
        <strong>${empresasConAcceso.size}</strong> empresa(s)
    `);
        }
    </script>
@stop
