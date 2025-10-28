<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenServicio extends Model
{
    protected $table = 'ordenes_servicio';

    protected $fillable = [
        'numero_orden',
        'unidad_servicio_id',
        'cliente_id',
        'estado',
        'fecha_apertura',
        'fecha_cierre',
        'subtotal',
        'descuento',
        'total',
        'observaciones',
        'usuario_apertura',
        'usuario_cierre'
    ];

    protected $casts = [
        'fecha_apertura' => 'datetime',
        'fecha_cierre' => 'datetime',
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'total' => 'decimal:2'
    ];

    public function unidadServicio()
    {
        return $this->belongsTo(UnidadServicio::class);
    }

    public function cliente()
    {
        return $this->belongsTo(EntidadComercial::class, 'cliente_id');
    }

    public function detalles()
    {
        return $this->hasMany(OrdenDetalle::class);
    }

    public function usuarioApertura()
    {
        return $this->belongsTo(User::class, 'usuario_apertura');
    }

    public function usuarioCierre()
    {
        return $this->belongsTo(User::class, 'usuario_cierre');
    }

    public function scopeAbiertas($query)
    {
        return $query->where('estado', 'abierta');
    }

    public function calcularTotal()
    {
        $subtotal = $this->detalles->sum('subtotal');
        $this->update([
            'subtotal' => $subtotal,
            'total' => $subtotal - $this->descuento
        ]);
    }

    public static function generarNumeroOrden()
    {
        $ultimo = self::latest('id')->first();
        $numero = $ultimo ? $ultimo->id + 1 : 1;
        return 'ORD-' . str_pad($numero, 6, '0', STR_PAD_LEFT);
    }
}