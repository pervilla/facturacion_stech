<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Medida
 * 
 * @property int $medida_id
 * @property string $medida_codigo_unidad
 * @property string|null $medida_nombre
 * @property int $medida_activo
 *
 * @package App\Models
 * @property string $nombre Nombre de la unidad de medida
 * @property string|null $icono Icono de Font Awesome
 */
class Medida extends Model
{
	protected $table = 'medida';
	protected $primaryKey = 'medida_id';
	public $timestamps = false;
	protected $appends = ['icono'];
	protected $casts = [
		'medida_activo' => 'int'
	];

	protected $fillable = [
		'medida_codigo_unidad',
		'medida_nombre',
		'medida_activo'
	];


	// En App\Models\Medida.php
	public function getIconoAttribute($value)
	{
		if ($value) {
			return $value;
		}
		$nombre = strtoupper(trim($this->medida_nombre));
		// Mapeo por defecto si no hay icono en BD
		$mapeo = [
			'CAJA' => 'fa-box',
			'BOTELLAS' => 'fa-bottle-water',
			'UNIDAD (BIENES)' => 'fa-cube',
			'GRAMO' => 'fa-weight-hanging',
			'LITRO' => 'fa-flask',
			'PAQUETE' => 'fa-box-open',
			'METRO' => 'fa-ruler',
			'LATAS' => 'fa fa-database',
			'BOLSA' => 'fa-bag-shopping',

			// Agrega más mapeos según necesites
		];

		return $mapeo[$nombre] ?? 'fa-ruler-combined';
	}

	// Añadir este método a la clase Medida

	public function scopeActive($query)
	{
		return $query->where('medida_activo', 1);
	}
}
