<?php

namespace Tests\Feature;

use App\Models\Comprobante;
use App\Models\ContCuenta;
use App\Models\CategoriaFinanciera;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\FinanzasPago;
use App\Models\Item;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CreditoVentasComprasTest extends TestCase
{
    use DatabaseTransactions;

    private Empresa $empresa;
    private int $almId;
    private int $prodId;
    private int $medidaId;
    private int $unidadId;
    private $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create();

        $this->almId = DB::table('almacenes')->insertGetId([
            'empresa_id' => $this->empresa->id,
            'alm_nombre' => 'Almacén Prueba',
            'alm_color' => '#000000',
            'alm_estado' => 1,
            'es_taller' => 0,
        ], 'alm_id');

        $this->user = $this->usuarioAdmin();
        $this->user->almacenes()->attach($this->almId);

        $this->medidaId = DB::table('medida')->insertGetId([
            'medida_codigo_unidad' => 'UND',
            'medida_nombre' => 'UNIDAD',
            'medida_activo' => 1,
        ], 'medida_id');

        $this->prodId = DB::table('productos')->insertGetId([
            'prod_codigo' => 'TEST-CREDITO-'.random_int(1000, 9999),
            'prod_nombre' => 'Producto Crédito Test',
            'prod_categoria_id' => 1,
            'prod_estado' => 1,
            'prod_es_insumo' => 0,
            'prod_maneja_stock' => 1,
            'prod_rendimiento' => 1,
        ], 'prod_id');

        $this->unidadId = DB::table('producto_unidades')->insertGetId([
            'prod_id' => $this->prodId,
            'medida_id' => $this->medidaId,
            'precio' => 100,
            'costo' => 50,
            'factor_conversion' => 1,
        ], 'prod_unidad_id');

        // Categorías/cuentas mínimas para que Finanzas pueda registrar cobros/pagos
        foreach ([
            ['10', 'Efectivo', 'ACTIVO', 'DEUDORA'],
            ['70', 'Ingresos', 'INGRESO', 'ACREEDORA'],
            ['60', 'Compras', 'GASTO', 'DEUDORA'],
            ['42', 'CxP', 'PASIVO', 'ACREEDORA'],
        ] as $c) {
            ContCuenta::firstOrCreate(['codigo' => $c[0]], ['nombre' => $c[1], 'tipo' => $c[2], 'naturaleza' => $c[3]]);
        }
        CategoriaFinanciera::firstOrCreate(['nombre' => 'Ventas POS', 'tipo' => 'ingreso'], [
            'cont_cuenta_id' => ContCuenta::where('codigo', '70')->value('id'),
            'activo' => 1,
        ]);
        CategoriaFinanciera::firstOrCreate(['nombre' => 'Compras de Insumos', 'tipo' => 'egreso'], [
            'cont_cuenta_id' => ContCuenta::where('codigo', '60')->value('id'),
            'tipo_gasto_ref' => 'otros',
            'activo' => 1,
        ]);
    }

    private function crearCliente(): EntidadComercial
    {
        return EntidadComercial::factory()->create([
            'es_cliente' => true,
            'es_proveedor' => true,
            'estado' => true,
        ]);
    }

    private function crearBorradorVenta(EntidadComercial $cliente, int $numero, float $total = 118): Comprobante
    {
        $comprobante = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'alm_id' => $this->almId,
            'cliente_id' => $cliente->id,
            'tipo_documento_id' => 100,
            'serie' => 'T100',
            'numero' => $numero,
            'fecha_de_emision' => now(),
            'fecha_de_vencimiento' => now(),
            'total_a_pagar' => 0,
            'condicion_venta' => '',
            'empleado_insert' => $this->user->id,
        ]);

        Item::factory()->create([
            'comprobante_id' => $comprobante->id,
            'producto_id' => $this->prodId,
            'unidad_id' => $this->medidaId,
            'descripcion' => 'Producto Crédito Test',
            'cantidad' => 1,
            'precio_base' => round($total / 1.18, 2),
            'importe' => $total,
            'subtotal' => round($total / 1.18, 2),
            'igv' => round($total - round($total / 1.18, 2), 2),
            'total' => $total,
        ]);

        return $comprobante;
    }

    public function test_pos_venta_al_credito_calcula_vencimiento_y_alimenta_cuentas_por_cobrar(): void
    {
        $cliente = $this->crearCliente();
        $comprobante = $this->crearBorradorVenta($cliente, 900, 118);
        $hoy = '2026-12-28';

        $resp = $this->withSession(['almacen' => $this->almId, 'caja' => 1, 'igv' => 0.18])
            ->actingAs($this->user)
            ->postJson('/admin/comprobantes/store', [
                'comprobante_id' => $comprobante->id,
                'tipo_documento_id' => 100,
                'fecha_emision' => $hoy,
                'id_cliente' => $cliente->id,
                'serie' => 'T100',
                'condicion_venta' => 'CREDITO',
                'dias_credito' => 15,
            ]);

        $resp->assertOk();
        $this->assertTrue((bool) ($resp->json('result.success') ?? $resp->json('success')));

        $comprobante->refresh();
        $this->assertSame('CREDITO', $comprobante->condicion_venta);
        $this->assertSame($hoy, $comprobante->fecha_de_emision->format('Y-m-d'));
        $this->assertSame('2027-01-12', $comprobante->fecha_de_vencimiento->format('Y-m-d'));
        $this->assertEquals(118.0, (float) $comprobante->total_a_pagar);

        // Aparece automáticamente en Cuentas por Cobrar
        $this->actingAs($this->user)->getJson('/admin/finanzas/resumen-cuentas?tipo=ingreso')
            ->assertOk()
            ->assertJsonPath('total_pendiente', 118);

        // Registrar cobro parcial
        $this->actingAs($this->user)->postJson("/admin/finanzas/comprobantes/{$comprobante->id}/pago", [
            'monto' => 18,
            'fecha' => $hoy,
            'metodo_pago' => 'efectivo',
        ])->assertOk()->assertJsonPath('saldo_restante', 100);

        $this->assertDatabaseHas('finanzas_pagos', [
            'comprobante_id' => $comprobante->id,
            'tipo' => 'ingreso',
            'monto' => 18,
        ]);

        $this->actingAs($this->user)->getJson('/admin/finanzas/resumen-cuentas?tipo=ingreso')
            ->assertOk()
            ->assertJsonPath('total_pendiente', 100);
    }

    public function test_pos_venta_contado_por_defecto_no_entra_a_cuentas_por_cobrar(): void
    {
        $cliente = $this->crearCliente();
        $comprobante = $this->crearBorradorVenta($cliente, 901, 59);
        $hoy = '2026-12-28';

        $resp = $this->withSession(['almacen' => $this->almId, 'caja' => 1, 'igv' => 0.18])
            ->actingAs($this->user)
            ->postJson('/admin/comprobantes/store', [
                'comprobante_id' => $comprobante->id,
                'tipo_documento_id' => 100,
                'fecha_emision' => $hoy,
                'id_cliente' => $cliente->id,
                'serie' => 'T100',
            ]);

        $resp->assertOk();
        $comprobante->refresh();
        $this->assertSame('CONTADO', $comprobante->condicion_venta);
        $this->assertSame($hoy, $comprobante->fecha_de_vencimiento->format('Y-m-d'));

        $this->actingAs($this->user)->getJson('/admin/finanzas/resumen-cuentas?tipo=ingreso')
            ->assertOk()
            ->assertJsonPath('total_pendiente', 0);
    }

    public function test_compra_manual_al_credito_calcula_vencimiento_y_alimenta_cuentas_por_pagar(): void
    {
        $proveedor = $this->crearCliente();
        $fecha = now()->toDateString();
        $vencimientoEsperado = now()->addDays(5)->toDateString();

        $resp = $this->actingAs($this->user)->postJson('/admin/compras-insumos', [
            'alm_id' => $this->almId,
            'proveedor_id' => $proveedor->id,
            'nro_comprobante' => 'F001-900',
            'fecha' => $fecha,
            'condicion_venta' => 'CREDITO',
            'dias_credito' => 5,
            'items' => [[
                'producto_id' => $this->prodId,
                'unidad_id' => $this->unidadId,
                'cantidad' => 2,
                'precio' => 50,
            ]],
        ]);

        $resp->assertOk()->assertJsonPath('success', true);
        $compra = Comprobante::findOrFail($resp->json('comprobante_id'));
        $this->assertSame(103, (int) $compra->tipo_documento_id);
        $this->assertSame('CREDITO', $compra->condicion_venta);
        $this->assertSame($fecha, $compra->fecha_de_emision->format('Y-m-d'));
        $this->assertSame($vencimientoEsperado, $compra->fecha_de_vencimiento->format('Y-m-d'));
        $this->assertEquals(100.0, (float) $compra->total_a_pagar);

        $this->actingAs($this->user)->getJson('/admin/finanzas/resumen-cuentas?tipo=egreso')
            ->assertOk()
            ->assertJsonPath('total_pendiente', 100)
            ->assertJsonPath('total_proximo', 100);

        $this->actingAs($this->user)->postJson("/admin/finanzas/comprobantes/{$compra->id}/pago", [
            'monto' => 40,
            'fecha' => $fecha,
            'metodo_pago' => 'transferencia',
        ])->assertOk()->assertJsonPath('saldo_restante', 60);

        $this->actingAs($this->user)->getJson('/admin/finanzas/resumen-cuentas?tipo=egreso')
            ->assertOk()
            ->assertJsonPath('total_pendiente', 60);
    }

    public function test_compra_manual_edicion_cambia_condicion_y_vencimiento(): void
    {
        $proveedor = $this->crearCliente();
        $fecha = '2026-12-28';

        $resp = $this->actingAs($this->user)->postJson('/admin/compras-insumos', [
            'alm_id' => $this->almId,
            'proveedor_id' => $proveedor->id,
            'fecha' => $fecha,
            'items' => [[
                'producto_id' => $this->prodId,
                'unidad_id' => $this->unidadId,
                'cantidad' => 1,
                'precio' => 30,
            ]],
        ]);
        $resp->assertOk();
        $compra = Comprobante::findOrFail($resp->json('comprobante_id'));
        // Por defecto contado
        $this->assertSame('CONTADO', $compra->condicion_venta);

        // Editar a crédito (5 días)
        $this->actingAs($this->user)->putJson("/admin/compras-insumos/{$compra->id}", [
            'proveedor_id' => $proveedor->id,
            'fecha' => $fecha,
            'condicion_venta' => 'CREDITO',
            'dias_credito' => 5,
            'items' => [[
                'producto_id' => $this->prodId,
                'unidad_id' => $this->unidadId,
                'cantidad' => 1,
                'precio' => 30,
            ]],
        ])->assertOk()->assertJsonPath('success', true);

        $compra->refresh();
        $this->assertSame('CREDITO', $compra->condicion_venta);
        $this->assertSame('2027-01-02', $compra->fecha_de_vencimiento->format('Y-m-d'));
    }

    public function test_validaciones_de_credito_y_vencimiento(): void
    {
        $proveedor = $this->crearCliente();

        // Vencimiento anterior a la fecha de emisión -> 422
        $this->actingAs($this->user)->postJson('/admin/compras-insumos', [
            'alm_id' => $this->almId,
            'proveedor_id' => $proveedor->id,
            'fecha' => '2026-12-28',
            'condicion_venta' => 'CREDITO',
            'fecha_vencimiento' => '2026-12-20',
            'items' => [[
                'producto_id' => $this->prodId,
                'unidad_id' => $this->unidadId,
                'cantidad' => 1,
                'precio' => 10,
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors(['fecha_vencimiento']);

        // Días de crédito fuera de rango
        $this->actingAs($this->user)->postJson('/admin/compras-insumos', [
            'alm_id' => $this->almId,
            'proveedor_id' => $proveedor->id,
            'fecha' => '2026-12-28',
            'condicion_venta' => 'CREDITO',
            'dias_credito' => 500,
            'items' => [[
                'producto_id' => $this->prodId,
                'unidad_id' => $this->unidadId,
                'cantidad' => 1,
                'precio' => 10,
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors(['dias_credito']);
    }

    public function test_pantallas_muestran_campos_de_credito_y_vencimiento(): void
    {
        $this->actingAs($this->user)
            ->get('/admin/compras-insumos/create')
            ->assertOk()
            ->assertSee('Condición de pago')
            ->assertSee('Días de crédito')
            ->assertSee('fecha_vencimiento');

        $this->withSession(['almacen' => $this->almId, 'caja' => 1])
            ->actingAs($this->user)
            ->get('/admin/vender')
            ->assertOk()
            ->assertSee('condicion_venta', false)
            ->assertSee('Días de crédito');
    }
}
