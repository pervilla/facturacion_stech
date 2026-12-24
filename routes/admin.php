<?php

use App\Http\Controllers\Admin\AlmacenController;
use App\Http\Controllers\Admin\AsignarController;
use App\Http\Controllers\Admin\CajaController;
use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Admin\CompraController;
use App\Http\Controllers\Admin\ComprobantesController;
use App\Http\Controllers\Admin\EmpresaController;
use App\Http\Controllers\Admin\EntidadComercialController;
use App\Http\Controllers\Admin\FinanzasController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\HospitalityController;
use App\Http\Controllers\Admin\ImportarController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\ItemsController;
use App\Http\Controllers\Admin\MedidaController;
use App\Http\Controllers\Admin\MovimientoKardexController;
use App\Http\Controllers\Admin\PermisoController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\ProductosController;
use App\Http\Controllers\Admin\ReportesController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SeguridadController;
use App\Http\Controllers\Admin\SeriesController;
use App\Http\Controllers\Admin\TicketController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('', [HomeController::class, 'index'])->name('admin.home');

// Rutas del Módulo de Hospitalidad
Route::controller(HospitalityController::class)->group(function () {
    Route::get('hospitality', 'index')->name('hospitality.index');
    Route::get('hospitality/unidades/{tipo?}', 'unidades')->name('hospitality.unidades');
    Route::post('hospitality/unidades/{unidad}/abrir', 'abrirOrden')->name('hospitality.abrir-orden');
    Route::get('hospitality/ordenes/{orden}', 'verOrden')->name('hospitality.orden');
    Route::post('hospitality/ordenes/{orden}/items', 'agregarItem')->name('hospitality.agregar-item');
    Route::post('hospitality/ordenes/{orden}/cerrar', 'cerrarOrden')->name('hospitality.cerrar-orden');
    Route::post('hospitality/ordenes/{orden}/facturar', 'facturarOrden')->name('hospitality.facturar-orden');
});

Route::controller(ImportarController::class)->group(function () {
    Route::get('importar', 'index')->name('admin.importar.index');
    Route::post('importar/list', 'list')->name('admin.importar.list');
    Route::post('importar/select2', 'select2');
    Route::post('importar/listaComprasSunat', 'listaComprasSunat')->name('importar.listaComprasSunat');
    Route::post('importar/getsunat', 'getsunat')->name('importar.getsunat');
    Route::post('importar/listarDetalleDocumentos', 'listarDetalleDocumentos')->name('admin.importar.listar-detalle-documentos');
    Route::post('importar/update_producto', 'update_producto');
    Route::post('importar/procesarFactura', 'procesarFactura');
    Route::post('importar/promediar-costos', 'promediar_costos');
    Route::post('importar/crear-guia-ingreso', 'crear_guia_ingreso');
    Route::post('importar/cambiar_monto', 'cambiar_monto');
    Route::post('importar/actualizaProd', 'actualizaProd');
    Route::post('importar/eliminar-item', 'eliminaProd');
    Route::post('importar/actualizar-unidad', 'actualizarUnidad');
    Route::post('importar/actualizar-tipo-unidad', 'actualizarTipoUnidad');
    Route::post('importar/importa-detalle-comprobante', 'importaDetalleComprobante');
    Route::post('importar/regenerar-codigos', 'regenerarCodigos');
    Route::post('importar/eliminar-items', 'eliminaItems');
    Route::post('importar/aplicar_adicionales', 'aplicar_adicionales');
    Route::post('importar/aplicar_bonificacion', 'aplicar_bonificacion');
    Route::get('importar/visor-comprobante', 'visorComprobante')->name('admin.importar.visor-comprobante');

});

