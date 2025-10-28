<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductoUnidad extends Model
{
    use HasFactory;

    protected $table = 'producto_unidades';
    protected $primaryKey = 'prod_unidad_id';
    protected $fillable = ['prod_id', 'medida_id', 'precio','costo', 'factor_conversion'];

    public function medida()
    {
        return $this->belongsTo(Medida::class, 'medida_id');
    }
}
