@echo off
title Servidor de Impresion Local (Puerto 3000)
cd /d "%~dp0"
echo ==================================================
echo  Servidor Local de Impresion
echo ==================================================
echo.
echo  Edita los parametros de la impresora en:
echo    config.php
echo.
echo  Para probar la impresion abre:
echo    http://localhost:3000/test.html
echo.
echo ==================================================
echo.
php -S localhost:3000 -t . index.php
pause