// Rutas de Compras e Insumos (NUEVO MODULO UNIFICADO)
Route::controller(App\Http\Controllers\Admin\CompraController::class)->group(function () {
    Route::get('compras-insumos', 'index')->name('admin.compras.index');
    Route::post('compras-insumos/list', 'list')->name('admin.compras.list');
    Route::get('compras-insumos/create', 'create')->name('admin.compras.create');
    Route::post('compras-insumos', 'store')->name('admin.compras.store');
    Route::get('compras-insumos/buscar-productos', 'buscarProductos')->name('admin.compras.buscar-productos');
    Route::get('compras-insumos/stats', 'stats')->name('admin.compras.stats');

    // COMPRA RAPIDA (INFORMAL / MERCADO)
    Route::get('compras-insumos/rapida', 'compraRapidaCreate')->name('admin.compras.rapida');
    Route::post('compras-insumos/rapida', 'compraRapidaStore')->name('admin.compras.rapida.store');
    Route::post('compras-insumos/rapida/insumo', [ProductosController::class, 'storeInsumoRapido'])->name('admin.compras.rapida.insumo');

    Route::get('compras-insumos/{id}/edit', 'edit')->name('admin.compras.edit');
    Route::put('compras-insumos/{id}', 'update')->name('admin.compras.update');
    Route::delete('compras-insumos/{id}', 'destroy')->name('admin.compras.destroy');

    // SUNAT
    Route::get('compras-insumos/sunat/importar', 'sunatImportar')->name('admin.compras.sunat.importar');
    Route::get('compras-insumos/sunat/visor', 'sunatVisorComprobante')->name('admin.compras.sunat.visor');
    Route::get('compras-insumos/sunat/procesar', 'sunatProcesar')->name('admin.compras.sunat.procesar');
    Route::get('compras-insumos/sunat/importados', 'sunatImportados')->name('admin.compras.sunat.importados');
    Route::post('compras-insumos/sunat/lista', 'sunatLista')->name('admin.compras.sunat.lista');
    Route::post('compras-insumos/sunat/detalle/{idfact}', 'sunatDetalle')->name('admin.compras.sunat.detalle');
    Route::post('compras-insumos/sunat/vincular', 'sunatVincular')->name('admin.compras.sunat.vincular');
    Route::post('compras-insumos/sunat/eliminar-item', 'sunatEliminarItem')->name('admin.compras.sunat.eliminar-item');
    Route::post('compras-insumos/sunat/eliminar-items', 'sunatEliminarItems')->name('admin.compras.sunat.eliminar-items');
    Route::post('compras-insumos/sunat/actualizar-unidad', 'sunatActualizarUnidad')->name('admin.compras.sunat.actualizar-unidad');
    Route::post('compras-insumos/sunat/promediar-costos', 'sunatPromediarCostos')->name('admin.compras.sunat.promediar-costos');
    Route::post('compras-insumos/sunat/cambiar-monto', 'sunatCambiarMonto')->name('admin.compras.sunat.cambiar-monto');
    Route::post('compras-insumos/sunat/regenerar-codigos', 'sunatRegenerarCodigos')->name('admin.compras.sunat.regenerar-codigos');
    Route::post('compras-insumos/sunat/bonificacion-producto', 'sunatBonificacionProducto')->name('admin.compras.sunat.bonificacion-producto');
    Route::post('compras-insumos/sunat/adicionales', 'sunatAplicarAdicionales')->name('admin.compras.sunat.adicionales');
    Route::post('compras-insumos/sunat/bonificacion', 'sunatAplicarBonificacion')->name('admin.compras.sunat.bonificacion');
    Route::post('compras-insumos/sunat/crear-guia', 'sunatCrearGuia')->name('admin.compras.sunat.crear-guia');

    // TRASLADO
    Route::get('compras-insumos/traslado/nuevo', 'trasladoCreate')->name('admin.compras.traslado.create');
    Route::post('compras-insumos/traslado/store', 'trasladoStore')->name('admin.compras.traslado.store');
    Route::post('compras-insumos/traslado/docs/{id}', 'trasladoGenerarDocs')->name('admin.compras.traslado.docs');

    // Parametrizadas al final
    Route::get('compras-insumos/{id}', 'show')->name('admin.compras.show');
});

// Notificaciones internas
Route::controller(App\Http\Controllers\Admin\NotificacionController::class)->group(function () {
    Route::get('notificaciones', 'index')->name('admin.notificaciones.index');
    Route::post('notificaciones/leer-todas', 'leerTodas')->name('admin.notificaciones.leer-todas');
    Route::post('notificaciones/{id}/leer', 'leer')->name('admin.notificaciones.leer');
});

