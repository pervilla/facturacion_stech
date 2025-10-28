<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SerNum
 * 
 * @property int $id
 * @property int $almacen_id
 * @property int $tipo_documento_id
 * @property int $viene_de
 * @property string|null $serie
 * @property int $eliminado
 * @property Carbon $fecha_insert
 * @property Carbon $fecha_update
 *
 * @package App\Models
 */
class SerNum extends Model
{
	protected $table = 'ser_nums';
	public $timestamps = false;

	protected $casts = [
		'almacen_id' => 'int',
		'tipo_documento_id' => 'int',
		'viene_de' => 'int',
		'eliminado' => 'int',
		'fecha_insert' => 'datetime',
		'fecha_update' => 'datetime'
	];

	protected $fillable = [
		'serie',
		'eliminado',
		'fecha_insert',
		'fecha_update'
	];
}
