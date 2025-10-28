<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero_pedido',
        'cliente_id',
        'estado',
        'cliente_nombre',
        'cliente_email',
        'cliente_telefono',
        'direccion_entrega',
        'distrito_entrega',
        'subtotal',
        'descuento',
        'costo_envio',
        'total',
        'metodo_pago',
        'estado_pago',
        'comprobante_pago',
        'observaciones_pago',
        'fecha_confirmacion',
        'fecha_envio',
        'fecha_entrega',
        'observaciones',
        'observaciones_admin'
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'costo_envio' => 'decimal:2',
        'total' => 'decimal:2',
        'fecha_confirmacion' => 'datetime',
        'fecha_envio' => 'datetime',
        'fecha_entrega' => 'datetime'
    ];

    /**
     * Relaciones
     */
    public function cliente()
    {
        return $this->belongsTo(ClienteEcommerce::class, 'cliente_id');
    }

    public function detalles()
    {
        return $this->hasMany(DetallePedido::class);
    }

    /**
     * Scopes
     */
    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }

    public function scopeConfirmados($query)
    {
        return $query->where('estado', 'confirmado');
    }

    public function scopeEntregados($query)
    {
        return $query->where('estado', 'entregado');
    }

    public function scopePagados($query)
    {
        return $query->where('estado_pago', 'pagado');
    }

    /**
     * Atributos calculados
     */
    public function getEstadoBadgeAttribute()
    {
        $badges = [
            'pendiente' => 'warning',
            'confirmado' => 'info',
            'preparando' => 'primary',
            'enviado' => 'secondary',
            'entregado' => 'success',
            'cancelado' => 'danger'
        ];

        $clase = $badges[$this->estado] ?? 'secondary';
        return "<span class='badge badge-{$clase}'>" . ucfirst($this->estado) . "</span>";
    }

    public function getEstadoPagoBadgeAttribute()
    {
        $badges = [
            'pendiente' => 'warning',
            'pagado' => 'success',
            'rechazado' => 'danger'
        ];

        $clase = $badges[$this->estado_pago] ?? 'secondary';
        return "<span class='badge badge-{$clase}'>" . ucfirst($this->estado_pago) . "</span>";
    }

    public function getTotalItemsAttribute()
    {
        return $this->detalles()->sum('cantidad');
    }

    /**
     * Métodos de estado
     */
    public function confirmar()
    {
        $this->estado = 'confirmado';
        $this->fecha_confirmacion = now();
        $this->save();
        
        // Aquí podrías enviar notificación al cliente
        return $this;
    }

    public function marcarComoPreparando()
    {
        $this->estado = 'preparando';
        $this->save();
        return $this;
    }

    public function marcarComoEnviado()
    {
        $this->estado = 'enviado';
        $this->fecha_envio = now();
        $this->save();
        return $this;
    }

    public function marcarComoEntregado()
    {
        $this->estado = 'entregado';
        $this->fecha_entrega = now();
        $this->save();
        return $this;
    }

    public function cancelar($motivo = null)
    {
        $this->estado = 'cancelado';
        if ($motivo) {
            $this->observaciones_admin = $motivo;
        }
        $this->save();
        return $this;
    }

    public function marcarPagoComoPagado()
    {
        $this->estado_pago = 'pagado';
        $this->save();
        return $this;
    }

    public function marcarPagoComoRechazado($motivo = null)
    {
        $this->estado_pago = 'rechazado';
        if ($motivo) {
            $this->observaciones_pago = $motivo;
        }
        $this->save();
        return $this;
    }

    /**
     * Generar número de pedido
     */
    public static function generarNumeroPedido()
    {
        $fecha = now()->format('Ymd');
        $ultimo = self::where('numero_pedido', 'like', "PED{$fecha}%")->count();
        $siguiente = str_pad($ultimo + 1, 4, '0', STR_PAD_LEFT);
        
        return "PED{$fecha}{$siguiente}";
    }

    /**
     * Boot method
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($pedido) {
            if (empty($pedido->numero_pedido)) {
                $pedido->numero_pedido = self::generarNumeroPedido();
            }
        });
    }
}
