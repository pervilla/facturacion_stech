<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Item
 * 
 * @property int $id
 * @property int $producto_id
 * @property int|null $comprobante_id
 * @property int $unidad_id
 * @property string|null $descripcion
 * @property int|null $cantidad
 * @property int|null $tipo_igv_id
 * @property float $costo
 * @property float $precio_base
 * @property float|null $importe
 * @property float|null $subtotal
 * @property float|null $igv
 * @property float|null $total
 * @property int|null $eliminado
 * @property float $descuento
 *
 * @package App\Models
 * @property-read \App\Models\ProductoUnidad $productoUnidad
 * @property-read \App\Models\ProductoAlmacen $saldo
 *  */
class Item extends Model
{
	use HasFactory;

	protected $table = 'items';
	public $timestamps = false;
	protected $appends = ['saldo'];
	protected $casts = [
		'producto_id' => 'int',
		'comprobante_id' => 'int',
		'unidad_id' => 'int',
		'cantidad' => 'float',
		'rendimiento' => 'float',
		'modo_precio' => 'string',
		'total_pagado' => 'float',
		'tipo_igv_id' => 'int',
		'costo' => 'float',
		'precio_base' => 'float',
		'importe' => 'float',
		'subtotal' => 'float',
		'igv' => 'float',
		'total' => 'float',
		'eliminado' => 'int',
		'descuento' => 'float'
	];

	protected $fillable = [
		'producto_id',
		'comprobante_id',
		'unidad_id',
		'descripcion',
		'cantidad',
		'rendimiento',
		'modo_precio',
		'total_pagado',
		'tipo_igv_id',
		'costo',
		'precio_base',
		'importe',
		'subtotal',
		'igv',
		'total',
		'eliminado',
		'descuento'
	];
	public function productoUnidad()
	{
		return $this->belongsTo(ProductoUnidad::class, 'unidad_id', 'medida_id')
			->where('prod_id', $this->producto_id);
	}

	public function producto()
	{
		return $this->belongsTo(Producto::class, 'producto_id', 'prod_id');
	}

	public function unidad()
	{
		return $this->belongsTo(ProductoUnidad::class, 'unidad_id', 'prod_unidad_id');
	}

	public function getSaldoAttribute()
	{
		if (array_key_exists('saldo', $this->attributes)) {
			return $this->attributes['saldo'];
		}
		$almacenId = session('almacen');

		if (!$almacenId) {
			return 0;
		}
		$productoAlmacen = ProductoAlmacen::where('prod_id', $this->producto_id)
			->where('alm_id', $almacenId)
			->first();
		return $productoAlmacen ? $productoAlmacen->saldo : 0;
	}

	public function comprobante()
	{
		return $this->belongsTo(Comprobante::class);
	}
}
