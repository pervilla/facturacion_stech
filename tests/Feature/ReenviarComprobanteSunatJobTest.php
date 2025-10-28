<?php

namespace Tests\Feature;

use App\Jobs\ReenviarComprobanteSunat;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\Item;
use App\Services\SunatIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Mockery;

class ReenviarComprobanteSunatJobTest extends TestCase
{
    use RefreshDatabase;

    protected $comprobante;
    protected $empresa;
    protected $entidadComercial;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Crear datos de prueba
        $this->empresa = Empresa::factory()->create();
        $this->entidadComercial = EntidadComercial::factory()->create();
        
        $this->comprobante = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1, // Factura
            'serie' => 'F001',
            'numero' => 123,
            'enviado_sunat' => 0,
            'estado_sunat' => 0
        ]);

        // Crear items para el comprobante
        Item::factory()->count(2)->create([
            'comprobante_id' => $this->comprobante->id
        ]);
    }

    /** @test */
    public function puede_encolar_job_de_reenvio()
    {
        Queue::fake();

        // Encolar el job
        ReenviarComprobanteSunat::dispatch($this->comprobante->id, $this->empresa->id);

        // Verificar que el job fue encolado
        Queue::assertPushed(ReenviarComprobanteSunat::class, function ($job) {
            return $job->comprobanteId === $this->comprobante->id &&
                   $job->empresaId === $this->empresa->id;
        });
    }

    /** @test */
    public function job_procesa_comprobante_exitosamente()
    {
        // Mock del SunatIntegration
        $mockSunatIntegration = Mockery::mock(SunatIntegration::class);
        $mockSunatIntegration->shouldReceive('sendInvoice')
            ->once()
            ->andReturn([
                'success' => true,
                'code' => '0',
                'message' => 'Aceptado'
            ]);

        $this->app->instance(SunatIntegration::class, $mockSunatIntegration);

        // Ejecutar el job
        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);
        $job->handle();

        // Verificar que no hubo excepciones
        $this->assertTrue(true);
    }

    /** @test */
    public function job_maneja_error_temporal_correctamente()
    {
        Log::shouldReceive('info')->once();
        Log::shouldReceive('warning')->once();

        // Mock del SunatIntegration con error temporal
        $mockSunatIntegration = Mockery::mock(SunatIntegration::class);
        $mockSunatIntegration->shouldReceive('sendInvoice')
            ->once()
            ->andReturn([
                'success' => false,
                'message' => 'Connection timeout'
            ]);

        $this->app->instance(SunatIntegration::class, $mockSunatIntegration);

        // Ejecutar el job y esperar excepción
        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);
        
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Error temporal de SUNAT: Connection timeout');
        
        $job->handle();
    }

    /** @test */
    public function job_maneja_error_permanente_correctamente()
    {
        Log::shouldReceive('info')->once();
        Log::shouldReceive('error')->once();

        // Mock del SunatIntegration con error permanente
        $mockSunatIntegration = Mockery::mock(SunatIntegration::class);
        $mockSunatIntegration->shouldReceive('sendInvoice')
            ->once()
            ->andReturn([
                'success' => false,
                'message' => 'Invalid document format'
            ]);

        $this->app->instance(SunatIntegration::class, $mockSunatIntegration);

        // Ejecutar el job
        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);
        
        $this->expectException(\Exception::class);
        $job->handle();
    }

    /** @test */
    public function job_no_procesa_comprobante_inexistente()
    {
        Log::shouldReceive('warning')->once();

        $job = new ReenviarComprobanteSunat(99999, $this->empresa->id);
        $job->handle();

        // El job debe completarse sin errores
        $this->assertTrue(true);
    }

    /** @test */
    public function job_no_procesa_comprobante_ya_enviado()
    {
        Log::shouldReceive('info')->once();

        // Marcar comprobante como ya enviado
        $this->comprobante->update([
            'enviado_sunat' => 1,
            'estado_sunat' => 1
        ]);

        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);
        $job->handle();

        // El job debe completarse sin errores
        $this->assertTrue(true);
    }

    /** @test */
    public function job_falla_con_comprobante_sin_items()
    {
        Log::shouldReceive('error')->once();

        // Eliminar items del comprobante
        $this->comprobante->items()->delete();

        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);
        
        $this->expectException(\Exception::class);
        $job->handle();
    }

    /** @test */
    public function job_tiene_configuracion_correcta_de_reintentos()
    {
        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);

        $this->assertEquals(5, $job->tries);
        $this->assertEquals(3, $job->maxExceptions);
        $this->assertEquals([60, 300, 900, 1800, 3600], $job->backoff());
    }

    /** @test */
    public function detecta_errores_temporales_correctamente()
    {
        $job = new ReenviarComprobanteSunat($this->comprobante->id, $this->empresa->id);
        
        // Usar reflexión para acceder al método privado
        $reflection = new \ReflectionClass($job);
        $method = $reflection->getMethod('isRetryableError');
        $method->setAccessible(true);

        // Errores temporales
        $this->assertTrue($method->invoke($job, 'Connection timeout'));
        $this->assertTrue($method->invoke($job, 'Service temporarily unavailable'));
        $this->assertTrue($method->invoke($job, 'Network unreachable'));
        $this->assertTrue($method->invoke($job, 'Server error'));

        // Errores permanentes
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
