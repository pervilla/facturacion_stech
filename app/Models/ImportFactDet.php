<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property int $id
 * @property int $idfact
 * @property float $total
 * @property float $cantidad
 * @property-read float $factor_import_art Factor de conversión desde ImportArt
 * @property-read string $unidad_proveedor Unidad de medida del proveedor
 */
class ImportFactDet extends Model
{
    protected $table = 'import_fact_det';
    protected $primaryKey = ['id', 'idfact'];
    public $incrementing = false;
    protected $fillable = [
        'id',
        'idfact',
        'cod_prod',
        'des_prod',
        'prod_id',
        'cantidad_ini',
        'cantidad',
        'prod_unidad_id',
        'tipo_unidad_proveedor',
        'precio',
        'total',
        'total_igv',
        'total_sist',
        'igv',
        'percepcion',
        'flete',
        'estado'
    ];
    public $timestamps = false;

    public function getKeyName()
    {
        return 'id'; // Retorna solo el primer componente de la clave compuesta
    }

    // Método nuevo para obtener todas las claves primarias
    public function getKeyNames()
    {
        return ['id', 'idfact'];
    }

    // Sobrescribe setKeysForSaveQuery
    protected function setKeysForSaveQuery($query)
    {
        foreach ($this->getKeyNames() as $key) {
            if (isset($this->$key)) {
                $query->where($key, '=', $this->$key);
            } else {
                throw new \Exception("Missing part of the primary key: $key");
            }
        }
        return $query;
    }

    public function factura()
    {
        return $this->belongsTo(ImportFact::class, 'idfact', 'id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'prod_id', 'prod_id');
    }

    public function productoUnidad()
    {
        return $this->belongsTo(ProductoUnidad::class, 'prod_unidad_id', 'prod_unidad_id');
    }

    public function importArt()
    {
        return $this->hasOne(ImportArt::class, 'cod_prod', 'cod_prod')
            ->where('import_art.prov_id', function ($query) {
                $query->select('prov_id')
                    ->from('import_fact')
                    ->where('import_fact.id', $this->idfact);
            });
    }

    /**
     * Calcula la cantidad en unidad base según el tipo de unidad del proveedor
     * 
     * @return int Cantidad en unidades base (siempre entero)
     */
    public function getCantidadEnUnidadBase(): int
    {
        $tipo = $this->tipo_unidad_proveedor ?? 'U';
        $factor = $this->importArt ? $this->importArt->factor : 1;

        switch ($tipo) {
            case 'P': // Paquete
                // Cantidad en paquetes * factor = unidades
                return (int) round($this->cantidad * $factor);
                
            case 'B': // Bonificación (decimal que representa fracción de paquete)
                // Cantidad_ini decimal * factor = unidades enteras
                return (int) round($this->cantidad_ini * $factor);
                
            case 'U': // Unidad
            default:
                // Ya está en unidades
                return (int) round($this->cantidad);
        }
    }

    /**
     * Calcula el precio por unidad base
     * 
     * @return float Precio por unidad base
     */
    public function getPrecioEnUnidadBase(): float
    {
        $cantidadBase = $this->getCantidadEnUnidadBase();
        
        if ($cantidadBase == 0) {
            return 0.0;
        }

        return round($this->total_sist / $cantidadBase, 4);
    }

    /**
     * Obtiene el factor de conversión desde import_art
     * 
     * @return int Factor de conversión
     */
    public function getFactorConversion(): int
    {
        return $this->importArt ? (int) $this->importArt->factor : 1;
    }
}

