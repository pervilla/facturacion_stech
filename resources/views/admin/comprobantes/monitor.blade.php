@extends('adminlte::page')

@section('title', 'Monitor de Comprobantes Fallidos')

@section('content_header')
    <h1>Monitor de Comprobantes Fallidos SUNAT</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Filtros</h3>
                    <div class="card-tools">
                        <form action="{{ route('admin.comprobantes.monitor') }}" method="GET" class="form-inline">
                            <label class="mr-2">Mostrar últimos:</label>
                            <select name="dias" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                                <option value="1" {{ $dias == 1 ? 'selected' : '' }}>24 horas</option>
                                <option value="3" {{ $dias == 3 ? 'selected' : '' }}>3 días</option>
                                <option value="7" {{ $dias == 7 ? 'selected' : '' }}>7 días</option>
                                <option value="30" {{ $dias == 30 ? 'selected' : '' }}>30 días</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-sync"></i>
                                Refrescar</button>
                        </form>
                    </div>
                </div>
                <div class="card-body table-responsive p-0">
                    @if ($fallidos->isEmpty())
                        <div class="text-center p-5">
                            <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                            <h4>No hay comprobantes fallidos en el periodo seleccionado</h4>
                            <p class="text-muted">Todos los comprobantes se enviaron correctamente o están en proceso.</p>
                        </div>
                    @else
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Serie-Número</th>
                                    <th>Cliente</th>
                                    <th>Total</th>
                                    <th>Estado SUNAT</th>
                                    <th>Error / Descripción</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($fallidos as $comprobante)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($comprobante->fecha_de_emision)->format('d/m/Y H:i') }}
                                        </td>
                                        <td>
                                            <span
                                                class="badge {{ $comprobante->tipo_documento_id == 1 ? 'badge-primary' : 'badge-success' }}">
                                                {{ $comprobante->tipoDocumento->descripcion ?? 'Doc' }}
                                            </span>
                                        </td>
                                        <td><strong>{{ $comprobante->serie }}-{{ $comprobante->numero }}</strong></td>
                                        <td>
                                            {{ Str::limit($comprobante->entidadComercial->razon_social ?? 'Cliente General', 30) }}
                                            <br>
                                            <small
                                                class="text-muted">{{ $comprobante->entidadComercial->ruc ?? '' }}</small>
                                        </td>
                                        <td>S/ {{ number_format($comprobante->total_a_pagar, 2) }}</td>
                                        <td>
                                            @if ($comprobante->estado_sunat == 1)
                                                <span class="badge badge-success">Aceptado</span>
                                            @elseif($comprobante->estado_sunat == 3)
                                                <span class="badge badge-danger">Error</span>
                                            @elseif($comprobante->estado_sunat == 2)
                                                <span class="badge badge-warning">Obs/Anulado</span>
                                            @else
                                                <span class="badge badge-secondary">Pendiente/Desc</span>
                                            @endif
                                        </td>
                                        <td class="text-danger">
                                            <small>{{ Str::limit($comprobante->des_sunat ?? 'Sin descripción de error', 50) }}</small>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-xs btn-warning btn-retry"
                                                data-id="{{ $comprobante->id }}" title="Reintentar envío">
                                                <i class="fas fa-redo"></i> Reintentar
                                            </button>
                                            <button type="button" class="btn btn-xs btn-info"
                                                onclick="openTicketModal('{{ url('admin/ticket/printhtml/' . $comprobante->id) }}', 'Ticket {{ $comprobante->serie }}-{{ $comprobante->numero }}')"
                                                title="Ver Ticket">
                                                <i class="fas fa-receipt"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                <div class="card-footer clearfix">
                    {{ $fallidos->appends(['dias' => $dias])->links() }}
                </div>
            </div>
        </div>
    </div>
@stop

@section('plugins.Toastr', true)

@section('js')
    <script>
        $(document).ready(function() {
            $('.btn-retry').click(function() {
                var btn = $(this);
                var id = btn.data('id');

                if (confirm('¿Está seguro de reintentar el envío de este comprobante a SUNAT?')) {
                    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Procesando...');

                    $.ajax({
                        url: '{{ route('admin.comprobantes.retry-failed') }}',
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            id: id
                        },
                        success: function(response) {
                            if (response.success) {
                                toastr.success(response.message);
                                setTimeout(function() {
                                    location.reload();
                                }, 2000);
                            } else {
                                toastr.error(response.message);
                                btn.prop('disabled', false).html(
                                    '<i class="fas fa-redo"></i> Reintentar');
                            }
                        },
                        error: function(xhr) {
                            toastr.error('Ocurrió un error al procesar la solicitud');
                            btn.prop('disabled', false).html(
                                '<i class="fas fa-redo"></i> Reintentar');
                        }
                    });
                }
            });
        });
    </script>
    @include('admin.modals.ticket_viewer')
@stop
