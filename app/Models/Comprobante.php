<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Comprobante
 * 
 * @property int $id
 * @property int $alm_id
 * @property int|null $caj_nro
 * @property int|null $cliente_id
 * @property string|null $direccion_cliente
 * @property int|null $tipo_documento_id
 * @property string|null $serie
 * @property int|null $numero
 * @property Carbon|null $fecha_de_emision
 * @property Carbon|null $fecha_de_baja
 * @property int|null $moneda_id
 * @property float|null $tipo_de_cambio
 * @property Carbon|null $fecha_de_vencimiento
 * @property bool|null $operacion_gratuita
 * @property bool|null $operacion_cancelada
 * @property bool|null $detraccion
 * @property int|null $elemento_adicional_id
 * @property float|null $porcentaje_de_detraccion
 * @property float|null $total_detraccion
 * @property float $descuento_global
 * @property float $total_exonerada
 * @property float $total_inafecta
 * @property float $total_gravada
 * @property float $total_igv
 * @property float $total_gratuita
 * @property float $total_otros_cargos
 * @property float $total_descuentos
 * @property float $total_a_pagar
 * @property string|null $observaciones
 * @property int|null $empresa_id
 * @property int|null $tipo_pago_id
 * @property int|null $numero_tarjeta
 * @property int|null $tipo_nota_id
 * @property string|null $tipo_nota_codigo
 * @property int|null $com_adjunto_id
 * @property int|null $ace_sunat
 * @property int|null $cod_sunat
 * @property string|null $des_sunat
 * @property string|null $ticket
 * @property int|null $enviado_sunat
 * @property int|null $estado_sunat
 * @property int|null $estado_sire
 * @property int|null $enviado_cliente
 * @property int|null $enviado_equipo
 * @property int|null $anulado
 * @property int $eliminado
 * @property int $empleado_insert
 * @property Carbon $fecha_insert
 * @property Carbon|null $fecha_delete
 * @property int $comprobante_anticipo
 * @property int $comprobante_anticipo_usado
 * @property string|null $numero_pedido
 * @property string|null $orden_compra
 * @property string|null $numero_guia_remision
 * @property string|null $notas
 * @property string $condicion_venta
 * @property int $incluye_igv
 *
 * @package App\Models
 * @property-read \App\Models\EntidadComercial $entidadComercial
 * @property-read \App\Models\EntidadComercial $cliente
 * @property-read \App\Models\Almacene $almacen
 * @property-read \App\Models\TipoDocumento $tipoDocumento
 * 
 */
class Comprobante extends Model
{
	use HasFactory;

	protected $table = 'comprobantes';
	public $timestamps = false;

	protected $casts = [
		'alm_id' => 'int',
		'caj_nro' => 'int',
		'cliente_id' => 'int',
		'tipo_documento_id' => 'int',
		'numero' => 'int',
		'fecha_de_emision' => 'datetime',
		'fecha_de_baja' => 'datetime',
		'moneda_id' => 'int',
		'tipo_de_cambio' => 'float',
		'fecha_de_vencimiento' => 'datetime',
		'operacion_gratuita' => 'bool',
		'operacion_cancelada' => 'bool',
		'detraccion' => 'bool',
		'elemento_adicional_id' => 'int',
		'porcentaje_de_detraccion' => 'float',
		'total_detraccion' => 'float',
		'descuento_global' => 'float',
		'total_exonerada' => 'float',
		'total_inafecta' => 'float',
		'total_gravada' => 'float',
		'total_igv' => 'float',
		'total_gratuita' => 'float',
		'total_otros_cargos' => 'float',
		'total_descuentos' => 'float',
		'total_a_pagar' => 'float',
		'empresa_id' => 'int',
		'tipo_pago_id' => 'int',
		'numero_tarjeta' => 'int',
		'tipo_nota_id' => 'int',
		'com_adjunto_id' => 'int',
		'ace_sunat' => 'int',
		'cod_sunat' => 'int',
		'enviado_sunat' => 'int',
		'estado_sunat' => 'int',
		'estado_sire' => 'int',
		'enviado_cliente' => 'int',
		'enviado_equipo' => 'int',
		'anulado' => 'int',
		'eliminado' => 'int',
		'empleado_insert' => 'int',
		'fecha_insert' => 'datetime',
		'fecha_delete' => 'datetime',
		'comprobante_anticipo' => 'int',
		'comprobante_anticipo_usado' => 'int',
		'incluye_igv' => 'int'
	];

