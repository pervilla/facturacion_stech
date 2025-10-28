<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoServicio extends Model
{
    protected $table = 'tipos_servicio';

    protected $fillable = [
        'nombre',
        'descripcion',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public function unidadesServicio()
    {
        return $this->hasMany(UnidadServicio::class);
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}