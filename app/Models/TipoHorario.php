<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class TipoHorario
 * 
 * @property int $id
 * @property string|null $titulo
 * @property string|null $descripcion
 * @property Carbon $ingreso
 * @property Carbon $salida
 * @property Carbon|null $ingresoSabado
 * @property Carbon|null $salidaSabado
 * @property Carbon $refrigerio
 * @property int $diasLaborable
 * @property int $notificacion
 * @property int $eliminado
 * @property Carbon $fecha_insert
 * @property int $empleado_id_insert
 * @property Carbon $fecha_update
 * @property int $empleado_id_update
 *
 * @package App\Models
 */
class TipoHorario extends Model
{
	protected $table = 'tipo_horarios';
	public $incrementing = false;
	public $timestamps = false;

	protected $casts = [
		'id' => 'int',
		'ingreso' => 'datetime',
		'salida' => 'datetime',
		'ingresoSabado' => 'datetime',
		'salidaSabado' => 'datetime',
		'refrigerio' => 'datetime',
		'diasLaborable' => 'int',
		'notificacion' => 'int',
		'eliminado' => 'int',
		'fecha_insert' => 'datetime',
		'empleado_id_insert' => 'int',
		'fecha_update' => 'datetime',
		'empleado_id_update' => 'int'
	];

	protected $fillable = [
		'id',
		'titulo',
		'descripcion',
		'ingreso',
		'salida',
		'ingresoSabado',
		'salidaSabado',
		'refrigerio',
		'diasLaborable',
		'notificacion',
		'eliminado',
		'fecha_insert',
		'empleado_id_insert',
		'fecha_update',
		'empleado_id_update'
	];
}
