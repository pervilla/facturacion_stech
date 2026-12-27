<?php

namespace Tests\Feature;

use App\Models\CajaChica;
use App\Models\CajaChicaMovimiento;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DescontarCajaChicaCompraTest extends TestCase
{
    use DatabaseTransactions;

    private function crearEscenario(float $saldoCaja = 1000, array $attrsComprobante = []): array
    {
        $empresa = Empresa::factory()->create();
        $almId = DB::table('almacenes')->insertGetId([
            'empresa_id' => $empresa->id,
            'alm_nombre' => 'Almacen Prueba',
            'alm_color' => '#000000',
            'alm_estado' => 1,
        ], 'alm_id');

        $user = $this->usuarioAdmin();
        $user->almacenes()->attach($almId);

        $caja = CajaChica::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Caja Prueba',
            'saldo' => $saldoCaja,
            'estado' => 'ABIERTA',
        ]);

        $cliente = EntidadComercial::factory()->create();

        $comprobante = Comprobante::factory()->create(array_merge([
            'empresa_id' => $empresa->id,
            'alm_id' => $almId,
            'cliente_id' => $cliente->id,
            'origen_compra' => 'INFORMAL',
            'fecha_de_emision' => now(),
            'total_a_pagar' => 327,
            'anulado' => 0,
            'eliminado' => 0,
        ], $attrsComprobante));

        return [$user, $caja, $comprobante, $empresa, $almId];
    }

    public function test_descuenta_caja_chica_de_compra_rapida_ya_registrada(): void
    {
        [$user, $caja, $comprobante] = $this->crearEscenario(1000);

        $resp = $this->actingAs($user)->post(route('admin.compras.descontar-caja', $comprobante->id), [
            'caja_chica_id' => $caja->id,
        ]);

        $resp->assertRedirect(route('admin.compras.show', $comprobante->id));
        $resp->assertSessionHas('success');

        $this->assertSame(673.0, (float) $caja->fresh()->saldo);
        $this->assertDatabaseHas('caja_chica_movimientos', [
            'caja_chica_id' => $caja->id,
            'tipo' => 'EGRESO',
            'monto' => 327,
            'comprobante_id' => $comprobante->id,
            'usuario_id' => $user->id,
        ]);
    }

    public function test_no_duplica_el_descuento_si_ya_fue_descontada(): void
    {
        [$user, $caja, $comprobante] = $this->crearEscenario(1000);

        $this->actingAs($user)->post(route('admin.compras.descontar-caja', $comprobante->id), [
            'caja_chica_id' => $caja->id,
        ]);

        $resp = $this->actingAs($user)->from(route('admin.compras.show', $comprobante->id))
            ->post(route('admin.compras.descontar-caja', $comprobante->id), [
                'caja_chica_id' => $caja->id,
            ]);

        $resp->assertSessionHasErrors('caja_chica_id');
        $this->assertSame(673.0, (float) $caja->fresh()->saldo);
        $this->assertSame(1, CajaChicaMovimiento::where('comprobante_id', $comprobante->id)->where('tipo', 'EGRESO')->count());
    }

    public function test_rechaza_si_la_caja_no_tiene_saldo_suficiente(): void
    {
        [$user, $caja, $comprobante] = $this->crearEscenario(100);

        $resp = $this->actingAs($user)->from(route('admin.compras.show', $comprobante->id))
            ->post(route('admin.compras.descontar-caja', $comprobante->id), [
                'caja_chica_id' => $caja->id,
            ]);

        $resp->assertSessionHasErrors('caja_chica_id');
        $this->assertSame(100.0, (float) $caja->fresh()->saldo);
        $this->assertSame(0, CajaChicaMovimiento::where('comprobante_id', $comprobante->id)->count());
    }

    public function test_rechaza_compra_anulada(): void
    {
        [$user, $caja, $comprobante] = $this->crearEscenario(1000, ['anulado' => 1]);

        $resp = $this->actingAs($user)->from(route('admin.compras.show', $comprobante->id))
            ->post(route('admin.compras.descontar-caja', $comprobante->id), [
                'caja_chica_id' => $caja->id,
            ]);

        $resp->assertSessionHasErrors('caja_chica_id');
        $this->assertSame(1000.0, (float) $caja->fresh()->saldo);
        $this->assertSame(0, CajaChicaMovimiento::where('comprobante_id', $comprobante->id)->count());
    }

    public function test_pantalla_compra_muestra_boton_o_estado_de_caja_chica(): void
    {
        [$user, $caja, $comprobante] = $this->crearEscenario(1000);

        $this->actingAs($user)
            ->get(route('admin.compras.show', $comprobante->id))
            ->assertOk()
            ->assertSee('Descontar de caja chica');

        $this->actingAs($user)->post(route('admin.compras.descontar-caja', $comprobante->id), [
            'caja_chica_id' => $caja->id,
        ]);

        $this->actingAs($user)
            ->get(route('admin.compras.show', $comprobante->id))
            ->assertOk()
            ->assertSee('Descontado de caja chica')
            ->assertSee('327.00');
    }
}
