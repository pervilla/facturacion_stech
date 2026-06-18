@extends('adminlte::page')

@section('title', 'Asistente de Voz')

@section('content_header')
    <div class="row">
        <div class="col-md-6">
            <h1><i class="fas fa-microphone-alt mr-2"></i> Asistente de Voz</h1>
        </div>
        <div class="col-md-6 text-right">
            @if($almacenes->count() > 1)
                <div class="form-inline justify-content-end">
                    <label class="mr-2">Almacén:</label>
                    <select id="select-almacen" class="form-control form-control-sm">
                        @foreach($almacenes as $alm)
                            <option value="{{ $alm->alm_id }}" {{ $alm->alm_id == $almacenActual->alm_id ? 'selected' : '' }}>
                                {{ $alm->alm_nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-robot mr-1"></i> Conversación
                    </h3>
                    <div class="card-tools">
                        <button id="btn-reset" class="btn btn-tool" title="Reiniciar conversación">
                            <i class="fas fa-redo"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div id="chat-box" class="p-3" style="height: 400px; overflow-y: auto; background: #f9f9f9;">
                        <div class="text-center text-muted py-5" id="chat-welcome">
                            <i class="fas fa-microphone-alt fa-3x mb-3"></i>
                            <p>Presiona el botón <strong>Escuchar</strong> y di:<br>
                            <span class="badge badge-primary badge-lg">Generar factura</span></p>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <button id="btn-listen"
                                    class="btn btn-lg btn-primary rounded-circle"
                                    style="width: 60px; height: 60px;"
                                    title="Escuchar (mantén presionado para hablar)">
                                <i class="fas fa-microphone"></i>
                            </button>
                        </div>
                        <div class="col">
                            <div class="input-group">
                                <input type="text" id="input-message"
                                       class="form-control form-control-lg"
                                       placeholder="O escribe tu mensaje aquí..."
                                       autocomplete="off">
                                <div class="input-group-append">
                                    <button id="btn-send" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-auto">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="switch-tts" checked>
                                <label class="custom-control-label" for="switch-tts">Voz</label>
                            </div>
                        </div>
                    </div>
                    <div id="voice-status" class="small text-muted mt-2 text-center">
                        <span id="status-text">Listo</span>
                        <span id="listening-indicator" class="d-none text-danger ml-2">
                            <i class="fas fa-circle fa-fade"></i> Escuchando...
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        #chat-box .message {
            margin-bottom: 1rem;
            display: flex;
            animation: fadeIn 0.3s ease;
        }
        #chat-box .message.user {
            justify-content: flex-end;
        }
        #chat-box .message .bubble {
            max-width: 80%;
            padding: 10px 16px;
            border-radius: 18px;
            font-size: 0.95rem;
            line-height: 1.5;
            position: relative;
        }
        #chat-box .message.user .bubble {
            background: #007bff;
            color: #fff;
            border-bottom-right-radius: 4px;
        }
        #chat-box .message.assistant .bubble {
            background: #e9ecef;
            color: #333;
            border-bottom-left-radius: 4px;
        }
        #chat-box .message .time {
            font-size: 0.7rem;
            margin-top: 4px;
            opacity: 0.7;
        }
        #chat-box .message.user .time {
            text-align: right;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .badge-lg {
            font-size: 1rem;
            padding: 6px 16px;
        }
        #btn-listen.listening {
            background-color: #dc3545;
            border-color: #dc3545;
            animation: pulse 1.5s infinite;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.5); }
            70% { box-shadow: 0 0 0 15px rgba(220, 53, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
        }
        @keyframes fa-fade {
            0% { opacity: 1; }
            50% { opacity: 0.3; }
            100% { opacity: 1; }
        }
        .fa-fade {
            animation: fa-fade 1.5s infinite;
        }
        .typing-indicator {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .typing-indicator span {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #999;
            animation: typingDot 1.4s infinite;
        }
        .typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
        .typing-indicator span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes typingDot {
            0%, 60%, 100% { opacity: 0.3; transform: scale(0.8); }
            30% { opacity: 1; transform: scale(1); }
        }
        .product-options {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }
        .product-options .btn-option {
            white-space: normal;
            text-align: left;
            font-size: 0.85rem;
            padding: 6px 12px;
            border-radius: 20px;
            transition: all 0.2s;
        }
        .product-options .btn-option:hover {
            background: #007bff;
            color: #fff;
            border-color: #007bff;
        }
    </style>
@stop

@section('js')
<script src="{{ asset('js/admin/voz-asistente.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const almacenId = {{ $almacenActual ? $almacenActual->alm_id : 'null' }};
        initVoiceAssistant(almacenId);
    });
</script>
@stop
