# Configuración de Cron Job en cPanel para Sistema de Colas SUNAT

## Opción 1: Cron Job con queue:work (Recomendado)

### Configuración en cPanel

1. **Acceder a Cron Jobs** en cPanel
2. **Configurar el email** (opcional): Puedes dejarlo o redirigir a `/dev/null`
3. **Agregar nuevo Cron Job** con estos valores:

#### Configuración Cada 5 Minutos (Máximo permitido)
```
Minuto: */5
Hora: *
Día: *
Mes: *
Día de la semana: *
Comando: /opt/alt/php82/usr/bin/php /home/juanju1/public_html/artisan queue:work database --queue=sunat --stop-when-empty --max-time=240 --tries=5 > /dev/null 2>&1
```

**IMPORTANTE:** Tu servidor usa PHP 8.2, la ruta correcta es `/opt/alt/php82/usr/bin/php`

**Explicación del comando:**
- `/usr/local/bin/php` - Ruta al ejecutable PHP (puede variar, ver abajo)
- `/home/juanju1/public_html/artisan` - Ruta completa a tu proyecto Laravel
- `queue:work database` - Procesar jobs de la cola database
- `--queue=sunat` - Solo procesar jobs de la cola 'sunat'
- `--stop-when-empty` - Detener cuando no haya más jobs (importante para cron)
- `--max-time=240` - Máximo 4 minutos de ejecución (menos de 5 min del cron)
- `--tries=5` - Reintentar hasta 5 veces
- `> /dev/null 2>&1` - No enviar emails (opcional)

### Encontrar la Ruta Correcta de PHP

Ejecuta esto en Terminal de cPanel o SSH:
```bash
which php
# o
whereis php
```

Rutas comunes:
- `/usr/local/bin/php`
- `/usr/bin/php`
- `/opt/cpanel/ea-php81/root/usr/bin/php` (PHP 8.1)
- `/opt/cpanel/ea-php82/root/usr/bin/php` (PHP 8.2)

### Encontrar la Ruta de tu Proyecto

```bash
pwd
# Estando en el directorio raíz de tu proyecto
```

Ejemplo: `/home/juanju1/public_html` o `/home/juanju1/facturacionlte`

---

## Opción 2: Cron Job con Script Personalizado

Si la Opción 1 no funciona, usa el script `cron-queue-worker.php`:

### Configuración en cPanel
```
Minuto: */5
Hora: *
Día: *
Mes: *
Día de la semana: *
Comando: /opt/alt/php82/usr/bin/php /home/juanju1/public_html/cron-queue-worker.php > /dev/null 2>&1
```

---

## Opción 3: Cron Job vía URL (Alternativa)

Si no puedes ejecutar comandos PHP directamente:

### Configuración en cPanel
```
Minuto: */5
Hora: *
Día: *
Mes: *
Día de la semana: *
Comando: php /ruta/a/tu/proyecto/artisan queue:work database --queue=sunat --stop-when-empty --max-time=240 --tries=5
```

O con wget:
```
Minuto: */5
Hora: *
Día: *
Mes: *
Día de la semana: *
Comando: php /ruta/a/tu/proyecto/artisan queue:work database --queue=sunat --stop-when-empty --max-time=240 --tries=5
```

**Importante:** Ajusta `/ruta/a/tu/proyecto` a la ruta real de tu instalación en cPanel.

---

## Verificar que Funciona

### 1. Revisar Logs
```bash
# Log de Laravel
tail -f /home/juanju1/public_html/storage/logs/laravel.log

# Log del cron (si usas Opción 2)
tail -f /home/juanju1/public_html/storage/logs/cron-queue.log
```

### 2. Verificar Jobs Procesados
Accede a tu base de datos y ejecuta:
```sql
-- Ver jobs pendientes
SELECT COUNT(*) FROM jobs WHERE queue = 'sunat';

-- Ver jobs fallidos
SELECT COUNT(*) FROM failed_jobs WHERE queue = 'sunat';

-- Ver últimos comprobantes enviados
SELECT id, serie, numero, enviado_sunat, estado_sunat, updated_at 
FROM comprobantes 
WHERE tipo_documento_id IN (1, 3) 
ORDER BY updated_at DESC 
LIMIT 10;
```

### 3. Probar Manualmente
Desde Terminal de cPanel o SSH:
```bash
cd /home/juanju1/public_html
php artisan queue:work database --queue=sunat --stop-when-empty
```

---

## Configuraciones Alternativas de Frecuencia

### Cada 10 minutos
```
Minuto: */10
```

### Cada 15 minutos
```
Minuto: */15
```

### Solo en horario laboral (8am - 6pm)
```
Minuto: */5
Hora: 8-18
```

### Solo días laborables
```
Minuto: */5
Hora: *
Día: *
Mes: *
Día de la semana: 1-5
```

---

## Troubleshooting

### Error: "Permission denied"
```bash
chmod +x /home/juanju1/public_html/cron-queue-worker.php
```

### Error: "PHP not found"
Verifica la ruta de PHP:
```bash
which php
```

### Error: "Class not found"
Asegúrate de que composer está instalado:
```bash
cd /home/juanju1/public_html
composer install --no-dev --optimize-autoloader
```

### Jobs no se procesan
1. Verifica que el cron esté activo en cPanel
2. Revisa los logs: `storage/logs/laravel.log`
3. Verifica extensiones PHP: `php -m | grep -E "soap|intl"`
4. Prueba manualmente el comando

### Emails de cron molestos
Agrega al final del comando:
```
> /dev/null 2>&1
```

---

## Ventajas del Cron Job vs JavaScript

### Con Cron Job ✅
- Procesamiento automático 24/7
- No requiere usuarios conectados
- Más confiable y predecible
- Menor carga en el navegador
- Logs centralizados

### Con JavaScript (actual) ⚠️
- Solo funciona con usuarios conectados
- Depende del navegador
- Múltiples peticiones simultáneas
- Menos eficiente

---

## Recomendación Final

**Usa Opción 1** (queue:work con cron) configurado cada 5 minutos.

Si tienes problemas, usa **Opción 3** (URL con curl/wget) como respaldo.

Mantén el sistema JavaScript actual como backup por si el cron falla.

---

## Monitoreo

### Ver ejecuciones del cron
En cPanel, revisa el email configurado o los logs del sistema.

### Dashboard
El panel en `/admin/comprobantes` seguirá mostrando estadísticas en tiempo real.

### Alertas
Considera configurar alertas si hay muchos jobs fallidos:
```sql
SELECT COUNT(*) FROM failed_jobs WHERE queue = 'sunat' AND failed_at > NOW() - INTERVAL 1 HOUR;
```

---

## Desactivar JavaScript (Opcional)

Una vez que el cron funcione correctamente, puedes comentar el código JavaScript en:
- `resources/views/layouts/admin.blade.php` (líneas del setInterval)

Pero es recomendable dejarlo como backup.
