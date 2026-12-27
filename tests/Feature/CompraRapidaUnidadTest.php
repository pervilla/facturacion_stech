<?php

namespace Tests\Feature;

use App\Models\ProductoUnidad;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompraRapidaUnidadTest extends TestCase
{
    use DatabaseTransactions;

    private function crearProductoYMedida(): array
    {
        $medidaId = DB::table('medida')->insertGetId([
            'medida_codigo_unidad' => 'KGM',
            'medida_nombre' => 'KILOGRAMO',
            'medida_activo' => 1,
        ], 'medida_id');

        $prodId = DB::table('productos')->insertGetId([
            'prod_codigo' => 'TEST-PANJAR',
            'prod_nombre' => 'Producto Prueba Presentación',
            'prod_categoria_id' => 1,
            'prod_estado' => 1,
            'prod_es_insumo' => 1,
            'prod_maneja_stock' => 1,
            'prod_rendimiento' => 1,
        ], 'prod_id');

        return [$prodId, $medidaId];
    }

    public function test_agrega_presentacion_a_producto_existente_sin_duplicar(): void
    {
        [$prodId, $medidaId] = $this->crearProductoYMedida();
        $user = $this->usuarioAdmin();

        $resp = $this->actingAs($user)->postJson('/admin/compras-insumos/rapida/unidad', [
            'prod_id' => $prodId,
            'medida_id' => $medidaId,
            'factor_conversion' => 19,
            'costo' => 95.50,
        ]);

        $resp->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('unidad.factor', 19)
            ->assertJsonPath('unidad.nombre', 'KILOGRAMO');

        $this->assertDatabaseHas('producto_unidades', [
            'prod_id' => $prodId,
            'medida_id' => $medidaId,
            'factor_conversion' => 19,
        ]);

        // Misma presentación (mismo producto, medida y factor): no duplica, devuelve la existente.
        $resp2 = $this->actingAs($user)->postJson('/admin/compras-insumos/rapida/unidad', [
            'prod_id' => $prodId,
            'medida_id' => $medidaId,
            'factor_conversion' => 19,
            'costo' => 95.50,
        ]);
        $resp2->assertOk()->assertJsonPath('existente', true);

        $this->assertSame(1, ProductoUnidad::where('prod_id', $prodId)->where('medida_id', $medidaId)->where('factor_conversion', 19)->count());
    }

    public function test_valida_contenido_mayor_a_cero(): void
    {
        [$prodId, $medidaId] = $this->crearProductoYMedida();
        $user = $this->usuarioAdmin();

        $this->actingAs($user)->postJson('/admin/compras-insumos/rapida/unidad', [
            'prod_id' => $prodId,
            'medida_id' => $medidaId,
            'factor_conversion' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors(['factor_conversion']);
    }

    public function test_pantalla_compra_rapida_muestra_boton_agregar_presentacion(): void
    {
        $user = $this->usuarioAdmin();

        $this->actingAs($user)
            ->get('/admin/compras-insumos/rapida')
            ->assertOk()
            ->assertSee('formPresentacion', false)
            ->assertSee('Agregar presentación');
    }
}
