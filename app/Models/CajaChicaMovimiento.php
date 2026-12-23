<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CajaChicaMovimiento extends Model
{
    protected $table = 'caja_chica_movimientos';

    protected $fillable = [
        'caja_chica_id',
        'tipo', // INGRESO, EGRESO
        'monto',
        'concepto',
        'evidencia',
        'compra_id',
        'comprobante_id',
        'usuario_id',
    ];

    public function caja()
    {
        return $this->belongsTo(CajaChica::class, 'caja_chica_id');
    }

    public function compra()
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function comprobante()
    {
        return $this->belongsTo(Comprobante::class, 'comprobante_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
