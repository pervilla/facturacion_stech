<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Licencia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LicenciaController extends Controller
{
    /**
     * Actualizar la fecha de fin de la licencia
     */
    public function update(Request $request, $id)
    {
        // Restricción estricta de seguridad
        if (Auth::user()->email !== 'perezvillalta@gmail.com') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para realizar esta acción'], 403);
        }

        $request->validate([
            'fecha_fin' => 'required|date',
        ]);

        $licencia = Licencia::findOrFail($id);
        $licencia->update([
            'fecha_fin' => $request->fecha_fin,
        ]);

        return response()->json([
            'success' => true, 
            'message' => 'Licencia actualizada correctamente',
            'fecha_fin' => $licencia->fecha_fin->format('d/m/Y'),
            'dias_restantes' => $licencia->dias_restantes
        ]);
    }
}
