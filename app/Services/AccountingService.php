<?php

namespace App\Services;

use App\Models\ContAsiento;
use App\Models\ContAsientoDetalle;
use App\Models\ContCuenta;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    /**
     * Create a double-entry journal entry.
     * $detalles = [ ['cuenta_codigo' => '12', 'debe' => 100, 'haber' => 0, 'nota' => '...'], ... ]
     */
    public function createAsiento($empresaId, $fecha, $glosa, array $detalles, $referenciaTipo = null, $referenciaId = null, $comprobanteId = null, $usuarioId = 1)
    {
        return DB::transaction(function () use ($empresaId, $fecha, $glosa, $detalles, $referenciaTipo, $referenciaId, $comprobanteId, $usuarioId) {
            $asiento = ContAsiento::create([
                'empresa_id' => $empresaId,
                'fecha' => $fecha,
                'glosa' => $glosa,
                'referencia_tipo' => $referenciaTipo,
                'referencia_id' => $referenciaId,
                'comprobante_id' => $comprobanteId,
                'usuario_id' => $usuarioId,
            ]);

            foreach ($detalles as $det) {
                $cuentaId = $det['cuenta_id_directo'] ?? null;

                if (! $cuentaId && isset($det['cuenta_codigo'])) {
                    $cuenta = ContCuenta::where('codigo', $det['cuenta_codigo'])->first();
                    if (! $cuenta) {
                        throw new \Exception("Cuenta contable con código {$det['cuenta_codigo']} no encontrada.");
                    }
                    $cuentaId = $cuenta->id;
                }

                if (! $cuentaId) {
                    throw new \Exception('No se especificó cuenta contable válida.');
                }

                ContAsientoDetalle::create([
                    'asiento_id' => $asiento->id,
                    'cuenta_id' => $cuentaId,
                    'debe' => $det['debe'] ?? 0,
                    'haber' => $det['haber'] ?? 0,
                    'nota' => $det['nota'] ?? null,
                ]);
            }

            return $asiento;
        });
    }

    /**
     * Helper for typical Sales entry
     */
    public function registrarVenta($comprobante)
    {
        $detalles = [
            [
                'cuenta_codigo' => '12', // Cuentas por Cobrar
                'debe' => $comprobante->total_a_pagar,
                'haber' => 0,
                'nota' => 'Cuentas por cobrar clientes',
            ],
            [
                'cuenta_codigo' => '70', // Ingresos por Ventas
                'debe' => 0,
                'haber' => $comprobante->total_a_pagar, // Simplificado (incluye IGV en el ingreso para versión simplificada si se desea)
                'nota' => 'Ingreso por venta de productos',
            ],
        ];

        return $this->createAsiento(
            $comprobante->empresa_id,
            $comprobante->fecha_de_emision,
            "Venta {$comprobante->serie}-{$comprobante->numero}",
            $detalles,
            'Venta',
            $comprobante->id,
            $comprobante->id,
            $comprobante->empleado_insert ?? 1
        );
    }

    /**
     * Helper for typical Purchase entry
     */
    public function registrarCompra($comprobante)
    {
        $detalles = [
            [
                'cuenta_codigo' => '60', // Compras
                'debe' => $comprobante->total_a_pagar,
                'haber' => 0,
                'nota' => 'Gasto por compra de insumos',
            ],
            [
                'cuenta_codigo' => '42', // Cuentas por Pagar
                'debe' => 0,
                'haber' => $comprobante->total_a_pagar,
                'nota' => 'Obligación con proveedores',
            ],
        ];

        return $this->createAsiento(
            $comprobante->empresa_id,
            $comprobante->fecha_de_emision,
            "Compra {$comprobante->serie}-{$comprobante->numero}",
            $detalles,
            'Compra',
            $comprobante->id,
            $comprobante->id,
            $comprobante->empleado_insert ?? 1
        );
    }

    /**
     * Helper for Inter-Company Transfers
     */
    public function registrarTrasladoIntercompany($traslado, $origen, $destino, $total)
    {
        // 1. Asiento en la FÁBRICA (Origen) -> Cuenta por Cobrar al Socio
        $detallesFabrica = [
            [
                'cuenta_codigo' => '13', // Cuentas por Cobrar Socios/Intercompany
                'debe' => $total,
                'haber' => 0,
                'nota' => 'Venta interna a '.$destino->empresa->empresa,
            ],
            [
                'cuenta_codigo' => '70', // Ingresos por Ventas
                'debe' => 0,
                'haber' => $total,
                'nota' => 'Ingreso por traslado valorizado a sede',
            ],
        ];

        $this->createAsiento(
            $origen->empresa_id,
            $traslado->fecha,
            "Venta Inter-Company (Traslado #{$traslado->id})",
            $detallesFabrica,
            'Traslado',
            $traslado->id,
            null,
            $traslado->usuario_id
        );

        // 2. Asiento en la TIENDA (Destino) -> Cuenta por Pagar a Fábrica
        $detallesTienda = [
            [
                'cuenta_codigo' => '60', // Compras de Insumos
                'debe' => $total,
                'haber' => 0,
                'nota' => 'Ingreso de mercadería desde Fábrica',
            ],
            [
                'cuenta_codigo' => '43', // Cuentas por Pagar Socios/Intercompany
                'debe' => 0,
                'haber' => $total,
                'nota' => 'Obligación pendiente con Fábrica',
            ],
        ];

        $this->createAsiento(
            $destino->empresa_id,
            $traslado->fecha,
            "Compra Inter-Company (Traslado #{$traslado->id})",
            $detallesTienda,
            'Traslado',
            $traslado->id,
            null,
            $traslado->usuario_id
        );
    }
}
