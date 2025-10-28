<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class TipoCliente
 * 
 * @property int $id
 * @property string|null $tipo_cliente
 * @property string $codigo
 * @property string $abr_standar
 * @property string $activo
 *
 * @package App\Models
 */
class TipoCliente extends Model
{
	protected $table = 'tipo_clientes';
	public $timestamps = false;

	protected $fillable = [
		'tipo_cliente',
		'codigo',
		'abr_standar',
		'activo'
	];
}
