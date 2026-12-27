<?php

namespace Tests\Feature;

use App\Services\ImportFactService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportFactServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_generar_html_desde_factiliza_incluye_datos_del_comprobante(): void
    {
        $html = (new ImportFactService())->generarHtmlDesdeFactiliza([
            'numeroRuc' => '20123456789',
            'razonSocial' => 'PROVEEDOR SAC',
            'tipoComprobante' => '01',
            'serieComprobante' => 'F001',
            'numeroComprobante' => '123',
            'fechaEmision' => '2026-12-01',
            'codigoMoneda' => 'PEN',
            'simboloMoneda' => 'S/',
            'tipoDocumentoCliente' => '6',
            'numeroDocumentoCliente' => '20608719866',
            'nombreCliente' => 'CLIENTE SAC',
            'totalValorVenta' => 100,
            'totalIGV' => 18,
            'montoTotalGeneral' => 118,
            'montoTotalTexto' => 'CIENTO DIECIOCHO',
            'detalleComprobanteBean' => [
                ['cantidad' => 1, 'valorVtaUnitario' => 100, 'codigoItem' => 'P01', 'descripcion' => 'Producto de prueba'],
            ],
        ]);

        $this->assertIsString($html);
        $this->assertStringContainsString('FACTURA', $html);
        $this->assertStringContainsString('F001-123', $html);
        $this->assertStringContainsString('PROVEEDOR SAC', $html);
        $this->assertStringContainsString('118.00', $html);
        $this->assertStringContainsString('Producto de prueba', $html);
    }

    public function test_auto_corregir_codigos_regenera_codigos_invalidos(): void
    {
        $idFact = DB::table('import_fact')->insertGetId([
            'empresa_id' => 1,
            'ruc' => '20100000001',
            'nro_factura' => 'F001-1',
            'fecha' => '2026-12-01',
            'total' => 11.8,
            'estado' => 1,
        ]);

        DB::table('import_fact_det')->insert([
            'id' => 1,
            'idfact' => $idFact,
            'cod_prod' => '-',
            'des_prod' => 'Producto X',
            'cantidad_ini' => 1,
            'precio' => 10,
            'total' => 10,
            'total_sist' => 11.8,
            'total_igv' => 1.8,
            'igv' => 1,
            'tipo_unidad_proveedor' => 'U',
            'estado' => 1,
        ]);

        $service = new ImportFactService();
        $res = $service->autoCorregirCodigos($idFact);

        $this->assertTrue($res['corregidos']);
        $nuevoCodigo = DB::table('import_fact_det')->where('idfact', $idFact)->value('cod_prod');
        $this->assertNotSame('-', $nuevoCodigo);
        $this->assertSame(30, strlen($nuevoCodigo));
    }
}
