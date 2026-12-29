let conversationId = null;
let almacenId = null;
let isListening = false;
let recognition = null;
let synth = window.speechSynthesis;
let ttsEnabled = true;
let isProcessing = false;
let currentState = 'idle';

function initVoiceAssistant(defaultAlmacenId) {
    almacenId = defaultAlmacenId;
    conversationId = 'web_' + generateId();

    if ('webkitSpeechRecognition' in window) {
        recognition = new webkitSpeechRecognition();
        recognition.continuous = false;
        recognition.interimResults = false;
        recognition.lang = 'es-PE';
        recognition.maxAlternatives = 1;

        recognition.onresult = function (event) {
            const transcript = event.results[0][0].transcript;
            hideListeningIndicator();
            addMessage(transcript, 'user');
            sendMessage(transcript);
        };

        recognition.onerror = function (event) {
            hideListeningIndicator();
            let msg = 'Error al reconocer voz';
            if (event.error === 'no-speech') msg = 'No se detectó voz. Intenta de nuevo.';
            else if (event.error === 'aborted') return;
            else if (event.error === 'audio-capture') msg = 'No se encontró micrófono.';
            else if (event.error === 'not-allowed') msg = 'Permiso de micrófono denegado.';
            setStatus(msg, 'warning');
            isListening = false;
            updateListenButton();
        };

        recognition.onend = function () {
            isListening = false;
            updateListenButton();
            hideListeningIndicator();
        };
    }

    document.getElementById('btn-listen').addEventListener('click', toggleListening);

    document.getElementById('btn-send').addEventListener('click', function () {
        sendTextMessage();
    });

    document.getElementById('input-message').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            sendTextMessage();
        }
    });

    const ttsSwitch = document.getElementById('switch-tts');
    if (ttsSwitch) {
        ttsSwitch.addEventListener('change', function () {
            ttsEnabled = this.checked;
        });
    }

    document.getElementById('btn-reset').addEventListener('click', function () {
        if (confirm('¿Reiniciar la conversación?')) {
            resetConversation();
        }
    });

    const almacenSelect = document.getElementById('select-almacen');
    if (almacenSelect) {
        almacenSelect.addEventListener('change', function () {
            almacenId = parseInt(this.value);
        });
    }

    setStatus('Di "Generar factura" para empezar');
}

function generateId() {
    return Math.random().toString(36).substring(2, 15) + Date.now().toString(36);
}

function toggleListening() {
    if (!recognition) {
        setStatus('Reconocimiento de voz no soportado en este navegador. Usa Chrome.', 'danger');
        return;
    }

    if (isProcessing) {
        setStatus('Espera a que termine de procesar...', 'info');
        return;
    }

    if (isListening) {
        recognition.stop();
        isListening = false;
        updateListenButton();
        hideListeningIndicator();
        return;
    }

    try {
        recognition.start();
        isListening = true;
        updateListenButton();
        showListeningIndicator();
        setStatus('Escuchando...', 'info');
    } catch (e) {
        setStatus('Error al iniciar el micrófono.', 'danger');
    }
}

function updateListenButton() {
    const btn = document.getElementById('btn-listen');
    const icon = btn.querySelector('i');
    if (isListening) {
        btn.classList.add('listening');
        icon.className = 'fas fa-stop';
    } else {
        btn.classList.remove('listening');
        icon.className = 'fas fa-microphone';
    }
}

function showListeningIndicator() {
    document.getElementById('listening-indicator').classList.remove('d-none');
}

function hideListeningIndicator() {
    document.getElementById('listening-indicator').classList.add('d-none');
}

function setStatus(msg, type) {
    const el = document.getElementById('status-text');
    el.textContent = msg;
    el.className = type ? 'text-' + type : 'text-muted';
}

function sendTextMessage() {
    const input = document.getElementById('input-message');
    const text = input.value.trim();
    if (!text) return;

    input.value = '';
    addMessage(text, 'user');
    sendMessage(text);
}

function sendMessage(text) {
    if (isProcessing) return;
    isProcessing = true;

    showTypingIndicator();

    const data = {
        message: text,
        conversation_id: conversationId,
        almacen_id: almacenId,
    };

    fetch('/admin/voz/message', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
        },
        body: JSON.stringify(data),
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            hideTypingIndicator();

            if (result.success && result.response) {
                currentState = result.state;
                if (result.data && result.data.product_options && result.data.product_options.length > 0) {
                    addProductOptions(result.response, result.data.product_options);
                } else {
                    addMessage(result.response, 'assistant');
                }
                if (ttsEnabled) {
                    speak(result.response);
                }
                setStatus('Escuchando...', 'info');
            } else {
                setStatus('Error del servidor.', 'danger');
            }
        })
        .catch(function (err) {
            hideTypingIndicator();
            setStatus('Error de conexión.', 'danger');
            console.error('Voice API error:', err);
        })
        .finally(function () {
            isProcessing = false;
        });
}

