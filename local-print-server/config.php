<?php
/**
 * Configuración del Servidor de Impresión Local
 * 
 * Edita los valores según tu impresora y red.
 * 
 * Para impresora USB local:
 *   return "smb://localhost/NombreImpresora";
 * 
 * Para impresora compartida en red:
 *   return "smb://usuario:password@servidor/impresora";
 * 
 * Para impresora por puerto LPT/USB directo:
 *   return "LPT1:";
 *   return "USB001:";
 */

return [
    // Conexión a la impresora térmica
    'printer_connection' => 'smb://asesor:159357@ventas2/6-EPSON TM-T20III Receipt',

    // Ancho de caracteres por línea (FONT_B, 80mm → 56, 58mm → 32):
    'printer_columns' => 56,

    // Puerto del servidor web local
    'server_port' => 3000,

    // Timeout de conexión en segundos
    'connection_timeout' => 5,
];
