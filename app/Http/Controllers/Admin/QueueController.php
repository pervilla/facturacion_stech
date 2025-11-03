<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Carbon\Carbon;

class QueueController extends Controller
{
    /**
     * Procesar jobs pendientes vía web
     */
    public function processJobs(Request $request)
    {
        try {
            // Verificar token de seguridad
            $token = $request->get('token');
            if ($token !== config('app.queue_token')) {
                return response()->json(['error' => 'Token inválido'], 403);
            }

            // Verificar extensiones requeridas
            if (!class_exists('SoapClient')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Extensión SOAP no disponible',
                    'processed' => 0,
                    'errors' => 0
                ]);
            }

            if (!class_exists('NumberFormatter')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Extensión intl no disponible',
                    'processed' => 0,
                    'errors' => 0
                ]);
            }

            // Procesar jobs manualmente
            $jobs = DB::table('jobs')->where('queue', 'sunat')->limit(5)->get();
            $processed = 0;
            $errors = 0;

            foreach ($jobs as $jobData) {
                try {
                    $payload = json_decode($jobData->payload, true);
                    $data = unserialize($payload['data']['command']);

                    // Ejecutar el job directamente
                    $data->handle();

                    // Eliminar job de la cola
                    DB::table('jobs')->where('id', $jobData->id)->delete();
                    $processed++;

                } catch (\Exception $e) {
                    $errors++;
                    // Mover a failed_jobs
                    DB::table('failed_jobs')->insert([
                        'uuid' => \Illuminate\Support\Str::uuid(),
                        'connection' => 'database',
                        'queue' => 'sunat',
                        'payload' => $jobData->payload,
                        'exception' => $e->getMessage() . "\n" . $e->getTraceAsString(),
                        'failed_at' => now()
                    ]);
                    
                    // Eliminar de jobs
                    DB::table('jobs')->where('id', $jobData->id)->delete();
                }
            }

            return response()->json([
                'success' => true,
                'message' => "Procesados: {$processed}, Errores: {$errors}",
                'processed' => $processed,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Estado de la cola
     */
    public function status()
    {
        $pendingJobs = DB::table('jobs')->where('queue', 'sunat')->count();
        $failedJobs = DB::table('failed_jobs')->where('queue', 'sunat')->count();
        
        return response()->json([
            'pending' => $pendingJobs,
            'failed' => $failedJobs,
            'last_check' => now()->toDateTimeString()
        ]);
    }
}