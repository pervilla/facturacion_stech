<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class TipoCambio
 * 
 * @property int $id
 * @property int $moneda_id
 * @property float|null $tipo_cambio
 * @property Carbon $fecha
 * @property string $activo
 * @property int $eliminado
 *
 * @package App\Models
 */
class TipoCambio extends Model
{
	protected $table = 'tipo_cambio';
	public $timestamps = false;

	protected $casts = [
		'moneda_id' => 'int',
		'tipo_cambio' => 'float',
		'fecha' => 'datetime',
		'eliminado' => 'int'
	];

	protected $fillable = [
		'moneda_id',
		'tipo_cambio',
		'fecha',
		'activo',
		'eliminado'
	];
}
