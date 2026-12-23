<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CajaChica extends Model
{
    protected $table = 'caja_chica';

    protected $fillable = [
        'empresa_id',
        'nombre',
        'saldo',
        'estado',
        'responsable_id',
    ];

    public function movimientos()
    {
        return $this->hasMany(CajaChicaMovimiento::class, 'caja_chica_id');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
