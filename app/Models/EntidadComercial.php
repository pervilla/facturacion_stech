<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\TipoCliente;
use App\Models\Empleado;
use App\Models\GrupoCliente;


class EntidadComercial extends Model
{
    use HasFactory;

    protected $table = 'entidades_comerciales';

    protected $fillable = [
        'ruc',
        'razon_social',
        'nombre_comercial',
        'direccion',
        'telefono',
        'email',
        'pagina_web',
        'es_cliente',
        'es_proveedor',
        'tipo_entidad',
        'tipo_cliente_id',
        'empleado_id_responsable',
        'grupo_cliente_id',
        'contacto_comercial',
        'plazo_entrega',
        'estado',
        'eliminado',
        'usuario_creacion_id',
        'usuario_actualizacion_id'
    ];

    protected $casts = [
        'es_cliente' => 'boolean',
        'es_proveedor' => 'boolean',
        'estado' => 'boolean',
        'eliminado' => 'boolean',
        'updated_at' => 'datetime',
        'created_at' => 'datetime'
    ];

    // Relaciones
    public function tipoCliente()
    {
        return $this->belongsTo(TipoCliente::class, 'tipo_cliente_id');
    }

    public function responsable()
    {
        return $this->belongsTo(Empleado::class, 'empleado_id_responsable');
    }

    public function grupo()
    {
        return $this->belongsTo(GrupoCliente::class, 'grupo_cliente_id');
    }
    public function comprobantes()
    {
        return $this->hasMany(Comprobante::class, 'cliente_id');
    }
    // Scopes
    public function scopeClientes($query)
    {
        return $query->where('es_cliente', true);
    }

    public function scopeProveedores($query)
    {
        return $query->where('es_proveedor', true);
    }

    public function scopeActivos($query)
    {
        return $query->where('estado', true);
    }
    public function facturas()
    {
        return $this->hasMany(Comprobante::class, 'cliente_id')
            ->where('tipo_documento_id', 1); 
    }

    public function boletas()
    {
        return $this->hasMany(Comprobante::class, 'cliente_id')
            ->where('tipo_documento_id', 3); 
    }
    public function scopeConComprobantes($query)
{
    return $query->with(['comprobantes' => function($q) {
        $q->select('id', 'cliente_id', 'serie', 'numero', 'fecha_de_emision', 'total_a_pagar');
    }]);
}
}
