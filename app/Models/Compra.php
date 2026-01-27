<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Compra extends Model
{
    use HasFactory;

    protected $table = 'compras';

    protected $fillable = [
        'empresa_id',
        'almacen_id',
        'proveedor_id',
        'fecha',
        'tipo_doc',
        'serie_doc',
        'numero_doc',
        'total',
        'metodo_pago',
        'estado',
        'observaciones',
        'usuario_id'
    ];

    protected $casts = [
        'fecha' => 'date',
        'total' => 'decimal:2',
    ];

    public function detalles()
    {
        return $this->hasMany(CompraDetalle::class, 'compra_id');
    }

    public function proveedor()
    {
        return $this->belongsTo(EntidadComercial::class, 'proveedor_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
