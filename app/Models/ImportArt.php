<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportArt extends Model
{
    public $timestamps = false;
    protected $table = 'import_art';
    protected $primaryKey = 'id';
    protected $fillable = [
        'prov_id', 'cod_prod', 'prod_id', 'prod_unidad_id', 'factor', 'estado'
    ];

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'prod_id', 'prod_id');
    }
}