// Rutas de Caja Chica
Route::controller(App\Http\Controllers\Admin\CajaChicaController::class)->middleware('can:finanzas.ver')->group(function () {
    Route::get('caja-chica', 'index')->name('admin.caja_chica.index');
    Route::get('caja-chica/reporte', 'reporte')->name('admin.caja_chica.reporte');
    Route::post('caja-chica', 'store')->name('admin.caja_chica.store');
    Route::post('caja-chica/movimiento', 'registrarMovimiento')->name('admin.caja_chica.movimiento');
    Route::post('caja-chica/{id}/cerrar', 'cerrar')->name('admin.caja_chica.cerrar');
    Route::post('caja-chica/{id}/reabrir', 'reabrir')->name('admin.caja_chica.reabrir');
    Route::get('caja-chica/{id}/historial', 'historial')->name('admin.caja_chica.historial');
});

// Rutas de Recetas
Route::resource('recetas', App\Http\Controllers\Admin\RecetaController::class)
    ->middleware('can:produccion.gestionar')
    ->names([
    'index' => 'admin.recetas.index',
    'create' => 'admin.recetas.create',
    'store' => 'admin.recetas.store',
    'edit' => 'admin.recetas.edit',
    'update' => 'admin.recetas.update',
    'destroy' => 'admin.recetas.destroy',
]);
Route::post('recetas/{id}/duplicar', [App\Http\Controllers\Admin\RecetaController::class, 'duplicar'])
    ->middleware('can:produccion.gestionar')
    ->name('admin.recetas.duplicar');

// Rutas de Produccion
Route::controller(App\Http\Controllers\Admin\RequerimientoProduccionController::class)->group(function () {
    Route::get('requerimientos-produccion', 'index')->name('admin.requerimientos.index');
    Route::get('requerimientos-produccion/nuevo', 'create')->name('admin.requerimientos.create');
    Route::post('requerimientos-produccion', 'store')->name('admin.requerimientos.store');
    Route::post('requerimientos-produccion/consolidar', 'consolidar')->name('admin.requerimientos.consolidar');
    Route::post('requerimientos-produccion/{id}/estado', 'cambiarEstado')->name('admin.requerimientos.estado');
    Route::post('requerimientos-produccion/{id}/reprogramar', 'reprogramarParcial')->name('admin.requerimientos.reprogramar')->middleware('can:produccion.gestionar');
});

Route::controller(App\Http\Controllers\Admin\OrdenProduccionController::class)->middleware('can:produccion.gestionar')->group(function () {
    Route::get('produccion', 'index')->name('admin.produccion.index');
    Route::get('produccion/nuevo', 'create')->name('admin.produccion.create');
    Route::post('produccion', 'store')->name('admin.produccion.store');
    Route::get('produccion/{id}', 'show')->name('admin.produccion.show');
    Route::post('produccion/producir', 'producir')->name('admin.produccion.producir');
    Route::post('produccion/{id}/iniciar', 'iniciar')->name('admin.produccion.iniciar');
    Route::post('produccion/{id}/anular', 'anular')->name('admin.produccion.anular');
    Route::post('produccion/{id}/enviar-tienda', 'enviarTienda')->name('admin.produccion.enviar-tienda');
});

// Interfaz amigable para que empleados/vendedores pidan producción desde el panel
Route::middleware('can:produccion.solicitar')->group(function () {
    Route::get('pedidos-produccion', [\App\Http\Controllers\Admin\PedidoProduccionController::class, 'index'])
        ->name('admin.pedidos-produccion.index');
    Route::post('pedidos-produccion/enviar', [\App\Http\Controllers\Admin\PedidoProduccionController::class, 'store'])
        ->name('admin.pedidos-produccion.store');
    Route::get('pedidos-produccion/mis-pedidos', [\App\Http\Controllers\Admin\PedidoProduccionController::class, 'historial'])
        ->name('admin.pedidos-produccion.historial');
});

// Rutas de Traslados
Route::controller(App\Http\Controllers\Admin\TrasladoController::class)->middleware('can:logistica.traslados')->group(function () {
    Route::get('traslados', 'index')->name('admin.traslados.index');
    Route::get('traslados/nuevo', 'create')->name('admin.traslados.create');
    Route::post('traslados', 'store')->name('admin.traslados.store');
    Route::get('traslados/{id}', 'show')->name('admin.traslados.show');
});

