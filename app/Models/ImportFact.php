<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportFact extends Model
{
    public $timestamps = false; // Deshabilitar timestamps
    protected $table = 'import_fact';
    protected $primaryKey = 'id';
    protected $fillable = [
        'prov_id',
        'empresa_id',
        'ruc',
        'nro_factura',
        'fecha',
        'vencimiento',
        'tot_fact',
        'tot_flet',
        'total',
        'nro_guia',
        'desRazonSocialEmis',
        'codCpe',
        'indEstadoCpe',
        'indProcedencia',
        'numCpeRel',
        'estado'
    ];

    public function detalles()
    {
        return $this->hasMany(ImportFactDet::class, 'idfact', 'id');
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
