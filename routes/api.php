<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\GrupoClienteController;
use App\Http\Controllers\Admin\EntidadComercialController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// routes/api.php
Route::middleware('auth:sanctum')->prefix('grupos-clientes')->group(function () {
    Route::get('/', [GrupoClienteController::class, 'index']);
    Route::post('/', [GrupoClienteController::class, 'store']);
    Route::get('/{grupo}', [GrupoClienteController::class, 'show']);
    Route::get('/{grupo}/clientes', [EntidadComercialController::class, 'porGrupo']);
});

// Asistente de Voz - webhook externo (requiere token configurado en VOICE_API_TOKEN)
use App\Http\Controllers\Api\VoiceAssistantController;
Route::middleware('voice.token')->prefix('voice')->group(function () {
    Route::post('message', [VoiceAssistantController::class, 'message']);
    Route::post('reset', [VoiceAssistantController::class, 'reset']);
});