<?php

namespace Tests\Feature;

use App\Models\CategoriaFinanciera;
use App\Models\Comprobante;
use App\Models\ContAsiento;
use App\Models\ContAsientoDetalle;
use App\Models\ContCuenta;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\MovimientoFinanciero;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanzasModuleTest extends TestCase
{
    use DatabaseTransactions;

    private array $cuentas = [];
    private array $categorias = [];
    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['10', 'Efectivo y Equivalentes', 'ACTIVO', 'DEUDORA'],
            ['104', 'Bancos / Cuentas Corrientes', 'ACTIVO', 'DEUDORA'],
            ['12', 'Cuentas por Cobrar Comerciales', 'ACTIVO', 'DEUDORA'],
            ['42', 'Cuentas por Pagar Comerciales', 'PASIVO', 'ACREEDORA'],
            ['60', 'Compras de Insumos / Mercadería', 'GASTO', 'DEUDORA'],
            ['62', 'Gastos de Personal (Sueldos)', 'GASTO', 'DEUDORA'],
            ['63', 'Gastos por Servicios (Luz, Alquiler)', 'GASTO', 'DEUDORA'],
            ['70', 'Ingresos por Ventas', 'INGRESO', 'ACREEDORA'],
        ] as $c) {
            $this->cuentas[$c[0]] = ContCuenta::firstOrCreate(['codigo' => $c[0]], [
                'nombre' => $c[1], 'tipo' => $c[2], 'naturaleza' => $c[3],
            ])->id;
        }

        $this->categorias['ventas'] = CategoriaFinanciera::create([
            'nombre' => 'Ventas POS', 'tipo' => 'ingreso', 'cont_cuenta_id' => $this->cuentas['70'], 'activo' => 1,
        ])->id;
        $this->categorias['compras'] = CategoriaFinanciera::create([
            'nombre' => 'Compras de Insumos', 'tipo' => 'egreso', 'cont_cuenta_id' => $this->cuentas['60'], 'tipo_gasto_ref' => 'otros', 'activo' => 1,
        ])->id;
        $this->categorias['personal'] = CategoriaFinanciera::create([
            'nombre' => 'Gastos de Personal', 'tipo' => 'egreso', 'cont_cuenta_id' => $this->cuentas['62'], 'tipo_gasto_ref' => 'personal', 'activo' => 1,
        ])->id;
        $this->categorias['servicios'] = CategoriaFinanciera::create([
            'nombre' => 'Gastos por Servicios', 'tipo' => 'egreso', 'cont_cuenta_id' => $this->cuentas['63'], 'tipo_gasto_ref' => 'servicios', 'activo' => 1,
        ])->id;

        $this->empresa = Empresa::factory()->create();
    }

    private function url(string $path): string
    {
        return '/admin/'.$path;
    }

    private function crearMovimiento(array $attrs = []): MovimientoFinanciero
    {
        return MovimientoFinanciero::create(array_merge([
            'empresa_id' => $this->empresa->id,
            'fecha' => now()->toDateString(),
            'tipo' => 'egreso',
            'categoria_id' => $this->categorias['servicios'],
            'concepto' => 'Movimiento prueba',
            'monto' => 100,
            'estado_pago' => 'pendiente',
            'fecha_vencimiento' => now()->addDays(3)->toDateString(),
            'usuario_id' => 1,
        ], $attrs));
    }

    private function dataTablesQuery(array $extra = []): array
    {
        $columns = [];
        foreach (['fecha', 'tipo', 'categoria_nombre', 'concepto', 'entidad', 'monto_formateado', 'estado_badge', 'acciones'] as $i => $data) {
            $columns[$i] = ['data' => $data, 'name' => $data, 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']];
        }

        return array_merge([
            'draw' => 1,
            'start' => 0,
            'length' => 50,
            'search' => ['value' => '', 'regex' => 'false'],
            'order' => [['column' => 0, 'dir' => 'desc']],
            'columns' => $columns,
        ], $extra);
    }

    public function test_movimiento_ingreso_pagado_crea_asiento_contable_balanceado(): void
    {
        $user = $this->usuarioAdmin();

        $resp = $this->actingAs($user)->postJson($this->url('finanzas/movimientos'), [
            'fecha' => now()->toDateString(),
            'tipo' => 'ingreso',
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['ventas'],
            'concepto' => 'Venta mostrador',
            'monto' => 118,
            'estado_pago' => 'pagado',
            'metodo_pago' => 'efectivo',
        ]);

        $resp->assertOk()->assertJsonPath('success', true);
        $mov = MovimientoFinanciero::findOrFail($resp->json('movimiento_id'));

        $this->assertSame('ingreso', $mov->tipo);
        $this->assertEquals(118.0, (float) $mov->monto_pagado);
        $this->assertEquals(0.0, (float) $mov->monto_pendiente);

        $asiento = ContAsiento::where('referencia_tipo', 'Finanzas')->where('referencia_id', $mov->id)->first();
        $this->assertNotNull($asiento);

        $detalles = ContAsientoDetalle::where('asiento_id', $asiento->id)->get();
        $this->assertEquals(118.0, (float) $detalles->sum('debe'));
        $this->assertEquals(118.0, (float) $detalles->sum('haber'));
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['10'], 'debe' => 118]);
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['70'], 'haber' => 118]);
    }

    public function test_movimiento_egreso_pendiente_usa_cuenta_por_pagar_y_rechaza_categoria_incorrecta(): void
    {
        $user = $this->usuarioAdmin();

        $resp = $this->actingAs($user)->postJson($this->url('finanzas/movimientos'), [
            'fecha' => now()->toDateString(),
            'tipo' => 'egreso',
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['servicios'],
            'concepto' => 'Recibo de luz',
            'monto' => 50,
            'estado_pago' => 'pendiente',
            'fecha_vencimiento' => now()->addDays(5)->toDateString(),
        ]);

        $resp->assertOk();
        $mov = MovimientoFinanciero::findOrFail($resp->json('movimiento_id'));
        $this->assertEquals(50.0, (float) $mov->monto_pendiente);

        $asiento = ContAsiento::where('referencia_tipo', 'Finanzas')->where('referencia_id', $mov->id)->firstOrFail();
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['63'], 'debe' => 50]);
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['42'], 'haber' => 50]);

        // Categoría de egreso en un ingreso -> 422
        $this->actingAs($user)->postJson($this->url('finanzas/movimientos'), [
            'fecha' => now()->toDateString(),
            'tipo' => 'ingreso',
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['servicios'],
            'concepto' => 'Inválido',
            'monto' => 10,
            'estado_pago' => 'pagado',
            'metodo_pago' => 'efectivo',
        ])->assertStatus(422)->assertJsonValidationErrors(['categoria_id']);
    }

    public function test_pago_parcial_y_total_actualiza_saldos_y_genera_asientos_de_pago(): void
    {
        $user = $this->usuarioAdmin();
        $mov = $this->crearMovimiento(['monto' => 50]);

        $this->actingAs($user)->postJson($this->url("finanzas/movimientos/{$mov->id}/pagar"), [
            'metodo_pago' => 'efectivo',
            'monto_pago' => 20,
            'fecha_pago' => now()->toDateString(),
        ])->assertOk()->assertJsonPath('success', true);

        $mov->refresh();
        $this->assertSame('parcial', $mov->estado_pago);
        $this->assertEquals(20.0, (float) $mov->monto_pagado);
        $this->assertEquals(30.0, (float) $mov->monto_pendiente);

        $pagoAsiento = ContAsiento::where('referencia_tipo', 'FinanzasPago')->where('referencia_id', $mov->id)->firstOrFail();
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $pagoAsiento->id, 'cuenta_id' => $this->cuentas['42'], 'debe' => 20]);
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $pagoAsiento->id, 'cuenta_id' => $this->cuentas['10'], 'haber' => 20]);

        // Pago mayor al pendiente -> 422
        $this->actingAs($user)->postJson($this->url("finanzas/movimientos/{$mov->id}/pagar"), [
            'metodo_pago' => 'efectivo',
            'monto_pago' => 999,
        ])->assertStatus(422);

        // Pago del saldo restante -> pagado
        $this->actingAs($user)->postJson($this->url("finanzas/movimientos/{$mov->id}/pagar"), [
            'metodo_pago' => 'transferencia',
            'monto_pago' => 30,
        ])->assertOk();

        $mov->refresh();
        $this->assertSame('pagado', $mov->estado_pago);
        $this->assertEquals(0.0, (float) $mov->monto_pendiente);
        $this->assertSame(2, ContAsiento::where('referencia_tipo', 'FinanzasPago')->where('referencia_id', $mov->id)->count());
    }

    public function test_pago_masivo_procesa_pendientes_y_no_duplica(): void
    {
        $user = $this->usuarioAdmin();
        $m1 = $this->crearMovimiento(['monto' => 40]);
        $m2 = $this->crearMovimiento(['monto' => 60]);

        $resp = $this->actingAs($user)->postJson($this->url('finanzas/pago-masivo'), [
            'movimiento_ids' => [$m1->id, $m2->id],
            'metodo_pago' => 'transferencia',
            'fecha_pago' => now()->toDateString(),
        ]);

        $resp->assertOk()->assertJsonPath('success', true)->assertJsonPath('pagos_procesados', 2);
        $this->assertSame('pagado', $m1->fresh()->estado_pago);
        $this->assertSame('pagado', $m2->fresh()->estado_pago);

        $asientoPago = ContAsiento::where('referencia_tipo', 'FinanzasPago')->where('referencia_id', $m1->id)->firstOrFail();
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asientoPago->id, 'cuenta_id' => $this->cuentas['104'], 'haber' => 40]);

        // Segunda vez: ya no procesa nada
        $this->actingAs($user)->postJson($this->url('finanzas/pago-masivo'), [
            'movimiento_ids' => [$m1->id, $m2->id],
            'metodo_pago' => 'efectivo',
        ])->assertOk()->assertJsonPath('pagos_procesados', 0)->assertJsonPath('omitidos', 2);
    }

    public function test_editar_movimiento_manual_regenera_asiento_y_no_permite_movimientos_de_comprobante(): void
    {
        $user = $this->usuarioAdmin();
        $mov = $this->crearMovimiento(['monto' => 100]);
        // Generar asiento inicial
        $this->actingAs($user)->postJson($this->url('finanzas/movimientos'), [
            'fecha' => now()->toDateString(),
            'tipo' => 'egreso',
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['servicios'],
            'concepto' => 'Temporal',
            'monto' => 10,
            'estado_pago' => 'pendiente',
        ])->assertOk();

        $this->actingAs($user)->putJson($this->url("finanzas/movimientos/{$mov->id}"), [
            'fecha' => now()->toDateString(),
            'tipo' => 'egreso',
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['personal'],
            'concepto' => 'Planilla actualizada',
            'monto' => 150,
            'estado_pago' => 'pendiente',
        ])->assertOk()->assertJsonPath('success', true);

        $mov->refresh();
        $this->assertEquals(150.0, (float) $mov->monto);
        $this->assertSame('Planilla actualizada', $mov->concepto);

        $asientos = ContAsiento::where('referencia_tipo', 'Finanzas')->where('referencia_id', $mov->id)->get();
        $this->assertCount(1, $asientos);
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asientos->first()->id, 'cuenta_id' => $this->cuentas['62'], 'debe' => 150]);
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asientos->first()->id, 'cuenta_id' => $this->cuentas['42'], 'haber' => 150]);

        $comprobante = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => EntidadComercial::factory()->create()->id,
        ]);
        $auto = $this->crearMovimiento(['comprobante_id' => $comprobante->id]);

        $this->actingAs($user)->putJson($this->url("finanzas/movimientos/{$auto->id}"), [
            'fecha' => now()->toDateString(),
            'tipo' => 'egreso',
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['servicios'],
            'concepto' => 'No editable',
            'monto' => 10,
            'estado_pago' => 'pendiente',
        ])->assertStatus(422);
    }

    public function test_resumen_cuentas_y_filtros_datatables(): void
    {
        $user = $this->usuarioAdmin();
        $proveedor = EntidadComercial::factory()->create(['es_proveedor' => true]);
        $cliente = EntidadComercial::factory()->create(['es_cliente' => true]);

        $this->crearMovimiento([
            'monto' => 100, 'monto_pendiente' => 100, 'monto_pagado' => 0,
            'fecha_vencimiento' => now()->subDay()->toDateString(), 'proveedor_id' => $proveedor->id, 'concepto' => 'Deuda vencida',
        ]);
        $this->crearMovimiento([
            'monto' => 50, 'monto_pendiente' => 30, 'monto_pagado' => 20, 'estado_pago' => 'parcial',
            'fecha_vencimiento' => now()->addDays(3)->toDateString(), 'proveedor_id' => $proveedor->id, 'concepto' => 'Deuda próxima',
        ]);
        $this->crearMovimiento([
            'monto' => 80, 'monto_pendiente' => 0, 'monto_pagado' => 80, 'estado_pago' => 'pagado',
            'fecha_pago' => now()->toDateString(), 'concepto' => 'Deuda pagada',
        ]);
        $this->crearMovimiento([
            'tipo' => 'ingreso', 'categoria_id' => $this->categorias['ventas'],
            'monto' => 200, 'monto_pendiente' => 200, 'monto_pagado' => 0,
            'cliente_id' => $cliente->id, 'concepto' => 'Cobro pendiente',
            'fecha_vencimiento' => now()->addDays(10)->toDateString(),
        ]);

        $r = $this->actingAs($user)->getJson($this->url('finanzas/resumen-cuentas?tipo=egreso'));
        $r->assertOk()->assertJsonPath('total_pendiente', 130)->assertJsonPath('total_vencido', 100)->assertJsonPath('total_proximo', 30)->assertJsonPath('total_pagado_mes', 80);

        $r = $this->actingAs($user)->getJson($this->url('finanzas/resumen-cuentas?tipo=ingreso'));
        $r->assertOk()->assertJsonPath('total_pendiente', 200);

        // DataTables: egresos pendientes/parciales del proveedor con monto >= 50 y búsqueda
        $query = $this->dataTablesQuery([
            'tipo' => 'egreso',
            'estado_pago' => 'pendiente,parcial,vencido',
            'proveedor_id' => $proveedor->id,
            'monto_minimo' => 50,
        ]);
        $resp = $this->actingAs($user)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson($this->url('finanzas/movimientos?'.http_build_query($query)));

        $resp->assertOk();
        $this->assertSame(2, (int) $resp->json('recordsFiltered'));
        $conceptos = collect($resp->json('data'))->pluck('concepto')->all();
        $this->assertContains('Deuda vencida', $conceptos);
        $this->assertContains('Deuda próxima', $conceptos);
        $this->assertNotContains('Deuda pagada', $conceptos);

        // Detalle JSON
        $primero = MovimientoFinanciero::where('concepto', 'Deuda vencida')->firstOrFail();
        $this->actingAs($user)->getJson($this->url("finanzas/movimientos/{$primero->id}"))
            ->assertOk()->assertJsonPath('editable', true)->assertJsonPath('concepto', 'Deuda vencida');
    }

    public function test_reportes_index_y_cuentas_renderizan_con_datos_reales(): void
    {
        $user = $this->usuarioAdmin();
        $hoy = now()->toDateString();

        // Ingreso pagado 118 y egreso pagado 50 -> utilidad 68
        $this->actingAs($user)->postJson($this->url('finanzas/movimientos'), [
            'fecha' => $hoy, 'tipo' => 'ingreso', 'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['ventas'], 'concepto' => 'Venta test',
            'monto' => 118, 'estado_pago' => 'pagado', 'metodo_pago' => 'efectivo',
        ])->assertOk();
        $this->actingAs($user)->postJson($this->url('finanzas/movimientos'), [
            'fecha' => $hoy, 'tipo' => 'egreso', 'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['servicios'], 'concepto' => 'Servicio test',
            'monto' => 50, 'estado_pago' => 'pagado', 'metodo_pago' => 'efectivo',
        ])->assertOk();

        $reportes = $this->actingAs($user)->get($this->url("finanzas/reportes?fecha_inicio={$hoy}&fecha_fin={$hoy}&empresa_id={$this->empresa->id}"));
        $reportes->assertOk()->assertViewHas('plData', function ($pl) {
            return abs($pl['ingresos'] - 118) < 0.01
                && abs($pl['gastos_administrativos'] - 50) < 0.01
                && abs($pl['utilidad'] - 68) < 0.01;
        });
        $reportes->assertViewHas('ingresosCategorias', fn ($c) => count($c) === 1 && abs($c[0]['total'] - 118) < 0.01);

        $this->actingAs($user)->get($this->url('finanzas'))->assertOk();
        $this->actingAs($user)->get($this->url('finanzas/movimientos'))->assertOk();
        $this->actingAs($user)->get($this->url('finanzas/cuentas-por-pagar'))->assertOk()->assertSee('totalPendiente', false);
        $this->actingAs($user)->get($this->url('finanzas/cuentas-por-cobrar'))->assertOk()->assertSee('totalPorCobrar', false);
        $this->actingAs($user)->get($this->url('finanzas/importar'))->assertOk();
        $this->actingAs($user)->get($this->url('gastos/rapido'))->assertOk();
    }

    public function test_importar_comprobantes_crea_movimientos_con_categoria_y_empresa_correctas(): void
    {
        $user = $this->usuarioAdmin();
        $cliente = EntidadComercial::factory()->create(['es_cliente' => true]);
        $comprobante = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $cliente->id,
            'tipo_documento_id' => 1,
            'serie' => 'F001',
            'numero' => 999,
            'fecha_de_emision' => now()->toDateString(),
            'total_a_pagar' => 236,
            'anulado' => 0,
        ]);

        $hoy = now()->toDateString();
        $resp = $this->actingAs($user)->postJson($this->url('finanzas/importar-comprobantes'), [
            'fecha_desde' => $hoy, 'fecha_hasta' => $hoy, 'empresa_id' => $this->empresa->id,
        ]);

        $resp->assertOk()->assertJsonPath('success', true)->assertJsonPath('importados', 1);

        $this->assertDatabaseHas('movimientos_financieros', [
            'comprobante_id' => $comprobante->id,
            'empresa_id' => $this->empresa->id,
            'tipo' => 'ingreso',
            'categoria_id' => $this->categorias['ventas'],
            'estado_pago' => 'pagado',
        ]);
        $mov = MovimientoFinanciero::where('comprobante_id', $comprobante->id)->firstOrFail();
        $this->assertNull($mov->subcategoria_id);

        // No duplica
        $this->actingAs($user)->postJson($this->url('finanzas/importar-comprobantes'), [
            'fecha_desde' => $hoy, 'fecha_hasta' => $hoy, 'empresa_id' => $this->empresa->id,
        ])->assertOk()->assertJsonPath('importados', 0);
    }

    public function test_gasto_rapido_crea_movimiento_y_asiento_contable(): void
    {
        $user = $this->usuarioAdmin();

        $resp = $this->actingAs($user)->post($this->url('gastos/rapido'), [
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['servicios'],
            'fecha' => now()->toDateString(),
            'monto' => 80,
            'concepto' => 'Alquiler local',
            'tipo_gasto' => 'servicios',
        ]);

        $resp->assertRedirect(route('admin.finanzas'));
        $mov = MovimientoFinanciero::where('concepto', 'Alquiler local')->firstOrFail();
        $this->assertSame('egreso', $mov->tipo);
        $this->assertSame('pagado', $mov->estado_pago);

        $asiento = ContAsiento::where('referencia_tipo', 'Finanzas')->where('referencia_id', $mov->id)->firstOrFail();
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['63'], 'debe' => 80]);
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['10'], 'haber' => 80]);

        // Categoría de ingreso en gasto rápido -> rechazada
        $this->actingAs($user)->post($this->url('gastos/rapido'), [
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['ventas'],
            'fecha' => now()->toDateString(),
            'monto' => 80,
            'concepto' => 'Inválido',
            'tipo_gasto' => 'servicios',
        ])->assertSessionHasErrors('categoria_id');
    }
}
