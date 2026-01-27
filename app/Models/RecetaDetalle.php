<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecetaDetalle extends Model
{
    protected $table = 'receta_detalles';

    protected $fillable = [
        'receta_id',
        'insumo_id',
        'unidad_id',
        'cantidad',
    ];

    public function receta()
    {
        return $this->belongsTo(Receta::class, 'receta_id');
    }

    public function insumo()
    {
        return $this->belongsTo(Producto::class, 'insumo_id', 'prod_id');
    }

    public function unidad()
    {
        return $this->belongsTo(ProductoUnidad::class, 'unidad_id', 'prod_unidad_id');
    }
}
