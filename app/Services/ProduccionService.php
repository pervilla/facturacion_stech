<?php

namespace App\Services;

use App\Models\Almacene;
use App\Models\OrdenProduccion;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Receta;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProduccionService
{
    private const TOLERANCIA_STOCK = 0.0001;

    private int $almacenId;

    private ?int $ordenId = null;

    private ?int $detalleOrdenId = null;

    private array $producidos = [];

    private array $consumidos = [];

    public function producirOrden(OrdenProduccion $orden, ?int $almacenId = null, array $cantidadesProducidas = []): array
    {
        $this->ordenId = $orden->id;
        $this->detalleOrdenId = null;
        $this->producidos = [];
        $this->consumidos = [];

        $this->almacenId = (int) ($almacenId ?: $orden->almacen_id ?: Almacene::query()->orderBy('alm_id')->value('alm_id'));
        if (! $this->almacenId) {
            throw new RuntimeException('No hay almacenes configurados.');
        }

        foreach ($orden->detalles as $detalle) {
            $this->detalleOrdenId = $detalle->id;

            $producto = Producto::findOrFail($detalle->producto_id);
            $receta = $detalle->receta
                ?: Receta::where('producto_id', $producto->prod_id)->where('activa', 1)->first();

            if (! $receta) {
                throw new RuntimeException("El producto {$producto->prod_nombre} no tiene receta activa.");
            }

            $factorUnidadReceta = $this->factorUnidadReceta($receta);
            $cantidadProgramada = (float) $detalle->cantidad_programada;
            $cantidadBaseConsumo = $cantidadProgramada * $factorUnidadReceta;

            $cantidadProducida = array_key_exists($detalle->id, $cantidadesProducidas)
                ? (float) $cantidadesProducidas[$detalle->id]
                : $cantidadProgramada;

            if ($cantidadProducida <= 0) {
                throw new RuntimeException("La cantidad producida para {$producto->prod_nombre} debe ser mayor a 0.");
            }

            $cantidadBaseSalida = $cantidadProducida * $factorUnidadReceta;

            $resultado = $this->producirProducto($producto, $receta, $cantidadBaseConsumo, [], true, $cantidadBaseSalida);

            $costoBaseUnitario = (float) $resultado['costo_base_unitario'];
            $costoUnitario = $costoBaseUnitario * $factorUnidadReceta;
            $mermaCantidad = max(0.0, $cantidadProgramada - $cantidadProducida);
            $mermaBase = $mermaCantidad * $factorUnidadReceta;
            $mermaCosto = $costoBaseUnitario * $mermaBase;

            $detalle->update([
                'cantidad_producida' => $cantidadProducida,
                'merma_cantidad' => $mermaCantidad,
                'merma_costo' => $mermaCosto,
                'costo_unitario' => $costoUnitario,
            ]);

            if ($mermaCantidad > 0) {
                $this->detalleOrdenId = $detalle->id;
                $this->registrarMovimiento('merma', $producto, $mermaBase, $costoBaseUnitario, $mermaCosto);
            }
        }

        $this->detalleOrdenId = null;

        return [
            'producidos' => $this->producidos,
            'consumidos' => $this->consumidos,
        ];
    }

    public function previsualizarOrden(OrdenProduccion $orden, ?int $almacenId = null): array
    {
        $almacenId = (int) ($almacenId ?: $orden->almacen_id ?: Almacene::query()->orderBy('alm_id')->value('alm_id'));
        if (! $almacenId) {
            throw new RuntimeException('No hay almacenes configurados.');
        }

        $stockOriginal = [];
        $virtualStock = [];
        $insumos = [];
        $preparaciones = [];

        $stockDe = function (int $prodId) use (&$stockOriginal, &$virtualStock, $almacenId): float {
            if (! array_key_exists($prodId, $stockOriginal)) {
                $row = DB::table('producto_almacen')
                    ->where('prod_id', $prodId)
                    ->where('alm_id', $almacenId)
                    ->first();
                $stockOriginal[$prodId] = $row ? (float) $row->saldo : 0.0;
                $virtualStock[$prodId] = $stockOriginal[$prodId];
            }

            return $virtualStock[$prodId];
        };

        $consumir = function (Producto $producto, float $cantidadBase, array $stack) use (
            &$consumir,
            &$insumos,
            &$preparaciones,
            &$stockOriginal,
            &$virtualStock,
            $stockDe
        ): void {
            if ($cantidadBase <= 0) {
                return;
            }

            $esPreparacion = (int) $producto->prod_es_preparacion === 1;

            if ($esPreparacion && (int) $producto->prod_maneja_stock === 1) {
                if (in_array((int) $producto->prod_id, $stack, true)) {
                    throw new RuntimeException("Ciclo detectado en las recetas de {$producto->prod_nombre}.");
                }

                $stock = $stockDe($producto->prod_id);
                if ($stock + self::TOLERANCIA_STOCK >= $cantidadBase) {
                    $virtualStock[$producto->prod_id] = max(0.0, $stock - $cantidadBase);

                    return;
                }

                $faltante = $cantidadBase - $stock - self::TOLERANCIA_STOCK;
                $virtualStock[$producto->prod_id] = 0.0;

                if (! isset($preparaciones[$producto->prod_id])) {
                    $preparaciones[$producto->prod_id] = [
                        'producto_id' => (int) $producto->prod_id,
                        'nombre' => $producto->prod_nombre,
                        'cantidad' => 0.0,
                    ];
                }
                $preparaciones[$producto->prod_id]['cantidad'] += $faltante;

                $stack[] = (int) $producto->prod_id;
                $receta = Receta::where('producto_id', $producto->prod_id)
                    ->where('activa', 1)
                    ->with(['detalles.insumo', 'detalles.unidad'])
                    ->first();
                if (! $receta) {
                    throw new RuntimeException("La preparación {$producto->prod_nombre} no tiene receta activa.");
                }

                $factor = $this->factorEscala($receta, $faltante);
                foreach ($receta->detalles as $detalle) {
                    $insumo = Producto::find($detalle->insumo_id);
                    if (! $insumo) {
                        throw new RuntimeException("Ingrediente no encontrado en la receta {$receta->nombre}.");
                    }
                    $unidadDetalle = ProductoUnidad::find($detalle->unidad_id);
                    $factorUnidad = $unidadDetalle ? ((float) $unidadDetalle->factor_conversion ?: 1) : 1;
                    $cantidad = (float) $detalle->cantidad * $factor * $factorUnidad;
                    $consumir($insumo, $cantidad, $stack);
                }

                return;
            }

            if ($esPreparacion) {
                if (in_array((int) $producto->prod_id, $stack, true)) {
                    throw new RuntimeException("Ciclo detectado en las recetas de {$producto->prod_nombre}.");
                }
                $stack[] = (int) $producto->prod_id;

                $receta = Receta::where('producto_id', $producto->prod_id)
                    ->where('activa', 1)
                    ->with(['detalles.insumo', 'detalles.unidad'])
                    ->first();
                if (! $receta) {
                    throw new RuntimeException("La preparación {$producto->prod_nombre} no tiene receta activa.");
                }

                $factor = $this->factorEscala($receta, $cantidadBase);
                foreach ($receta->detalles as $detalle) {
                    $insumo = Producto::find($detalle->insumo_id);
                    if (! $insumo) {
                        throw new RuntimeException("Ingrediente no encontrado en la receta {$receta->nombre}.");
                    }
                    $unidadDetalle = ProductoUnidad::find($detalle->unidad_id);
                    $factorUnidad = $unidadDetalle ? ((float) $unidadDetalle->factor_conversion ?: 1) : 1;
                    $cantidad = (float) $detalle->cantidad * $factor * $factorUnidad;
                    $consumir($insumo, $cantidad, $stack);
                }

                return;
            }

            $costoBase = $this->costoBaseAlmacenado($producto->prod_id);
            if (! isset($insumos[$producto->prod_id])) {
                $stockDe($producto->prod_id);
                $insumos[$producto->prod_id] = [
                    'producto_id' => (int) $producto->prod_id,
                    'nombre' => $producto->prod_nombre,
                    'cantidad' => 0.0,
                    'costo_unitario' => $costoBase,
                    'maneja_stock' => (int) $producto->prod_maneja_stock,
                ];
            }
            $insumos[$producto->prod_id]['cantidad'] += $cantidadBase;
        };

        foreach ($orden->detalles as $detalle) {
            $producto = Producto::findOrFail($detalle->producto_id);
            $receta = $detalle->receta
                ?: Receta::where('producto_id', $producto->prod_id)->where('activa', 1)->first();

            if (! $receta) {
                throw new RuntimeException("El producto {$producto->prod_nombre} no tiene receta activa.");
            }

            $factorUnidadReceta = $this->factorUnidadReceta($receta);
            $cantidadBase = (float) $detalle->cantidad_programada * $factorUnidadReceta;
            $factor = $this->factorEscala($receta, $cantidadBase);
            $stack = [(int) $producto->prod_id];

            foreach ($receta->detalles as $detalleReceta) {
                $insumo = Producto::find($detalleReceta->insumo_id);
                if (! $insumo) {
                    throw new RuntimeException("Ingrediente no encontrado en la receta {$receta->nombre}.");
                }
                $unidadDetalle = ProductoUnidad::find($detalleReceta->unidad_id);
                $factorUnidad = $unidadDetalle ? ((float) $unidadDetalle->factor_conversion ?: 1) : 1;
                $cantidad = (float) $detalleReceta->cantidad * $factor * $factorUnidad;
                $consumir($insumo, $cantidad, $stack);
            }
        }

        $insumosList = [];
        foreach ($insumos as $id => $info) {
            $stock = $stockOriginal[$id] ?? 0.0;
            $faltante = ((int) $info['maneja_stock'] === 1)
                ? max(0.0, $info['cantidad'] - $stock)
                : 0.0;
            if ($faltante <= self::TOLERANCIA_STOCK) {
                $faltante = 0.0;
            }
            $insumosList[] = $info + ['stock' => $stock, 'faltante' => $faltante];
        }
        usort($insumosList, fn ($a, $b) => strcmp($a['nombre'], $b['nombre']));

        $preparacionesList = array_values($preparaciones);
        usort($preparacionesList, fn ($a, $b) => strcmp($a['nombre'], $b['nombre']));

        return [
            'almacen_id' => $almacenId,
            'insumos' => $insumosList,
            'preparaciones' => $preparacionesList,
        ];
    }

    private function producirProducto(Producto $producto, Receta $receta, float $cantidadBaseConsumo, array $stack, bool $stockear = true, ?float $cantidadBaseSalida = null): array
    {
        if ($cantidadBaseConsumo <= 0) {
            return ['costo_total' => 0, 'costo_base_unitario' => 0];
        }

        if (in_array((int) $producto->prod_id, $stack, true)) {
            throw new RuntimeException("Ciclo detectado en las recetas de {$producto->prod_nombre}.");
        }
        $stack[] = (int) $producto->prod_id;

        $factor = $this->factorEscala($receta, $cantidadBaseConsumo);
        $costoTotal = 0;

        foreach ($receta->detalles as $detalle) {
            $insumo = Producto::find($detalle->insumo_id);
            $unidadDetalle = ProductoUnidad::find($detalle->unidad_id);

            if (! $insumo) {
                throw new RuntimeException("Ingrediente no encontrado en la receta {$receta->nombre}.");
            }

            $factorUnidad = $unidadDetalle ? ((float) $unidadDetalle->factor_conversion ?: 1) : 1;
            $cantidadComponenteBase = (float) $detalle->cantidad * $factor * $factorUnidad;

            if ($this->esPreparacion($insumo) && (int) $insumo->prod_maneja_stock === 1) {
                $costoTotal += $this->consumirPreparacionConStock($insumo, $cantidadComponenteBase, $stack);
            } elseif ($this->esPreparacion($insumo)) {
                $recetaInsumo = Receta::where('producto_id', $insumo->prod_id)
                    ->where('activa', 1)
                    ->with(['detalles.insumo', 'detalles.unidad'])
                    ->first();

                if (! $recetaInsumo) {
                    throw new RuntimeException("La preparación {$insumo->prod_nombre} no tiene receta activa.");
                }

                $resultado = $this->producirProducto($insumo, $recetaInsumo, $cantidadComponenteBase, $stack, false);
                $costoTotal += $resultado['costo_total'];
            } else {
                $costoTotal += $this->consumirInsumo($insumo, $cantidadComponenteBase);
            }
        }

        $cantidadSalida = $cantidadBaseSalida ?? $cantidadBaseConsumo;
        $costoBaseUnitario = $cantidadSalida > 0 ? $costoTotal / $cantidadSalida : 0;

        if ($stockear) {
            $this->agregarStockYActualizarCosto($producto, $cantidadSalida, $costoTotal, $costoBaseUnitario);
        } else {
            $this->actualizarCostoProducto($producto, $costoBaseUnitario);
        }

        return [
            'costo_total' => $costoTotal,
            'costo_base_unitario' => $costoBaseUnitario,
        ];
    }

    private function consumirPreparacionConStock(Producto $prep, float $cantidadBase, array $stack): float
    {
        $saldo = $this->saldo($prep->prod_id);

        if ($saldo + self::TOLERANCIA_STOCK < $cantidadBase) {
            $faltante = $cantidadBase - $saldo;
            $receta = Receta::where('producto_id', $prep->prod_id)
                ->where('activa', 1)
                ->with(['detalles.insumo', 'detalles.unidad'])
                ->first();

            if (! $receta) {
                throw new RuntimeException("Stock insuficiente de {$prep->prod_nombre} y no tiene receta activa para producir el faltante.");
            }

            $this->producirProducto($prep, $receta, $faltante, $stack, true);

            $saldo = $this->saldo($prep->prod_id);
            if ($saldo + self::TOLERANCIA_STOCK < $cantidadBase) {
                throw new RuntimeException("No se pudo completar el stock de {$prep->prod_nombre}.");
            }
        }

        $costoBase = $this->costoBaseAlmacenado($prep->prod_id);
        $this->ajustarSaldo($prep->prod_id, -$cantidadBase);
        $this->registrarMovimiento('consumo', $prep, $cantidadBase, $costoBase, $cantidadBase * $costoBase);
        $this->consumidos[] = [
            'producto_id' => (int) $prep->prod_id,
            'nombre' => $prep->prod_nombre,
            'cantidad' => round($cantidadBase, 6),
            'costo_unitario' => round($costoBase, 6),
            'costo_total' => round($cantidadBase * $costoBase, 6),
        ];

        return $cantidadBase * $costoBase;
    }

    private function consumirInsumo(Producto $insumo, float $cantidadBase): float
    {
        $costoBase = $this->costoBaseAlmacenado($insumo->prod_id);

        if ((int) $insumo->prod_maneja_stock === 0) {
            $this->registrarMovimiento('consumo', $insumo, $cantidadBase, $costoBase, $cantidadBase * $costoBase);
            $this->consumidos[] = [
                'producto_id' => (int) $insumo->prod_id,
                'nombre' => $insumo->prod_nombre,
                'cantidad' => round($cantidadBase, 6),
                'costo_unitario' => round($costoBase, 6),
                'costo_total' => round($cantidadBase * $costoBase, 6),
            ];

            return $cantidadBase * $costoBase;
        }

        $saldo = $this->saldo($insumo->prod_id);

        if ($saldo + self::TOLERANCIA_STOCK < $cantidadBase) {
            throw new RuntimeException("Stock insuficiente de {$insumo->prod_nombre}: se necesitan ".round($cantidadBase, 4).' y hay '.round($saldo, 4).'.');
        }

        $this->ajustarSaldo($insumo->prod_id, -$cantidadBase);
        $this->registrarMovimiento('consumo', $insumo, $cantidadBase, $costoBase, $cantidadBase * $costoBase);
        $this->consumidos[] = [
            'producto_id' => (int) $insumo->prod_id,
            'nombre' => $insumo->prod_nombre,
            'cantidad' => round($cantidadBase, 6),
            'costo_unitario' => round($costoBase, 6),
            'costo_total' => round($cantidadBase * $costoBase, 6),
        ];

        return $cantidadBase * $costoBase;
    }

    private function agregarStockYActualizarCosto(Producto $producto, float $cantidadBase, float $costoTotal, float $costoBaseUnitario): void
    {
        $saldoActual = $this->saldo($producto->prod_id);
        $costoActual = $this->costoBaseAlmacenado($producto->prod_id);
        $nuevoSaldo = $saldoActual + $cantidadBase;

        if ($nuevoSaldo > 0) {
            $nuevoCosto = (($saldoActual * $costoActual) + $costoTotal) / $nuevoSaldo;
        } else {
            $nuevoCosto = $costoBaseUnitario;
        }

        $this->ajustarSaldo($producto->prod_id, $cantidadBase);
        $this->actualizarCostoProducto($producto, $nuevoCosto);
        $this->registrarMovimiento('produccion', $producto, $cantidadBase, $costoBaseUnitario, $costoTotal);
        $this->producidos[] = [
            'producto_id' => (int) $producto->prod_id,
            'nombre' => $producto->prod_nombre,
            'cantidad' => round($cantidadBase, 6),
            'costo_unitario' => round($costoBaseUnitario, 6),
            'costo_total' => round($costoTotal, 6),
        ];
    }

    private function factorUnidadReceta(Receta $receta): float
    {
        if (! $receta->unidad_id) {
            return 1;
        }

        $unidad = ProductoUnidad::find($receta->unidad_id);

        return $unidad ? ((float) $unidad->factor_conversion ?: 1) : 1;
    }

    private function factorEscala(Receta $receta, float $cantidadBase): float
    {
        $basePorLote = (float) $receta->cantidad_base * $this->factorUnidadReceta($receta);

        if ($basePorLote <= 0) {
            throw new RuntimeException("La receta {$receta->nombre} tiene un rendimiento inválido.");
        }

        return $cantidadBase / $basePorLote;
    }

    private function esPreparacion(Producto $producto): bool
    {
        return (int) $producto->prod_es_preparacion === 1;
    }

    private function saldo(int $prodId): float
    {
        $row = DB::table('producto_almacen')
            ->where('prod_id', $prodId)
            ->where('alm_id', $this->almacenId)
            ->lockForUpdate()
            ->first();

        return $row ? (float) $row->saldo : 0.0;
    }

    private function ajustarSaldo(int $prodId, float $delta): void
    {
        $row = DB::table('producto_almacen')
            ->where('prod_id', $prodId)
            ->where('alm_id', $this->almacenId)
            ->lockForUpdate()
            ->first();

        if ($row) {
            DB::table('producto_almacen')
                ->where('prod_id', $prodId)
                ->where('alm_id', $this->almacenId)
                ->update([
                    'saldo' => (float) $row->saldo + $delta,
                    'modification_time' => now(),
                ]);
        } else {
            DB::table('producto_almacen')->insert([
                'prod_id' => $prodId,
                'alm_id' => $this->almacenId,
                'saldo' => $delta,
                'minimo' => 0,
                'maximo' => 0,
                'creation_time' => now(),
                'modification_time' => now(),
            ]);
        }
    }

    private function costoBaseAlmacenado(int $prodId): float
    {
        $unidades = ProductoUnidad::where('prod_id', $prodId)->get();
        if ($unidades->isEmpty()) {
            return 0.0;
        }

        $base = $unidades->first(function ($u) {
            return abs((float) $u->factor_conversion - 1) < 0.00001;
        }) ?? $unidades->sortBy('factor_conversion')->first();

        $factor = (float) $base->factor_conversion ?: 1;

        return (float) $base->costo / $factor;
    }

    private function actualizarCostoProducto(Producto $producto, float $costoBase): void
    {
        foreach (ProductoUnidad::where('prod_id', $producto->prod_id)->get() as $unidad) {
            $unidad->costo = $costoBase * ((float) $unidad->factor_conversion ?: 1);
            $unidad->save();
        }
    }

    private function registrarMovimiento(string $tipo, Producto $producto, float $cantidad, float $costoUnitario, float $costoTotal): void
    {
        DB::table('produccion_movimientos')->insert([
            'orden_id' => $this->ordenId,
            'detalle_orden_id' => $this->detalleOrdenId,
            'producto_id' => $producto->prod_id,
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'costo_unitario' => $costoUnitario,
            'costo_total' => $costoTotal,
            'almacen_id' => $this->almacenId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
