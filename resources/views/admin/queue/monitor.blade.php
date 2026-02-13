@extends('adminlte::page')
@section('title', 'Monitor de Jobs SUNAT')

@section('content')
    <div class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Monitor de Jobs SUNAT</h3>
                            <div class="card-tools">
                                <button id="procesar-manual" class="btn btn-primary btn-sm">
                                    <i class="fas fa-play"></i> Procesar Ahora
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-warning"><i class="fas fa-clock"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Jobs Pendientes</span>
                                            <span class="info-box-number" id="jobs-pendientes">0</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-danger"><i class="fas fa-times"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Jobs Fallidos</span>
                                            <span class="info-box-number" id="jobs-fallidos">0</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-info"><i class="fas fa-info"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Última Verificación</span>
                                            <span class="info-box-number" id="ultima-verificacion">-</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <h5><i class="icon fas fa-info"></i> Información</h5>
                                Los jobs se procesan automáticamente cada 30 segundos cuando hay comprobantes pendientes.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            function actualizarEstado() {
                $.ajax({
                    url: "{{ url('admin/queue/status') }}",
                    type: "GET",
                    success: function(response) {
                        $('#jobs-pendientes').text(response.pending);
                        $('#jobs-fallidos').text(response.failed);
                        $('#ultima-verificacion').text(response.last_check);
                    }
                });
            }

            $('#procesar-manual').click(function() {
                const btn = $(this);
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Procesando...');

                $.ajax({
                    url: "{{ url('admin/queue/process') }}",
                    type: "GET",
                    data: {
                        token: '{{ config('queue.token', 'default-token') }}'
                    },
                    success: function(response) {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-play"></i> Procesar Ahora');
                        alert('Jobs procesados correctamente');
                        actualizarEstado();
                    },
                    error: function() {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-play"></i> Procesar Ahora');
                        alert('Error al procesar jobs');
                    }
                });
            });

            actualizarEstado();
            setInterval(actualizarEstado, 5000);
        });
    </script>
@stop
