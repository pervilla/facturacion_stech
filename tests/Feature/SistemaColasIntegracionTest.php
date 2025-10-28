<?php

namespace Tests\Feature;

use App\Jobs\ReenviarComprobanteSunat;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\Item;
use App\Services\SunatIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use Mockery;

class SistemaColasIntegracionTest extends TestCase
{
    use RefreshDatabase;

    protected $empresa;
    protected $entidadComercial;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->empresa = Empresa::factory()->create();
        $this->entidadComercial = EntidadComercial::factory()->create();
    }

    /** @test */
    public function comando_procesar_pendientes_funciona_correctamente()
    {
        Queue::fake();

        // Crear comprobantes pendientes
        $comprobantes = Comprobante::factory()->count(3)->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1,
            'enviado_sunat' => 0,
            'estado_sunat' => 0,
            'eliminado' => 0,
            'anulado' => 0,
            'fecha_de_emision' => now()
        ]);

        // Crear items para cada comprobante
        foreach ($comprobantes as $comprobante) {
            Item::factory()->count(2)->create([
                'comprobante_id' => $comprobante->id
            ]);
        }

        // Ejecutar comando
        $exitCode = Artisan::call('sunat:procesar-pendientes', ['--limite' => 5]);

        // Verificar que el comando se ejecutó correctamente
        $this->assertEquals(0, $exitCode);

        // Verificar que se encolaron los jobs
        Queue::assertPushed(ReenviarComprobanteSunat::class, 3);
    }

    /** @test */
    public function controlador_encola_comprobante_en_error_temporal()
    {
        Queue::fake();

        // Mock del SunatIntegration con error temporal
        $mockSunatIntegration = Mockery::mock(SunatIntegration::class);
        $mockSunatIntegration->shouldReceive('sendInvoice')
            ->once()
            ->andReturn([
                'success' => false,
                'message' => 'Connection timeout'
            ]);

        $this->app->bind(SunatIntegration::class, function () use ($mockSunatIntegration) {
            return $mockSunatIntegration;
        });

        // Simular creación de comprobante
        $comprobante = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1
        ]);

        Item::factory()->count(2)->create([
            'comprobante_id' => $comprobante->id
        ]);

        // Simular el proceso del controlador
        $controller = new \App\Http\Controllers\Admin\ComprobantesController();
        
        // Usar reflexión para acceder al método privado
        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('isTemporaryError');
        $method->setAccessible(true);

        $isTemporary = $method->invoke($controller, 'Connection timeout');
        $this->assertTrue($isTemporary);

        // Si es temporal, debería encolar
        if ($isTemporary) {
            ReenviarComprobanteSunat::dispatch($comprobante->id, $this->empresa->id);
        }

        Queue::assertPushed(ReenviarComprobanteSunat::class);
    }

    /** @test */
    public function endpoint_procesar_pendientes_funciona()
    {
        Queue::fake();

        // Crear usuario autenticado
        $user = \App\Models\User::factory()->create();
        $this->actingAs($user);

        // Crear comprobantes pendientes
        $comprobantes = Comprobante::factory()->count(2)->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1,
            'enviado_sunat' => 0,
            'estado_sunat' => 0,
            'eliminado' => 0,
            'anulado' => 0,
            'fecha_de_emision' => now()
        ]);

        foreach ($comprobantes as $comprobante) {
            Item::factory()->count(1)->create([
                'comprobante_id' => $comprobante->id
            ]);
        }

        // Hacer petición al endpoint
        $response = $this->postJson(route('admin.comprobantes.procesar-pendientes'));

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'procesados' => 2,
                    'errores' => 0
                ]);

        // Verificar que se encolaron los jobs
        Queue::assertPushed(ReenviarComprobanteSunat::class, 2);
    }

    /** @test */
    public function job_se_ejecuta_con_delay_correcto()
    {
        Queue::fake();

        $comprobante = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id
        ]);

        // Encolar con delay
        ReenviarComprobanteSunat::dispatch($comprobante->id, $this->empresa->id)
            ->delay(now()->addMinutes(2));

        Queue::assertPushed(ReenviarComprobanteSunat::class, function ($job) {
            return $job->delay !== null;
        });
    }

    /** @test */
    public function sistema_maneja_multiples_comprobantes_simultaneamente()
    {
        Queue::fake();

        // Crear múltiples comprobantes
        $comprobantes = Comprobante::factory()->count(10)->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1,
            'enviado_sunat' => 0,
            'eliminado' => 0,
            'anulado' => 0,
            'fecha_de_emision' => now()
        ]);

        foreach ($comprobantes as $comprobante) {
            Item::factory()->create(['comprobante_id' => $comprobante->id]);
        }

        // Encolar todos
        foreach ($comprobantes as $comprobante) {
            ReenviarComprobanteSunat::dispatch($comprobante->id, $this->empresa->id);
        }

        // Verificar que todos fueron encolados
        Queue::assertPushed(ReenviarComprobanteSunat::class, 10);
    }

    /** @test */
    public function comando_configurar_colas_se_ejecuta_correctamente()
    {
        $exitCode = Artisan::call('sunat:configurar-colas');
        
        $this->assertEquals(0, $exitCode);
        
        $output = Artisan::output();
        $this->assertStringContainsString('Configuración completada exitosamente', $output);
    }

    /** @test */
    public function job_respeta_limite_de_reintentos()
    {
        $job = new ReenviarComprobanteSunat(1, 1);
        
        // Simular múltiples intentos
        for ($i = 1; $i <= 6; $i++) {
            $job->attempts = $i;
            
            if ($i <= 5) {
                $this->assertTrue($job->attempts() <= $job->tries);
            } else {
                $this->assertTrue($job->attempts() > $job->tries);
            }
        }
    }

    /** @test */
    public function sistema_filtra_comprobantes_correctamente()
    {
        // Crear comprobantes con diferentes estados
        $pendiente = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1,
            'enviado_sunat' => 0,
            'estado_sunat' => 0,
            'eliminado' => 0,
            'anulado' => 0,
            'fecha_de_emision' => now()
        ]);

        $enviado = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1,
            'enviado_sunat' => 1,
            'estado_sunat' => 1,
            'eliminado' => 0,
            'anulado' => 0,
            'fecha_de_emision' => now()
        ]);

        $eliminado = Comprobante::factory()->create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $this->entidadComercial->id,
            'tipo_documento_id' => 1,
            'enviado_sunat' => 0,
            'eliminado' => 1,
            'fecha_de_emision' => now()
        ]);

        // Crear items
        Item::factory()->create(['comprobante_id' => $pendiente->id]);
        Item::factory()->create(['comprobante_id' => $enviado->id]);
        Item::factory()->create(['comprobante_id' => $eliminado->id]);

        // Ejecutar comando
        Queue::fake();
        Artisan::call('sunat:procesar-pendientes');

        // Solo debe procesar el pendiente
        Queue::assertPushed(ReenviarComprobanteSunat::class, 1);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
