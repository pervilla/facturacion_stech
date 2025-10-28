<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class CajaMovimiento
 * 
 * @property int $CMV_NRO
 * @property int $CMV_CAJA
 * @property int|null $CMV_TIPO
 * @property int|null $CMV_CODVEN
 * @property string|null $CMV_DESCRIPCION
 * @property float|null $CMV_MONTO
 * @property bool|null $CMV_ESTADO
 *
 * @package App\Models
 */
class CajaMovimiento extends Model
{
	protected $table = 'caja_movimientos';
	protected $primaryKey = 'CMV_NRO';
	public $timestamps = false;

	protected $casts = [
		'CMV_CAJA' => 'int',
		'CMV_TIPO' => 'int',
		'CMV_CODVEN' => 'int',
		'CMV_MONTO' => 'float',
		'CMV_ESTADO' => 'bool'
	];

	protected $fillable = [
		'CMV_CAJA',
		'CMV_TIPO',
		'CMV_CODVEN',
		'CMV_DESCRIPCION',
		'CMV_MONTO',
		'CMV_ESTADO'
	];
}
