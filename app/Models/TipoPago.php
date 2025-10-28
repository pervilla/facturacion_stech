<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class TipoPago
 * 
 * @property int $id
 * @property string|null $tipo_pago
 * @property string|null $comentario
 * @property int $activo
 *
 * @package App\Models
 */
class TipoPago extends Model
{
	protected $table = 'tipo_pagos';
	public $incrementing = false;
	public $timestamps = false;

	protected $casts = [
		'id' => 'int',
		'activo' => 'int'
	];

	protected $fillable = [
		'id',
		'tipo_pago',
		'comentario',
		'activo'
	];
}
