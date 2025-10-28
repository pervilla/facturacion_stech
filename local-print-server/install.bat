@echo off
echo Instalando servidor de impresion local...

REM Verificar si PHP esta instalado
php --version >nul 2>&1
if %errorlevel% neq 0 (
    echo Error: PHP no esta instalado o no esta en el PATH
    echo Descarga PHP desde: https://www.php.net/downloads
    pause
    exit /b 1
)

REM Verificar si Composer esta instalado
composer --version >nul 2>&1
if %errorlevel% neq 0 (
    echo Error: Composer no esta instalado
    echo Descarga Composer desde: https://getcomposer.org/download/
    pause
    exit /b 1
)

REM Instalar dependencias
echo Instalando dependencias...
composer install

REM Crear servicio de Windows (opcional)
echo.
echo ¿Desea instalar como servicio de Windows? (s/n)
set /p choice=
if /i "%choice%"=="s" (
    echo Creando servicio...
    sc create "PrintServer" binPath= "php %~dp0server.php" start= auto
    sc start "PrintServer"
    echo Servicio creado e iniciado
) else (
    echo Para iniciar manualmente ejecute: start-server.bat
)

echo.
echo Instalacion completada!
echo El servidor estara disponible en: http://localhost:3000
pause