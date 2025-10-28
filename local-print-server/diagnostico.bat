@echo off
title Diagnostico del Sistema de Impresion
color 0A

echo ========================================
echo    DIAGNOSTICO SISTEMA DE IMPRESION
echo ========================================
echo.

echo [1/6] Verificando PHP...
php --version
if %errorlevel% neq 0 (
    echo ERROR: PHP no encontrado
    goto :error
)
echo OK: PHP instalado
echo.

echo [2/6] Verificando Composer...
composer --version
if %errorlevel% neq 0 (
    echo ERROR: Composer no encontrado
    goto :error
)
echo OK: Composer instalado
echo.

echo [3/6] Verificando dependencias...
if exist "vendor\autoload.php" (
    echo OK: Dependencias instaladas
) else (
    echo ERROR: Dependencias no instaladas
    echo Ejecutando: composer install
    composer install
)
echo.

echo [4/6] Verificando archivos del servidor...
if exist "index.php" (
    echo OK: index.php encontrado
) else (
    echo ERROR: index.php no encontrado
    goto :error
)

if exist "PrintController.php" (
    echo OK: PrintController.php encontrado
) else (
    echo ERROR: PrintController.php no encontrado
    goto :error
)

if exist "TestPrintController.php" (
    echo OK: TestPrintController.php encontrado
) else (
    echo WARNING: TestPrintController.php no encontrado
)
echo.

echo [5/6] Probando servidor local...
echo Iniciando servidor en puerto 3000...
start /B php -S localhost:3000 -t . index.php
timeout /t 3 /nobreak >nul

echo Probando conexion...
curl -s http://localhost:3000/status >nul
if %errorlevel% equ 0 (
    echo OK: Servidor responde correctamente
) else (
    echo ERROR: Servidor no responde
    echo Intentando con puerto alternativo 8080...
    taskkill /f /im php.exe >nul 2>&1
    start /B php -S localhost:8080 -t . index.php
    timeout /t 3 /nobreak >nul
    curl -s http://localhost:8080/status >nul
    if %errorlevel% equ 0 (
        echo OK: Servidor responde en puerto 8080
    ) else (
        echo ERROR: Servidor no responde en ningun puerto
        goto :error
    )
)
echo.

echo [6/6] Abriendo pagina de pruebas...
start http://localhost:3000/test.html
echo.

echo ========================================
echo    DIAGNOSTICO COMPLETADO EXITOSAMENTE
echo ========================================
echo.
echo El servidor esta ejecutandose.
echo Pagina de pruebas abierta en el navegador.
echo.
echo Para detener el servidor: Ctrl+C en esta ventana
echo Para ver logs: http://localhost:3000/api/logs
echo.
pause
goto :end

:error
echo.
echo ========================================
echo         ERROR EN DIAGNOSTICO
echo ========================================
echo.
echo Revise los errores mostrados arriba.
echo Consulte el README.md para mas informacion.
echo.
pause

:end