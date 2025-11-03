<?php

use Illuminate\Support\Facades\Route;

// Rutas de diagnóstico
Route::controller(App\Http\Controllers\Admin\DiagnosticoController::class)->group(function () {
    Route::get('diagnostico/jobs', 'jobs');
    Route::get('diagnostico/comprobantes', 'comprobantes');
    Route::post('diagnostico/procesar-uno', 'procesarUno');
});