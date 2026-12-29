<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class QueueController extends Controller
{
    /**
     * Estado de la cola SUNAT (solo lectura para el monitor).
     * El procesamiento se realiza exclusivamente con `php artisan queue:work` o cron.
     */
    public function status()
    {
        $pendingJobs = DB::table('jobs')->where('queue', 'sunat')->count();
        $failedJobs = DB::table('failed_jobs')->where('queue', 'sunat')->count();

        return response()->json([
            'pending' => $pendingJobs,
            'failed' => $failedJobs,
            'last_check' => now()->toDateTimeString(),
        ]);
    }
}
