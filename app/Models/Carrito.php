<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Carrito extends Model
{
    use HasFactory;

    protected $table = 'carrito';

    protected $fillable = [
        'cliente_id',
        'producto_ecommerce_id',
        'cantidad'
    ];

    /**
     * Relaciones
     */
    public function cliente()
    {
        return $this->belongsTo(ClienteEcommerce::class, 'cliente_id');
    }

    public function productoEcommerce()
    {
        return $this->belongsTo(ProductoEcommerce::class, 'producto_ecommerce_id');
    }

    /**
     * Atributos calculados
     */
    public function getSubtotalAttribute()
    {
        return $this->cantidad * $this->productoEcommerce->precio_final;
    }
}
