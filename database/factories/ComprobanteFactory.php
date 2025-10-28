<?php

namespace Database\Factories;

use App\Models\Comprobante;
use Illuminate\Database\Eloquent\Factories\Factory;

class ComprobanteFactory extends Factory
{
    protected $model = Comprobante::class;

    public function definition()
    {
        return [
            'alm_id' => 1,
            'caj_nro' => 1,
            'cliente_id' => null, // Se asignará en el test
            'direccion_cliente' => $this->faker->address,
            'tipo_documento_id' => 1, // Factura por defecto
            'serie' => 'F001',
            'numero' => $this->faker->numberBetween(1, 9999),
            'fecha_de_emision' => now(),
            'fecha_de_vencimiento' => now()->addDays(30),
            'moneda_id' => 1,
            'tipo_de_cambio' => 1.00,
            'operacion_gratuita' => false,
            'operacion_cancelada' => false,
            'detraccion' => false,
            'descuento_global' => 0.00,
            'total_exonerada' => 0.00,
            'total_inafecta' => 0.00,
            'total_gravada' => $this->faker->randomFloat(2, 100, 1000),
            'total_igv' => function (array $attributes) {
                return round($attributes['total_gravada'] * 0.18, 2);
            },
            'total_gratuita' => 0.00,
            'total_otros_cargos' => 0.00,
            'total_descuentos' => 0.00,
            'total_a_pagar' => function (array $attributes) {
                return $attributes['total_gravada'] + ($attributes['total_gravada'] * 0.18);
            },
            'empresa_id' => null, // Se asignará en el test
            'tipo_pago_id' => 1,
            'ace_sunat' => null,
            'cod_sunat' => null,
            'des_sunat' => null,
            'ticket' => null,
            'enviado_sunat' => 0,
            'estado_sunat' => 0,
            'estado_sire' => 0,
            'enviado_cliente' => 0,
            'enviado_equipo' => 0,
            'anulado' => 0,
            'eliminado' => 0,
            'empleado_insert' => 1,
            'fecha_insert' => now(),
            'comprobante_anticipo' => 0,
            'comprobante_anticipo_usado' => 0,
            'condicion_venta' => 'CONTADO',
            'incluye_igv' => 1,
        ];
    }
}
