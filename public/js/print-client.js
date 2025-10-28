// Configuración de impresión
const PRINT_CONFIG = {
    ports: [3000, 8080, 8000, 80],
    timeout: 5000,
    maxRetries: 3
};

// Función principal de impresión
async function printTicket(datos) {
    const printUrls = PRINT_CONFIG.ports.map(port => `http://localhost:${port}`);
    
    for (const url of printUrls) {
        try {
            const success = await attemptPrint(url, datos);
            if (success) {
                showAlert("Éxito", "Ticket impreso correctamente", "success");
                return;
            }
        } catch (error) {
            console.log(`Error en ${url}:`, error.message);
        }
    }
    
    showPrintErrorDialog();
}

// Intento de impresión con reintentos
async function attemptPrint(url, datos, retries = PRINT_CONFIG.maxRetries) {
    for (let i = 0; i < retries; i++) {
        try {
            const response = await fetch(`${url}/api/print`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ datos }),
                signal: AbortSignal.timeout(PRINT_CONFIG.timeout)
            });

            if (response.ok) {
                return true;
            }
        } catch (error) {
            if (i === retries - 1) throw error;
            await new Promise(resolve => setTimeout(resolve, 1000));
        }
    }
    return false;
}

// Diálogo de error con opciones
function showPrintErrorDialog() {
    Swal.fire({
        title: 'Error de Impresión',
        html: `
            <p>No se pudo conectar con el servidor de impresión local.</p>
            <p><strong>Posibles soluciones:</strong></p>
            <ul style="text-align: left;">
                <li>Verificar que el servidor local esté ejecutándose</li>
                <li>Comprobar la conexión de la impresora</li>
                <li>Reiniciar el servicio de impresión</li>
            </ul>
        `,
        icon: 'error',
        showCancelButton: true,
        confirmButtonText: 'Reintentar',
        cancelButtonText: 'Cancelar',
        showDenyButton: true,
        denyButtonText: 'Descargar PDF'
    }).then((result) => {
        if (result.isConfirmed) {
            // Reintentar impresión
            const lastData = window.lastPrintData;
            if (lastData) {
                printTicket(lastData);
            }
        } else if (result.isDenied) {
            // Descargar PDF como alternativa
            const compId = $("#comprobante_id").val();
            if (compId) {
                downloadPdf(compId);
            }
        }
    });
}

// Verificar estado del servidor de impresión
async function checkPrintServer() {
    const indicator = document.getElementById('print-status');
    if (!indicator) return;

    for (const port of PRINT_CONFIG.ports) {
        try {
            const response = await fetch(`http://localhost:${port}/status`, {
                method: 'GET',
                signal: AbortSignal.timeout(2000)
            });
            
            if (response.ok) {
                indicator.className = 'badge badge-success';
                indicator.textContent = 'Impresora Conectada';
                return;
            }
        } catch (error) {
            // Continuar con el siguiente puerto
        }
    }
    
    indicator.className = 'badge badge-danger';
    indicator.textContent = 'Impresora Desconectada';
}

// Inicializar verificación periódica
document.addEventListener('DOMContentLoaded', function() {
    // Verificar estado inicial
    checkPrintServer();
    
    // Verificar cada 30 segundos
    setInterval(checkPrintServer, 30000);
});