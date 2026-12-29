<?php
/**
 * Copia este archivo a config.php y ajusta los valores de tu impresora.
 * config.php NO debe subirse al repositorio (contiene credenciales locales).
 */
return [
    // Conexión a la impresora térmica (ej: smb://usuario:password@servidor/impresora)
    'printer_connection' => 'smb://usuario:password@servidor/NombreImpresora',

    // Ancho de caracteres por línea (FONT_B, 80mm ≈ 56, 58mm ≈ 32)
    'printer_columns' => 56,

    // Puerto del servidor web local
    'server_port' => 3000,

    // Timeout de conexión en segundos
    'connection_timeout' => 5,

    // Origen autorizado (dominio de la aplicación que puede enviar impresiones)
    'allowed_origin' => 'http://127.0.0.1:8000',
];
