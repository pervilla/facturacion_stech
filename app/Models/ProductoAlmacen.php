<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Class ProductoAlmacen
 * 
 * @property int|null $prod_id
 * @property int|null $alm_id
 * @property int|null $saldo
 * @property int|null $minimo
 * @property int|null $maximo
 * @property Carbon|null $creation_time
 * @property Carbon|null $modification_time
 * 
 * @property Producto|null $producto
 * @property Almacene|null $almacene
 *
 * @package App\Models
 */
class ProductoAlmacen extends Model
{
	protected $table = 'producto_almacen';
	public $incrementing = false;
	public $timestamps = false;
	protected $primaryKey = null; // Desactivar clave primaria para evitar problemas con claves compuestas

	protected $casts = [
		'prod_id' => 'int',
		'alm_id' => 'int',
		'saldo' => 'float',
		'minimo' => 'float',
		'maximo' => 'float',
		'creation_time' => 'datetime:Y-m-d H:i:s', // Formato MySQL estándar
		'modification_time' => 'datetime:Y-m-d H:i:s'
	];

	protected $fillable = [
		'saldo',
		'minimo',
		'maximo',
		'creation_time',
		'modification_time'
	];

	public function producto()
	{
		return $this->belongsTo(Producto::class, 'prod_id');
	}

	public function almacene()
	{
		return $this->belongsTo(Almacene::class, 'alm_id');
	}

	/**
	 * Buscar o crear registro por clave compuesta
	 */
	public static function findOrCreateByCompositeKey($prodId, $almId, $defaultValues = [])
	{
		$registro = static::where('prod_id', $prodId)
						  ->where('alm_id', $almId)
						  ->first();

		if (!$registro) {
			// Usar DB::table para evitar problemas con clave primaria compuesta
			DB::table('producto_almacen')->insert([
				'prod_id' => (int)$prodId,
				'alm_id' => (int)$almId,
				'saldo' => (int)($defaultValues['saldo'] ?? 0),
				'minimo' => (int)($defaultValues['minimo'] ?? 0),
				'maximo' => (int)($defaultValues['maximo'] ?? 0),
				'creation_time' => now(),
				'modification_time' => now()
			]);

			// Obtener el registro recién creado
			$registro = static::where('prod_id', $prodId)
							  ->where('alm_id', $almId)
							  ->first();
		}

		return $registro;
	}

	/**
	 * Actualizar saldo de manera segura
	 */
    public static function actualizarSaldo($prodId, $almId, $nuevoSaldo)
    {
        $exists = DB::table('producto_almacen')
            ->where('prod_id', (int) $prodId)
            ->where('alm_id', (int) $almId)
            ->exists();

        if ($exists) {
            return DB::table('producto_almacen')
                ->where('prod_id', (int) $prodId)
                ->where('alm_id', (int) $almId)
                ->update([
                    'saldo'             => $nuevoSaldo,
                    'modification_time' => now(),
                ]);
        }

        return DB::table('producto_almacen')->insert([
            'prod_id'           => (int) $prodId,
            'alm_id'            => (int) $almId,
            'saldo'             => $nuevoSaldo,
            'minimo'            => 0,
            'maximo'            => 0,
            'creation_time'     => now(),
            'modification_time' => now(),
        ]);
    }

    public static function incrementarSaldo($prodId, $almId, $cantidad)
    {
        $exists = DB::table('producto_almacen')
            ->where('prod_id', (int) $prodId)
            ->where('alm_id', (int) $almId)
            ->exists();

        if ($exists) {
            return DB::table('producto_almacen')
                ->where('prod_id', (int) $prodId)
                ->where('alm_id', (int) $almId)
                ->update([
                    'saldo'             => DB::raw('saldo + '.(float) $cantidad),
                    'modification_time' => now(),
                ]);
        }

        return DB::table('producto_almacen')->insert([
            'prod_id'           => (int) $prodId,
            'alm_id'            => (int) $almId,
            'saldo'             => $cantidad,
            'minimo'            => 0,
            'maximo'            => 0,
            'creation_time'     => now(),
            'modification_time' => now(),
        ]);
    }

    public static function decrementarSaldo($prodId, $almId, $cantidad)
    {
        $exists = DB::table('producto_almacen')
            ->where('prod_id', (int) $prodId)
            ->where('alm_id', (int) $almId)
            ->exists();

        if ($exists) {
            return DB::table('producto_almacen')
                ->where('prod_id', (int) $prodId)
                ->where('alm_id', (int) $almId)
                ->update([
                    'saldo'             => DB::raw('saldo - '.(float) $cantidad),
                    'modification_time' => now(),
                ]);
        }

        return DB::table('producto_almacen')->insert([
            'prod_id'           => (int) $prodId,
            'alm_id'            => (int) $almId,
            'saldo'             => -$cantidad,
            'minimo'            => 0,
            'maximo'            => 0,
            'creation_time'     => now(),
            'modification_time' => now(),
        ]);
    }
}
