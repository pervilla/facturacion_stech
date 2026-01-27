<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContAsiento extends Model
{
    protected $table = 'cont_asientos';

    protected $fillable = [
        'empresa_id',
        'fecha',
        'glosa',
        'referencia_tipo',
        'referencia_id',
        'comprobante_id',
        'usuario_id'
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function detalles()
    {
        return $this->hasMany(ContAsientoDetalle::class, 'asiento_id');
    }

    public function comprobante()
    {
        return $this->belongsTo(Comprobante::class, 'comprobante_id');
    }
}
