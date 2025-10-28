<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetallePedido extends Model
{
    use HasFactory;

    protected $table = 'pedido_detalles';

    protected $fillable = [
        'pedido_id',
        'producto_id',
        'producto_codigo',
        'producto_nombre',
        'producto_descripcion',
        'precio_unitario',
        'cantidad',
        'subtotal'
    ];

    protected $casts = [
        'precio_unitario' => 'decimal:2',
        'cantidad' => 'integer',
        'subtotal' => 'decimal:2'
    ];

    /**
     * Relación con el pedido
     */
    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    /**
     * Relación con el producto e-commerce
     */
    public function producto()
    {
        return $this->belongsTo(ProductoEcommerce::class, 'producto_id');
    }

    /**
     * Obtener el total del detalle
     */
    public function getTotalAttribute()
    {
        return $this->precio_unitario * $this->cantidad;
    }
}
