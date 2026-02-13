# Guía para Agregar Nuevo Cliente al Sistema Multi-Tema

Este sistema permite tener múltiples frontends (temas) reutilizando la misma lógica de negocio, controladores y base de datos. Cada cliente tiene su propia apariencia personalizada.

## Estructura Actual

- **Tema Tienda**: Farmacia Online (`/tienda/*`)
- **Tema Pastelería**: Pastelería Artisan (`/pasteleria/*`)

## Pasos para Agregar un Nuevo Cliente (Ej: Ropa)

### 1. Crear Nuevo Layout
Copiar un layout existente y personalizarlo:
```bash
cp resources/views/layouts/tienda.blade.php resources/views/layouts/ropa.blade.php
```

Editar `ropa.blade.php` con:
- Colores, tipografía e imágenes del nuevo cliente
- Textos y contenido específico
- Logo y branding

### 2. Crear Controlador Específico (Opcional)
```bash
php artisan make:controller Ropa\\RopaController
```

El controlador puede extender `TiendaController` o ser independiente. Debe retornar vistas con el prefijo `ropa.`.

### 3. Agregar Rutas
En `routes/web.php`, agregar un nuevo grupo de rutas:
```php
Route::prefix('ropa')->name('ropa.')->group(function () {
    // Página principal
    Route::get('/', [App\Http\Controllers\Ropa\RopaController::class, 'index'])->name('index');
    
    // Reutilizar otros controladores (opcional)
    Route::get('productos', [App\Http\Controllers\Tienda\ProductoController::class, 'index'])->name('productos.index');
    // ... otras rutas similares a tienda y pasteleria
});
```

### 4. Actualizar AppServiceProvider
El `AppServiceProvider` ya tiene el View Composer que detecta automáticamente el prefijo de ruta y asigna el tema. No necesita cambios si sigues el patrón.

El sistema detectará automáticamente:
- `$theme = 'ropa'` (basado en prefijo de ruta)
- `$layout = 'layouts.ropa'` (basado en $theme)

### 5. Crear Categorías Específicas (Opcional)
Ejecutar un seeder para categorías del nuevo tema:
```bash
php artisan make:seeder RopaCategoriaSeeder
```

Luego ejecutarlo:
```bash
php artisan db:seed --class=RopaCategoriaSeeder
```

Las categorías deben tener `'theme' => 'ropa'` para filtrarse automáticamente.

### 6. Crear Vistas Específicas (Opcional)
Crear directorio `resources/views/ropa/` y vistas personalizadas, o reutilizar las vistas existentes de `tienda/` que usan `$layout` dinámico.

### 7. Probar el Nuevo Tema
- Acceder a `http://localhost:8000/ropa`
- Verificar que el layout `ropa.blade.php` se cargue
- Verificar que las rutas funcionen
- Verificar que las categorías del tema correcto se muestren

## Configuración Automática

El sistema ya incluye:

### View Composer (AppServiceProvider.php)
```php
View::composer('*', function ($view) {
    $path = request()->path();
    $theme = 'tienda'; // default
    
    if (str_starts_with($path, 'pasteleria/')) {
        $theme = 'pasteleria';
    } elseif (str_starts_with($path, 'ropa/')) {
        $theme = 'ropa'; // agregar esta condición
    }
    
    $view->with('theme', $theme);
    $view->with('layout', "layouts.$theme");
});
```

### Filtrado por Tema en Controladores
Los controladores principales (`TiendaController`, `PasteleriaController`) ya incluyen scopes para filtrar por tema:
- `CategoriaEcommerce::porTema($theme)`
- `ProductoEcommerce::porTema($theme)`

### Rutas Dinámicas en Vistas
Las vistas usan `route($theme . '.ruta')` para generar URLs correctas.

## Notas Importantes

1. **Base de Datos Compartida**: Todos los clientes comparten los mismos productos, pedidos y clientes. Para separación completa, se necesitaría un sistema multi-tenant.

2. **Categorías por Tema**: Las categorías ahora tienen campo `theme` para filtrarse.

3. **Carrito Compartido**: El carrito de compras se comparte entre todos los temas (misma sesión). Para carritos separados, modificar `CarritoController`.

4. **Imágenes por Tema**: Los productos muestran la misma imagen en todos los temas. Para imágenes específicas, modificar `ProductoEcommerce::getImagenPrincipalAttribute()`.

## Ejemplo Rápido

```bash
# 1. Crear layout
cp resources/views/layouts/tienda.blade.php resources/views/layouts/ropa.blade.php

# 2. Crear controlador
php artisan make:controller Ropa\\RopaController

# 3. Editar RopaController (copiar de PasteleriaController)
# 4. Agregar rutas en web.php
# 5. Crear seeder de categorías
# 6. Actualizar View Composer (si se agrega nuevo prefijo)
# 7. Probar
```

## Solución de Problemas

- **Error 404**: Verificar que las rutas estén definidas correctamente.
- **Layout incorrecto**: Verificar View Composer en `AppServiceProvider`.
- **Categorías vacías**: Verificar que las categorías tengan `theme` correcto y productos asociados.
- **Rutas rotas**: Verificar que las vistas usen `route($theme . '.ruta')`.

## Personalización Avanzada

- **Subdominios**: Modificar middleware para detectar tema por subdominio.
- **Configuración en Base de Datos**: Crear tabla `clientes` con colores, logo, etc.
- **Plantillas CSS Dinámicas**: Generar archivos CSS con variables CSS personalizadas por cliente.