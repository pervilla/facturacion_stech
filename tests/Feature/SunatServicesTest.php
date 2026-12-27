<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Services\Sunat\SireService;
use App\Services\Sunat\SunatCpeService;
use App\Services\Sunat\SunatTokenService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SunatServicesTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        // Limpiar posibles tokens cacheados por las pruebas.
        foreach (Empresa::query()->pluck('id') as $id) {
            Cache::forget('sunat_token_'.$id);
        }
        parent::tearDown();
    }

    public function test_token_service_obtiene_y_cachea_token_por_empresa(): void
    {
        $empresa = Empresa::factory()->create([
            'sunat_client_id' => 'client-test',
            'sunat_client_secret' => 'secret-test',
        ]);
        Cache::forget('sunat_token_'.$empresa->id);

        Http::fake([
            'api-seguridad.sunat.gob.pe/*' => Http::response([
                'access_token' => 'token-de-prueba',
                'expires_in' => 3600,
            ], 200),
        ]);

        $service = new SunatTokenService();

        $token = $service->getToken($empresa->id);
        $this->assertIsArray($token);
        $this->assertSame('token-de-prueba', $token['access_token']);
        Http::assertSentCount(1);

        // Segunda llamada usa caché (no vuelve a pedir token).
        $token2 = $service->getToken($empresa->id);
        $this->assertSame('token-de-prueba', $token2['access_token']);
        Http::assertSentCount(1);

        // Olvidar token fuerza nueva solicitud.
        $service->forget($empresa->id);
        $service->getToken($empresa->id);
        Http::assertSentCount(2);
    }

    public function test_token_service_usa_credenciales_sire_cpe_y_no_las_gre(): void
    {
        $empresa = Empresa::factory()->create([
            'sunat_client_id' => 'main-id',
            'sunat_client_secret' => 'main-secret',
            'sunat_gre_client_id' => 'gre-id',
            'sunat_gre_client_secret' => 'gre-secret',
        ]);
        Cache::forget('sunat_token_'.$empresa->id);

        Http::fake([
            'api-seguridad.sunat.gob.pe/*' => Http::response(['access_token' => 'tok', 'expires_in' => 3600], 200),
        ]);

        (new SunatTokenService())->getToken($empresa->id);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return ($data['client_id'] ?? null) === 'main-id'
                && ($data['client_secret'] ?? null) === 'main-secret';
        });
    }

    public function test_empresa_usa_credenciales_gre_especificas_o_fallback(): void
    {
        $empresa = Empresa::factory()->create([
            'sunat_client_id' => 'main-id',
            'sunat_client_secret' => 'main-secret',
            'sunat_gre_client_id' => null,
            'sunat_gre_client_secret' => null,
        ]);

        $this->assertSame(['main-id', 'main-secret'], $empresa->credencialesGre());
        $this->assertTrue($empresa->tieneCredencialesGre());

        $empresa->update([
            'sunat_gre_client_id' => 'gre-id',
            'sunat_gre_client_secret' => 'gre-secret',
        ]);
        $empresa->refresh();
        $this->assertSame(['gre-id', 'gre-secret'], $empresa->credencialesGre());

        $sinCredenciales = Empresa::factory()->create([
            'sunat_client_id' => null,
            'sunat_client_secret' => null,
            'sunat_gre_client_id' => null,
            'sunat_gre_client_secret' => null,
        ]);
        $this->assertFalse($sinCredenciales->tieneCredencialesGre());
    }

    public function test_token_service_rechaza_empresa_sin_credenciales(): void
    {
        $empresa = Empresa::factory()->create([
            'sunat_client_id' => null,
            'sunat_client_secret' => null,
        ]);
        Cache::forget('sunat_token_'.$empresa->id);
        Http::fake();

        $res = (new SunatTokenService())->getToken($empresa->id);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $res);
        $this->assertSame(422, $res->getStatusCode());
        $this->assertStringContainsString('no tiene credenciales SUNAT', $res->getData(true)['error']);
        Http::assertNothingSent();
    }

    public function test_sire_service_construye_urls_y_realiza_request_autenticado(): void
    {
        $empresa = Empresa::factory()->create([
            'sunat_client_id' => 'client-test',
            'sunat_client_secret' => 'secret-test',
        ]);
        Cache::forget('sunat_token_'.$empresa->id);

        Http::fake([
            'api-seguridad.sunat.gob.pe/*' => Http::response(['access_token' => 'tok-sire', 'expires_in' => 3600], 200),
            '*api-sire*' => Http::response(['ok' => true], 200),
        ]);

        $service = new SireService(new SunatTokenService());

        $this->assertSame(
            'https://api-sire.sunat.gob.pe/v1/contribuyente/migeigv/libros/rce/propuesta/web/propuesta/202611/busqueda?codTipoOpe=2&fecEmisionIni=2026-11-01&fecEmisionFin=2026-11-30&page=1&perPage=50&codTipoCDP=01',
            $service->urlRceBusqueda('202611', '2026-11-01', '2026-11-30', 1, 50, '01')
        );
        $this->assertStringContainsString('/libros/rvie/propuesta/web/propuesta/202611/exportapropuesta', $service->urlRvieExportar('202611'));
        $this->assertStringContainsString('consultaestadotickets?perIni=202611&perFin=202611', $service->urlConsultaTicket('TICKET1', '202611'));
        $this->assertStringContainsString('archivoreporte?nomArchivoReporte=archivo.zip', $service->urlArchivoReporte('archivo.zip', '202611', 'TICKET1'));

        $response = $service->request($service->urlRvieExportar('202611'), 'get', [], $empresa->id);
        $this->assertSame(200, $response->status());
        $this->assertSame(['ok' => true], $response->json());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api-sire.sunat.gob.pe')
                && $request->hasHeader('Authorization', 'Bearer tok-sire');
        });
    }

    public function test_cpe_service_obtiene_json_y_html_del_comprobante(): void
    {
        $empresa = Empresa::factory()->create([
            'sunat_client_id' => 'client-test',
            'sunat_client_secret' => 'secret-test',
        ]);
        Cache::forget('sunat_token_'.$empresa->id);

        $comprobante = [
            'codCpe' => '01',
            'numSerie' => 'F001',
            'numCpe' => '123',
            'fecEmision' => '01/12/2026',
            'codMoneda' => 'PEN',
            'datosEmisor' => [
                'numRuc' => '20123456789',
                'desRazonSocialEmis' => 'PROVEEDOR SAC',
                'desNomComercialEmis' => 'PROVEEDOR',
                'desDirEmis' => 'AV PRUEBA 123',
            ],
            'datosReceptor' => [
                'numDocIdeRecep' => '20608719866',
                'desRazonSocialRecep' => 'CLIENTE SAC',
                'dirDetCliente' => 'LIMA',
            ],
            'informacionItems' => [
                ['cntItems' => 1, 'desUnidadMedida' => 'NIU', 'desCodigo' => 'P01', 'desItem' => 'PRODUCTO PRUEBA', 'mtoValUnitario' => 100, 'mtoImpTotal' => 118],
            ],
            'procedenciaMasiva' => [
                'mtoTotalValVentaExonerado' => 0,
                'mtoSumIGV' => 18,
                'mtoImporteTotal' => 118,
            ],
            'desMtoTotalLetras' => 'CIENTO DIECIOCHO CON 00/100 SOLES',
        ];

        Http::fake([
            'api-seguridad.sunat.gob.pe/*' => Http::response(['access_token' => 'tok-cpe', 'expires_in' => 3600], 200),
            '*consultacpe/comprobantes/*' => Http::response(['comprobantes' => [$comprobante]], 200),
        ]);

        $service = new SunatCpeService(new SunatTokenService());

        $data = $service->getApiResponse($service->baseUrl().'/comprobantes/20123456789-01-F001-123-2', $empresa->id);
        $this->assertIsObject($data);
        $this->assertSame('F001', $data->comprobantes[0]->numSerie);

        $html = $service->getComprobanteHtml('20123456789', '01', 'F001-123', '2', $empresa->id);
        $this->assertIsString($html);
        $this->assertStringContainsString('FACTURA ELECTRÓNICA', $html);
        $this->assertStringContainsString('F001-00000123', $html);
        $this->assertStringContainsString('PROVEEDOR SAC', $html);
        $this->assertStringContainsString('PRODUCTO PRUEBA', $html);
        $this->assertStringContainsString('118.00', $html);
    }
}
