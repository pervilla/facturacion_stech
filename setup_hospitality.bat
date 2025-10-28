@echo off
echo Configurando módulo de Hospitalidad...

echo.
echo 1. Ejecutando migraciones...
php artisan migrate --path=database/migrations/2025_01_15_000001_create_hospitality_tables.php

echo.
echo 2. Ejecutando seeder...
php artisan db:seed --class=HospitalitySeeder

echo.
echo 3. Limpiando cache...
php artisan config:clear
php artisan cache:clear
php artisan route:clear

echo.
echo ¡Módulo de Hospitalidad configurado correctamente!
echo.
echo Puedes acceder al módulo en: /admin/hospitality
pause