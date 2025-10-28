<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class CajaMotivo
 * 
 * @property int $id
 * @property string $name
 * @property bool $status
 *
 * @package App\Models
 */
class CajaMotivo extends Model
{
	protected $table = 'caja_motivos';
	public $timestamps = false;

	protected $casts = [
		'status' => 'bool'
	];

	protected $fillable = [
		'name',
		'status'
	];
}
