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
        'merma_cantidad',
        'merma_costo',
        'costo_unitario'
    ];

    protected $casts = [
        'cantidad_programada' => 'float',
        'cantidad_producida' => 'float',
        'merma_cantidad' => 'float',
        'merma_costo' => 'float',
        'costo_unitario' => 'float',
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
