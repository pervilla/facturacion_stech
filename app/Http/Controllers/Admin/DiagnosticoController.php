<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Comprobante;

class DiagnosticoController extends Controller
{
    public function jobs()
    {
        $jobs = DB::table('jobs')->where('queue', 'sunat')->get();
        $failedJobs = DB::table('failed_jobs')->where('queue', 'sunat')->orderBy('failed_at', 'desc')->limit(10)->get();
        
        return response()->json([
            'jobs_pendientes' => $jobs,
            'jobs_fallidos' => $failedJobs->map(function($job) {
                return [
                    'id' => $job->id,
                    'payload' => json_decode($job->payload, true),
                    'exception' => $job->exception,
                    'failed_at' => $job->failed_at
                ];
            })
        ]);
    }

    public function comprobantes()
    {
        $comprobantes = Comprobante::whereIn('tipo_documento_id', [1, 3])
            ->where('fecha_de_emision', '>=', now()->subDays(1))
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get(['id', 'serie', 'numero', 'enviado_sunat', 'estado_sunat', 'des_sunat', 'fecha_de_emision']);
            
        return response()->json($comprobantes);
    }

    public function procesarUno(Request $request)
    {
        try {
            $comprobanteId = $request->get('comprobante_id');
            $comprobante = Comprobante::with(['entidadComercial', 'items'])->find($comprobanteId);
            
            if (!$comprobante) {
                return response()->json(['error' => 'Comprobante no encontrado']);
            }

            // Intentar procesar directamente
            $empresa = \App\Models\Empresa::first();
            $sunatIntegration = new \App\Services\SunatIntegration($empresa);
            $result = $sunatIntegration->sendInvoice($comprobante, $comprobante->items);
            
            return response()->json([
                'comprobante_id' => $comprobanteId,
                'result' => $result
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}