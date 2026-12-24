<?php

namespace App\Services;

use App\Models\Almacene;
use App\Models\CategoriaFinanciera;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\Item;
use App\Models\MovimientoFinanciero;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use App\Models\Traslado;
use App\Models\TrasladoDetalle;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TrasladoService
{
    public function __construct(private AccountingService $accounting)
    {
    }

    public function registrar(array $data, array $detalles): Traslado
    {
        return DB::transaction(function () use ($data, $detalles) {
            $traslado = Traslado::create([
                'fecha' => $data['fecha'],
                'almacen_origen_id' => $data['almacen_origen_id'],
                'almacen_destino_id' => $data['almacen_destino_id'],
                'estado' => $data['estado'] ?? 'COMPLETADO',
                'usuario_id' => $data['usuario_id'] ?? Auth::id(),
                'observaciones' => $data['observaciones'] ?? null,
            ]);

            foreach ($detalles as $detalle) {
                TrasladoDetalle::create([
                    'traslado_id' => $traslado->id,
                    'producto_id' => $detalle['producto_id'],
                    'unidad_id' => $detalle['unidad_id'],
                    'cantidad' => $detalle['cantidad'],
                ]);

                $this->procesarMovimientoTransf($traslado, $detalle);
            }

            $traslado->load(['detalles.producto', 'detalles.unidad']);

            $origen = Almacene::find($data['almacen_origen_id']);
            $destino = Almacene::find($data['almacen_destino_id']);
            $esIntercompany = $origen && $destino && $origen->empresa_id && $destino->empresa_id
                && (int) $origen->empresa_id !== (int) $destino->empresa_id;
            $generarGuia = ! empty($data['generar_guia']) || $esIntercompany;

            $guia = null;
            if ($generarGuia && $origen && $destino) {
                $guia = $this->generarGuiaRemision($traslado, $origen, $destino, $esIntercompany);
                if ($esIntercompany) {
                    $this->generarComprobanteIntercompany($traslado, $origen, $destino, $guia);
                }
            }

            if ($guia && ! empty($data['enviar_guia_sunat'])) {
                try {
                    $empresaGuia = Empresa::find($origen->empresa_id);
                    if ($empresaGuia) {
                        (new SunatIntegration($empresaGuia))->sendDespatch($guia, $traslado);
                    }
                } catch (\Throwable $e) {
                    \Log::warning('No se pudo enviar la guía electrónica: '.$e->getMessage(), [
                        'traslado_id' => $traslado->id,
                    ]);
                }
            }

            return $traslado;
        });
    }

    private function procesarMovimientoTransf(Traslado $traslado, array $detalle): void
    {
        $unidad = ProductoUnidad::find($detalle['unidad_id']);
        $factor = $unidad ? (float) $unidad->factor_conversion : 1;
        $cantidadBase = (float) $detalle['cantidad'] * $factor;

        $stockOrigen = ProductoAlmacen::findOrCreateByCompositeKey($detalle['producto_id'], $traslado->almacen_origen_id);
        $nuevoSaldoOrigen = (float) $stockOrigen->saldo - $cantidadBase;
        ProductoAlmacen::actualizarSaldo($detalle['producto_id'], $traslado->almacen_origen_id, $nuevoSaldoOrigen);

        $stockDestino = ProductoAlmacen::findOrCreateByCompositeKey($detalle['producto_id'], $traslado->almacen_destino_id);
        $nuevoSaldoDestino = (float) $stockDestino->saldo + $cantidadBase;
        ProductoAlmacen::actualizarSaldo($detalle['producto_id'], $traslado->almacen_destino_id, $nuevoSaldoDestino);
    }

    private function generarGuiaRemision(Traslado $traslado, Almacene $origen, Almacene $destino, bool $conCliente = true): Comprobante
    {
        $clienteDestino = null;

        if ($conCliente) {
            $empresaDestino = $destino->empresa;
            if (! $empresaDestino) {
                throw new \RuntimeException('El almacén destino no tiene empresa configurada.');
            }

            $clienteDestino = EntidadComercial::where('ruc', $empresaDestino->ruc)->first();
            if (! $clienteDestino) {
                $clienteDestino = EntidadComercial::create([
                    'ruc' => $empresaDestino->ruc,
                    'razon_social' => $empresaDestino->empresa,
                    'direccion' => $empresaDestino->domicilio_fiscal,
                    'es_cliente' => true,
                    'estado' => true,
                    'tipo_entidad' => 'cliente',
                    'tipo_cliente_id' => 2,
                ]);
            }
        }

        $guia = Comprobante::create([
            'alm_id' => $origen->alm_id,
            'empresa_id' => $origen->empresa_id,
            'cliente_id' => $clienteDestino ? $clienteDestino->id : null,
            'tipo_documento_id' => 101,
            'serie' => 'T001',
            'numero' => intval(1 + Comprobante::where('tipo_documento_id', 101)->where('empresa_id', $origen->empresa_id)->max('numero')),
            'fecha_de_emision' => $traslado->fecha,
            'fecha_insert' => now(),
            'empleado_insert' => Auth::id(),
            'condicion_venta' => 'TRASLADO',
            'incluye_igv' => 0,
            'comprobante_anticipo' => 0,
            'comprobante_anticipo_usado' => 0,
            'total_a_pagar' => 0,
            'total_igv' => 0,
            'total_gravada' => 0,
            'total_exonerada' => 0,
            'total_inafecta' => 0,
            'total_gratuita' => 0,
            'total_otros_cargos' => 0,
            'total_descuentos' => 0,
            'descuento_global' => 0,
            'eliminado' => 0,
            'observaciones' => 'GUIA DE TRASLADO ENTRE SEDES #'.$traslado->id,
        ]);

        foreach ($traslado->detalles as $det) {
            Item::create([
                'comprobante_id' => $guia->id,
                'producto_id' => $det->producto_id,
                'unidad_id' => $det->unidad_id,
                'descripcion' => $det->producto->prod_nombre ?? 'Producto',
                'cantidad' => $det->cantidad,
                'costo' => 0,
                'precio_base' => 0,
                'descuento' => 0,
                'tipo_igv_id' => 1,
                'total' => 0,
                'subtotal' => 0,
                'igv' => 0,
                'importe' => 0,
                'eliminado' => 0,
            ]);
        }

        return $guia;
    }

    private function generarComprobanteIntercompany(Traslado $traslado, Almacene $origen, Almacene $destino, ?Comprobante $guia = null): void
    {
        $empresaDestino = $destino->empresa;
        if (! $empresaDestino) {
            return;
        }

        $clienteDestino = EntidadComercial::where('ruc', $empresaDestino->ruc)->first();
        if (! $clienteDestino) {
            $clienteDestino = EntidadComercial::create([
                'ruc' => $empresaDestino->ruc,
                'razon_social' => $empresaDestino->empresa,
                'direccion' => $empresaDestino->domicilio_fiscal,
                'es_cliente' => true,
                'estado' => true,
                'tipo_entidad' => 'cliente',
                'tipo_cliente_id' => 2,
            ]);
        }

        $empresaOrigen = $origen->empresa ?: Empresa::find($origen->empresa_id);
        $igvRate = $empresaOrigen ? $empresaOrigen->igvRate() : 0.18;

        $comprobante = Comprobante::create([
            'alm_id' => $origen->alm_id,
            'empresa_id' => $origen->empresa_id,
            'cliente_id' => $clienteDestino->id,
            'tipo_documento_id' => 1,
            'serie' => 'F001',
            'numero' => intval(1 + Comprobante::where('tipo_documento_id', 1)->where('empresa_id', $origen->empresa_id)->max('numero')),
            'fecha_de_emision' => $traslado->fecha,
            'fecha_insert' => now(),
            'empleado_insert' => Auth::id(),
            'total_a_pagar' => 0,
            'moneda_id' => 1,
            'estado_sunat' => 0,
            'condicion_venta' => 'CREDITO',
            'incluye_igv' => $igvRate > 0 ? 1 : 0,
            'comprobante_anticipo' => 0,
            'comprobante_anticipo_usado' => 0,
            'total_igv' => 0,
            'total_gravada' => 0,
            'total_exonerada' => 0,
            'total_inafecta' => 0,
            'total_gratuita' => 0,
            'total_otros_cargos' => 0,
            'total_descuentos' => 0,
            'descuento_global' => 0,
            'eliminado' => 0,
            'numero_guia_remision' => $guia ? ($guia->serie.'-'.$guia->numero) : null,
            'observaciones' => 'VENTA INTER-COMPANY: Traslado #'.$traslado->id,
        ]);

        $totalBase = 0;
        $totalIgv = 0;
        $totalGeneral = 0;

        foreach ($traslado->detalles as $det) {
            $unidad = ProductoUnidad::find($det->unidad_id);
            $costo = $unidad ? (float) $unidad->costo : 0;
            $base = round((float) $det->cantidad * $costo, 2);
            $igv = $igvRate > 0 ? round($base * $igvRate, 2) : 0;
            $totalItem = round($base + $igv, 2);
            $precioUnitario = $igvRate > 0
                ? round($costo * (1 + $igvRate), 6)
                : round($costo, 6);

            $totalBase += $base;
            $totalIgv += $igv;
            $totalGeneral += $totalItem;

            Item::create([
                'comprobante_id' => $comprobante->id,
                'producto_id' => $det->producto_id,
                'unidad_id' => $det->unidad_id,
                'descripcion' => $det->producto->prod_nombre ?? 'Producto',
                'cantidad' => $det->cantidad,
                'costo' => $costo,
                'precio_base' => $costo,
                'descuento' => 0,
                'tipo_igv_id' => $igvRate > 0 ? 1 : 2,
                'total' => $totalItem,
                'subtotal' => $base,
                'igv' => $igv,
                'importe' => $precioUnitario,
                'eliminado' => 0,
            ]);
        }

        $comprobante->update([
            'total_a_pagar' => round($totalGeneral, 2),
            'total_gravada' => $igvRate > 0 ? round($totalBase, 2) : 0,
            'total_exonerada' => $igvRate > 0 ? 0 : round($totalBase, 2),
            'total_igv' => round($totalIgv, 2),
        ]);

        $cat = CategoriaFinanciera::where('tipo', 'ingreso')->first();

        MovimientoFinanciero::create([
            'empresa_id' => $origen->empresa_id,
            'fecha' => $traslado->fecha,
            'tipo' => 'ingreso',
            'categoria_id' => $cat ? $cat->id : null,
            'concepto' => 'Venta Inter-Company a '.$empresaDestino->empresa,
            'monto' => round($totalGeneral, 2),
            'cliente_id' => $clienteDestino->id,
            'comprobante_id' => $comprobante->id,
            'estado_pago' => 'pendiente',
            'usuario_id' => Auth::id(),
        ]);

        $this->accounting->registrarTrasladoIntercompany($traslado, $origen, $destino, round($totalGeneral, 2));
    }
}
