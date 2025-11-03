@extends('adminlte::page')
@section('title', 'Reenviar XML a SUNAT')

@section('content_header')
    <h1>
        <i class="fas fa-sync-alt"></i> Reenviar XML a SUNAT
        <small class="text-muted">Herramienta temporal de diagnóstico</small>
    </h1>
@stop

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-file-invoice"></i> Reenviar Comprobante
                    </h3>
                </div>
                <div class="card-body">
                    <form id="resendForm">
                        <div class="form-group">
                            <label for="comprobante_id">
                                <i class="fas fa-hashtag"></i> ID del Comprobante
                            </label>
                            <input type="number" 
                                   class="form-control form-control-lg" 
                                   id="comprobante_id" 
                                   name="comprobante_id" 
                                   placeholder="Ingrese el ID del comprobante"
                                   required
                                   min="1">
                            <small class="form-text text-muted">
                                Ingrese el ID del comprobante que desea reenviar a SUNAT
                            </small>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary btn-lg btn-block">
                                <i class="fas fa-paper-plane"></i> Reenviar a SUNAT
                            </button>
                        </div>
                    </form>

                    <div id="responseContainer" style="display: none;" class="mt-4">
                        <div class="card">
                            <div class="card-header" id="responseHeader">
                                <h3 class="card-title">
                                    <i class="fas fa-info-circle"></i> Respuesta
                                </h3>
                            </div>
                            <div class="card-body">
                                <div id="responseContent"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-question-circle"></i> Información
                    </h3>
                </div>
                <div class="card-body">
                    <p><strong>¿Qué hace esta herramienta?</strong></p>
                    <ul>
                        <li>Reenvía el XML de un comprobante específico a SUNAT</li>
                        <li>Útil para comprobantes que fallaron en el envío inicial</li>
                        <li>Muestra la respuesta completa de SUNAT</li>
                    </ul>
                    <p class="mb-0"><strong>Nota:</strong> Esta es una herramienta temporal de diagnóstico.</p>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
$(document).ready(function() {
    $('#resendForm').on('submit', function(e) {
        e.preventDefault();
        
        const comprobanteId = $('#comprobante_id').val();
        
        if (!comprobanteId) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Debe ingresar un ID de comprobante'
            });
            return;
        }

        // Mostrar loading
        Swal.fire({
            title: 'Procesando...',
            text: 'Reenviando comprobante a SUNAT',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Realizar petición AJAX
        $.ajax({
            url: "{{ url('admin/comprobantes/resendXml') }}",
            type: "POST",
            data: {
                comprobante_id: comprobanteId,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                Swal.close();
                
                // Mostrar respuesta
                displayResponse(response, true);
                
                // Mostrar alerta
                Swal.fire({
                    icon: response.success ? 'success' : 'warning',
                    title: response.success ? 'Éxito' : 'Atención',
                    text: response.message,
                    timer: 3000
                });
            },
            error: function(xhr, status, error) {
                Swal.close();
                
                let errorMessage = 'No se pudo reenviar el XML';
                let errorDetails = error;
                
                if (xhr.responseJSON) {
                    errorMessage = xhr.responseJSON.message || errorMessage;
                    errorDetails = JSON.stringify(xhr.responseJSON, null, 2);
                }
                
                displayResponse({
                    success: false,
                    message: errorMessage,
                    error: errorDetails,
                    status: xhr.status
                }, false);
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: errorMessage
                });
            }
        });
    });

    function displayResponse(response, isSuccess) {
        const container = $('#responseContainer');
        const header = $('#responseHeader');
        const content = $('#responseContent');
        
        // Cambiar color del header
        header.removeClass('bg-success bg-danger bg-warning');
        if (isSuccess && response.success) {
            header.addClass('bg-success');
        } else if (isSuccess && !response.success) {
            header.addClass('bg-warning');
        } else {
            header.addClass('bg-danger');
        }
        
        // Construir contenido
        let html = '<dl class="row">';
        
        html += '<dt class="col-sm-3">Estado:</dt>';
        html += '<dd class="col-sm-9">';
        html += response.success 
            ? '<span class="badge badge-success">Exitoso</span>' 
            : '<span class="badge badge-danger">Fallido</span>';
        html += '</dd>';
        
        html += '<dt class="col-sm-3">Mensaje:</dt>';
        html += `<dd class="col-sm-9">${response.message || 'Sin mensaje'}</dd>`;
        
        if (response.code !== undefined) {
            html += '<dt class="col-sm-3">Código:</dt>';
            html += `<dd class="col-sm-9"><code>${response.code}</code></dd>`;
        }
        
        if (response.error) {
            html += '<dt class="col-sm-3">Error:</dt>';
            html += `<dd class="col-sm-9"><pre class="bg-light p-2">${response.error}</pre></dd>`;
        }
        
        if (response.status) {
            html += '<dt class="col-sm-3">HTTP Status:</dt>';
            html += `<dd class="col-sm-9"><code>${response.status}</code></dd>`;
        }
        
        // Mostrar respuesta completa
        html += '<dt class="col-sm-3">Respuesta completa:</dt>';
        html += `<dd class="col-sm-9"><pre class="bg-light p-2" style="max-height: 300px; overflow-y: auto;">${JSON.stringify(response, null, 2)}</pre></dd>`;
        
        html += '</dl>';
        
        content.html(html);
        container.fadeIn();
    }
});
</script>
@stop
