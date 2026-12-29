<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class MovimientoFinanciero extends Model
{
    use HasFactory;

    protected $table = 'movimientos_financieros';

    protected $fillable = [
        'empresa_id',
        'fecha',
        'tipo',
        'categoria_id',
        'subcategoria_id',
        'concepto',
        'monto',
        'comprobante_id',
        'import_fact_id',
        'caja_movimiento_id',
        'proveedor_id',
        'cliente_id',
        'estado_pago',
        'fecha_vencimiento',
        'fecha_pago',
        'metodo_pago',
        'numero_documento',
        'observaciones',
        'archivo_adjunto',
        'monto_pagado',
        'monto_pendiente',
        'usuario_id'
    ];

    protected $casts = [
        'fecha' => 'date',
        'fecha_vencimiento' => 'date',
        'fecha_pago' => 'date',
        'monto' => 'decimal:2',
        'monto_pagado' => 'decimal:2',
        'monto_pendiente' => 'decimal:2'
    ];

    /**
     * Relaciones
     */
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function categoria()
    {
        return $this->belongsTo(CategoriaFinanciera::class, 'categoria_id');
    }

    public function subcategoria()
    {
        return $this->belongsTo(SubcategoriaFinanciera::class, 'subcategoria_id');
    }

    public function comprobante()
    {
        return $this->belongsTo(Comprobante::class, 'comprobante_id');
    }

    public function cliente()
    {
        return $this->belongsTo(EntidadComercial::class, 'cliente_id');
    }

    public function proveedor()
    {
        return $this->belongsTo(EntidadComercial::class, 'proveedor_id');
    }

    // Métodos de conveniencia para obtener la entidad según el tipo
    public function getEntidadAttribute()
    {
        return $this->cliente ?? $this->proveedor;
    }

    public function getEntidadNombreAttribute()
    {
        $entidad = $this->entidad;
        return $entidad ? $entidad->razon_social : null;
    }

    public function getEntidadTipoAttribute()
    {
        $entidad = $this->entidad;
        if (!$entidad) return null;

        if ($entidad->es_cliente && $entidad->es_proveedor) {
            return 'Cliente/Proveedor';
        } elseif ($entidad->es_cliente) {
            return 'Cliente';
        } elseif ($entidad->es_proveedor) {
            return 'Proveedor';
        }
        return 'Entidad';
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * Scopes
     */
    public function scopeIngresos($query)
    {
        return $query->where('tipo', 'ingreso')->where('estado_pago', '!=', 'anulado');
    }

    public function scopeEgresos($query)
    {
        return $query->where('tipo', 'egreso')->where('estado_pago', '!=', 'anulado');
    }

    public function scopePendientes($query)
    {
        return $query->whereIn('estado_pago', ['pendiente', 'parcial']);
    }

    public function scopePagados($query)
    {
        return $query->where('estado_pago', 'pagado');
    }

    public function scopeVencidos($query)
    {
        return $query->whereIn('estado_pago', ['pendiente', 'parcial'])
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', now()->toDateString());
    }

    public function scopePorFecha($query, $fechaInicio, $fechaFin = null)
    {
        if ($fechaFin) {
            return $query->whereBetween('fecha', [$fechaInicio, $fechaFin]);
        }
        return $query->whereDate('fecha', $fechaInicio);
    }

    public function scopeHoy($query)
    {
        return $query->whereDate('fecha', today());
    }

    public function scopeEsteMes($query)
    {
        return $query->whereMonth('fecha', now()->month)
            ->whereYear('fecha', now()->year);
    }

    /**
     * Atributos calculados
     */
    public function getEsVencidoAttribute()
    {
        return $this->estado_pago === 'pendiente' && 
               $this->fecha_vencimiento && 
               $this->fecha_vencimiento->isPast();
    }

    public function getDiasVencimientoAttribute()
    {
        if (!$this->fecha_vencimiento) return null;
        
        return now()->diffInDays($this->fecha_vencimiento, false);
    }

    public function getPorcentajePagadoAttribute()
    {
        if ($this->monto == 0) return 0;
        return ($this->monto_pagado / $this->monto) * 100;
    }

    /**
     * Métodos de utilidad
     */
    public function marcarComoPagado($fechaPago = null, $metodoPago = null)
    {
        $this->update([
            'estado_pago' => 'pagado',
            'fecha_pago' => $fechaPago ?? now(),
            'metodo_pago' => $metodoPago,
            'monto_pagado' => $this->monto,
            'monto_pendiente' => 0
        ]);
    }

    public function registrarPagoParcial($monto, $fechaPago = null, $metodoPago = null)
    {
        $monto = round((float) $monto, 2);
        $pendienteActual = round((float) ($this->monto_pendiente ?? ((float) $this->monto - (float) $this->monto_pagado)), 2);

        if ($monto <= 0) {
            throw new \InvalidArgumentException('El monto del pago debe ser mayor a cero.');
        }
        if ($monto > $pendienteActual + 0.0001) {
            throw new \InvalidArgumentException('El monto del pago supera el saldo pendiente (S/ '.number_format($pendienteActual, 2).').');
        }

        $nuevoMontoPagado = round((float) $this->monto_pagado + $monto, 2);
        $nuevoMontoPendiente = max(0, round((float) $this->monto - $nuevoMontoPagado, 2));

        $this->update([
            'estado_pago' => $nuevoMontoPendiente > 0 ? 'parcial' : 'pagado',
            'fecha_pago' => $fechaPago ?? now(),
            'metodo_pago' => $metodoPago,
            'monto_pagado' => $nuevoMontoPagado,
            'monto_pendiente' => $nuevoMontoPendiente,
        ]);
    }

    /**
     * Boot method para calcular montos pendientes automáticamente
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($movimiento) {
            if ($movimiento->estado_pago === 'pendiente') {
                $movimiento->monto_pendiente = $movimiento->monto;
                $movimiento->monto_pagado = 0;
            } elseif ($movimiento->estado_pago === 'pagado') {
                $movimiento->monto_pagado = $movimiento->monto;
                $movimiento->monto_pendiente = 0;
            }
        });
    }
}
