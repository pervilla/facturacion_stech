<?php

namespace Tests\Feature;

use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LimpiarEvidenciasComprasTest extends TestCase
{
    use DatabaseTransactions;

    private function crearCompra(array $attrs, array $archivos): Comprobante
    {
        $empresa = Empresa::factory()->create();
        $cliente = EntidadComercial::factory()->create();

        return Comprobante::factory()->create(array_merge([
            'empresa_id' => $empresa->id,
            'cliente_id' => $cliente->id,
            'origen_compra' => 'INFORMAL',
            'tipo_documento_id' => 1,
            'fecha_de_emision' => now()->subDays(400),
            'anulado' => 1,
            'eliminado' => 0,
            'soporte_compra' => null,
            'evidencia_compra' => null,
        ], $attrs));
    }

    public function test_limpieza_simula_por_defecto_y_solo_ejecuta_con_flag(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('compras/soportes/viejo.pdf', 'pdf');
        Storage::disk('public')->put('compras/evidencias/vieja.jpg', 'jpg');
        Storage::disk('public')->put('compras/evidencias/activa.jpg', 'jpg');
        Storage::disk('public')->put('compras/evidencias/reciente.jpg', 'jpg');

        $anuladaAntigua = $this->crearCompra([
            'soporte_compra' => 'compras/soportes/viejo.pdf',
            'evidencia_compra' => 'compras/evidencias/vieja.jpg',
        ], []);
        $eliminadaAntigua = $this->crearCompra([
            'anulado' => 0,
            'eliminado' => 1,
            'evidencia_compra' => 'compras/evidencias/otra.jpg',
        ], []);
        Storage::disk('public')->put('compras/evidencias/otra.jpg', 'jpg');

        $activaAntigua = $this->crearCompra([
            'anulado' => 0,
            'eliminado' => 0,
            'evidencia_compra' => 'compras/evidencias/activa.jpg',
        ], []);
        $anuladaReciente = $this->crearCompra([
            'fecha_de_emision' => now()->subDays(10),
            'evidencia_compra' => 'compras/evidencias/reciente.jpg',
        ], []);

        // Simulación (sin --ejecutar): no borra nada.
        $this->artisan('compras:limpiar-evidencias', ['--dias' => 365])
            ->expectsOutputToContain('SIMULACIÓN')
            ->assertSuccessful();

        Storage::disk('public')->assertExists('compras/soportes/viejo.pdf');
        Storage::disk('public')->assertExists('compras/evidencias/vieja.jpg');
        Storage::disk('public')->assertExists('compras/evidencias/otra.jpg');
        $this->assertSame('compras/evidencias/vieja.jpg', $anuladaAntigua->fresh()->evidencia_compra);

        // Ejecución real.
        $this->artisan('compras:limpiar-evidencias', ['--dias' => 365, '--ejecutar' => true])
            ->expectsOutputToContain('Limpieza completada')
            ->assertSuccessful();

        // Se borran archivos y referencias de anuladas/eliminadas antiguas...
        Storage::disk('public')->assertMissing('compras/soportes/viejo.pdf');
        Storage::disk('public')->assertMissing('compras/evidencias/vieja.jpg');
        Storage::disk('public')->assertMissing('compras/evidencias/otra.jpg');

        $anuladaAntigua->refresh();
        $eliminadaAntigua->refresh();
        $this->assertNull($anuladaAntigua->soporte_compra);
        $this->assertNull($anuladaAntigua->evidencia_compra);
        $this->assertNull($eliminadaAntigua->evidencia_compra);

        // ...pero los registros de compra se conservan para auditoría.
        $this->assertNotNull(Comprobante::find($anuladaAntigua->id));
        $this->assertNotNull(Comprobante::find($eliminadaAntigua->id));

        // Las compras activas o recientes no se tocan.
        Storage::disk('public')->assertExists('compras/evidencias/activa.jpg');
        Storage::disk('public')->assertExists('compras/evidencias/reciente.jpg');
        $this->assertSame('compras/evidencias/activa.jpg', $activaAntigua->fresh()->evidencia_compra);
        $this->assertSame('compras/evidencias/reciente.jpg', $anuladaReciente->fresh()->evidencia_compra);
    }
}
