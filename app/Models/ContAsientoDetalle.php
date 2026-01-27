<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContAsientoDetalle extends Model
{
    protected $table = 'cont_asiento_detalles';

    protected $fillable = [
        'asiento_id',
        'cuenta_id',
        'debe',
        'haber',
        'nota'
    ];

    public function asiento()
    {
        return $this->belongsTo(ContAsiento::class, 'asiento_id');
    }

    public function cuenta()
    {
        return $this->belongsTo(ContCuenta::class, 'cuenta_id');
    }
}
