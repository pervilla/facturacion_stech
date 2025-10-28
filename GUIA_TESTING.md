# 🧪 Guía de Testing - Sistema de Colas SUNAT

## 📋 Tipos de Pruebas Disponibles

### 1. Tests Automatizados (PHPUnit)
```bash
# Ejecutar todos los tests del sistema de colas
php artisan test --filter=ReenviarComprobanteSunat

# Ejecutar tests de integración
php artisan test --filter=SistemaColasIntegracion

# Ejecutar todos los tests con cobertura
php artisan test --coverage
```

### 2. Pruebas Manuales con Comandos

#### A. Configuración Inicial
```bash
# 1. Configurar el sistema
php artisan sunat:configurar-colas

# 2. Cambiar a cola de base de datos (recomendado para testing)
# Editar .env: QUEUE_CONNECTION=database

# 3. Ejecutar migraciones si es necesario
php artisan migrate
```

#### B. Prueba del Sistema Completo
```bash
# Prueba automática completa
php artisan sunat:test-sistema --modo=automatico

# Prueba manual con comprobante específico
php artisan sunat:test-sistema --modo=manual --comprobante-id=112

# Prueba con mocks (sin conexión real a SUNAT)
php artisan sunat:test-sistema --modo=mock
```

#### C. Simular Errores de SUNAT
```bash
# Simular error temporal (se reintentará)
php artisan sunat:simular-error 112 --tipo=temporal

# Simular error permanente (fallará después de reintentos)
php artisan sunat:simular-error 112 --tipo=permanente

# Simular con delay
php artisan sunat:simular-error 112 --tipo=temporal --delay=2
```

### 3. Pruebas en Tiempo Real

#### A. Monitoreo de Colas
```bash
# Terminal 1: Ejecutar worker
php artisan queue:work --queue=sunat,default --verbose

# Terminal 2: Monitorear logs
tail -f storage/logs/laravel.log | grep -E "(ReenviarComprobanteSunat|SUNAT)"

# Terminal 3: Ver estado de colas
watch -n 2 "php artisan queue:monitor"
```

#### B. Procesar Comprobantes Pendientes
```bash
# Buscar y encolar comprobantes pendientes
php artisan sunat:procesar-pendientes --limite=5

# Forzar reenvío de todos los comprobantes (incluso enviados)
php artisan sunat:procesar-pendientes --force --limite=10
```

## 🎯 Escenarios de Prueba Específicos

### Escenario 1: Error Temporal de SUNAT
```bash
# 1. Simular error temporal
php artisan sunat:simular-error 112 --tipo=temporal

# 2. Ejecutar worker y observar reintentos
php artisan queue:work --queue=sunat,default --verbose

# 3. Verificar en logs los reintentos con delays incrementales
tail -f storage/logs/laravel.log
```

**Resultado esperado:**
- Job se reintenta 5 veces con delays: 1min, 5min, 15min, 30min, 1h
- Logs muestran cada intento
- Si SUNAT se recupera, el comprobante se envía exitosamente

### Escenario 2: Error Permanente de SUNAT
```bash
# 1. Simular error permanente
php artisan sunat:simular-error 112 --tipo=permanente

# 2. Ejecutar worker
php artisan queue:work --queue=sunat,default --verbose
```

**Resultado esperado:**
- Job falla inmediatamente sin reintentos
- Se registra como job fallido
- Logs muestran error permanente

### Escenario 3: Múltiples Comprobantes
```bash
# 1. Procesar múltiples comprobantes pendientes
php artisan sunat:procesar-pendientes --limite=20

# 2. Ejecutar worker
php artisan queue:work --queue=sunat,default --verbose

# 3. Monitorear procesamiento paralelo
php artisan queue:monitor
```

### Escenario 4: Prueba de Interfaz Web
1. Acceder al sistema web
2. Crear un comprobante (factura/boleta)
3. Si SUNAT está caído, debería aparecer notificación
4. Usar botón "Procesar ahora" para encolar manualmente

## 🔍 Verificación de Resultados

### 1. Logs a Revisar
```bash
# Logs específicos del sistema de colas
grep "ReenviarComprobanteSunat" storage/logs/laravel.log

# Logs de errores de SUNAT
grep "Error.*SUNAT" storage/logs/laravel.log

# Logs de reintentos
grep "reintentará\|intento" storage/logs/laravel.log
```

### 2. Base de Datos
```sql
-- Ver jobs en cola
SELECT * FROM jobs WHERE queue = 'sunat';

-- Ver jobs fallidos
SELECT * FROM failed_jobs WHERE payload LIKE '%ReenviarComprobanteSunat%';

-- Ver estado de comprobantes
SELECT id, serie, numero, enviado_sunat, estado_sunat, cod_sunat 
FROM comprobantes 
WHERE id = 112;
```

### 3. Comandos de Monitoreo
```bash
# Ver jobs fallidos
php artisan queue:failed

# Reintentar jobs fallidos
php artisan queue:retry all

# Limpiar jobs fallidos
php artisan queue:flush

# Ver estadísticas de cola
php artisan queue:monitor
```

## 🐛 Debugging y Troubleshooting

### Problemas Comunes

#### 1. Jobs no se procesan
```bash
# Verificar configuración
php artisan config:show queue

# Verificar tabla jobs
php artisan migrate:status

# Reiniciar worker
php artisan queue:restart
```

#### 2. Errores de memoria
```bash
# Ejecutar worker con más memoria
php artisan queue:work --memory=512

# Verificar límites PHP
php -i | grep memory_limit
```

#### 3. Jobs se ejecutan pero fallan
```bash
# Ver detalles de jobs fallidos
php artisan queue:failed

# Ver logs detallados
tail -f storage/logs/laravel.log | grep ERROR
```

### Comandos de Diagnóstico
```bash
# Estado general del sistema
php artisan sunat:test-sistema --modo=automatico

# Verificar comprobante específico
php artisan sunat:test-sistema --modo=manual --comprobante-id=112

# Limpiar y reiniciar todo
php artisan queue:flush
php artisan queue:restart
php artisan config:clear
```

## 📊 Métricas de Éxito

### Indicadores Positivos:
- ✅ Jobs se encolan correctamente
- ✅ Worker procesa jobs sin errores
- ✅ Reintentos funcionan con delays correctos
- ✅ Errores temporales vs permanentes se detectan bien
- ✅ Comprobantes se actualizan correctamente
- ✅ Logs son claros y detallados

### Indicadores de Problemas:
- ❌ Jobs no se encolan
- ❌ Worker no procesa jobs
- ❌ Todos los errores se tratan como permanentes
- ❌ No hay reintentos
- ❌ Comprobantes no se actualizan
- ❌ Logs vacíos o confusos

## 🚀 Prueba Rápida (5 minutos)

```bash
# 1. Configurar sistema
php artisan sunat:configurar-colas

# 2. Simular error con comprobante existente
php artisan sunat:simular-error 112 --tipo=temporal

# 3. Ejecutar worker (en otra terminal)
php artisan queue:work --queue=sunat,default --verbose

# 4. Monitorear logs (en otra terminal)
tail -f storage/logs/laravel.log | grep "comprobante_id.*112"

# 5. Verificar resultado
php artisan queue:monitor
```

Si todo funciona correctamente, deberías ver:
- Job encolado
- Worker procesando
- Logs de reintentos
- Estado actualizado en base de datos
