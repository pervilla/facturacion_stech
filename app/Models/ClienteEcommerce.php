<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class ClienteEcommerce extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'clientes_ecommerce';

    protected $fillable = [
        'nombre',
        'apellidos',
        'email',
        'password',
        'telefono',
        'dni',
        'fecha_nacimiento',
        'genero',
        'activo'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'fecha_nacimiento' => 'date',
        'ultimo_acceso' => 'datetime',
        'activo' => 'boolean'
    ];

    /**
     * Relaciones
     */
    public function direcciones()
    {
        return $this->hasMany(DireccionCliente::class, 'cliente_id');
    }

    public function direccionPredeterminada()
    {
        return $this->hasOne(DireccionCliente::class, 'cliente_id')->where('predeterminada', true);
    }

    public function pedidos()
    {
        return $this->hasMany(Pedido::class, 'cliente_id');
    }

    public function carrito()
    {
        return $this->hasMany(Carrito::class, 'cliente_id');
    }

    public function favoritos()
    {
        return $this->hasMany(Favorito::class, 'cliente_id');
    }

    /**
     * Atributos calculados
     */
    public function getNombreCompletoAttribute()
    {
        return $this->nombre . ' ' . $this->apellidos;
    }

    public function getTotalPedidosAttribute()
    {
        return $this->pedidos()->count();
    }

    public function getTotalComprasAttribute()
    {
        return $this->pedidos()->where('estado', 'entregado')->sum('total');
    }

    public function getItemsEnCarritoAttribute()
    {
        return $this->carrito()->sum('cantidad');
    }

    public function getTotalCarritoAttribute()
    {
        return $this->carrito()->with('productoEcommerce.producto')->get()->sum(function ($item) {
            return $item->cantidad * $item->productoEcommerce->precio_final;
        });
    }

    /**
     * Scopes
     */
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Métodos de utilidad
     */
    public function agregarAlCarrito($productoEcommerceId, $cantidad = 1)
    {
        $item = $this->carrito()->where('producto_ecommerce_id', $productoEcommerceId)->first();
        
        if ($item) {
            $item->cantidad += $cantidad;
            $item->save();
        } else {
            $this->carrito()->create([
                'producto_ecommerce_id' => $productoEcommerceId,
                'cantidad' => $cantidad
            ]);
        }
        
        return $item ?? $this->carrito()->where('producto_ecommerce_id', $productoEcommerceId)->first();
    }

    public function removerDelCarrito($productoEcommerceId)
    {
        return $this->carrito()->where('producto_ecommerce_id', $productoEcommerceId)->delete();
    }

    public function vaciarCarrito()
    {
        return $this->carrito()->delete();
    }

    public function agregarAFavoritos($productoEcommerceId)
    {
        return $this->favoritos()->firstOrCreate([
            'producto_ecommerce_id' => $productoEcommerceId
        ]);
    }

    public function removerDeFavoritos($productoEcommerceId)
    {
        return $this->favoritos()->where('producto_ecommerce_id', $productoEcommerceId)->delete();
    }

    /**
     * Actualizar último acceso
     */
    public function actualizarUltimoAcceso()
    {
        $this->ultimo_acceso = now();
        $this->save();
    }
}