	protected $fillable = [
		'alm_id',
		'caj_nro',
		'cliente_id',
		'direccion_cliente',
		'tipo_documento_id',
		'serie',
		'numero',
		'fecha_de_emision',
		'fecha_de_baja',
		'moneda_id',
		'tipo_de_cambio',
		'fecha_de_vencimiento',
		'operacion_gratuita',
		'operacion_cancelada',
		'detraccion',
		'elemento_adicional_id',
		'porcentaje_de_detraccion',
		'total_detraccion',
		'descuento_global',
		'total_exonerada',
		'total_inafecta',
		'total_gravada',
		'total_igv',
		'total_gratuita',
		'total_otros_cargos',
		'total_descuentos',
		'total_a_pagar',
		'observaciones',
		'origen_compra',
		'soporte_compra',
		'evidencia_compra',
		'empresa_id',
		'tipo_pago_id',
		'numero_tarjeta',
		'tipo_nota_id',
		'tipo_nota_codigo',
		'com_adjunto_id',
		'ace_sunat',
		'cod_sunat',
		'des_sunat',
		'ticket',
		'enviado_sunat',
		'estado_sunat',
		'estado_sire',
		'enviado_cliente',
		'enviado_equipo',
		'anulado',
		'eliminado',
		'empleado_insert',
		'fecha_insert',
		'fecha_delete',
		'comprobante_anticipo',
		'comprobante_anticipo_usado',
		'numero_pedido',
		'orden_compra',
		'numero_guia_remision',
		'notas',
		'condicion_venta',
		'incluye_igv'
	];

	public function entidadComercial()
	{
		return $this->belongsTo(EntidadComercial::class, 'cliente_id')
			->withDefault([
				'razon_social' => 'CLIENTE GENERICO',
				'ruc' => '00000000',
				'direccion' => 'AV. SIN DIRECCION'
			]);
	}
	public function cliente()
	{
		return $this->belongsTo(EntidadComercial::class, 'cliente_id')->where('es_cliente', true);
	}
	public function tipoDocumento()
	{
		return $this->belongsTo(TipoDocumento::class, 'tipo_documento_id');
	}
	public function almacen()
	{
		return $this->belongsTo(Almacene::class, 'alm_id', 'alm_id');
	}

	public function empresa()
	{
		return $this->belongsTo(Empresa::class, 'empresa_id');
	}

	public function pagos()
	{
		return $this->hasMany(FinanzasPago::class, 'comprobante_id');
	}

	public function items()
	{
		return $this->hasMany(Item::class, 'comprobante_id');
	}

	/**
	 * Ventas reales para Finanzas: facturas, boletas y tickets vigentes.
	 * Excluye traslados y ventas intercompany (son traslados internos valorizados).
	 */
	public function scopeVentasFinancieras($query)
	{
		return $query->whereIn('comprobantes.tipo_documento_id', [1, 3, 100])
			->where('comprobantes.anulado', 0)
			->where('comprobantes.eliminado', 0)
			->where(function ($q) {
				$q->whereNull('comprobantes.condicion_venta')
					->orWhere('comprobantes.condicion_venta', '!=', 'TRASLADO');
			})
			->whereRaw("UPPER(COALESCE(comprobantes.observaciones, '')) NOT LIKE 'VENTA INTER-COMPANY%'");
	}

	/**
	 * Compras reales para Finanzas: facturas y boletas de compra vigentes.
	 */
	public function scopeComprasFinancieras($query)
	{
		return $query->whereIn('comprobantes.tipo_documento_id', [103, 104])
			->where('comprobantes.anulado', 0)
			->where('comprobantes.eliminado', 0);
	}

	public function documentoFormateado(): string
	{
		return trim(($this->serie ?? '').'-'.($this->numero ?? ''), '-');
	}

	public function esAlCredito(): bool
	{
		return strtoupper(trim((string) $this->condicion_venta)) === 'CREDITO';
	}
    public function scopeConEntidadComercial($query)
    {
        return $query->with(['entidadComercial' => function ($q) {
            $q->select('id', 'razon_social', 'ruc', 'direccion');
        }]);
    }

    /**
     * Las ventas intercompany (generadas por traslados entre empresas) ya se
     * registran en finanzas desde TrasladoService; el observer no debe duplicarlas.
     */
    public function esVentaIntercompany(): bool
    {
        return str_starts_with(strtoupper(trim((string) $this->observaciones)), 'VENTA INTER-COMPANY');
    }

    public function origenBadge(): string
    {
        $origen = strtoupper((string) $this->origen_compra);

        if ($origen === 'INFORMAL') {
            return '<span class="badge badge-success">INFORMAL</span>';
        }
        if ($origen === 'SUNAT') {
            return '<span class="badge badge-info">SUNAT</span>';
        }
        if ($origen === 'MANUAL') {
            return '<span class="badge badge-secondary">MANUAL</span>';
        }

        $import = ImportFact::where('nro_guia', $this->serie . '-' . $this->numero)->first();
        if ($import) {
            return '<span class="badge badge-info">SUNAT</span>';
        }
        $traslado = Traslado::where('almacen_destino_id', $this->alm_id)
            ->whereDate('fecha', Carbon::parse($this->fecha_de_emision)->toDateString())
            ->first();
        if ($traslado) {
            return '<span class="badge badge-warning">TRASLADO</span>';
        }
        return '<span class="badge badge-secondary">MANUAL</span>';
    }
}
