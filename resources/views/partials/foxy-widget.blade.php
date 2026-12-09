@auth
    @if (auth()->user()->hasVerifiedEmail() && (auth()->user()->isTutor() || auth()->user()->isProfessional()) && !request()->routeIs('foxy.*'))
        @once
            @php
                $foxyStudent = request()->attributes->get('supervised_profile');
                $foxyAdult = !session()->has('student.supervision');
                $foxyVariants = ['welcome' => 'chat', 'conversation' => 'happy', 'thinking' => 'thinking',
                    'surprised' => 'surprised', 'playful' => 'playful', 'celebration' => 'motivated', 'rest' => 'calm', 'sleepy' => 'sleepy'];
                $foxyFaces = array_map(function ($variant) {
                    $path = \App\Services\LuminaAssets::path('foxy', $variant);
                    return $path ? asset($path) : null;
                }, $foxyVariants);
                $foxyTip = match (true) {
                    request()->routeIs('student.games.*', 'child-profiles.activities.*') => 'Observa antes de responder. Puedes usar una pista.',
                    request()->routeIs('assigned-questionnaires.*', 'professional.questionnaires.*') => 'Lee cada pregunta con calma. Puedes pedir ayuda si la necesitas.',
                    request()->routeIs('*.progress') => 'Mira tus avances entre sesiones comparables.',
                    $foxyStudent !== null => \App\Services\FoxyGuide::WELCOME[$foxyStudent->ageGroup()],
                    default => '¿Quieres que te explique cómo usar Lúmina?',
                };
                $foxyCallReplies = $foxyAdult
                    ? [
                        'Estoy trabajando, pero puedes escribirme por aquí.',
                        'Estoy ayudando a otros. ¿Me dejas un mensaje?',
                        '¡Se me ocurrió algo! Podemos preparar una práctica por escrito.',
                        'Puedes dejarme un mensaje cuando quieras.',
                        'Tomemos un descanso. Aquí estaré cuando te venga bien volver.',
                    ]
                    : [
                        'Estoy explorando. Te dejé unas ideas aquí arriba.',
                        '¡Mi cola se enredó con el mapa! ¿Probamos otra misión?',
                        '¡Cada intento cuenta! Puedes usar una pista.',
                        'Hagamos una pausa. La aventura puede esperar.',
                        'Me acurruco un rato. Puedes volver cuando te apetezca.',
                    ];
            @endphp
            <style>
                .foxy-widget {
                    width: fit-content;
                    max-width: 100%;
                    margin: .75rem 1rem;
                    color: #172522;
                    font-family: 'Inter', system-ui, sans-serif;
                }

                .foxy-widget summary {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: .3rem;
                    cursor: pointer;
                    background: transparent;
                    padding: 0;
                    width: max-content;
                    transition: transform .18s;
                    user-select: none;
                    animation: foxy-float 4s ease-in-out infinite;
                    list-style: none;
                }
                .foxy-widget summary span {
                    background: white;
                    color: #176b5b;
                    font-size: .72rem;
                    font-weight: 800;
                    padding: 3px 10px;
                    border-radius: 999px;
                    border: 1.5px solid #c8dbd4;
                    box-shadow: 0 2px 8px rgba(23,37,34,.12);
                    letter-spacing: .02em;
                }

                @keyframes foxy-float {
                    0%   { transform: translateY(0) rotate(0deg); }
                    30%  { transform: translateY(-6px) rotate(1.5deg); }
                    60%  { transform: translateY(-10px) rotate(-1deg); }
                    100% { transform: translateY(0) rotate(0deg); }
                }

                @keyframes foxy-think {
                    0%, 100% { transform: translateY(0) rotate(-2deg) scale(1); }
                    50%      { transform: translateY(-4px) rotate(2deg) scale(1.03); }
                }
                @keyframes foxy-pulse {
                    0%, 100% { transform: translateY(0) rotate(0deg); }
                    50%      { transform: translateY(-8px) rotate(2deg); }
                }

                .foxy-widget summary:hover { transform: translateY(-5px) scale(1.04) !important; }
                .foxy-widget[open] summary { animation: none; }
                .foxy-widget[data-foxy-state="thinking"] summary { animation: foxy-think 1.2s ease-in-out infinite; }
                .foxy-widget[data-foxy-state="playful"] summary { animation: foxy-pulse 1.6s ease-in-out infinite; }
                .foxy-widget[open][data-foxy-state="thinking"] summary { animation: none; }
                .foxy-widget summary::-webkit-details-marker { display: none; }

                .foxy-widget-panel {
                    background: #fffdf5;
                    border: 1px solid #c8dbd4;
                    border-radius: .75rem .75rem 0 0;
                    margin-bottom: 0;
                    width: min(22rem, calc(100vw - 2.5rem));
                    max-height: 70vh;
                    overflow: auto;
                    box-shadow: 0 -4px 24px rgba(23,37,34,.12), 0 0 0 1px rgba(23,107,91,.1);
                    display: flex;
                    flex-direction: column;
                }

                .foxy-panel-header {
                    display: flex;
                    align-items: center;
                    gap: .6rem;
                    padding: .9rem 1rem .75rem;
                    background: linear-gradient(135deg, #176b5b 0%, #1a7e6b 100%);
                    color: #fff;
                    border-radius: .75rem .75rem 0 0;
                    flex-shrink: 0;
                }

                .foxy-panel-header strong {
                    font-size: .95rem;
                    font-weight: 800;
                    flex: 1;
                }

                .foxy-panel-header small {
                    font-size: .72rem;
                    opacity: .75;
                    font-weight: 500;
                }

                .foxy-close-btn {
                    margin-left: auto;
                    background: rgba(255,255,255,.15);
                    border: none; color: #fff;
                    font-size: 1.1rem; line-height: 1;
                    cursor: pointer;
                    width: 1.75rem; height: 1.75rem;
                    border-radius: 50%;
                    display: flex; align-items: center; justify-content: center;
                    padding: 0; flex-shrink: 0; transition: background .15s;
                }
                .foxy-close-btn:hover { background: rgba(255,255,255,.3); }
                .foxy-close-btn:focus-visible { outline: 2px solid rgba(255,255,255,.7); outline-offset: 2px; }

                .foxy-widget[data-foxy-hidden] { display: none; }
                .foxy-restore[hidden] { display: none; }
                .foxy-restore:not([hidden]) { display: inline-flex; margin: .75rem 1rem; }
                @media (max-width: 768px) {
                    .foxy-widget--game:not([open]) summary { animation: none; min-height: 44px; justify-content: center; }
                    .foxy-widget--game:not([open]) summary img { display: none; }
                    .foxy-widget--game:not([open]) summary:hover { transform: none !important; }
                }

                .foxy-panel-body {
                    padding: .9rem 1rem;
                    flex: 1;
                    overflow: auto;
                }

                .foxy-bubble {
                    background: #fff;
                    border: 1px solid #d7ded4;
                    border-radius: 0 .75rem .75rem .75rem;
                    padding: .65rem .85rem;
                    font-size: .88rem;
                    line-height: 1.5;
                    color: #25342f;
                    margin-bottom: .75rem;
                    box-shadow: 0 1px 4px rgba(23,37,34,.06);
                    transition: opacity .4s ease, transform .3s ease;
                }
                .foxy-bubble.fading { opacity: 0; transform: translateY(4px); }

                .foxy-panel-body form { margin: .75rem 0; }

                .foxy-panel-body label {
                    display: block;
                    font-size: .78rem;
                    font-weight: 600;
                    color: #53635b;
                    margin-bottom: .3rem;
                }

                .foxy-panel-body textarea {
                    display: block;
                    width: 100%;
                    padding: .5rem .75rem;
                    border: 1.5px solid #d7ded4;
                    border-radius: .5rem;
                    font-family: inherit;
                    font-size: .88rem;
                    color: #25342f;
                    background: #fff;
                    resize: vertical;
                    min-height: 60px;
                    transition: border-color .15s;
                }

                .foxy-panel-body textarea:focus { outline: none; border-color: #176b5b; }

                .foxy-panel-actions {
                    display: flex;
                    flex-wrap: wrap;
                    gap: .4rem;
                    padding: .75rem 1rem;
                    border-top: 1px solid #e8ede5;
                    background: #f9f8f2;
                }

                .foxy-action-btn {
                    font-family: inherit;
                    font-size: .78rem;
                    font-weight: 600;
                    cursor: pointer;
                    padding: .3rem .75rem;
                    border-radius: 2rem;
                    border: 1.5px solid #c8dbd4;
                    background: #fff;
                    color: #176b5b;
                    transition: all .15s;
                }

                .foxy-action-btn:hover { background: #176b5b; color: #fff; border-color: #176b5b; }

                .foxy-send-btn {
                    font-family: inherit;
                    font-size: .82rem;
                    font-weight: 700;
                    cursor: pointer;
                    padding: .4rem 1rem;
                    border-radius: 2rem;
                    border: none;
                    background: #176b5b;
                    color: #fff;
                    transition: background .15s;
                }

                .foxy-send-btn:hover { background: #105446; }
                .foxy-send-btn:disabled { opacity: .5; cursor: not-allowed; }

                .foxy-panel-link {
                    display: block;
                    font-size: .8rem;
                    font-weight: 600;
                    color: #176b5b;
                    text-decoration: none;
                    text-align: center;
                    padding: .5rem;
                    border-top: 1px solid #e8ede5;
                }

                .foxy-panel-link:hover { text-decoration: underline; }

                [data-widget-thinking] { font-size: .8rem; color: #53635b; padding: .3rem 0; }

                [data-foxy-call-status]:not(:empty) {
                    font-size: .82rem;
                    color: #25342f;
                    background: #fff3d9;
                    border: 1px solid #d99a45;
                    border-radius: .5rem;
                    padding: .4rem .65rem;
                    margin-top: .5rem;
                }

                @media (prefers-reduced-motion: reduce) {
                    .foxy-widget summary,
                    .foxy-widget[data-foxy-state] summary { animation: none !important; transition: none !important; }
                    .foxy-bubble { transition: none !important; }
                }
            </style>
            <details @class(['foxy-widget', 'foxy-widget--game' => request()->routeIs('student.games.show')]) data-foxy-widget data-foxy-state="welcome">
                <summary><x-foxy-image size="88" variant="book" /><span>Foxy</span></summary>
                <div class="foxy-widget-panel">
                    <div class="foxy-panel-header">
                        <x-foxy-image size="40" variant="chat" data-foxy-expression style="border-radius:50%;flex-shrink:0" />
                        <strong>Foxy</strong>
                        <small>Asistente Lúmina</small>
                        <button class="foxy-close-btn" type="button" aria-label="Minimizar Foxy">×</button>
                    </div>
                    <div class="foxy-panel-body">
                        <div class="foxy-bubble" data-foxy-tip>{{ $foxyTip }}</div>
                        @if ($foxyAdult && !request()->routeIs('foxy.*'))
                            <form method="POST" action="{{ route('foxy.chat') }}">
                                @csrf
                                <label for="widget-foxy-question">Escríbele a Foxy</label>
                                <textarea id="widget-foxy-question" name="question" rows="2" minlength="3" maxlength="400" required></textarea>
                                <div style="display:flex;gap:.4rem;margin-top:.4rem;align-items:center">
                                    <button class="foxy-send-btn" type="submit">Enviar</button>
                                    <p role="status" data-widget-thinking hidden>Foxy está pensando…</p>
                                </div>
                            </form>
                        @endif
                        <p data-foxy-call-status role="status"></p>
                    </div>
                    <div class="foxy-panel-actions">
                        <button class="foxy-action-btn" type="button" data-foxy-call>Simular una llamada</button>
                        @if ($foxyAdult && !request()->routeIs('foxy.*'))
                            <a class="foxy-action-btn" href="{{ route('foxy.show') }}#conversation">Ver conversación</a>
                        @elseif ($foxyAdult)
                            <a class="foxy-action-btn" href="#conversation">Ir a la conversación</a>
                        @endif
                        <button class="foxy-action-btn" type="button" data-foxy-dismiss style="margin-left:auto;opacity:.7">Ocultar</button>
                    </div>
                </div>
            </details>
            <button class="foxy-action-btn foxy-restore" type="button" data-foxy-restore hidden>Mostrar a Foxy</button>
            <script>
                (() => {
                    const widget = document.querySelector('[data-foxy-widget]');
                    const tip = widget.querySelector('[data-foxy-tip]');
                    const faces = {{ \Illuminate\Support\Js::from($foxyFaces) }};
                    const portrait = widget.querySelector('[data-foxy-expression]');
                    function setState(state) {
                        widget.dataset.foxyState = state;
                        if (portrait && (faces[state] || faces.welcome)) portrait.src = faces[state] || faces.welcome;
                    }
                    widget.addEventListener('toggle', () => {
                        if (!widget.open) setState('rest');
                        else if (['welcome', 'rest', 'sleepy'].includes(widget.dataset.foxyState)) setState('conversation');
                    });
                    const tips = [
                        tip.textContent,
                        'Cada práctica cuenta. Puedes avanzar a tu ritmo.',
                        'Una pausa también ayuda a seguir aprendiendo.',
                        'Puedes repetir una actividad para practicar otra estrategia.',
                        {{ \Illuminate\Support\Js::from($foxyAdult ? 'Pregúntame cómo usar Lúmina.' : 'Si lo necesitas, pide una pista o ayuda a tu tutor.') }},
                        'Elige una actividad que te guste.',
                        'Si algo resulta difícil, prueba paso a paso.',
                    ];
                    let index = 0;
                    window.setInterval(() => {
                        if (widget.open) {
                            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                            const nextText = tips[++index % tips.length];
                            if (reduced) {
                                tip.textContent = nextText;
                            } else {
                                tip.classList.add('fading');
                                setTimeout(() => { tip.textContent = nextText; tip.classList.remove('fading'); }, 350);
                            }
                        }
                    }, 11000);
                    let calls = 0;
                    const callBtn = widget.querySelector('[data-foxy-call]');
                    callBtn.addEventListener('click', () => {
                        const replies = {{ \Illuminate\Support\Js::from($foxyCallReplies) }};
                        const idx = Math.min(calls++, replies.length - 1);
                        widget.querySelector('[data-foxy-call-status]').textContent = replies[idx];
                        setState(['surprised', 'playful', 'celebration', 'rest', 'sleepy'][idx]);
                    });
                    // Close button → collapse panel back to icon
                    const closeBtn = widget.querySelector('.foxy-close-btn');
                    if (closeBtn) closeBtn.addEventListener('click', () => { widget.open = false; widget.querySelector('summary').focus(); });

                    // Dismiss button → hide for session
                    const dismissBtn = widget.querySelector('[data-foxy-dismiss]');
                    const restore = widget.nextElementSibling;
                    function hideWidget(hidden) {
                        widget.toggleAttribute('data-foxy-hidden', hidden);
                        restore.hidden = !hidden;
                        if (hidden) widget.open = false;
                    }
                    if (dismissBtn) {
                        dismissBtn.addEventListener('click', () => {
                            hideWidget(true);
                            restore.focus();
                            try { sessionStorage.setItem('lumina.foxyHidden', '1'); } catch (_) {}
                        });
                    }
                    restore.addEventListener('click', () => {
                        hideWidget(false);
                        widget.open = true;
                        widget.querySelector('summary').focus();
                        try { sessionStorage.removeItem('lumina.foxyHidden'); } catch (_) {}
                    });
                    try { hideWidget(sessionStorage.getItem('lumina.foxyHidden') === '1'); } catch (_) {}

                    const form = widget.querySelector('form');
                    if (form) {
                        form.addEventListener('submit', () => {
                            form.querySelector('button').disabled = true;
                            form.querySelector('[data-widget-thinking]').hidden = false;
                            setState('thinking');
                        });
                        window.addEventListener('pageshow', () => {
                            form.querySelector('button').disabled = false;
                            form.querySelector('[data-widget-thinking]').hidden = true;
                            setState(widget.open ? 'conversation' : 'welcome');
                        });
                    }
                })();
            </script>
        @endonce
    @endif
@endauth
