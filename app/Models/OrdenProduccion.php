<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenProduccion extends Model
{
    protected $table = 'orden_produccion';

    protected $fillable = [
        'fecha',
        'fecha_entrega',
        'responsable_id',
        'almacen_id',
        'almacen_destino_id',
        'traslado_id',
        'estado',
        'observaciones',
        'motivo_anulacion',
        'anulado_por',
        'anulado_at'
    ];

    protected $casts = [
        'anulado_at' => 'datetime',
    ];

    public function detalles()
    {
        return $this->hasMany(OrdenProduccionDetalle::class, 'orden_id');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function almacen()
    {
        return $this->belongsTo(Almacene::class, 'almacen_id', 'alm_id');
    }

    public function almacenDestino()
    {
        return $this->belongsTo(Almacene::class, 'almacen_destino_id', 'alm_id');
    }

    public function traslado()
    {
        return $this->belongsTo(Traslado::class, 'traslado_id');
    }
}
