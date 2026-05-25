<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\SerNum;
use App\Models\TipoDocumento;
use Illuminate\Http\Request;

class SeriesController extends Controller
{
    /**
     * Vista principal: Series agrupadas por Empresa > Almacén
     */
    public function index()
    {
        $empresas = Empresa::with(['almacenes' => function ($q) {
            $q->where('alm_estado', 1);
        }])->get();

        $series = SerNum::with(['almacen.empresa', 'tipoDocumento'])
            ->where('eliminado', 0)
            ->orderBy('almacen_id')
            ->orderBy('tipo_documento_id')
            ->get()
            ->groupBy('almacen_id');

        $tiposDocumento = TipoDocumento::whereIn('codigo', ['01', '03', '07', '08', '100', '101', '102', '103', '104'])
            ->orderBy('pos')
            ->get();

        return view('admin.configuracion.series.index', compact('empresas', 'series', 'tiposDocumento'));
    }

    /**
     * Guardar nueva serie
     */
    public function store(Request $request)
    {
        $request->validate([
            'almacen_id' => 'required|exists:almacenes,alm_id',
            'tipo_documento_id' => 'required|exists:tipo_documentos,id',
            'serie' => 'required|string|size:4|regex:/^[A-Z0-9]{4}$/',
        ]);

        // Verificar unicidad
        $existe = SerNum::where('almacen_id', $request->almacen_id)
            ->where('tipo_documento_id', $request->tipo_documento_id)
            ->where('serie', $request->serie)
            ->where('eliminado', 0)
            ->exists();

        if ($existe) {
            return back()->with('error', 'Esta serie ya existe para este almacén y tipo de documento.');
        }

        SerNum::create([
            'almacen_id' => $request->almacen_id,
            'tipo_documento_id' => $request->tipo_documento_id,
            'serie' => strtoupper($request->serie),
            'viene_de' => 1,
            'eliminado' => 0,
        ]);

        return back()->with('success', 'Serie registrada exitosamente.');
    }

    /**
     * Actualizar serie existente
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'serie' => 'required|string|size:4|regex:/^[A-Z0-9]{4}$/',
        ]);

        $serNum = SerNum::findOrFail($id);

        // Verificar unicidad excluyendo el registro actual
        $existe = SerNum::where('almacen_id', $serNum->almacen_id)
            ->where('tipo_documento_id', $serNum->tipo_documento_id)
            ->where('serie', $request->serie)
            ->where('eliminado', 0)
            ->where('id', '!=', $id)
            ->exists();

        if ($existe) {
            return back()->with('error', 'Esta serie ya existe para este almacén.');
        }

        $serNum->update(['serie' => strtoupper($request->serie)]);

        return back()->with('success', 'Serie actualizada correctamente.');
    }

    /**
     * Eliminar (soft delete) serie
     */
    public function destroy($id)
    {
        $serNum = SerNum::findOrFail($id);
        $serNum->update(['eliminado' => 1]);

        return back()->with('success', 'Serie eliminada correctamente.');
    }

    /**
     * API: Obtener máximo número para autocompletar
     */
    public function selecMaximoNumero(Request $request)
    {
        // Prioridad: 1) parámetro POST, 2) sesión, 3) comprobante actual
        $almacenId = $request->almacen_id ?? session('almacen');

        if (!$almacenId && $request->filled('comprobante_id')) {
            $comprobante = Comprobante::find($request->comprobante_id);
            $almacenId = $comprobante->alm_id ?? null;
        }

        $numero = Comprobante::where('tipo_documento_id', $request->tipo_documento_id)
            ->where('alm_id', $almacenId)
            ->max('numero');

        return $numero > 0 ? $numero + 1 : 1;
    }
}
