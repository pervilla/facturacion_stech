<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class TipoDocumento
 * 
 * @property int $id
 * @property string $codigo
 * @property string|null $tipo_documento
 * @property string $abr
 *  @property int $pos
 *
 * @package App\Models
 */
class TipoDocumento extends Model
{
	protected $table = 'tipo_documentos';
	public $timestamps = false;

	protected $fillable = [
		'codigo',
		'tipo_documento',
		'abr',
		'pos'
	];
}
