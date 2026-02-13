<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CategoriaEcommerce extends Model
{
    use HasFactory;

    protected $table = 'categorias_ecommerce';

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'imagen',
        'color',
        'activo',
        'orden',
        'theme'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    /**
     * Relación con productos
     */
    public function productos()
    {
        return $this->belongsToMany(ProductoEcommerce::class, 'producto_categoria_ecommerce', 'categoria_ecommerce_id', 'producto_ecommerce_id');
    }

    /**
     * Productos activos
     */
    public function productosActivos()
    {
        return $this->productos()->where('productos_ecommerce.activo', true);
    }

    /**
     * Scopes
     */
    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    public function scopePorTema($query, $tema)
    {
        return $query->where('theme', $tema);
    }

    /**
     * Boot method para generar slug
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($categoria) {
            if (empty($categoria->slug)) {
                $categoria->slug = Str::slug($categoria->nombre);
            }
        });

        static::updating(function ($categoria) {
            if (empty($categoria->slug)) {
                $categoria->slug = Str::slug($categoria->nombre);
            }
        });
    }
}
