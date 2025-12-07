<?php
declare(strict_types=1);

require_once __DIR__ . '/env_loader.php';
loadEnvironment(__DIR__ . '/.env');

$introText = 'Uno spazio di ascolto rispettoso e discreto. Condividi dubbi, domande o pensieri: il chatbot ti risponderà subito con delicatezza.';
$disclaimer = 'Le risposte non sostituiscono un supporto professionale umano.';
?>
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chat - Il sepolcro vuoto</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Nunito:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --accent: #b86e5d;
            --stone: #f7f6f3;
            --ink: #0a0b0f;
        }
        body {
            font-family: 'Nunito', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            background: radial-gradient(circle at 20% 20%, rgba(184, 110, 93, 0.15), transparent 25%), #050608;
            color: #e9eaed;
        }
        main {
            position: relative;
            overflow: hidden;
        }
        .marble-band {
            position: absolute;
            inset: auto 0 0 0;
            height: 220px;
            background: repeating-linear-gradient(
                120deg,
                rgba(255, 255, 255, 0.8) 0,
                rgba(245, 241, 236, 0.85) 18px,
                rgba(225, 220, 212, 0.8) 36px,
                rgba(255, 255, 255, 0.8) 54px
            );
            filter: blur(1px);
            opacity: 0.9;
        }
        .chat-card {
            background: var(--stone);
            background-image:
                radial-gradient(circle at 15% 20%, rgba(184, 110, 93, 0.12), transparent 40%),
                radial-gradient(circle at 80% 0%, rgba(191, 161, 90, 0.1), transparent 45%),
                linear-gradient(120deg, rgba(255,255,255,0.7), rgba(248,247,243,0.7));
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .heading-title {
            font-family: 'Playfair Display', 'Times New Roman', serif;
            letter-spacing: 0.02em;
            color: #2d2b2c;
        }
        .chat-window {
            background: rgba(255, 255, 255, 0.82);
            max-height: 60vh;
            min-height: 260px;
            overflow-y: auto;
        }
        .message-bubble {
            padding: 0.75rem 1rem;
            border-radius: 0.85rem;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .message-user {
            background: #0f1116;
            color: #f7f7f7;
            border-color: rgba(255, 255, 255, 0.08);
        }
        .message-assistant {
            background: rgba(184, 110, 93, 0.1);
            color: #2d2b2c;
            border-color: rgba(184, 110, 93, 0.25);
        }
        .subtle-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(0,0,0,0.08), transparent);
        }
        .logo-circle {
            width: 52px;
            height: 52px;
            object-fit: cover;
            border: 1px solid rgba(255,255,255,0.6);
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
        }
    </style>
</head>
<body>
<main class="d-flex align-items-center justify-content-center min-vh-100 py-5">
    <div class="marble-band"></div>
    <div class="container position-relative" style="z-index: 1;">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <div class="card chat-card rounded-4 shadow-lg border-0">
                    <div class="card-body p-4 p-lg-5">
                        <div class="d-flex align-items-center mb-3">
                            <img src="ISV.png" alt="Logo Il sepolcro vuoto" class="rounded-circle logo-circle">
                            <div class="ms-3">
                                <div class="heading-title fs-3 fw-semibold">Il sepolcro vuoto</div>
                                <div class="text-muted">Chat di ascolto e orientamento</div>
                            </div>
                        </div>
                        <p class="text-secondary mb-4">
                            <?php echo htmlspecialchars($introText, ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <div id="chatWindow" class="chat-window rounded-4 p-3 mb-3 border" data-empty="true">
                            <div class="small text-muted">Scrivi qui sotto per iniziare il dialogo.</div>
                        </div>
                        <div class="subtle-divider mb-3"></div>
                        <form id="chatForm" class="small">
                            <div class="mb-3">
                                <label for="messageInput" class="form-label">Il tuo messaggio</label>
                                <textarea class="form-control" id="messageInput" rows="2" placeholder="Esponi ciò che hai nel cuore..." required></textarea>
                            </div>
                            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                                <small class="text-muted">
                                    <?php echo htmlspecialchars($disclaimer, ENT_QUOTES, 'UTF-8'); ?>
                                </small>
                                <button type="submit" class="btn btn-dark px-4" id="sendBtn">
                                    <span class="spinner-border spinner-border-sm me-2 d-none" id="sendSpinner" role="status" aria-hidden="true"></span>
                                    Invia
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const chatWindow = document.getElementById('chatWindow');
    const chatForm = document.getElementById('chatForm');
    const messageInput = document.getElementById('messageInput');
    const sendBtn = document.getElementById('sendBtn');
    const sendSpinner = document.getElementById('sendSpinner');

    const history = [];

    const appendMessage = (role, text) => {
        if (chatWindow.dataset.empty === 'true') {
            chatWindow.innerHTML = '';
            delete chatWindow.dataset.empty;
        }

        const wrapper = document.createElement('div');
        wrapper.classList.add('mb-3');

        const bubble = document.createElement('div');
        bubble.classList.add('message-bubble', 'shadow-sm');
        bubble.classList.add(role === 'user' ? 'message-user ms-auto' : 'message-assistant me-auto');
        bubble.style.maxWidth = '92%';
        bubble.innerText = text;

        wrapper.appendChild(bubble);
        chatWindow.appendChild(wrapper);
        chatWindow.scrollTop = chatWindow.scrollHeight;
    };

    const setLoading = (isLoading) => {
        if (isLoading) {
            sendSpinner.classList.remove('d-none');
            sendBtn.setAttribute('disabled', 'disabled');
        } else {
            sendSpinner.classList.add('d-none');
            sendBtn.removeAttribute('disabled');
        }
    };

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = messageInput.value.trim();
        if (!text) {
            return;
        }

        appendMessage('user', text);
        history.push({ role: 'user', content: text });
        messageInput.value = '';
        setLoading(true);

        try {
            const response = await fetch('chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: text, history })
            });

            const data = await response.json();
            if (!response.ok || data.error) {
                throw new Error(data.error || 'Errore durante la richiesta.');
            }

            const reply = (data.reply || '').trim();
            appendMessage('assistant', reply || '...');
            history.push({ role: 'assistant', content: reply || '...' });

            if (data.redirect && data.redirect.url) {
                appendMessage('assistant', 'Sto per indirizzarti alla pagina finale.');
                setTimeout(() => {
                    window.location.href = data.redirect.url;
                }, 1200);
            }
        } catch (error) {
            appendMessage('assistant', 'Si è verificato un problema: ' + error.message);
        } finally {
            setLoading(false);
            messageInput.focus();
        }
    });
})();
</script>
</body>
</html>
