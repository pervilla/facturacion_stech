<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenDetalle extends Model
{
    protected $table = 'orden_detalles';

    protected $fillable = [
        'orden_servicio_id',
        'producto_id',
        'unidad_id',
        'cantidad',
        'precio_unitario',
        'costo',
        'descuento',
        'subtotal',
        'observaciones'
    ];

    protected $casts = [
        'precio_unitario' => 'decimal:2',
        'costo' => 'decimal:2',
        'descuento' => 'decimal:2',
        'subtotal' => 'decimal:2'
    ];

    public function ordenServicio()
    {
        return $this->belongsTo(OrdenServicio::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id', 'prod_id');
    }

    public function unidad()
    {
        return $this->belongsTo(\App\Models\Medida::class, 'unidad_id', 'medida_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($detalle) {
            $detalle->subtotal = ($detalle->cantidad * $detalle->precio_unitario) - $detalle->descuento;
        });

        static::saved(function ($detalle) {
            $detalle->ordenServicio->calcularTotal();
        });

        static::deleted(function ($detalle) {
            $detalle->ordenServicio->calcularTotal();
        });
    }
}