function addMessage(text, sender) {
    const chatBox = document.getElementById('chat-box');
    const welcome = document.getElementById('chat-welcome');
    if (welcome) welcome.remove();

    const now = new Date();
    const time = now.getHours().toString().padStart(2, '0') + ':' +
        now.getMinutes().toString().padStart(2, '0');

    const div = document.createElement('div');
    div.className = 'message ' + sender;
    div.innerHTML = '<div class="bubble">' + escapeHtml(text) +
        '<div class="time">' + time + '</div></div>';

    chatBox.appendChild(div);
    chatBox.scrollTop = chatBox.scrollHeight;
}

function showTypingIndicator() {
    const chatBox = document.getElementById('chat-box');
    const existing = document.getElementById('typing-indicator-msg');
    if (existing) existing.remove();

    const div = document.createElement('div');
    div.id = 'typing-indicator-msg';
    div.className = 'message assistant';
    div.innerHTML = '<div class="bubble">' +
        '<div class="typing-indicator"><span></span><span></span><span></span></div>' +
        '</div>';
    chatBox.appendChild(div);
    chatBox.scrollTop = chatBox.scrollHeight;
}

function hideTypingIndicator() {
    const el = document.getElementById('typing-indicator-msg');
    if (el) el.remove();
}

function speak(text) {
    if (!synth) return;

    window.speechSynthesis.cancel();

    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = 'es-PE';
    utterance.rate = 1.1;
    utterance.pitch = 1.0;

    const voices = synth.getVoices();
    const spanishVoice = voices.find(function (v) {
        return v.lang.startsWith('es');
    });
    if (spanishVoice) {
        utterance.voice = spanishVoice;
    }

    synth.speak(utterance);
}

function resetConversation() {
    if (conversationId) {
        fetch('/admin/voz/reset', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
            },
            body: JSON.stringify({ conversation_id: conversationId }),
        }).catch(function () {});
    }

    conversationId = 'web_' + generateId();
    currentState = 'idle';

    const chatBox = document.getElementById('chat-box');
    chatBox.innerHTML = '<div class="text-center text-muted py-5" id="chat-welcome">' +
        '<i class="fas fa-microphone-alt fa-3x mb-3"></i>' +
        '<p>Presiona el botón <strong>Escuchar</strong> y di:<br>' +
        '<span class="badge badge-primary badge-lg">Generar factura</span></p></div>';

    setStatus('Listo');
}

function escapeHtml(text) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(text));
    return div.innerHTML;
}

function addProductOptions(text, options) {
    const chatBox = document.getElementById('chat-box');
    const welcome = document.getElementById('chat-welcome');
    if (welcome) welcome.remove();

    const now = new Date();
    const time = now.getHours().toString().padStart(2, '0') + ':' +
        now.getMinutes().toString().padStart(2, '0');

    const msgDiv = document.createElement('div');
    msgDiv.className = 'message assistant';
    msgDiv.innerHTML = '<div class="bubble">' + escapeHtml(text) +
        '<div class="time">' + time + '</div></div>';
    chatBox.appendChild(msgDiv);

    const optionsDiv = document.createElement('div');
    optionsDiv.className = 'message assistant';
    var html = '<div class="bubble" style="background: #f0f4ff;"><div class="product-options">';
    options.forEach(function (opt, idx) {
        var pres = opt.presentacion ? ' (' + opt.presentacion + ')' : '';
        html += '<button class="btn btn-outline-primary btn-sm btn-option m-1" data-index="' + (idx + 1) + '">' +
            (idx + 1) + '. ' + escapeHtml(opt.nombre) + escapeHtml(pres) +
            ' - S/ ' + opt.price.toFixed(2) +
            '</button>';
    });
    html += '</div></div>';
    optionsDiv.innerHTML = html;
    chatBox.appendChild(optionsDiv);
    chatBox.scrollTop = chatBox.scrollHeight;

    optionsDiv.querySelectorAll('.btn-option').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var index = this.getAttribute('data-index');
            addMessage(index, 'user');
            sendMessage(index);
        });
    });
}