Route::controller(EntidadComercialController::class)->group(function () {
    Route::get('entidades', 'index')->name('admin.entidades.index');
    Route::post('entidades/list', 'list')->name('admin.entidades.list');
    Route::get('entidades/data/{id}', 'getEntidadData')->name('admin.entidades.getdata');
    Route::post('entidades/store', 'store')->name('admin.entidades.store');
    Route::post('entidades/getsunat', 'getsunat')->name('admin.entidades.getsunat');
    Route::post('entidades/select2', 'select2')->name('admin.entidades.select2');
    Route::delete('entidades/{id}', 'destroy')->name('admin.entidades.destroy');
});

Route::controller(ComprobantesController::class)->group(function () {
    Route::get('comprobantes', 'index')->name('comprobantes.index');
    Route::post('comprobantes/list', 'list');
    Route::post('comprobantes/store', 'store')->name('comprobantes.store');
    Route::post('comprobantes/store_io', 'store_io')->name('comprobantes.store_io');
    Route::post('comprobantes/checkStatus', 'checkStatus');
    Route::post('comprobantes/resendXml', 'resendXml');
    Route::post('comprobantes/anularComprobante', 'anularComprobante');
    Route::post('comprobantes/procesar-pendientes', 'procesarPendientes')->name('admin.comprobantes.procesar-pendientes');
    Route::get('comprobantes/estadisticas-jobs', 'estadisticasJobs')->name('admin.comprobantes.estadisticas-jobs');
    Route::get('comprobantes/monitor', 'monitor')->name('admin.comprobantes.monitor');
    Route::post('comprobantes/retry-failed', 'retryFailed')->name('admin.comprobantes.retry-failed');
    Route::post('comprobantes/resumen-diario', 'generarResumenDiario')->name('comprobantes.resumen-diario');
});

// Rutas para procesamiento de jobs vía web (sin autenticación para cron)
Route::controller(App\Http\Controllers\Admin\QueueController::class)->group(function () {
    Route::get('queue/process', 'processJobs')->name('admin.queue.process');
    Route::get('queue/status', 'status')->name('admin.queue.status');
});

// Ruta para monitor (con autenticación)
Route::get('queue/monitor', function () {
    return view('admin.queue.monitor');
})->name('admin.queue.monitor')->middleware('auth');
Route::controller(PosController::class)->group(function () {
    Route::get('vender', 'index')->name('admin.pos.index');
    Route::get('reenvio', 'reenvio');
    Route::post('vender/list', 'list');
    Route::post('vender/listprod', 'listprod');
    Route::post('vender/store', 'store')->name('vender.store.producto');
});

// Asistente de Voz
Route::get('voz', [\App\Http\Controllers\Admin\VozController::class, 'index'])->name('admin.voz.index');
Route::controller(ItemsController::class)->group(function () {
    Route::post('items/store', 'store')->name('admin.items.store');
    Route::post('items/destroy', 'destroy')->name('admin.items.destroy');
});
Route::controller(TicketController::class)->group(function () {
    Route::get('ticket/printid/{id}', 'posdata');
    Route::get('ticket/printid/{id}', 'posdata');
    Route::get('ticket/printpdf/{id}', 'pdf');
    Route::get('ticket/printhtml/{id}', 'html');
    Route::post('pos', 'pos');
});

// Rutas de productos para POS (fuera del middleware Administrador)
Route::controller(ProductosController::class)->group(function () {
    Route::get('productos/buscador', 'buscador')->name('productos.buscador');
    Route::post('productos/unidades', 'obtenerUnidades')->name('productos.unidades');
});

Route::post('series/selecMaximoNumero', [SeriesController::class, 'selecMaximoNumero'])->name('series.selecMaximoNumero');

Route::resource('caja/ingreso', CajaController::class)->names('admin.caja.ingreso');
Route::controller(CajaController::class)->group(function () {
    Route::post('caja/responsable/{id}', 'responsable');
    Route::post('caja/movimientos/{id}', 'movimientos');
    Route::post('caja/ver', 'pos');
    Route::post('caja/ultimaventa', 'ultimaventa');
    Route::post('caja/cerrarcaja', 'cerrarcaja');
});

