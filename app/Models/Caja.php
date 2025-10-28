<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Caja
 * 
 * @property int $CAJ_NRO
 * @property int $CAJ_ALMACEN
 * @property int|null $CAJ_CODVEN
 * @property Carbon|null $CAJ_FECHA
 * @property int|null $CAJ_NUMOPER
 * @property string|null $CAJ_NUMSER
 * @property float|null $CAJ_NUMFAC
 * @property float|null $CAJ_EFECTIVO
 * @property int|null $CAJ_ESTADO
 *
 * @package App\Models
 */
class Caja extends Model
{
	protected $table = 'cajas';
	protected $primaryKey = 'CAJ_NRO';
	public $timestamps = false;

	protected $casts = [
		'CAJ_ALMACEN' => 'int',
		'CAJ_CODVEN' => 'int',
		'CAJ_FECHA' => 'datetime',
		'CAJ_NUMOPER' => 'int',
		'CAJ_NUMFAC' => 'float',
		'CAJ_EFECTIVO' => 'float',
		'CAJ_ESTADO' => 'int'
	];

	protected $fillable = [
		'CAJ_ALMACEN',
		'CAJ_CODVEN',
		'CAJ_FECHA',
		'CAJ_NUMOPER',
		'CAJ_NUMSER',
		'CAJ_NUMFAC',
		'CAJ_EFECTIVO',
		'CAJ_ESTADO'
	];
}
