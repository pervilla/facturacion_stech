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
        'estado',
        'observaciones'
    ];

    public function detalles()
    {
        return $this->hasMany(OrdenProduccionDetalle::class, 'orden_id');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }
}
