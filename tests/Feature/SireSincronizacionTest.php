<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SireSunatController;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\ImportFact;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SireSincronizacionTest extends TestCase
{
    use DatabaseTransactions;

    private function controlador(): SireSunatController
    {
        return new SireSunatController();
    }

    private function procesarTxt(string $content, string $periodo, int $empresaId)
    {
        $method = new \ReflectionMethod(SireSunatController::class, 'procesarTxtPropuesta');
        $method->setAccessible(true);

        return $method->invoke($this->controlador(), $content, $periodo, $empresaId);
    }

    public function test_rangos_por_mes_recorta_fechas_al_mes_correspondiente(): void
    {
        $rangos = $this->controlador()->rangosPorMes(
            Carbon::parse('2026-11-25'),
            Carbon::parse('2027-01-05')
        );

        $this->assertSame([
            ['periodo' => '202611', 'ini' => '2026-11-25', 'fin' => '2026-11-30'],
            ['periodo' => '202612', 'ini' => '2026-12-01', 'fin' => '2026-12-31'],
            ['periodo' => '202701', 'ini' => '2027-01-01', 'fin' => '2027-01-05'],
        ], $rangos);
    }

    public function test_procesar_txt_aisla_por_empresa_y_no_auto_anula_faltantes(): void
    {
        $empresa1 = Empresa::factory()->create();
        $empresa2 = Empresa::factory()->create();
        $empresa3 = Empresa::factory()->create();
        $cliente = EntidadComercial::factory()->create();

        $base = [
            'cliente_id' => $cliente->id,
            'tipo_documento_id' => 1,
            'serie' => 'F100',
            'numero' => 1,
            'fecha_de_emision' => '2026-11-15',
            'estado_sire' => 0,
            'estado_sunat' => 0,
            'enviado_sunat' => 0,
            'des_sunat' => null,
            'anulado' => 0,
            'eliminado' => 0,
        ];

        $c1 = Comprobante::factory()->create(array_merge($base, ['empresa_id' => $empresa1->id]));
        $c2 = Comprobante::factory()->create(array_merge($base, ['empresa_id' => $empresa2->id]));
        $c3 = Comprobante::factory()->create(array_merge($base, ['empresa_id' => $empresa3->id]));
        $faltante = Comprobante::factory()->create(array_merge($base, [
            'empresa_id' => $empresa1->id,
            'numero' => 2,
        ]));

        $resp = $this->procesarTxt("01|F100|1|1|2|3|4|5\n", '202611', $empresa1->id);
        $data = $resp->getData(true);

        $this->assertTrue($data['success']);
        $this->assertSame(1, $data['resumen']['encontrados']);
        $this->assertSame(1, $data['resumen']['actualizados']);
        $this->assertSame(1, $data['resumen']['no_encontrados']);

        $c1->refresh();
        $c2->refresh();
        $c3->refresh();
        $faltante->refresh();

        $this->assertSame(1, (int) $c1->estado_sire);
        $this->assertSame(1, (int) $c1->estado_sunat);

        // Otra empresa con la misma serie/nÃºmero no debe verse afectada.
        $this->assertSame(0, (int) $c2->estado_sire);
        $this->assertSame(0, (int) $c2->estado_sunat);
        $this->assertSame(0, (int) $c3->estado_sire);
        $this->assertSame(0, (int) $c3->estado_sunat);

        // El faltante del periodo solo se informa: no se marca rechazado/anulado.
        $this->assertSame(0, (int) $faltante->estado_sire);
        $this->assertSame(0, (int) $faltante->estado_sunat);
        $this->assertNull($faltante->des_sunat);
    }

    public function test_get_comprobantes_por_fecha_sire_pagina_y_recorre_meses(): void
    {
        $this->actingAs($this->usuarioAdmin());

        $empresa = Empresa::factory()->create([
            'ruc' => '20608719866',
            'sunat_client_id' => 'client-test',
            'sunat_client_secret' => 'secret-test',
        ]);
        $cacheKey = 'sunat_token_'.$empresa->id;
        Cache::forget($cacheKey);

        $registro = function (string $numero, string $ruc) use ($empresa) {
            return [
                'numRuc' => $empresa->ruc,
                'codTipoCDP' => '01',
                'numSerieCDP' => 'F999',
                'numCDP' => $numero,
                'fecEmision' => '2026-11-10',
                'numDocIdentidadProveedor' => $ruc,
                'nomRazonSocialProveedor' => 'PROVEEDOR TEST FICTICIO S.A.C.',
                'direccionEmisor' => 'AV TEST 123',
                'montos' => ['mtoTotalCp' => 118.0],
            ];
        };

        Http::fake([
            'api-seguridad.sunat.gob.pe/*' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600], 200),
            '*propuesta/web/propuesta/202611/busqueda*page=1*' => Http::response([
                'paginacion' => ['page' => 1, 'perPage' => 50, 'totalRegistros' => 3],
                'registros' => [$registro('9001', '20999999991'), $registro('9002', '20999999991')],
            ], 200),
            '*propuesta/web/propuesta/202611/busqueda*page=2*' => Http::response([
                'paginacion' => ['page' => 2, 'perPage' => 50, 'totalRegistros' => 3],
                'registros' => [$registro('9003', '20999999992')],
            ], 200),
            '*propuesta/web/propuesta/202612/busqueda*' => Http::response([
                'paginacion' => ['page' => 1, 'perPage' => 50, 'totalRegistros' => 0],
                'registros' => [],
            ], 200),
        ]);

        try {
            $resp = $this->controlador()->getComprobantesPorFechaSire('0', '0', '2026-11-10', '2026-12-05', $empresa->id);
            $data = $resp->getData(true);

            $this->assertSame(200, $data['status']);

            $urls = collect(Http::recorded())->map(fn ($pair) => $pair[0]->url());
            $this->assertTrue($urls->contains(fn ($u) => str_contains($u, 'propuesta/202611/busqueda?codTipoOpe=2&fecEmisionIni=2026-11-10&fecEmisionFin=2026-11-30&page=1')));
            $this->assertTrue($urls->contains(fn ($u) => str_contains($u, 'propuesta/202611/busqueda') && str_contains($u, 'page=2')));
            $this->assertTrue($urls->contains(fn ($u) => str_contains($u, 'propuesta/202612/busqueda?codTipoOpe=2&fecEmisionIni=2026-12-01&fecEmisionFin=2026-12-05&page=1')));

            $importadas = ImportFact::where('empresa_id', $empresa->id)
                ->whereIn('nro_factura', ['F999-9001', 'F999-9002', 'F999-9003'])
                ->get();
            $this->assertCount(3, $importadas);

            // Sin empresa o sin credenciales no debe consultar SUNAT.
            $antes = count(Http::recorded());

            $sinEmpresa = $this->controlador()->getComprobantesPorFechaSire('0', '0', '2026-11-01', '2026-11-30', null);
            $this->assertSame(422, $sinEmpresa->getData(true)['status']);

            $sinCredenciales = Empresa::factory()->create(['sunat_client_id' => null, 'sunat_client_secret' => null]);
            $respSinCred = $this->controlador()->getComprobantesPorFechaSire('0', '0', '2026-11-01', '2026-11-30', $sinCredenciales->id);
            $this->assertSame(422, $respSinCred->getData(true)['status']);

            $rangoInvertido = $this->controlador()->getComprobantesPorFechaSire('0', '0', '2026-12-10', '2026-12-01', $empresa->id);
            $this->assertSame(422, $rangoInvertido->getData(true)['status']);

            $this->assertCount($antes, Http::recorded());
        } finally {
            Cache::forget($cacheKey);
        }
    }

    public function test_listado_sire_ventas_devuelve_resumen_y_valida_credenciales(): void
    {
        $user = $this->usuarioAdmin();
        $empresa = Empresa::factory()->create([
            'sunat_client_id' => 'client-test',
            'sunat_client_secret' => 'secret-test',
        ]);
        $cliente = EntidadComercial::factory()->create();

        Comprobante::factory()->create([
            'empresa_id' => $empresa->id,
            'cliente_id' => $cliente->id,
            'tipo_documento_id' => 1,
            'serie' => 'F001',
            'numero' => 5,
            'fecha_de_emision' => '2026-12-10',
            'estado_sire' => 1,
            'estado_sunat' => 1,
            'total_a_pagar' => 100,
        ]);
        Comprobante::factory()->create([
            'empresa_id' => $empresa->id,
            'cliente_id' => $cliente->id,
            'tipo_documento_id' => 3,
            'serie' => 'B001',
            'numero' => 6,
            'fecha_de_emision' => '2026-12-11',
            'estado_sire' => 0,
            'estado_sunat' => 0,
            'total_a_pagar' => 50,
        ]);

        $this->actingAs($user)
            ->getJson('/admin/comprobantes/sire/listado/202612?empresa_id='.$empresa->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('resumen.total', 2)
            ->assertJsonPath('resumen.en_sire', 1)
            ->assertJsonPath('resumen.aceptados_sunat', 1)
            ->assertJsonCount(2, 'data');

        $sinCredenciales = Empresa::factory()->create([
            'sunat_client_id' => null,
            'sunat_client_secret' => null,
        ]);

        $this->actingAs($user)
            ->getJson('/admin/comprobantes/sire/listado/202612?empresa_id='.$sinCredenciales->id)
            ->assertStatus(422);
    }

    public function test_pantallas_sire_y_compras_sunat_renderizan_correctamente(): void
    {
        $user = $this->usuarioAdmin();

        $this->actingAs($user)
            ->get('/admin/comprobantes/sire')
            ->assertOk()
            ->assertSee('Sincronizar con SUNAT')
            ->assertSee('btnSincronizar', false)
            ->assertSee('btnVerListado', false);

        $this->actingAs($user)
            ->get('/admin/comprobantes')
            ->assertOk()
            ->assertSee('SIRE RVIE');

        $this->actingAs($user)
            ->get('/admin/compras-insumos/sunat/importar')
            ->assertOk()
            ->assertSee('Actualizar lista')
            ->assertDontSee('btnCargarLocales', false)
            ->assertDontSee('cargarLocales', false);

        $this->actingAs($user)
            ->get('/admin/importar')
            ->assertRedirect('/admin/compras-insumos/sunat/importar');
    }

    public function test_endpoints_sire_y_compras_validan_empresa_sin_llamar_a_sunat(): void
    {
        Http::fake();

        $user = $this->usuarioAdmin();
        $this->actingAs($user);

        // SIRE Ventas: solicitar sin empresa / empresa sin credenciales / periodo invalido
        $this->postJson('/admin/comprobantes/sire/solicitar/202612')
            ->assertStatus(422);
        $this->postJson('/admin/comprobantes/sire/solicitar/abc', ['empresa_id' => 1])
            ->assertStatus(422);

        $sinCredenciales = Empresa::factory()->create([
            'sunat_client_id' => null,
            'sunat_client_secret' => null,
        ]);

        $this->postJson('/admin/comprobantes/sire/solicitar/202612', ['empresa_id' => $sinCredenciales->id])
            ->assertStatus(422);
        $this->postJson('/admin/comprobantes/sire/descargar/123/202612', ['empresa_id' => $sinCredenciales->id])
            ->assertStatus(422);

        // SIRE Compras (RCE): sin empresa / empresa sin credenciales
        $payload = [
            'codEstado' => '0',
            'codDocIde' => '0',
            'fecEmisionIni' => '01/12/2026',
            'fecEmisionFin' => '22/12/2026',
        ];

        $this->postJson('/admin/compras-insumos/sunat/lista', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['empresa_id']);

        $this->postJson('/admin/compras-insumos/sunat/lista', array_merge($payload, ['empresa_id' => $sinCredenciales->id]))
            ->assertStatus(422);

        Http::assertNothingSent();
    }
}
