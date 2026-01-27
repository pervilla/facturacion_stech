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
    ];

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

    // Calcular costo estimado unitario basado en costo actual de insumos
    public function getCostoEstimadoAttribute()
    {
        $totalCost = 0;
        foreach ($this->detalles as $detalle) {
            // Obtener costo de la unidad configurada en la receta
            $unidad = ProductoUnidad::find($detalle->unidad_id);
            if ($unidad) {
                // Cantidad en receta * Costo de esa unidad específica
                $totalCost += $unidad->costo * $detalle->cantidad;
            }
        }

        // El costo de la receta es el total de insumos / cantidad producida (base)
        return ($this->cantidad_base > 0) ? ($totalCost / $this->cantidad_base) : 0;
    }
}
