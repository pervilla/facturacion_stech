<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Traslado extends Model
{
    protected $table = 'traslados';

    protected $fillable = [
        'fecha',
        'almacen_origen_id',
        'almacen_destino_id',
        'estado',
        'usuario_id',
        'observaciones'
    ];

    public function origen()
    {
        return $this->belongsTo(Almacene::class, 'almacen_origen_id', 'alm_id');
    }

    public function destino()
    {
        return $this->belongsTo(Almacen_destino_id::class, 'almacen_destino_id', 'alm_id');
    }

    // Fix: destino relationship was wrong in thought
    public function destino_almacen()
    {
        return $this->belongsTo(Almacene::class, 'almacen_destino_id', 'alm_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function detalles()
    {
        return $this->hasMany(TrasladoDetalle::class, 'traslado_id');
    }
}
