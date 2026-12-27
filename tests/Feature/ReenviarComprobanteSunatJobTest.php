<?php

namespace Tests\Feature;

use App\Jobs\ReenviarComprobanteSunat;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\Item;
use App\Services\SunatIntegration;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class ReenviarComprobanteSunatJobTest extends TestCase
{
    use DatabaseTransactions;

    protected $comprobante;
    protected $empresa;
    protected $entidadComercial;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create();
        $this->entidadComercial = EntidadComercial::factory()->create();

        $this->comprobante = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1,
            'serie' => 'F001',
            'numero' => 123,
            'enviado_sunat' => 0,
            'estado_sunat' => 0,
        ]);

        Item::factory()->count(2)->create([
            'comprobante_id' => $this->comprobante->id,
        ]);
    }

    private function idPrivado(ReenviarComprobanteSunat $job, string $propiedad)
    {
        $ref = new \ReflectionProperty(ReenviarComprobanteSunat::class, $propiedad);
        $ref->setAccessible(true);

        return $ref->getValue($job);
    }

    public function test_puede_encolar_job_de_reenvio(): void
    {
        Queue::fake();

        ReenviarComprobanteSunat::dispatch($this->comprobante->id, $this->empresa->id);

        Queue::assertPushed(ReenviarComprobanteSunat::class, function ($job) {
            return $this->idPrivado($job, 'comprobanteId') === $this->comprobante->id
                && $this->idPrivado($job, 'empresaId') === $this->empresa->id;
        });
        Queue::assertPushedOn('sunat', ReenviarComprobanteSunat::class);
    }

    public function test_job_procesa_comprobante_exitosamente(): void
    {
        $mock = Mockery::mock(SunatIntegration::class);
        $mock->shouldReceive('sendInvoice')
            ->once()
            ->andReturn(['success' => true, 'code' => '0', 'message' => 'Aceptado']);
        $this->app->instance(SunatIntegration::class, $mock);

        (new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id))->handle();

        $this->comprobante->refresh();
        $this->assertSame(1, (int) $this->comprobante->enviado_sunat);
        $this->assertSame(1, (int) $this->comprobante->estado_sunat);
        $this->assertSame(0, (int) $this->comprobante->cod_sunat);
        $this->assertStringContainsString('Aceptado', (string) $this->comprobante->des_sunat);
    }

    public function test_job_maneja_error_temporal_correctamente(): void
    {
        Log::spy();

        $mock = Mockery::mock(SunatIntegration::class);
        $mock->shouldReceive('sendInvoice')
            ->once()
            ->andReturn(['success' => false, 'message' => 'Connection timeout']);
        $this->app->instance(SunatIntegration::class, $mock);

        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Error temporal de SUNAT: Connection timeout');

        try {
            $job->handle();
        } finally {
            Log::shouldHaveReceived('warning')->once();
        }
    }

    public function test_job_maneja_error_permanente_correctamente(): void
    {
        Log::spy();

        $mock = Mockery::mock(SunatIntegration::class);
        $mock->shouldReceive('sendInvoice')
            ->once()
            ->andReturn(['success' => false, 'message' => 'Invalid document format']);
        $this->app->instance(SunatIntegration::class, $mock);

        (new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id))->handle();

        $this->comprobante->refresh();
        $this->assertSame(1, (int) $this->comprobante->enviado_sunat);
        $this->assertSame(0, (int) $this->comprobante->estado_sunat);
        $this->assertStringContainsString('Invalid document format', (string) $this->comprobante->des_sunat);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_job_no_procesa_comprobante_inexistente(): void
    {
        Log::spy();

        (new ReenviarComprobanteSunat(99999, $this->empresa->id))->handle();

        Log::shouldHaveReceived('warning')->once();
        $this->assertNull(Comprobante::find(99999));
    }

    public function test_job_no_procesa_comprobante_ya_enviado(): void
    {
        $this->comprobante->update(['enviado_sunat' => 1, 'estado_sunat' => 1]);

        $mock = Mockery::mock(SunatIntegration::class);
        $mock->shouldNotReceive('sendInvoice');
        $this->app->instance(SunatIntegration::class, $mock);

        (new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id))->handle();

        $this->comprobante->refresh();
        $this->assertSame(1, (int) $this->comprobante->enviado_sunat);
        $this->assertSame(1, (int) $this->comprobante->estado_sunat);
    }

    public function test_job_falla_con_comprobante_sin_items(): void
    {
        Log::spy();

        $this->comprobante->items()->delete();

        $mock = Mockery::mock(SunatIntegration::class);
        $mock->shouldNotReceive('sendInvoice');
        $this->app->instance(SunatIntegration::class, $mock);

        (new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id))->handle();

        Log::shouldHaveReceived('error')->once();
        $this->comprobante->refresh();
        $this->assertSame(0, (int) $this->comprobante->enviado_sunat);
    }

    public function test_job_tiene_configuracion_correcta_de_reintentos(): void
    {
        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);

        $this->assertSame(10, $job->tries);
        $this->assertSame(5, $job->maxExceptions);
        $this->assertSame([60, 300, 900, 1800, 3600, 7200, 10800, 14400, 21600, 28800], $job->backoff());
    }

    public function test_detecta_errores_temporales_correctamente(): void
    {
        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);

        $reflection = new \ReflectionClass($job);
        $method = $reflection->getMethod('isRetryableError');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($job, 'Connection timeout'));
        $this->assertTrue($method->invoke($job, 'Service temporarily unavailable'));
        $this->assertTrue($method->invoke($job, 'Network unreachable'));
        $this->assertTrue($method->invoke($job, 'Server error'));

        $this->assertFalse($method->invoke($job, 'Invalid document'));
        $this->assertFalse($method->invoke($job, 'Authentication failed'));
        $this->assertFalse($method->invoke($job, 'Not Found'));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
