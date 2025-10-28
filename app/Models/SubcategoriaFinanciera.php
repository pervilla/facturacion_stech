<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubcategoriaFinanciera extends Model
{
    use HasFactory;

    protected $table = 'subcategorias_financieras';

    protected $fillable = [
        'categoria_id',
        'nombre',
        'activo',
        'orden'
    ];

    protected $casts = [
        'activo' => 'boolean',
        'orden' => 'integer'
    ];

    /**
     * Relación con categoría padre
     */
    public function categoria()
    {
        return $this->belongsTo(CategoriaFinanciera::class, 'categoria_id');
    }

    /**
     * Relación con movimientos financieros
     */
    public function movimientos()
    {
        return $this->hasMany(MovimientoFinanciero::class, 'subcategoria_id');
    }

    /**
     * Scope para subcategorías activas
     */
    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Obtener total de movimientos por período
     */
    public function getTotalPorPeriodo($fechaInicio, $fechaFin)
    {
        return $this->movimientos()
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->sum('monto');
    }
}
