<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Receta extends Model
{
    protected $table = 'recetas';

    protected $fillable = [
        'producto_id',
        'nombre',
        'cantidad_base',
        'unidad_id',
        'descripcion',
        'activa',
        'version',
    ];

    public function historial()
    {
        return $this->hasMany(RecetaHistorial::class, 'receta_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id', 'prod_id');
    }

    public function detalles()
    {
        return $this->hasMany(RecetaDetalle::class, 'receta_id');
    }

    public function unidad()
    {
        return $this->belongsTo(ProductoUnidad::class, 'unidad_id', 'prod_unidad_id');
    }

    public function getCostoEstimadoAttribute()
    {
        if ($this->cantidad_base <= 0) {
            return 0;
        }

        return $this->calcularCostoLote([]) / (float) $this->cantidad_base;
    }

    public function getCostoBaseEstimadoAttribute(): float
    {
        $factorUnidad = 1;
        if ($this->unidad_id) {
            $unidad = ProductoUnidad::find($this->unidad_id);
            if ($unidad) {
                $factorUnidad = (float) $unidad->factor_conversion ?: 1;
            }
        }

        $baseProducida = (float) $this->cantidad_base * $factorUnidad;

        return $baseProducida > 0 ? $this->calcularCostoLote([]) / $baseProducida : 0;
    }

    public function calcularCostoLote(array $visitados = []): float
    {
        if (in_array((int) $this->producto_id, $visitados, true)) {
            return 0;
        }
        $visitados[] = (int) $this->producto_id;

        $total = 0;
        foreach ($this->detalles as $detalle) {
            $insumo = $detalle->insumo;
            $unidad = $detalle->unidad;
            if (! $insumo) {
                continue;
            }

            $factorUnidad = $unidad ? ((float) $unidad->factor_conversion ?: 1) : 1;
            $cantidadBase = (float) $detalle->cantidad * $factorUnidad;
            $costoBase = $this->costoBaseInsumo($insumo, $visitados);

            $total += $cantidadBase * $costoBase;
        }

        return $total;
    }

    private function costoBaseInsumo(Producto $insumo, array $visitados): float
    {
        if ((int) $insumo->prod_es_preparacion === 1 && ! in_array((int) $insumo->prod_id, $visitados, true)) {
            $recetaInsumo = Receta::where('producto_id', $insumo->prod_id)
                ->where('activa', 1)
                ->with(['detalles.insumo', 'detalles.unidad'])
                ->first();

            if ($recetaInsumo && (float) $recetaInsumo->cantidad_base > 0) {
                $factorUnidad = 1;
                if ($recetaInsumo->unidad_id) {
                    $unidadReceta = ProductoUnidad::find($recetaInsumo->unidad_id);
                    if ($unidadReceta) {
                        $factorUnidad = (float) $unidadReceta->factor_conversion ?: 1;
                    }
                }
                $baseProducida = (float) $recetaInsumo->cantidad_base * $factorUnidad;
                if ($baseProducida > 0) {
                    $costo = $recetaInsumo->calcularCostoLote($visitados) / $baseProducida;
                    if ($costo > 0) {
                        return $costo;
                    }
                }
            }
        }

        return $this->costoBaseAlmacenado($insumo->prod_id);
    }

    private function costoBaseAlmacenado(int $prodId): float
    {
        $unidades = ProductoUnidad::where('prod_id', $prodId)->get();
        if ($unidades->isEmpty()) {
            return 0;
        }

        $base = $unidades->first(function ($u) {
            return abs((float) $u->factor_conversion - 1) < 0.00001;
        }) ?? $unidades->sortBy('factor_conversion')->first();

        $factor = (float) $base->factor_conversion ?: 1;

        return (float) $base->costo / $factor;
    }
}
