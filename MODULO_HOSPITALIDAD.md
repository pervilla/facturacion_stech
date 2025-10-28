# Módulo de Hospitalidad

## Descripción
Módulo diseñado para restaurantes y hoteles que permite manejar mesas/habitaciones, crear órdenes de servicio, acumular consumos y generar facturas/boletas integradas con SUNAT.

## Características Principales

### 1. Tipos de Servicio
- **Restaurante**: Manejo de mesas
- **Hotel**: Manejo de habitaciones
- Extensible para otros tipos de negocio

### 2. Unidades de Servicio
- Mesas o habitaciones con código único
- Estados: Disponible, Ocupado, Reservado, Mantenimiento
- Capacidad y precio base configurables

### 3. Órdenes de Servicio
- Apertura y cierre de órdenes por unidad
- Acumulación de consumos antes de facturar
- Estados: Abierta, Cerrada, Facturada, Cancelada

### 4. Integración con Facturación
- Conversión automática de órdenes a comprobantes
- Soporte para facturas y boletas
- Integración completa con SUNAT

## Instalación

1. Ejecutar el script de configuración:
```bash
setup_hospitality.bat
```

O manualmente:
```bash
php artisan migrate --path=database/migrations/2025_01_15_000001_create_hospitality_tables.php
php artisan db:seed --class=HospitalitySeeder
php artisan config:clear
```

## Uso

### Acceso al Módulo
- URL: `/admin/hospitality`
- Requiere autenticación en el sistema

### Flujo de Trabajo

1. **Ver Dashboard**: Resumen de tipos de servicio y estados
2. **Seleccionar Tipo**: Restaurante o Hotel
3. **Abrir Orden**: En una mesa/habitación disponible
4. **Agregar Consumos**: Productos del catálogo existente
5. **Cerrar Orden**: Cuando el cliente termine
6. **Facturar**: Generar comprobante oficial

### Estados de Unidades
- **Verde (Disponible)**: Lista para nueva orden
- **Amarillo (Ocupado)**: Con orden activa
- **Azul (Reservado)**: Reservada para cliente específico
- **Rojo (Mantenimiento)**: No disponible

## Estructura de Base de Datos

### Tablas Creadas
- `tipos_servicio`: Restaurante, Hotel, etc.
- `unidades_servicio`: Mesas, habitaciones
- `ordenes_servicio`: Cuentas de consumo
- `orden_detalles`: Items consumidos

### Relaciones
- Una unidad puede tener múltiples órdenes históricas
- Una orden activa por unidad
- Múltiples detalles por orden
- Integración con productos existentes

## Personalización

### Agregar Nuevos Tipos de Servicio
```php
TipoServicio::create([
    'nombre' => 'Spa',
    'descripcion' => 'Servicios de spa y relajación'
]);
```

### Configurar Unidades
```php
UnidadServicio::create([
    'codigo' => 'SPA-01',
    'nombre' => 'Cabina VIP',
    'tipo_servicio_id' => $spa->id,
    'capacidad' => 2,
    'precio_base' => 150.00
]);
```

## Ventajas del Sistema

1. **Flexibilidad**: Adaptable a diferentes tipos de negocio
2. **Integración**: Usa el sistema de productos y facturación existente
3. **Trazabilidad**: Historial completo de órdenes y consumos
4. **Cumplimiento**: Integración directa con SUNAT
5. **Escalabilidad**: Fácil agregar nuevos tipos de servicio

## Próximas Mejoras Sugeridas

1. **Reservas**: Sistema de reservas con fechas/horas
2. **Reportes**: Análisis de ocupación y ventas por unidad
3. **Propinas**: Manejo de propinas y servicios
4. **Descuentos**: Sistema de descuentos por tipo de cliente
5. **Notificaciones**: Alertas de tiempo de ocupación
6. **App Móvil**: Interfaz para meseros/recepcionistas

## Soporte
Para dudas o mejoras, contactar al desarrollador del sistema.