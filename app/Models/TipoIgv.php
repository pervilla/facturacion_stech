<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class TipoIgv
 * 
 * @property int $id
 * @property string|null $codigo
 * @property string|null $tipo_igv
 * @property int|null $eliminado
 *
 * @package App\Models
 */
class TipoIgv extends Model
{
	protected $table = 'tipo_igv';
	public $timestamps = false;

	protected $casts = [
		'eliminado' => 'int'
	];

	protected $fillable = [
		'codigo',
		'tipo_igv',
		'eliminado'
	];
}
