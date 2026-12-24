<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Services\SunatIntegration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ResumenController extends Controller
{
    public function index()
    {
        // Obtener resumenes agrupados por ticket y fecha
        // Asumimos que com_adjunto_id guarda el correlativo del resumen RC
        $empresas = Empresa::where('activo', 1)->get();

        $resumenes = Comprobante::select(
            'ticket',
            'com_adjunto_id',
            'empresa_id',
            'fecha_de_emision',
            'des_sunat',
            DB::raw('count(*) as total_boletas'),
            DB::raw('MIN(estado_sunat) as estado_sunat_min'), // 0: rechazo, 1: aceptado, 2: observado/anulado
            DB::raw('MAX(enviado_sunat) as enviado_sunat')
        )
            ->where('tipo_documento_id', 3) // Boletas
            ->whereNotNull('ticket')
            ->where('ticket', '!=', '')
            ->where('com_adjunto_id', '>', 0) // Filtrar solo los que tienen ID de resumen
            ->groupBy('ticket', 'com_adjunto_id', 'empresa_id', 'fecha_de_emision', 'des_sunat')
            ->orderBy('fecha_de_emision', 'desc')
            ->orderBy('com_adjunto_id', 'desc')
            ->get();

        return view('admin.resumen.index', compact('resumenes', 'empresas'));
    }

    public function enviar(Request $request)
    {
        $fecha = $request->input('fecha_resumen');

        if (! $fecha) {
            return response()->json([
                'success' => false,
                'message' => 'La fecha es requerida',
            ]);
        }

        try {
            $empresa = $request->filled('empresa_id')
                ? Empresa::find($request->input('empresa_id'))
                : Empresa::first();
            if (! $empresa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empresa no configurada',
                ]);
            }

            $sunat = new SunatIntegration($empresa);
            $result = $sunat->sendDailySummary($fecha);

            return response()->json($result);

        } catch (\Exception $e) {
            Log::error('Error enviando resumen desde controlador: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error interno: '.$e->getMessage(),
            ]);
        }
    }

    public function consultar(Request $request)
    {
        $ticket = $request->input('ticket');

        if (! $ticket) {
            return response()->json([
                'success' => false,
                'message' => 'El ticket es requerido',
            ]);
        }

        try {
            $empresa = $request->filled('empresa_id')
                ? Empresa::find($request->input('empresa_id'))
                : Empresa::first();
            if (! $empresa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empresa no configurada',
                ], 422);
            }
            $sunat = new SunatIntegration($empresa);

            // 1. Consultar estado en SUNAT
            $result = $sunat->checkTicketStatus($ticket);

            if (! $result['success']) {
                return response()->json($result);
            }

            // 2. Si es exitoso (código 0), actualizar boletas
            if ($result['code'] == '0') {
                // Actualizar todas las boletas con este ticket
                // Nota: checkTicketStatus normalmente no actualiza la BD de boletas "en masa" solo devuelve estado
                // Pero podemos actualizar aqui:

                Comprobante::where('ticket', $ticket)
                    ->update([
                        'estado_sunat' => 1, // Aceptado
                        'des_sunat' => 'Aceptado por SUNAT (Ticket: '.$ticket.')',
                        'enviado_sunat' => 1,
                    ]);

                $result['message'] = 'Resumen ACEPTADO. Boletas actualizadas correctamente.';

            } elseif ($result['code'] == '98' || $result['code'] == '99') {
                $result['message'] = 'El resumen aún está EN PROCESO en SUNAT.';
            } else {
                // Rechazado u otro error
                Comprobante::where('ticket', $ticket)
                    ->update([
                        'estado_sunat' => 0, // Rechazado? O mantener estado previo?
                        // Mejor no cambiar a rechazo masivo sin estar seguro, pero codigo != 0 y != 98/99 suele ser fallo.
                        // Asumiremos rechazo/error
                        'des_sunat' => \Illuminate\Support\Str::limit('Error/Rechazo SUNAT: '.($result['message'] ?? 'Código '.$result['code']), 100),
                    ]);
            }

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al consultar: '.$e->getMessage(),
            ]);
        }
    }
}
