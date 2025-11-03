# Guía de Despliegue a Producción - Sistema de Colas SUNAT

## Requisitos del Servidor

### Extensiones PHP Requeridas
```bash
- php >= 8.1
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
QUEUE_TOKEN=TOKEN_SEGURO_ALEATORIO_AQUI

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
```

### 7. Configurar Cron (Opcional - para limpieza automática)
```bash
# Editar crontab
crontab -e

# Agregar línea para ejecutar scheduler cada minuto
* * * * * cd /ruta/a/tu/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

## Configuración del Sistema de Colas

### Opción 1: Procesamiento Web (Hosting Compartido)
El sistema ya está configurado para procesar jobs automáticamente cada 30 segundos mientras haya usuarios en el panel admin.

**No requiere configuración adicional.**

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

### 1. Cambiar Token de Queue
```bash
# En .env
QUEUE_TOKEN=un_token_muy_seguro_y_aleatorio_aqui
```

### 2. Proteger Rutas Sensibles
Las rutas de procesamiento ya están protegidas por token. Asegúrate de:
- Usar HTTPS en producción
- Mantener el token secreto
- No exponer el token en código cliente

### 3. Configurar CORS (si es necesario)
```bash
# config/cors.php
'paths' => ['api/*', 'admin/queue/*'],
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
- [ ] QUEUE_TOKEN cambiado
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
