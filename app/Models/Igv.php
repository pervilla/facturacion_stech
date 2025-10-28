<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Igv
 * 
 * @property int $id
 * @property float|null $valor
 * @property Carbon|null $fecha
 * @property string|null $activo
 *
 * @package App\Models
 */
class Igv extends Model
{
	protected $table = 'igv';
	public $timestamps = false;

	protected $casts = [
		'valor' => 'float',
		'fecha' => 'datetime'
	];

	protected $fillable = [
		'valor',
		'fecha',
		'activo'
	];
}
