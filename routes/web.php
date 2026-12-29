<?php

use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\HomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Rutas del E-commerce Frontend
Route::prefix('tienda')->name('tienda.')->group(function () {
    // Página principal de la tienda
    Route::get('/', [App\Http\Controllers\Tienda\TiendaController::class, 'index'])->name('index');

    // Productos
    Route::get('productos', [App\Http\Controllers\Tienda\ProductoController::class, 'index'])->name('productos.index');
    Route::get('productos/{slug}', [App\Http\Controllers\Tienda\ProductoController::class, 'show'])->name('productos.show');
    Route::get('productos/vista-rapida', [App\Http\Controllers\Tienda\ProductoController::class, 'vistaRapida'])->name('productos.vista-rapida');
    Route::get('categoria/{slug}', [App\Http\Controllers\Tienda\CategoriaController::class, 'show'])->name('categorias.show');
    Route::get('buscar', [App\Http\Controllers\Tienda\BusquedaController::class, 'index'])->name('buscar');
    Route::get('busqueda', [App\Http\Controllers\Tienda\BusquedaController::class, 'index'])->name('busqueda.index');
    Route::get('busqueda/rapida', [App\Http\Controllers\Tienda\BusquedaController::class, 'busquedaRapida'])->name('busqueda.rapida');
    Route::get('busqueda/autocompletar', [App\Http\Controllers\Tienda\BusquedaController::class, 'autocompletar'])->name('busqueda.autocompletar');

    // Carrito (sin autenticación)
    Route::get('carrito', [App\Http\Controllers\Tienda\CarritoController::class, 'index'])->name('carrito.index');
    Route::post('carrito/agregar', [App\Http\Controllers\Tienda\CarritoController::class, 'agregar'])->name('carrito.agregar');
    Route::put('carrito/{item}', [App\Http\Controllers\Tienda\CarritoController::class, 'actualizar'])->name('carrito.actualizar');
    Route::delete('carrito/{item}', [App\Http\Controllers\Tienda\CarritoController::class, 'eliminar'])->name('carrito.eliminar');
    Route::delete('carrito', [App\Http\Controllers\Tienda\CarritoController::class, 'vaciar'])->name('carrito.vaciar');
    Route::get('carrito/info', [App\Http\Controllers\Tienda\CarritoController::class, 'info'])->name('carrito.info');

    // Autenticación de clientes
    Route::get('login', [App\Http\Controllers\Tienda\Auth\LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [App\Http\Controllers\Tienda\Auth\LoginController::class, 'login']);
    Route::post('logout', [App\Http\Controllers\Tienda\Auth\LoginController::class, 'logout'])->name('logout');
    Route::get('registro', [App\Http\Controllers\Tienda\Auth\RegisterController::class, 'showRegistrationForm'])->name('registro');
    Route::post('registro', [App\Http\Controllers\Tienda\Auth\RegisterController::class, 'register']);

    // Rutas protegidas para clientes autenticados
    Route::middleware('auth:cliente')->group(function () {
        // Checkout
        Route::get('checkout', [App\Http\Controllers\Tienda\CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('checkout', [App\Http\Controllers\Tienda\CheckoutController::class, 'procesar'])->name('checkout.procesar');
        Route::get('checkout/confirmacion/{pedido}', [App\Http\Controllers\Tienda\CheckoutController::class, 'confirmacion'])->name('checkout.confirmacion');

        // Cuenta del cliente
        Route::get('mi-cuenta', [App\Http\Controllers\Tienda\CuentaController::class, 'index'])->name('cuenta.index');
        Route::get('mi-cuenta/pedidos', [App\Http\Controllers\Tienda\CuentaController::class, 'pedidos'])->name('cuenta.pedidos');
        Route::get('mi-cuenta/pedidos/{pedido}', [App\Http\Controllers\Tienda\CuentaController::class, 'verPedido'])->name('cuenta.pedido');
        Route::get('mi-cuenta/direcciones', [App\Http\Controllers\Tienda\CuentaController::class, 'direcciones'])->name('cuenta.direcciones');
        Route::post('mi-cuenta/direcciones', [App\Http\Controllers\Tienda\CuentaController::class, 'guardarDireccion'])->name('cuenta.direcciones.guardar');
        Route::get('mi-cuenta/favoritos', [App\Http\Controllers\Tienda\CuentaController::class, 'favoritos'])->name('cuenta.favoritos');
        Route::post('favoritos/toggle', [App\Http\Controllers\Tienda\FavoritoController::class, 'toggle'])->name('favoritos.toggle');
        Route::get('favoritos', [App\Http\Controllers\Tienda\FavoritoController::class, 'index'])->name('favoritos.index');
        Route::post('favoritos/verificar', [App\Http\Controllers\Tienda\FavoritoController::class, 'verificar'])->name('favoritos.verificar');
        Route::delete('favoritos/eliminar-multiples', [App\Http\Controllers\Tienda\FavoritoController::class, 'eliminarMultiples'])->name('favoritos.eliminar-multiples');
        Route::delete('favoritos/limpiar', [App\Http\Controllers\Tienda\FavoritoController::class, 'limpiar'])->name('favoritos.limpiar');

        // Notificaciones
        Route::get('mi-cuenta/notificaciones', [App\Http\Controllers\Tienda\CuentaController::class, 'notificaciones'])->name('cuenta.notificaciones');
        Route::post('mi-cuenta/notificaciones/{id}/leida', [App\Http\Controllers\Tienda\CuentaController::class, 'marcarNotificacionLeida'])->name('cuenta.notificaciones.leida');
        Route::post('mi-cuenta/notificaciones/marcar-todas', [App\Http\Controllers\Tienda\CuentaController::class, 'marcarTodasLeidas'])->name('cuenta.notificaciones.marcar-todas');
        Route::get('mi-cuenta/notificaciones/no-leidas', [App\Http\Controllers\Tienda\CuentaController::class, 'notificacionesNoLeidas'])->name('cuenta.notificaciones.no-leidas');

        // Perfil
        Route::get('mi-cuenta/perfil', [App\Http\Controllers\Tienda\CuentaController::class, 'perfil'])->name('cuenta.perfil');
        Route::put('mi-cuenta/perfil', [App\Http\Controllers\Tienda\CuentaController::class, 'actualizarPerfil'])->name('cuenta.perfil.actualizar');
        Route::put('mi-cuenta/password', [App\Http\Controllers\Tienda\CuentaController::class, 'cambiarPassword'])->name('cuenta.password');
    });
});

// Rutas de Pastelería
Route::prefix('pasteleria')->name('pasteleria.')->group(function () {
    // Página principal de la pastelería
    Route::get('/', [App\Http\Controllers\Pasteleria\PasteleriaController::class, 'index'])->name('index');

    // Productos
    Route::get('productos', [App\Http\Controllers\Tienda\ProductoController::class, 'index'])->name('productos.index');
    Route::get('productos/{slug}', [App\Http\Controllers\Tienda\ProductoController::class, 'show'])->name('productos.show');
    Route::get('productos/vista-rapida', [App\Http\Controllers\Tienda\ProductoController::class, 'vistaRapida'])->name('productos.vista-rapida');
    Route::get('categoria/{slug}', [App\Http\Controllers\Tienda\CategoriaController::class, 'show'])->name('categorias.show');
    Route::get('buscar', [App\Http\Controllers\Tienda\BusquedaController::class, 'index'])->name('buscar');
    Route::get('busqueda', [App\Http\Controllers\Tienda\BusquedaController::class, 'index'])->name('busqueda.index');
    Route::get('busqueda/rapida', [App\Http\Controllers\Tienda\BusquedaController::class, 'busquedaRapida'])->name('busqueda.rapida');
    Route::get('busqueda/autocompletar', [App\Http\Controllers\Tienda\BusquedaController::class, 'autocompletar'])->name('busqueda.autocompletar');

    // Carrito (sin autenticación)
    Route::get('carrito', [App\Http\Controllers\Tienda\CarritoController::class, 'index'])->name('carrito.index');
    Route::post('carrito/agregar', [App\Http\Controllers\Tienda\CarritoController::class, 'agregar'])->name('carrito.agregar');
    Route::put('carrito/{item}', [App\Http\Controllers\Tienda\CarritoController::class, 'actualizar'])->name('carrito.actualizar');
    Route::delete('carrito/{item}', [App\Http\Controllers\Tienda\CarritoController::class, 'eliminar'])->name('carrito.eliminar');
    Route::delete('carrito', [App\Http\Controllers\Tienda\CarritoController::class, 'vaciar'])->name('carrito.vaciar');
    Route::get('carrito/info', [App\Http\Controllers\Tienda\CarritoController::class, 'info'])->name('carrito.info');

    // Autenticación de clientes
    Route::get('login', [App\Http\Controllers\Tienda\Auth\LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [App\Http\Controllers\Tienda\Auth\LoginController::class, 'login']);
    Route::post('logout', [App\Http\Controllers\Tienda\Auth\LoginController::class, 'logout'])->name('logout');
    Route::get('registro', [App\Http\Controllers\Tienda\Auth\RegisterController::class, 'showRegistrationForm'])->name('registro');
    Route::post('registro', [App\Http\Controllers\Tienda\Auth\RegisterController::class, 'register']);

    // Rutas protegidas para clientes autenticados
    Route::middleware('auth:cliente')->group(function () {
        // Checkout
        Route::get('checkout', [App\Http\Controllers\Tienda\CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('checkout', [App\Http\Controllers\Tienda\CheckoutController::class, 'procesar'])->name('checkout.procesar');
        Route::get('checkout/confirmacion/{pedido}', [App\Http\Controllers\Tienda\CheckoutController::class, 'confirmacion'])->name('checkout.confirmacion');

        // Cuenta del cliente
        Route::get('mi-cuenta', [App\Http\Controllers\Tienda\CuentaController::class, 'index'])->name('cuenta.index');
        Route::get('mi-cuenta/pedidos', [App\Http\Controllers\Tienda\CuentaController::class, 'pedidos'])->name('cuenta.pedidos');
        Route::get('mi-cuenta/pedidos/{pedido}', [App\Http\Controllers\Tienda\CuentaController::class, 'verPedido'])->name('cuenta.pedido');
        Route::get('mi-cuenta/direcciones', [App\Http\Controllers\Tienda\CuentaController::class, 'direcciones'])->name('cuenta.direcciones');
        Route::post('mi-cuenta/direcciones', [App\Http\Controllers\Tienda\CuentaController::class, 'guardarDireccion'])->name('cuenta.direcciones.guardar');
        Route::get('mi-cuenta/favoritos', [App\Http\Controllers\Tienda\CuentaController::class, 'favoritos'])->name('cuenta.favoritos');
        Route::post('favoritos/toggle', [App\Http\Controllers\Tienda\FavoritoController::class, 'toggle'])->name('favoritos.toggle');
        Route::get('favoritos', [App\Http\Controllers\Tienda\FavoritoController::class, 'index'])->name('favoritos.index');
        Route::post('favoritos/verificar', [App\Http\Controllers\Tienda\FavoritoController::class, 'verificar'])->name('favoritos.verificar');
        Route::delete('favoritos/eliminar-multiples', [App\Http\Controllers\Tienda\FavoritoController::class, 'eliminarMultiples'])->name('favoritos.eliminar-multiples');
        Route::delete('favoritos/limpiar', [App\Http\Controllers\Tienda\FavoritoController::class, 'limpiar'])->name('favoritos.limpiar');

        // Notificaciones
        Route::get('mi-cuenta/notificaciones', [App\Http\Controllers\Tienda\CuentaController::class, 'notificaciones'])->name('cuenta.notificaciones');
        Route::post('mi-cuenta/notificaciones/{id}/leida', [App\Http\Controllers\Tienda\CuentaController::class, 'marcarNotificacionLeida'])->name('cuenta.notificaciones.leida');
        Route::post('mi-cuenta/notificaciones/marcar-todas', [App\Http\Controllers\Tienda\CuentaController::class, 'marcarTodasLeidas'])->name('cuenta.notificaciones.marcar-todas');
        Route::get('mi-cuenta/notificaciones/no-leidas', [App\Http\Controllers\Tienda\CuentaController::class, 'notificacionesNoLeidas'])->name('cuenta.notificaciones.no-leidas');

        // Perfil
        Route::get('mi-cuenta/perfil', [App\Http\Controllers\Tienda\CuentaController::class, 'perfil'])->name('cuenta.perfil');
        Route::put('mi-cuenta/perfil', [App\Http\Controllers\Tienda\CuentaController::class, 'actualizarPerfil'])->name('cuenta.perfil.actualizar');
        Route::put('mi-cuenta/password', [App\Http\Controllers\Tienda\CuentaController::class, 'cambiarPassword'])->name('cuenta.password');
    });
});

// Rutas de Ropa
Route::prefix('ropa')->name('ropa.')->group(function () {
    // Página principal de la ropa
    Route::get('/', [App\Http\Controllers\Ropa\RopaController::class, 'index'])->name('index');

    // Productos
    Route::get('productos', [App\Http\Controllers\Tienda\ProductoController::class, 'index'])->name('productos.index');
    Route::get('productos/{slug}', [App\Http\Controllers\Tienda\ProductoController::class, 'show'])->name('productos.show');
    Route::get('productos/vista-rapida', [App\Http\Controllers\Tienda\ProductoController::class, 'vistaRapida'])->name('productos.vista-rapida');
    Route::get('categoria/{slug}', [App\Http\Controllers\Tienda\CategoriaController::class, 'show'])->name('categorias.show');
    Route::get('buscar', [App\Http\Controllers\Tienda\BusquedaController::class, 'index'])->name('buscar');
    Route::get('busqueda', [App\Http\Controllers\Tienda\BusquedaController::class, 'index'])->name('busqueda.index');
    Route::get('busqueda/rapida', [App\Http\Controllers\Tienda\BusquedaController::class, 'busquedaRapida'])->name('busqueda.rapida');
    Route::get('busqueda/autocompletar', [App\Http\Controllers\Tienda\BusquedaController::class, 'autocompletar'])->name('busqueda.autocompletar');

    // Carrito (sin autenticación)
    Route::get('carrito', [App\Http\Controllers\Tienda\CarritoController::class, 'index'])->name('carrito.index');
    Route::post('carrito/agregar', [App\Http\Controllers\Tienda\CarritoController::class, 'agregar'])->name('carrito.agregar');
    Route::put('carrito/{item}', [App\Http\Controllers\Tienda\CarritoController::class, 'actualizar'])->name('carrito.actualizar');
    Route::delete('carrito/{item}', [App\Http\Controllers\Tienda\CarritoController::class, 'eliminar'])->name('carrito.eliminar');
    Route::delete('carrito', [App\Http\Controllers\Tienda\CarritoController::class, 'vaciar'])->name('carrito.vaciar');
    Route::get('carrito/info', [App\Http\Controllers\Tienda\CarritoController::class, 'info'])->name('carrito.info');

    // Autenticación de clientes
    Route::get('login', [App\Http\Controllers\Tienda\Auth\LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [App\Http\Controllers\Tienda\Auth\LoginController::class, 'login']);
    Route::post('logout', [App\Http\Controllers\Tienda\Auth\LoginController::class, 'logout'])->name('logout');
    Route::get('registro', [App\Http\Controllers\Tienda\Auth\RegisterController::class, 'showRegistrationForm'])->name('registro');
    Route::post('registro', [App\Http\Controllers\Tienda\Auth\RegisterController::class, 'register']);

    // Rutas protegidas para clientes autenticados
    Route::middleware('auth:cliente')->group(function () {
        // Checkout
        Route::get('checkout', [App\Http\Controllers\Tienda\CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('checkout', [App\Http\Controllers\Tienda\CheckoutController::class, 'procesar'])->name('checkout.procesar');
        Route::get('checkout/confirmacion/{pedido}', [App\Http\Controllers\Tienda\CheckoutController::class, 'confirmacion'])->name('checkout.confirmacion');

        // Cuenta del cliente
        Route::get('mi-cuenta', [App\Http\Controllers\Tienda\CuentaController::class, 'index'])->name('cuenta.index');
        Route::get('mi-cuenta/pedidos', [App\Http\Controllers\Tienda\CuentaController::class, 'pedidos'])->name('cuenta.pedidos');
        Route::get('mi-cuenta/pedidos/{pedido}', [App\Http\Controllers\Tienda\CuentaController::class, 'verPedido'])->name('cuenta.pedido');
        Route::get('mi-cuenta/direcciones', [App\Http\Controllers\Tienda\CuentaController::class, 'direcciones'])->name('cuenta.direcciones');
        Route::post('mi-cuenta/direcciones', [App\Http\Controllers\Tienda\CuentaController::class, 'guardarDireccion'])->name('cuenta.direcciones.guardar');
        Route::get('mi-cuenta/favoritos', [App\Http\Controllers\Tienda\CuentaController::class, 'favoritos'])->name('cuenta.favoritos');
        Route::post('favoritos/toggle', [App\Http\Controllers\Tienda\FavoritoController::class, 'toggle'])->name('favoritos.toggle');
        Route::get('favoritos', [App\Http\Controllers\Tienda\FavoritoController::class, 'index'])->name('favoritos.index');
        Route::post('favoritos/verificar', [App\Http\Controllers\Tienda\FavoritoController::class, 'verificar'])->name('favoritos.verificar');
        Route::delete('favoritos/eliminar-multiples', [App\Http\Controllers\Tienda\FavoritoController::class, 'eliminarMultiples'])->name('favoritos.eliminar-multiples');
        Route::delete('favoritos/limpiar', [App\Http\Controllers\Tienda\FavoritoController::class, 'limpiar'])->name('favoritos.limpiar');

        // Notificaciones
        Route::get('mi-cuenta/notificaciones', [App\Http\Controllers\Tienda\CuentaController::class, 'notificaciones'])->name('cuenta.notificaciones');
        Route::post('mi-cuenta/notificaciones/{id}/leida', [App\Http\Controllers\Tienda\CuentaController::class, 'marcarNotificacionLeida'])->name('cuenta.notificaciones.leida');
        Route::post('mi-cuenta/notificaciones/marcar-todas', [App\Http\Controllers\Tienda\CuentaController::class, 'marcarTodasLeidas'])->name('cuenta.notificaciones.marcar-todas');
        Route::get('mi-cuenta/notificaciones/no-leidas', [App\Http\Controllers\Tienda\CuentaController::class, 'notificacionesNoLeidas'])->name('cuenta.notificaciones.no-leidas');

        // Perfil
        Route::get('mi-cuenta/perfil', [App\Http\Controllers\Tienda\CuentaController::class, 'perfil'])->name('cuenta.perfil');
        Route::put('mi-cuenta/perfil', [App\Http\Controllers\Tienda\CuentaController::class, 'actualizarPerfil'])->name('cuenta.perfil.actualizar');
        Route::put('mi-cuenta/password', [App\Http\Controllers\Tienda\CuentaController::class, 'cambiarPassword'])->name('cuenta.password');
    });
});

// Ruta principal redirige a la tienda
Route::get('/', function () {
    return redirect()->route('tienda.index');
});
/*
Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
*/
Auth::routes(['register' => false]);

Route::get('/home', [HomeController::class, 'index'])->name('home')->middleware('auth');

Route::middleware(['auth'])->group(function () {
    Route::post('admin/profile/update', [AdminProfileController::class, 'updateProfile'])->name('admin.profile.update');
    Route::post('admin/profile/update/password', [AdminProfileController::class, 'updatePassword'])->name('admin.password.update');
});

Route::get('comprobante-pago/{pedido}', [App\Http\Controllers\Tienda\CuentaController::class, 'comprobantePago'])
    ->middleware('auth:cliente')
    ->name('cliente.comprobante_pago');

Route::group(['middleware' => ['auth', 'role:admin']], function () {
    Route::get('admin/profile', [AdminProfileController::class, 'index'])->name('admin.profile');

    // Rutas para E-commerce Admin
    Route::prefix('admin/ecommerce')->name('admin.ecommerce.')->group(function () {
        // Gestión de productos e-commerce
        Route::get('productos', [App\Http\Controllers\Admin\EcommerceController::class, 'index'])->name('productos.index');
        Route::get('productos/disponibles', [App\Http\Controllers\Admin\EcommerceController::class, 'productosDisponibles'])->name('productos.disponibles');
        Route::post('productos/{producto}/agregar', [App\Http\Controllers\Admin\EcommerceController::class, 'agregarProducto'])->name('productos.agregar');
        Route::get('productos/{producto}/edit', [App\Http\Controllers\Admin\EcommerceController::class, 'edit'])->name('productos.edit');
        Route::put('productos/{producto}', [App\Http\Controllers\Admin\EcommerceController::class, 'update'])->name('productos.update');
        Route::delete('productos/{producto}', [App\Http\Controllers\Admin\EcommerceController::class, 'destroy'])->name('productos.destroy');
        Route::delete('productos/{producto}/imagen/{indice}', [App\Http\Controllers\Admin\EcommerceController::class, 'eliminarImagen'])->name('productos.eliminar-imagen');
        Route::post('productos/orden', [App\Http\Controllers\Admin\EcommerceController::class, 'actualizarOrden'])->name('productos.orden');
        Route::post('productos/{producto}/toggle-activo', [App\Http\Controllers\Admin\EcommerceController::class, 'toggleActivo'])->name('productos.toggle-activo');
        Route::post('productos/{producto}/toggle-destacado', [App\Http\Controllers\Admin\EcommerceController::class, 'toggleDestacado'])->name('productos.toggle-destacado');
        Route::post('productos/{producto}/toggle-banner', [App\Http\Controllers\Admin\EcommerceController::class, 'toggleBanner'])->name('productos.toggle-banner');

        // Gestión de categorías e-commerce
        Route::resource('categorias', App\Http\Controllers\Admin\CategoriaEcommerceController::class);
        Route::post('categorias/orden', [App\Http\Controllers\Admin\CategoriaEcommerceController::class, 'actualizarOrden'])->name('categorias.orden');
        Route::post('categorias/{categoria}/toggle-activo', [App\Http\Controllers\Admin\CategoriaEcommerceController::class, 'toggleActivo'])->name('categorias.toggle-activo');

        // Dashboard E-commerce
        Route::get('dashboard', [App\Http\Controllers\Admin\PedidoEcommerceController::class, 'dashboard'])->name('dashboard');

        // Gestión de pedidos
        Route::get('pedidos', [App\Http\Controllers\Admin\PedidoEcommerceController::class, 'index'])->name('pedidos.index');
        Route::get('pedidos/{pedido}', [App\Http\Controllers\Admin\PedidoEcommerceController::class, 'show'])->name('pedidos.show');
        Route::put('pedidos/{pedido}/estado', [App\Http\Controllers\Admin\PedidoEcommerceController::class, 'actualizarEstado'])->name('pedidos.estado');
        Route::put('pedidos/{pedido}/pago', [App\Http\Controllers\Admin\PedidoEcommerceController::class, 'actualizarEstadoPago'])->name('pedidos.pago');
        Route::put('pedidos/{pedido}/cancelar', [App\Http\Controllers\Admin\PedidoEcommerceController::class, 'cancelar'])->name('pedidos.cancelar');
        Route::delete('pedidos/{pedido}', [App\Http\Controllers\Admin\PedidoEcommerceController::class, 'destroy'])->name('pedidos.destroy');
        Route::get('pedidos/{pedido}/comprobante', [App\Http\Controllers\Admin\PedidoEcommerceController::class, 'verComprobante'])->name('pedidos.comprobante');
        Route::get('pedidos/exportar', [App\Http\Controllers\Admin\PedidoEcommerceController::class, 'exportar'])->name('pedidos.exportar');

        // Gestión de pedidos - COMENTADO (Rutas duplicadas)
        // Route::get('pedidos', [App\Http\Controllers\Admin\PedidoController::class, 'index'])->name('pedidos.index');
        // Route::get('pedidos/{pedido}', [App\Http\Controllers\Admin\PedidoController::class, 'show'])->name('pedidos.show');
        // Route::post('pedidos/{pedido}/confirmar', [App\Http\Controllers\Admin\PedidoController::class, 'confirmar'])->name('pedidos.confirmar');
        // Route::post('pedidos/{pedido}/enviar', [App\Http\Controllers\Admin\PedidoController::class, 'enviar'])->name('pedidos.enviar');
        // Route::post('pedidos/{pedido}/entregar', [App\Http\Controllers\Admin\PedidoController::class, 'entregar'])->name('pedidos.entregar');
        // Route::post('pedidos/{pedido}/cancelar', [App\Http\Controllers\Admin\PedidoController::class, 'cancelar'])->name('pedidos.cancelar');
        // Route::post('pedidos/{pedido}/pago/aprobar', [App\Http\Controllers\Admin\PedidoController::class, 'aprobarPago'])->name('pedidos.aprobar-pago');
        // Route::post('pedidos/{pedido}/pago/rechazar', [App\Http\Controllers\Admin\PedidoController::class, 'rechazarPago'])->name('pedidos.rechazar-pago');

        // Gestión de clientes - COMENTADO TEMPORALMENTE (Controlador no existe)
        // Route::get('clientes', [App\Http\Controllers\Admin\ClienteEcommerceController::class, 'index'])->name('clientes.index');
        // Route::get('clientes/{cliente}', [App\Http\Controllers\Admin\ClienteEcommerceController::class, 'show'])->name('clientes.show');
    });
});

// Preferencia del tema de la barra lateral (claro/oscuro)
Route::post('admin/sidebar-theme/toggle', [App\Http\Controllers\Admin\SidebarThemeController::class, 'toggle'])
    ->middleware('auth')
    ->name('admin.sidebar-theme.toggle');

// Preferencias de la interfaz (panel Customize)
Route::post('admin/ui-settings', [App\Http\Controllers\Admin\UiSettingsController::class, 'store'])
    ->middleware('auth')
    ->name('admin.ui-settings.store');
