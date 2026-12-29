<?php

namespace Tests\Feature;

use App\Models\CategoriaFinanciera;
use App\Models\Comprobante;
use App\Models\ContAsiento;
use App\Models\ContAsientoDetalle;
use App\Models\ContCuenta;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\FinanzasPago;
use App\Models\MovimientoFinanciero;
use App\Observers\ComprobanteObserver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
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
                'nombre' => $c[1],
                'tipo' => $c[2],
                'naturaleza' => $c[3],
            ])->id;
        }

        $this->categorias['ventas'] = CategoriaFinanciera::create([
            'nombre' => 'Ventas POS',
            'tipo' => 'ingreso',
            'cont_cuenta_id' => $this->cuentas['70'],
            'activo' => 1,
        ])->id;
        $this->categorias['compras'] = CategoriaFinanciera::create([
            'nombre' => 'Compras de Insumos',
            'tipo' => 'egreso',
            'cont_cuenta_id' => $this->cuentas['60'],
            'tipo_gasto_ref' => 'otros',
            'activo' => 1,
        ])->id;
        $this->categorias['personal'] = CategoriaFinanciera::create([
            'nombre' => 'Gastos de Personal',
            'tipo' => 'egreso',
            'cont_cuenta_id' => $this->cuentas['62'],
            'tipo_gasto_ref' => 'personal',
            'activo' => 1,
        ])->id;
        $this->categorias['servicios'] = CategoriaFinanciera::create([
            'nombre' => 'Gastos por Servicios',
            'tipo' => 'egreso',
            'cont_cuenta_id' => $this->cuentas['63'],
            'tipo_gasto_ref' => 'servicios',
            'activo' => 1,
        ])->id;

        $this->empresa = Empresa::factory()->create();
    }

    private function url(string $path): string
    {
        return '/admin/'.$path;
    }

    private function crearCliente(array $attrs = []): EntidadComercial
    {
        return EntidadComercial::factory()->create(array_merge([
            'es_cliente' => true,
            'es_proveedor' => true,
        ], $attrs));
    }

    private function crearComprobante(array $attrs = []): Comprobante
    {
        $cliente = $attrs['cliente_id'] ?? $this->crearCliente()->id;
        unset($attrs['cliente_id']);

        return Comprobante::factory()->create(array_merge([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $cliente,
            'tipo_documento_id' => 1,
            'serie' => 'F001',
            'numero' => random_int(1000, 999999),
            'fecha_de_emision' => now()->toDateString(),
            'fecha_de_vencimiento' => null,
            'total_a_pagar' => 100,
            'condicion_venta' => 'CONTADO',
            'anulado' => 0,
            'eliminado' => 0,
            'empleado_insert' => 1,
        ], $attrs));
    }

    private function crearMovimiento(array $attrs = []): MovimientoFinanciero
    {
        return MovimientoFinanciero::create(array_merge([
            'empresa_id' => $this->empresa->id,
            'fecha' => now()->toDateString(),
            'tipo' => 'egreso',
            'categoria_id' => $this->categorias['servicios'],
            'concepto' => 'Movimiento manual prueba',
            'monto' => 100,
            'estado_pago' => 'pendiente',
            'fecha_vencimiento' => now()->addDays(3)->toDateString(),
            'usuario_id' => 1,
        ], $attrs));
    }

    private function dataTablesQuery(array $columnas, array $extra = []): array
    {
        $columns = [];

        foreach ($columnas as $i => $col) {
            $data = $col['data'] ?? $col;
            $name = $col['name'] ?? $data;
            $columns[$i] = [
                'data' => $data,
                'name' => $name,
                'searchable' => 'true',
                'orderable' => 'true',
                'search' => ['value' => '', 'regex' => 'false'],
            ];
        }

        return array_merge([
            'draw' => 1,
            'start' => 0,
            'length' => 25,
            'search' => ['value' => '', 'regex' => 'false'],
            'order' => [['column' => 0, 'dir' => 'desc']],
            'columns' => $columns,
        ], $extra);
    }

    private function dataTableRequest($user, string $path, array $columnas, array $extra = [])
    {
        $query = $this->dataTablesQuery($columnas, $extra);

        $this->resetHttpState();

        $response = $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->getJson($this->url($path).'?'.http_build_query($query));

        $this->resetHttpState();

        return $response;
    }

    private function visitar($user, string $path)
    {
        $this->resetHttpState();

        $response = $this->actingAs($user)->get($this->url($path));

        $this->resetHttpState();

        return $response;
    }

    private function resetHttpState(): void
    {
        $this->flushHeaders();
        app()->forgetInstance('datatables');
        app()->forgetInstance('datatables.request');
    }

    public function test_resumen_financiero_combina_comprobantes_y_manuales_sin_copiarlos(): void
    {
        $user = $this->usuarioAdmin();
        $cliente = $this->crearCliente();
        $hoy = now()->toDateString();

        $this->crearComprobante(['cliente_id' => $cliente->id, 'serie' => 'F001', 'numero' => 801, 'total_a_pagar' => 100, 'fecha_de_emision' => $hoy.' 09:00:00']);
        $this->crearComprobante(['cliente_id' => $cliente->id, 'tipo_documento_id' => 3, 'serie' => 'B001', 'numero' => 802, 'total_a_pagar' => 50, 'fecha_de_emision' => $hoy.' 15:30:00']);
        $this->crearComprobante(['cliente_id' => $cliente->id, 'tipo_documento_id' => 103, 'serie' => 'GR01', 'numero' => 803, 'total_a_pagar' => 40]);
        // Excluidos: anulado e intercompany
        $this->crearComprobante(['cliente_id' => $cliente->id, 'serie' => 'F001', 'numero' => 804, 'total_a_pagar' => 999, 'anulado' => 1]);
        $this->crearComprobante([
            'cliente_id' => $cliente->id, 'serie' => 'F001', 'numero' => 805, 'total_a_pagar' => 500,
            'condicion_venta' => 'CREDITO', 'observaciones' => 'VENTA INTER-COMPANY: Traslado #88',
        ]);
        // Otra empresa no debe entrar al filtro
        $otraEmpresa = Empresa::factory()->create();
        $this->crearComprobante(['empresa_id' => $otraEmpresa->id, 'serie' => 'F002', 'numero' => 806, 'total_a_pagar' => 777]);

        $this->crearMovimiento(['categoria_id' => $this->categorias['servicios'], 'concepto' => 'Luz', 'monto' => 10, 'estado_pago' => 'pagado', 'fecha_pago' => $hoy]);
        $this->crearMovimiento(['categoria_id' => $this->categorias['ventas'], 'concepto' => 'Otro ingreso', 'tipo' => 'ingreso', 'monto' => 5, 'estado_pago' => 'pagado', 'fecha_pago' => $hoy]);
        $this->crearMovimiento(['concepto' => 'Anulado', 'monto' => 999, 'estado_pago' => 'anulado']);

        $this->assertSame(0, MovimientoFinanciero::whereNotNull('comprobante_id')->count());
        $this->assertSame(3, MovimientoFinanciero::count()); // solo manuales

        $resp = $this->visitar($user, "finanzas?fecha_inicio={$hoy}&fecha_fin={$hoy}&empresa_id={$this->empresa->id}");

        $resp->assertOk()->assertViewHas('resumen', function ($r) {
            return abs($r['ventas'] - 150) < 0.01
                && abs($r['compras'] - 40) < 0.01
                && abs($r['gastos'] - 10) < 0.01
                && abs($r['otros_ingresos'] - 5) < 0.01
                && abs($r['ingresos'] - 155) < 0.01
                && abs($r['egresos'] - 50) < 0.01
                && abs($r['resultado'] - 105) < 0.01
                && $r['cantidad_ventas'] === 2
                && $r['cantidad_compras'] === 1;
        });

        // Los comprobantes siguen sin copiarse a movimientos_financieros
        $this->assertSame(3, MovimientoFinanciero::count());
        $this->assertSame(0, MovimientoFinanciero::whereNotNull('comprobante_id')->count());
    }

    public function test_ventas_y_compras_listan_comprobantes_con_filtros_y_totales(): void
    {
        $user = $this->usuarioAdmin();
        $cliente = $this->crearCliente();
        $hoy = now()->toDateString();

        $this->crearComprobante(['cliente_id' => $cliente->id, 'serie' => 'F001', 'numero' => 811, 'total_a_pagar' => 118, 'fecha_de_emision' => $hoy]);
        $this->crearComprobante(['cliente_id' => $cliente->id, 'serie' => 'F001', 'numero' => 812, 'total_a_pagar' => 200, 'fecha_de_emision' => now()->subMonth()->toDateString()]);
        $this->crearComprobante(['cliente_id' => $cliente->id, 'tipo_documento_id' => 103, 'serie' => 'GR01', 'numero' => 813, 'total_a_pagar' => 75, 'fecha_de_emision' => $hoy]);

        $this->visitar($user, "finanzas/ventas?fecha_desde={$hoy}&fecha_fin={$hoy}&empresa_id={$this->empresa->id}")
            ->assertOk()
            ->assertSee('Listado de ventas')
            ->assertViewHas('resumen', fn ($r) => abs($r['total'] - 118) < 0.01 && $r['count'] === 1);

        $columnsVentas = [
            ['data' => 'fecha_de_emision', 'name' => 'comprobantes.fecha_de_emision'],
            'documento', 'tipo_doc', 'entidad', 'empresa_nombre', 'condicion_badge',
            ['data' => 'total_formateado', 'name' => 'comprobantes.total_a_pagar'],
        ];
        $resp = $this->dataTableRequest($user, 'finanzas/ventas', $columnsVentas, [
            'fecha_desde' => $hoy, 'fecha_fin' => $hoy, 'empresa_id' => $this->empresa->id,
        ]);
        $resp->assertOk();
        $this->assertSame(1, (int) $resp->json('recordsFiltered'));
        $this->assertSame('F001-811', $resp->json('data.0.documento'));
        $this->assertStringContainsString('118.00', $resp->json('data.0.total_formateado'));
        $this->assertStringContainsString('Contado', $resp->json('data.0.condicion_badge'));

        $this->visitar($user, "finanzas/compras?fecha_desde={$hoy}&fecha_fin={$hoy}&empresa_id={$this->empresa->id}")
            ->assertOk()
            ->assertSee('Listado de compras')
            ->assertViewHas('resumen', fn ($r) => abs($r['total'] - 75) < 0.01 && $r['count'] === 1);

        $columnsCompras = [
            ['data' => 'fecha_de_emision', 'name' => 'comprobantes.fecha_de_emision'],
            'documento', 'tipo_doc', 'entidad', 'empresa_nombre', 'condicion_badge',
            ['data' => 'total_formateado', 'name' => 'comprobantes.total_a_pagar'],
        ];
        $respCompra = $this->dataTableRequest($user, 'finanzas/compras', $columnsCompras, [
            'fecha_desde' => $hoy, 'fecha_fin' => $hoy, 'empresa_id' => $this->empresa->id,
        ]);
        $respCompra->assertOk();
        $this->assertSame(1, (int) $respCompra->json('recordsFiltered'));
        $this->assertSame('GR01-813', $respCompra->json('data.0.documento'));

        $this->assertSame(0, MovimientoFinanciero::whereNotNull('comprobante_id')->count());
    }

    public function test_gastos_manuales_crean_actualizan_pagan_anulan_y_generan_asientos(): void
    {
        $user = $this->usuarioAdmin();
        $hoy = now()->toDateString();

        $resp = $this->actingAs($user)->postJson($this->url('finanzas/movimientos'), [
            'fecha' => $hoy,
            'tipo' => 'egreso',
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['servicios'],
            'concepto' => 'Recibo de luz',
            'monto' => 50,
            'estado_pago' => 'pendiente',
            'fecha_vencimiento' => now()->addDays(5)->toDateString(),
        ]);
        $resp->assertOk()->assertJsonPath('success', true);
        $mov = MovimientoFinanciero::findOrFail($resp->json('movimiento_id'));
        $this->assertNull($mov->comprobante_id);
        $this->assertEquals(50.0, (float) $mov->monto_pendiente);
        $this->assertEquals(0.0, (float) $mov->monto_pagado);

        $asiento = ContAsiento::where('referencia_tipo', 'Finanzas')->where('referencia_id', $mov->id)->firstOrFail();
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['63'], 'debe' => 50]);
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['42'], 'haber' => 50]);

        // Categoría de ingreso en un egreso -> 422
        $this->actingAs($user)->postJson($this->url('finanzas/movimientos'), [
            'fecha' => $hoy, 'tipo' => 'egreso', 'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['ventas'], 'concepto' => 'Inválido',
            'monto' => 10, 'estado_pago' => 'pagado',
        ])->assertStatus(422)->assertJsonValidationErrors(['categoria_id']);

        // Editar: cambia categoría y monto, regenera asiento
        $this->actingAs($user)->putJson($this->url("finanzas/movimientos/{$mov->id}"), [
            'fecha' => $hoy,
            'tipo' => 'egreso',
            'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['personal'],
            'concepto' => 'Planilla ajustada',
            'monto' => 60,
            'estado_pago' => 'pendiente',
        ])->assertOk()->assertJsonPath('success', true);

        $mov->refresh();
        $this->assertSame('Planilla ajustada', $mov->concepto);
        $this->assertEquals(60.0, (float) $mov->monto_pendiente);
        $this->assertSame(1, ContAsiento::where('referencia_tipo', 'Finanzas')->where('referencia_id', $mov->id)->count());
        $asiento = ContAsiento::where('referencia_tipo', 'Finanzas')->where('referencia_id', $mov->id)->firstOrFail();
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['62'], 'debe' => 60]);
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $asiento->id, 'cuenta_id' => $this->cuentas['42'], 'haber' => 60]);

        // Pago parcial
        $this->actingAs($user)->postJson($this->url("finanzas/movimientos/{$mov->id}/pagar"), [
            'metodo_pago' => 'efectivo', 'monto_pago' => 20, 'fecha_pago' => $hoy,
        ])->assertOk()->assertJsonPath('success', true);
        $mov->refresh();
        $this->assertSame('parcial', $mov->estado_pago);
        $this->assertEquals(20.0, (float) $mov->monto_pagado);
        $this->assertEquals(40.0, (float) $mov->monto_pendiente);

        $pagoAsiento = ContAsiento::where('referencia_tipo', 'FinanzasPago')->where('referencia_id', $mov->id)->firstOrFail();
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $pagoAsiento->id, 'cuenta_id' => $this->cuentas['42'], 'debe' => 20]);
        $this->assertDatabaseHas('cont_asiento_detalles', ['asiento_id' => $pagoAsiento->id, 'cuenta_id' => $this->cuentas['10'], 'haber' => 20]);

        // Editar movimiento con pago parcial -> rechazado
        $this->actingAs($user)->putJson($this->url("finanzas/movimientos/{$mov->id}"), [
            'fecha' => $hoy, 'tipo' => 'egreso', 'empresa_id' => $this->empresa->id,
            'categoria_id' => $this->categorias['servicios'], 'concepto' => 'No permitido',
            'monto' => 60, 'estado_pago' => 'pendiente',
        ])->assertStatus(422);

        // Pago total restante por transferencia
        $this->actingAs($user)->postJson($this->url("finanzas/movimientos/{$mov->id}/pagar"), [
            'metodo_pago' => 'transferencia', 'monto_pago' => 40, 'fecha_pago' => $hoy,
        ])->assertOk();
        $mov->refresh();
        $this->assertSame('pagado', $mov->estado_pago);
        $this->assertEquals(0.0, (float) $mov->monto_pendiente);
        $this->assertSame(2, ContAsiento::where('referencia_tipo', 'FinanzasPago')->where('referencia_id', $mov->id)->count());

        // Anular: deja de contar y elimina sus asientos automáticos
        $this->actingAs($user)->postJson($this->url("finanzas/movimientos/{$mov->id}/anular"))
            ->assertOk()->assertJsonPath('success', true);
        $this->assertSame('anulado', $mov->fresh()->estado_pago);
        $this->assertSame(0, ContAsiento::whereIn('referencia_tipo', ['Finanzas', 'FinanzasPago'])->where('referencia_id', $mov->id)->count());

        // El listado manual excluye movimientos ligados a comprobantes
        $comp = $this->crearComprobante(['serie' => 'F001', 'numero' => 821]);
        $this->crearMovimiento(['comprobante_id' => $comp->id, 'concepto' => 'Copia oculta', 'estado_pago' => 'pagado']);
        $this->crearMovimiento(['concepto' => 'Manual visible', 'estado_pago' => 'pagado']);

        $columns = [
            ['data' => 'fecha', 'name' => 'movimientos_financieros.fecha'],
            'tipo_badge', 'empresa_nombre', 'categoria_nombre',
            ['data' => 'concepto', 'name' => 'movimientos_financieros.concepto'],
            'entidad',
            ['data' => 'monto_formateado', 'name' => 'movimientos_financieros.monto'],
            'estado_badge', 'acciones',
        ];
        $dt = $this->dataTableRequest($user, 'finanzas/movimientos', $columns, [
            'fecha_inicio' => now()->startOfMonth()->toDateString(),
            'fecha_fin' => now()->endOfMonth()->toDateString(),
        ]);
        $dt->assertOk();
        $conceptos = collect($dt->json('data'))->pluck('concepto')->all();
        $this->assertContains('Manual visible', $conceptos);
        $this->assertContains('Planilla ajustada', $conceptos);
        $this->assertNotContains('Copia oculta', $conceptos);
    }

    public function test_cuentas_por_cobrar_y_pagar_con_credito_y_manuales(): void
    {
        $user = $this->usuarioAdmin();
        $cliente = $this->crearCliente();
        $hoy = now()->toDateString();

        $this->crearMovimiento([
            'tipo' => 'ingreso', 'categoria_id' => $this->categorias['ventas'],
            'concepto' => 'Préstamo por cobrar', 'monto' => 100, 'estado_pago' => 'pendiente',
            'fecha_vencimiento' => now()->subDay()->toDateString(),
        ]);
        $this->crearMovimiento([
            'concepto' => 'Servicio pendiente', 'monto' => 80, 'estado_pago' => 'parcial',
            'monto_pagado' => 30, 'monto_pendiente' => 50,
            'fecha_vencimiento' => now()->addDays(3)->toDateString(),
        ]);

        $ventaCredito = $this->crearComprobante([
            'cliente_id' => $cliente->id, 'serie' => 'F001', 'numero' => 831,
            'total_a_pagar' => 200, 'condicion_venta' => 'CREDITO',
            'fecha_de_vencimiento' => now()->addDays(10)->toDateString(),
        ]);
        $compraCredito = $this->crearComprobante([
            'cliente_id' => $cliente->id, 'tipo_documento_id' => 103, 'serie' => 'GR01', 'numero' => 832,
            'total_a_pagar' => 120, 'condicion_venta' => 'CREDITO',
            'fecha_de_vencimiento' => now()->subDays(2)->toDateString(),
        ]);

        // Cobro parcial de la venta al crédito
        $this->actingAs($user)->postJson($this->url("finanzas/comprobantes/{$ventaCredito->id}/pago"), [
            'monto' => 50, 'fecha' => $hoy, 'metodo_pago' => 'efectivo',
        ])->assertOk()->assertJsonPath('success', true)->assertJsonPath('saldo_restante', 150);

        $this->assertDatabaseHas('finanzas_pagos', [
            'comprobante_id' => $ventaCredito->id, 'tipo' => 'ingreso', 'monto' => 50,
        ]);

        // Pago mayor al saldo -> 422
        $this->actingAs($user)->postJson($this->url("finanzas/comprobantes/{$ventaCredito->id}/pago"), [
            'monto' => 999, 'fecha' => $hoy,
        ])->assertStatus(422)->assertJsonValidationErrors(['monto']);

        // Pago total de la compra al crédito
        $this->actingAs($user)->postJson($this->url("finanzas/comprobantes/{$compraCredito->id}/pago"), [
            'monto' => 120, 'fecha' => $hoy, 'metodo_pago' => 'transferencia',
        ])->assertOk()->assertJsonPath('success', true)->assertJsonPath('saldo_restante', 0);

        $this->assertSame(2, FinanzasPago::count());

        // Resumen por cobrar: manual vencido 100 + venta crédito saldo 150
        $this->actingAs($user)->getJson($this->url('finanzas/resumen-cuentas?tipo=ingreso'))
            ->assertOk()
            ->assertJsonPath('total_pendiente', 250)
            ->assertJsonPath('total_vencido', 100)
            ->assertJsonPath('total_proximo', 0)
            ->assertJsonPath('total_pagado_mes', 50);

        // Resumen por pagar: solo queda el gasto manual parcial (50)
        $this->actingAs($user)->getJson($this->url('finanzas/resumen-cuentas?tipo=egreso'))
            ->assertOk()
            ->assertJsonPath('total_pendiente', 50)
            ->assertJsonPath('total_vencido', 0)
            ->assertJsonPath('total_proximo', 50)
            ->assertJsonPath('total_pagado_mes', 120);

        $this->visitar($user, 'finanzas/cuentas-por-cobrar')
            ->assertOk()
            ->assertSee('Cuentas por Cobrar')
            ->assertSee('Ventas al crédito');

        $columnsCredito = ['fecha_de_emision', 'documento', 'entidad', 'empresa_nombre', 'total_fmt', 'pagado_fmt', 'saldo_fmt', 'vencimiento', 'estado_badge', 'acciones'];
        $cred = $this->dataTableRequest($user, 'finanzas/cuentas-por-cobrar', $columnsCredito, ['tabla' => 'creditos']);
        $cred->assertOk();
        $this->assertSame(1, (int) $cred->json('recordsFiltered'));
        $this->assertSame('F001-831', $cred->json('data.0.documento'));
        $this->assertStringContainsString('150.00', $cred->json('data.0.saldo_fmt'));

        $columnsManual = ['fecha', 'entidad', 'concepto', 'total_fmt', 'pagado_fmt', 'saldo_fmt', 'vencimiento', 'estado_badge', 'acciones'];
        $man = $this->dataTableRequest($user, 'finanzas/cuentas-por-cobrar', $columnsManual, ['tabla' => 'manuales']);
        $man->assertOk();
        $this->assertSame(1, (int) $man->json('recordsFiltered'));
        $this->assertStringContainsString('100.00', $man->json('data.0.saldo_fmt'));

        // Por pagar: la compra ya está pagada, el gasto manual sigue pendiente
        $this->dataTableRequest($user, 'finanzas/cuentas-por-pagar', $columnsCredito, ['tabla' => 'creditos'])
            ->assertOk()->assertJsonPath('recordsFiltered', 0);
        $this->dataTableRequest($user, 'finanzas/cuentas-por-pagar', $columnsManual, ['tabla' => 'manuales'])
            ->assertOk()->assertJsonPath('recordsFiltered', 1);
    }

    public function test_reportes_mensuales_calculan_serie_y_totales(): void
    {
        $user = $this->usuarioAdmin();
        $anio = (int) now()->year;

        $this->crearComprobante(['serie' => 'F001', 'numero' => 841, 'total_a_pagar' => 300, 'fecha_de_emision' => "{$anio}-01-15 10:00:00"]);
        $this->crearComprobante(['tipo_documento_id' => 103, 'serie' => 'GR01', 'numero' => 842, 'total_a_pagar' => 120, 'fecha_de_emision' => "{$anio}-02-10 10:00:00"]);
        $this->crearMovimiento(['concepto' => 'Gasto marzo', 'monto' => 80, 'estado_pago' => 'pagado', 'fecha' => "{$anio}-03-05", 'fecha_pago' => "{$anio}-03-05"]);
        $this->crearMovimiento(['tipo' => 'ingreso', 'categoria_id' => $this->categorias['ventas'], 'concepto' => 'Otro ingreso abril', 'monto' => 20, 'estado_pago' => 'pagado', 'fecha' => "{$anio}-04-02", 'fecha_pago' => "{$anio}-04-02"]);
        // Otro año no debe entrar
        $this->crearComprobante(['serie' => 'F001', 'numero' => 843, 'total_a_pagar' => 999, 'fecha_de_emision' => ($anio - 1).'-05-01 10:00:00']);

        $resp = $this->visitar($user, "finanzas/reportes?anio={$anio}&empresa_id={$this->empresa->id}");

        $resp->assertOk()
            ->assertSee('Detalle mensual')
            ->assertViewHas('totales', function ($t) {
                return abs($t['ventas'] - 300) < 0.01
                    && abs($t['compras'] - 120) < 0.01
                    && abs($t['gastos'] - 80) < 0.01
                    && abs($t['otros_ingresos'] - 20) < 0.01
                    && abs($t['ingresos'] - 320) < 0.01
                    && abs($t['egresos'] - 200) < 0.01
                    && abs($t['resultado'] - 120) < 0.01;
            })
            ->assertViewHas('serie', function ($serie) {
                return abs($serie[0]['ventas'] - 300) < 0.01
                    && abs($serie[1]['compras'] - 120) < 0.01
                    && abs($serie[2]['gastos'] - 80) < 0.01
                    && abs($serie[3]['otros_ingresos'] - 20) < 0.01;
            })
            ->assertViewHas('gastosCategorias', function ($cats) {
                $nombres = array_column($cats, 'nombre');
                $totales = array_column($cats, 'total');

                return in_array('Compras (insumos / mercadería)', $nombres, true)
                    && in_array('Gastos por Servicios', $nombres, true)
                    && abs(array_sum($totales) - 200) < 0.01;
            });
    }

    public function test_importar_redirige_al_resumen_sin_crear_datos(): void
    {
        $user = $this->usuarioAdmin();

        $this->visitar($user, 'finanzas/importar')
            ->assertRedirect(route('admin.finanzas'))
            ->assertSessionHas('info');

        $this->assertSame(0, MovimientoFinanciero::count());
    }

    public function test_observer_solo_genera_asiento_y_no_copia_movimientos(): void
    {
        $user = $this->usuarioAdmin();
        Comprobante::observe(ComprobanteObserver::class);
        $cliente = $this->crearCliente();

        $comprobante = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $cliente->id,
            'tipo_documento_id' => 1,
            'serie' => 'F001',
            'numero' => 851,
            'fecha_de_emision' => now()->toDateString(),
            'total_a_pagar' => 118,
            'condicion_venta' => 'CONTADO',
            'empleado_insert' => $user->id,
        ]);

        $this->assertSame(0, MovimientoFinanciero::where('comprobante_id', $comprobante->id)->count());
        $this->assertSame(1, ContAsiento::where('comprobante_id', $comprobante->id)->count());

        $comprobante->update(['total_a_pagar' => 177]);
        $this->assertSame(1, ContAsiento::where('comprobante_id', $comprobante->id)->count());
        $asiento = ContAsiento::where('comprobante_id', $comprobante->id)->firstOrFail();
        $this->assertSame(177.0, (float) ContAsientoDetalle::where('asiento_id', $asiento->id)->sum('debe'));

        $comprobante->update(['anulado' => 1]);
        $this->assertSame(0, ContAsiento::where('comprobante_id', $comprobante->id)->count());

        $intercompany = $this->crearComprobante([
            'serie' => 'F001', 'numero' => 852, 'total_a_pagar' => 83.13,
            'condicion_venta' => 'CREDITO', 'observaciones' => 'VENTA INTER-COMPANY: Traslado #999',
            'empleado_insert' => $user->id,
        ]);
        $this->assertSame(0, ContAsiento::where('comprobante_id', $intercompany->id)->count());
        $this->assertSame(0, MovimientoFinanciero::where('comprobante_id', $intercompany->id)->count());
    }

    public function test_gasto_rapido_crea_movimiento_manual_y_asiento_contable(): void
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
        $this->assertNull($mov->comprobante_id);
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
