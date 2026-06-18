<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VoiceAssistantService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VoiceAssistantController extends Controller
{
    protected $voiceAssistant;

    public function __construct(VoiceAssistantService $voiceAssistant)
    {
        $this->voiceAssistant = $voiceAssistant;
    }

    public function message(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'conversation_id' => 'nullable|string|max:100',
            'almacen_id' => 'nullable|integer',
        ]);

        $conversationId = $request->conversation_id ?: 'web_' . Str::random(16);
        $message = trim($request->message);
        $almacenId = $request->almacen_id;

        $result = $this->voiceAssistant->processMessage($conversationId, $message, $almacenId);

        return response()->json([
            'success' => true,
            'conversation_id' => $conversationId,
            'response' => $result['response'],
            'state' => $result['state'],
            'data' => $result['data'],
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|string|max:100',
        ]);

        \Illuminate\Support\Facades\Cache::forget("voice_assistant:{$request->conversation_id}");

        return response()->json([
            'success' => true,
            'message' => 'Conversación reiniciada.',
        ]);
    }
}
