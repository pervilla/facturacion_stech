<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrasladoDetalle extends Model
{
    protected $table = 'traslado_detalles';

    protected $fillable = [
        'traslado_id',
        'producto_id',
        'unidad_id',
        'cantidad'
    ];

    public function traslado()
    {
        return $this->belongsTo(Traslado::class, 'traslado_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id', 'prod_id');
    }

    public function unidad()
    {
        return $this->belongsTo(ProductoUnidad::class, 'unidad_id', 'prod_unidad_id');
    }
}
