# Servidor Local de Impresión

## Instalación

1. **Requisitos previos:**
   - PHP 7.4 o superior
   - Composer
   - Impresora térmica configurada

2. **Instalación automática:**
   ```bash
   install.bat
   ```

3. **Instalación manual:**
   ```bash
   composer install
   php -S localhost:3000 -t . index.php
   ```

## Configuración

### Configurar impresora en PrintController.php:
```php
private function getConnection()
{
    return "smb://usuario:password@servidor/impresora";
    // o para impresora local:
    // return "LPT1:";
}
```

### Puertos disponibles:
- Puerto principal: 3000
- Puertos alternativos: 8080, 8000, 80

## Uso

El servidor se ejecuta automáticamente cuando guardas un comprobante con la opción "Imprimir".

### Endpoints:
- `GET /status` - Estado del servidor
- `POST /api/print` - Imprimir ticket
- `POST /api/print?test=true` - Imprimir en modo prueba (sin hardware)
- `GET /api/config` - Configuración del sistema
- `GET /api/logs` - Ver logs de prueba
- `GET /test.html` - Página de pruebas interactiva

### Modo de Prueba:
Para probar sin impresora física:
1. Abrir `http://localhost:3000/test.html`
2. Usar botones "Modo Prueba"
3. Revisar logs en `/api/logs`

### Diagnóstico Automático:
```bash
diagnostico.bat
```
Este script verifica:
- Instalación de PHP y Composer
- Dependencias del proyecto
- Estado del servidor
- Abre página de pruebas automáticamente

### Solución de problemas:

1. **Error de conexión:**
   - Ejecutar `diagnostico.bat`
   - Verificar que el servidor esté ejecutándose
   - Comprobar puertos disponibles (3000, 8080, 8000, 80)
   - Revisar configuración de impresora

2. **Error CORS:**
   - El servidor incluye headers CORS automáticamente
   - Verificar que no haya firewall bloqueando

3. **Error de impresión:**
   - Usar modo de prueba primero: `http://localhost:3000/test.html`
   - Verificar conexión de impresora física
   - Comprobar drivers instalados
   - Revisar permisos de red (para impresoras compartidas)
   - Consultar logs: `http://localhost:3000/api/logs`

4. **Dependencias faltantes:**
   ```bash
   composer install
   ```

## Instalación como servicio (Windows)

Para que el servidor se inicie automáticamente:

```cmd
sc create "PrintServer" binPath= "php C:\ruta\al\servidor\index.php" start= auto
sc start "PrintServer"
```