<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class GrupoCliente extends Model
{
    protected $table = 'grupos_clientes';
    
    protected $fillable = [
        'nombre', 
        'codigo',
        'descripcion',
        'descuento',
        'activo'
    ];
    
    protected $casts = [
        'descuento' => 'decimal:2',
        'activo' => 'boolean'
    ];
    
    /**
     * Scope para filtrar grupos activos
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
    
    public function clientes()
    {
        return $this->hasMany(EntidadComercial::class, 'grupo_cliente_id');
    }
}