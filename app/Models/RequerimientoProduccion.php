<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequerimientoProduccion extends Model
{
    protected $table = 'requerimientos_produccion';

    protected $casts = [
        'cantidad' => 'float',
        'cantidad_atendida' => 'float',
    ];

    protected $fillable = [
        'empresa_id',
        'producto_id',
        'cantidad',
        'cantidad_atendida',
        'almacen_id',
        'usuario_id',
        'estado',
        'origen',
        'orden_produccion_id',
        'observaciones'
    ];

    /**
     * Relaciones
     */
    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id', 'prod_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function almacen()
    {
        return $this->belongsTo(Almacene::class, 'almacen_id', 'alm_id');
    }

    public function ordenProduccion()
    {
        return $this->belongsTo(OrdenProduccion::class, 'orden_produccion_id');
    }

    /**
     * Scopes
     */
    public function scopePendientes($query)
    {
        return $query->where('estado', 'PENDIENTE');
    }

    public function scopeAprobados($query)
    {
        return $query->where('estado', 'APROBADO');
    }
}
