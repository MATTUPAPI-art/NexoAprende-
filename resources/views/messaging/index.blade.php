@extends('auth.layout')

@section('title', 'Mensajes educativos')

@section('content')
<style>
    body.lumina-auth { display: block; padding: 0; min-height: 100vh; background: #F7F6F0; }

    .msg-topbar {
        position: sticky; top: 0; z-index: 50;
        background: rgba(247,246,240,.96); border-bottom: 1px solid #D7DED4;
        backdrop-filter: blur(16px);
    }
    .msg-topbar-inner {
        width: min(820px, calc(100% - 32px)); margin: 0 auto;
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
        width: min(820px, calc(100% - 32px)); margin: 32px auto 64px;
        display: grid; gap: 20px;
    }
    .msg-header h1 {
        font-size: 1.75rem; font-weight: 800; letter-spacing: -.04em;
        color: #25342F; margin: 0 0 4px;
    }
    .msg-header p { color: #53635b; font-size: .9rem; margin: 0; }

    .thread-list { display: grid; gap: 10px; list-style: none; padding: 0; margin: 0; }
    .thread-item {
        display: block; padding: 18px 20px; border-radius: 15px;
        background: white; border: 1px solid #E8EDE5;
        box-shadow: 0 2px 6px rgba(23,37,34,.06);
        text-decoration: none; color: #25342F;
        transition: all .18s; position: relative; overflow: hidden;
    }
    .thread-item::before {
        content: ''; position: absolute; left: 0; top: 0; bottom: 0;
        width: 4px; background: #176B5B; opacity: 0; transition: opacity .18s;
    }
    .thread-item:hover { border-color: #176B5B; box-shadow: 0 4px 16px rgba(23,107,91,.12); }
    .thread-item:hover::before { opacity: 1; }
    .thread-item:focus-visible { outline: 3px solid #176B5B; outline-offset: 2px; border-radius: 15px; }
    .thread-student { font-size: 1rem; font-weight: 800; display: block; margin-bottom: 4px; }
    .thread-pro { font-size: .88rem; color: #53635b; }

    .msg-empty {
        padding: 32px; text-align: center;
        border: 2px dashed #D7DED4; border-radius: 16px;
        color: #53635b; font-size: .95rem; line-height: 1.65;
        list-style: none;
    }
    .msg-empty p { margin: 0 0 4px; }
</style>

<header class="msg-topbar">
    <div class="msg-topbar-inner">
        <a class="msg-brand" href="{{ route('inicio') }}">Lúmina</a>
        <a class="msg-back-link" href="{{ route('dashboard') }}">
            <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true"><path d="M8.5 2.5l-4 4 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            Panel familiar
        </a>
    </div>
</header>

<main class="msg-main" data-private-messaging>
    <div class="msg-header">
        <h1>Mensajes educativos</h1>
        <p>Conversaciones autorizadas entre tutores y profesionales acompañantes.</p>
    </div>

    <ul class="thread-list">
        @forelse ($threads as $thread)
            <li>
                <a class="thread-item" href="{{ route('educational-messages.show', $thread->id) }}">
                    <span class="thread-student">{{ $thread->student_name }}</span>
                    <span class="thread-pro">Con {{ $thread->professional_name }}</span>
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true" style="position:absolute;right:18px;top:50%;transform:translateY(-50%);color:#D7DED4"><path d="M5 3l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </a>
            </li>
        @empty
            <li class="msg-empty">
                <p>No hay conversaciones activas.</p>
                <p style="margin:0;font-size:.88rem;margin-top:4px">El tutor puede habilitarlas desde <strong>Profesionales</strong> para un perfil con permiso de progreso vigente.</p>
            </li>
        @endforelse
    </ul>

    {{ $threads->links() }}
</main>
@include('partials.messaging-cache-guard')
@endsection
