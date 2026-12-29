<?php

namespace Tests\Feature;

use App\Models\CajaChica;
use App\Models\CajaChicaMovimiento;
use App\Models\ClienteEcommerce;
use App\Models\Comprobante;
use App\Models\DireccionCliente;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\Pedido;
use App\Models\ProductoEcommerce;
use App\Models\User;
use App\Notifications\PedidoConfirmado;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ArchivosPrivadosTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function crearAlmacen(Empresa $empresa): int
    {
        return DB::table('almacenes')->insertGetId([
            'empresa_id' => $empresa->id,
            'alm_nombre' => 'Almacén Pruebas',
            'alm_color' => '#000000',
            'alm_estado' => 1,
            'es_taller' => 0,
        ], 'alm_id');
    }

    private function crearClienteEcommerce(?string $email = null): ClienteEcommerce
    {
        return ClienteEcommerce::create([
            'nombre' => 'Cliente',
            'apellidos' => 'Prueba',
            'email' => $email ?? ('cliente_' . uniqid() . '@example.test'),
            'password' => bcrypt('secreto'),
            'telefono' => '999999999',
            'activo' => true,
        ]);
    }

    public function test_migrar_archivos_privados_mueve_legacy_de_public_a_local(): void
    {
        $empresa = Empresa::factory()->create();
        $almId = $this->crearAlmacen($empresa);
        $cliente = EntidadComercial::factory()->create(['es_cliente' => true, 'es_proveedor' => true]);
        $user = User::factory()->create();

        $comprobante = Comprobante::factory()->create([
            'empresa_id' => $empresa->id,
            'alm_id' => $almId,
            'cliente_id' => $cliente->id,
            'soporte_compra' => '/storage/compras/soportes/legacy.pdf',
            'evidencia_compra' => 'compras/evidencias/legacy.jpg',
        ]);

        $caja = CajaChica::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Caja Legacy',
            'saldo' => 100,
            'estado' => 'ABIERTA',
            'responsable_id' => $user->id,
        ]);
        $movimiento = CajaChicaMovimiento::create([
            'caja_chica_id' => $caja->id,
            'tipo' => 'EGRESO',
            'monto' => 10,
            'concepto' => 'Compra legacy',
            'evidencia' => 'caja_chica/evidencias/legacy.jpg',
            'usuario_id' => $user->id,
        ]);

        $clienteEcommerce = $this->crearClienteEcommerce();
        $pedido = Pedido::create([
            'numero_pedido' => 'TEST-LEGACY-001',
            'cliente_id' => $clienteEcommerce->id,
            'cliente_nombre' => 'Cliente Prueba',
            'cliente_email' => $clienteEcommerce->email,
            'cliente_telefono' => '999999999',
            'direccion_entrega' => 'Av. Prueba 123',
            'distrito_entrega' => 'Lima',
            'subtotal' => 20,
            'costo_envio' => 0,
            'total' => 20,
            'metodo_pago' => 'yape',
            'estado' => 'pendiente',
            'estado_pago' => 'pendiente',
            'comprobante_pago' => '/storage/comprobantes/legacy-pedido.jpg',
        ]);

        Storage::disk('public')->put('compras/soportes/legacy.pdf', '%PDF-1.4');
        Storage::disk('public')->put('compras/evidencias/legacy.jpg', 'imagen');
        Storage::disk('public')->put('caja_chica/evidencias/legacy.jpg', 'imagen');
        Storage::disk('public')->put('comprobantes/legacy-pedido.jpg', 'imagen');

        $this->artisan('archivos:migrar-privados')->assertExitCode(0);

        $this->assertTrue(Storage::disk('local')->exists('compras/soportes/legacy.pdf'));
        $this->assertTrue(Storage::disk('local')->exists('compras/evidencias/legacy.jpg'));
        $this->assertTrue(Storage::disk('local')->exists('caja_chica/evidencias/legacy.jpg'));
        $this->assertTrue(Storage::disk('local')->exists('comprobantes/legacy-pedido.jpg'));

        $this->assertFalse(Storage::disk('public')->exists('compras/soportes/legacy.pdf'));
        $this->assertFalse(Storage::disk('public')->exists('compras/evidencias/legacy.jpg'));
        $this->assertFalse(Storage::disk('public')->exists('caja_chica/evidencias/legacy.jpg'));
        $this->assertFalse(Storage::disk('public')->exists('comprobantes/legacy-pedido.jpg'));

        $this->assertSame('compras/soportes/legacy.pdf', $comprobante->fresh()->soporte_compra);
        $this->assertSame('compras/evidencias/legacy.jpg', $comprobante->fresh()->evidencia_compra);
        $this->assertSame('caja_chica/evidencias/legacy.jpg', $movimiento->fresh()->evidencia);
        $this->assertSame('comprobantes/legacy-pedido.jpg', $pedido->fresh()->comprobante_pago);
    }

    public function test_migrar_archivos_privados_dry_run_no_modifica_nada(): void
    {
        Storage::disk('public')->put('comprobantes/dry.jpg', 'contenido');

        $cliente = $this->crearClienteEcommerce('dry@example.test');
        $pedido = Pedido::create([
            'numero_pedido' => 'TEST-DRY-001',
            'cliente_id' => $cliente->id,
            'cliente_nombre' => 'Cliente Prueba',
            'cliente_email' => $cliente->email,
            'cliente_telefono' => '999999999',
            'direccion_entrega' => 'Av. Prueba 123',
            'distrito_entrega' => 'Lima',
            'subtotal' => 20,
            'costo_envio' => 0,
            'total' => 20,
            'metodo_pago' => 'yape',
            'estado' => 'pendiente',
            'estado_pago' => 'pendiente',
            'comprobante_pago' => '/storage/comprobantes/dry.jpg',
        ]);

        $this->artisan('archivos:migrar-privados', ['--dry-run' => true])->assertExitCode(0);

        $this->assertFalse(Storage::disk('local')->exists('comprobantes/dry.jpg'));
        $this->assertTrue(Storage::disk('public')->exists('comprobantes/dry.jpg'));
        $this->assertSame('/storage/comprobantes/dry.jpg', $pedido->fresh()->comprobante_pago);
    }

    public function test_evidencia_de_caja_chica_requiere_acceso_a_la_caja(): void
    {
        $empresa = Empresa::factory()->create();
        $user = User::factory()->create();
        $caja = CajaChica::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Caja Evidencia',
            'saldo' => 100,
            'estado' => 'ABIERTA',
            'responsable_id' => $user->id,
        ]);
        $movimiento = CajaChicaMovimiento::create([
            'caja_chica_id' => $caja->id,
            'tipo' => 'EGRESO',
            'monto' => 10,
            'concepto' => 'Prueba',
            'evidencia' => 'caja_chica/evidencias/foto.jpg',
            'usuario_id' => $user->id,
        ]);
        Storage::disk('local')->put('caja_chica/evidencias/foto.jpg', 'imagen');

        $admin = $this->usuarioAdmin();
        $this->actingAs($admin)
            ->get(route('admin.caja_chica.evidencia', $movimiento->id))
            ->assertOk();

        $this->flushHeaders();

        $role = Role::firstOrCreate(['name' => 'vendedor', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'finanzas.ver', 'guard_name' => 'web']);
        $role->givePermissionTo('finanzas.ver');
        $ajeno = User::factory()->create();
        $ajeno->assignRole($role);

        $this->actingAs($ajeno)
            ->get(route('admin.caja_chica.evidencia', $movimiento->id))
            ->assertForbidden();
    }

    public function test_checkout_guarda_comprobante_en_disco_privado_y_solo_dueno_lo_descarga(): void
    {
        Notification::fake();

        $cliente = $this->crearClienteEcommerce();
        $otroCliente = $this->crearClienteEcommerce();

        $direccion = DireccionCliente::create([
            'cliente_id' => $cliente->id,
            'alias' => 'Casa',
            'direccion' => 'Av. Prueba 123',
            'distrito' => 'Lima',
            'provincia' => 'Lima',
            'departamento' => 'Lima',
            'predeterminada' => true,
        ]);

        $prodId = DB::table('productos')->insertGetId([
            'prod_codigo' => 'TEST-ECOM-' . uniqid(),
            'prod_nombre' => 'Producto Ecommerce Prueba',
            'prod_categoria_id' => 1,
            'prod_estado' => 1,
            'prod_es_insumo' => 0,
            'prod_maneja_stock' => 1,
            'prod_rendimiento' => 1,
            'prod_stock' => 10,
        ], 'prod_id');

        $producto = ProductoEcommerce::create([
            'producto_id' => $prodId,
            'activo' => true,
            'precio_online' => 20,
            'stock_minimo' => 0,
            'slug' => 'producto-ecommerce-prueba-' . uniqid(),
        ]);

        $response = $this->actingAs($cliente, 'cliente')
            ->withSession(['carrito' => [
                $producto->id => ['cantidad' => 1, 'nombre' => 'Producto Ecommerce Prueba'],
            ]])
            ->post(route('tienda.checkout.procesar'), [
                'direccion_id' => $direccion->id,
                'metodo_pago' => 'yape',
                'comprobante_pago' => UploadedFile::fake()->image('voucher.jpg'),
            ]);

        $pedido = Pedido::where('cliente_id', $cliente->id)->firstOrFail();
        $response->assertRedirect(route('tienda.checkout.confirmacion', $pedido->id));

        $path = $pedido->comprobante_pago;
        $this->assertNotEmpty($path);
        $this->assertStringStartsWith('comprobantes/', $path);
        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertFalse(Storage::disk('public')->exists($path));
        Notification::assertSentTo($cliente, PedidoConfirmado::class);

        $this->actingAs($cliente, 'cliente')
            ->get(route('cliente.comprobante_pago', $pedido->id))
            ->assertOk();

        $this->flushHeaders();

        $this->actingAs($otroCliente, 'cliente')
            ->get(route('cliente.comprobante_pago', $pedido->id))
            ->assertNotFound();
    }
}
