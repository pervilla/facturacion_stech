<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Producto
 *
 * @property int $prod_id
 * @property string $prod_codigo
 * @property string $prod_nombre
 * @property int $prod_categoria_id
 * @property int|null $prod_stock
 * @property int $prod_cantidad_minima
 * @property int $prod_estado
 * @property int $prod_es_insumo
 * @property int $prod_venta_rapida
 * @property-read \App\Models\Producto $unidades
 */
class Producto extends Model
{
    protected $table = 'productos';

    protected $primaryKey = 'prod_id';

    protected $dates = ['created_at', 'updated_at']; // Para Laravel < 8

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'prod_stock' => 'int',
        'prod_cantidad_minima' => 'int',
        'prod_estado' => 'int',
        'prod_categoria_id' => 'int',
        'prod_padre_id' => 'int',
        'prod_orden' => 'int',
        'prod_es_preparacion' => 'int',
        'prod_maneja_stock' => 'int',
        'prod_rendimiento' => 'float',
    ];

    protected $fillable = [
        'prod_codigo',
        'prod_nombre',
        'prod_stock',
        'prod_cantidad_minima',
        'prod_estado',
        'prod_categoria_id',
        'prod_padre_id',
        'prod_presentacion',
        'prod_orden',
        'prod_es_insumo',
        'prod_es_preparacion',
        'prod_maneja_stock',
        'prod_rendimiento',
        'prod_venta_rapida',
        'created_at',
        'updated_at',
    ];

    public function importArts()
    {
        return $this->hasMany(ImportArt::class, 'art_key', 'prod_id');
    }

    public function importFactDets()
    {
        return $this->hasMany(ImportFactDet::class, 'art_key', 'prod_id');
    }

    // Relación con las unidades de medida
    public function unidades()
    {
        return $this->hasMany(ProductoUnidad::class, 'prod_id', 'prod_id')
            ->with('medida')
            ->orderBy('factor_conversion');
    }

    // Relación con el stock en almacenes
    public function productoAlmacen()
    {
        return $this->hasMany(ProductoAlmacen::class, 'prod_id');
    }

    public function categoria()
    {
        return $this->belongsTo(Categorium::class, 'prod_categoria_id', 'cat_id');
    }

    public function padre()
    {
        return $this->belongsTo(Producto::class, 'prod_padre_id', 'prod_id');
    }

    public function variantes()
    {
        return $this->hasMany(Producto::class, 'prod_padre_id', 'prod_id')
            ->orderBy('prod_orden')
            ->orderBy('prod_nombre');
    }

    public function scopeModelos($query)
    {
        return $query->whereNull('prod_padre_id');
    }

    // Añadir estos métodos a la clase Producto

    public function scopeActive($query)
    {
        return $query->where('prod_estado', 1);
    }

    public function scopeInsumos($query)
    {
        return $query->where('prod_es_insumo', 1);
    }

    public function scopePreparaciones($query)
    {
        return $query->where('prod_es_preparacion', 1);
    }

    public function scopeProducibles($query)
    {
        return $query->where(function ($q) {
            $q->where('prod_es_insumo', 0)->orWhere('prod_es_preparacion', 1);
        });
    }

    public function esPreparacion(): bool
    {
        return (int) $this->prod_es_preparacion === 1;
    }

    public function esProducible(): bool
    {
        return (int) $this->prod_es_insumo === 0 || $this->esPreparacion();
    }

    public function unidadPrincipal(): ?ProductoUnidad
    {
        $unidades = $this->relationLoaded('unidades') ? $this->unidades : $this->unidades()->get();
        if ($unidades->isEmpty()) {
            return null;
        }

        $unidadNiu = $unidades
            ->filter(fn ($u) => $u->medida && $u->medida->medida_codigo_unidad === 'NIU')
            ->sortByDesc('precio')
            ->first();

        if ($unidadNiu) {
            return $unidadNiu;
        }

        return $unidades->first(fn ($u) => abs((float) $u->factor_conversion - 1) < 0.00001)
            ?? $unidades->sortBy('factor_conversion')->first();
    }

    public function costoBaseEstimado(): float
    {
        if ((int) $this->prod_es_preparacion === 1) {
            $receta = Receta::where('producto_id', $this->prod_id)
                ->where('activa', 1)
                ->with(['detalles.insumo', 'detalles.unidad'])
                ->first();

            if ($receta) {
                return (float) $receta->costo_base_estimado;
            }
        }

        $unidades = ProductoUnidad::where('prod_id', $this->prod_id)->get();
        if ($unidades->isEmpty()) {
            return 0.0;
        }

        $base = $unidades->first(fn ($u) => abs((float) $u->factor_conversion - 1) < 0.00001)
            ?? $unidades->sortBy('factor_conversion')->first();
        $factor = (float) $base->factor_conversion ?: 1;

        return (float) $base->costo / $factor;
    }

    public function scopeVentaRapida($query)
    {
        return $query->where('prod_venta_rapida', 1);
    }

    public function scopeWithLowStock($query)
    {
        return $query->whereColumn('prod_stock', '<=', 'prod_cantidad_minima');
    }

    // Un producto puede tener una receta activa para producirlo
    public function receta()
    {
        return $this->hasOne(Receta::class, 'producto_id', 'prod_id')->where('activa', 1);
    }

    // Un producto puede tener varias versiones de recetas
    public function recetas()
    {
        return $this->hasMany(Receta::class, 'producto_id', 'prod_id');
    }

    // Un producto (insumo) puede estar presente en muchas recetas
    public function usadoEnRecetas()
    {
        return $this->hasMany(RecetaDetalle::class, 'insumo_id', 'prod_id');
    }
}
