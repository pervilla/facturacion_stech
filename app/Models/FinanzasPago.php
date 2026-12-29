<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanzasPago extends Model
{
    protected $table = 'finanzas_pagos';

    protected $fillable = [
        'empresa_id',
        'comprobante_id',
        'tipo',
        'monto',
        'fecha',
        'metodo_pago',
        'observacion',
        'usuario_id',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'fecha' => 'date',
    ];

    public function comprobante()
    {
        return $this->belongsTo(Comprobante::class, 'comprobante_id');
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
