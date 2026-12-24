@extends('adminlte::page')
@section('title', 'Resúmenes Diarios')

@section('content')
    <div class="content">
        <div class="container-fluid">
            <div style="height: 5px;"></div>
            <div class="row">
                <div class="col-lg-12">
                    <div class="card card-purple card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Resúmenes Diarios (Boletas)</h3>
                            <div class="card-tools">
                                <button class="btn btn-purple" data-toggle="modal" data-target="#modalNuevoResumen">
                                    <i class="fas fa-plus"></i> Nuevo Resumen
                                </button>
                            </div>
                        </div>
                        <div class="card-body table-responsive">
                            <table class="table table-bordered table-striped" id="tabla-resumenes">
                                <thead>
                                    <tr>
                                        <th>Fecha Emisión</th>
                                        <th>ID Resumen (RC)</th>
                                        <th>Ticket</th>
                                        <th>Boletas</th>
                                        <th>Estado SUNAT</th>
                                        <th>Descripción</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($resumenes as $resumen)
                                        <tr>
                                            <td>{{ \Carbon\Carbon::parse($resumen->fecha_de_emision)->format('d/m/Y') }}
                                            </td>
                                            <td>RC-{{ \Carbon\Carbon::parse($resumen->fecha_de_emision)->format('Ymd') }}-{{ $resumen->com_adjunto_id }}
                                            </td>
                                            <td>{{ $resumen->ticket }}</td>
                                            <td class="text-center">{{ $resumen->total_boletas }}</td>
                                            <td class="text-center">
                                                @if ($resumen->enviado_sunat == 1 && $resumen->estado_sunat_min == 1)
                                                    <span class="badge badge-success">ACEPTADO</span>
                                                @elseif($resumen->enviado_sunat == 1 && $resumen->estado_sunat_min == 0)
                                                    <span class="badge badge-danger">RECHAZADO / OBS</span>
                                                @elseif($resumen->enviado_sunat == 1 && $resumen->estado_sunat_min == 3)
                                                    <span class="badge badge-warning">ERROR</span>
                                                @else
                                                    <span class="badge badge-info">PENDIENTE / PROCESO</span>
                                                @endif
                                            </td>
                                            <td>{{ Str::limit($resumen->des_sunat, 50) }}</td>
                                            <td>
                                                <button class="btn btn-sm btn-info"
                                                    onclick="consultarTicket('{{ $resumen->ticket }}', {{ $resumen->empresa_id ?? 'null' }})">
                                                    <i class="fas fa-sync"></i> Consultar
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nuevo Resumen -->
    <div class="modal fade" id="modalNuevoResumen" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-purple text-white">
                    <h5 class="modal-title">Generar Nuevo Resumen Diario</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Empresa / RUC</label>
                        <select class="form-control" id="empresa_resumen">
                            @foreach ($empresas as $empresa)
                                <option value="{{ $empresa->id }}">
                                    {{ $empresa->nombre_comercial ?: $empresa->empresa }} - {{ $empresa->ruc }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fecha de Boletas</label>
                        <input type="date" class="form-control" id="fecha_resumen" value="{{ date('Y-m-d') }}">
                        <small class="text-muted">Se enviar�n todas las boletas pendientes de esta fecha.</small>
                    </div>

                    <div id="loading-envio" style="display:none;" class="text-center text-purple">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p class="mt-2">Enviando a SUNAT...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-purple" onclick="enviarResumen()">Enviar</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        function enviarResumen() {
            let fecha = $('#fecha_resumen').val();
            if (!fecha) return alert('Seleccione una fecha');

            $('#loading-envio').show();
            $('button').prop('disabled', true);

            $.post("{{ route('admin.resumen.enviar') }}", {
                _token: "{{ csrf_token() }}",
                fecha_resumen: fecha,
                empresa_id: $('#empresa_resumen').val()
            }).done(function(resp) {
                $('#loading-envio').hide();
                $('button').prop('disabled', false);

                if (resp.success) {
                    Swal.fire('Éxito', resp.message, 'success').then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', resp.message, 'error');
                }
            }).fail(function() {
                $('#loading-envio').hide();
                $('button').prop('disabled', false);
                Swal.fire('Error', 'Error de conexión', 'error');
            });
        }

        function consultarTicket(ticket, empresaId = null) {
            Swal.fire({
                title: 'Consultando SUNAT',
                text: 'Espere por favor...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.post("{{ route('admin.resumen.consultar') }}", {
                _token: "{{ csrf_token() }}",
                ticket: ticket,
                empresa_id: empresaId || $('#empresa_resumen').val()
            }).done(function(resp) {
                Swal.close();
                if (resp.success) {
                    let icon = resp.code == '0' ? 'success' : (resp.code == '98' ? 'info' : 'error');
                    Swal.fire('Estado Ticket', resp.message, icon).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', resp.message, 'error');
                }
            }).fail(function() {
                Swal.fire('Error', 'Error de conexión', 'error');
            });
        }

        $(document).ready(function() {
            $('#tabla-resumenes').DataTable({
                "order": [
                    [0, "desc"]
                ]
            });
        });
    </script>
@stop
