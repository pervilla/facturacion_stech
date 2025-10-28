# Sistema de Colas para Reenvío Automático a SUNAT

## 📋 Descripción

Este sistema permite el reenvío automático de comprobantes a SUNAT cuando el servicio no está disponible, utilizando un sistema de colas de trabajos (jobs) en segundo plano.

## 🚀 Características

- **Reenvío automático**: Cuando SUNAT no está disponible, los comprobantes se encolan automáticamente
- **Reintentos inteligentes**: Sistema de reintentos con delays incrementales (1min, 5min, 15min, 30min, 1h)
- **Detección de errores**: Distingue entre errores temporales (reintentables) y permanentes
- **Monitoreo**: Logs detallados de todos los intentos y errores
- **Interfaz de usuario**: Notificaciones y botón para procesar pendientes manualmente

## 📁 Archivos Creados/Modificados

### Nuevos Archivos:
- `app/Jobs/ReenviarComprobanteSunat.php` - Job principal para reenvío
- `app/Console/Commands/ProcesarComprobantesPendientes.php` - Comando para procesar pendientes
- `app/Console/Commands/ConfigurarSistemaColas.php` - Comando de configuración
- `app/Http/Middleware/VerificarComprobantesPendientes.php` - Middleware para notificaciones
- `resources/views/admin/partials/notificacion-comprobantes-pendientes.blade.php` - Vista de notificaciones

### Archivos Modificados:
- `app/Http/Controllers/Admin/ComprobantesController.php` - Integración con sistema de colas
- `routes/admin.php` - Nueva ruta para procesar pendientes

## ⚙️ Configuración

### 1. Ejecutar Configuración Inicial
```bash
php artisan sunat:configurar-colas
```

### 2. Configurar Cola de Base de Datos (Recomendado)
Actualizar archivo `.env`:
```env
QUEUE_CONNECTION=database
```

### 3. Ejecutar Migraciones
```bash
php artisan migrate
```

## 🔧 Uso

### Procesamiento Automático
El sistema funciona automáticamente:
1. Al crear un comprobante, si SUNAT no está disponible, se encola automáticamente
2. El job se ejecuta en segundo plano con reintentos automáticos
3. Los logs registran todos los intentos

### Procesamiento Manual

#### Comando de Consola:
```bash
# Procesar comprobantes pendientes
php artisan sunat:procesar-pendientes

# Con opciones personalizadas
php artisan sunat:procesar-pendientes --limite=100 --dias=14 --force
```

#### Interfaz Web:
- Las notificaciones aparecen automáticamente cuando hay comprobantes pendientes
- Botón "Procesar ahora" para encolar manualmente

### Ejecutar Worker de Colas
```bash
# Ejecutar worker para procesar jobs
php artisan queue:work --queue=sunat,default

# En producción (con reinicio automático)
php artisan queue:work --queue=sunat,default --tries=3 --timeout=60
```

## 📊 Monitoreo

### Ver Jobs en Cola
```bash
# Monitorear colas
php artisan queue:monitor

# Ver jobs fallidos
php artisan queue:failed

# Reintentar jobs fallidos
php artisan queue:retry all

# Limpiar jobs fallidos
php artisan queue:flush
```

### Logs
Los logs se registran en `storage/logs/laravel.log` con información detallada:
- Intentos de reenvío
- Errores temporales vs permanentes
- Estado de comprobantes
- Tiempos de reintento

## 🔄 Funcionamiento del Sistema

### Flujo de Trabajo:
1. **Creación de Comprobante**: Al crear factura/boleta
2. **Intento de Envío**: Se intenta enviar directamente a SUNAT
3. **Error Detectado**: Si hay error de conectividad/servicio
4. **Encolado**: Se encola el comprobante para reenvío
5. **Procesamiento**: El worker procesa el job en segundo plano
6. **Reintentos**: Sistema de reintentos con delays incrementales
7. **Éxito/Fallo**: Actualización del estado del comprobante

### Tipos de Errores:
- **Temporales** (reintentables): timeout, connection, network, service unavailable
- **Permanentes** (no reintentables): errores de validación, datos incorrectos

### Delays de Reintento:
- Intento 1: 1 minuto
- Intento 2: 5 minutos  
- Intento 3: 15 minutos
- Intento 4: 30 minutos
- Intento 5: 1 hora

## 🛠️ Configuración de Producción

### 1. Servicio del Worker
Crear archivo `/etc/systemd/system/laravel-worker.service`:
```ini
[Unit]
Description=Laravel queue worker
After=network.target

[Service]
User=www-data
Group=www-data
Restart=always
ExecStart=/usr/bin/php /path/to/project/artisan queue:work --queue=sunat,default --sleep=3 --tries=3 --timeout=60

[Install]
WantedBy=multi-user.target
```

Activar servicio:
```bash
sudo systemctl enable laravel-worker
sudo systemctl start laravel-worker
```

### 2. Cron Job para Procesamiento Periódico
Agregar a crontab:
```bash
# Procesar comprobantes pendientes cada hora
0 * * * * cd /path/to/project && php artisan sunat:procesar-pendientes >/dev/null 2>&1

# Reiniciar worker cada 6 horas (opcional)
0 */6 * * * sudo systemctl restart laravel-worker
```

## 🔍 Troubleshooting

### Problemas Comunes:

1. **Jobs no se procesan**:
   - Verificar que el worker esté ejecutándose
   - Revisar configuración de cola en `.env`
   - Verificar permisos de base de datos

2. **Errores de memoria**:
   - Aumentar `memory_limit` en PHP
   - Usar `--memory=512` en comando queue:work

3. **Jobs fallidos**:
   - Revisar logs en `storage/logs/laravel.log`
   - Verificar conectividad con SUNAT
   - Reintentar con `php artisan queue:retry all`

### Comandos de Diagnóstico:
```bash
# Ver estado de colas
php artisan queue:monitor

# Ver configuración actual
php artisan config:show queue

# Limpiar cache de configuración
php artisan config:clear

# Ver jobs fallidos con detalles
php artisan queue:failed
```

## 📈 Beneficios

- **Disponibilidad**: El sistema continúa funcionando aunque SUNAT esté caído
- **Automatización**: No requiere intervención manual para reenvíos
- **Escalabilidad**: Puede manejar múltiples comprobantes simultáneamente
- **Confiabilidad**: Sistema de reintentos garantiza el envío eventual
- **Monitoreo**: Logs detallados para seguimiento y debugging
- **Flexibilidad**: Configuración personalizable de reintentos y delays
