<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Favorito extends Model
{
    use HasFactory;

    protected $fillable = [
        'cliente_id',
        'producto_ecommerce_id'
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
}
