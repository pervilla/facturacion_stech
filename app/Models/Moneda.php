<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Moneda
 * 
 * @property int $id
 * @property string $moneda
 * @property string $abreviado
 * @property string $abrstandar
 * @property string $simbolo
 * @property string $activo
 *
 * @package App\Models
 */
class Moneda extends Model
{
	protected $table = 'monedas';
	public $incrementing = false;
	public $timestamps = false;

	protected $casts = [
		'id' => 'int'
	];

	protected $fillable = [
		'moneda',
		'abreviado',
		'abrstandar',
		'simbolo',
		'activo'
	];
}
