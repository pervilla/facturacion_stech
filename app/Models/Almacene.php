<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class Almacene
 * 
 * @property int $alm_id
 * @property string|null $alm_nombre
 * @property string|null $alm_direccion
 * @property string|null $alm_encargado
 * @property string|null $alm_telefono
 * @property int|null $alm_principal
 * @property string|null $alm_color
 * @property int|null $alm_estado
 *
 * @package App\Models
 */
class Almacene extends Model
{
	protected $table = 'almacenes';
	protected $primaryKey = 'alm_id';
	public $timestamps = false;

	protected $casts = [
		'alm_principal' => 'int',
		'alm_estado' => 'int',
		'es_taller' => 'int'
	];

	protected $fillable = [
		'empresa_id',
		'alm_nombre',
		'alm_direccion',
		'alm_encargado',
		'alm_telefono',
		'alm_principal',
		'alm_color',
		'alm_estado',
		'es_taller',
		'codigo_establecimiento',
		'ubigeo'
	];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

	public function comprobantes()
	{
		return $this->hasMany(Comprobante::class, 'alm_id', 'alm_id');
	}
    /**
     * Relación con el usuario
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    /**
     * Relaci�n con el almac�n
     */
    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacene::class, 'alm_id', 'alm_id');
    }

    public static function tallerId(?int $empresaId = null): int
    {
        $query = static::query();
        if ($empresaId) {
            $query->where('empresa_id', $empresaId);
        }

        $porFlag = (clone $query)->where('es_taller', 1)->orderBy('alm_id')->value('alm_id');
        if ($porFlag) {
            return (int) $porFlag;
        }

        $configId = config('produccion.almacen_taller_id');
        if ($configId) {
            $existsQuery = static::where('alm_id', (int) $configId);
            if ($empresaId) {
                $existsQuery->where('empresa_id', $empresaId);
            }
            $exists = $existsQuery->value('alm_id');
            if ($exists) {
                return (int) $exists;
            }
        }

        $porNombre = (clone $query)->where('alm_nombre', 'like', '%TALLER%')
            ->orderBy('alm_id')
            ->value('alm_id');

        if ($porNombre) {
            return (int) $porNombre;
        }

        $fallback = (clone $query)->orderBy('alm_id')->value('alm_id')
            ?: session('almacen')
            ?: static::orderBy('alm_id')->value('alm_id');

        return (int) $fallback;
    }
}
