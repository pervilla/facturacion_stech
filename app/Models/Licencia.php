<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Licencia extends Model
{
    protected $table = 'licencias';

    protected $fillable = [
        'empresa_id',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    /**
     * Obtener los días restantes de la licencia
     */
    public function getDiasRestantesAttribute()
    {
        return now()->startOfDay()->diffInDays($this->fecha_fin->startOfDay(), false);
    }

    /**
     * Obtener los días transcurridos de la licencia
     */
    public function getDiasTranscurridosAttribute()
    {
        return $this->fecha_inicio->startOfDay()->diffInDays(now()->startOfDay());
    }

    /**
     * Obtener el porcentaje de tiempo transcurrido
     */
    public function getPorcentajeTranscurridoAttribute()
    {
        $totalDias = $this->fecha_inicio->startOfDay()->diffInDays($this->fecha_fin->startOfDay());
        if ($totalDias <= 0) return 100;
        
        $porcentaje = ($this->dias_transcurridos / $totalDias) * 100;
        return min(max($porcentaje, 0), 100);
    }

    /**
     * Verificar si la licencia está activa
     */
    public function getEstaActivaAttribute()
    {
        return $this->dias_restantes >= 0;
    }
}
