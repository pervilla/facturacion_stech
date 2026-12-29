<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Empresa
 * 
 * @property int $id
 * @property string|null $empresa
 * @property string|null $nombre_comercial
 * @property string $descripcion1
 * @property string $ruc
 * @property string|null $domicilio_fiscal
 * @property string|null $telefono_fijo
 * @property string|null $telefono_fijo2
 * @property string|null $telefono_movil
 * @property string|null $telefono_movil2
 * @property string|null $foto
 * @property string|null $correo
 * @property string|null $ubigeo
 * @property string|null $departamento
 * @property string|null $provincia
 * @property string|null $distrito
 * @property string|null $urbanizacion
 * @property string|null $codlocal
 * @property string $certificate
 * @property string $user_sunat
 * @property string $pwd_sunat
 * @property string $service
 * @property string|null $activo
 *
 * @package App\Models
 */
class Empresa extends Model
{
	use HasFactory;

	protected $table = 'empresas';
	public $timestamps = false;

	protected $hidden = [
		'pwd_sunat',
		'sunat_client_secret',
		'sunat_gre_client_secret',
		'factiliza_bearer_token',
		'factiliza_password',
	];

	protected $fillable = [
		'empresa',
		'nombre_comercial',
		'descripcion1',
		'ruc',
		'domicilio_fiscal',
		'telefono_fijo',
		'telefono_fijo2',
		'telefono_movil',
		'telefono_movil2',
		'foto',
		'correo',
		'ubigeo',
		'departamento',
		'provincia',
		'distrito',
		'urbanizacion',
		'codlocal',
		'certificate',
		'user_sunat',
		'pwd_sunat',
		'service',
		'activo',
		'igv_porcentaje',
		'transporte_placa',
		'transporte_chofer_tipo_doc',
		'transporte_chofer_doc',
		'transporte_chofer_nombres',
		'transporte_chofer_apellidos',
		'transporte_chofer_licencia',
		'sunat_client_id',
		'sunat_client_secret',
		'sunat_gre_client_id',
		'sunat_gre_client_secret',
		'factiliza_api_url',
		'factiliza_bearer_token',
		'factiliza_usuario',
		'factiliza_password',
		'pos_autorizacion_precio'
	];

    public function almacenes()
    {
        return $this->hasMany(Almacene::class, 'empresa_id');
    }

    /**
     * Credenciales API SUNAT para GRE (Guía de Remisión Electrónica).
     * Si no hay credenciales específicas de GRE, usa las generales (SIRE/CPE).
     *
     * @return array{0: ?string, 1: ?string}
     */
    public function credencialesGre(): array
    {
        $clientId = $this->sunat_gre_client_id ?: $this->sunat_client_id;
        $clientSecret = $this->sunat_gre_client_secret ?: $this->sunat_client_secret;

        return [$clientId, $clientSecret];
    }

    public function tieneCredencialesGre(): bool
    {
        [$clientId, $clientSecret] = $this->credencialesGre();

        return ! empty($clientId) && ! empty($clientSecret);
    }

    public function igvPorcentaje(): float
    {
        if ($this->igv_porcentaje === null || $this->igv_porcentaje === '') {
            return 18.0;
        }

        return max(0.0, min(100.0, (float) $this->igv_porcentaje));
    }

    public function igvRate(): float
    {
        return $this->igvPorcentaje() / 100;
    }
}
