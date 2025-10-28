<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class GuiaMotivosTraslado
 * 
 * @property int $id
 * @property string $descripcion
 *
 * @package App\Models
 */
class GuiaMotivosTraslado extends Model
{
	protected $table = 'guia_motivos_traslado';
	public $incrementing = false;
	public $timestamps = false;

	protected $casts = [
		'id' => 'int'
	];

	protected $fillable = [
		'descripcion'
	];
}
