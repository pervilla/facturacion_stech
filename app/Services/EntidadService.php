<?php

namespace App\Services;

use App\Models\EntidadComercial;
use App\Models\GrupoCliente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EntidadService
{
    /**
     * Crea una nueva entidad comercial (cliente, proveedor o ambos)
     */
    public function crearEntidad(array $data, string $tipo = 'cliente'): EntidadComercial
    {
        return DB::transaction(function () use ($data, $tipo) {
            $entidad = new EntidadComercial();

            // Campos comunes
            $entidad->fill([
                'ruc' => $data['ruc'],
                'razon_social' => $data['razon_social'],
                'direccion' => $data['direccion'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'email' => $data['email'] ?? null,
            ]);

            // Configurar tipo
            switch ($tipo) {
                case 'cliente':
                    $entidad->es_cliente = true;
                    $entidad->tipo_entidad = 'cliente';
                    $entidad->tipo_cliente_id = $data['tipo_cliente_id'] ?? null;
                    $entidad->empleado_id_responsable = $data['empleado_id_responsable'] ?? null;
                    break;

                case 'proveedor':
                    $entidad->es_proveedor = true;
                    $entidad->tipo_entidad = 'proveedor';
                    $entidad->contacto_comercial = $data['contacto_comercial'] ?? null;
                    $entidad->plazo_entrega = $data['plazo_entrega'] ?? null;
                    break;

                case 'ambos':
                    $entidad->es_cliente = true;
                    $entidad->es_proveedor = true;
                    $entidad->tipo_entidad = 'ambos';
                    // Configurar campos de ambos tipos
                    break;
            }

            $entidad->save();

            Log::info("Entidad comercial creada", ['id' => $entidad->id, 'tipo' => $tipo]);

            return $entidad;
        });
    }

    /**
     * Actualiza una entidad existente
     */
    public function actualizarEntidad(int $id, array $data): EntidadComercial
    {
        return DB::transaction(function () use ($id, $data) {
            $entidad = EntidadComercial::findOrFail($id);

            $entidad->fill($data);

            // Lógica especial para cambios de tipo
            if (isset($data['es_cliente'])) {
                $entidad->tipo_entidad = $this->determinarTipo($entidad);
            }

            $entidad->save();

            return $entidad;
        });
    }

    /**
     * Convierte un cliente existente en proveedor o viceversa
     */
    public function cambiarTipoEntidad(int $id, string $nuevoTipo): EntidadComercial
    {
        return DB::transaction(function () use ($id, $nuevoTipo) {
            $entidad = EntidadComercial::findOrFail($id);

            switch ($nuevoTipo) {
                case 'proveedor':
                    $entidad->es_cliente = false;
                    $entidad->es_proveedor = true;
                    break;

                case 'cliente':
                    $entidad->es_cliente = true;
                    $entidad->es_proveedor = false;
                    break;

                case 'ambos':
                    $entidad->es_cliente = true;
                    $entidad->es_proveedor = true;
                    break;
            }

            $entidad->tipo_entidad = $this->determinarTipo($entidad);
            $entidad->save();

            return $entidad;
        });
    }

    /**
     * Determina automáticamente el tipo de entidad
     */
    private function determinarTipo(EntidadComercial $entidad): string
    {
        if ($entidad->es_cliente && $entidad->es_proveedor) {
            return 'ambos';
        }

        return $entidad->es_cliente ? 'cliente' : 'proveedor';
    }

    /**
     * Busca entidades por tipo y criterios
     */
    public function buscarEntidades(array $filtros = [], string $tipo = null)
    {
        $query = EntidadComercial::query();

        if ($tipo) {
            $query->where('tipo_entidad', $tipo);
        }

        if (!empty($filtros['ruc'])) {
            $query->where('ruc', 'like', '%' . $filtros['ruc'] . '%');
        }

        if (!empty($filtros['razon_social'])) {
            $query->where('razon_social', 'like', '%' . $filtros['razon_social'] . '%');
        }

        return $query->orderBy('razon_social')->paginate(15);
    }

    // app/Services/EntidadService.php
    public function crearConGrupo(array $data)
    {
        return DB::transaction(function () use ($data) {
            $grupo = GrupoCliente::where('codigo', $data['grupo_codigo'])->firstOrFail();

            $entidad = $this->crearEntidad($data, 'cliente');
            $entidad->grupo_cliente_id = $grupo->id;
            $entidad->save();

            return $entidad->load('grupo');
        });
    }

    public function clientesPorGrupo(string $codigoGrupo)
    {
        return GrupoCliente::where('codigo', $codigoGrupo)
            ->firstOrFail()
            ->clientes()
            ->with(['tipoCliente', 'responsable'])
            ->paginate(15);
    }
}
