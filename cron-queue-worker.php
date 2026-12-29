#!/usr/bin/php
<?php
/**
 * Cron Job Worker para procesar jobs de SUNAT
 * Este script se ejecuta vía cron job en cPanel (solo CLI).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Cambiar al directorio del proyecto
chdir(__DIR__);

// Ejecutar el comando de Laravel para procesar jobs
exec('php artisan queue:work database --queue=sunat --stop-when-empty --max-time=240 --tries=5 2>&1', $output, $returnCode);

// Log del resultado
$logFile = __DIR__ . '/storage/logs/cron-queue.log';
$timestamp = date('Y-m-d H:i:s');
$logMessage = "[{$timestamp}] Cron ejecutado - Return Code: {$returnCode}\n";

if (!empty($output)) {
    $logMessage .= "Output: " . implode("\n", $output) . "\n";
}

file_put_contents($logFile, $logMessage, FILE_APPEND);

exit($returnCode);
