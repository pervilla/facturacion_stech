<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DireccionCliente extends Model
{
    use HasFactory;

    protected $table = 'direcciones_clientes';

    protected $fillable = [
        'cliente_id',
        'alias',
        'direccion',
        'referencia',
        'distrito',
        'provincia',
        'departamento',
        'codigo_postal',
        'predeterminada'
    ];

    protected $casts = [
        'predeterminada' => 'boolean'
    ];

    /**
     * Relaciones
     */
    public function cliente()
    {
        return $this->belongsTo(ClienteEcommerce::class, 'cliente_id');
    }

    /**
     * Atributos calculados
     */
    public function getDireccionCompletaAttribute()
    {
        $direccion = $this->direccion;
        
        if ($this->referencia) {
            $direccion .= ' - ' . $this->referencia;
        }
        
        $direccion .= ', ' . $this->distrito;
        
        if ($this->provincia !== 'Lima') {
            $direccion .= ', ' . $this->provincia;
        }
        
        if ($this->departamento !== 'Lima') {
            $direccion .= ', ' . $this->departamento;
        }
        
        return $direccion;
    }

    /**
     * Boot method
     */
    protected static function boot()
    {
        parent::boot();

        // Asegurar que solo haya una dirección predeterminada por cliente
        static::saving(function ($direccion) {
            if ($direccion->predeterminada) {
                self::where('cliente_id', $direccion->cliente_id)
                    ->where('id', '!=', $direccion->id)
                    ->update(['predeterminada' => false]);
            }
        });
    }
}
