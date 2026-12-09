@extends('auth.layout')

@section('title', 'Ayuda de Lúmina')

@section('content')
@vite('resources/js/foxy-chat.js')
<style>
    :root {
        --pine: #176B5B; --pine-dark: #105446; --pine-light: #e6f4ef;
        --cream: #F7F6F0; --amber: #D99A45; --ink: #25342F;
        --muted: #53635b; --border: #D7DED4; --white: #fff;
        --shadow-sm: 0 2px 8px rgba(23,37,34,.08);
    }

    /* Reset auth layout constraints for full-screen chat */
    body.lumina-auth {
        display: block !important;
        padding: 0 !important;
        min-height: 100vh;
        background: var(--cream);
    }

    /* ── PAGE STRUCTURE ─────────────────────────── */
    .fc-page {
        display: grid;
        grid-template-columns: 1fr 300px;
        grid-template-rows: auto 1fr;
        height: 100vh;
        max-width: 1180px;
        margin: 0 auto;
        gap: 0 1.25rem;
        padding: 0 1.25rem;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: var(--ink);
    }

    @media (max-width: 820px) {
        .fc-page { grid-template-columns: 1fr; height: auto; }
        .fc-aside { display: none; }
        body.lumina-auth { overflow: auto; }
    }

    /* ── TOPBAR ─────────────────────────────────── */
    .fc-topbar {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.9rem 0;
        border-bottom: 1px solid var(--border);
        margin-bottom: 0;
    }

    .fc-brand {
        font-size: 1.1rem;
        font-weight: 800;
        letter-spacing: -0.03em;
        color: var(--pine-dark);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .fc-brand-logo { width: 26px; height: 26px; object-fit: contain; border-radius: 5px; flex-shrink: 0; }

    .fc-title {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.95rem;
        font-weight: 600;
        color: var(--ink);
    }

    .fc-title-avatar {
        width: 28px;
        height: 28px;
        background: var(--pine-light);
        border-radius: 50%;
        display: grid;
        place-items: center;
        font-size: 0.9rem;
    }

    .fc-back {
        margin-left: auto;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--muted);
        text-decoration: none;
        padding: 0.35rem 0.75rem;
        border-radius: 2rem;
        border: 1px solid var(--border);
        transition: all 0.15s;
        white-space: nowrap;
    }
    .fc-back:hover { background: var(--pine-light); color: var(--pine-dark); border-color: var(--pine-light); }

    /* ── CHAT PANEL ─────────────────────────────── */
    .fc-chat {
        display: flex;
        flex-direction: column;
        height: calc(100vh - 60px);
        min-height: 0;
        position: relative;
    }

    @media (max-width: 820px) {
        .fc-chat { height: auto; min-height: 60vh; }
    }

    /* Scroll notice */
    .fc-notice {
        padding: 0.5rem 1rem;
        font-size: 0.8rem;
        color: var(--muted);
        background: rgba(217,154,69,.08);
        border-left: 3px solid var(--amber);
        border-radius: 0 0.4rem 0.4rem 0;
        margin: 0.5rem 0;
        line-height: 1.5;
    }

    /* ── HISTORY ────────────────────────────────── */
    .fc-history {
        flex: 1;
        overflow-y: auto;
        padding: 1rem 0 0.5rem;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        scroll-behavior: smooth;
    }

    /* ── BUBBLES ────────────────────────────────── */
    .fc-bubble {
        display: flex;
        gap: 0.55rem;
        align-items: flex-end;
        max-width: 86%;
    }

    .fc-bubble--bot { align-self: flex-start; }
    .fc-bubble--user { align-self: flex-end; flex-direction: row-reverse; }

    .fc-avatar {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: var(--pine-light);
        display: grid;
        place-items: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .fc-bubble-body {
        padding: 0.7rem 1rem;
        border-radius: 1.1rem 1.1rem 1.1rem 0.3rem;
        font-size: 0.93rem;
        line-height: 1.65;
        background: var(--white);
        border: 1px solid var(--border);
        color: var(--ink);
        box-shadow: var(--shadow-sm);
    }

    .fc-bubble--user .fc-bubble-body {
        background: var(--pine);
        color: #fff;
        border-color: var(--pine-dark);
        border-radius: 1.1rem 1.1rem 0.3rem 1.1rem;
    }

    .fc-bubble-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--muted);
        margin-bottom: 0.25rem;
        display: block;
    }

    .fc-bubble--user .fc-bubble-label { text-align: right; }

    /* ── THINKING DOTS ──────────────────────────── */
    .fc-thinking {
        display: flex;
        gap: 5px;
        align-items: center;
        padding: 0.1rem 0;
    }

    .fc-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--pine);
        opacity: 0.5;
        animation: fc-bounce 1.4s ease-in-out infinite;
    }
    .fc-dot:nth-child(2) { animation-delay: 0.22s; }
    .fc-dot:nth-child(3) { animation-delay: 0.44s; }

    @keyframes fc-bounce {
        0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
        30% { transform: translateY(-7px); opacity: 1; }
    }

    @media (prefers-reduced-motion: reduce) {
        .fc-dot { animation: none; opacity: 0.6; }
    }

    /* ── COMPOSE ────────────────────────────────── */
    .fc-compose-wrap {
        border-top: 1px solid var(--border);
        background: rgba(247,246,240,.97);
        backdrop-filter: blur(10px);
        padding: 0.75rem 0;
        flex-shrink: 0;
    }

    .fc-compose {
        display: flex;
        gap: 0.6rem;
        align-items: flex-end;
    }

    .fc-compose textarea {
        flex: 1;
        min-height: 44px;
        max-height: 120px;
        padding: 0.6rem 0.9rem;
        border: 1.5px solid var(--border);
        border-radius: 1.1rem;
        font-family: inherit;
        font-size: 0.93rem;
        resize: none;
        line-height: 1.5;
        background: var(--white);
        color: var(--ink);
        transition: border-color 0.15s;
        overflow-y: auto;
    }

    .fc-compose textarea:focus {
        outline: none;
        border-color: var(--pine);
    }

    .fc-send {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        border: none;
        background: var(--pine);
        color: #fff;
        cursor: pointer;
        display: grid;
        place-items: center;
        transition: background 0.15s, transform 0.12s;
        flex-shrink: 0;
    }

    .fc-send:hover { background: var(--pine-dark); transform: scale(1.07); }
    .fc-send:disabled { opacity: 0.45; cursor: not-allowed; transform: none; }
    .fc-send:focus-visible { outline: 3px solid var(--amber); outline-offset: 2px; }

    /* ── COMPOSE FOOTER ─────────────────────────── */
    .fc-compose-footer {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding-top: 0.5rem;
        font-size: 0.84rem;
    }

    .fc-compose-footer label { color: var(--muted); font-weight: 500; }

    .fc-compose-footer select {
        padding: 0.3rem 0.6rem;
        border: 1px solid var(--border);
        border-radius: 0.5rem;
        font-family: inherit;
        font-size: 0.84rem;
        background: var(--white);
        color: var(--ink);
        flex: 1;
        min-width: 0;
    }

    .fc-btn-reset {
        margin-left: auto;
        padding: 0.3rem 0.9rem;
        border-radius: 2rem;
        border: 1px solid var(--border);
        background: transparent;
        color: var(--muted);
        font-family: inherit;
        font-size: 0.82rem;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s;
    }
    .fc-btn-reset:hover { border-color: var(--pine); color: var(--pine-dark); }

    /* ── ASIDE ──────────────────────────────────── */
    .fc-aside {
        padding-top: 0.75rem;
        display: flex;
        flex-direction: column;
        gap: 0.9rem;
        overflow-y: auto;
        max-height: calc(100vh - 60px);
    }

    .fc-aside-card {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 1.1rem;
        padding: 1.1rem 1.15rem;
        box-shadow: var(--shadow-sm);
    }

    .fc-aside-card h2 {
        font-size: 0.9rem;
        font-weight: 700;
        margin: 0 0 0.75rem;
        color: var(--pine-dark);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .fc-aside-card label {
        display: block;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--muted);
        margin-bottom: 0.4rem;
    }

    .fc-aside-card select {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border: 1.5px solid var(--border);
        border-radius: 0.6rem;
        font-family: inherit;
        font-size: 0.88rem;
        background: var(--white);
        color: var(--ink);
        margin-bottom: 0.65rem;
    }

    .fc-aside-card select:focus { outline: none; border-color: var(--pine); }

    .fc-btn-consult {
        width: 100%;
        padding: 0.6rem 1rem;
        border-radius: 0.65rem;
        border: none;
        background: var(--pine);
        color: #fff;
        font-family: inherit;
        font-size: 0.88rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s;
    }
    .fc-btn-consult:hover { background: var(--pine-dark); }

    .fc-answer {
        font-size: 0.88rem;
        line-height: 1.65;
        color: var(--ink);
    }

    .fc-answer-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--pine-dark);
        display: block;
        margin-bottom: 0.4rem;
    }

    .fc-status-bubble {
        font-size: 0.84rem;
        color: var(--pine-dark);
        background: var(--pine-light);
        padding: 0.45rem 0.75rem;
        border-radius: 0.6rem;
        border: 1px solid rgba(23,107,91,.2);
        margin: 0 0 0.5rem;
    }

    .fc-field-error {
        font-size: 0.82rem;
        color: #c0392b;
        margin: 0.25rem 0 0;
    }

    /* ── DARK MODE ──────────────────────────────── */
    [data-color-mode=dark] {
        --cream: #111c19; --white: #1a2b25; --ink: #e8f0ec;
        --muted: #9ab5aa; --border: #263d34; --pine: #2a9d84;
        --pine-dark: #1e7a66; --pine-light: #132d26;
    }
    [data-color-mode=dark] body.lumina-auth { background: var(--cream); }
    [data-color-mode=dark] .fc-bubble-body { background: var(--white); border-color: var(--border); }
    [data-color-mode=dark] .fc-status-bubble { color: var(--ink); }
    [data-color-mode=dark] .fc-bubble--user .fc-bubble-body { background: var(--pine); border-color: var(--pine-dark); color: #fff; }
    [data-color-mode=dark] .fc-compose textarea { background: var(--white); color: var(--ink); border-color: var(--border); }
    [data-color-mode=dark] .fc-compose-wrap { background: rgba(17,28,25,.97); }
    [data-color-mode=dark] .fc-aside-card { background: var(--white); border-color: var(--border); }
    [data-color-mode=dark] .fc-aside-card select { background: var(--white); color: var(--ink); border-color: var(--border); }
    [data-color-mode=dark] .fc-compose-footer select { background: var(--white); color: var(--ink); border-color: var(--border); }
    [data-color-mode=dark] .fc-back { border-color: var(--border); color: var(--muted); }
    [data-color-mode=dark] .fc-back:hover { background: var(--pine-light); color: var(--pine); border-color: var(--border); }
    [data-color-mode=dark] .fc-btn-reset { background: var(--white); border-color: var(--border); color: #c0cfc6; }
    [data-color-mode=dark] .fc-btn-reset:hover { border-color: var(--pine); color: var(--pine); }
</style>

<div class="fc-page">

    @php
        $chatScope = $foxyProfile ? ['student_profile' => $foxyProfile->id] : [];
        $luminaLogo = \App\Services\LuminaAssets::path('lumina-logo', 'full');
        $foxyExpressions = [];
        foreach (['happy','thinking','surprised','motivated','playful','grumpy','calm','sleepy'] as $ex) {
            $p = \App\Services\LuminaAssets::path('foxy', $ex);
            if ($p) $foxyExpressions[$ex] = asset($p);
        }
        $guideExpression = match ($chatStatus['status'] ?? null) {
            'offline' => 'sleepy',
            'privacy', 'restricted' => 'calm',
            default => 'happy',
        };
    @endphp
    {{-- TOPBAR --}}
    <header class="fc-topbar">
        <a class="fc-brand" href="{{ route('inicio') }}">@if($luminaLogo)<img class="fc-brand-logo" src="{{ asset($luminaLogo) }}" alt="" aria-hidden="true">@endif Lúmina</a>
        <span class="fc-title">
            <span class="fc-title-avatar"><x-foxy-image size="28" :variant="$guideExpression" data-foxy-expression="guide" /></span>
            @if ($foxyOutfit)<x-foxy-image size="28" :outfit="$foxyOutfit" data-foxy-outfit />@endif
            Foxy · Ayuda educativa
        </span>
        <a class="fc-back" href="{{ $foxyProfile ? route('student.own', $foxyProfile) : route('dashboard') }}">← Panel</a>
    </header>

    {{-- CHAT PANEL --}}
    <section class="fc-chat" id="conversation" aria-label="Conversación con Foxy">

        {{-- Notice --}}
        <p class="fc-notice">Pregúntame por actividades, estrategias de práctica o cómo usar Lúmina. Recuerdo hasta tres intercambios durante 20&nbsp;minutos. Evita nombres, historiales e información personal.</p>

        {{-- Scrollable history --}}
        <div class="fc-history" id="foxy-history" aria-live="polite" aria-label="Conversación">

            {{-- Welcome bubble --}}
            <div class="fc-bubble fc-bubble--bot">
                <div class="fc-avatar"><x-foxy-image size="30" variant="happy" :outfit="$foxyOutfit" /></div>
                <div>
                    <span class="fc-bubble-label">Foxy</span>
                    <div class="fc-bubble-body">¡Hola! Pregúntame por Lúmina o por algo que quieras aprender.</div>
                </div>
            </div>

            {{-- Bonus notification --}}
            @if (session('foxy_bonus'))
                <div class="fc-bubble fc-bubble--bot" role="status">
                    <div class="fc-avatar"><x-foxy-image size="30" variant="motivated" /></div>
                    <div>
                        <span class="fc-bubble-label">Lúmina</span>
                        <div class="fc-bubble-body">{{ session('foxy_bonus') }}</div>
                    </div>
                </div>
            @endif

            {{-- History turns --}}
            @if ($history)
                @foreach ($history as $turn)
                    <div class="fc-bubble fc-bubble--user">
                        <div>
                            <span class="fc-bubble-label">Tú</span>
                            <div class="fc-bubble-body">{{ $turn['question'] }}</div>
                        </div>
                    </div>
                    <div class="fc-bubble fc-bubble--bot">
                        <div class="fc-avatar"><x-foxy-image size="30" variant="happy" :outfit="$foxyOutfit" /></div>
                        <div>
                            <span class="fc-bubble-label">Foxy</span>
                            <div class="fc-bubble-body" data-foxy-response="{{ $turn['status'] ?? 'generated' }}" @if (($turn['status'] ?? 'generated') === 'generated') data-foxy-generated @endif>{{ $turn['answer'] }}</div>
                        </div>
                    </div>
                @endforeach
            @endif

            {{-- Status message (error / info) --}}
            @if ($chatStatus)
                <div class="fc-status-bubble" role="status" data-foxy-response="{{ $chatStatus['status'] }}">{{ $chatStatus['text'] }}</div>
            @endif

            {{-- Thinking indicator (shown on submit via JS) --}}
            <div class="fc-bubble fc-bubble--bot" id="foxy-thinking" data-foxy-progress hidden aria-label="Foxy está pensando">
                <div class="fc-avatar"><x-foxy-image size="30" variant="thinking" /></div>
                <div>
                    <span class="fc-bubble-label">Foxy</span>
                    <div class="fc-bubble-body">
                        <div class="fc-thinking">
                            <div class="fc-dot"></div>
                            <div class="fc-dot"></div>
                            <div class="fc-dot"></div>
                        </div>
                    </div>
                </div>
            </div>

            <template id="foxy-response-template">
                <div class="fc-bubble fc-bubble--bot">
                    <div class="fc-avatar"><x-foxy-image size="30" variant="happy" :outfit="$foxyOutfit" /></div>
                    <div>
                        <span class="fc-bubble-label">Foxy</span>
                        <div class="fc-bubble-body"></div>
                    </div>
                </div>
            </template>
        </div>{{-- /.fc-history --}}

        {{-- Compose area --}}
        <div class="fc-compose-wrap">
            <form class="fc-compose" id="foxy-chat-form" method="POST" action="{{ route('foxy.chat', $chatScope) }}" data-foxy-chat data-foxy-transport>
                @csrf
                <textarea
                    id="foxy-question"
                    name="question"
                    rows="1"
                    minlength="3"
                    maxlength="400"
                    required
                    placeholder="Escribe tu pregunta…"
                    aria-label="Escribe tu pregunta educativa"
                ></textarea>
                <button class="fc-send" type="submit" aria-label="Enviar pregunta">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M22 2L11 13M22 2L15 22l-4-9-9-4 20-7z" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                @error('question')
                    <p class="fc-field-error" role="alert">{{ $message }}</p>
                @enderror
            </form>

            {{-- Footer: bonus + reset --}}
            <div class="fc-compose-footer">
                @if ($rewardProfiles->isNotEmpty())
                    <label for="foxy-bonus-profile">Reconocer al enviar:</label>
                    <select id="foxy-bonus-profile" name="bonus_profile" form="foxy-chat-form">
                        <option value="">Sin reconocimiento</option>
                        @foreach ($rewardProfiles as $profile)
                            <option value="{{ $profile->id }}">{{ $profile->name }}</option>
                        @endforeach
                    </select>
                @endif
                <form method="POST" action="{{ route('foxy.reset', $chatScope) }}" style="margin:0;display:contents">
                    @csrf
                    @method('DELETE')
                    <button class="fc-btn-reset" type="submit" title="Comenzar una conversación nueva">Nueva conversación</button>
                </form>
            </div>
        </div>

    </section>{{-- /.fc-chat --}}

    {{-- ASIDE: quick helps --}}
    <aside class="fc-aside">

        <div class="fc-aside-card">
            <h2>Ayudas locales rápidas</h2>
            <form method="POST" action="{{ route('foxy.help', $chatScope) }}">
                @csrf
                <label for="scenario">Tema</label>
                <select id="scenario" name="scenario" required>
                    @foreach ($situations as $key => [$label])
                        <option value="{{ $key }}" @selected(old('scenario', $scenario) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('scenario') <p class="fc-field-error" role="alert">{{ $message }}</p> @enderror
                <button class="fc-btn-consult" type="submit">Consultar</button>
            </form>
        </div>

        @if ($answer)
            <div class="fc-aside-card" role="status">
                <span class="fc-answer-label">Respuesta local</span>
                <div class="fc-answer">{{ $answer['text'] }}</div>
            </div>
        @endif

    </aside>{{-- /.fc-aside --}}

</div>{{-- /.fc-page --}}

<script>
(function () {
    var chatForm     = document.querySelector('[data-foxy-chat]');
    var questionInput = chatForm && chatForm.querySelector('textarea');
    var chatButton   = chatForm && chatForm.querySelector('button[type="submit"]');
    var chatProgress = document.querySelector('[data-foxy-progress]');
    var history      = document.getElementById('foxy-history');

    // Auto-scroll history to bottom
    if (history) history.scrollTop = history.scrollHeight;

    // Enter to send (Shift+Enter for newline)
    if (questionInput) {
        questionInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                e.preventDefault();
                if (chatButton && !chatButton.disabled) chatForm.requestSubmit();
            }
        });

        // Auto-grow textarea
        questionInput.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
    }

    // Foxy expression switching
    var foxyExpressions = {!! \Illuminate\Support\Js::from($foxyExpressions) !!};
    var exprImg = document.querySelector('[data-foxy-expression="guide"]');
    function setExpression(key) {
        if (!exprImg || !foxyExpressions[key]) return;
        exprImg.src = foxyExpressions[key];
    }
    const responseTemplate = document.getElementById('foxy-response-template');
    function appendMessage(text, status = null) {
        const bubble = responseTemplate.content.firstElementChild.cloneNode(true);
        if (status === null) {
            bubble.classList.replace('fc-bubble--bot', 'fc-bubble--user');
            bubble.querySelector('.fc-avatar').remove();
            bubble.querySelector('.fc-bubble-label').textContent = 'T?';
        }
        const body = bubble.querySelector('.fc-bubble-body');
        body.textContent = text;
        if (status) {
            body.dataset.foxyResponse = status;
            body.toggleAttribute('data-foxy-generated', status === 'generated');
        }
        chatProgress.before(bubble);
        history.scrollTop = history.scrollHeight;
    }

    chatForm.addEventListener('foxy:pending', ({ detail }) => {
        appendMessage(detail.question);
        chatProgress.hidden = false;
        setExpression('thinking');
        history.scrollTop = history.scrollHeight;
    });
    chatForm.addEventListener('foxy:settled', ({ detail: answer }) => {
        chatProgress.hidden = true;
        appendMessage(answer.text, answer.status);
        if (answer.recognition) appendMessage(answer.recognition, 'recognition');
        setExpression(answer.status === 'offline' ? 'sleepy'
            : ['guide', 'generated'].includes(answer.status) ? 'happy' : 'calm');
    });
})();
</script>
@endsection
