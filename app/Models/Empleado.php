<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Empleado
 * 
 * @property int $id
 * @property string $usuarios
 * @property string|null $contrasena
 * @property string|null $nombre
 * @property string|null $apellido_paterno
 * @property string|null $apellido_materno
 * @property string|null $dni
 * @property string|null $domicilio
 * @property string|null $telefono_fijo
 * @property string|null $telefono_celular_1
 * @property string|null $telefono_celular_2
 * @property string|null $email
 * @property Carbon|null $fecha_nacimiento
 * @property int $tipo_empleado_id
 * @property int|null $tipo_cargo_id
 * @property int $secretaria_recepcion_documentos
 * @property int $categoria_abogado_id
 * @property int|null $tipo_horario_id
 * @property int $empresa_id
 * @property Carbon $fecha_insert
 * @property int|null $empleado_id_insert
 * @property Carbon|null $fecha_update
 * @property int|null $empleado_id_update
 * @property int $empleado_fac
 * @property string|null $activo
 * @property string|null $acceso
 * @property string|null $foto
 * @property string|null $curriculum
 * @property int|null $cookie
 * @property int|null $nueva_contrasena
 * @property int $estado
 *
 * @package App\Models
 */
class Empleado extends Model
{
	protected $table = 'empleados';
	public $timestamps = false;

	protected $casts = [
		'fecha_nacimiento' => 'datetime',
		'tipo_empleado_id' => 'int',
		'tipo_cargo_id' => 'int',
		'secretaria_recepcion_documentos' => 'int',
		'categoria_abogado_id' => 'int',
		'tipo_horario_id' => 'int',
		'empresa_id' => 'int',
		'fecha_insert' => 'datetime',
		'empleado_id_insert' => 'int',
		'fecha_update' => 'datetime',
		'empleado_id_update' => 'int',
		'empleado_fac' => 'int',
		'cookie' => 'int',
		'nueva_contrasena' => 'int',
		'estado' => 'int'
	];

	protected $hidden = [
		'secretaria_recepcion_documentos'
	];

	protected $fillable = [
		'usuarios',
		'contrasena',
		'nombre',
		'apellido_paterno',
		'apellido_materno',
		'dni',
		'domicilio',
		'telefono_fijo',
		'telefono_celular_1',
		'telefono_celular_2',
		'email',
		'fecha_nacimiento',
		'tipo_empleado_id',
		'tipo_cargo_id',
		'secretaria_recepcion_documentos',
		'categoria_abogado_id',
		'tipo_horario_id',
		'empresa_id',
		'fecha_insert',
		'empleado_id_insert',
		'fecha_update',
		'empleado_id_update',
		'empleado_fac',
		'activo',
		'acceso',
		'foto',
		'curriculum',
		'cookie',
		'nueva_contrasena',
		'estado'
	];
}
