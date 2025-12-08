<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comprobante;
use App\Jobs\ReenviarComprobanteSunat;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// Note: This logic is intended to be appended to ComprobantesController class

/*
    public function monitor(Request $request)
    {
        $dias = $request->input('dias', 7);
        
        $fallidos = Comprobante::query()
            ->whereIn('tipo_documento_id', [1, 3])
            ->where('eliminado', 0)
            ->where('anulado', 0)
            ->where('fecha_de_emision', '>=', now()->subDays($dias))
            ->where(function ($query) {
                $query->where('estado_sunat', '!=', 1)
                      ->orWhereNull('estado_sunat');
            })
            ->with(['entidadComercial', 'tipoDocumento'])
            ->orderBy('fecha_insert', 'desc')
            ->paginate(50);
            
        return view('admin.comprobantes.monitor', compact('fallidos', 'dias'));
    }

    public function retryFailed(Request $request)
    {
        $comprobanteId = $request->input('id');
        
        if ($comprobanteId) {
            $comprobante = Comprobante::find($comprobanteId);
            if ($comprobante) {
                ReenviarComprobanteSunat::dispatch($comprobante->id, $comprobante->empresa_id);
                return response()->json(['success' => true, 'message' => 'Comprobante encolado para reenvío']);
            }
        }
        
        return response()->json(['success' => false, 'message' => 'Comprobante no encontrado']);
    }
*/
