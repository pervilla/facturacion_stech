@echo off
title Servidor de Impresion Local
echo Iniciando servidor de impresion en puerto 3000...
echo Presiona Ctrl+C para detener el servidor
echo.
php -S localhost:3000 -t . index.php