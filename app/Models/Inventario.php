<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Inventario extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'nombre',
        'alm_id',
        'usuario_id',
        'estado',
        'observaciones',
        'fecha_inicio',
        'fecha_finalizacion',
        'total_productos',
        'productos_contados',
        'valor_diferencia_total'
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_finalizacion' => 'datetime',
        'total_productos' => 'integer',
        'productos_contados' => 'integer',
        'valor_diferencia_total' => 'decimal:2'
    ];

    /**
     * Relación con el almacén
     */
    public function almacen()
    {
        return $this->belongsTo(Almacene::class, 'alm_id', 'alm_id');
    }

    /**
     * Relación con el usuario que creó el inventario
     */
    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * Relación con los detalles del inventario
     */
    public function detalles()
    {
        return $this->hasMany(InventarioDetalle::class);
    }

    /**
     * Detalles pendientes de contar
     */
    public function detallesPendientes()
    {
        return $this->hasMany(InventarioDetalle::class)->where('estado', 'pendiente');
    }

    /**
     * Detalles ya contados
     */
    public function detallesContados()
    {
        return $this->hasMany(InventarioDetalle::class)->where('estado', 'contado');
    }

    /**
     * Detalles con diferencias
     */
    public function detallesConDiferencias()
    {
        return $this->hasMany(InventarioDetalle::class)->where('diferencia', '!=', 0);
    }

    /**
     * Calcular porcentaje de avance
     */
    public function getPorcentajeAvanceAttribute()
    {
        if ($this->total_productos == 0) {
            return 0;
        }
        return round(($this->productos_contados / $this->total_productos) * 100, 2);
    }

    /**
     * Verificar si el inventario está completo
     */
    public function getEstaCompletoAttribute()
    {
        return $this->productos_contados >= $this->total_productos;
    }

    /**
     * Obtener duración del inventario
     */
    public function getDuracionAttribute()
    {
        if (!$this->fecha_finalizacion) {
            return $this->fecha_inicio->diffForHumans();
        }
        return $this->fecha_inicio->diffForHumans($this->fecha_finalizacion, true);
    }

    /**
     * Scopes
     */
    public function scopeEnProceso($query)
    {
        return $query->where('estado', 'en_proceso');
    }

    public function scopeFinalizado($query)
    {
        return $query->where('estado', 'finalizado');
    }

    public function scopeDelAlmacen($query, $almacenId)
    {
        return $query->where('alm_id', $almacenId);
    }

    public function scopeDelUsuario($query, $usuarioId)
    {
        return $query->where('usuario_id', $usuarioId);
    }

    /**
     * Generar código único para el inventario
     */
    public static function generarCodigo()
    {
        $fecha = Carbon::now()->format('Ymd');
        $ultimo = static::where('codigo', 'like', "INV-{$fecha}-%")->count();
        $numero = str_pad($ultimo + 1, 3, '0', STR_PAD_LEFT);
        
        return "INV-{$fecha}-{$numero}";
    }

    /**
     * Actualizar contadores del inventario
     */
    public function actualizarContadores()
    {
        $this->productos_contados = $this->detallesContados()->count();
        $this->valor_diferencia_total = $this->detalles()->sum('valor_diferencia');
        $this->save();
    }

    /**
     * Finalizar inventario
     */
    public function finalizar()
    {
        $this->estado = 'finalizado';
        $this->fecha_finalizacion = now();
        $this->actualizarContadores();
        $this->save();
    }

    /**
     * Cancelar inventario
     */
    public function cancelar($observaciones = null)
    {
        $this->estado = 'cancelado';
        $this->fecha_finalizacion = now();
        if ($observaciones) {
            $this->observaciones = $observaciones;
        }
        $this->save();
    }
}
