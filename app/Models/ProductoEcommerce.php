<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ProductoEcommerce extends Model
{
    use HasFactory;

    protected $table = 'productos_ecommerce';

    protected $fillable = [
        'producto_id',
        'activo',
        'destacado',
        'banner_principal',
        'orden',
        'precio_online',
        'stock_minimo',
        'descripcion_corta',
        'descripcion_larga',
        'imagenes',
        'slug',
        'tags'
    ];

    protected $casts = [
        'activo' => 'boolean',
        'destacado' => 'boolean',
        'banner_principal' => 'boolean',
        'precio_online' => 'decimal:2',
        'imagenes' => 'array',
        'tags' => 'array'
    ];

    /**
     * Relación con el producto original
     */
    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id', 'prod_id');
    }

    /**
     * Relación con categorías e-commerce
     */
    public function categorias()
    {
        return $this->belongsToMany(CategoriaEcommerce::class, 'producto_categoria_ecommerce', 'producto_ecommerce_id', 'categoria_ecommerce_id');
    }

    /**
     * Relación con carrito
     */
    public function carrito()
    {
        return $this->hasMany(Carrito::class);
    }

    /**
     * Relación con favoritos
     */
    public function favoritos()
    {
        return $this->hasMany(Favorito::class);
    }

    /**
     * Scopes
     */
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeDestacados($query)
    {
        return $query->where('destacado', true);
    }

    public function scopeBannerPrincipal($query)
    {
        return $query->where('banner_principal', true);
    }

    public function scopeConStock($query)
    {
        return $query->whereHas('producto', function ($q) {
            $q->where('prod_stock', '>', 0);
        });
    }

    public function scopePorTema($query, $tema)
    {
        return $query->whereHas('categorias', function ($q) use ($tema) {
            $q->where('theme', $tema);
        });
    }

    /**
     * Atributos calculados
     */
    public function getPrecioFinalAttribute()
    {
        // Si tiene precio online específico, usarlo
        return $this->precio_online ?? $this->precio_base;
    }

    public function getStockDisponibleAttribute()
    {
        return $this->producto->prod_stock ?? 0;
    }

    public function getTieneStockAttribute()
    {
        return $this->stock_disponible > $this->stock_minimo;
    }

    public function getImagenPrincipalAttribute()
    {
        $imagenes = $this->imagenes ?? [];
        return !empty($imagenes) ? $imagenes[0] : '/images/productos/default.jpg';
    }

    public function getNombreCompletoAttribute()
    {
        return $this->producto->prod_nombre ?? 'Producto no encontrado';
    }

    public function getCodigoAttribute()
    {
        return $this->producto->prod_codigo ?? '';
    }

    /**
     * Obtener el precio base del producto (desde unidades)
     */
    public function getPrecioBaseAttribute()
    {
        $primeraUnidad = $this->producto->unidades()->first();
        return $primeraUnidad ? $primeraUnidad->precio : 0;
    }

    /**
     * Generar slug automáticamente
     */
    public function generarSlug()
    {
        $nombre = $this->producto->prod_nombre ?? 'producto';
        $slug = Str::slug($nombre);
        
        // Verificar si el slug ya existe
        $contador = 1;
        $slugOriginal = $slug;
        
        while (self::where('slug', $slug)->where('id', '!=', $this->id)->exists()) {
            $slug = $slugOriginal . '-' . $contador;
            $contador++;
        }
        
        $this->slug = $slug;
        return $slug;
    }

    /**
     * Boot method
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($producto) {
            if (empty($producto->slug)) {
                $producto->generarSlug();
            }
        });

        static::updating(function ($producto) {
            if (empty($producto->slug)) {
                $producto->generarSlug();
            }
        });
    }

    /**
     * Verificar si está en favoritos de un cliente
     */
    public function esFavoritoDe($clienteId)
    {
        return $this->favoritos()->where('cliente_id', $clienteId)->exists();
    }

    /**
     * Obtener cantidad en carrito de un cliente
     */
    public function cantidadEnCarritoDe($clienteId)
    {
        $item = $this->carrito()->where('cliente_id', $clienteId)->first();
        return $item ? $item->cantidad : 0;
    }
}