// Rutas del Módulo de Inventario (con permiso logistica.inventario)
Route::group(['middleware' => ['auth', 'can:logistica.inventario']], function () {
    Route::controller(InventarioController::class)->group(function () {
        Route::get('inventario', 'index')->name('admin.inventario.index');
        Route::get('inventario/list', 'list')->name('admin.inventario.list');
        Route::get('inventario/test-list', function () {
            try {
                $inventarios = \App\Models\Inventario::all();

                return response()->json([
                    'success' => true,
                    'count' => $inventarios->count(),
                    'data' => $inventarios->take(3),
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage(),
                ]);
            }
        })->name('admin.inventario.test-list');

        Route::post('inventario/test-movimiento/{id}', function (\Illuminate\Http\Request $request, $id) {
            try {
                // Simular usuario autenticado
                $usuario = \App\Models\User::first();
                \Illuminate\Support\Facades\Auth::login($usuario);

                // Finalizar inventario si no está finalizado
                $inventario = \App\Models\Inventario::find($id);
                if ($inventario && $inventario->estado !== 'finalizado') {
                    $inventario->estado = 'finalizado';
                    $inventario->fecha_finalizacion = now();
                    $inventario->save();
                }

                // Crear request con datos de prueba
                $testRequest = new \Illuminate\Http\Request([
                    'tipo_movimiento' => $request->input('tipo_movimiento', 'ingreso'),
                    'observaciones' => 'Movimiento de prueba desde ruta de test',
                ]);

                // Ejecutar método del controlador
                $controller = new \App\Http\Controllers\Admin\InventarioController;
                $response = $controller->generarMovimiento($testRequest, $id);

                return $response;

            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        })->name('admin.inventario.test-movimiento-post');

        Route::get('inventario/test-movimiento/{id}', function ($id) {
            try {
                // Finalizar inventario si no está finalizado
                $inventario = \App\Models\Inventario::find($id);
                if ($inventario && $inventario->estado !== 'finalizado') {
                    $inventario->estado = 'finalizado';
                    $inventario->fecha_finalizacion = now();
                    $inventario->save();
                }

                // Obtener detalles con diferencias
                $detalles = \App\Models\InventarioDetalle::where('inventario_id', $id)
                    ->where('diferencia', '!=', 0)
                    ->get();

                return response()->json([
                    'success' => true,
                    'inventario' => $inventario->codigo ?? 'No encontrado',
                    'estado' => $inventario->estado ?? 'No encontrado',
                    'detalles_count' => $detalles->count(),
                    'detalles' => $detalles->take(3)->map(function ($d) {
                        return [
                            'id' => $d->id,
                            'prod_id' => $d->prod_id,
                            'producto_codigo' => $d->producto_codigo,
                            'diferencia' => $d->diferencia,
                            'costo_unitario' => $d->costo_unitario,
                        ];
                    }),
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        })->name('admin.inventario.test-movimiento');
        Route::get('inventario/create', 'create')->name('admin.inventario.create');
        Route::post('inventario/store', 'store')->name('admin.inventario.store');
        Route::get('inventario/{id}', 'show')->name('admin.inventario.show');
        Route::get('inventario/{id}/contar', 'contar')->name('admin.inventario.contar');
        Route::get('inventario/{id}/productos-pendientes', 'productosPendientes')->name('admin.inventario.productos-pendientes');
        Route::get('inventario/{id}/stock-actual/{detalleId}', 'stockActual')->name('admin.inventario.stock-actual');
        Route::post('inventario/{id}/registrar-conteo', 'registrarConteo')->name('admin.inventario.registrar-conteo');
        Route::post('inventario/{id}/corregir-conteo', 'corregirConteo')->name('admin.inventario.corregir-conteo');
        Route::get('inventario/{id}/estadisticas', 'estadisticas')->name('admin.inventario.estadisticas');
        Route::post('inventario/{id}/finalizar', 'finalizar')->name('admin.inventario.finalizar');
        Route::get('inventario/{id}/reporte', 'reporte')->name('admin.inventario.reporte');
        Route::post('inventario/{id}/generar-movimiento', 'generarMovimiento')->name('admin.inventario.generar-movimiento');
    });
});

// Rutas de Productos (con permiso logistica.productos)
Route::group(['middleware' => ['auth', 'can:logistica.productos']], function () {
    Route::controller(ProductosController::class)->group(function () {
        Route::get('productos', 'index');
        Route::post('productos/list', 'list');
        Route::post('productos/store', 'store')->name('productos.store');
        Route::post('productos/insumo-rapido', 'storeInsumoRapido')->name('productos.insumo-rapido');
        Route::post('productos/get', 'getProducto')->name('productos.get');
        Route::post('productos/categoria/store', 'storeCategoria')->name('productos.categoria.store');
        Route::get('productos/listaPreciosPdf', 'listaPreciosPdf')->name('productos.listaPrecios');
        Route::get('productos/search-for-merge', 'searchForMerge')->name('productos.search-for-merge');
        Route::post('productos/merge-preview', 'getProductMergePreview')->name('productos.merge-preview');
        Route::post('productos/merge', 'mergeProducts')->name('productos.merge');
    });
});

Route::group(['middleware' => ['auth', 'role:admin']], function () {
    // Rutas del Módulo de Seguridad
    Route::controller(SeguridadController::class)->group(function () {
        Route::get('seguridad', 'index')->name('admin.seguridad.index');

        // Rutas específicas primero (antes de las parametrizadas)
        Route::get('seguridad/usuarios', 'usuarios')->name('admin.seguridad.usuarios');
        Route::post('seguridad/usuarios/list', 'usuariosList')->name('admin.seguridad.usuarios.list');
        Route::post('seguridad/usuarios/store', 'storeUsuario')->name('admin.seguridad.usuarios.store');

        Route::get('seguridad/roles', 'roles')->name('admin.seguridad.roles');
        Route::post('seguridad/roles/list', 'rolesList')->name('admin.seguridad.roles.list');
        Route::post('seguridad/roles/store', 'storeRol')->name('admin.seguridad.roles.store');
        Route::get('seguridad/roles/all', 'getAllRoles')->name('admin.seguridad.roles.all');

        Route::get('seguridad/permisos', 'permisos')->name('admin.seguridad.permisos');
        Route::post('seguridad/permisos/list', 'permisosList')->name('admin.seguridad.permisos.list');
        Route::post('seguridad/permisos/store', 'storePermiso')->name('admin.seguridad.permisos.store');

        // Rutas parametrizadas al final
        Route::get('seguridad/usuarios/{id}', 'getUsuario')->name('admin.seguridad.usuarios.get');
        Route::post('seguridad/usuarios/{id}/toggle', 'toggleUsuario')->name('admin.seguridad.usuarios.toggle');
        Route::get('seguridad/roles/{id}/get', 'getRol')->name('admin.seguridad.roles.get');
        Route::get('seguridad/roles/{id}/permisos', 'asignarPermisos')->name('admin.seguridad.roles.permisos');
        Route::post('seguridad/roles/{id}/permisos', 'asignarPermisos')->name('admin.seguridad.roles.permisos.update');
        Route::post('seguridad/crear-permisos-pos', 'crearPermisosPos')->name('admin.seguridad.crear-permisos-pos');
        Route::post('seguridad/crear-permisos-entidades', 'crearPermisosEntidades')->name('admin.seguridad.crear-permisos-entidades');
    });

    Route::controller(MovimientoKardexController::class)->group(function () {
        Route::get('movimientos', 'index');
        Route::get('movimientos/nuevo', 'create')->name('admin.movimiento.nuevo');
        Route::post('movimientos/list', 'list');
        Route::post('movimientos/store', 'store')->name('admin.movimientos.store');
        Route::get('movimientos/tajadas', 'tajadas');
    });
    Route::resource('user/rol', RoleController::class)->names('admin.user.rol');
    Route::resource('user/permiso', PermisoController::class)->names('admin.user.permiso');
    Route::resource('user/asignar', AsignarController::class)->names('admin.user.asignar');

    Route::get('bajas', [ComprobantesController::class, 'index']);
    Route::post('bajas/list', [ComprobantesController::class, 'list']);

    Route::controller(SeriesController::class)->group(function () {
        Route::get('series', 'index')->name('admin.series.index');
        Route::post('series', 'store')->name('admin.series.store');
        Route::put('series/{id}', 'update')->name('admin.series.update');
        Route::delete('series/{id}', 'destroy')->name('admin.series.destroy');
    });

    Route::get('tipocambio', [ComprobantesController::class, 'index']);
    Route::post('tipocambio/list', [ComprobantesController::class, 'list']);

    Route::controller(EmpresaController::class)->group(function () {
        Route::post('empresa/store_image', 'store_image')->name('admin.empresa.store_image');
    });
    Route::resource('empresa', EmpresaController::class)->names('admin.empresa');

    Route::controller(CategoriaController::class)->group(function () {
        Route::get('categoria', 'index');
        Route::post('categoria/list', 'list');
        Route::get('categoria/list-simple', 'listSimple');
        Route::post('categoria/store', 'store')->name('categoria.store');
        Route::post('categoria/delete', 'destroy')->name('categoria.destroy');
    });
    Route::controller(MedidaController::class)->group(function () {
        Route::get('medida', 'index');
        Route::post('medida/list', 'list');
        Route::post('medida/store', 'store')->name('medida.store');
    });
    Route::controller(AlmacenController::class)->group(function () {
        Route::get('almacenes', 'index');
        Route::post('almacenes/list', 'list');
        Route::post('almacenes/store', 'store')->name('almacenes.store');
        Route::get('user/almacen', 'listUser');
        Route::post('user/almacen/list', 'listUserAlm');
        Route::post('user/almacen/store', 'storeUser')->name('user.almacen.store');
        Route::post('user/almacen/empresa-completa', 'asignarEmpresaCompleta')->name('user.almacen.empresa-completa');
    });

    // Rutas del Sistema Financiero
    Route::controller(FinanzasController::class)->group(function () {
        Route::get('finanzas', 'index')->name('admin.finanzas');
        Route::get('finanzas/movimientos', 'movimientos')->name('admin.finanzas.movimientos');
        Route::post('finanzas/movimientos', 'store')->name('admin.finanzas.store');
        Route::post('finanzas/movimientos/{id}/pagar', 'marcarPagado')->name('admin.finanzas.marcar-pagado');
        Route::get('finanzas/subcategorias/{categoria}', 'getSubcategorias')->name('admin.finanzas.subcategorias');
        Route::get('finanzas/entidades', 'getEntidades')->name('admin.finanzas.entidades');
        Route::get('finanzas/cuentas-por-pagar', 'cuentasPorPagar')->name('admin.finanzas.cuentas-por-pagar');
        Route::get('finanzas/cuentas-por-cobrar', 'cuentasPorCobrar')->name('admin.finanzas.cuentas-por-cobrar');
        Route::get('finanzas/reportes', 'reportes')->name('admin.finanzas.reportes');
        Route::post('finanzas/importar-comprobantes', 'App\Http\Controllers\Admin\FinanzasImportController@importarComprobantes')->name('admin.finanzas.importar-comprobantes');
        Route::get('finanzas/importar', function () {
            return view('admin.finanzas.importar');
        })->name('admin.finanzas.importar');
    });

    // Gastos Rápidos
    Route::get('gastos/rapido', [App\Http\Controllers\Admin\GastoRapidoController::class, 'create'])->name('admin.gastos.rapido');
    Route::post('gastos/rapido', [App\Http\Controllers\Admin\GastoRapidoController::class, 'store'])->name('admin.gastos.store');

    Route::get('compras', [ComprobantesController::class, 'index']);
    Route::post('compras/list', [ComprobantesController::class, 'list']);

    Route::get('salidas', [ComprobantesController::class, 'index']);
    Route::post('salidas/list', [ComprobantesController::class, 'list']);

    Route::controller(ComprobantesController::class)->group(function () {
        Route::get('comprobantes/rpt/ventas', 'ventas_chartjs');
    });

    Route::controller(\App\Http\Controllers\Admin\SireSunatController::class)->group(function () {
        Route::get('comprobantes/sire', 'index')->name('admin.sire.index');
        Route::get('comprobantes/sire/solicitar/{periodo}', 'solicitarDescargaPropuesta')->name('admin.sire.solicitar');
        Route::get('comprobantes/sire/ticket/{ticket}/{periodo}', 'consultarTicketDescarga')->name('admin.sire.ticket');
        Route::get('comprobantes/sire/descargar/{ticket}/{periodo}', 'descargarPropuesta')->name('admin.sire.descargar');
    });

    // Rutas de Reportes
    Route::controller(ReportesController::class)->group(function () {
        Route::get('reportes/ventas', 'ventas')->name('admin.reportes.ventas');
        Route::post('reportes/ventas/data', 'ventasData')->name('admin.reportes.ventas.data');
        Route::get('reportes/produccion', 'produccion')->name('admin.reportes.produccion');
        Route::post('reportes/produccion/data', 'produccionData')->name('admin.reportes.produccion.data');
        Route::get('reportes/stock-consolidado', 'stockConsolidado')->name('admin.reportes.stock_consolidado');
        Route::get('reportes/consolidado', function () {
            return redirect()->route('admin.finanzas');
        })->name('admin.reportes.consolidado');
    });
    Route::controller(CajaController::class)->group(function () {
        Route::get('caja/listado/{alm?}/{mes?}/{anio?}', 'listado')->name('admin.caja.listado');
        Route::get('caja/ver_caja/{id}/{print}', 'ver_caja');
        Route::post('caja/get_cajas_dia', 'get_cajas_dia');
        Route::post('caja/listar_movimientos', 'listar_movimientos');
        Route::post('caja/editar_caja3', 'editar_caja3');
        Route::post('caja/eliminarcaja', 'eliminarcaja');
        Route::post('caja/eliminar_movimiento', 'eliminar_movimiento');
        Route::post('caja/print_caja', 'print_caja');
    });

    // Rutas de Licencia
    Route::post('licencia/{id}/update', [App\Http\Controllers\Admin\LicenciaController::class, 'update'])->name('admin.licencia.update');


    // Rutas para Resumen Diario
    Route::controller(\App\Http\Controllers\Admin\ResumenController::class)->group(function () {
        Route::get('resumen', 'index')->name('admin.resumen.index');
        Route::post('resumen/enviar', 'enviar')->name('admin.resumen.enviar');
        Route::post('resumen/consultar', 'consultar')->name('admin.resumen.consultar');
    });

    Route::get('/clear-cache', function () {
        $output = '';
        $exitCode = Artisan::call('config:clear');
        $output .= '<p>Configuration cache cleared: ';
        $output .= ($exitCode === 0) ? '<span style="color: green;">✔ Success</span>' : '<span style="color: red;">✖ Failed</span>';
        $output .= '</p>';
        $exitCode = Artisan::call('config:cache');
        $output .= '<p>Configuration cache generated: ';
        $output .= ($exitCode === 0) ? '<span style="color: green;">✔ Success</span>' : '<span style="color: red;">✖ Failed</span>';
        $output .= '</p>';
        $exitCode = Artisan::call('cache:clear');
        $output .= '<p>Application cache cleared: ';
        $output .= ($exitCode === 0) ? '<span style="color: green;">✔ Success</span>' : '<span style="color: red;">✖ Failed</span>';
        $output .= '</p>';
        $exitCode = Artisan::call('route:clear');
        $output .= '<p>Route cache cleared: ';
        $output .= ($exitCode === 0) ? '<span style="color: green;">✔ Success</span>' : '<span style="color: red;">✖ Failed</span>';
        $output .= '</p>';
        $exitCode = Artisan::call('permission:cache-reset');
        $output .= '<p>Permission cache cleared: ';
        $output .= ($exitCode === 0) ? '<span style="color: green;">✔ Success</span>' : '<span style="color: red;">✖ Failed</span>';
        $output .= '</p>';
        $exitCode = Artisan::call('storage:link');
        $output .= '<p>LINK CREADO: ';
        $output .= ($exitCode === 0) ? '<span style="color: green;">✔ Success</span>' : '<span style="color: red;">✖ Failed</span>';
        $output .= '</p>';
        $exitCode = Artisan::call('migrate:legacy-systems');
        $output .= '<p>MIGRACION DE COMPROBANTES: ';
        $output .= ($exitCode === 0) ? '<span style="color: green;">✔ Success</span>' : '<span style="color: red;">✖ Failed</span>';
        $output .= '</p>';
        $output .= '<p><a href="'.url('/home').'">Go to Home</a></p>';
        return $output;
    });
});
