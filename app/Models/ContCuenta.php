<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContCuenta extends Model
{
    protected $table = 'cont_cuentas';

    protected $fillable = [
        'codigo',
        'nombre',
        'tipo',
        'naturaleza',
        'permite_movimiento',
        'padre_id'
    ];

    public function padre()
    {
        return $this->belongsTo(ContCuenta::class, 'padre_id');
    }

    public function hijos()
    {
        return $this->hasMany(ContCuenta::class, 'padre_id');
    }

    public function detalles()
    {
        return $this->hasMany(ContAsientoDetalle::class, 'cuenta_id');
    }
}
