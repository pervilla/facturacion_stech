<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecetaHistorial extends Model
{
    protected $table = 'receta_historial';
    public $timestamps = false;

    protected $fillable = [
        'receta_id',
        'producto_id',
        'version',
        'snapshot',
        'usuario_id',
        'created_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'created_at' => 'datetime',
    ];

    public function receta()
    {
        return $this->belongsTo(Receta::class, 'receta_id');
    }
}
