@extends('auth.layout')

@section('title', 'Conversación educativa')

@section('content')
<style>
    body.lumina-auth { display: block; padding: 0; min-height: 100vh; background: #F7F6F0; }

    .msg-topbar {
        position: sticky; top: 0; z-index: 50;
        background: rgba(247,246,240,.96); border-bottom: 1px solid #D7DED4;
        backdrop-filter: blur(16px);
    }
    .msg-topbar-inner {
        width: min(860px, calc(100% - 32px)); margin: 0 auto;
        display: flex; align-items: center; gap: 12px; min-height: 60px;
    }
    .msg-brand { font-size: 1rem; font-weight: 800; letter-spacing: -.04em; color: #25342F; text-decoration: none; }
    .msg-back-link {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 6px 12px; border-radius: 9px; border: 1px solid #D7DED4;
        color: #25342F; font-size: .88rem; font-weight: 600; text-decoration: none;
        transition: all .15s; margin-left: auto;
    }
    .msg-back-link:hover { border-color: #176B5B; color: #105446; background: #e6f4ef; }

    .msg-main {
        width: min(860px, calc(100% - 32px)); margin: 32px auto 64px;
        display: grid; gap: 20px;
    }
    .msg-conv-header h1 {
        font-size: 1.5rem; font-weight: 800; letter-spacing: -.03em;
        color: #25342F; margin: 0 0 6px;
    }
    .msg-conv-notice {
        font-size: .88rem; color: #53635b; padding: 10px 14px;
        border-left: 3px solid #D99A45; background: #FFF3D9; border-radius: 0 10px 10px 0;
    }
    .msg-error { padding: 12px 16px; border-radius: 11px; border: 1px solid #f5c5bd; background: #fff4f2; color: #9a2f27; font-weight: 600; }

    /* Compose form — sticky bottom */
    .msg-compose {
        position: sticky; bottom: 0; z-index: 20;
        background: rgba(247,246,240,.97); border: 1px solid #D7DED4;
        border-radius: 18px 18px 0 0; border-bottom: none;
        padding: 16px 20px 20px; box-shadow: 0 -4px 20px rgba(23,37,34,.08);
        backdrop-filter: blur(12px);
    }
    .msg-compose h2 { font-size: .9rem; font-weight: 800; color: #25342F; margin: 0 0 10px; }
    .msg-field { margin-bottom: 12px; }
    .msg-field label { display: block; font-size: .88rem; font-weight: 700; color: #53635b; margin-bottom: 5px; text-transform: uppercase; letter-spacing: .04em; }
    .msg-field select,
    .msg-field textarea {
        width: 100%; padding: 10px 12px; border-radius: 10px;
        border: 1px solid #829287; font: inherit; font-size: .95rem;
        background: white; color: #25342F;
        transition: border-color .15s;
    }
    .msg-field select:focus, .msg-field textarea:focus { border-color: #176B5B; outline: none; }
    .msg-field textarea { min-height: 100px; resize: vertical; }
    .msg-send-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 10px 22px; border-radius: 11px;
        background: #176B5B; color: white; border: none;
        font: inherit; font-size: .95rem; font-weight: 700;
        cursor: pointer; transition: background .15s;
    }
    .msg-send-btn:hover { background: #105446; }
    .msg-send-btn:focus-visible { outline: 3px solid #176B5B; outline-offset: 3px; }

    /* Messages */
    .msg-thread { display: grid; gap: 12px; }
    .msg-thread h2 { font-size: 1rem; font-weight: 800; color: #25342F; margin: 0 0 4px; }
    .msg-bubble {
        padding: 14px 18px; border-radius: 15px;
        border: 1px solid #E8EDE5; background: white;
        box-shadow: 0 1px 4px rgba(23,37,34,.05);
    }
    .msg-bubble--mine {
        background: #e6f4ef; border-color: #c5e4d8; margin-left: clamp(16px, 10%, 80px);
    }
    .msg-bubble--other {
        margin-right: clamp(16px, 10%, 80px);
    }
    .msg-bubble-meta {
        font-size: .78rem; font-weight: 700; color: #53635b;
        margin-bottom: 8px; display: flex; gap: 8px; align-items: center;
        flex-wrap: wrap;
    }
    .msg-kind-badge {
        padding: 2px 8px; border-radius: 999px; font-size: .72rem; font-weight: 800;
        background: #FFF3D9; color: #9a6700; border: 1px solid #f0dea8;
    }
    .msg-kind-badge--observation { background: #e6f4ef; color: #105446; border-color: #c5e4d8; }
    .msg-bubble-body { font-size: .95rem; color: #25342F; white-space: pre-wrap; overflow-wrap: anywhere; line-height: 1.6; margin: 0; }
    .msg-empty-thread { text-align: center; padding: 24px; color: #53635b; font-size: .95rem; }

    /* Revoke */
    .msg-revoke {
        padding: 16px 20px; border-radius: 15px;
        border: 1px solid #f5c5bd; background: #fff9f8;
    }
    .msg-revoke p { font-size: .9rem; color: #53635b; margin: 0 0 10px; }
    .msg-revoke-btn {
        padding: 8px 16px; border-radius: 9px; border: 1px solid #f5c5bd;
        background: white; color: #9a2f27; font: inherit; font-size: .88rem;
        font-weight: 700; cursor: pointer; transition: all .15s;
    }
    .msg-revoke-btn:hover { background: #fff4f2; border-color: #d9534f; }

    @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
</style>

<header class="msg-topbar">
    <div class="msg-topbar-inner">
        <a class="msg-brand" href="{{ route('inicio') }}">Lúmina</a>
        <a class="msg-back-link" href="{{ route('educational-messages.index') }}">
            <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true"><path d="M8.5 2.5l-4 4 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            Mensajes educativos
        </a>
    </div>
</header>

<main class="msg-main" data-private-messaging>
    <div class="msg-conv-header">
        <h1>{{ $conversation->student_name }} · {{ $conversation->professional_name }}</h1>
        <p class="msg-conv-notice">Comparte observaciones educativas y acuerdos. Evita incluir diagnósticos, direcciones u otros datos privados.</p>
    </div>

    @if ($errors->any())
        <div class="msg-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="msg-thread" aria-label="Mensajes recientes" id="conversation">
        @forelse ($messages as $entry)
            @php
                $isMine = $entry->sender_id == auth()->id();
                $senderLabel = $isMine ? 'Tú' : (auth()->user()->isTutor() ? $conversation->professional_name : 'Tutor');
                $kindLabel = match ($entry->kind) { 'observation' => 'Observación', 'encouragement' => 'Reconocimiento', default => null };
            @endphp
            <article class="msg-bubble {{ $isMine ? 'msg-bubble--mine' : 'msg-bubble--other' }}">
                <div class="msg-bubble-meta">
                    <strong>{{ $senderLabel }}</strong>
                    @if ($kindLabel)
                        <span class="msg-kind-badge msg-kind-badge--{{ $entry->kind }}">{{ $kindLabel }}</span>
                    @endif
                    <span>{{ \Illuminate\Support\Carbon::parse($entry->created_at)->timezone('America/La_Paz')->format('d/m/Y H:i') }}</span>
                </div>
                <p class="msg-bubble-body">{{ \Illuminate\Support\Facades\Crypt::decryptString($entry->body) }}</p>
            </article>
        @empty
            <p class="msg-empty-thread">Aún no hay mensajes.</p>
        @endforelse
    </section>

    {{ $messages->links() }}

    <div class="msg-compose">
        <h2>Enviar mensaje</h2>
        <form method="POST" action="{{ route('educational-messages.send', $conversation->id) }}">
            @csrf
            @if (auth()->user()->isProfessional())
                <div class="msg-field">
                    <label for="message-kind">Tipo de mensaje</label>
                    <select id="message-kind" name="kind">
                        <option value="message">Mensaje</option>
                        <option value="observation">Observación educativa</option>
                        <option value="encouragement">Sugerencia de reconocimiento</option>
                    </select>
                </div>
            @else
                <input type="hidden" name="kind" value="message">
            @endif
            <div class="msg-field">
                <label for="educational-message">Mensaje</label>
                <textarea id="educational-message" name="message" rows="4" maxlength="1200" required placeholder="Escribe tu mensaje…"></textarea>
            </div>
            <button class="msg-send-btn" type="submit">
                <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M12 7H2M12 7l-4-4M12 7l-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Enviar
            </button>
        </form>
    </div>

    @if (auth()->user()->isTutor())
        <div class="msg-revoke">
            <p>Puedes revocar el acceso a mensajería para esta conversación sin afectar el permiso de progreso.</p>
            <form method="POST" action="{{ route('educational-messages.close', $conversation->id) }}">
                @csrf
                @method('DELETE')
                <button class="msg-revoke-btn" type="submit">Revocar solo la mensajería</button>
            </form>
        </div>
    @endif
</main>
@include('partials.messaging-cache-guard')
@endsection
