@if(isset($comprobantes_pendientes_sunat) && $comprobantes_pendientes_sunat > 0)
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Atención:</strong> 
    Hay {{ $comprobantes_pendientes_sunat }} comprobante(s) pendiente(s) de envío a SUNAT.
    
    <div class="mt-2">
        <small>
            Estos comprobantes se reenviarán automáticamente cuando el servicio de SUNAT esté disponible.
            <a href="#" onclick="procesarPendientes()" class="alert-link">
                <i class="fas fa-sync-alt"></i> Procesar ahora
            </a>
        </small>
    </div>
    
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>

<script>
function procesarPendientes() {
    if (confirm('¿Desea procesar los comprobantes pendientes ahora?')) {
        // Mostrar loading
        Swal.fire({
            title: 'Procesando...',
            text: 'Encolando comprobantes pendientes para reenvío',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Hacer petición AJAX para procesar pendientes
        fetch('{{ route("admin.comprobantes.procesar-pendientes") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            Swal.close();
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Éxito',
                    text: data.message,
                    timer: 3000,
                    showConfirmButton: false
                });
                // Recargar la página después de 3 segundos
                setTimeout(() => {
                    window.location.reload();
                }, 3000);
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Error al procesar comprobantes pendientes'
                });
            }
        })
        .catch(error => {
            Swal.close();
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error de conexión al procesar comprobantes pendientes'
            });
        });
    }
}
</script>
@endif
