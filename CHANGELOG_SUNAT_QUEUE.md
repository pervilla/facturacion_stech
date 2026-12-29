> **Actualización:** El endpoint web `/admin/queue/process` y el token `QUEUE_TOKEN` fueron eliminados por seguridad. El procesamiento se realiza únicamente con `php artisan queue:work` / cron (`cron-queue-worker.php`).

# Changelog - Sistema de Colas SUNAT

## [1.0.0] - 2025-10-31

### Agregado
- Sistema de colas asíncrono para envío de comprobantes a SUNAT
- Job `ReenviarComprobanteSunat` con reintentos automáticos (5 intentos)
- Estrategia de backoff exponencial: 1min, 5min, 15min, 30min, 1hora
- Procesamiento automático vía web cada 30 segundos (compatible con hosting compartido)
- Panel de estadísticas en tiempo real en vista de comprobantes
- Botón de procesamiento manual de comprobantes pendientes
- Auto-refresh de tabla de comprobantes cada 10 segundos
- Controlador `QueueController` para procesamiento web de jobs
- Endpoint `/admin/queue/process` con autenticación por token
- Endpoint `/admin/queue/status` para monitoreo de cola
- Endpoint `/admin/comprobantes/estadisticas-jobs` para estadísticas
- Endpoint `/admin/comprobantes/procesar-pendientes` para procesamiento manual
- Detección automática de errores retryables vs permanentes
- Logging detallado de intentos y errores
- Validación de extensiones PHP requeridas (SOAP, intl)

### Modificado
- `ComprobantesController::store()` ahora encola jobs en lugar de envío síncrono
- Vista `admin/comprobante/index.blade.php` con panel de estado SUNAT
- Layout `layouts/admin.blade.php` con procesamiento automático global
- Columna "ESTADO SUNAT" consolidada con badges informativos
- Manejo de estados: PENDIENTE, PROCESANDO, ACEPTADO, RECHAZADO, ANULADO, CON OBS.

### Técnico
- Queue driver: `database`
- Queue name: `sunat`
- Tries: 5
- Max exceptions: 3
- Timeout: Sin límite (comprobantes grandes)
- Backoff: [60, 300, 900, 1800, 3600] segundos
- Procesamiento: 5 jobs por ciclo
- Intervalo: 30 segundos

### Seguridad
- Autenticación por token en endpoints de procesamiento
- Token configurable vía `QUEUE_TOKEN` en .env
- Validación de extensiones PHP antes de procesar
- Manejo seguro de excepciones

### Compatibilidad
- Compatible con hosting compartido (sin acceso a terminal)
- Compatible con VPS/dedicado (puede usar queue:work)
- Requiere PHP >= 8.1
- Requiere extensiones: soap, intl

### Archivos Nuevos
- `app/Jobs/ReenviarComprobanteSunat.php`
- `app/Http/Controllers/Admin/QueueController.php`
- `DEPLOY_PRODUCCION.md`
- `CHANGELOG_SUNAT_QUEUE.md`
- `.env.production`

### Archivos Modificados
- `app/Http/Controllers/Admin/ComprobantesController.php`
- `resources/views/admin/comprobante/index.blade.php`
- `resources/views/layouts/admin.blade.php`
- `routes/admin.php`
- `.gitignore`

### Archivos Eliminados
- Archivos temporales de testing y diagnóstico
- Scripts .bat de desarrollo
- Archivos de verificación PHP en public/

### Migraciones
- Tabla `jobs` (Laravel default)
- Tabla `failed_jobs` (Laravel default)

### Configuración Requerida
```env
QUEUE_CONNECTION=database
QUEUE_TOKEN=tu_token_seguro_aqui
```

### Notas de Actualización
1. Ejecutar `composer install`
2. Verificar extensiones PHP: `php -m | grep -E "soap|intl"`
3. Configurar `QUEUE_TOKEN` en .env
4. Limpiar cachés: `php artisan config:clear`
5. Probar envío de comprobante

### Breaking Changes
- El envío de comprobantes ahora es asíncrono
- Los comprobantes no se envían inmediatamente al crearlos
- Se requiere tener una página del admin abierta para procesamiento automático
- O configurar queue:work en servidor con acceso a terminal

### Mejoras Futuras
- [ ] Notificaciones push cuando un comprobante es aceptado/rechazado
- [ ] Dashboard de métricas de envíos SUNAT
- [ ] Exportación de reportes de envíos
- [ ] Reintento masivo de comprobantes fallidos
- [ ] Integración con Redis para mejor performance
- [ ] WebSockets para actualización en tiempo real sin polling

### Soporte
- Documentación: `DEPLOY_PRODUCCION.md`
- Logs: `storage/logs/laravel.log`
- Monitoreo: Panel en `/admin/comprobantes`
