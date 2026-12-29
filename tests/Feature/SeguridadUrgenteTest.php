<?php

namespace Tests\Feature;

use App\Models\Almacene;
use App\Models\Caja;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeguridadUrgenteTest extends TestCase
{
    use DatabaseTransactions;

    private function crearUsuarioConRol(string $rol, array $permisos = []): User
    {
        $role = Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web']);

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
            $role->givePermissionTo($permiso);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function crearAlmacen(Empresa $empresa, string $nombre = 'Almacen'): int
    {
        return DB::table('almacenes')->insertGetId([
            'empresa_id' => $empresa->id,
            'alm_nombre' => $nombre,
            'alm_color' => '#000000',
            'alm_estado' => 1,
            'es_taller' => 0,
        ], 'alm_id');
    }

    private function resetHttp(): void
    {
        $this->flushHeaders();
    }

    public function test_registro_publico_deshabilitado(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_usuario_sin_rol_no_accede_al_panel_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/admin/vender')->assertForbidden();
        $this->actingAs($user)->get('/admin/compras-insumos')->assertForbidden();
        $this->actingAs($user)->get('/admin/comprobantes')->assertForbidden();
    }

    public function test_vendedor_accede_a_pos_pero_no_a_compras_ni_finanzas(): void
    {
        $empresa = Empresa::factory()->create();
        $almId = $this->crearAlmacen($empresa);
        $vendedor = $this->crearUsuarioConRol('vendedor', ['pos.vender', 'ventas.listar']);

        $this->withSession(['almacen' => $almId, 'caja' => 1])
            ->actingAs($vendedor)
            ->get('/admin/vender')
            ->assertOk();

        $this->resetHttp();
        $this->actingAs($vendedor)->get('/admin/compras-insumos')->assertForbidden();
        $this->resetHttp();
        $this->actingAs($vendedor)->get('/admin/finanzas')->assertForbidden();
        $this->resetHttp();
        $this->actingAs($vendedor)->get('/admin/queue/monitor')->assertForbidden();
    }

    public function test_apis_publicas_estan_protegidas(): void
    {
        $this->getJson('/api/grupos-clientes')->assertUnauthorized();

        config(['services.voice.token' => 'token-de-prueba']);
        $this->postJson('/api/voice/message', ['message' => 'hola'])->assertUnauthorized();
        $this->withHeader('X-Voice-Token', 'incorrecto')
            ->postJson('/api/voice/message', ['message' => 'hola'])
            ->assertUnauthorized();

        // Token correcto: pasa el middleware y llega a la validación del controlador
        $this->withHeader('X-Voice-Token', 'token-de-prueba')
            ->postJson('/api/voice/message', [])
            ->assertStatus(422);
    }

    public function test_endpoints_de_cola_y_debug_eliminados(): void
    {
        $admin = $this->usuarioAdmin();

        $this->actingAs($admin)->get('/admin/queue/process')->assertNotFound();
        $this->resetHttp();
        $this->actingAs($admin)->get('/admin/clear-cache')->assertNotFound();
        $this->resetHttp();
        $this->actingAs($admin)->get('/admin/inventario/test-list')->assertNotFound();
        $this->resetHttp();
        $this->actingAs($admin)->getJson('/admin/queue/status')->assertOk()->assertJsonStructure(['pending', 'failed', 'last_check']);
    }

    public function test_no_hay_idor_en_comprobantes_entre_almacenes(): void
    {
        $empresa = Empresa::factory()->create();
        $almA = $this->crearAlmacen($empresa, 'Almacen A');
        $almB = $this->crearAlmacen($empresa, 'Almacen B');
        $cliente = EntidadComercial::factory()->create(['es_cliente' => true, 'estado' => true]);

        $comprobanteB = Comprobante::factory()->create([
            'empresa_id' => $empresa->id,
            'alm_id' => $almB,
            'cliente_id' => $cliente->id,
            'tipo_documento_id' => 1,
            'serie' => 'F001',
            'numero' => 9999,
            'fecha_de_emision' => now(),
            'total_a_pagar' => 100,
        ]);

        $vendedor = $this->crearUsuarioConRol('vendedor', ['pos.vender', 'ventas.listar', 'ventas.anular']);
        $vendedor->almacenes()->attach($almA);

        $this->actingAs($vendedor)->getJson("/admin/ticket/printid/{$comprobanteB->id}")->assertForbidden();
        $this->resetHttp();
        $this->actingAs($vendedor)->postJson('/admin/comprobantes/anularComprobante', [
            'comprobante_id' => $comprobanteB->id,
        ])->assertForbidden();
        $this->resetHttp();
        $this->actingAs($vendedor)->postJson('/admin/comprobantes/store', [
            'comprobante_id' => $comprobanteB->id,
            'tipo_documento_id' => 1,
            'fecha_emision' => now()->toDateString(),
            'id_cliente' => $cliente->id,
            'serie' => 'F001',
        ])->assertForbidden();
    }

    public function test_ticket_usa_la_empresa_del_comprobante_y_admin_puede_verlo(): void
    {
        $empresa1 = Empresa::factory()->create(['empresa' => 'EMPRESA UNO']);
        $empresa2 = Empresa::factory()->create(['empresa' => 'EMPRESA DOS', 'ruc' => '20999999999']);
        $alm2 = $this->crearAlmacen($empresa2, 'Almacen Dos');
        $cliente = EntidadComercial::factory()->create(['es_cliente' => true, 'estado' => true]);

        $comprobante = Comprobante::factory()->create([
            'empresa_id' => $empresa2->id,
            'alm_id' => $alm2,
            'cliente_id' => $cliente->id,
            'tipo_documento_id' => 1,
            'serie' => 'F001',
            'numero' => 7777,
            'fecha_de_emision' => now(),
            'total_a_pagar' => 100,
        ]);

        $admin = $this->usuarioAdmin();

        $this->actingAs($admin)
            ->getJson("/admin/ticket/printid/{$comprobante->id}")
            ->assertOk()
            ->assertJsonPath('datos.empresa.ruc', '20999999999');
    }

    public function test_subida_de_logo_rechaza_archivos_no_imagen(): void
    {
        $admin = $this->usuarioAdmin();
        $archivo = UploadedFile::fake()->create('malicioso.php', 10, 'application/x-php');

        $this->actingAs($admin)
            ->postJson('/admin/empresa/store_image', ['file' => $archivo])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    public function test_archivos_privados_de_compra_requieren_autorizacion(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $empresa = Empresa::factory()->create();
        $almId = $this->crearAlmacen($empresa);
        $cliente = EntidadComercial::factory()->create(['es_cliente' => true, 'estado' => true]);
        $comprobante = Comprobante::factory()->create([
            'empresa_id' => $empresa->id,
            'alm_id' => $almId,
            'cliente_id' => $cliente->id,
            'tipo_documento_id' => 103,
            'serie' => 'GR01',
            'numero' => 7788,
            'fecha_de_emision' => now(),
            'total_a_pagar' => 10,
            'soporte_compra' => 'compras/soportes/privado.pdf',
        ]);
        \Illuminate\Support\Facades\Storage::disk('local')->put('compras/soportes/privado.pdf', '%PDF-1.4');

        $admin = $this->usuarioAdmin();
        $this->actingAs($admin)
            ->get(route('admin.compras.archivo', ['id' => $comprobante->id, 'tipo' => 'soporte']))
            ->assertOk();

        $this->resetHttp();
        $vendedor = $this->crearUsuarioConRol('vendedor', ['pos.vender']);
        $this->actingAs($vendedor)
            ->get(route('admin.compras.archivo', ['id' => $comprobante->id, 'tipo' => 'soporte']))
            ->assertForbidden();
    }

    public function test_actualizar_caja_no_expone_debug(): void
    {
        $admin = $this->usuarioAdmin();
        $caja = Caja::create([
            'CAJ_ALMACEN' => 1,
            'CAJ_ESTADO' => 1,
            'CAJ_FECHA' => now()->toDateString(),
            'CAJ_EFECTIVO' => 0,
        ]);

        $resp = $this->actingAs($admin)->putJson("/admin/caja/ingreso/{$caja->CAJ_NRO}", [
            'CAJ_EFECTIVO' => 15.5,
        ]);

        $resp->assertStatus(302);
        $this->assertEquals(15.5, (float) $caja->fresh()->CAJ_EFECTIVO);
    }
}
