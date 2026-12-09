@auth
    @if (auth()->user()->hasVerifiedEmail() && (auth()->user()->isTutor() || auth()->user()->isProfessional()) && !request()->routeIs('foxy.*'))
        @once
            @vite('resources/js/foxy-chat.js')
            @php
                $foxyStudent = request()->attributes->get('supervised_profile');
                $foxyAdult   = !$foxyStudent && !session()->has('student.supervision');
                $studentContext = $foxyStudent;
                if ($foxyAdult && request()->routeIs('student.own', 'student.games.*') && request()->route('childProfile')) {
                    $studentContext = \App\Services\FoxyGuide::ownContext(auth()->user(), (int) request()->route('childProfile'));
                }
                $fwHistory = $foxyAdult ? \App\Services\FoxyTranscript::read(request(), $studentContext) : [];
                $widgetOutfit  = $studentContext ? \App\Services\LearningRewards::foxyOutfit($studentContext->id) : null;
                $chatScope     = $foxyAdult && $studentContext ? ['student_profile' => $studentContext->id] : [];
                $triggerImgPath = $widgetOutfit
                    ? \App\Services\LuminaAssets::path($widgetOutfit)
                    : \App\Services\LuminaAssets::path('foxy', 'book');
                $foxyTip = match (true) {
                    request()->routeIs('student.games.*', 'child-profiles.activities.*') => 'Observa antes de responder. Puedes usar una pista.',
                    request()->routeIs('assigned-questionnaires.*', 'professional.questionnaires.*') => 'Lee cada pregunta con calma.',
                    request()->routeIs('*.progress') => 'Mira tus avances entre sesiones comparables.',
                    $foxyStudent !== null => \App\Services\FoxyGuide::WELCOME[$foxyStudent->ageGroup()],
                    default => '¿Quieres que te explique cómo usar Lúmina?',
                };
                $foxyCallReplies = $foxyAdult
                    ? ['Estoy trabajando, pero puedes escribirme por aquí.',
                       'Estoy ayudando a otros. ¿Me dejas un mensaje?',
                       '¡Se me ocurrió algo! Podemos preparar una práctica por escrito.',
                       'Puedes dejarme un mensaje cuando quieras.',
                       'Tomemos un descanso. Aquí estaré cuando te venga bien.']
                    : ['Estoy explorando. Te dejé unas ideas aquí arriba.',
                       '¡Mi cola se enredó con el mapa! ¿Probamos otra misión?',
                       '¡Cada intento cuenta! Puedes usar una pista.',
                       'Hagamos una pausa. La aventura puede esperar.',
                       'Me acurruco un rato. Puedes volver cuando quieras.'];
            @endphp
            <style>
                /* ── ROOT ── */
                .foxy-widget {
                    position: fixed; bottom: 1.25rem; left: 1.25rem; z-index: 200;
                    display: flex; flex-direction: column-reverse; gap: .55rem;
                    font-family: 'Inter', system-ui, sans-serif; font-size: 14px;
                    color: #172522; width: fit-content;
                    max-width: calc(100vw - 2.5rem);
                }
                .foxy-widget[data-foxy-hidden] { display: none; }

                /* ── TRIGGER (floating avatar) ── */
                .foxy-widget > summary { list-style: none; cursor: pointer; display: block; }
                .foxy-widget > summary::-webkit-details-marker { display: none; }
                .foxy-trigger {
                    display: flex; flex-direction: column; align-items: center; gap: .2rem;
                    position: relative; width: max-content; user-select: none;
                    animation: fw-float 4s ease-in-out infinite;
                    transition: transform .18s;
                }
                .foxy-trigger-img {
                    width: 62px; height: 62px; border-radius: 50%;
                    object-fit: contain; padding: 7px;
                    background: #e6f4ef;
                    border: 3px solid #fff;
                    box-shadow: 0 4px 20px rgba(23,107,91,.32), 0 1px 4px rgba(23,37,34,.12);
                    display: block; transition: transform .18s;
                }
                .foxy-trigger:hover .foxy-trigger-img { transform: scale(1.06); }
                .foxy-trigger-status {
                    width: 11px; height: 11px; border-radius: 50%;
                    background: #22c55e; border: 2.5px solid #fff;
                    position: absolute; bottom: 24px; right: 0;
                }
                .foxy-trigger-label {
                    font-size: .68rem; font-weight: 800; letter-spacing: .02em;
                    color: #176b5b; background: #fff; padding: 2px 9px;
                    border-radius: 999px; border: 1.5px solid #c8dbd4;
                    box-shadow: 0 1px 4px rgba(23,37,34,.1);
                }
                /* hide trigger content when panel is open (use × button to close) */
                .foxy-widget[open] > summary { visibility: hidden; height: 0; overflow: hidden; pointer-events: none; }

                @keyframes fw-float {
                    0%, 100% { transform: translateY(0) rotate(0deg); }
                    30%  { transform: translateY(-6px) rotate(1.5deg); }
                    60%  { transform: translateY(-10px) rotate(-1deg); }
                }
                @keyframes fw-think { 0%, 100% { transform: scale(1) rotate(-2deg); } 50% { transform: scale(1.05) rotate(2deg); } }
                @keyframes fw-pulse { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px) rotate(2deg); } }
                .foxy-widget:not([open])[data-foxy-state="thinking"] .foxy-trigger { animation: fw-think 1.2s ease-in-out infinite; }
                .foxy-widget:not([open])[data-foxy-state="playful"] .foxy-trigger { animation: fw-pulse 1.6s ease-in-out infinite; }

                /* ── PANEL ── */
                .foxy-panel {
                    position: relative; display: flex; flex-direction: column;
                    background: #fffdf5; border: 1px solid #c8dbd4;
                    border-radius: 1rem; overflow: hidden;
                    width: min(23rem, calc(100vw - 2.5rem));
                    max-height: 72vh;
                    box-shadow: 0 8px 32px rgba(23,37,34,.16), 0 0 0 1px rgba(23,107,91,.07);
                }

                /* ── RESIZE GRIP ── */
                .foxy-resize-grip {
                    position: absolute; top: 0; right: 0; z-index: 2;
                    width: 28px; height: 28px; cursor: nesw-resize; touch-action: none;
                    display: grid; place-items: center; border-radius: 0 1rem 0 0;
                    color: rgba(255,255,255,.75); opacity: .6;
                }
                .foxy-resize-grip:hover { opacity: 1; }
                .foxy-resize-grip svg { pointer-events: none; }

                /* ── HEADER (WhatsApp style) ── */
                .foxy-panel-header {
                    display: flex; align-items: center; gap: .65rem;
                    padding: .75rem 1rem;
                    background: linear-gradient(135deg, #176b5b 0%, #1a7e6b 100%);
                    color: #fff; flex-shrink: 0;
                }
                .fw-avatar-wrap { position: relative; flex-shrink: 0; }
                .fw-avatar {
                    width: 38px; height: 38px; border-radius: 50%;
                    object-fit: contain; padding: 3px;
                    background: rgba(255,255,255,.18);
                    border: 2px solid rgba(255,255,255,.32);
                    display: block;
                }
                .fw-avatar-online {
                    width: 10px; height: 10px; border-radius: 50%;
                    background: #4ade80; border: 2px solid #176b5b;
                    position: absolute; bottom: 0; right: -1px;
                }
                .fw-info { flex: 1; min-width: 0; }
                .fw-info strong { display: block; font-size: .93rem; font-weight: 800; line-height: 1.2; }
                .fw-info small { font-size: .71rem; opacity: .75; }
                .foxy-close-btn, .foxy-expand-btn {
                    background: rgba(255,255,255,.15); border: none; color: #fff;
                    font-size: 1rem; line-height: 1; cursor: pointer;
                    width: 1.75rem; height: 1.75rem; border-radius: 50%;
                    display: flex; align-items: center; justify-content: center;
                    padding: 0; flex-shrink: 0; transition: background .15s;
                }
                .foxy-close-btn { margin-left: auto; font-size: 1.1rem; }
                .foxy-close-btn:hover, .foxy-expand-btn:hover { background: rgba(255,255,255,.3); }
                .foxy-close-btn:focus-visible, .foxy-expand-btn:focus-visible { outline: 2px solid rgba(255,255,255,.7); outline-offset: 2px; }

                /* Expanded state */
                .foxy-widget[data-fw-expanded] .foxy-panel {
                    width: min(560px, calc(100vw - 2.5rem)) !important;
                    max-height: 88vh !important;
                }

                /* ── CHAT AREA ── */
                .fw-chat {
                    flex: 1; overflow-y: auto; padding: .75rem 1rem;
                    display: flex; flex-direction: column; gap: .45rem;
                    background: #f0ede5; scroll-behavior: smooth;
                }
                .fw-msg { display: flex; flex-direction: column; gap: .05rem; }
                .fw-msg--bot { align-items: flex-start; }
                .fw-msg--user { align-items: flex-end; }
                .fw-bubble {
                    max-width: 82%; padding: .5rem .78rem;
                    font-size: .875rem; line-height: 1.5; margin: 0;
                    word-wrap: break-word; word-break: break-word;
                    box-shadow: 0 1px 2px rgba(0,0,0,.1);
                }
                .fw-msg--bot .fw-bubble {
                    background: #fff; color: #25342f;
                    border-radius: 0 .85rem .85rem .85rem;
                }
                .fw-msg--user .fw-bubble {
                    background: #d1f0e0; color: #1a3828;
                    border-radius: .85rem 0 .85rem .85rem;
                }
                .fw-msg[data-msg-status="error"] .fw-bubble { background: #fff3d9; color: #7a4a00; }
                .fw-msg[data-msg-status="call"] .fw-bubble { background: #fff3d9; border: 1px solid #d99a45; color: #5a3800; }

                /* Typing dots (replaces blinking text) */
                .fw-bubble--typing {
                    display: flex; gap: .28rem; align-items: center;
                    padding: .62rem .85rem; background: #fff;
                    border-radius: 0 .85rem .85rem .85rem;
                }
                .fw-bubble--typing span {
                    display: block; width: 7px; height: 7px; border-radius: 50%;
                    background: #9bb5aa;
                    animation: fw-dot 1.2s ease-in-out infinite;
                }
                .fw-bubble--typing span:nth-child(2) { animation-delay: .18s; }
                .fw-bubble--typing span:nth-child(3) { animation-delay: .36s; }
                @keyframes fw-dot {
                    0%, 70%, 100% { transform: translateY(0); opacity: .35; }
                    35% { transform: translateY(-5px); opacity: 1; }
                }

                /* Timestamps */
                .fw-time {
                    font-size: .63rem; color: #9eb8ae; display: block;
                    padding: .04rem .35rem; max-width: 82%;
                }
                .fw-msg--user .fw-time { text-align: right; }

                /* ── COMPOSE ── */
                .fw-compose { flex-shrink: 0; border-top: 1px solid #e0ddd5; background: #fffdf5; }

                .fw-quick-wrap { border: none; }
                .fw-quick-toggle {
                    list-style: none; cursor: pointer;
                    font-family: inherit; font-size: .72rem; font-weight: 600;
                    color: #7a9e8e; padding: .4rem .75rem .15rem;
                    display: flex; align-items: center; gap: .3rem;
                    user-select: none;
                }
                .fw-quick-toggle::-webkit-details-marker { display: none; }
                .fw-quick-toggle::before { content: '▸ '; }
                .fw-quick-wrap[open] .fw-quick-toggle::before { content: '▾ '; }

                .fw-chips {
                    display: flex; flex-wrap: wrap; gap: .3rem;
                    padding: .2rem .75rem .4rem;
                }
                .fw-chip {
                    font-family: inherit; font-size: .74rem; font-weight: 600;
                    padding: .28rem .65rem; border-radius: 2rem;
                    border: 1.5px solid #c8dbd4; background: #fff; color: #176b5b;
                    cursor: pointer; transition: all .15s; white-space: nowrap;
                }
                .fw-chip:hover { background: #176b5b; color: #fff; border-color: #176b5b; }
                .fw-chip[aria-pressed="true"] { background: #105446; color: #fff; border-color: #105446; }

                .fw-input-row {
                    display: flex; align-items: center; gap: .4rem;
                    padding: .45rem .75rem;
                }
                .fw-input-row [data-fw-form] { flex: 1; display: flex; align-items: center; gap: .4rem; margin: 0; }
                .fw-input {
                    flex: 1; padding: .48rem .78rem;
                    border: 1.5px solid #d7ded4; border-radius: 2rem;
                    font-family: inherit; font-size: .875rem; color: #25342f;
                    background: #fff; outline: none; transition: border-color .15s;
                    min-width: 0;
                }
                .fw-input:focus { border-color: #176b5b; }
                .fw-input::placeholder { color: #9bb5aa; }
                .fw-send-btn {
                    flex-shrink: 0; width: 2.1rem; height: 2.1rem; border-radius: 50%;
                    background: #176b5b; color: #fff; border: none;
                    display: flex; align-items: center; justify-content: center;
                    cursor: pointer; transition: background .15s, transform .1s;
                }
                .fw-send-btn:hover { background: #105446; transform: scale(1.07); }
                .fw-send-btn:disabled { opacity: .5; cursor: not-allowed; transform: none; }

                .fw-footer {
                    display: flex; align-items: center; gap: .4rem;
                    padding: .3rem .75rem .55rem; flex-wrap: wrap;
                }
                .fw-call-btn {
                    font-size: 1.05rem; line-height: 1; background: none; border: none;
                    cursor: pointer; padding: .2rem .3rem; border-radius: .3rem;
                    transition: transform .15s;
                }
                .fw-call-btn:hover { transform: scale(1.18); }
                .fw-hist-link {
                    font-size: .73rem; color: #176b5b; font-weight: 600;
                    text-decoration: none; padding: .18rem .4rem; border-radius: .3rem;
                    white-space: nowrap;
                }
                .fw-hist-link:hover { text-decoration: underline; }
                .fw-dismiss-btn {
                    margin-left: auto; font-size: .72rem; color: #7a9e8e;
                    background: none; border: none; cursor: pointer; font-family: inherit;
                    padding: .18rem .3rem; transition: color .15s;
                }
                .fw-dismiss-btn:hover { color: #172522; }

                /* ── RESTORE BUTTON ── */
                .foxy-restore[hidden] { display: none; }
                .foxy-restore:not([hidden]) {
                    position: fixed; bottom: 1.25rem; left: 1.25rem; z-index: 200;
                    display: inline-flex; align-items: center; gap: .4rem;
                    padding: .45rem .9rem; border-radius: 2rem;
                    background: #176b5b; color: #fff; font-weight: 700; font-size: .82rem;
                    border: none; cursor: pointer; box-shadow: 0 4px 16px rgba(23,107,91,.35);
                    font-family: 'Inter', system-ui, sans-serif;
                }

                /* ── GAME MODE ── */
                @media (max-width: 768px) {
                    .foxy-widget--game:not([open]) .foxy-trigger { animation: none !important; }
                    .foxy-widget--game:not([open]) .foxy-trigger-img { width: 50px; height: 50px; }
                    .foxy-panel { max-height: 65vh; }
                }

                /* ── DARK MODE ── */
                :is([data-color-mode=dark], [data-student-theme="night"]) .foxy-trigger-img {
                    background: #1d3330; border-color: #2d4a3d;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .foxy-trigger-label {
                    background: #1d3330; color: #7ecbab; border-color: #3d5c50;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .foxy-trigger-status {
                    border-color: #172522;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .foxy-panel {
                    background: #1d3330; border-color: #3d5c50;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-chat {
                    background: #172522;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-msg--bot .fw-bubble {
                    background: #243a33; color: #e8f4ef;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-msg--user .fw-bubble {
                    background: #1a4035; color: #c8f0de;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-compose {
                    background: #1d3330; border-color: #3d5c50;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-chip {
                    background: #243a33; border-color: #3d5c50; color: #7ecbab;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-chip:hover {
                    background: #176b5b; color: #fff; border-color: #176b5b;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-input {
                    background: #243a33; border-color: #3d5c50; color: #e8f4ef;
                }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-input::placeholder { color: #53635b; }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-hist-link { color: #7ecbab; }
                :is([data-color-mode=dark], [data-student-theme="night"]) .fw-dismiss-btn { color: #53635b; }

                /* ── REDUCED MOTION ── */
                @media (prefers-reduced-motion: reduce) {
                    .foxy-trigger, .foxy-widget:not([open])[data-foxy-state] .foxy-trigger { animation: none !important; }
                    .fw-bubble { transition: none !important; }
                }
            </style>

            <details @class(['foxy-widget', 'foxy-widget--game' => request()->routeIs('student.games.show')]) data-foxy-widget data-foxy-state="welcome">

                {{-- TRIGGER: single circular Foxy --}}
                <summary>
                    <span class="foxy-trigger" aria-label="Abrir chat con Foxy">
                        @if ($triggerImgPath)
                            <img class="foxy-trigger-img" src="{{ asset($triggerImgPath) }}" alt="" width="62" height="62">
                        @else
                            <x-student-avatar type="fox" size="62" class="foxy-trigger-img" />
                        @endif
                        <span class="foxy-trigger-status" aria-hidden="true"></span>
                        <span class="foxy-trigger-label" aria-hidden="true">Foxy</span>
                    </span>
                </summary>

                {{-- PANEL --}}
                <div class="foxy-panel">

                    {{-- Resize grip --}}
                    <div class="foxy-resize-grip" data-fw-resize aria-hidden="true" title="Cambiar tamaño">
                        <svg width="10" height="10" viewBox="0 0 10 10" fill="none">
                            <path d="M9 1 1 9M9 5 5 9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                    </div>

                    {{-- WhatsApp-style header --}}
                    <div class="foxy-panel-header">
                        <div class="fw-avatar-wrap" aria-hidden="true">
                            @if ($triggerImgPath)
                                <img class="fw-avatar" src="{{ asset($triggerImgPath) }}" alt="" width="38" height="38" @if($widgetOutfit) data-foxy-outfit @endif>
                            @else
                                <x-student-avatar type="fox" size="38" />
                            @endif
                            <span class="fw-avatar-online"></span>
                        </div>
                        <div class="fw-info">
                            <strong>Foxy</strong>
                            <small>Asistente Lúmina</small>
                        </div>
                        <button class="foxy-expand-btn" type="button" data-fw-expand aria-label="Expandir panel" title="Expandir / Restaurar">⤢</button>
                        <button class="foxy-close-btn" type="button" aria-label="Minimizar Foxy">×</button>
                    </div>

                    {{-- Chat messages --}}
                    <div class="fw-chat" data-fw-chat aria-live="polite" aria-label="Conversación con Foxy">
                        <div class="fw-msg fw-msg--bot">
                            <p class="fw-bubble" data-fw-tip>{{ $foxyTip }}</p>
                        </div>
                        @foreach ($fwHistory as $turn)
                            <div class="fw-msg fw-msg--user"><p class="fw-bubble">{{ $turn['question'] }}</p></div>
                            <div class="fw-msg fw-msg--bot" data-msg-status="{{ $turn['status'] ?? 'generated' }}">
                                <p class="fw-bubble">{{ $turn['answer'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    {{-- Compose --}}
                    <div class="fw-compose">
                        @if ($foxyStudent)
                            <details class="fw-quick-wrap" open>
                                <summary class="fw-quick-toggle">Ayuda rápida</summary>
                                <div class="fw-chips" role="group" aria-label="Preguntas rápidas">
                                    @foreach (\App\Services\FoxyGuide::STUDENT_TOPICS as $key => $label)
                                        <button class="fw-chip" type="button" data-fw-topic="{{ $key }}">{{ $label }}</button>
                                    @endforeach
                                </div>
                            </details>
                        @endif

                        <div class="fw-input-row">
                            @if ($foxyAdult || $foxyStudent)
                                <form method="POST" action="{{ route($foxyAdult ? 'foxy.chat' : 'foxy.student', $chatScope) }}" data-fw-form data-foxy-transport>
                                    @csrf
                                    @if ($foxyStudent)
                                        <input type="hidden" name="topic" data-fw-topic-input value="{{ array_key_first(\App\Services\FoxyGuide::STUDENT_TOPICS) }}">
                                    @else
                                        <input class="fw-input" type="text" name="question" placeholder="Escríbele a Foxy…" minlength="3" maxlength="400" required autocomplete="off" data-fw-input>
                                    @endif
                                    <button class="fw-send-btn" type="submit" aria-label="Enviar mensaje">
                                        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" aria-hidden="true">
                                            <path d="M13 7.5 2 2l2.5 5.5L2 13 13 7.5Z" fill="currentColor"/>
                                        </svg>
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="fw-footer">
                            <button class="fw-call-btn" type="button" data-fw-call aria-label="Simular llamada de Foxy" title="Simular llamada">📞</button>
                            @if ($foxyAdult && !request()->routeIs('foxy.*'))
                                <a class="fw-hist-link" href="{{ route('foxy.show', $chatScope) }}#conversation">Ver historial ↗</a>
                            @elseif ($foxyAdult)
                                <a class="fw-hist-link" href="#conversation">Ver historial ↗</a>
                            @endif
                            <button class="fw-dismiss-btn" type="button" data-fw-dismiss>Ocultar</button>
                        </div>
                    </div>

                </div>
            </details>

            <button class="foxy-restore" type="button" data-foxy-restore hidden>🦊 Foxy</button>

            <script>
                (() => {
                    const widget  = document.querySelector('[data-foxy-widget]');
                    const chatEl  = widget.querySelector('[data-fw-chat]');
                    const tipEl   = widget.querySelector('[data-fw-tip]');

                    function setState(state) { widget.dataset.foxyState = state; }

                    widget.addEventListener('toggle', () => {
                        if (widget.querySelector('[data-fw-form][aria-busy]')) return;
                        if (!widget.open) { setState('rest'); return; }
                        if (['welcome', 'rest', 'sleepy'].includes(widget.dataset.foxyState)) setState('conversation');
                        chatEl.scrollTop = chatEl.scrollHeight;
                    });

                    // Rotate tip text in the welcome bubble
                    const tips = [
                        tipEl.textContent,
                        'Cada práctica cuenta. Puedes avanzar a tu ritmo.',
                        'Una pausa también ayuda a seguir aprendiendo.',
                        'Puedes repetir una actividad para practicar otra estrategia.',
                        {!! \Illuminate\Support\Js::from($foxyAdult ? 'Pregúntame cómo usar Lúmina.' : 'Si lo necesitas, pide una pista o ayuda a tu tutor.') !!},
                        'Elige una actividad que te guste.',
                        'Si algo resulta difícil, prueba paso a paso.',
                    ];
                    let tipIdx = 0;
                    setInterval(() => {
                        if (!widget.open) return;
                        const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
                        const next = tips[++tipIdx % tips.length];
                        if (reduced) { tipEl.textContent = next; return; }
                        tipEl.style.opacity = '0';
                        setTimeout(() => { tipEl.textContent = next; tipEl.style.opacity = ''; }, 300);
                    }, 11000);

                    // Auto-scroll history on load
                    chatEl.scrollTop = chatEl.scrollHeight;

                    function fwNow() {
                        const d = new Date();
                        return d.getHours().toString().padStart(2,'0') + ':' + d.getMinutes().toString().padStart(2,'0');
                    }

                    // Append a message bubble to the chat
                    function appendMsg(text, role, status) {
                        const row = document.createElement('div');
                        row.className = 'fw-msg fw-msg--' + role;
                        if (status) row.dataset.msgStatus = status;
                        if (status === 'thinking') {
                            const dots = document.createElement('div');
                            dots.className = 'fw-bubble fw-bubble--typing';
                            dots.setAttribute('aria-label', 'Foxy está escribiendo');
                            dots.innerHTML = '<span></span><span></span><span></span>';
                            row.appendChild(dots);
                        } else {
                            const p = document.createElement('p');
                            p.className = 'fw-bubble';
                            p.textContent = text;
                            row.appendChild(p);
                            const t = document.createElement('time');
                            t.className = 'fw-time';
                            t.setAttribute('aria-hidden', 'true');
                            t.textContent = fwNow();
                            row.appendChild(t);
                        }
                        chatEl.appendChild(row);
                        chatEl.scrollTop = chatEl.scrollHeight;
                        return row;
                    }

                    const form = widget.querySelector('[data-fw-form]');
                    const topicInput = form?.querySelector('[data-fw-topic-input]');
                    let thinkRow;
                    form?.addEventListener('foxy:pending', ({ detail }) => {
                        const topic = Array.from(widget.querySelectorAll('[data-fw-topic]'))
                            .find(chip => chip.dataset.fwTopic === detail.topic);
                        appendMsg(detail.question ?? topic?.textContent.trim() ?? '', 'user');
                        thinkRow = appendMsg('', 'bot', 'thinking');
                        setState('thinking');
                    });
                    form?.addEventListener('foxy:settled', ({ detail: answer }) => {
                        thinkRow?.remove();
                        appendMsg(answer.text, 'bot', answer.status);
                        setState(answer.status === 'offline' ? 'sleepy'
                            : ['error', 'privacy', 'restricted'].includes(answer.status) ? 'rest' : 'conversation');
                    });

                    widget.querySelectorAll('[data-fw-topic]').forEach(chip => {
                        chip.addEventListener('click', () => {
                            if (form.hasAttribute('aria-busy')) return;
                            widget.querySelectorAll('[data-fw-topic]').forEach(c => c.setAttribute('aria-pressed', 'false'));
                            chip.setAttribute('aria-pressed', 'true');
                            topicInput.value = chip.dataset.fwTopic;
                            form.requestSubmit();
                        });
                    });

                    // Phone / simulated call
                    let calls = 0;
                    const callBtn = widget.querySelector('[data-fw-call]');
                    callBtn?.addEventListener('click', () => {
                        const replies = {!! \Illuminate\Support\Js::from($foxyCallReplies) !!};
                        const idx = Math.min(calls++, replies.length - 1);
                        appendMsg('📞 ' + replies[idx], 'bot', 'call');
                        if (form?.hasAttribute('aria-busy')) return;
                        setState(['surprised', 'playful', 'celebration', 'rest', 'sleepy'][idx]);
                    });

                    // ⤢ Expand / restore
                    const expandBtn = widget.querySelector('[data-fw-expand]');
                    expandBtn?.addEventListener('click', () => {
                        const isExpanded = widget.hasAttribute('data-fw-expanded');
                        widget.toggleAttribute('data-fw-expanded', !isExpanded);
                        expandBtn.textContent = isExpanded ? '⤢' : '⤡';
                        expandBtn.setAttribute('aria-label', isExpanded ? 'Expandir panel' : 'Restaurar tamaño');
                        if (!isExpanded) { panel.style.width = ''; panel.style.height = ''; panel.style.maxHeight = ''; }
                        chatEl.scrollTop = chatEl.scrollHeight;
                    });

                    // × Close button
                    const closeBtn = widget.querySelector('.foxy-close-btn');
                    closeBtn?.addEventListener('click', () => {
                        widget.open = false;
                        widget.querySelector('summary')?.focus();
                    });

                    // Dismiss / restore
                    const restore = widget.nextElementSibling;
                    function hideWidget(hidden) {
                        widget.toggleAttribute('data-foxy-hidden', hidden);
                        restore.hidden = !hidden;
                        if (hidden) widget.open = false;
                    }
                    widget.querySelector('[data-fw-dismiss]')?.addEventListener('click', () => {
                        hideWidget(true);
                        restore.focus();
                        try { sessionStorage.setItem('lumina.foxyHidden', '1'); } catch {}
                    });
                    restore.addEventListener('click', () => {
                        hideWidget(false);
                        widget.open = true;
                        widget.querySelector('summary')?.focus();
                        try { sessionStorage.removeItem('lumina.foxyHidden'); } catch {}
                    });
                    try { hideWidget(sessionStorage.getItem('lumina.foxyHidden') === '1'); } catch {}

                    // Auto-close in game mode on mobile
                    if (widget.classList.contains('foxy-widget--game') && window.innerWidth <= 768) {
                        widget.open = false;
                    }

                    // Resize grip (bottom-left anchor; grip at top-right → drag up/right to expand)
                    const grip  = widget.querySelector('[data-fw-resize]');
                    const panel = widget.querySelector('.foxy-panel');
                    if (grip && panel) {
                        const MIN_W = 260, MIN_H = 200;
                        let sY, sX, sH, sW;
                        grip.addEventListener('pointerdown', e => {
                            if (!e.isPrimary || e.button !== 0) return;
                            e.preventDefault();
                            sY = e.clientY; sX = e.clientX;
                            sH = panel.offsetHeight; sW = panel.offsetWidth;
                            grip.setPointerCapture(e.pointerId);
                        });
                        grip.addEventListener('pointermove', e => {
                            if (!grip.hasPointerCapture(e.pointerId)) return;
                            // dragging UP → clientY decreases → panel grows upward
                            const newH = Math.max(MIN_H, sH - (e.clientY - sY));
                            // dragging RIGHT → clientX increases → panel grows rightward
                            const newW = Math.max(MIN_W, sW + (e.clientX - sX));
                            widget.removeAttribute('data-fw-expanded');
                            if (expandBtn) { expandBtn.textContent = '⤢'; expandBtn.setAttribute('aria-label', 'Expandir panel'); }
                            panel.style.maxHeight = '90vh';
                            panel.style.height = newH + 'px';
                            panel.style.width = 'min(' + newW + 'px, calc(100vw - 2.5rem))';
                        });
                        grip.addEventListener('dblclick', () => {
                            panel.style.width = ''; panel.style.height = ''; panel.style.maxHeight = '';
                            widget.removeAttribute('data-fw-expanded');
                            if (expandBtn) { expandBtn.textContent = '⤢'; expandBtn.setAttribute('aria-label', 'Expandir panel'); }
                        });
                    }
                })();
            </script>
        @endonce
    @endif
@endauth
