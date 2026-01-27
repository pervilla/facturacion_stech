<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenProduccionDetalle extends Model
{
    protected $table = 'orden_produccion_detalles';

    protected $fillable = [
        'orden_id',
        'producto_id',
        'receta_id',
        'cantidad_programada',
        'cantidad_producida', // Real produced
        'costo_unitario'
    ];

    public function orden()
    {
        return $this->belongsTo(OrdenProduccion::class, 'orden_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id', 'prod_id');
    }

    public function receta()
    {
        return $this->belongsTo(Receta::class, 'receta_id');
    }
}
