<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class PuntoVentum
 * 
 * @property int $id
 * @property int $alm_id
 * @property string $name
 * @property string $ruta
 *
 * @package App\Models
 */
class PuntoVentum extends Model
{
	protected $table = 'punto_venta';
	public $timestamps = false;

	protected $casts = [
		'alm_id' => 'int'
	];

	protected $fillable = [
		'alm_id',
		'name',
		'ruta'
	];
}
