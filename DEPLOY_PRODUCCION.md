# Guía de Despliegue a Producción - Sistema de Colas SUNAT

## Requisitos del Servidor

### Extensiones PHP Requeridas
```bash
- php >= 8.2
- soap
- intl
- mbstring
- openssl
- pdo_mysql
- curl
- xml
- zip
```

### Verificar Extensiones
```bash
php -m | grep -E "soap|intl"
```

## Pasos de Instalación

### 1. Subir Archivos
```bash
# Excluir estos directorios/archivos:
- /node_modules
- /vendor
- /storage/logs/*
- /storage/framework/cache/*
- /storage/framework/sessions/*
- /storage/framework/views/*
- /.env
- /public/check_soap.php
- /public/phpinfo_soap.php
```

### 2. Configurar Permisos
```bash
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### 3. Instalar Dependencias
```bash
composer install --optimize-autoloader --no-dev
```

### 4. Configurar Entorno
```bash
# Copiar y editar .env
cp .env.production .env
nano .env

# Configurar:
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tudominio.com

# Generar clave de aplicación si es necesario
php artisan key:generate
```

### 5. Optimizar para Producción
```bash
# Limpiar cachés
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Crear cachés optimizados
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 6. Migrar Base de Datos
```bash
php artisan migrate --force

# Mover archivos privados legacy de storage/app/public a storage/app (disco local)
php artisan archivos:migrar-privados --dry-run
php artisan archivos:migrar-privados
```

Los archivos privados nuevos (soportes/evidencias de compras, caja chica y
comprobantes de pago de tienda) se guardan en `storage/app` y requieren que
`storage` sea escribible por el usuario web.

### 7. Configurar Cron (Opcional - para limpieza automática)
```bash
# Editar crontab
crontab -e

# Agregar línea para ejecutar scheduler cada minuto
* * * * * cd /ruta/a/tu/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

## Configuración del Sistema de Colas

### Opción 1: Hosting Compartido (cron CLI)
El antiguo endpoint web de procesamiento fue eliminado por seguridad. Configura
un cron job que ejecute el worker por CLI (ver `CONFIGURAR_CRON_CPANEL.md`):

```bash
*/5 * * * * /opt/alt/php82/usr/bin/php /home/USUARIO/public_html/cron-queue-worker.php > /dev/null 2>&1
```

O directamente:

```bash
*/5 * * * * cd /ruta/a/tu/proyecto && /opt/alt/php82/usr/bin/php artisan queue:work database --queue=sunat --stop-when-empty --max-time=240 --tries=5 > /dev/null 2>&1
```

### Opción 2: Queue Worker (VPS/Servidor Dedicado)
Si tienes acceso a terminal, puedes usar un worker dedicado:

```bash
# Instalar supervisor
sudo apt-get install supervisor

# Crear configuración
sudo nano /etc/supervisor/conf.d/laravel-worker.conf
```

Contenido del archivo:
```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /ruta/a/tu/proyecto/artisan queue:work database --queue=sunat --sleep=3 --tries=5 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/ruta/a/tu/proyecto/storage/logs/worker.log
stopwaitsecs=3600
```

Iniciar supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start laravel-worker:*
```

## Seguridad

### 1. Roles y APIs
El panel `/admin` exige rol (`admin`, `fabrica` o `vendedor`) y permisos por
módulo. Las APIs usan `auth:sanctum` y la voz externa usa `VOICE_API_TOKEN`.
No existen endpoints web de procesamiento de cola ni de limpieza de caché.

### 2. Proteger Rutas Sensibles
- Usar HTTPS en producción (cookies de sesión con `SESSION_SECURE_COOKIE=true`).
- No versionar `.env`, certificados, dumps ni `local-print-server/config.php`.
- Rotar credenciales/certificados expuestos en el historial Git antes de publicar.
- Los archivos privados se sirven solo por rutas autenticadas y autorizadas.

### 3. Configurar CORS (si es necesario)
```bash
# config/cors.php
'paths' => ['api/*'],
'allowed_origins' => ['https://tudominio.com'],
```

## Monitoreo

### Ver Jobs Pendientes
```bash
php artisan queue:monitor database:sunat
```

### Ver Jobs Fallidos
```bash
php artisan queue:failed
```

### Reintentar Jobs Fallidos
```bash
# Reintentar todos
php artisan queue:retry all

# Reintentar uno específico
php artisan queue:retry {job_id}
```

### Limpiar Jobs Fallidos
```bash
php artisan queue:flush
```

## Logs

### Ubicación de Logs
```
storage/logs/laravel.log
```

### Rotar Logs (Opcional)
```bash
# Crear archivo de configuración logrotate
sudo nano /etc/logrotate.d/laravel

# Contenido:
/ruta/a/tu/proyecto/storage/logs/*.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
    sharedscripts
}
```

## Troubleshooting

### Jobs no se procesan
1. Verificar extensiones PHP: `php -m | grep -E "soap|intl"`
2. Verificar logs: `tail -f storage/logs/laravel.log`
3. Verificar tabla jobs: `SELECT * FROM jobs WHERE queue='sunat'`
4. Verificar token en peticiones AJAX

### Error de SOAP
```bash
# Habilitar extensión
sudo apt-get install php8.1-soap
sudo systemctl restart apache2
```

### Error de intl
```bash
# Habilitar extensión
sudo apt-get install php8.1-intl
sudo systemctl restart apache2
```

### Permisos de Escritura
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

## Rollback

Si algo sale mal:
```bash
# Restaurar caché anterior
php artisan config:clear
php artisan cache:clear
php artisan view:clear

# Revertir migración (si es necesario)
php artisan migrate:rollback

# Restaurar backup de base de datos
mysql -u usuario -p nombre_bd < backup.sql
```

## Checklist Final

- [ ] Extensiones PHP instaladas (soap, intl)
- [ ] Permisos configurados correctamente
- [ ] .env configurado para producción
- [ ] APP_DEBUG=false
- [ ] Cachés optimizados
- [ ] Base de datos migrada
- [ ] HTTPS configurado
- [ ] Logs monitoreados
- [ ] Backup de base de datos realizado
- [ ] Prueba de envío a SUNAT exitosa

## Soporte

Para problemas o dudas:
1. Revisar logs en `storage/logs/laravel.log`
2. Verificar tabla `failed_jobs` en la base de datos
3. Consultar documentación de Laravel Queue: https://laravel.com/docs/queues