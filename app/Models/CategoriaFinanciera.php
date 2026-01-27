<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategoriaFinanciera extends Model
{
    use HasFactory;

    protected $table = 'categorias_financieras';

    protected $fillable = [
        'nombre',
        'tipo',
        'cont_cuenta_id',
        'tipo_gasto_ref',
        'color',
        'icono',
        'activo',
        'orden'
    ];

    protected $casts = [
        'activo' => 'boolean',
        'orden' => 'integer'
    ];

    /**
     * Relación con subcategorías
     */
    public function subcategorias()
    {
        return $this->hasMany(SubcategoriaFinanciera::class, 'categoria_id')
            ->where('activo', true)
            ->orderBy('orden');
    }

    /**
     * Relación con movimientos financieros
     */
    public function movimientos()
    {
        return $this->hasMany(MovimientoFinanciero::class, 'categoria_id');
    }

    /**
     * Scope para categorías activas
     */
    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Scope para categorías de ingresos
     */
    public function scopeIngresos($query)
    {
        return $query->where('tipo', 'ingreso');
    }

    /**
     * Scope para categorías de egresos
     */
    public function scopeEgresos($query)
    {
        return $query->where('tipo', 'egreso');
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
