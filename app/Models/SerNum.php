<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SerNum
 * 
 * @property int $id
 * @property int $almacen_id
 * @property int $tipo_documento_id
 * @property int $viene_de
 * @property string|null $serie
 * @property int $eliminado
 * @property Carbon $fecha_insert
 * @property Carbon $fecha_update
 *
 * @package App\Models
 */
class SerNum extends Model
{
	protected $table = 'ser_nums';
	public $timestamps = false;

	protected $casts = [
		'almacen_id' => 'int',
		'tipo_documento_id' => 'int',
		'viene_de' => 'int',
		'eliminado' => 'int',
		'fecha_insert' => 'datetime',
		'fecha_update' => 'datetime'
	];

	protected $fillable = [
		'almacen_id',
		'tipo_documento_id',
		'serie',
		'viene_de',
		'eliminado',
		'fecha_insert',
		'fecha_update'
	];

	/**
	 * Relación con Almacén
	 */
	public function almacen()
	{
		return $this->belongsTo(Almacene::class, 'almacen_id', 'alm_id');
	}

	/**
	 * Relación con Tipo de Documento
	 */
	public function tipoDocumento()
	{
		return $this->belongsTo(TipoDocumento::class, 'tipo_documento_id');
	}
}
