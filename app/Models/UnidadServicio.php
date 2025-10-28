<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnidadServicio extends Model
{
    protected $table = 'unidades_servicio';

    protected $fillable = [
        'codigo',
        'nombre',
        'tipo_servicio_id',
        'capacidad',
        'precio_base',
        'estado',
        'descripcion',
        'activo'
    ];

    protected $casts = [
        'precio_base' => 'decimal:2',
        'activo' => 'boolean'
    ];

    public function tipoServicio()
    {
        return $this->belongsTo(TipoServicio::class);
    }

    public function ordenes()
    {
        return $this->hasMany(OrdenServicio::class);
    }

    public function ordenActiva()
    {
        return $this->hasOne(OrdenServicio::class)->where('estado', 'abierta');
    }

    public function scopeDisponibles($query)
    {
        return $query->where('estado', 'disponible')->where('activo', true);
    }

    public function scopeOcupadas($query)
    {
        return $query->where('estado', 'ocupado');
    }

    public function estaDisponible()
    {
        return $this->estado === 'disponible' && $this->activo;
    }
}