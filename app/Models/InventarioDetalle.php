<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventarioDetalle extends Model
{
    use HasFactory;

    protected $fillable = [
        'inventario_id',
        'prod_id',
        'producto_codigo',
        'producto_nombre',
        'stock_sistema',
        'stock_fisico',
        'diferencia',
        'costo_unitario',
        'valor_diferencia',
        'estado',
        'observaciones',
        'fecha_conteo',
        'usuario_conteo_id'
    ];

    protected $casts = [
        'stock_sistema' => 'integer',
        'stock_fisico' => 'integer',
        'diferencia' => 'integer',
        'costo_unitario' => 'decimal:4',
        'valor_diferencia' => 'decimal:2',
        'fecha_conteo' => 'datetime'
    ];

    /**
     * Relación con el inventario
     */
    public function inventario()
    {
        return $this->belongsTo(Inventario::class);
    }

    /**
     * Relación con el producto
     */
    public function producto()
    {
        return $this->belongsTo(Producto::class, 'prod_id', 'prod_id');
    }

    /**
     * Relación con el usuario que realizó el conteo
     */
    public function usuarioConteo()
    {
        return $this->belongsTo(User::class, 'usuario_conteo_id');
    }

    /**
     * Verificar si hay diferencia
     */
    public function getTieneDiferenciaAttribute()
    {
        return $this->diferencia != 0;
    }

    /**
     * Obtener tipo de diferencia
     */
    public function getTipoDiferenciaAttribute()
    {
        if ($this->diferencia > 0) {
            return 'sobrante';
        } elseif ($this->diferencia < 0) {
            return 'faltante';
        }
        return 'exacto';
    }

    /**
     * Obtener diferencia absoluta
     */
    public function getDiferenciaAbsolutaAttribute()
    {
        return abs($this->diferencia);
    }

    /**
     * Obtener porcentaje de diferencia
     */
    public function getPorcentajeDiferenciaAttribute()
    {
        if ($this->stock_sistema == 0) {
            return $this->stock_fisico > 0 ? 100 : 0;
        }
        return round(($this->diferencia / $this->stock_sistema) * 100, 2);
    }

    /**
     * Scopes
     */
    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }

    public function scopeContados($query)
    {
        return $query->where('estado', 'contado');
    }

    public function scopeConDiferencias($query)
    {
        return $query->where('diferencia', '!=', 0);
    }

    public function scopeSobrantes($query)
    {
        return $query->where('diferencia', '>', 0);
    }

    public function scopeFaltantes($query)
    {
        return $query->where('diferencia', '<', 0);
    }

    /**
     * Registrar conteo
     */
    public function registrarConteo($stockFisico, $usuarioId, $observaciones = null)
    {
        $this->stock_fisico = $stockFisico;
        $this->diferencia = $stockFisico - $this->stock_sistema;
        $this->valor_diferencia = $this->diferencia * $this->costo_unitario;
        $this->estado = 'contado';
        $this->fecha_conteo = now();
        $this->usuario_conteo_id = $usuarioId;
        
        if ($observaciones) {
            $this->observaciones = $observaciones;
        }
        
        $this->save();
        
        // Actualizar contadores del inventario padre
        $this->inventario->actualizarContadores();
    }

    /**
     * Corregir conteo
     */
    public function corregirConteo($nuevoStockFisico, $usuarioId, $observaciones = null)
    {
        $observacionAnterior = $this->observaciones;
        $stockAnterior = $this->stock_fisico;
        
        $this->registrarConteo($nuevoStockFisico, $usuarioId, $observaciones);
        
        // Agregar nota de corrección
        $notaCorreccion = "Corrección: Stock anterior {$stockAnterior} → {$nuevoStockFisico}";
        if ($observacionAnterior) {
            $this->observaciones = $observacionAnterior . "\n" . $notaCorreccion;
        } else {
            $this->observaciones = $notaCorreccion;
        }
        
        if ($observaciones) {
            $this->observaciones .= "\nNueva observación: " . $observaciones;
        }
        
        $this->save();
    }

    /**
     * Marcar como revisado
     */
    public function marcarRevisado()
    {
        $this->estado = 'revisado';
        $this->save();
    }
}
