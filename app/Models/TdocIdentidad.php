<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class TdocIdentidad
 * 
 * @property int $id
 * @property string|null $codigo
 * @property string|null $tdoc_identidad
 * @property int|null $eliminado
 *
 * @package App\Models
 */
class TdocIdentidad extends Model
{
	protected $table = 'tdoc_identidad';
	public $timestamps = false;

	protected $casts = [
		'eliminado' => 'int'
	];

	protected $fillable = [
		'codigo',
		'tdoc_identidad',
		'eliminado'
	];
}
