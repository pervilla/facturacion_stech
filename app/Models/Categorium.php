<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Categorium
 *
 * @property int $cat_id
 * @property string $cat_nombre
 * @property int $cat_estado
 * @property int $cat_funcion
 *
 * @package App\Models
 */
class Categorium extends Model
{
    protected $table = 'categoria';
    protected $primaryKey = 'cat_id';
    public $timestamps = false;

    protected $casts = [
        'cat_estado' => 'int',
        'cat_funcion' => 'int',
        'cat_mostrar_pos' => 'bool',
        'cat_orden' => 'int'
    ];

    protected $fillable = [
        'cat_nombre',
        'cat_estado',
        'cat_funcion',
        'cat_mostrar_pos',
        'cat_orden'
    ];

    /**
     * Scope para filtrar categorías activas
     */
    public function scopeActive($query)
    {
        return $query->where('cat_estado', 1);
    }

    /**
     * Scope para filtrar por función específica
     */
    public function scopeByFunction($query, $function)
    {
        return $query->where('cat_funcion', $function);
    }

    /**
     * Relación con productos
     */
    public function productos()
    {
        return $this->hasMany(Producto::class, 'prod_categoria_id', 'cat_id');
    }

    public function scopeVisiblePos($query)
    {
        return $query->where('cat_mostrar_pos', true);
    }
}