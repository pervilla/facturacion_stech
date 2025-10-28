<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class AlmacenUser
 * 
 * @property int $id_user
 * @property int $alm_id
 *
 * @package App\Models
 */
class AlmacenUser extends Model
{
	protected $table = 'almacen_user';
	public $incrementing = false;
	public $timestamps = false;

	protected $casts = [
		'id_user' => 'int',
		'alm_id' => 'int'
	];

	protected $fillable = [
		'id_user',
		'alm_id'
	];
}
