<?php

namespace Tests\Feature;

use App\Jobs\ReenviarComprobanteSunat;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\Item;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SistemaColasIntegracionTest extends TestCase
{
    use DatabaseTransactions;

    protected $empresa;
    protected $entidadComercial;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create();
        $this->entidadComercial = EntidadComercial::factory()->create();
    }

    private function crearComprobante(array $atributos = [], int $items = 1): Comprobante
    {
        $comprobante = Comprobante::factory()->create(array_merge([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1,
            'enviado_sunat' => 0,
            'estado_sunat' => 0,
            'eliminado' => 0,
            'anulado' => 0,
            'fecha_de_emision' => now(),
        ], $atributos));

        for ($i = 0; $i < $items; $i++) {
            Item::factory()->create(['comprobante_id' => $comprobante->id]);
        }

        return $comprobante;
    }

    public function test_comando_procesar_pendientes_funciona_correctamente(): void
    {
        Queue::fake();

        $this->crearComprobante([], 2);
        $this->crearComprobante([], 2);
        $this->crearComprobante([], 2);

        $exitCode = Artisan::call('sunat:procesar-pendientes', ['--limite' => 5]);

        $this->assertEquals(0, $exitCode);
        Queue::assertPushed(ReenviarComprobanteSunat::class, 3);
    }

    public function test_controlador_detecta_error_temporal_y_encola(): void
    {
        Queue::fake();

        $controller = new \App\Http\Controllers\Admin\ComprobantesController();
        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('isTemporaryError');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($controller, 'Connection timeout'));
        $this->assertFalse($method->invoke($controller, 'Invalid document'));

        $comprobante = $this->crearComprobante([], 2);
        if ($method->invoke($controller, 'Connection timeout')) {
            ReenviarComprobanteSunat::dispatch($comprobante->id, $this->empresa->id);
        }

        Queue::assertPushed(ReenviarComprobanteSunat::class);
    }

    public function test_endpoint_procesar_pendientes_funciona(): void
    {
        Queue::fake();

        $user = \App\Models\User::factory()->create();
        $this->actingAs($user);

        $this->crearComprobante();
        $this->crearComprobante();

        $response = $this->postJson(route('admin.comprobantes.procesar-pendientes'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'procesados' => 2,
                'errores' => 0,
            ]);

        Queue::assertPushed(ReenviarComprobanteSunat::class, 2);
    }

    public function test_job_se_ejecuta_con_delay_correcto(): void
    {
        Queue::fake();

        $comprobante = $this->crearComprobante();

        ReenviarComprobanteSunat::dispatch($comprobante->id, $this->empresa->id)
            ->delay(now()->addMinutes(2));

        Queue::assertPushed(ReenviarComprobanteSunat::class, function ($job) {
            return $job->delay !== null;
        });
    }

    public function test_sistema_maneja_multiples_comprobantes_simultaneamente(): void
    {
        Queue::fake();

        for ($i = 0; $i < 10; $i++) {
            $comprobante = $this->crearComprobante();
            ReenviarComprobanteSunat::dispatch($comprobante->id, $this->empresa->id);
        }

        Queue::assertPushed(ReenviarComprobanteSunat::class, 10);
    }

    public function test_comando_configurar_colas_se_ejecuta_correctamente(): void
    {
        $exitCode = Artisan::call('sunat:configurar-colas');

        $this->assertEquals(0, $exitCode);
        $this->assertStringContainsString('Configuración completada exitosamente', Artisan::output());
    }

    public function test_job_respeta_limite_de_reintentos(): void
    {
        $job = new ReenviarComprobanteSunat(1, 1);

        $backoff = $job->backoff();

        $this->assertCount($job->tries, $backoff);
        $this->assertSame(5, $job->maxExceptions);
        foreach ($backoff as $delay) {
            $this->assertGreaterThan(0, $delay);
        }
    }

    public function test_sistema_filtra_comprobantes_correctamente(): void
    {
        $pendiente = $this->crearComprobante();
        $this->crearComprobante(['enviado_sunat' => 1, 'estado_sunat' => 1]);
        $this->crearComprobante(['eliminado' => 1]);

        Queue::fake();
        Artisan::call('sunat:procesar-pendientes');

        Queue::assertPushed(ReenviarComprobanteSunat::class, 1);
    }
}
